<?php

namespace App\Services;

use App\Models\Transaksi;
use Illuminate\Support\Carbon;

class KasService
{
    /**
     * Catat mutasi kas masuk atau keluar.
     */
    public function catat(
        string $cabangId,
        string $tipe,
        string $kategori,
        float $nominal,
        string $keterangan,
        ?string $tanggal = null,
        ?string $referensiId = null
    ): Transaksi {
        return Transaksi::create([
            'cabang_id' => $cabangId,
            'tipe' => $tipe,
            'kategori' => $kategori,
            'nominal' => $nominal,
            'keterangan' => $keterangan,
            'tanggal' => $tanggal ?? now()->toDateString(),
            'referensi_id' => $referensiId,
        ]);
    }

    /**
     * Hitung rekapitulasi laba rugi cabang pada periode tertentu.
     *
     * @return array{total_masuk: float, total_keluar: float, saldo_bersih: float, rincian_kategori: array<string, float>}
     */
    public function getRekapLabaRugi(string $cabangId, ?int $bulan = null, ?int $tahun = null): array
    {
        $query = Transaksi::query()->where('cabang_id', $cabangId);

        if ($tahun && $bulan) {
            $start = Carbon::create($tahun, $bulan, 1)->startOfMonth();
            $nextStart = (clone $start)->addMonth();
            $query->where('tanggal', '>=', $start->toDateString())
                ->where('tanggal', '<', $nextStart->toDateString());
        } elseif ($tahun) {
            $query->where('tanggal', '>=', "{$tahun}-01-01")
                ->where('tanggal', '<', ($tahun + 1).'-01-01');
        } elseif ($bulan) {
            $query->whereMonth('tanggal', $bulan);
        }

        $grouped = $query
            ->selectRaw('tipe, kategori, SUM(nominal) as total')
            ->groupBy('tipe', 'kategori')
            ->get();

        $totalMasuk = 0.0;
        $totalKeluar = 0.0;
        $rincianKategori = [];

        foreach ($grouped as $row) {
            $amount = (float) $row->total;
            if ($row->tipe === 'masuk') {
                $totalMasuk += $amount;
            } elseif ($row->tipe === 'keluar') {
                $totalKeluar += $amount;
            }

            $k = $row->kategori;
            $rincianKategori[$k] = ($rincianKategori[$k] ?? 0.0) + $amount;
        }

        return [
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'saldo_bersih' => $totalMasuk - $totalKeluar,
            'rincian_kategori' => $rincianKategori,
        ];
    }
}
