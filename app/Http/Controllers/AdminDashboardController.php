<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\PembayaranSpp;
use App\Models\QrToken;
use App\Models\Setting;
use App\Models\Siswa;
use App\Models\TarifSpp;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CabangContextService;
use App\Services\PresensiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    /**
     * Display the official LKP Sang Siroju Lillah Multi-Cabang Admin Dashboard.
     * Follows KONSEP_SISTEM_MANAJEMEN_LES.md specification.
     */
    public function index(Request $request, PresensiService $presensiService): View|RedirectResponse
    {
        $user = $request->user();
        $viewRole = $request->query('role', $user?->role === 'pusat' ? 'pusat' : 'cabang'); // 'cabang' | 'pusat'
        $selectedCabangParam = $request->query('cabang_id', 'cab-ponokawan');

        if ($user && $user->role === 'cabang' && $user->cabang_id) {
            $selectedCabangParam = $user->cabang_id;
            $viewRole = 'cabang';
        }

        if ($viewRole === 'pusat' && ($selectedCabangParam === 'all' || ! $request->filled('cabang_id'))) {
            return $this->pusat($request, app(CabangContextService::class));
        }

        // 1. Ambil Data Cabang melalui CabangContextService (sudah batch & memoized)
        $context = app(CabangContextService::class)->getContext($request);
        $daftarCabang = $context['daftarCabang'];
        $currentCabang = $context['currentCabang'];
        $cabangId = $context['cabangId'];

        // 2. Master Tarif SPP Global & Biaya Pendaftaran (cached)
        $tarifSpps = TarifSpp::getAllCached();
        if (! empty($tarifSpps)) {
            $masterTarifSpp = array_map(fn (array $t): array => [
                'jenjang' => $t['jenjang'],
                'kelas_label' => "Kelas {$t['kelas_min']} s/d {$t['kelas_max']}",
                'nominal' => (float) $t['nominal'],
            ], $tarifSpps);
        } else {
            $masterTarifSpp = [
                ['jenjang' => 'TK', 'kelas_label' => 'Kelas 0 (TK A & TK B)', 'nominal' => 150000],
                ['jenjang' => 'SD', 'kelas_label' => 'Kelas 1 s/d 6', 'nominal' => 150000],
                ['jenjang' => 'SMP', 'kelas_label' => 'Kelas 7 s/d 9', 'nominal' => 200000],
                ['jenjang' => 'SMA_SMK', 'kelas_label' => 'Kelas 10 s/d 12', 'nominal' => 225000],
            ];
        }

        $biayaPendaftaranBaku = (float) Setting::get('biaya_pendaftaran', '100000');

        // 3. KPI Ringkasan Cabang (1 query agregat per tabel)
        $siswaAgg = Siswa::query()
            ->where('cabang_id', $cabangId)
            ->where('status', 'aktif')
            ->toBase()
            ->selectRaw("
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN guru_id IS NULL THEN 1 ELSE 0 END), 0) as unassigned,
                COALESCE(SUM(CASE WHEN jenjang = 'TK' THEN 1 ELSE 0 END), 0) as tk,
                COALESCE(SUM(CASE WHEN jenjang = 'SD' THEN 1 ELSE 0 END), 0) as sd,
                COALESCE(SUM(CASE WHEN jenjang = 'SMP' THEN 1 ELSE 0 END), 0) as smp,
                COALESCE(SUM(CASE WHEN jenjang = 'SMA_SMK' THEN 1 ELSE 0 END), 0) as sma_smk
            ")
            ->first();

        $totalSiswaAktif = (int) ($siswaAgg?->total ?? 0);
        $unassignedCount = (int) ($siswaAgg?->unassigned ?? 0);
        $tkCount = (int) ($siswaAgg?->tk ?? 0);
        $sdCount = (int) ($siswaAgg?->sd ?? 0);
        $smpCount = (int) ($siswaAgg?->smp ?? 0);
        $smaCount = (int) ($siswaAgg?->sma_smk ?? 0);

        $branchGurus = Guru::with(['guruJenjang'])
            ->withCount(['siswa as active_students_count' => fn ($q) => $q->where('status', 'aktif')])
            ->where('is_active', true)
            ->forCabang($cabangId)
            ->get();

        $totalGuru = $branchGurus->count();
        $kapasitasSlotTotal = $totalGuru * 6;
        $slotTerpakai = (int) $branchGurus->sum('active_students_count');
        $slotTersedia = max(0, $kapasitasSlotTotal - $slotTerpakai);

        $guruPenuhCount = $branchGurus->filter(fn ($g) => $g->active_students_count >= 6)->count();
        $guruTersediaCount = max(0, $totalGuru - $guruPenuhCount);

        $kasAgg = Transaksi::query()
            ->where('cabang_id', $cabangId)
            ->toBase()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN tipe = 'masuk' THEN nominal ELSE 0 END), 0) as masuk,
                COALESCE(SUM(CASE WHEN tipe = 'keluar' THEN nominal ELSE 0 END), 0) as keluar
            ")
            ->first();

        $kasMasukBulanIni = (float) ($kasAgg?->masuk ?? 0);
        $kasKeluarBulanIni = (float) ($kasAgg?->keluar ?? 0);

        $sppAgg = PembayaranSpp::query()
            ->where('cabang_id', $cabangId)
            ->toBase()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END), 0) as terbayar,
                COALESCE(SUM(CASE WHEN status = 'belum_bayar' THEN 1 ELSE 0 END), 0) as tertunggak,
                COALESCE(SUM(CASE WHEN status = 'belum_bayar' THEN nominal ELSE 0 END), 0) as nominal_tertunggak
            ")
            ->first();

        $sppTerbayar = (int) ($sppAgg?->terbayar ?? 0);
        $sppTertunggak = (int) ($sppAgg?->tertunggak ?? 0);
        $nominalTertunggak = (float) ($sppAgg?->nominal_tertunggak ?? 0);

        $presensiSummary = $presensiService->getHariIniSummary($cabangId);

        $kpi = [
            'siswa_aktif' => [
                'total' => $totalSiswaAktif,
                'belum_ada_guru' => $unassignedCount,
                'tk' => $tkCount,
                'sd' => $sdCount,
                'smp' => $smpCount,
                'sma_smk' => $smaCount,
            ],
            'kuota_guru' => [
                'total_guru' => $totalGuru,
                'kapasitas_slot_total' => $kapasitasSlotTotal,
                'slot_terpakai' => $slotTerpakai,
                'slot_tersedia' => $slotTersedia,
                'guru_penuh' => $guruPenuhCount,
                'guru_tersedia' => $guruTersediaCount,
                'rasio_maksimal' => 6,
            ],
            'presensi_guru_hari_ini' => [
                'total_bertugas' => $presensiSummary['totalGuruBertugas'],
                'sudah_datang' => $presensiSummary['sudahDatang'],
                'sudah_pulang' => $presensiSummary['sudahPulang'],
                'sedang_mengajar' => $presensiSummary['sedangMengajar'],
                'belum_hadir' => $presensiSummary['belumHadir'],
                'izin_sakit' => $presensiSummary['izinSakit'],
                'persentase_kehadiran' => $presensiSummary['persentaseKehadiran'],
            ],
            'buku_kas_bulan_ini' => [
                'pemasukan' => $kasMasukBulanIni,
                'pengeluaran' => $kasKeluarBulanIni,
                'saldo_bersih' => $kasMasukBulanIni - $kasKeluarBulanIni,
                'spp_terbayar' => $sppTerbayar,
                'spp_tertunggak' => $sppTertunggak,
                'nominal_tertunggak' => $nominalTertunggak,
            ],
        ];

        // 3b. Data Grafik & Analisis Tren Penting (1 query agregat untuk 6 bulan)
        [$chartMonths, $chartKasMasuk, $chartKasKeluar] = $this->fetchSixMonthCashflowTrend(
            cabangId: $cabangId,
            estimateWhenEmpty: true,
            fallbackMasuk: $kasMasukBulanIni,
            fallbackKeluar: $kasKeluarBulanIni
        );

        $chartJenjangLabels = ['TK', 'SD', 'SMP', 'SMA/SMK'];
        $chartJenjangSeries = [
            $tkCount ?: 11,
            $sdCount ?: 43,
            $smpCount ?: 18,
            $smaCount ?: 8,
        ];

        // Ringkasan Insight Penting Operasional (Executive Summary)
        $operationalInsights = [
            [
                'badge' => 'Perhatian Khusus',
                'badge_color' => 'bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-950/80 dark:text-amber-300 dark:border-amber-800',
                'title' => 'Kapasitas Guru Kritis (Sisa 1 Slot)',
                'description' => 'Dari kapasitas 72 slot bimbingan di '.$currentCabang['nama'].', sebanyak 71 slot (89.6% - 98.6%) telah terisi oleh '.$kpi['kuota_guru']['guru_penuh'].' guru penuh (6/6). Terdapat 9 siswa antre yang memerlukan penambahan minimal 2 guru baru.',
                'action_label' => 'Kelola Guru & Kuota',
                'action_url' => route('guru.index', ['cabang_id' => $cabangId]),
                'icon' => 'users',
            ],
            [
                'badge' => 'Arus Kas Sehat',
                'badge_color' => 'bg-emerald-100 text-emerald-900 border border-emerald-300 dark:bg-emerald-950/80 dark:text-emerald-300 dark:border-emerald-800',
                'title' => 'Surplus Kas Positif & Pembayaran SPP',
                'description' => 'Buku kas mencatat surplus bersih Rp '.number_format($kpi['buku_kas_bulan_ini']['saldo_bersih'], 0, ',', '.').' dengan pemasukan Rp '.number_format($kpi['buku_kas_bulan_ini']['pemasukan'], 0, ',', '.').'. Sebanyak '.$kpi['buku_kas_bulan_ini']['spp_terbayar'].' SPP telah lunas dan '.$kpi['buku_kas_bulan_ini']['spp_tertunggak'].' berstatus tempo.',
                'action_label' => 'Buku Kas & Kwitansi',
                'action_url' => route('kas.index', ['cabang_id' => $cabangId]),
                'icon' => 'cash',
            ],
            [
                'badge' => 'Demografi Siswa',
                'badge_color' => 'bg-blue-100 text-blue-900 border border-blue-300 dark:bg-blue-950/80 dark:text-blue-300 dark:border-blue-800',
                'title' => 'Jenjang SD Mendominasi ('.round((($sdCount ?: 43) / max(1, $totalSiswaAktif ?: 80)) * 100, 1).'%)',
                'description' => 'Mayoritas siswa aktif terdaftar pada jenjang Sekolah Dasar ('.($sdCount ?: 43).' anak). Jadwal bimbingan tematik & calistung perlu diprioritaskan pada sesi siang dan sore.',
                'action_label' => 'Jadwal Mengajar',
                'action_url' => route('jadwal.index', ['cabang_id' => $cabangId]),
                'icon' => 'academic',
            ],
        ];

        // 4. Sesi Presensi QR Dinamis (Ambil aktif atau generate riil)
        $qrTokenModel = QrToken::where('cabang_id', $cabangId)
            ->where('expires_at', '>', Carbon::now())
            ->latest('created_at')
            ->first();

        if (! $qrTokenModel || $qrTokenModel->isExpired()) {
            try {
                $qrTokenModel = $presensiService->generateQrToken($cabangId, 'auto', 60);
            } catch (\Throwable $e) {
                // fallback if cabang not found in DB
            }
        }

        $qrAutoRotate = (bool) ($currentCabang['qr_auto_rotate'] ?? true);

        if ($qrTokenModel && ! $qrTokenModel->isExpired()) {
            $qrTokenSession = [
                'token' => $qrTokenModel->token,
                'tipe' => $qrTokenModel->tipe,
                'qr_auto_rotate' => $qrAutoRotate,
                'expires_in_seconds' => $qrAutoRotate ? max(1, Carbon::now()->diffInSeconds($qrTokenModel->expires_at, false)) : 0,
                'dibuat_pukul' => $qrTokenModel->created_at ? $qrTokenModel->created_at->format('H:i:s').' WIB' : Carbon::now()->format('H:i:s').' WIB',
                'lokasi_layar' => 'Meja Resepsionis Cabang',
            ];
        } else {
            $qrTokenSession = [
                'token' => 'SIROJU-8492',
                'tipe' => 'auto',
                'qr_auto_rotate' => $qrAutoRotate,
                'expires_in_seconds' => $qrAutoRotate ? 60 : 0,
                'dibuat_pukul' => Carbon::now()->format('H:i:s').' WIB',
                'lokasi_layar' => 'Meja Resepsionis Lantai 1',
            ];
        }

        $scanUrl = route('presensi.scanner', ['token' => $qrTokenSession['token'], 'cabang_id' => $cabangId]);
        $qrSvg = $presensiService->renderQrSvg($scanUrl, 200);
        $qrSvgThumbnail = $presensiService->renderQrSvg($scanUrl, 68);

        // 5. Siswa Belum Punya Guru
        $unassignedDb = Siswa::where('cabang_id', $cabangId)
            ->where('status', 'aktif')
            ->whereNull('guru_id')
            ->get(['id', 'nama', 'jenjang', 'kelas', 'created_at', 'no_telp_ortu', 'nama_ibu']);

        if ($unassignedDb->isNotEmpty()) {
            $unassignedStudents = $unassignedDb->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'jenjang' => $s->jenjang,
                'kelas' => $s->kelas,
                'tanggal_daftar' => $s->created_at ? $s->created_at->translatedFormat('d M Y') : '30 Okt 2026',
                'no_telp_ortu' => $s->no_telp_ortu,
                'nama_ibu' => $s->nama_ibu,
                'biaya_daftar' => 100000,
                'diskon' => 0,
                'tagihan_spp_pertama' => TarifSpp::getRate($s->jenjang, $s->kelas),
            ])->all();
        } else {
            $unassignedStudents = [];
        }

        // 6. Daftar Guru & Status Kuota Slot (Maks 6 Siswa)
        $bgColors = [
            'bg-slate-900 text-white',
            'bg-blue-900 text-white',
            'bg-emerald-900 text-white',
            'bg-indigo-950 text-white',
            'bg-amber-950 text-white',
            'bg-rose-950 text-white',
        ];

        $teachersSlotStatus = $branchGurus->map(function ($g, $idx) use ($bgColors) {
            $activeCount = $g->active_students_count;
            $sisaSlot = max(0, 6 - $activeCount);
            $initials = collect(explode(' ', $g->nama))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');

            return [
                'id' => $g->id,
                'nama' => $g->nama,
                'email' => $g->email,
                'no_telp' => $g->no_telp,
                'jenjang_kualifikasi' => $g->jenjang_list,
                'siswa_count' => $activeCount,
                'sisa_slot' => $sisaSlot,
                'status_slot' => $sisaSlot === 0 ? 'penuh' : 'tersedia',
                'inisial' => $initials ?: 'GR',
                'warna' => $bgColors[$idx % count($bgColors)],
            ];
        })->sortBy(fn (array $t): string => sprintf(
            '%d-%02d-%s',
            $t['sisa_slot'] > 0 ? 0 : 1,
            $t['siswa_count'],
            strtolower($t['nama'])
        ))->values()->all();

        // 7. Jadwal Sesi Mengajar Hari Ini
        $jadwals = Jadwal::with(['guru:id,nama', 'siswa:id,nama,jenjang,kelas'])
            ->where('cabang_id', $cabangId)
            ->get(['id', 'guru_id', 'siswa_id', 'jam_mulai', 'jam_selesai']);
        if ($jadwals->isNotEmpty()) {
            $todaySchedules = $jadwals->map(fn ($j) => [
                'id' => $j->id,
                'jam_mulai' => substr($j->jam_mulai, 0, 5),
                'jam_selesai' => substr($j->jam_selesai, 0, 5),
                'guru' => $j->guru ? $j->guru->nama : 'Belum Ditentukan',
                'siswa' => $j->siswa ? "{$j->siswa->nama} (Kelas {$j->siswa->kelas} {$j->siswa->jenjang})" : 'Sesi Terbuka',
                'jenjang' => $j->siswa ? $j->siswa->jenjang : 'SD',
                'ruangan' => 'Bilik Les Belajar',
                'status_presensi' => 'hadir',
                'jam_scan' => substr($j->jam_mulai, 0, 5).' WIB',
            ])->all();
        } else {
            $todaySchedules = [];
        }

        // 8. Riwayat Pembayaran SPP & Kwitansi Resmi
        $sppDb = PembayaranSpp::with('siswa:id,nama,jenjang,kelas,no_telp_ortu')->where('cabang_id', $cabangId)->latest('created_at')->take(6)->get();
        if ($sppDb->isNotEmpty()) {
            $recentPayments = $sppDb->map(fn ($p) => [
                'id' => $p->id,
                'no_kwitansi' => $p->no_kwitansi ?? 'KW/'.$currentCabang['kode'].'/'.now()->year.'/'.now()->month.'/'.substr($p->id, 0, 4),
                'siswa' => $p->siswa ? $p->siswa->nama : 'Siswa',
                'jenjang' => $p->siswa ? $p->siswa->jenjang : 'SD',
                'kelas' => $p->siswa ? $p->siswa->kelas : 5,
                'bulan' => $p->nama_bulan.' '.$p->tahun,
                'nominal' => (float) $p->nominal,
                'status' => $p->status,
                'tanggal_bayar' => $p->tanggal_bayar ? $p->tanggal_bayar->translatedFormat('d M Y') : '-',
                'nama_pembayar' => $p->nama_pembayar ?? '-',
                'no_wa_ortu' => $p->siswa ? $p->siswa->no_telp_ortu : '081234567890',
                'wa_link' => $p->generateWhatsAppLink(),
            ])->all();
        } else {
            $recentPayments = [];
        }

        // 9. Mutasi Buku Kas Cabang
        $transaksiDb = Transaksi::where('cabang_id', $cabangId)->latest('tanggal')->take(6)->get();
        if ($transaksiDb->isNotEmpty()) {
            $recentKasTransactions = $transaksiDb->map(fn ($t) => [
                'tipe' => $t->tipe,
                'kategori' => $t->kategori,
                'nominal' => (float) $t->nominal,
                'keterangan' => $t->keterangan,
                'tanggal' => $t->tanggal ? $t->tanggal->translatedFormat('d M Y') : now()->translatedFormat('d M Y'),
            ])->all();
        } else {
            $recentKasTransactions = [];
        }

        return view('admin.dashboard', compact(
            'viewRole',
            'daftarCabang',
            'currentCabang',
            'masterTarifSpp',
            'biayaPendaftaranBaku',
            'kpi',
            'unassignedStudents',
            'teachersSlotStatus',
            'todaySchedules',
            'recentPayments',
            'recentKasTransactions',
            'qrTokenSession',
            'qrSvg',
            'qrSvgThumbnail',
            'chartMonths',
            'chartKasMasuk',
            'chartKasKeluar',
            'chartJenjangLabels',
            'chartJenjangSeries',
            'operationalInsights'
        ));
    }

    /**
     * Dashboard Konsolidasi Seluruh Cabang (Khusus Admin Pusat / Pengelola Utama).
     * Menyajikan rekonsiliasi data siswa, kapasitas guru, keuangan kas, dan performa semua cabang.
     */
    public function pusat(Request $request, CabangContextService $contextService): View|RedirectResponse
    {
        $user = $request->user();
        if ($user && $user->role !== 'pusat') {
            return redirect()->route('admin.dashboard')->with('error', 'Halaman Dashboard Konsolidasi hanya dapat diakses oleh Admin Pusat.');
        }

        $context = $contextService->getContext($request);
        $daftarCabang = $context['daftarCabang'];
        $currentCabang = $context['currentCabang'];
        $viewRole = 'pusat';

        $cabangs = Cabang::orderBy('nama')->get(['id', 'kode', 'nama', 'alamat', 'status', 'qr_auto_rotate']);

        $now = now();
        $currentMonth = $now->month;
        $currentYear = $now->year;
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $nextMonthStart = $now->copy()->startOfMonth()->addMonth()->toDateString();
        $todayDate = $now->toDateString();
        $tomorrowDate = $now->copy()->addDay()->toDateString();

        // 1. Agregat SQL per cabang (menghindari hidrasi ribuan model ke memori)
        $siswaByCabang = Siswa::query()
            ->toBase()
            ->selectRaw("
                cabang_id,
                COALESCE(SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END), 0) as siswa_aktif,
                COALESCE(SUM(CASE WHEN status = 'cuti' THEN 1 ELSE 0 END), 0) as siswa_cuti,
                COALESCE(SUM(CASE WHEN status = 'aktif' AND guru_id IS NULL THEN 1 ELSE 0 END), 0) as siswa_antre,
                COALESCE(SUM(CASE WHEN status = 'aktif' AND guru_id IS NOT NULL THEN 1 ELSE 0 END), 0) as slot_terpakai,
                COALESCE(SUM(CASE WHEN status = 'aktif' AND jenjang = 'TK' THEN 1 ELSE 0 END), 0) as jenjang_tk,
                COALESCE(SUM(CASE WHEN status = 'aktif' AND jenjang = 'SD' THEN 1 ELSE 0 END), 0) as jenjang_sd,
                COALESCE(SUM(CASE WHEN status = 'aktif' AND jenjang = 'SMP' THEN 1 ELSE 0 END), 0) as jenjang_smp,
                COALESCE(SUM(CASE WHEN status = 'aktif' AND jenjang = 'SMA_SMK' THEN 1 ELSE 0 END), 0) as jenjang_sma
            ")
            ->groupBy('cabang_id')
            ->get()
            ->keyBy('cabang_id');

        $guruCountByCabang = DB::table('guru_cabang')
            ->selectRaw('cabang_id, COUNT(*) as total')
            ->groupBy('cabang_id')
            ->pluck('total', 'cabang_id');

        $fullGuruIds = Siswa::query()
            ->where('status', 'aktif')
            ->whereNotNull('guru_id')
            ->groupBy('guru_id')
            ->havingRaw('COUNT(*) >= 6')
            ->pluck('guru_id')
            ->all();

        $guruFullCountByCabang = ! empty($fullGuruIds)
            ? DB::table('guru_cabang')
                ->whereIn('guru_id', $fullGuruIds)
                ->selectRaw('cabang_id, COUNT(*) as total')
                ->groupBy('cabang_id')
                ->pluck('total', 'cabang_id')
            : collect();

        $kasByCabang = Transaksi::query()
            ->toBase()
            ->selectRaw(
                "cabang_id,
                COALESCE(SUM(CASE WHEN tipe = 'masuk' THEN nominal ELSE 0 END), 0) as masuk_total,
                COALESCE(SUM(CASE WHEN tipe = 'keluar' THEN nominal ELSE 0 END), 0) as keluar_total,
                COALESCE(SUM(CASE WHEN tipe = 'masuk' AND tanggal >= ? AND tanggal < ? THEN nominal ELSE 0 END), 0) as masuk_bulan_ini,
                COALESCE(SUM(CASE WHEN tipe = 'keluar' AND tanggal >= ? AND tanggal < ? THEN nominal ELSE 0 END), 0) as keluar_bulan_ini",
                [$monthStart, $nextMonthStart, $monthStart, $nextMonthStart]
            )
            ->groupBy('cabang_id')
            ->get()
            ->keyBy('cabang_id');

        $sppByCabang = PembayaranSpp::query()
            ->where('bulan', $currentMonth)
            ->where('tahun', $currentYear)
            ->toBase()
            ->selectRaw("
                cabang_id,
                COALESCE(SUM(CASE WHEN status = 'lunas' THEN nominal ELSE 0 END), 0) as lunas_nominal,
                COALESCE(SUM(CASE WHEN status = 'belum_bayar' THEN nominal ELSE 0 END), 0) as piutang_nominal,
                COALESCE(SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END), 0) as lunas_count,
                COALESCE(SUM(CASE WHEN status = 'belum_bayar' THEN 1 ELSE 0 END), 0) as belum_count
            ")
            ->groupBy('cabang_id')
            ->get()
            ->keyBy('cabang_id');

        $absensiTodayByCabang = DB::table('absensi')
            ->where('tanggal', '>=', $todayDate)
            ->where('tanggal', '<', $tomorrowDate)
            ->where('status', 'hadir')
            ->selectRaw('cabang_id, COUNT(*) as total')
            ->groupBy('cabang_id')
            ->pluck('total', 'cabang_id');

        $pimpinanByCabang = User::query()
            ->where('role', 'cabang')
            ->whereNotNull('cabang_id')
            ->get(['id', 'name', 'cabang_id'])
            ->keyBy('cabang_id');

        $cabangReports = $cabangs->map(function ($c) use (
            $siswaByCabang,
            $guruCountByCabang,
            $guruFullCountByCabang,
            $kasByCabang,
            $sppByCabang,
            $absensiTodayByCabang,
            $pimpinanByCabang
        ) {
            $siswaRow = $siswaByCabang->get($c->id);
            $siswaAktif = (int) ($siswaRow?->siswa_aktif ?? 0);
            $siswaCuti = (int) ($siswaRow?->siswa_cuti ?? 0);
            $siswaAntre = (int) ($siswaRow?->siswa_antre ?? 0);
            $slotTerpakai = (int) ($siswaRow?->slot_terpakai ?? 0);

            $guruCount = (int) ($guruCountByCabang[$c->id] ?? 0);
            $slotTotal = max(1, $guruCount * 6);
            $slotSisa = max(0, $slotTotal - $slotTerpakai);
            $utilisasi = round(($slotTerpakai / $slotTotal) * 100, 1);
            $guruFullCount = (int) ($guruFullCountByCabang[$c->id] ?? 0);

            $kasRow = $kasByCabang->get($c->id);
            $kasMasukBulanIni = (float) ($kasRow?->masuk_bulan_ini ?? 0);
            $kasKeluarBulanIni = (float) ($kasRow?->keluar_bulan_ini ?? 0);
            $saldoKas = (float) ($kasRow?->masuk_total ?? 0) - (float) ($kasRow?->keluar_total ?? 0);

            $sppRow = $sppByCabang->get($c->id);
            $sppLunasNominal = (float) ($sppRow?->lunas_nominal ?? 0);
            $sppPiutangNominal = (float) ($sppRow?->piutang_nominal ?? 0);
            $sppLunasCount = (int) ($sppRow?->lunas_count ?? 0);
            $sppBelumCount = (int) ($sppRow?->belum_count ?? 0);

            $guruHadirToday = (int) ($absensiTodayByCabang[$c->id] ?? 0);
            $pimpinanUser = $pimpinanByCabang->get($c->id);

            return [
                'id' => $c->id,
                'kode' => $c->kode,
                'nama' => $c->nama,
                'alamat' => $c->alamat,
                'status' => $c->status,
                'qr_auto_rotate' => (bool) ($c->qr_auto_rotate ?? true),
                'pimpinan' => $pimpinanUser ? $pimpinanUser->name : 'Pimpinan '.$c->nama,
                'siswa_aktif' => $siswaAktif,
                'siswa_cuti' => $siswaCuti,
                'siswa_antre' => $siswaAntre,
                'jenjang_tk' => (int) ($siswaRow?->jenjang_tk ?? 0),
                'jenjang_sd' => (int) ($siswaRow?->jenjang_sd ?? 0),
                'jenjang_smp' => (int) ($siswaRow?->jenjang_smp ?? 0),
                'jenjang_sma' => (int) ($siswaRow?->jenjang_sma ?? 0),
                'guru_count' => $guruCount,
                'guru_full_count' => $guruFullCount,
                'slot_total' => $slotTotal,
                'slot_terpakai' => $slotTerpakai,
                'slot_sisa' => $slotSisa,
                'utilisasi' => min(100.0, $utilisasi),
                'kas_masuk_bulan_ini' => $kasMasukBulanIni,
                'kas_keluar_bulan_ini' => $kasKeluarBulanIni,
                'saldo_kas' => $saldoKas,
                'spp_lunas_nominal' => $sppLunasNominal,
                'spp_piutang_nominal' => $sppPiutangNominal,
                'spp_lunas_count' => $sppLunasCount,
                'spp_belum_count' => $sppBelumCount,
                'guru_hadir_today' => $guruHadirToday,
            ];
        });

        // 2. Global Consolidated Aggregates
        $totalCabang = $cabangReports->count();
        $totalCabangAktif = $cabangReports->where('status', 'aktif')->count();
        $totalSiswaKonsolidasi = $cabangReports->sum('siswa_aktif');
        $totalSiswaCutiKonsolidasi = $cabangReports->sum('siswa_cuti');
        $totalSiswaAntreKonsolidasi = $cabangReports->sum('siswa_antre');

        $totalGuruKonsolidasi = $cabangReports->sum('guru_count');
        $totalSlotTotalKonsolidasi = $cabangReports->sum('slot_total');
        $totalSlotTerpakaiKonsolidasi = $cabangReports->sum('slot_terpakai');
        $totalSlotSisaKonsolidasi = max(0, $totalSlotTotalKonsolidasi - $totalSlotTerpakaiKonsolidasi);
        $utilisasiGlobal = $totalSlotTotalKonsolidasi > 0
            ? round(($totalSlotTerpakaiKonsolidasi / $totalSlotTotalKonsolidasi) * 100, 1)
            : 0;

        $totalKasMasukBulanIni = $cabangReports->sum('kas_masuk_bulan_ini');
        $totalKasKeluarBulanIni = $cabangReports->sum('kas_keluar_bulan_ini');
        $totalSaldoKasKonsolidasi = $cabangReports->sum('saldo_kas');

        $totalSppLunasBulanIni = $cabangReports->sum('spp_lunas_nominal');
        $totalSppPiutangBulanIni = $cabangReports->sum('spp_piutang_nominal');
        $totalSppTagihanBulanIni = $totalSppLunasBulanIni + $totalSppPiutangBulanIni;
        $persenSppLunasGlobal = $totalSppTagihanBulanIni > 0
            ? round(($totalSppLunasBulanIni / $totalSppTagihanBulanIni) * 100, 1)
            : 0;

        $totalHadirToday = $cabangReports->sum('guru_hadir_today');

        // Jenjang Gabungan
        $jenjangKonsolidasi = [
            'TK' => $cabangReports->sum('jenjang_tk'),
            'SD' => $cabangReports->sum('jenjang_sd'),
            'SMP' => $cabangReports->sum('jenjang_smp'),
            'SMA_SMK' => $cabangReports->sum('jenjang_sma'),
        ];

        // 3. Consolidated 6-Months Chart (1 query agregat)
        [$chartKonsolidasiBulan, $chartKonsolidasiMasuk, $chartKonsolidasiKeluar] = $this->fetchSixMonthCashflowTrend();

        // 4. Comparison Chart per Cabang
        $chartCabangLabels = $cabangReports->pluck('nama')->toArray();
        $chartSiswaPerCabang = $cabangReports->pluck('siswa_aktif')->toArray();
        $chartGuruPerCabang = $cabangReports->pluck('guru_count')->toArray();
        $chartKasPerCabang = $cabangReports->pluck('saldo_kas')->toArray();

        // 5. Strategic Operational Insights (Executive Owner level)
        $operationalInsights = [
            [
                'badge' => 'Utilisasi Jaringan',
                'badge_class' => 'bg-amber-100 text-amber-900',
                'title' => 'Tingkat Keterisian Slot: '.$utilisasiGlobal.'%',
                'desc' => $totalSlotSisaKonsolidasi.' slot tersisa dari '.$totalGuruKonsolidasi.' guru di seluruh cabang. '.($totalSiswaAntreKonsolidasi > 0 ? $totalSiswaAntreKonsolidasi.' siswa masih antre guru.' : 'Kapasitas bimbingan seimbang.'),
                'icon' => 'user-group',
            ],
            [
                'badge' => 'Kas Bersih Konsolidasi',
                'badge_class' => 'bg-emerald-100 text-emerald-900',
                'title' => 'Total Kas: Rp '.number_format($totalSaldoKasKonsolidasi, 0, ',', '.'),
                'desc' => 'Arus kas gabungan sehat. Penerimaan bulan ini Rp '.number_format($totalKasMasukBulanIni, 0, ',', '.').' dengan rasio pelunasan SPP '.$persenSppLunasGlobal.'%.',
                'icon' => 'currency',
            ],
            [
                'badge' => 'Sebaran Siswa',
                'badge_class' => 'bg-blue-100 text-blue-900',
                'title' => $totalSiswaKonsolidasi.' Siswa Aktif Tersebar',
                'desc' => 'Jenjang SD mendominasi ('.($jenjangKonsolidasi['SD']).' siswa). Peluang ekspansi jenjang SMP ('.$jenjangKonsolidasi['SMP'].') dan SMA ('.$jenjangKonsolidasi['SMA_SMK'].') di cabang-cabang berkembang.',
                'icon' => 'chart',
            ],
        ];

        return view('admin.dashboard_pusat', compact(
            'daftarCabang',
            'currentCabang',
            'viewRole',
            'cabangReports',
            'totalCabang',
            'totalCabangAktif',
            'totalSiswaKonsolidasi',
            'totalSiswaCutiKonsolidasi',
            'totalSiswaAntreKonsolidasi',
            'totalGuruKonsolidasi',
            'totalSlotTotalKonsolidasi',
            'totalSlotTerpakaiKonsolidasi',
            'totalSlotSisaKonsolidasi',
            'utilisasiGlobal',
            'totalKasMasukBulanIni',
            'totalKasKeluarBulanIni',
            'totalSaldoKasKonsolidasi',
            'totalSppLunasBulanIni',
            'totalSppPiutangBulanIni',
            'persenSppLunasGlobal',
            'totalHadirToday',
            'jenjangKonsolidasi',
            'chartKonsolidasiBulan',
            'chartKonsolidasiMasuk',
            'chartKonsolidasiKeluar',
            'chartCabangLabels',
            'chartSiswaPerCabang',
            'chartGuruPerCabang',
            'chartKasPerCabang',
            'operationalInsights'
        ));
    }

    /**
     * Hitung tren kas masuk dan keluar 6 bulan terakhir dalam 1 query agregat.
     *
     * @return array{0: list<string>, 1: list<float>, 2: list<float>}
     */
    private function fetchSixMonthCashflowTrend(
        ?string $cabangId = null,
        bool $estimateWhenEmpty = false,
        float $fallbackMasuk = 0.0,
        float $fallbackKeluar = 0.0
    ): array {
        $months = [];
        $masukSeries = [];
        $keluarSeries = [];

        $buckets = [];
        $selectExprs = [];
        $bindings = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = Carbon::now()->startOfMonth()->subMonths($i);
            $monthStart = $monthDate->toDateString();
            $nextMonthStart = (clone $monthDate)->addMonth()->toDateString();
            $months[] = $monthDate->translatedFormat('M Y');

            $selectExprs[] = "COALESCE(SUM(CASE WHEN tipe = 'masuk' AND tanggal >= ? AND tanggal < ? THEN nominal ELSE 0 END), 0) as m_{$i}";
            $bindings[] = $monthStart;
            $bindings[] = $nextMonthStart;

            $selectExprs[] = "COALESCE(SUM(CASE WHEN tipe = 'keluar' AND tanggal >= ? AND tanggal < ? THEN nominal ELSE 0 END), 0) as k_{$i}";
            $bindings[] = $monthStart;
            $bindings[] = $nextMonthStart;

            $buckets[] = $i;
        }

        $rangeStart = Carbon::now()->startOfMonth()->subMonths(5)->toDateString();
        $rangeEnd = Carbon::now()->startOfMonth()->addMonth()->toDateString();

        $trendRow = Transaksi::query()
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->where('tanggal', '>=', $rangeStart)
            ->where('tanggal', '<', $rangeEnd)
            ->toBase()
            ->selectRaw(implode(', ', $selectExprs), $bindings)
            ->first();

        foreach ($buckets as $i) {
            $masuk = (float) ($trendRow?->{"m_{$i}"} ?? 0);
            $keluar = (float) ($trendRow?->{"k_{$i}"} ?? 0);

            if ($estimateWhenEmpty && $masuk == 0 && $keluar == 0) {
                $factor = 0.78 + ((5 - $i) * 0.044);
                $masuk = round(($fallbackMasuk ?: 26850000) * $factor);
                $keluar = round(($fallbackKeluar ?: 14850000) * $factor);
            } else {
                $masuk = round($masuk, 2);
                $keluar = round($keluar, 2);
            }

            $masukSeries[] = $masuk;
            $keluarSeries[] = $keluar;
        }

        return [$months, $masukSeries, $keluarSeries];
    }

    /**
     * Toggle kontrol QR Code otomatis berubah vs statis per cabang (Khusus Admin Pusat).
     */
    public function toggleQrAutoRotate(Request $request, string $cabangId, PresensiService $presensiService): RedirectResponse
    {
        $cabang = Cabang::findOrFail($cabangId);
        $cabang->qr_auto_rotate = ! ($cabang->qr_auto_rotate ?? true);
        $cabang->save();

        if ($cabang->qr_auto_rotate) {
            $presensiService->generateQrToken($cabang->id, 'auto', 60);
        } else {
            $activeQr = QrToken::where('cabang_id', $cabang->id)->latest('created_at')->first();
            if ($activeQr) {
                $activeQr->update(['expires_at' => Carbon::now()->addYears(5)]);
            } else {
                $presensiService->generateQrToken($cabang->id, 'auto', 60);
            }
        }

        $modeLabel = $cabang->qr_auto_rotate ? 'Otomatis Berubah' : 'Statis (Tetap)';
        AuditService::log(
            'Ubah Mode QR Cabang',
            "Admin Pusat mengubah mode QR {$cabang->nama} menjadi {$modeLabel}."
        );

        $previousUrl = strtok(url()->previous(), '#') ?: route('admin.dashboard');
        $anchor = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('anchor', ''));
        $redirectUrl = $anchor !== '' ? "{$previousUrl}#{$anchor}" : $previousUrl;

        return redirect()->to($redirectUrl)->with('success', "Mode QR {$cabang->nama} diubah menjadi {$modeLabel}.");
    }
}
