<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Cabang;
use App\Models\Guru;
use App\Models\QrToken;
use App\Services\CabangContextService;
use App\Services\PresensiService;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PresensiController extends Controller
{
    /**
     * Halaman Presensi Guru, Layar QR Code Dinamis & Riwayat Kehadiran.
     */
    public function index(Request $request, CabangContextService $contextService, PresensiService $presensiService): View|RedirectResponse
    {
        // Guru diarahkan ke halaman scanner mandiri (bukan layar kiosk generator cabang)
        if (Auth::user()?->role === 'guru') {
            return redirect()->route('presensi.scanner');
        }

        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];
        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();
        $filterTanggal = $request->query('tanggal', $today);

        // Ambil atau generate QR Token aktif (default mode: auto)
        $activeQr = QrToken::where('cabang_id', $cabangId)
            ->where('expires_at', '>', Carbon::now())
            ->latest('created_at')
            ->first();

        if (! $activeQr) {
            $activeQr = $presensiService->generateQrToken($cabangId, 'auto', 60);
        }

        // Generate scan URL & Real SVG QR Code
        $scanUrl = route('presensi.scanner', ['token' => $activeQr->token, 'cabang_id' => $cabangId]);
        $qrSvg = $this->renderQrSvg($scanUrl, 220);

        // Daftar Guru di Cabang ini
        $guruCabang = Guru::query()
            ->select(['id', 'nama', 'no_pegawai', 'jenjang'])
            ->where('is_active', true)
            ->forCabang($cabangId)
            ->orderBy('nama', 'asc')
            ->get();

        // Absensi Hari Ini
        $absensiHariIni = Absensi::with('guru:id,nama,no_pegawai')
            ->where('cabang_id', $cabangId)
            ->where('tanggal', '>=', $today)
            ->where('tanggal', '<', $tomorrow)
            ->orderBy('jam_datang', 'desc')
            ->get();

        // Riwayat Absensi (Bisa difilter tanggal, atau hari-hari sebelumnya)
        $riwayatQuery = Absensi::with('guru:id,nama,no_pegawai')
            ->where('cabang_id', $cabangId);

        if ($request->filled('guru_id')) {
            $riwayatQuery->where('guru_id', $request->query('guru_id'));
        }

        if ($request->filled('tanggal_dari') && $request->filled('tanggal_sampai')) {
            $dari = Carbon::parse($request->query('tanggal_dari'))->toDateString();
            $sampaiNext = Carbon::parse($request->query('tanggal_sampai'))->addDay()->toDateString();
            $riwayatQuery->where('tanggal', '>=', $dari)->where('tanggal', '<', $sampaiNext);
        } elseif ($request->filled('tanggal')) {
            $targetTgl = Carbon::parse($request->query('tanggal'))->toDateString();
            $nextTgl = Carbon::parse($targetTgl)->addDay()->toDateString();
            $riwayatQuery->where('tanggal', '>=', $targetTgl)->where('tanggal', '<', $nextTgl);
        } else {
            $riwayatQuery->where('tanggal', '<', $today);
        }

        $riwayatAbsensi = $riwayatQuery->orderBy('tanggal', 'desc')
            ->orderBy('jam_datang', 'desc')
            ->take(30)
            ->get();

        // Statistik Kehadiran Terintegrasi Jadwal (hitung dari data hari ini yang sudah dimuat)
        $summary = $presensiService->getHariIniSummary($cabangId, $absensiHariIni);
        $totalGuruBertugas = $summary['totalGuruBertugas'];
        $totalGuruCabang = $summary['totalGuruCabang'];
        $totalGuruTerjadwal = $summary['totalGuruTerjadwal'];
        $sudahDatang = $summary['sudahDatang'];
        $sudahPulang = $summary['sudahPulang'];
        $sedangMengajar = $summary['sedangMengajar'];
        $izinSakit = $summary['izinSakit'];
        $belumHadir = $summary['belumHadir'];
        $persentaseKehadiran = $summary['persentaseKehadiran'];
        $currentCabang = $context['currentCabang'];
        $qrAutoRotate = (bool) ($currentCabang['qr_auto_rotate'] ?? true);

        return view('admin.presensi.index', compact(
            'activeQr',
            'qrAutoRotate',
            'qrSvg',
            'scanUrl',
            'guruCabang',
            'absensiHariIni',
            'riwayatAbsensi',
            'totalGuruBertugas',
            'totalGuruCabang',
            'totalGuruTerjadwal',
            'sudahDatang',
            'sudahPulang',
            'sedangMengajar',
            'izinSakit',
            'belumHadir',
            'persentaseKehadiran',
            'today',
            'filterTanggal',
            'currentCabang',
            'context'
        ));
    }

    /**
     * Halaman Scanner Mandiri untuk Guru (Mobile/Desktop Web).
     */
    public function scannerPage(Request $request, CabangContextService $contextService): View
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];
        $token = $request->query('token');
        $loggedGuru = Auth::user()?->resolveGuru();

        $guruList = Guru::query()
            ->select(['id', 'nama', 'no_pegawai', 'jenjang'])
            ->where('is_active', true)
            ->forCabang($cabangId)
            ->orderBy('nama', 'asc')
            ->get();

        // Jika tidak ada di cabang ini (misal pusat), ambil semua guru aktif
        if ($guruList->isEmpty()) {
            $guruList = Guru::query()
                ->select(['id', 'nama', 'no_pegawai', 'jenjang'])
                ->where('is_active', true)
                ->orderBy('nama', 'asc')
                ->get();
        }

        // Ambil riwayat presensi mandiri guru yang sedang login (UC-08 / UC-09)
        $riwayatPresensi = collect();
        $activePrivateSession = null;
        $privateStudents = collect();

        if ($loggedGuru) {
            $riwayatPresensi = Absensi::with('cabang')
                ->where('guru_id', $loggedGuru->id)
                ->orderBy('tanggal', 'desc')
                ->orderBy('jam_datang', 'desc')
                ->take(15)
                ->get();

            if ($loggedGuru->isPrivate()) {
                $activePrivateSession = Absensi::where('guru_id', $loggedGuru->id)
                    ->where('metode', 'private_gps')
                    ->whereNull('jam_pulang')
                    ->latest('jam_datang')
                    ->first();

                $privateStudents = $loggedGuru->siswa()
                    ->where('status', 'aktif')
                    ->orderBy('nama', 'asc')
                    ->get(['id', 'nama', 'jenjang', 'kelas']);
            }
        }

        $currentCabang = $context['currentCabang'];

        return view('admin.presensi.scan', compact(
            'token',
            'guruList',
            'currentCabang',
            'context',
            'loggedGuru',
            'riwayatPresensi',
            'activePrivateSession',
            'privateStudents'
        ));
    }

    /**
     * Polling data realtime presensi hari ini untuk layar cabang/kiosk.
     */
    public function liveData(Request $request, PresensiService $service, CabangContextService $contextService): JsonResponse
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];
        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();

        $absensiHariIniModels = Absensi::with('guru:id,nama,no_pegawai')
            ->where('cabang_id', $cabangId)
            ->where('tanggal', '>=', $today)
            ->where('tanggal', '<', $tomorrow)
            ->orderBy('jam_datang', 'desc')
            ->get();

        $summary = $service->getHariIniSummary($cabangId, $absensiHariIniModels);

        $absensiHariIni = $absensiHariIniModels->map(function ($item) {
            $diffMinutes = null;
            if ($item->jam_datang && $item->jam_pulang) {
                $diffMinutes = (int) $item->jam_datang->diffInMinutes($item->jam_pulang);
            }

            $statusLabel = 'Hadir';
            if ($item->status && $item->status !== 'hadir') {
                $statusLabel = ucfirst($item->status);
            } elseif ($item->jam_pulang) {
                $statusLabel = 'Selesai';
            } elseif ($item->jam_datang) {
                $statusLabel = 'Mengajar';
            }

            return [
                'id' => $item->id,
                'guru_nama' => $item->guru->nama ?? 'Guru',
                'no_pegawai' => $item->guru->no_pegawai ?? '-',
                'jam_datang' => $item->jam_datang ? $item->jam_datang->format('H:i:s') : null,
                'jam_pulang' => $item->jam_pulang ? $item->jam_pulang->format('H:i:s') : null,
                'durasi_menit' => $diffMinutes,
                'status' => $statusLabel,
                'validitas' => $item->validitas,
                'keterangan_validitas' => $item->keterangan_validitas,
                'raw_status' => $item->status ?? 'hadir',
                'metode' => $item->metode ?? 'qr',
                'lokasi_mulai' => $item->lokasi_mulai,
                'lokasi_terakhir' => $item->lokasi_terakhir,
                'lokasi_selesai' => $item->lokasi_selesai,
                'keterangan' => $item->keterangan,
            ];
        });

        // Scan paling baru dalam 15 detik terakhir (dari data yang sudah dimuat, 0 query tambahan)
        $cutoff = Carbon::now()->subSeconds(15);
        $latestScan = $absensiHariIniModels
            ->filter(fn ($item) => $item->updated_at && $item->updated_at->greaterThanOrEqualTo($cutoff))
            ->sortByDesc('updated_at')
            ->first();

        $latestScanData = null;
        if ($latestScan) {
            $tipe = ($latestScan->jam_pulang && $latestScan->jam_pulang->diffInSeconds(Carbon::now()) < 15) ? 'pulang' : 'datang';
            $latestScanData = [
                'guru_nama' => $latestScan->guru->nama ?? 'Guru',
                'tipe' => $tipe,
                'jam' => $tipe === 'pulang' ? $latestScan->jam_pulang?->format('H:i:s') : $latestScan->jam_datang?->format('H:i:s'),
            ];
        }

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'absensiHariIni' => $absensiHariIni,
            'latestScan' => $latestScanData,
        ]);
    }

    /**
     * Proses scan QR dari form web admin / simulasi guru.
     */
    public function scanWeb(Request $request, PresensiService $service): RedirectResponse
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'guru_id' => 'required|string|exists:guru,id',
            'tipe' => 'nullable|string|in:auto,datang,pulang',
        ]);

        try {
            $result = $service->scan($validated['token'], $validated['guru_id'], $validated['tipe'] ?? null);

            return back()->with('success', "Presensi {$result['tipe']} berhasil dicatat untuk {$result['guru_nama']} pukul {$result['jam']} WIB.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (Exception $e) {
            return back()->withErrors(['token' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Simpan presensi manual oleh admin (Hadir/Izin/Sakit/Alpa).
     */
    public function storeManual(Request $request, PresensiService $service, CabangContextService $contextService): RedirectResponse
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];

        $validated = $request->validate([
            'guru_id' => 'required|string|exists:guru,id',
            'tanggal' => 'required|date',
            'status' => 'required|string|in:hadir,izin,sakit,alpa',
            'jam_datang' => 'nullable|date_format:H:i',
            'jam_pulang' => 'nullable|date_format:H:i',
            'keterangan' => 'nullable|string|max:255',
        ]);

        try {
            $guru = Guru::findOrFail($validated['guru_id']);
            $service->recordManual(
                cabangId: $cabangId,
                guruId: $validated['guru_id'],
                tanggal: $validated['tanggal'],
                status: $validated['status'],
                jamDatang: $validated['jam_datang'] ?? null,
                jamPulang: $validated['jam_pulang'] ?? null,
                keterangan: $validated['keterangan'] ?? null
            );

            return back()->with('success', "Presensi manual ({$validated['status']}) untuk {$guru->nama} berhasil disimpan.");
        } catch (Exception $e) {
            return back()->withErrors(['manual' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Update validasi presensi secara manual oleh Admin/Cabang (override sistem).
     */
    public function updateValidasi(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'status_validasi' => 'required|in:valid,tidak_valid',
            'alasan_validasi' => 'nullable|string|max:255',
        ]);

        $absensi = Absensi::findOrFail($id);
        $this->assertCabangAccess($absensi->cabang_id);
        $absensi->update([
            'status_validasi' => $validated['status_validasi'],
            'is_manual_override' => true,
            'alasan_validasi' => $validated['alasan_validasi'] ?: 'Divalidasi manual oleh Pimpinan Cabang',
        ]);

        return back()->with('success', 'Status validasi kehadiran guru berhasil diperbarui.');
    }

    /**
     * Generate QR Token dinamis berumur pendek (default 60 detik).
     */
    public function generateQr(Request $request, PresensiService $service): JsonResponse
    {
        $validated = $request->validate([
            'cabang_id' => 'required|string|exists:cabang,id',
            'tipe' => 'nullable|string|in:auto,datang,pulang',
            'duration' => 'nullable|integer|min:10|max:180',
        ]);

        $this->assertCabangAccess($validated['cabang_id']);

        $tipe = $validated['tipe'] ?? 'auto';
        $duration = (int) ($validated['duration'] ?? 60);

        $qr = $service->generateQrToken($validated['cabang_id'], $tipe, $duration);
        $qrAutoRotate = (bool) (Cabang::where('id', $validated['cabang_id'])->value('qr_auto_rotate') ?? true);
        $scanUrl = route('presensi.scanner', ['token' => $qr->token, 'cabang_id' => $qr->cabang_id]);
        $qrSvg = $this->renderQrSvg($scanUrl, 240);

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $qr->token,
                'tipe' => $qr->tipe,
                'qr_auto_rotate' => $qrAutoRotate,
                'expires_at' => $qr->expires_at->toIso8601String(),
                'expires_in_seconds' => $qrAutoRotate ? $duration : 0,
                'qr_svg' => $qrSvg,
                'scan_url' => $scanUrl,
            ],
        ]);
    }

    /**
     * Proses scan QR token mandiri guru (API).
     */
    public function scan(Request $request, PresensiService $service): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'guru_id' => 'required|string|exists:guru,id',
            'tipe' => 'nullable|string|in:auto,datang,pulang',
        ]);

        try {
            $result = $service->scan($validated['token'], $validated['guru_id'], $validated['tipe'] ?? null);

            return response()->json([
                'success' => true,
                'message' => "Presensi {$result['tipe']} berhasil dicatat untuk {$result['guru_nama']} pukul {$result['jam']} WIB.",
                'data' => $result,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * API cek status presensi guru hari ini.
     */
    public function guruStatus(Request $request, PresensiService $service, CabangContextService $contextService): JsonResponse
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];
        $guruId = $request->query('guru_id');

        if (! $guruId) {
            return response()->json(['success' => false, 'message' => 'Guru ID required'], 400);
        }

        $status = $service->getGuruTodayStatus($guruId, $cabangId);

        return response()->json([
            'success' => true,
            'data' => $status,
        ]);
    }

    /**
     * Halaman Riwayat Kehadiran Presensi Guru (Akses terpisah untuk Guru dan Manajemen).
     */
    public function riwayat(Request $request, CabangContextService $contextService): View
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];
        $user = Auth::user();
        $isGuru = $user?->role === 'guru';
        $loggedGuru = $isGuru ? $user?->resolveGuru() : null;

        $baseQuery = Absensi::query();

        if ($isGuru && $loggedGuru) {
            $baseQuery->where('absensi.guru_id', $loggedGuru->id);
        } else {
            if ($request->filled('cabang_id')) {
                $baseQuery->where('absensi.cabang_id', $request->query('cabang_id'));
            } elseif ($context['viewRole'] !== 'pusat') {
                $baseQuery->where('absensi.cabang_id', $cabangId);
            }

            if ($request->filled('guru_id')) {
                $baseQuery->where('absensi.guru_id', $request->query('guru_id'));
            }
        }

        if ($request->filled('bulan') && $request->filled('tahun')) {
            $start = Carbon::create((int) $request->query('tahun'), (int) $request->query('bulan'), 1)->startOfMonth();
            $nextStart = (clone $start)->addMonth();
            $baseQuery->where('absensi.tanggal', '>=', $start->toDateString())
                ->where('absensi.tanggal', '<', $nextStart->toDateString());
        } else {
            if ($request->filled('bulan')) {
                $baseQuery->whereMonth('absensi.tanggal', $request->query('bulan'));
            }
            if ($request->filled('tahun')) {
                $baseQuery->where('absensi.tanggal', '>=', ((int) $request->query('tahun')).'-01-01')
                    ->where('absensi.tanggal', '<', ((int) $request->query('tahun') + 1).'-01-01');
            }
        }

        $riwayatPresensi = (clone $baseQuery)
            ->with(['guru:id,nama,no_pegawai,jenjang,tipe_guru', 'cabang:id,nama,kode'])
            ->orderBy('absensi.tanggal', 'desc')
            ->orderBy('absensi.jam_datang', 'desc')
            ->paginate(25)
            ->withQueryString();

        $statAgg = (clone $baseQuery)
            ->toBase()
            ->selectRaw('
                COUNT(*) as total_hadir,
                COALESCE(SUM(CASE WHEN absensi.jam_pulang IS NOT NULL THEN 1 ELSE 0 END), 0) as total_selesai,
                COALESCE(SUM(CASE WHEN absensi.jam_datang IS NOT NULL AND absensi.jam_pulang IS NULL THEN 1 ELSE 0 END), 0) as total_aktif_mengajar,
                AVG(CASE WHEN absensi.jam_datang IS NOT NULL AND absensi.jam_pulang IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, absensi.jam_datang, absensi.jam_pulang) END) as avg_durasi
            ')
            ->first();

        $totalHadir = (int) ($statAgg?->total_hadir ?? 0);
        $totalSelesai = (int) ($statAgg?->total_selesai ?? 0);
        $totalAktifMengajar = (int) ($statAgg?->total_aktif_mengajar ?? 0);
        $avgDurasi = (int) round((float) ($statAgg?->avg_durasi ?? 0));

        $daftarGuru = ! $isGuru
            ? Guru::query()
                ->select(['id', 'nama', 'no_pegawai', 'jenjang'])
                ->where('is_active', true)
                ->forCabang($cabangId)
                ->orderBy('nama', 'asc')
                ->get()
            : collect();

        $rekapBulananGuru = collect();

        if (! $isGuru) {
            $manualOverrideSql = "(absensi.is_manual_override = 1 AND absensi.status_validasi IS NOT NULL AND absensi.status_validasi <> '')";
            $validCaseSql = "({$manualOverrideSql} AND absensi.status_validasi = 'valid')
                OR (NOT {$manualOverrideSql} AND absensi.jam_datang IS NOT NULL AND (
                    (absensi.metode = 'private_gps' AND absensi.jam_pulang IS NOT NULL AND absensi.lokasi_mulai IS NOT NULL AND absensi.lokasi_mulai <> '')
                    OR (COALESCE(absensi.metode, '') <> 'private_gps' AND absensi.jam_pulang IS NOT NULL AND TIME(absensi.jam_datang) <= '18:00:59' AND TIME(absensi.jam_pulang) >= '20:00:00')
                ))";
            $tidakValidCaseSql = "({$manualOverrideSql} AND absensi.status_validasi = 'tidak_valid')
                OR (NOT {$manualOverrideSql} AND (
                    absensi.jam_datang IS NULL
                    OR (absensi.metode = 'private_gps' AND absensi.jam_pulang IS NOT NULL AND (absensi.lokasi_mulai IS NULL OR absensi.lokasi_mulai = ''))
                    OR (COALESCE(absensi.metode, '') <> 'private_gps' AND (
                        (absensi.jam_pulang IS NULL AND TIME(absensi.jam_datang) > '18:00:59')
                        OR (absensi.jam_pulang IS NOT NULL AND (TIME(absensi.jam_datang) > '18:00:59' OR TIME(absensi.jam_pulang) < '20:00:00'))
                    ))
                ))";

            $rekapRows = (clone $baseQuery)
                ->toBase()
                ->leftJoin('guru', 'guru.id', '=', 'absensi.guru_id')
                ->selectRaw("
                    COALESCE(DATE_FORMAT(absensi.tanggal, '%Y-%m'), 'lainnya') as month_key,
                    absensi.guru_id,
                    COALESCE(guru.nama, 'Guru') as guru_nama,
                    guru.jenjang as guru_jenjang,
                    COALESCE(SUM(CASE WHEN {$validCaseSql} THEN 1 ELSE 0 END), 0) as valid_count,
                    COALESCE(SUM(CASE WHEN {$tidakValidCaseSql} THEN 1 ELSE 0 END), 0) as tidak_valid_count,
                    COUNT(*) as total_count
                ")
                ->groupByRaw("COALESCE(DATE_FORMAT(absensi.tanggal, '%Y-%m'), 'lainnya'), absensi.guru_id, guru.nama, guru.jenjang")
                ->get();

            $rekapBulananGuru = $rekapRows
                ->groupBy('month_key')
                ->sortKeysDesc()
                ->map(function ($monthItems, $monthKey) {
                    $firstDate = ($monthKey !== 'lainnya')
                        ? Carbon::createFromFormat('!Y-m', $monthKey)
                        : null;

                    $gurus = $monthItems
                        ->map(fn ($row) => [
                            'guru_id' => $row->guru_id,
                            'nama' => $row->guru_nama ?? 'Guru',
                            'kualifikasi' => $row->guru_jenjang,
                            'valid' => (int) $row->valid_count,
                            'tidak_valid' => (int) $row->tidak_valid_count,
                            'total' => (int) $row->total_count,
                        ])
                        ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
                        ->values();

                    return [
                        'month_key' => $monthKey,
                        'month_label' => $firstDate ? $firstDate->locale('id')->translatedFormat('F Y') : 'Lainnya',
                        'bulan' => $firstDate?->month,
                        'tahun' => $firstDate?->year,
                        'total_valid' => (int) $gurus->sum('valid'),
                        'total_tidak_valid' => (int) $gurus->sum('tidak_valid'),
                        'total_semua' => (int) $gurus->sum('total'),
                        'gurus' => $gurus,
                    ];
                })
                ->values();
        }

        $currentCabang = $context['currentCabang'];

        return view('admin.presensi.riwayat', compact(
            'riwayatPresensi',
            'totalHadir',
            'totalSelesai',
            'totalAktifMengajar',
            'avgDurasi',
            'daftarGuru',
            'rekapBulananGuru',
            'currentCabang',
            'context',
            'isGuru',
            'loggedGuru'
        ));
    }

    /**
     * Mulai sesi mengajar Guru Private (wajib mengaktifkan lokasi GPS).
     */
    public function privateMulai(Request $request, CabangContextService $contextService): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'keterangan' => 'nullable|string|max:255',
        ], [
            'latitude.required' => 'Lokasi GPS wajib diaktifkan untuk mulai mengajar.',
            'longitude.required' => 'Lokasi GPS wajib diaktifkan untuk mulai mengajar.',
        ]);

        $loggedGuru = Auth::user()?->resolveGuru();
        if (! $loggedGuru || ! $loggedGuru->isPrivate()) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur ini khusus untuk akun Guru Private.',
            ], 403);
        }

        $openSession = Absensi::where('guru_id', $loggedGuru->id)
            ->where('metode', 'private_gps')
            ->whereNull('jam_pulang')
            ->first();

        if ($openSession) {
            return response()->json([
                'success' => false,
                'message' => 'Anda masih memiliki sesi mengajar aktif yang belum diselesaikan.',
            ], 422);
        }

        $coords = round((float) $validated['latitude'], 6).','.round((float) $validated['longitude'], 6);
        $now = Carbon::now();
        $cabangId = $loggedGuru->cabang()->value('cabang.id')
            ?? $contextService->getContext($request)['cabangId'];

        $absensi = Absensi::create([
            'guru_id' => $loggedGuru->id,
            'user_id' => Auth::id(),
            'cabang_id' => $cabangId,
            'tanggal' => $now->toDateString(),
            'jam_datang' => $now,
            'status' => 'hadir',
            'status_validasi' => 'valid',
            'metode' => 'private_gps',
            'lokasi_mulai' => $coords,
            'lokasi_terakhir' => $coords,
            'lokasi_updated_at' => $now,
            'keterangan' => $validated['keterangan'] ?: 'Sesi Mengajar Private',
        ]);

        PresensiService::clearTargetCache();

        return response()->json([
            'success' => true,
            'message' => 'Sesi mengajar dimulai. Lokasi GPS mulai direkam.',
            'data' => [
                'id' => $absensi->id,
                'jam_datang' => $absensi->jam_datang->format('H:i:s'),
                'lokasi_mulai' => $coords,
                'keterangan' => $absensi->keterangan,
            ],
        ]);
    }

    /**
     * Rekam pembaruan lokasi berkala selama Guru Private sedang mengajar.
     */
    public function privateLokasi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'absensi_id' => 'required|string|exists:absensi,id',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $loggedGuru = Auth::user()?->resolveGuru();
        if (! $loggedGuru) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $absensi = Absensi::where('id', $validated['absensi_id'])
            ->where('guru_id', $loggedGuru->id)
            ->where('metode', 'private_gps')
            ->whereNull('jam_pulang')
            ->first();

        if (! $absensi) {
            return response()->json(['success' => false, 'message' => 'Sesi aktif tidak ditemukan.'], 404);
        }

        $coords = round((float) $validated['latitude'], 6).','.round((float) $validated['longitude'], 6);
        $now = Carbon::now();

        $absensi->update([
            'lokasi_terakhir' => $coords,
            'lokasi_updated_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'lokasi_terakhir' => $coords,
            'updated_at' => $now->format('H:i:s'),
        ]);
    }

    /**
     * Selesaikan sesi mengajar Guru Private dan rekam lokasi akhir.
     */
    public function privateSelesai(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'absensi_id' => 'required|string|exists:absensi,id',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'keterangan' => 'nullable|string|max:255',
        ], [
            'latitude.required' => 'Lokasi GPS wajib aktif untuk menyelesaikan sesi mengajar.',
            'longitude.required' => 'Lokasi GPS wajib aktif untuk menyelesaikan sesi mengajar.',
        ]);

        $loggedGuru = Auth::user()?->resolveGuru();
        if (! $loggedGuru) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $absensi = Absensi::where('id', $validated['absensi_id'])
            ->where('guru_id', $loggedGuru->id)
            ->where('metode', 'private_gps')
            ->whereNull('jam_pulang')
            ->first();

        if (! $absensi) {
            return response()->json(['success' => false, 'message' => 'Sesi mengajar aktif tidak ditemukan.'], 404);
        }

        $coords = round((float) $validated['latitude'], 6).','.round((float) $validated['longitude'], 6);
        $now = Carbon::now();

        $absensi->update([
            'jam_pulang' => $now,
            'lokasi_selesai' => $coords,
            'lokasi_terakhir' => $coords,
            'lokasi_updated_at' => $now,
            'keterangan' => ! empty($validated['keterangan']) ? $validated['keterangan'] : $absensi->keterangan,
        ]);

        PresensiService::clearTargetCache();

        return response()->json([
            'success' => true,
            'message' => 'Sesi mengajar selesai. Lokasi dan durasi telah direkam.',
            'data' => [
                'jam_pulang' => $now->format('H:i:s'),
                'lokasi_selesai' => $coords,
                'durasi_menit' => (int) $absensi->jam_datang->diffInMinutes($now),
            ],
        ]);
    }

    /**
     * Helper render SVG QR Code.
     */
    private function renderQrSvg(string $content, int $size = 220): string
    {
        $fill = Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(15, 23, 42));
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1, null, null, $fill),
            new SvgImageBackEnd
        );
        $writer = new Writer($renderer);

        $svg = $writer->writeString($content);

        return trim(preg_replace('/<\?xml.*?\?>/i', '', $svg));
    }
}
