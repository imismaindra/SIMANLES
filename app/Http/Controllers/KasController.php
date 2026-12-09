<?php

namespace App\Http\Controllers;

use App\Models\PembayaranSpp;
use App\Models\Transaksi;
use App\Services\CabangContextService;
use App\Services\KasService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class KasController extends Controller
{
    /**
     * Halaman Buku Kas & Keuangan Cabang.
     */
    public function index(Request $request, CabangContextService $contextService, KasService $service): View
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];

        $selectedBulan = $request->filled('bulan') ? (int) $request->query('bulan') : Carbon::now()->month;
        $selectedTahun = $request->filled('tahun') ? (int) $request->query('tahun') : Carbon::now()->year;
        $selectedTipe = $request->query('tipe', 'semua');
        $selectedKategori = $request->query('kategori', 'semua');

        $query = Transaksi::where('cabang_id', $cabangId);

        if ($selectedTahun && $selectedBulan) {
            $periodStart = Carbon::create($selectedTahun, $selectedBulan, 1)->startOfMonth();
            $nextPeriodStart = (clone $periodStart)->addMonth();
            $query->where('tanggal', '>=', $periodStart->toDateString())
                ->where('tanggal', '<', $nextPeriodStart->toDateString());
        } elseif ($selectedTahun) {
            $query->where('tanggal', '>=', "{$selectedTahun}-01-01")
                ->where('tanggal', '<', ($selectedTahun + 1).'-01-01');
        } elseif ($selectedBulan) {
            $query->whereMonth('tanggal', $selectedBulan);
        }
        if ($selectedTipe !== 'semua' && in_array($selectedTipe, ['masuk', 'keluar'])) {
            $query->where('tipe', $selectedTipe);
        }
        if ($selectedKategori !== 'semua' && ! empty($selectedKategori)) {
            $query->where('kategori', $selectedKategori);
        }

        $transaksiList = $query->orderBy('tanggal', 'desc')->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // Rekapitulasi Laba Rugi periode ini
        $rekap = $service->getRekapLabaRugi($cabangId, $selectedBulan, $selectedTahun);

        // Kategori-kategori yang sudah ada di database untuk filter
        $kategoriList = Transaksi::where('cabang_id', $cabangId)
            ->whereNotNull('kategori')
            ->distinct()
            ->pluck('kategori')
            ->filter()
            ->values()
            ->all();

        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $currentCabang = $context['currentCabang'];

        return view('admin.kas.index', compact(
            'transaksiList',
            'rekap',
            'kategoriList',
            'selectedBulan',
            'selectedTahun',
            'selectedTipe',
            'selectedKategori',
            'namaBulanList',
            'currentCabang',
            'context'
        ));
    }

    /**
     * Catat mutasi kas masuk / keluar di cabang.
     */
    public function store(Request $request, KasService $service): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'cabang_id' => 'required|string|exists:cabang,id',
            'tipe' => 'required|in:masuk,keluar',
            'kategori' => 'required|string|max:80',
            'nominal' => 'required|numeric|min:1',
            'keterangan' => 'required|string',
            'tanggal' => 'nullable|date',
        ]);

        $transaksi = $service->catat(
            $validated['cabang_id'],
            $validated['tipe'],
            $validated['kategori'],
            (float) $validated['nominal'],
            $validated['keterangan'],
            $validated['tanggal'] ?? null
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Transaksi buku kas berhasil dicatat.',
                'data' => $transaksi,
            ], 201);
        }

        return back()->with('success', 'Transaksi kas berhasil dicatat.');
    }

    /**
     * Rekapitulasi Laba Rugi Cabang.
     */
    public function rekap(Request $request, KasService $service): JsonResponse
    {
        $cabangId = $request->query('cabang_id');
        $bulan = $request->query('bulan') ? (int) $request->query('bulan') : null;
        $tahun = $request->query('tahun') ? (int) $request->query('tahun') : null;

        if (! $cabangId) {
            return response()->json(['error' => 'cabang_id parameter wajib diisi.'], 400);
        }

        $rekap = $service->getRekapLabaRugi($cabangId, $bulan, $tahun);

        return response()->json([
            'success' => true,
            'data' => $rekap,
        ]);
    }

    /**
     * Unduh laporan keuangan bulanan (SPP siswa, kas masuk, pengeluaran & saldo) dalam format PDF.
     */
    public function downloadPdf(Request $request, CabangContextService $contextService): Response
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];
        $this->assertCabangAccess($cabangId);

        $selectedBulan = max(1, min(12, (int) $request->query('bulan', Carbon::now()->month)));
        $selectedTahun = max(2020, min(2040, (int) $request->query('tahun', Carbon::now()->year)));

        $periodStart = Carbon::create($selectedTahun, $selectedBulan, 1)->startOfMonth();
        $nextPeriodStart = (clone $periodStart)->addMonth();

        $transaksiList = Transaksi::where('cabang_id', $cabangId)
            ->where('tanggal', '>=', $periodStart->toDateString())
            ->where('tanggal', '<', $nextPeriodStart->toDateString())
            ->orderBy('tanggal', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        $rincianMasuk = $transaksiList->where('tipe', 'masuk')
            ->groupBy('kategori')
            ->map(fn ($items) => (float) $items->sum('nominal'))
            ->all();

        $rincianKeluar = $transaksiList->where('tipe', 'keluar')
            ->groupBy('kategori')
            ->map(fn ($items) => (float) $items->sum('nominal'))
            ->all();

        $totalMasuk = array_sum($rincianMasuk);
        $totalKeluar = array_sum($rincianKeluar);
        $rincianKategori = [];
        foreach ($rincianMasuk as $kat => $nom) {
            $rincianKategori[$kat] = ($rincianKategori[$kat] ?? 0.0) + $nom;
        }
        foreach ($rincianKeluar as $kat => $nom) {
            $rincianKategori[$kat] = ($rincianKategori[$kat] ?? 0.0) + $nom;
        }

        $rekap = [
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'saldo_bersih' => $totalMasuk - $totalKeluar,
            'rincian_kategori' => $rincianKategori,
        ];

        $sppList = PembayaranSpp::with('siswa:id,nama,jenjang,kelas')
            ->where('cabang_id', $cabangId)
            ->where('bulan', $selectedBulan)
            ->where('tahun', $selectedTahun)
            ->orderByRaw("CASE WHEN status = 'lunas' THEN 0 ELSE 1 END")
            ->orderBy('tanggal_bayar', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $sppSummary = [
            'total_tagihan' => $sppList->count(),
            'lunas_count' => $sppList->where('status', 'lunas')->count(),
            'belum_bayar_count' => $sppList->where('status', '!=', 'lunas')->count(),
            'nominal_lunas' => (float) $sppList->where('status', 'lunas')->sum('nominal'),
            'nominal_belum_bayar' => (float) $sppList->where('status', '!=', 'lunas')->sum('nominal'),
            'nominal_total' => (float) $sppList->sum('nominal'),
        ];

        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $namaBulan = $namaBulanList[$selectedBulan] ?? (string) $selectedBulan;
        $currentCabang = $context['currentCabang'];
        $cabangSlug = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) ($currentCabang['nama'] ?? 'cabang')));
        $filename = "laporan-keuangan-{$cabangSlug}-{$namaBulan}-{$selectedTahun}.pdf";

        $pdf = Pdf::loadView('admin.kas.laporan-pdf', [
            'currentCabang' => $currentCabang,
            'namaBulan' => $namaBulan,
            'selectedBulan' => $selectedBulan,
            'selectedTahun' => $selectedTahun,
            'rekap' => $rekap,
            'rincianMasuk' => $rincianMasuk,
            'rincianKeluar' => $rincianKeluar,
            'transaksiList' => $transaksiList,
            'sppList' => $sppList,
            'sppSummary' => $sppSummary,
            'printedAt' => Carbon::now()->locale('id')->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }
}
