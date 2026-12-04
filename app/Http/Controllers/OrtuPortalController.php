<?php

namespace App\Http\Controllers;

use App\Models\CatatanBelajar;
use App\Models\Siswa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class OrtuPortalController extends Controller
{
    /**
     * Halaman Dashboard Orang Tua: profil anak, capaian hari ini & ringkasan statistik.
     */
    public function index(Request $request): View
    {
        [$anakList, $selectedAnak] = $this->resolveAnak($request);

        $todayNote = null;
        $stats = [
            'total' => 0,
            'sangat_baik' => 0,
            'baik' => 0,
            'cukup' => 0,
            'perlu_pendampingan' => 0,
            'sakit' => 0,
            'izin' => 0,
            'tidak_masuk' => 0,
        ];

        if ($selectedAnak) {
            $today = now()->toDateString();
            $tomorrow = now()->copy()->addDay()->toDateString();

            $todayNote = CatatanBelajar::with('guru')
                ->where('siswa_id', $selectedAnak->id)
                ->where('tanggal', '>=', $today)
                ->where('tanggal', '<', $tomorrow)
                ->first();

            $counts = CatatanBelajar::query()
                ->where('siswa_id', $selectedAnak->id)
                ->selectRaw('capaian, COUNT(*) as total')
                ->groupBy('capaian')
                ->pluck('total', 'capaian');

            $stats = [
                'total' => (int) $counts->sum(),
                'sangat_baik' => (int) ($counts['sangat_baik'] ?? 0),
                'baik' => (int) ($counts['baik'] ?? 0),
                'cukup' => (int) ($counts['cukup'] ?? 0),
                'perlu_pendampingan' => (int) ($counts['perlu_pendampingan'] ?? 0),
                'sakit' => (int) ($counts['sakit'] ?? 0),
                'izin' => (int) ($counts['izin'] ?? 0),
                'tidak_masuk' => (int) ($counts['tidak_masuk'] ?? 0),
            ];
        }

        return view('ortu.dashboard', compact(
            'anakList',
            'selectedAnak',
            'todayNote',
            'stats'
        ));
    }

    /**
     * Halaman Riwayat Capaian Belajar Harian Anak (filter bulan & tahun).
     */
    public function riwayat(Request $request): View
    {
        [$anakList, $selectedAnak] = $this->resolveAnak($request);

        $selectedBulan = $request->filled('bulan') ? (int) $request->query('bulan') : null;
        $selectedTahun = $request->filled('tahun') ? (int) $request->query('tahun') : (int) now()->year;

        $catatanList = collect();
        $stats = [
            'total' => 0,
            'sangat_baik' => 0,
            'baik' => 0,
            'cukup' => 0,
            'perlu_pendampingan' => 0,
            'sakit' => 0,
            'izin' => 0,
            'tidak_masuk' => 0,
        ];

        if ($selectedAnak) {
            $query = CatatanBelajar::with(['guru', 'cabang'])
                ->where('siswa_id', $selectedAnak->id);

            if ($selectedBulan) {
                $monthStart = now()->setDate($selectedTahun, $selectedBulan, 1)->toDateString();
                $nextMonthStart = now()->setDate($selectedTahun, $selectedBulan, 1)->addMonth()->toDateString();
                $query->where('tanggal', '>=', $monthStart)->where('tanggal', '<', $nextMonthStart);
            }

            $catatanList = $query->orderBy('tanggal', 'desc')->orderBy('created_at', 'desc')->get();
            $stats = $this->computeStats($catatanList);
        }

        return view('ortu.riwayat', compact(
            'anakList',
            'selectedAnak',
            'selectedBulan',
            'selectedTahun',
            'catatanList',
            'stats'
        ));
    }

    /**
     * @return array{0: Collection<int, Siswa>, 1: ?Siswa}
     */
    private function resolveAnak(Request $request): array
    {
        $user = Auth::user();

        $anakList = Siswa::with(['guru', 'cabang'])
            ->where('parent_user_id', $user->id)
            ->orderBy('nama', 'asc')
            ->get();

        if ($anakList->isEmpty() && ! empty($user->no_pegawai)) {
            $anakList = Siswa::with(['guru', 'cabang'])
                ->where('no_telp_ortu', $user->no_pegawai)
                ->orderBy('nama', 'asc')
                ->get();

            if ($anakList->isNotEmpty()) {
                Siswa::whereIn('id', $anakList->pluck('id'))->update(['parent_user_id' => $user->id]);
            }
        }

        $selectedAnakId = $request->query('siswa_id');
        $selectedAnak = $anakList->firstWhere('id', $selectedAnakId) ?? $anakList->first();

        return [$anakList, $selectedAnak];
    }

    /**
     * @param  Collection<int, CatatanBelajar>  $notes
     * @return array<string, int>
     */
    private function computeStats(Collection $notes): array
    {
        return [
            'total' => $notes->count(),
            'sangat_baik' => $notes->where('capaian', 'sangat_baik')->count(),
            'baik' => $notes->where('capaian', 'baik')->count(),
            'cukup' => $notes->where('capaian', 'cukup')->count(),
            'perlu_pendampingan' => $notes->where('capaian', 'perlu_pendampingan')->count(),
            'sakit' => $notes->where('capaian', 'sakit')->count(),
            'izin' => $notes->where('capaian', 'izin')->count(),
            'tidak_masuk' => $notes->where('capaian', 'tidak_masuk')->count(),
        ];
    }
}
