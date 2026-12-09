@extends('layouts.admin')

@section('title', 'Dashboard Konsolidasi Seluruh Cabang — LKP Sang Siroju Lillah')

@section('content')
<div class="space-y-3.5 sm:space-y-4">

    <!-- Header Konsolidasi (Konsisten dengan Dashboard Operasional Cabang) -->
    <div class="bg-white border border-slate-200/90 rounded-xl p-3.5 sm:p-4 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-2.5 border-b border-slate-200/70">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-lg sm:text-xl lg:text-2xl font-bold tracking-tight text-slate-900">Dashboard Konsolidasi</h1>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold bg-blue-50 text-blue-900 border border-blue-200">
                    {{ $totalCabangAktif }} Cabang Aktif
                </span>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 active:bg-slate-300 text-slate-700 font-semibold text-xs border border-slate-200/80 transition-colors whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 text-slate-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Laporan</span>
                </button>
            </div>
        </div>

        <!-- Quick Summary Indicators -->
        <div class="pt-2 flex items-center justify-between gap-2 overflow-x-auto text-[10.5px] text-slate-500">
            <span class="truncate">Periode: <strong>Semester Ganjil 2026/2027</strong> · Rekap Seluruh Cabang</span>
            <span class="shrink-0 text-emerald-800 font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Presensi Hari Ini: {{ $totalHadirToday }} guru hadir
            </span>
        </div>
    </div>

    <!-- 4-Column Divided Container KPI Strip (Konsisten dengan Dashboard Cabang) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3 lg:gap-0 bg-transparent lg:bg-white lg:border lg:border-slate-200/90 rounded-xl lg:divide-x divide-slate-200/80 lg:shadow-2xs">
        <!-- KPI 1: Total Siswa Aktif -->
        <div class="bg-white border border-slate-200/90 lg:border-0 rounded-xl lg:rounded-none p-3 sm:p-3.5 shadow-2xs lg:shadow-none">
            <div class="flex items-center justify-between text-[10.5px] sm:text-xs text-slate-500 font-medium gap-1.5">
                <span class="truncate">Siswa Aktif</span>
                @if($totalSiswaAntreKonsolidasi > 0)
                    <span class="text-[9.5px] font-bold px-1.5 py-0.2 rounded bg-amber-50 text-amber-900 border border-amber-200/70 num-tabular shrink-0 whitespace-nowrap">
                        {{ $totalSiswaAntreKonsolidasi }} Antre
                    </span>
                @else
                    <span class="text-[9.5px] font-bold px-1.5 py-0.2 rounded bg-emerald-50 text-emerald-900 border border-emerald-200/70 shrink-0 whitespace-nowrap">
                        Terbimbing
                    </span>
                @endif
            </div>
            <div class="mt-1 sm:mt-1.5 flex items-baseline gap-1">
                <span class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 num-tabular">{{ $totalSiswaKonsolidasi }}</span>
                <span class="text-[10px] sm:text-xs text-slate-500 font-medium">siswa</span>
            </div>
            <div class="mt-1.5 pt-1.5 border-t border-slate-100 text-[9.5px] sm:text-[11px] text-slate-500 num-tabular truncate">
                <span>TK: <strong>{{ $jenjangKonsolidasi['TK'] }}</strong></span> ·
                <span>SD: <strong>{{ $jenjangKonsolidasi['SD'] }}</strong></span> ·
                <span>SMP: <strong>{{ $jenjangKonsolidasi['SMP'] }}</strong></span> ·
                <span>SMA: <strong>{{ $jenjangKonsolidasi['SMA_SMK'] }}</strong></span>
            </div>
        </div>

        <!-- KPI 2: Kapasitas Slot Guru -->
        <div class="bg-white border border-slate-200/90 lg:border-0 rounded-xl lg:rounded-none p-3 sm:p-3.5 shadow-2xs lg:shadow-none">
            <div class="flex items-center justify-between text-[10.5px] sm:text-xs text-slate-500 font-medium gap-1.5">
                <span class="truncate">Kapasitas Slot Guru</span>
                <span class="text-[9.5px] font-bold px-1.5 py-0.2 rounded shrink-0 whitespace-nowrap {{ $utilisasiGlobal >= 90 ? 'bg-amber-50 text-amber-900' : 'bg-blue-50 text-blue-900' }}">
                    {{ $utilisasiGlobal }}%
                </span>
            </div>
            <div class="mt-1 sm:mt-1.5 flex items-baseline gap-1">
                <span class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 num-tabular">
                    {{ $totalSlotTerpakaiKonsolidasi }}<span class="text-xs sm:text-sm font-normal text-slate-400">/{{ $totalSlotTotalKonsolidasi }}</span>
                </span>
            </div>
            <div class="mt-1.5 pt-1.5 border-t border-slate-100 text-[9.5px] sm:text-[11px] text-slate-500 num-tabular truncate">
                <span class="text-slate-800 font-semibold">{{ $totalGuruKonsolidasi }} Guru</span> ·
                <span class="text-emerald-700 font-semibold">{{ $totalSlotSisaKonsolidasi }} Slot Sisa</span>
            </div>
        </div>

        <!-- KPI 3: Kas Bersih Konsolidasi -->
        <div class="bg-white border border-slate-200/90 lg:border-0 rounded-xl lg:rounded-none p-3 sm:p-3.5 shadow-2xs lg:shadow-none">
            <div class="flex items-center justify-between text-[10.5px] sm:text-xs text-slate-500 font-medium gap-1.5">
                <span class="truncate">Kas Konsolidasi</span>
                <span class="text-[9.5px] text-slate-400 shrink-0 whitespace-nowrap">{{ now()->translatedFormat('M Y') }}</span>
            </div>
            <div class="mt-1 sm:mt-1.5 flex items-baseline gap-1">
                <span class="text-lg sm:text-xl font-bold tracking-tight text-emerald-800 num-tabular whitespace-nowrap">
                    Rp {{ number_format($totalSaldoKasKonsolidasi, 0, ',', '.') }}
                </span>
            </div>
            <div class="mt-1.5 pt-1.5 border-t border-slate-100 text-[9.5px] sm:text-[11px] text-slate-500 num-tabular truncate">
                Masuk: <strong class="text-emerald-700">Rp {{ number_format($totalKasMasukBulanIni, 0, ',', '.') }}</strong>
            </div>
        </div>

        <!-- KPI 4: Penerimaan SPP -->
        <div class="bg-white border border-slate-200/90 lg:border-0 rounded-xl lg:rounded-none p-3 sm:p-3.5 shadow-2xs lg:shadow-none">
            <div class="flex items-center justify-between text-[10.5px] sm:text-xs text-slate-500 font-medium gap-1.5">
                <span class="truncate">Penerimaan SPP</span>
                <span class="text-[9.5px] font-bold px-1.5 py-0.2 rounded bg-blue-50 text-blue-900 shrink-0 whitespace-nowrap">
                    {{ $persenSppLunasGlobal }}% Lunas
                </span>
            </div>
            <div class="mt-1 sm:mt-1.5 flex items-baseline gap-1">
                <span class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 num-tabular whitespace-nowrap">
                    Rp {{ number_format($totalSppLunasBulanIni, 0, ',', '.') }}
                </span>
            </div>
            <div class="mt-1.5 pt-1.5 border-t border-slate-100 text-[9.5px] sm:text-[11px] text-slate-500 num-tabular truncate">
                Piutang: <strong class="text-amber-700">Rp {{ number_format($totalSppPiutangBulanIni, 0, ',', '.') }}</strong>
            </div>
        </div>
    </div>

    <!-- Visual Charts Row: Keuangan Konsolidasi & Sebaran Cabang -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3.5 sm:gap-4">
        <!-- Chart 1: Arus Kas 6 Bulan Konsolidasi (2 Cols) -->
        <div class="lg:col-span-2 bg-white border border-slate-200/90 rounded-xl p-3.5 sm:p-4 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <h2 class="text-xs sm:text-sm font-bold text-slate-900">Tren Arus Kas Konsolidasi</h2>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600">6 Bulan Terakhir</span>
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-[11px] font-medium text-slate-600">Pemasukan</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                        <span class="text-[11px] font-medium text-slate-600">Pengeluaran</span>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <div id="chart-konsolidasi-cashflow" class="w-full min-h-[250px]"></div>
            </div>
            <div class="mt-2 pt-2 border-t border-slate-100 grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-1.5 rounded-lg bg-emerald-50/60">
                    <span class="text-[10px] text-slate-500">Total Masuk (Bulan Ini)</span>
                    <p class="font-bold text-emerald-700 text-xs sm:text-sm mt-0.5 num-tabular">Rp {{ number_format($totalKasMasukBulanIni, 0, ',', '.') }}</p>
                </div>
                <div class="p-1.5 rounded-lg bg-rose-50/60">
                    <span class="text-[10px] text-slate-500">Total Keluar (Bulan Ini)</span>
                    <p class="font-bold text-rose-700 text-xs sm:text-sm mt-0.5 num-tabular">Rp {{ number_format($totalKasKeluarBulanIni, 0, ',', '.') }}</p>
                </div>
                <div class="p-1.5 rounded-lg bg-blue-50/60">
                    <span class="text-[10px] text-slate-500">Saldo Kas Bersih</span>
                    <p class="font-bold text-blue-700 text-xs sm:text-sm mt-0.5 num-tabular">Rp {{ number_format($totalSaldoKasKonsolidasi, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <!-- Chart 2: Komposisi Sebaran Jenjang Seluruh Cabang (1 Col) -->
        <div class="bg-white border border-slate-200/90 rounded-xl p-3.5 sm:p-4 shadow-2xs flex flex-col justify-between">
            <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-xs sm:text-sm font-bold text-slate-900">Demografi Siswa</h2>
                <span class="text-[11px] font-bold text-slate-500">{{ $totalSiswaKonsolidasi }} Total Siswa</span>
            </div>
            <div class="my-auto py-2">
                <div id="chart-konsolidasi-jenjang" class="w-full flex items-center justify-center"></div>
            </div>
            <div class="pt-3 border-t border-slate-100 grid grid-cols-2 gap-2 text-xs">
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>TK
                    </span>
                    <span class="text-sm font-bold text-slate-800 num-tabular">{{ $jenjangKonsolidasi['TK'] }}</span>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>SD
                    </span>
                    <span class="text-sm font-bold text-slate-800 num-tabular">{{ $jenjangKonsolidasi['SD'] }}</span>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>SMP
                    </span>
                    <span class="text-sm font-bold text-slate-800 num-tabular">{{ $jenjangKonsolidasi['SMP'] }}</span>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-violet-500"></span>SMA/SMK
                    </span>
                    <span class="text-sm font-bold text-slate-800 num-tabular">{{ $jenjangKonsolidasi['SMA_SMK'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Section Terpisah: Kontrol Mode QR Presensi Per Cabang -->
    <section id="kontrol-qr-cabang" class="scroll-mt-20 bg-white border border-slate-200/90 rounded-xl p-3.5 sm:p-4 shadow-2xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900">Kontrol QR Code Presensi Per Cabang</h2>
                <p class="text-xs text-slate-500">Atur apakah QR Code di tiap cabang berubah otomatis atau statis (tetap).</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-900 border border-blue-200 shrink-0">
                {{ $cabangReports->where('qr_auto_rotate', true)->count() }}/{{ $cabangReports->count() }} Cabang Otomatis
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
            @foreach($cabangReports as $cab)
                @php $isAuto = (bool) ($cab['qr_auto_rotate'] ?? true); @endphp
                <div class="p-3 rounded-xl border transition-colors flex items-center justify-between gap-3 {{ $isAuto ? 'bg-emerald-50/40 border-emerald-200/80' : 'bg-slate-50 border-slate-200/90' }}">
                    <div class="min-w-0">
                        <p class="font-bold text-xs sm:text-sm text-slate-900 truncate">{{ $cab['nama'] }}</p>
                        <p class="text-[11px] text-slate-500 font-mono mt-0.5">
                            {{ $cab['kode'] }} ·
                            <span class="font-sans font-semibold {{ $isAuto ? 'text-emerald-700' : 'text-slate-600' }}">
                                {{ $isAuto ? 'Berubah Otomatis' : 'Statis (Tetap)' }}
                            </span>
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.cabang.toggle-qr', $cab['id']) }}" class="shrink-0">
                        @csrf
                        <input type="hidden" name="anchor" value="kontrol-qr-cabang">
                        <button type="submit"
                            title="{{ $isAuto ? 'Klik untuk ubah ke QR Statis (Tetap)' : 'Klik untuk aktifkan QR Otomatis Berubah' }}"
                            class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-full text-[11px] font-bold border transition-colors cursor-pointer {{ $isAuto ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100' }}">
                            <span class="relative inline-flex h-4 w-7 shrink-0 items-center rounded-full transition-colors {{ $isAuto ? 'bg-emerald-500' : 'bg-slate-400' }}">
                                <span class="inline-block h-3 w-3 transform rounded-full bg-white transition-transform {{ $isAuto ? 'translate-x-3.5' : 'translate-x-0.5' }}"></span>
                            </span>
                            <span>{{ $isAuto ? 'ON' : 'OFF' }}</span>
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Tabel Komparasi Seluruh Cabang (Konsolidasi Report Table) -->
    <div class="bg-white border border-slate-200/90 rounded-xl shadow-2xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-base text-slate-900">Rekapitulasi Kinerja Per Cabang</h3>
                <p class="text-xs text-slate-500">Perbandingan menyeluruh siswa, kapasitas slot guru, arus kas berjalan, dan piutang SPP</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                Total {{ $cabangReports->count() }} Cabang
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4 min-w-[200px]">Cabang & Pimpinan</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Siswa Aktif</th>
                        <th class="py-3 px-4 min-w-[160px]">Guru & Kapasitas Slot</th>
                        <th class="py-3 px-4 text-right">Kas Masuk (Bulan Ini)</th>
                        <th class="py-3 px-4 text-right">Kas Keluar (Bulan Ini)</th>
                        <th class="py-3 px-4 text-right">Saldo Kas Bersih</th>
                        <th class="py-3 px-4 min-w-[140px]">SPP Bulan Ini</th>
                        <th class="py-3 px-4 text-center min-w-[120px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($cabangReports as $idx => $cab)
                        <tr class="hover:bg-blue-50/30 transition-colors">
                            <td class="py-3.5 px-4 text-center text-slate-400 font-semibold num-tabular">
                                {{ $loop->iteration }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 text-xs sm:text-sm">{{ $cab['nama'] }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5 font-mono">{{ $cab['kode'] }} · {{ $cab['pimpinan'] }}</div>
                                <div class="text-[10px] text-slate-400 truncate max-w-[220px]">{{ $cab['alamat'] }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ $cab['status'] === 'aktif' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                    {{ strtoupper($cab['status']) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="text-sm font-extrabold text-slate-900 num-tabular">{{ $cab['siswa_aktif'] }}</span>
                                <span class="block text-[10px] text-slate-400">
                                    {{ $cab['siswa_antre'] > 0 ? $cab['siswa_antre'].' antre guru' : 'Semua terbimbing' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-between text-[11px] mb-1">
                                    <span class="font-semibold text-slate-700">{{ $cab['guru_count'] }} Guru</span>
                                    <span class="font-bold {{ $cab['utilisasi'] >= 90 ? 'text-amber-800' : 'text-blue-900' }} num-tabular">
                                        {{ $cab['slot_terpakai'] }}/{{ $cab['slot_total'] }} ({{ $cab['utilisasi'] }}%)
                                    </span>
                                </div>
                                <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $cab['utilisasi'] >= 90 ? 'bg-amber-500' : 'bg-emerald-500' }}"
                                        style="width: {{ $cab['utilisasi'] }}%"></div>
                                </div>
                                <span class="block text-[10px] text-slate-400 mt-1">Sisa {{ $cab['slot_sisa'] }} slot</span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-semibold text-emerald-700 num-tabular">
                                +Rp {{ number_format($cab['kas_masuk_bulan_ini'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-semibold text-rose-700 num-tabular">
                                -Rp {{ number_format($cab['kas_keluar_bulan_ini'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <span class="text-xs sm:text-sm font-bold text-slate-900 num-tabular">
                                    Rp {{ number_format($cab['saldo_kas'], 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="text-[11px] font-semibold text-emerald-800">
                                    Lunas: Rp {{ number_format($cab['spp_lunas_nominal'], 0, ',', '.') }} ({{ $cab['spp_lunas_count'] }})
                                </div>
                                @if($cab['spp_piutang_nominal'] > 0)
                                    <div class="text-[10px] font-semibold text-amber-700 mt-0.5">
                                        Tempo: Rp {{ number_format($cab['spp_piutang_nominal'], 0, ',', '.') }} ({{ $cab['spp_belum_count'] }})
                                    </div>
                                @else
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        Tidak ada tunggakan
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('admin.dashboard', ['cabang_id' => $cab['id']]) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-900 font-semibold text-[11px] border border-blue-200/80 transition-colors"
                                    title="Masuk ke Dashboard Operasional {{ $cab['nama'] }}">
                                    <span>Buka Cabang</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada data cabang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof ApexCharts === 'undefined') {
            console.error('ApexCharts library not loaded');
            return;
        }

        let isDark = document.documentElement.classList.contains('dark');

        // 1. Chart Arus Kas Konsolidasi 6 Bulan (Area Chart)
        const cashflowOptions = {
            chart: {
                type: 'area',
                height: 280,
                toolbar: { show: false },
                fontFamily: 'Inter, system-ui, sans-serif',
                background: 'transparent'
            },
            theme: {
                mode: isDark ? 'dark' : 'light'
            },
            series: [
                {
                    name: 'Kas Masuk Konsolidasi',
                    data: @json($chartKonsolidasiMasuk)
                },
                {
                    name: 'Kas Keluar Konsolidasi',
                    data: @json($chartKonsolidasiKeluar)
                }
            ],
            colors: ['#10b981', '#f43f5e'],
            dataLabels: { enabled: false },
            stroke: { curve: 'monotoneCubic', width: 2.5 },
            markers: { size: 3.5, strokeWidth: 0, hover: { size: 6 } },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.3,
                    opacityTo: 0.04,
                    stops: [0, 95, 100]
                }
            },
            xaxis: {
                categories: @json($chartKonsolidasiBulan),
                labels: { style: { colors: isDark ? '#94a3b8' : '#64748b', fontSize: '11px' } },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                min: 0,
                labels: {
                    formatter: function (value) {
                        if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                        if (value >= 1000) return 'Rp ' + (value / 1000).toFixed(0) + 'rb';
                        return 'Rp ' + value;
                    },
                    style: { colors: isDark ? '#94a3b8' : '#64748b', fontSize: '11px' }
                }
            },
            tooltip: {
                theme: isDark ? 'dark' : 'light',
                y: {
                    formatter: function (val) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
                    }
                }
            },
            grid: { borderColor: isDark ? '#1e293b' : '#f1f5f9', strokeDashArray: 4 },
            legend: { show: false }
        };

        const cashflowEl = document.querySelector("#chart-konsolidasi-cashflow");
        let cashflowChart = null;
        if (cashflowEl) {
            cashflowChart = new ApexCharts(cashflowEl, cashflowOptions);
            cashflowChart.render();
        }

        // 2. Chart Demografi Jenjang Konsolidasi (Donut Chart)
        const jenjangOptions = {
            chart: {
                type: 'donut',
                height: 215,
                fontFamily: 'Inter, system-ui, sans-serif',
                background: 'transparent'
            },
            theme: {
                mode: isDark ? 'dark' : 'light'
            },
            series: [
                {{ $jenjangKonsolidasi['TK'] }},
                {{ $jenjangKonsolidasi['SD'] }},
                {{ $jenjangKonsolidasi['SMP'] }},
                {{ $jenjangKonsolidasi['SMA_SMK'] }}
            ],
            labels: ['TK', 'SD', 'SMP', 'SMA / SMK'],
            colors: ['#fbbf24', '#3b82f6', '#10b981', '#8b5cf6'],
            legend: { show: false },
            dataLabels: { enabled: true, dropShadow: { enabled: false } },
            stroke: { width: 2, colors: [isDark ? '#0f172a' : '#ffffff'] },
            plotOptions: {
                pie: {
                    donut: {
                        size: '68%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Siswa',
                                fontSize: '11px',
                                color: isDark ? '#94a3b8' : '#64748b',
                                formatter: function () {
                                    return '{{ $totalSiswaKonsolidasi }}';
                                }
                            },
                            value: {
                                fontSize: '18px',
                                fontWeight: 700,
                                color: isDark ? '#ffffff' : '#0f172a',
                                offsetY: -2
                            }
                        }
                    }
                }
            }
        };

        const jenjangEl = document.querySelector("#chart-konsolidasi-jenjang");
        let jenjangChart = null;
        if (jenjangEl) {
            jenjangChart = new ApexCharts(jenjangEl, jenjangOptions);
            jenjangChart.render();
        }

        window.addEventListener('theme-changed', function(e) {
            const dark = e.detail.isDark;
            if (cashflowChart) {
                cashflowChart.updateOptions({
                    theme: { mode: dark ? 'dark' : 'light' },
                    xaxis: { labels: { style: { colors: dark ? '#94a3b8' : '#64748b' } } },
                    yaxis: { labels: { style: { colors: dark ? '#94a3b8' : '#64748b' } } },
                    grid: { borderColor: dark ? '#1e293b' : '#f1f5f9' },
                    legend: { labels: { colors: dark ? '#cbd5e1' : '#475569' } },
                    tooltip: { theme: dark ? 'dark' : 'light' }
                });
            }
            if (jenjangChart) {
                jenjangChart.updateOptions({
                    theme: { mode: dark ? 'dark' : 'light' },
                    stroke: { colors: [dark ? '#0f172a' : '#ffffff'] },
                    legend: { labels: { colors: dark ? '#cbd5e1' : '#475569' } },
                    plotOptions: {
                        pie: {
                            donut: {
                                labels: {
                                    total: { color: dark ? '#94a3b8' : '#64748b' },
                                    value: { color: dark ? '#ffffff' : '#0f172a' }
                                }
                            }
                        }
                    }
                });
            }
        });
    });
</script>
@endpush
@endsection
