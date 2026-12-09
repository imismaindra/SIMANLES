@extends('layouts.admin')

@section('title', 'Jadwal Mengajar & Siswa Bimbingan — LKP Sang Siroju Lillah')

@section('content')
<div class="space-y-6 pb-6 lg:pb-0">

    <!-- Header & Action Row -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-6 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-200/70">
            <div>
                @if($isGuru)
                    @php
                        $jamSekarang = now()->hour;
                        $salamWaktu = match (true) {
                            $jamSekarang >= 4 && $jamSekarang < 11 => 'Selamat Pagi',
                            $jamSekarang >= 11 && $jamSekarang < 15 => 'Selamat Siang',
                            $jamSekarang >= 15 && $jamSekarang < 18 => 'Selamat Sore',
                            default => 'Selamat Malam',
                        };
                        $namaGuruSapaan = trim($loggedGuru->nama ?? auth()->user()->name);
                        $namaGuruSapaan = preg_match('/^(bu|ibu)\b/i', $namaGuruSapaan) ? $namaGuruSapaan : 'Bu ' . $namaGuruSapaan;
                    @endphp
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                        {{ $salamWaktu }}, {{ $namaGuruSapaan }}
                    </h1>
                @else
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                        Jadwal Mengajar & Siswa Bimbingan
                    </h1>
                @endif
            </div>

            @if(! $isGuru)
            <!-- Action Cluster -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <!-- Search Input -->
                <div class="relative w-full sm:w-64">
                    <input type="text" id="search-jadwal-input" onkeyup="filterJadwalCards()" placeholder="Cari guru atau nama siswa..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600 shadow-2xs placeholder:text-slate-400">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                <button type="button" onclick="openModal('modal-tambah-jadwal')"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-blue-900 hover:bg-blue-800 active:bg-blue-950 text-white font-bold text-sm shadow-sm transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <line x1="12" y1="5" x2="12" y2="19" />
                        <line x1="5" y1="12" x2="19" y2="12" />
                    </svg>
                    <span>Buat Sesi Jadwal</span>
                </button>
            </div>
            @endif
        </div>

        <!-- Stat Siswa Terbimbing -->
        <div class="mt-4">
            <div class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-200/60 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold text-blue-900 uppercase tracking-wider">Siswa Terbimbing</p>
                    <div class="mt-0.5 flex items-baseline gap-1.5">
                        <span class="text-xl sm:text-2xl font-bold text-blue-950 num-tabular">{{ $totalSiswaTerjadwal }}</span>
                        <span class="text-xs text-blue-700">anak</span>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Aktif
                </span>
            </div>
        </div>
    </div>

    @if(! $isGuru && isset($unassignedStudents) && $unassignedStudents->isNotEmpty())
        <!-- Antrean Siswa Belum Ada Guru (Dipindah ke Jadwal Mengajar & Bimbingan) -->
        <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4 sm:p-5 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-amber-200/70">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                    <h3 class="font-bold text-slate-900 text-sm">Antrean Siswa Belum Memiliki Guru Pembimbing ({{ $unassignedStudents->count() }})</h3>
                </div>
                <p class="text-xs text-amber-900">
                    Pasangkan pembimbing guru secara manual di bawah:
                </p>
            </div>

            <div class="mt-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                @foreach($unassignedStudents as $uSiswa)
                    <div class="p-3 rounded-xl bg-white border border-amber-200/80 shadow-2xs flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-xs text-slate-900 truncate">{{ $uSiswa->nama }}</p>
                            <p class="text-[11px] text-slate-500">
                                <span class="font-semibold text-amber-900">{{ $uSiswa->jenjang }}</span> · Kelas {{ $uSiswa->kelas == 0 ? 'TK' : $uSiswa->kelas }}
                            </p>
                        </div>

                        <form method="POST" action="{{ route('web.guru.assign') }}" class="flex items-center gap-1 shrink-0">
                            @csrf
                            <input type="hidden" name="siswa_id" value="{{ $uSiswa->id }}">
                            <select name="guru_id" required
                                class="text-[11px] bg-slate-50 border border-slate-200 rounded-lg py-1 px-2 focus:ring-1 focus:ring-blue-600 max-w-[130px] truncate">
                                <option value="">Pilih Guru...</option>
                                @foreach($daftarGuru as $g)
                                    @php
                                        $canTeach = $g->canTeachJenjang($uSiswa->jenjang);
                                        $isFull = $g->siswa->count() >= 6;
                                    @endphp
                                    @if($canTeach && !$isFull)
                                        <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->siswa->count() }}/6)</option>
                                    @endif
                                @endforeach
                            </select>
                            <button type="submit" class="px-2 py-1 rounded-lg bg-blue-900 text-white font-bold text-[11px] hover:bg-blue-800" title="Tugaskan Siswa">
                                &check;
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Cards Grid: Setiap Guru & List Siswa yang Diajar -->
    @php
        $isSingleGuru = $isGuru || $jadwalPerGuru->count() === 1;
    @endphp

    <div id="jadwal-grid-container" class="{{ $isSingleGuru ? 'w-full' : 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4.5' }}">
        @forelse($jadwalPerGuru as $j)
            @php
                $guru = $isGuru ? ($loggedGuru ?? $j->guru) : $j->guru;
                $muridList = ($isGuru && isset($assignedStudents))
                    ? $assignedStudents
                    : ($guru ? $guru->siswa->where('status', 'aktif') : collect());
                if ($muridList->isEmpty() && $j->siswa) {
                    $muridList = collect([$j->siswa]);
                }
            @endphp
            <div data-search-target="{{ strtolower(($guru->nama ?? '').' '.$muridList->pluck('nama')->implode(' ')) }}"
                class="jadwal-card-item w-full bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-6 shadow-2xs flex flex-col justify-between space-y-4">
                
                <div>
                    @if(! $isGuru)
                    <!-- Top: Teacher Header (Avatar, Name, NIP & Status Kuota) -->
                    <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-3 min-w-0">
                            @php
                                $cardFotoUrl = $guru?->foto_url ?? ($isGuru ? auth()->user()?->foto_url : null);
                                $isPrivateGuru = $guru && $guru->isPrivate();
                            @endphp
                            @if($cardFotoUrl)
                                <div class="relative overflow-hidden w-11 h-11 rounded-xl shrink-0 border {{ $isPrivateGuru ? 'border-violet-300 ring-2 ring-violet-200' : 'border-slate-200 dark:border-slate-700' }} shadow-xs bg-slate-200 dark:bg-slate-800">
                                    <div class="skeleton-shimmer absolute inset-0"></div>
                                    <img src="{{ $cardFotoUrl }}" alt="{{ $guru->nama ?? 'Guru Pengajar' }}" loading="lazy" decoding="async" class="w-full h-full object-cover relative z-10 opacity-0 transition-opacity duration-300" onload="this.classList.remove('opacity-0'); this.previousElementSibling?.remove();" onerror="this.parentElement.style.display='none'; this.parentElement.nextElementSibling?.classList.remove('hidden');">
                                </div>
                                <div class="hidden w-11 h-11 rounded-xl {{ $isPrivateGuru ? 'bg-violet-100 text-violet-800 border border-violet-200' : 'bg-blue-100 text-blue-900' }} font-bold text-base flex items-center justify-center shrink-0">
                                    @if($isPrivateGuru)
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z" />
                                        </svg>
                                    @else
                                        {{ strtoupper(substr($guru->nama ?? 'GU', 0, 2)) }}
                                    @endif
                                </div>
                            @elseif($isPrivateGuru)
                                <div class="w-11 h-11 rounded-xl bg-violet-100 text-violet-800 border border-violet-200 flex items-center justify-center shrink-0" title="Guru Private">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z" />
                                    </svg>
                                </div>
                            @else
                                <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-900 font-bold text-base flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($guru->nama ?? 'GU', 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-900 text-sm sm:text-base truncate">{{ $guru->nama ?? 'Guru Pengajar' }}</h3>
                                <span class="text-[10.5px] font-mono px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 font-bold">
                                    {{ $guru->no_pegawai ?: 'NIP-3101' }}
                                </span>
                            </div>
                        </div>

                        <!-- Status Badge (Tanpa Jam Sesi) -->
                        @if($isPrivateGuru)
                            <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1.5 rounded-xl shrink-0 bg-violet-100 text-violet-800 border border-violet-200">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z" />
                                </svg>
                                <span>Private</span>
                            </span>
                        @else
                            <span class="text-xs font-bold px-2.5 py-1.5 rounded-xl shrink-0 {{ $muridList->count() >= 6 ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                {{ $muridList->count() }}/6 Siswa
                            </span>
                        @endif
                    </div>
                    @endif

                    @if($isGuru)
                        <!-- Daftar Lengkap Siswa Bimbingan (Langsung Tampil untuk Guru) -->
                        <div>
                            @php
                                $sudahCatatanCount = isset($todayNotes) ? $muridList->filter(fn ($m) => $todayNotes->has($m->id))->count() : 0;
                                $belumCatatanCount = max(0, $muridList->count() - $sudahCatatanCount);
                            @endphp

                            @if($muridList->isNotEmpty())
                                <div class="mb-3.5 p-3 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-2 {{ $belumCatatanCount > 0 ? 'bg-amber-50/80 border-amber-200 text-amber-950' : 'bg-emerald-50/80 border-emerald-200 text-emerald-950' }}">
                                    <div class="flex items-center gap-2 text-xs font-semibold">
                                        <span class="w-2 h-2 rounded-full shrink-0 {{ $belumCatatanCount > 0 ? 'bg-amber-500 animate-pulse' : 'bg-emerald-500' }}"></span>
                                        @if($belumCatatanCount > 0)
                                            <span>Wajib Harian: <strong>{{ $belumCatatanCount }} dari {{ $muridList->count() }} siswa</strong> belum diisi catatan belajar hari ini.</span>
                                        @else
                                            <span>Semua catatan belajar harian ({{ $muridList->count() }}/{{ $muridList->count() }} siswa) sudah diisi hari ini.</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] font-bold num-tabular shrink-0">
                                        {{ now()->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                </div>
                            @endif

                            <div class="flex items-center justify-between mb-2.5">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-blue-900 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <span>Daftar Siswa Bimbingan</span>
                                </h4>
                            </div>

                            @if($muridList->isNotEmpty())
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                    @foreach($muridList as $sw)
                                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 space-y-2 transition-all hover:border-blue-300 hover:shadow-xs">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="font-bold text-slate-900 dark:text-white text-sm truncate">
                                                    {{ $sw->nama }}
                                                </div>
                                                <span class="shrink-0 px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-blue-100 dark:bg-blue-950 text-blue-900 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                                    Kelas {{ $sw->kelas }}
                                                </span>
                                            </div>

                                            <div class="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                                                <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                                    <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.099.824z" />
                                                </svg>
                                                @if($sw->no_telp_ortu)
                                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $sw->no_telp_ortu) }}" target="_blank"
                                                        class="font-mono text-emerald-700 dark:text-emerald-400 font-semibold hover:underline truncate"
                                                        title="Hubungi Orang Tua via WhatsApp">
                                                        {{ $sw->no_telp_ortu }}
                                                    </a>
                                                    @if($sw->nama_ibu)
                                                        <span class="text-[11px] text-slate-400 truncate">({{ $sw->nama_ibu }})</span>
                                                    @endif
                                                @else
                                                    <span class="font-mono text-slate-400">-</span>
                                                @endif
                                            </div>

                                            <div class="flex items-start gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                                <span class="line-clamp-2 leading-relaxed" title="{{ $sw->alamat }}">
                                                    {{ $sw->alamat ?: 'Alamat belum diisi' }}
                                                </span>
                                            </div>

                                            @php
                                                $noteToday = isset($todayNotes) ? $todayNotes->get($sw->id) : null;
                                            @endphp
                                            <div class="pt-2 border-t border-slate-200/70 space-y-2">
                                                @if($noteToday)
                                                    <div class="p-2 rounded-lg bg-emerald-50/70 border border-emerald-200/70 text-[11px] space-y-1">
                                                        <div class="flex items-center justify-between gap-1">
                                                            <span class="font-bold text-emerald-800">Catatan Hari Ini</span>
                                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $noteToday->capaian_badge_class }}">
                                                                {{ $noteToday->capaian_label }}
                                                            </span>
                                                        </div>
                                                        @if($noteToday->materi)
                                                            <p class="font-semibold text-slate-700 truncate">Materi: {{ $noteToday->materi }}</p>
                                                        @endif
                                                        <p class="text-slate-600 line-clamp-2">{{ $noteToday->catatan }}</p>
                                                    </div>
                                                @endif

                                                <button type="button"
                                                    onclick="openCatatanModal(this)"
                                                    data-siswa-id="{{ $sw->id }}"
                                                    data-siswa-nama="{{ $sw->nama }}"
                                                    data-materi="{{ $noteToday?->materi ?? '' }}"
                                                    data-capaian="{{ $noteToday?->capaian ?? 'baik' }}"
                                                    data-catatan="{{ $noteToday?->catatan ?? '' }}"
                                                    class="w-full py-2 px-3 rounded-xl text-xs font-bold transition-colors cursor-pointer {{ $noteToday ? 'bg-slate-200/80 hover:bg-slate-300/80 text-slate-800' : 'bg-blue-900 hover:bg-blue-800 text-white shadow-2xs' }}">
                                                    {{ $noteToday ? 'Edit Catatan Hari Ini' : 'Tulis Catatan Wajib Hari Ini' }}
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="py-8 text-center rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-slate-400 text-xs italic">
                                    Belum ada siswa bimbingan dialokasikan untuk Anda.
                                </div>
                            @endif
                        </div>
                    @else
                        @php
                            $isPrivateGuru = $guru && $guru->isPrivate();
                            $assignedCount = $muridList->count();
                            $isFull = ! $isPrivateGuru && $assignedCount >= 6;
                            $percent = round(($assignedCount / 6) * 100);
                        @endphp

                        @if(! $isPrivateGuru)
                            <!-- Kuota Progress Bar -->
                            <div class="mt-3.5 space-y-1">
                                <div class="flex justify-between text-xs">
                                    <span class="text-slate-500 font-medium">Beban Bimbingan:</span>
                                    <span class="font-bold {{ $isFull ? 'text-emerald-700' : 'text-amber-800' }} num-tabular">{{ $assignedCount }} / 6 Siswa</span>
                                </div>
                                <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all {{ $isFull ? 'bg-emerald-500' : 'bg-amber-500' }}"
                                        style="width: {{ $percent }}%"></div>
                                </div>
                            </div>
                        @endif

                        <!-- Trigger Popup Modal List Siswa -->
                        <button type="button" 
                            onclick="openModal('modal-siswa-{{ $j->id }}')" 
                            class="w-full mt-3 flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-blue-50/90 active:bg-blue-100 text-slate-700 hover:text-blue-900 border border-slate-200/90 font-semibold text-xs transition-all shadow-2xs group cursor-pointer">
                            <span class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-blue-900 group-hover:scale-110 transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span>List Siswa ({{ $muridList->count() }})</span>
                            </span>
                            <span class="flex items-center gap-1 text-[11px] font-semibold text-blue-700 group-hover:underline">
                                <span>Lihat List</span>
                                <svg class="w-3.5 h-3.5 text-blue-600 group-hover:translate-x-0.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </button>

                        @if($guru)
                        <div class="mt-2.5">
                            @if(! $isFull)
                                <button type="button" onclick="openAssignModalJadwal('{{ $guru->id }}', '{{ addslashes($guru->nama) }}', '{{ implode(',', $guru->jenjang_list) }}')"
                                    class="w-full py-3 px-4 rounded-xl bg-blue-50 hover:bg-blue-100 active:bg-blue-200/70 text-blue-900 font-bold text-sm border border-blue-200/70 transition-colors flex items-center justify-center gap-2 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <line x1="12" y1="5" x2="12" y2="19" />
                                        <line x1="5" y1="12" x2="19" y2="12" />
                                    </svg>
                                    <span>Tambah Siswa Bimbingan</span>
                                </button>
                            @else
                                <div class="text-center py-1.5 text-xs text-emerald-800 font-semibold bg-emerald-50/80 border border-emerald-200/80 rounded-xl">
                                    &check; Kapasitas Penuh (Maksimal 6)
                                </div>
                            @endif
                        </div>
                        @endif
                    @endif
                </div>

                @if(! $isGuru)
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-400">
                    <span>{{ $j->cabang->nama ?? $currentCabang['nama'] }}</span>
                    <form method="POST" action="{{ route('web.jadwal.destroy', $j->id) }}" onsubmit="return confirm('Hapus sesi jadwal {{ $guru->nama ?? 'Guru' }}?');" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-500 hover:text-rose-700 font-semibold text-[11px] transition-colors" title="Hapus Jadwal Guru Ini">
                            Hapus Sesi
                        </button>
                    </form>
                </div>
                @endif
            </div>

            @if(! $isGuru)
            <!-- Popup Modal List Siswa -->
            <div id="modal-siswa-{{ $j->id }}" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4">
                <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden flex flex-col max-h-[85vh] animate-in fade-in duration-150" onclick="event.stopPropagation()">
                    <!-- Modal Header -->
                    <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800/50 shrink-0">
                        <div>
                            <h3 class="font-bold text-base text-slate-900 dark:text-white flex items-center gap-2">
                                <span>Daftar Siswa Bimbingan</span>
                                <span class="text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-900 dark:bg-blue-950 dark:text-blue-300 font-bold">
                                    {{ $muridList->count() }} Siswa
                                </span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $guru->nama ?? 'Guru Pengajar' }} ({{ $guru->no_pegawai ?: 'NIP-3101' }})</p>
                        </div>
                        <button type="button" onclick="closeModal('modal-siswa-{{ $j->id }}')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Modal Body (Scrollable List Siswa) -->
                    <div class="p-4 sm:p-5 overflow-y-auto space-y-2.5 flex-1">
                        @forelse($muridList as $sw)
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/60 space-y-2 transition-all hover:border-blue-300 hover:shadow-xs">
                                <!-- Nama Siswa & Kelas -->
                                <div class="flex items-center justify-between gap-2">
                                    <div class="font-bold text-slate-900 dark:text-white text-sm truncate">
                                        {{ $sw->nama }}
                                    </div>
                                    <span class="shrink-0 px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-blue-100 dark:bg-blue-950 text-blue-900 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                        Kelas {{ $sw->kelas }}
                                    </span>
                                </div>

                                <!-- Kontak WA Orang Tua -->
                                <div class="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                                    <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.099.824z" />
                                    </svg>
                                    @if($sw->no_telp_ortu)
                                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $sw->no_telp_ortu) }}" target="_blank"
                                            class="font-mono text-emerald-700 dark:text-emerald-400 font-semibold hover:underline truncate"
                                            title="Hubungi Orang Tua via WhatsApp">
                                            {{ $sw->no_telp_ortu }}
                                        </a>
                                        @if($sw->nama_ibu)
                                            <span class="text-[11px] text-slate-400">({{ $sw->nama_ibu }})</span>
                                        @endif
                                    @else
                                        <span class="font-mono text-slate-400">-</span>
                                    @endif
                                </div>

                                <!-- Alamat Lengkap -->
                                <div class="flex items-start gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="line-clamp-2 leading-relaxed" title="{{ $sw->alamat }}">
                                        {{ $sw->alamat ?: 'Alamat belum diisi' }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-slate-400 text-xs italic">
                                Belum ada siswa bimbingan dialokasikan untuk pengajar ini.
                            </div>
                        @endforelse
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800 flex justify-end bg-slate-50/50 dark:bg-slate-800/30 shrink-0">
                        <button type="button" onclick="closeModal('modal-siswa-{{ $j->id }}')" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-200 font-semibold text-xs transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
            @endif
        @empty
            <div class="col-span-full py-16 text-center bg-white rounded-2xl border border-slate-200">
                <div class="w-12 h-12 mx-auto rounded-xl bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <h3 class="font-bold text-slate-900 text-sm">Belum Ada Jadwal Mengajar</h3>
                <p class="text-xs text-slate-400 mt-1">Tambahkan sesi jadwal mengajar untuk guru pengajar.</p>
            </div>
        @endforelse
    </div>

</div>

@if(! $isGuru)
<!-- Modal: Buat Jadwal Baru -->
<div id="modal-tambah-jadwal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full border border-slate-200 shadow-2xl overflow-hidden animate-in fade-in duration-150">
        <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
            <div>
                <h3 class="font-bold text-base text-slate-900">Buat Sesi Jadwal Mengajar</h3>
                <p class="text-xs text-slate-500">Deteksi bentrok waktu otomatis di seluruh cabang</p>
            </div>
            <button type="button" onclick="closeModal('modal-tambah-jadwal')" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('web.jadwal.store') }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="cabang_id" value="{{ $currentCabang['id'] }}">
            <input type="hidden" name="hari" value="Senin">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pengajar *</label>
                <select name="guru_id" required
                    class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                    <option value="">-- Pilih Guru --</option>
                    @foreach($daftarGuru as $g)
                        <option value="{{ $g->id }}">{{ $g->nama }} (Kualifikasi: {{ implode(', ', $g->jenjang_list) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Mulai *</label>
                    <input type="time" name="jam_mulai" required value="18:00"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Selesai *</label>
                    <input type="time" name="jam_selesai" required value="20:00"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                </div>
            </div>

            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-500">
                <p><strong>Info Sesi:</strong> Jadwal mengajar berlaku konsisten untuk 5 hari kerja (Senin s/d Jumat). Siswa bimbingan otomatis terhubung dari data alokasi guru.</p>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeModal('modal-tambah-jadwal')"
                    class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-semibold">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-800 text-white text-xs font-bold shadow-xs">
                    Simpan Jadwal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Assign Siswa ke Guru Tertentu -->
<div id="modal-assign-guru-jadwal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl max-w-md w-full border border-slate-200 shadow-2xl p-5 space-y-4">
        <div>
            <h3 class="font-bold text-slate-900 text-base" id="modal-assign-jadwal-title">Tugaskan Siswa ke Guru</h3>
            <p class="text-xs text-slate-500 mt-0.5" id="modal-assign-jadwal-subtitle">Pilih siswa yang kompatibel</p>
        </div>

        <form method="POST" action="{{ route('web.guru.assign') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="guru_id" id="assign-jadwal-guru-id">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Siswa Tanpa Guru *</label>
                <select name="siswa_id" id="assign-jadwal-siswa-select" required
                    class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                    <option value="">-- Pilih Siswa --</option>
                    @foreach($unassignedStudents ?? [] as $uS)
                        <option value="{{ $uS->id }}" data-jenjang="{{ $uS->jenjang }}">
                            {{ $uS->nama }} ({{ $uS->jenjang }} - Kelas {{ $uS->kelas == 0 ? 'TK' : $uS->kelas }})
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Hanya siswa dengan jenjang yang cocok dengan guru ini yang dapat ditugaskan.</p>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeModal('modal-assign-guru-jadwal')"
                    class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-semibold">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-800 text-white text-xs font-bold shadow-xs">
                    Tugaskan Siswa
                </button>
            </div>
        </form>
    </div>
</div>

@endif

<!-- Modal Catatan Belajar Harian Siswa -->
<div id="modal-catatan-belajar" onclick="closeModal('modal-catatan-belajar')"
    class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4">
    <div onclick="event.stopPropagation()" class="bg-white rounded-2xl max-w-md w-full border border-slate-200 shadow-2xl p-5 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Catatan Belajar Harian</h3>
                <p id="catatan-siswa-label" class="text-xs text-slate-500 mt-0.5">Siswa</p>
            </div>
            <button type="button" onclick="closeModal('modal-catatan-belajar')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('web.jadwal.catatan') }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="siswa_id" id="catatan-siswa-id">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Materi / Topik Belajar</label>
                <input type="text" name="materi" id="catatan-materi" placeholder="Contoh: Perkalian & Pembagian Pecahan"
                    class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Capaian Belajar *</label>
                <select name="capaian" id="catatan-capaian" required
                    class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                    <option value="sangat_baik">Sangat Baik</option>
                    <option value="baik">Baik</option>
                    <option value="cukup">Cukup</option>
                    <option value="perlu_pendampingan">Perlu Pendampingan</option>
                    <option value="sakit">Sakit</option>
                    <option value="izin">Izin</option>
                    <option value="tidak_masuk">Tidak Masuk</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan untuk Orang Tua *</label>
                <textarea name="catatan" id="catatan-teks" rows="3" required
                    placeholder="Tuliskan perkembangan anak, pemahaman materi, dan saran latihan di rumah..."
                    class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeModal('modal-catatan-belajar')"
                    class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-semibold">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-800 text-white text-xs font-bold shadow-xs">
                    Simpan Catatan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openCatatanModal(btn) {
        document.getElementById('catatan-siswa-id').value = btn.dataset.siswaId || '';
        document.getElementById('catatan-siswa-label').textContent = 'Siswa: ' + (btn.dataset.siswaNama || '');
        document.getElementById('catatan-materi').value = btn.dataset.materi || '';
        document.getElementById('catatan-capaian').value = btn.dataset.capaian || 'baik';
        document.getElementById('catatan-teks').value = btn.dataset.catatan || '';
        openModal('modal-catatan-belajar');
    }
    function openAssignModalJadwal(guruId, guruNama, jenjangCsv) {
        const titleEl = document.getElementById('modal-assign-jadwal-title');
        const subEl = document.getElementById('modal-assign-jadwal-subtitle');
        const guruInput = document.getElementById('assign-jadwal-guru-id');
        const selectEl = document.getElementById('assign-jadwal-siswa-select');
        if (!selectEl || !guruInput) return;

        titleEl.textContent = 'Tugaskan Siswa ke ' + guruNama;
        subEl.textContent = 'Kualifikasi: ' + jenjangCsv.replace(/,/g, ', ');
        guruInput.value = guruId;

        const allowed = jenjangCsv.split(',').map(s => s.trim()).filter(Boolean);
        Array.from(selectEl.options).forEach(opt => {
            if (!opt.value) return;
            const j = opt.getAttribute('data-jenjang');
            opt.hidden = allowed.length > 0 && !allowed.includes(j);
        });
        selectEl.value = '';
        openModal('modal-assign-guru-jadwal');
    }

    function filterJadwalCards() {
        const query = (document.getElementById('search-jadwal-input')?.value || '').toLowerCase().trim();
        const cards = document.querySelectorAll('.jadwal-card-item');

        cards.forEach(card => {
            const target = card.getAttribute('data-search-target') || '';
            if (!query || target.includes(query)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }
</script>
@endpush
@endsection
