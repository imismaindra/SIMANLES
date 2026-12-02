@extends('layouts.admin')

@section('title', 'Riwayat Capaian Belajar — LKP Sang Siroju Lillah')

@section('content')
<div class="space-y-5 pb-20 lg:pb-2">

    <!-- Header & Filter -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-6 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/70">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                    Riwayat Capaian Belajar
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    @if($selectedAnak)
                        Catatan harian <strong>{{ $selectedAnak->nama }}</strong> ({{ $selectedAnak->jenjang }} · Kelas {{ $selectedAnak->kelas == 0 ? 'TK' : $selectedAnak->kelas }})
                    @else
                        Daftar riwayat catatan belajar harian anak.
                    @endif
                </p>
            </div>

            @if($selectedAnak)
                <form method="GET" action="{{ route('ortu.riwayat') }}" class="flex flex-wrap items-center gap-2">
                    @if($anakList->count() > 1)
                        <select name="siswa_id" onchange="this.form.submit()"
                            class="py-1.5 px-3 text-xs font-bold rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                            @foreach($anakList as $anak)
                                <option value="{{ $anak->id }}" {{ $selectedAnak->id === $anak->id ? 'selected' : '' }}>
                                    {{ $anak->nama }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                    <select name="bulan" onchange="this.form.submit()"
                        class="py-1.5 px-3 text-xs font-semibold rounded-xl bg-slate-50 border border-slate-200 text-slate-700 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                        <option value="">Semua Bulan</option>
                        @for($m = 1; $m <= 12; $m++)
                            @php $namaBln = \Carbon\Carbon::create(2026, $m, 1)->locale('id')->translatedFormat('F'); @endphp
                            <option value="{{ $m }}" {{ (int) $selectedBulan === $m ? 'selected' : '' }}>{{ $namaBln }}</option>
                        @endfor
                    </select>
                    <select name="tahun" onchange="this.form.submit()"
                        class="py-1.5 px-3 text-xs font-semibold rounded-xl bg-slate-50 border border-slate-200 text-slate-700 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                        @for($y = now()->year; $y >= now()->year - 2; $y--)
                            <option value="{{ $y }}" {{ (int) $selectedTahun === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </form>
            @endif
        </div>

        @if($selectedAnak)
            <div class="space-y-2.5">
                <!-- Total Catatan Banner -->
                <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Catatan Periode Ini</span>
                    <span class="text-lg font-bold text-slate-900 num-tabular">{{ $stats['total'] }}</span>
                </div>

                <!-- 6-Card Balanced Grid (2x3 Mobile, 3x2 Tablet, 6x1 Desktop) -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                    <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200/70 flex flex-col justify-between">
                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-emerald-800 leading-tight">Sangat Baik</p>
                        <p class="text-xl font-bold text-emerald-950 mt-1 num-tabular">{{ $stats['sangat_baik'] }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-200/70 flex flex-col justify-between">
                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-blue-800 leading-tight">Baik</p>
                        <p class="text-xl font-bold text-blue-950 mt-1 num-tabular">{{ $stats['baik'] }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-rose-50/70 border border-rose-200/70 flex flex-col justify-between">
                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-rose-800 leading-tight">Pendampingan</p>
                        <p class="text-xl font-bold text-rose-950 mt-1 num-tabular">{{ $stats['perlu_pendampingan'] }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-violet-50/70 border border-violet-200/70 flex flex-col justify-between">
                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-violet-800 leading-tight">Sakit</p>
                        <p class="text-xl font-bold text-violet-950 mt-1 num-tabular">{{ $stats['sakit'] ?? 0 }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-sky-50/70 border border-sky-200/70 flex flex-col justify-between">
                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-sky-800 leading-tight">Izin</p>
                        <p class="text-xl font-bold text-sky-950 mt-1 num-tabular">{{ $stats['izin'] ?? 0 }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-100 border border-slate-300/80 flex flex-col justify-between">
                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-600 leading-tight">Tidak Masuk</p>
                        <p class="text-xl font-bold text-slate-900 mt-1 num-tabular">{{ $stats['tidak_masuk'] ?? 0 }}</p>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Timeline Riwayat Catatan Belajar -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-2xs space-y-2.5">
        @forelse($catatanList as $note)
            <div class="p-3.5 sm:p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-blue-900 text-white text-[11px] font-bold num-tabular">
                            {{ $note->tanggal->locale('id')->translatedFormat('d M Y') }}
                        </span>
                        <span class="text-xs font-semibold text-slate-500">
                            {{ $note->tanggal->locale('id')->translatedFormat('l') }}
                        </span>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $note->capaian_badge_class }}">
                        {{ $note->capaian_label }}
                    </span>
                </div>

                @if($note->materi)
                    <p class="text-xs font-bold text-slate-900">Materi: {{ $note->materi }}</p>
                @endif

                <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">{{ $note->catatan }}</p>

                <p class="text-[11px] text-slate-400">
                    Guru: {{ $note->guru->nama ?? 'Guru Pembimbing' }}
                </p>
            </div>
        @empty
            <div class="py-10 text-center text-xs text-slate-400">
                Belum ada catatan capaian belajar pada periode ini.
            </div>
        @endforelse
    </div>

</div>
@endsection
