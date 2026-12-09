<?php

namespace App\Http\Controllers;

use App\Models\PembayaranSpp;
use App\Models\Siswa;
use App\Services\CabangContextService;
use App\Services\SppService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SppController extends Controller
{
    /**
     * Halaman Tagihan & Pembayaran SPP Siswa.
     */
    public function index(Request $request, CabangContextService $contextService): View
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];

        $bulanSekarang = Carbon::now()->month;
        $tahunSekarang = Carbon::now()->year;

        $selectedBulan = (int) $request->query('bulan', $bulanSekarang);
        $selectedTahun = (int) $request->query('tahun', $tahunSekarang);
        $selectedStatus = $request->query('status', 'semua');

        $query = PembayaranSpp::with(['siswa:id,nama,jenjang,kelas,nama_ibu,no_telp_ortu', 'cabang:id,nama,kode'])
            ->where('bulan', $selectedBulan)
            ->where('tahun', $selectedTahun);

        if ($request->filled('cabang_id')) {
            $query->where('cabang_id', $request->query('cabang_id'));
        } elseif ($context['viewRole'] !== 'pusat') {
            $query->where('cabang_id', $cabangId);
        }

        if ($selectedStatus !== 'semua' && in_array($selectedStatus, ['belum_bayar', 'lunas'])) {
            $query->where('status', $selectedStatus);
        }

        if ($request->filled('q')) {
            $search = $request->query('q');
            $query->whereHas('siswa', function ($q) use ($search) {
                $q->whereLike('nama', "%{$search}%")
                    ->orWhereLike('nama_ibu', "%{$search}%");
            });
        }

        $sppList = $query->latest('id')->paginate(15)->withQueryString();

        // Statistik Periode Ini (1 query agregat)
        $baseStatQuery = PembayaranSpp::where('bulan', $selectedBulan)
            ->where('tahun', $selectedTahun);

        if ($request->filled('cabang_id')) {
            $baseStatQuery->where('cabang_id', $request->query('cabang_id'));
        } elseif ($context['viewRole'] !== 'pusat') {
            $baseStatQuery->where('cabang_id', $cabangId);
        }

        $statAgg = $baseStatQuery->toBase()->selectRaw("
            COUNT(*) as total_tagihan,
            COALESCE(SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END), 0) as total_lunas_count,
            COALESCE(SUM(CASE WHEN status = 'belum_bayar' THEN 1 ELSE 0 END), 0) as total_belum_bayar_count,
            COALESCE(SUM(CASE WHEN status = 'lunas' THEN nominal ELSE 0 END), 0) as nominal_lunas,
            COALESCE(SUM(CASE WHEN status = 'belum_bayar' THEN nominal ELSE 0 END), 0) as nominal_belum_bayar
        ")->first();

        $totalTagihan = (int) ($statAgg?->total_tagihan ?? 0);
        $totalLunasCount = (int) ($statAgg?->total_lunas_count ?? 0);
        $totalBelumBayarCount = (int) ($statAgg?->total_belum_bayar_count ?? 0);

        $nominalLunas = (float) ($statAgg?->nominal_lunas ?? 0);
        $nominalBelumBayar = (float) ($statAgg?->nominal_belum_bayar ?? 0);
        $nominalTotal = $nominalLunas + $nominalBelumBayar;

        $persentaseLunas = $nominalTotal > 0 ? round(($nominalLunas / $nominalTotal) * 100, 1) : 0;

        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $currentCabang = $context['currentCabang'];

        $now = now();
        $currentYear = (int) $now->year;
        $currentMonth = (int) $now->month;

        $siswaIds = $sppList->pluck('siswa_id')->unique()->filter();
        $unpaidBySiswa = $siswaIds->isEmpty()
            ? collect()
            : PembayaranSpp::whereIn('siswa_id', $siswaIds)
                ->where('status', 'belum_bayar')
                ->orderBy('tahun')
                ->orderBy('bulan')
                ->get(['id', 'siswa_id', 'bulan', 'tahun', 'nominal'])
                ->groupBy('siswa_id')
                ->map(function ($items) use ($namaBulanList, $currentYear, $currentMonth) {
                    return $items->map(function ($row) use ($namaBulanList, $currentYear, $currentMonth) {
                        $bulanNama = $namaBulanList[$row->bulan] ?? ('Bulan '.$row->bulan);
                        $tahun = (int) $row->tahun;
                        $bulan = (int) $row->bulan;
                        $isOverdue = $tahun < $currentYear || ($tahun === $currentYear && $bulan < $currentMonth);

                        return [
                            'id' => $row->id,
                            'bulan' => $bulan,
                            'tahun' => $tahun,
                            'label' => $bulanNama.' '.$tahun,
                            'short_label' => $tahun === $currentYear ? $bulanNama : $bulanNama.' '.$tahun,
                            'is_overdue' => $isOverdue,
                            'nominal' => (int) $row->nominal,
                        ];
                    })->values();
                });

        return view('admin.spp.index', compact(
            'sppList',
            'selectedBulan',
            'selectedTahun',
            'selectedStatus',
            'totalTagihan',
            'totalLunasCount',
            'totalBelumBayarCount',
            'nominalLunas',
            'nominalBelumBayar',
            'nominalTotal',
            'persentaseLunas',
            'namaBulanList',
            'currentCabang',
            'context',
            'unpaidBySiswa'
        ));
    }

    /**
     * Tampilan Slip Kwitansi Resmi Siap Cetak.
     */
    public function kwitansi(string $id): View
    {
        $spp = PembayaranSpp::with(['siswa', 'cabang'])->findOrFail($id);
        $this->assertCabangAccess($spp->cabang_id);

        return view('admin.spp.kwitansi', compact('spp'));
    }

    /**
     * Generate tagihan SPP bulanan idempoten.
     */
    public function generateBilling(Request $request, SppService $service): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'bulan' => 'required|integer|min:1|max:12',
            'tahun' => 'required|integer|min:2020|max:2040',
            'cabang_id' => 'nullable|string|exists:cabang,id',
        ]);

        $this->assertCabangAccess($validated['cabang_id'] ?? null);
        $targetCabangId = $request->user()?->role === 'cabang'
            ? $request->user()->cabang_id
            : ($validated['cabang_id'] ?? null);

        $result = $service->generateMonthlyBilling(
            (int) $validated['bulan'],
            (int) $validated['tahun'],
            $targetCabangId
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Tagihan SPP: {$result['created']} dibuat, {$result['skipped']} dilewati (sudah ada).",
                'data' => $result,
            ]);
        }

        return back()->with('success', "Generate tagihan SPP selesai ({$result['created']} dibuat, {$result['skipped']} dilewati).");
    }

    /**
     * Pelunasan SPP & penerbitan nomor kwitansi resmi.
     */
    public function bayar(Request $request, string $id, SppService $service): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nama_pembayar' => 'nullable|string|max:150',
            'tanggal_bayar' => 'nullable|date',
        ]);

        $existingSpp = PembayaranSpp::findOrFail($id);
        $this->assertCabangAccess($existingSpp->cabang_id);

        $spp = $service->bayar($id, $validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Pelunasan SPP berhasil. Nomor Kwitansi: {$spp->no_kwitansi}",
                'data' => [
                    'spp' => $spp,
                    'no_kwitansi' => $spp->no_kwitansi,
                    'wa_link' => $spp->generateWhatsAppLink(),
                ],
            ]);
        }

        return back()->with('success', "Pelunasan SPP berhasil. Kwitansi: {$spp->no_kwitansi}");
    }

    /**
     * Tandai kwitansi telah dikirimkan via WhatsApp.
     */
    public function markSent(Request $request, string $id, SppService $service): JsonResponse|RedirectResponse
    {
        $existingSpp = PembayaranSpp::findOrFail($id);
        $this->assertCabangAccess($existingSpp->cabang_id);

        $spp = $service->markSent($id);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status pengiriman kwitansi WhatsApp dicatat.',
                'data' => $spp,
            ]);
        }

        return back()->with('success', 'Status pengiriman kwitansi WhatsApp dicatat.');
    }
}
