@extends('layouts.admin')

@section('title', 'Dashboard Orang Tua — LKP Sang Siroju Lillah')

@section('content')
<div class="space-y-5 pb-20 lg:pb-2">

    @include('ortu.partials.spp-alert')

    <!-- Header & Child Selector -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-6 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/70">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                    Capaian Belajar Anak
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pantau catatan perkembangan &amp; materi belajar harian dari guru pembimbing.
                </p>
            </div>

            @if($anakList->count() > 1)
                <form method="GET" action="{{ route('ortu.dashboard') }}" class="flex items-center gap-2 shrink-0">
                    <label for="select-anak" class="text-xs font-semibold text-slate-500">Pilih Anak:</label>
                    <select id="select-anak" name="siswa_id" onchange="this.form.submit()"
                        class="py-2 pl-3 pr-8 text-xs font-bold rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                        @foreach($anakList as $anak)
                            <option value="{{ $anak->id }}" {{ $selectedAnak?->id === $anak->id ? 'selected' : '' }}>
                                {{ $anak->nama }} ({{ $anak->jenjang }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @if($selectedAnak)
            <!-- Profil Ringkas Anak -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200/70">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-900">Nama Siswa</p>
                    <p class="text-sm sm:text-base font-bold text-slate-900 mt-0.5">{{ $selectedAnak->nama }}</p>
                    <p class="text-xs text-blue-800 mt-0.5">
                        {{ $selectedAnak->jenjang }} · Kelas {{ $selectedAnak->kelas == 0 ? 'TK' : $selectedAnak->kelas }}
                    </p>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Guru Pembimbing</p>
                    <p class="text-sm sm:text-base font-bold text-slate-900 mt-0.5">
                        {{ $selectedAnak->guru->nama ?? 'Menunggu Penugasan' }}
                    </p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $selectedAnak->cabang->nama ?? '-' }}</p>
                </div>

                <div class="p-3.5 rounded-xl {{ $todayNote ? 'bg-emerald-50/70 border border-emerald-200/80' : 'bg-amber-50/70 border border-amber-200/80' }}">
                    <p class="text-[11px] font-semibold uppercase tracking-wider {{ $todayNote ? 'text-emerald-900' : 'text-amber-900' }}">
                        Status Catatan Hari Ini
                    </p>
                    <p class="text-sm sm:text-base font-bold {{ $todayNote ? 'text-emerald-950' : 'text-amber-950' }} mt-0.5">
                        {{ $todayNote ? $todayNote->capaian_label : 'Belum Ada Catatan' }}
                    </p>
                    <p class="text-xs {{ $todayNote ? 'text-emerald-800' : 'text-amber-800' }} mt-0.5">
                        {{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </p>
                </div>
            </div>

            <!-- Highlight Catatan Hari Ini -->
            <div class="p-4 rounded-xl border {{ $todayNote ? 'bg-emerald-50/40 border-emerald-200' : 'bg-slate-50 border-slate-200/80' }}">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b {{ $todayNote ? 'border-emerald-200/70' : 'border-slate-200/70' }}">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full {{ $todayNote ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        <h2 class="text-xs sm:text-sm font-bold text-slate-900">Capaian Belajar Hari Ini</h2>
                    </div>
                    @if($todayNote)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $todayNote->capaian_badge_class }}">
                            {{ $todayNote->capaian_label }}
                        </span>
                    @endif
                </div>

                @if($todayNote)
                    <div class="mt-2.5 space-y-1.5 text-xs sm:text-sm">
                        @if($todayNote->materi)
                            <p class="font-semibold text-slate-800">
                                Materi: <span class="text-blue-900">{{ $todayNote->materi }}</span>
                            </p>
                        @endif
                        <p class="text-slate-700 leading-relaxed">{{ $todayNote->catatan }}</p>
                        <p class="text-[11px] text-slate-500 pt-1">
                            Ditulis oleh <strong>{{ $todayNote->guru->nama ?? 'Guru Pembimbing' }}</strong>
                        </p>
                    </div>
                @else
                    <p class="mt-2.5 text-xs text-slate-500">
                        Guru pembimbing belum menuliskan catatan belajar untuk sesi hari ini.
                    </p>
                @endif
            </div>
        @else
            <div class="p-6 text-center rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-500">
                Belum ada data siswa yang terhubung dengan akun orang tua ini. Hubungi admin cabang jika memerlukan bantuan.
            </div>
        @endif
    </div>

</div>
@endsection
