<?php

namespace App\Services;

use App\Models\Cabang;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class CabangContextService
{
    private const SUMMARY_CACHE_KEY = 'simanles:cabang_context:summary';

    private const SUMMARY_TTL_SECONDS = 60;

    public static function clearCache(): void
    {
        Cache::forget(self::SUMMARY_CACHE_KEY);
    }

    /**
     * Mengambil konteks cabang aktif, daftar seluruh cabang, dan role tampilan.
     *
     * @return array{
     *     viewRole: string,
     *     daftarCabang: list<array<string, mixed>>,
     *     currentCabang: array<string, mixed>,
     *     cabangId: string
     * }
     */
    public function getContext(?Request $request = null): array
    {
        $req = $request ?? request();
        $user = Auth::user();

        $viewRole = $req->query('role', $user?->role === 'pusat' ? 'pusat' : 'cabang');
        $selectedCabangParam = $req->query('cabang_id', 'cab-ponokawan');

        if ($user) {
            if ($user->role === 'cabang' && $user->cabang_id) {
                $selectedCabangParam = $user->cabang_id;
                $viewRole = 'cabang';
            } elseif ($user->role === 'guru') {
                $viewRole = 'guru';
                if (! $req->filled('cabang_id')) {
                    $guruCabangId = $user->cabang_id ?: $user->resolveGuru()?->cabang()->value('cabang.id');
                    if ($guruCabangId) {
                        $selectedCabangParam = $guruCabangId;
                    }
                }
            }
        }

        $cacheAttrKey = 'simanles.cabang_context.'.($user?->id ?? 'guest').'.'.$viewRole.'.'.$selectedCabangParam;
        if ($req->attributes->has($cacheAttrKey)) {
            return $req->attributes->get($cacheAttrKey);
        }

        $daftarCabang = $this->getCachedDaftarCabang();

        if (empty($daftarCabang)) {
            $fallback = [
                'id' => 'cab-ponokawan',
                'kode' => 'CAB-PNK',
                'nama' => 'Cabang Ponokawan',
                'alamat' => 'Jl. Raya Ponokawan No. 12, Krian, Sidoarjo',
                'pimpinan' => 'Pimpinan Cabang Ponokawan',
                'status' => 'aktif',
                'qr_auto_rotate' => true,
                'siswa_aktif' => 80,
                'guru_aktif' => 12,
                'kas_bersih' => 12550000,
                'utilisasi_slot' => 97.2,
            ];

            $result = [
                'viewRole' => $viewRole,
                'daftarCabang' => [$fallback],
                'currentCabang' => $fallback,
                'cabangId' => 'cab-ponokawan',
            ];
            $req->attributes->set($cacheAttrKey, $result);

            return $result;
        }

        $cabangCollection = collect($daftarCabang);
        $currentCabang = $cabangCollection->first(fn (array $c): bool => $c['kode'] === $selectedCabangParam || $c['id'] === $selectedCabangParam)
            ?? $cabangCollection->firstWhere('id', 'cab-ponokawan')
            ?? $daftarCabang[0];

        $result = [
            'viewRole' => $viewRole,
            'daftarCabang' => $daftarCabang,
            'currentCabang' => $currentCabang,
            'cabangId' => $currentCabang['id'],
        ];
        $req->attributes->set($cacheAttrKey, $result);

        return $result;
    }

    /**
     * Ambil daftar ringkasan cabang dari cache agar halaman admin & polling tidak mengulang 3 query.
     *
     * @return list<array<string, mixed>>
     */
    private function getCachedDaftarCabang(): array
    {
        return Cache::remember(self::SUMMARY_CACHE_KEY, self::SUMMARY_TTL_SECONDS, function (): array {
            $cabangs = Cabang::withCount([
                'siswa' => fn ($q) => $q->where('status', 'aktif'),
                'guru',
            ])->get();

            if ($cabangs->isEmpty()) {
                return [];
            }

            $kasSums = Transaksi::query()
                ->selectRaw('cabang_id, tipe, SUM(nominal) as total')
                ->groupBy('cabang_id', 'tipe')
                ->get();

            $kasByCabang = [];
            foreach ($kasSums as $row) {
                $kasByCabang[$row->cabang_id][$row->tipe] = (float) $row->total;
            }

            $pimpinanByCabang = User::query()
                ->where('role', 'cabang')
                ->whereNotNull('cabang_id')
                ->get(['id', 'name', 'cabang_id'])
                ->keyBy('cabang_id');

            return $cabangs->map(function ($c) use ($kasByCabang, $pimpinanByCabang): array {
                $guruCount = (int) $c->guru_count;
                $siswaCount = (int) $c->siswa_count;
                $slotTotal = max(1, $guruCount * 6);
                $utilisasi = round(($siswaCount / $slotTotal) * 100, 1);
                $kasMasuk = $kasByCabang[$c->id]['masuk'] ?? 0.0;
                $kasKeluar = $kasByCabang[$c->id]['keluar'] ?? 0.0;
                $pimpinanUser = $pimpinanByCabang->get($c->id);

                return [
                    'id' => $c->id,
                    'kode' => $c->kode,
                    'nama' => $c->nama,
                    'alamat' => $c->alamat,
                    'pimpinan' => $pimpinanUser ? $pimpinanUser->name : 'Pimpinan '.$c->nama,
                    'status' => $c->status,
                    'qr_auto_rotate' => (bool) ($c->qr_auto_rotate ?? true),
                    'siswa_aktif' => $siswaCount,
                    'guru_aktif' => $guruCount,
                    'kas_bersih' => $kasMasuk - $kasKeluar,
                    'utilisasi_slot' => min(100.0, $utilisasi),
                ];
            })->values()->all();
        });
    }
}
