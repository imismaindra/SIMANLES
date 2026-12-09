@extends('layouts.admin')

@section('title', 'Distribusi & Manajemen Guru — LKP Sang Siroju Lillah')

@section('content')
<div class="space-y-6">

    <!-- Header & Action Row -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-6 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-200/70">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Distribusi & Kapasitas Guru</h1>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-900 border border-amber-200">
                        Batas Ketat: Max 6 Siswa / Guru
                    </span>
                </div>
            </div>

            <!-- Action Buttons: Import & Tambah Guru -->
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5 w-full lg:w-auto shrink-0">
                <!-- Trigger Import Excel Guru -->
                <button type="button" onclick="openModal('modal-import-guru')"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 active:bg-emerald-200 text-emerald-800 font-semibold text-xs border border-emerald-200/80 transition-colors">
                    <svg class="w-4 h-4 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                    </svg>
                    <span>Import Excel</span>
                </button>

                <!-- Trigger Tambah Guru Baru -->
                <button type="button" onclick="openModal('modal-tambah-guru')"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-900 hover:bg-blue-800 active:bg-blue-950 text-white font-semibold text-xs shadow-xs transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <line x1="12" y1="5" x2="12" y2="19" />
                        <line x1="5" y1="12" x2="19" y2="12" />
                    </svg>
                    <span>Tambah Guru</span>
                </button>
            </div>
        </div>

        <!-- Summary Strip: Total Pengajar -->
        <div class="mt-4">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Guru Pengajar</p>
                    <div class="mt-1 flex items-baseline gap-1.5">
                        <span class="text-2xl font-bold text-slate-900 num-tabular">{{ $totalGuru }}</span>
                        <span class="text-xs text-slate-500">guru aktif</span>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400">Terdaftar di cabang ini</p>
            </div>
        </div>
    </div>

    <!-- Teacher Account Grid -->
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <!-- Filter Kualifikasi -->
            <div class="flex items-center gap-1.5 overflow-x-auto flex-nowrap pb-0.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach(['' => 'Semua', 'TK' => 'TK', 'SD' => 'SD', 'SMP' => 'SMP', 'SMA_SMK' => 'SMA / SMK'] as $val => $label)
                    <button type="button" onclick="setKualifikasiFilter('{{ $val }}', this)"
                        class="kualifikasi-filter-btn shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer {{ $val === '' ? 'bg-blue-900 text-white shadow-2xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <!-- Search Input Nama Guru -->
            <div class="relative w-full sm:w-72">
                <input type="text" id="search-guru-input" onkeyup="filterGuruCards()" placeholder="Cari nama guru..."
                    class="w-full pl-9 pr-8 py-2 text-xs rounded-xl bg-white border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600 shadow-2xs placeholder:text-slate-400">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <button type="button" id="clear-search-guru" onclick="clearGuruSearch()" class="hidden absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <div id="no-guru-found" class="hidden py-12 text-center text-slate-400 text-sm bg-white rounded-2xl border border-slate-200">
            Tidak ditemukan guru dengan nama tersebut.
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($guruList as $guru)
                @php
                    $assignedCount = $guru->siswa->count();
                    $isFull = $assignedCount >= 6;
                    $percent = round(($assignedCount / 6) * 100);
                @endphp
                <div data-guru-name="{{ strtolower($guru->nama) }}" data-guru-kualifikasi="{{ implode(',', $guru->jenjang_list) }}" class="guru-card-item bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-2xs flex flex-col justify-between space-y-3.5 hover:border-blue-200 transition-colors">
                    <!-- Top: Avatar, Name & Actions -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($guru->foto_url)
                                <div class="relative overflow-hidden w-11 h-11 rounded-xl shrink-0 border border-slate-200 shadow-xs bg-slate-200 dark:bg-slate-800">
                                    <div class="skeleton-shimmer absolute inset-0"></div>
                                    <img src="{{ $guru->foto_url }}" alt="{{ $guru->nama }}" loading="lazy" decoding="async" class="w-full h-full object-cover relative z-10 opacity-0 transition-opacity duration-300" onload="this.classList.remove('opacity-0'); this.previousElementSibling?.remove();" onerror="this.parentElement.style.display='none'; this.parentElement.nextElementSibling?.classList.remove('hidden');">
                                </div>
                                <div class="hidden w-11 h-11 rounded-xl bg-blue-100 text-blue-900 font-bold text-sm flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($guru->nama, 0, 2)) }}
                                </div>
                            @else
                                <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-900 font-bold text-sm flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($guru->nama, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-900 text-sm truncate">{{ $guru->nama }}</h3>
                                <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                                    <span class="inline-block text-[10.5px] px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-mono font-semibold">
                                        {{ $guru->no_pegawai ?: 'NIP-3100' }}
                                    </span>
                                    @if($guru->isPrivate())
                                        <span class="inline-block text-[10px] px-2 py-0.5 rounded-md bg-violet-100 text-violet-800 font-bold border border-violet-200 whitespace-nowrap">
                                            Private
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="confirmResetPasswordGuru('{{ $guru->id }}', '{{ addslashes($guru->nama) }}')"
                                class="p-1.5 text-slate-500 hover:text-amber-700 bg-slate-50 hover:bg-amber-50 border border-slate-200/80 rounded-lg transition-colors cursor-pointer"
                                title="Reset Password ke Tanggal Lahir">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                            </button>
                            <button type="button" onclick='openEditGuru(@json($guru))'
                                class="p-1.5 text-slate-500 hover:text-blue-800 bg-slate-50 hover:bg-blue-50 border border-slate-200/80 rounded-lg transition-colors" title="Edit Profil & Kualifikasi Guru">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </button>
                            <button type="button" onclick="confirmDeleteGuru('{{ $guru->id }}', '{{ addslashes($guru->nama) }}')"
                                class="p-1.5 text-slate-500 hover:text-rose-600 bg-slate-50 hover:bg-rose-50 border border-slate-200/80 rounded-lg transition-colors" title="Hapus Guru">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Account & Contact Details -->
                    <div class="pt-3 border-t border-slate-100 space-y-2 text-xs">
                        <div class="flex items-center gap-2 text-slate-600 min-w-0">
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span class="truncate">{{ $guru->email ?: '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-slate-600">
                            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span class="font-mono text-[11.5px]">{{ $guru->no_telp ?: '-' }}</span>
                        </div>
                    </div>

                    <!-- Kualifikasi Jenjang Badges -->
                    <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">
                        <span class="text-[10.5px] font-semibold text-slate-400 uppercase tracking-wider">Kualifikasi</span>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @foreach($guru->jenjang_list as $jj)
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-900 text-[10.5px] font-bold border border-blue-200/70">
                                    {{ $jj === 'SMA_SMK' ? 'SMA / SMK' : $jj }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-12 text-center text-slate-400 text-sm bg-white rounded-2xl border border-slate-200">
                    Belum ada data guru terdaftar di cabang ini.
                </div>
            @endforelse
        </div>
    </div>

</div>

<!-- Modal 2: Tambah Guru Baru -->
<div id="modal-tambah-guru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-xl w-full border border-slate-200 shadow-2xl overflow-hidden my-8">
        <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
            <div>
                <h3 class="font-bold text-base text-slate-900">Tambah Guru Baru</h3>
                <p class="text-xs text-slate-500">Cabang Penempatan: <strong>{{ $currentCabang['nama'] }}</strong></p>
            </div>
            <button type="button" onclick="closeModal('modal-tambah-guru')" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('web.guru.store') }}" class="p-5 sm:p-6 space-y-4">
            @csrf
            <input type="hidden" name="cabang_id" value="{{ $currentCabang['id'] }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Guru & Gelar *</label>
                    <input type="text" name="nama" required placeholder="Contoh: Rina Novitasari, S.Pd."
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Guru *</label>
                    <select name="tipe_guru"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                        <option value="reguler">Reguler (Maks. 6 siswa, presensi QR cabang)</option>
                        <option value="private">Private (Tanpa batas siswa, jam fleksibel + wajib GPS)</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Pegawai / NIP (Username Login)</label>
                    <input type="text" name="no_pegawai" placeholder="NIP-3105 (kosongkan untuk generate otomatis)"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                    <p class="text-[11px] text-slate-500 mt-1">Guru login menggunakan NIP sebagai username dan tanggal lahir sebagai password default.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp / HP</label>
                    <input type="tel" name="no_telp" placeholder="08xxxxxxxxxx"
                        inputmode="numeric"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir (Password Default Akun)</label>
                    <input type="date" name="tanggal_lahir"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kualifikasi Jenjang Mengajar *</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach(['TK', 'SD', 'SMP', 'SMA_SMK'] as $jenjangOpt)
                            <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium cursor-pointer hover:bg-slate-100">
                                <input type="checkbox" name="kualifikasi[]" value="{{ $jenjangOpt }}" class="rounded text-blue-900 focus:ring-blue-600">
                                <span>{{ $jenjangOpt === 'SMA_SMK' ? 'SMA / SMK' : $jenjangOpt }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Tempat Tinggal</label>
                    <textarea name="alamat" rows="2" placeholder="Jl. Mawar No..."
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600"></textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('modal-tambah-guru')"
                    class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-semibold">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-800 text-white text-xs font-bold shadow-xs">
                    Simpan Data Guru
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: Edit Profil & Kualifikasi Guru -->
<div id="modal-edit-guru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-xl w-full border border-slate-200 shadow-2xl overflow-hidden my-8">
        <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
            <div>
                <h3 class="font-bold text-base text-slate-900" id="modal-edit-guru-title">Edit Profil Guru</h3>
                <p class="text-xs text-slate-500">Perbarui kontak dan kualifikasi jenjang mengajar</p>
            </div>
            <button type="button" onclick="closeModal('modal-edit-guru')" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="form-edit-guru" method="POST" action="" class="p-5 sm:p-6 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Guru & Gelar *</label>
                    <input type="text" name="nama" id="edit-guru-nama" required
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Guru *</label>
                    <select name="tipe_guru" id="edit-guru-tipe"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                        <option value="reguler">Reguler (Maks. 6 siswa, presensi QR cabang)</option>
                        <option value="private">Private (Tanpa batas siswa, jam fleksibel + wajib GPS)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp / HP</label>
                    <input type="tel" name="no_telp" id="edit-guru-telp" placeholder="08xxxxxxxxxx"
                        inputmode="numeric"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-slate-700">Tanggal Lahir</label>
                        <span class="text-[10px] text-slate-400 font-medium">(Hanya lihat)</span>
                    </div>
                    <input type="date" id="edit-guru-tanggal-lahir" readonly tabindex="-1"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-100 border border-slate-200 text-slate-500 cursor-not-allowed select-none pointer-events-none focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kualifikasi Jenjang Mengajar *</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach(['TK', 'SD', 'SMP', 'SMA_SMK'] as $jenjangOpt)
                            <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium cursor-pointer hover:bg-slate-100">
                                <input type="checkbox" name="kualifikasi[]" value="{{ $jenjangOpt }}" id="edit-kualifikasi-{{ $jenjangOpt }}" class="rounded text-blue-900 focus:ring-blue-600">
                                <span>{{ $jenjangOpt === 'SMA_SMK' ? 'SMA / SMK' : $jenjangOpt }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Tempat Tinggal</label>
                    <textarea name="alamat" id="edit-guru-alamat" rows="2"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600"></textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('modal-edit-guru')"
                    class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-semibold">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-800 text-white text-xs font-bold shadow-xs">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 4: Import Guru Excel -->
<div id="modal-import-guru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl max-w-md w-full border border-slate-200 shadow-2xl p-5 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-200/80">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Import Data Guru (Excel / CSV)</h3>
                <p class="text-xs text-slate-500">Cabang Penempatan: <strong>{{ $currentCabang['nama'] }}</strong></p>
            </div>
            <button type="button" onclick="closeModal('modal-import-guru')" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('web.guru.import') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="cabang_id" value="{{ $currentCabang['id'] }}">

            <div class="p-3 bg-blue-50/70 border border-blue-200/70 rounded-xl text-xs text-blue-900 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-bold">Format Kolom Header Excel:</p>
                    <a href="{{ route('web.guru.template') }}"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white hover:bg-blue-100 text-blue-900 border border-blue-200 font-bold text-[11px] shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Unduh Template</span>
                    </a>
                </div>
                <p class="font-mono text-[11px] bg-white p-1.5 rounded border border-blue-200">
                    nama, no_pegawai, no_telp, tanggal_lahir, alamat, kualifikasi, tipe_guru
                </p>
                <p class="text-[11px] text-blue-800">Kolom kualifikasi dipisah koma (contoh: <code>SD,SMP</code>). Isi <code>tipe_guru</code> dengan <code>reguler</code> atau <code>private</code>.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih File (.xlsx, .xls, .csv) *</label>
                <input type="file" name="file" required accept=".xlsx,.xls,.csv"
                    class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-900 hover:file:bg-blue-100 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeModal('modal-import-guru')"
                    class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-semibold">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white text-xs font-bold shadow-xs">
                    Mulai Import
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 5: Detail Siswa Bimbingan Guru -->
<div id="modal-detail-siswa-guru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-lg w-full border border-slate-200 shadow-2xl overflow-hidden my-8">
        <!-- Header -->
        <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
            <div class="flex items-center gap-3 min-w-0">
                <div id="modal-detail-guru-avatar" class="w-10 h-10 rounded-xl bg-blue-100 text-blue-900 font-bold text-sm flex items-center justify-center shrink-0">
                    GU
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="font-bold text-base text-slate-900 truncate" id="modal-detail-guru-nama">Detail Guru</h3>
                        <span id="modal-detail-guru-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold"></span>
                    </div>
                    <p class="text-xs text-slate-400 font-mono" id="modal-detail-guru-nip">NIP-3100</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modal-detail-siswa-guru')" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Body -->
        <div class="p-5 space-y-4">
            <!-- Kualifikasi -->
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Kualifikasi:</span>
                <div id="modal-detail-guru-kualifikasi" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>

            <!-- List Siswa -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-700">Daftar Siswa Bimbingan Aktif:</p>
                    <span id="modal-detail-guru-counter" class="text-xs text-slate-500 font-medium"></span>
                </div>
                <div id="modal-detail-siswa-list" class="max-h-[360px] overflow-y-auto space-y-2 pr-1">
                    <!-- Dinamis via JS -->
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-200/80 flex items-center justify-end">
            <button type="button" onclick="closeModal('modal-detail-siswa-guru')"
                class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200/80 text-xs font-semibold transition-colors">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- Modal 7: Konfirmasi Reset Password Guru -->
<div id="modal-confirm-reset-password-guru" onclick="closeModal('modal-confirm-reset-password-guru')" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4">
    <div onclick="event.stopPropagation()" class="bg-white rounded-2xl max-w-sm w-full p-5 sm:p-6 shadow-2xl border border-slate-200 text-center space-y-4">
        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 mx-auto flex items-center justify-center shadow-xs">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
            </svg>
        </div>
        <div>
            <h3 class="text-base font-bold text-slate-900">Reset Password Guru?</h3>
            <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                Password akun <strong id="reset-password-guru-name" class="text-slate-800"></strong> akan dikembalikan ke <strong class="text-slate-700">tanggal lahirnya (YYYY-MM-DD)</strong>.
            </p>
        </div>
        <div class="grid grid-cols-2 gap-3 pt-2">
            <button type="button" onclick="closeModal('modal-confirm-reset-password-guru')"
                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold text-xs transition-colors cursor-pointer">
                Batal
            </button>
            <form id="form-reset-password-guru" method="POST" action="" class="w-full m-0 p-0 block">
                @csrf
                <button type="submit"
                    class="w-full px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs transition-colors shadow-xs block text-center cursor-pointer">
                    Ya, Reset
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Modal 6: Konfirmasi Hapus Guru -->
<div id="modal-confirm-delete-guru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 sm:p-6 shadow-2xl border border-slate-200 text-center space-y-4">
        <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 mx-auto flex items-center justify-center shadow-xs">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
        </div>
        <div>
            <h3 class="text-base font-bold text-slate-900">Hapus Data Guru?</h3>
            <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                Apakah Anda yakin ingin menghapus data pengajar <strong id="delete-guru-name" class="text-slate-800"></strong>? Seluruh siswa bimbingan akan otomatis dilepas ke antrean.
            </p>
        </div>
        <div class="grid grid-cols-2 gap-3 pt-2">
            <button type="button" onclick="closeModal('modal-confirm-delete-guru')"
                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold text-xs transition-colors cursor-pointer">
                Batal
            </button>
            <form id="form-delete-guru" method="POST" action="" class="w-full m-0 p-0 block">
                @csrf
                @method('DELETE')
                <button type="submit"
                    class="w-full px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition-colors shadow-xs block text-center cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    const guruDataMap = @json($guruList->keyBy('id'));

    function openDetailSiswaGuru(guruId) {
        const guru = guruDataMap[guruId];
        if (!guru) return;

        document.getElementById('modal-detail-guru-avatar').textContent = (guru.nama || 'GU').substring(0, 2).toUpperCase();
        document.getElementById('modal-detail-guru-nama').textContent = guru.nama;
        document.getElementById('modal-detail-guru-nip').textContent = guru.no_pegawai || 'NIP-3100';

        // Kualifikasi badges
        const kualifikasiContainer = document.getElementById('modal-detail-guru-kualifikasi');
        kualifikasiContainer.innerHTML = '';
        (guru.jenjang_list || []).forEach(function(jj) {
            const span = document.createElement('span');
            span.className = 'px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold border border-slate-200/60';
            span.textContent = jj;
            kualifikasiContainer.appendChild(span);
        });

        // Kapasitas Badge (Full = Hijau, Belum Full = Orange)
        const count = (guru.siswa || []).length;
        const isFull = count >= 6;
        const badge = document.getElementById('modal-detail-guru-badge');
        badge.className = 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold ' +
            (isFull ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200');
        badge.textContent = isFull ? '6/6 PENUH' : 'Tersisa ' + (6 - count) + ' Slot';

        document.getElementById('modal-detail-guru-counter').textContent = count + ' / 6 Siswa';

        // Siswa list
        const listContainer = document.getElementById('modal-detail-siswa-list');
        listContainer.innerHTML = '';

        if (!guru.siswa || guru.siswa.length === 0) {
            listContainer.innerHTML = '<div class="py-6 text-center text-slate-400 text-xs italic bg-slate-50 rounded-xl border border-dashed border-slate-200">Belum ada siswa yang dibimbing oleh guru ini.</div>';
        } else {
            const ul = document.createElement('ul');
            ul.className = 'space-y-2';

            guru.siswa.forEach(function(s, idx) {
                const li = document.createElement('li');
                li.className = 'flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 hover:bg-slate-100/70 transition-colors';

                const escapeHtml = (val) => String(val ?? '').replace(/[&<>"']/g, (ch) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[ch]));
                const unassignRoute = '/guru/unassign/' + encodeURIComponent(s.id);
                const csrfToken = '{{ csrf_token() }}';

                li.innerHTML = `
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-900 font-bold text-xs flex items-center justify-center shrink-0">
                            ${idx + 1}
                        </span>
                        <div class="min-w-0">
                            <p class="font-bold text-xs text-slate-900 truncate">${escapeHtml(s.nama)}</p>
                            <p class="text-[11px] text-slate-500">
                                <span class="font-semibold text-blue-900">${escapeHtml(s.jenjang)}</span> · Kelas ${escapeHtml(s.kelas)}
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="${unassignRoute}" onsubmit="return confirm('Lepas siswa ' + ${JSON.stringify(s.nama)} + ' dari guru ' + ${JSON.stringify(guru.nama)} + '?');" class="shrink-0">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <button type="submit" class="inline-flex items-center gap-1 text-[11px] text-slate-500 hover:text-rose-600 bg-white hover:bg-rose-50 border border-slate-200 hover:border-rose-200 px-2 py-1 rounded-lg font-semibold transition-colors" title="Lepas dari guru ini">
                            <span>Lepas</span>
                            <span>&times;</span>
                        </button>
                    </form>
                `;
                ul.appendChild(li);
            });
            listContainer.appendChild(ul);
        }

        openModal('modal-detail-siswa-guru');
    }

    function openEditGuru(data) {
        document.getElementById('form-edit-guru').action = '/guru/' + data.id;
        document.getElementById('modal-edit-guru-title').textContent = 'Edit Guru: ' + data.nama;
        document.getElementById('edit-guru-nama').value = data.nama || '';
        document.getElementById('edit-guru-tipe').value = data.tipe_guru || 'reguler';
        document.getElementById('edit-guru-telp').value = data.no_telp || '';
        document.getElementById('edit-guru-tanggal-lahir').value = data.tanggal_lahir ? data.tanggal_lahir.substring(0, 10) : '';
        document.getElementById('edit-guru-alamat').value = data.alamat || '';

        // Checkboxes
        ['TK', 'SD', 'SMP', 'SMA_SMK'].forEach(function(jj) {
            const cb = document.getElementById('edit-kualifikasi-' + jj);
            if (cb) {
                cb.checked = (data.jenjang_list || []).includes(jj);
            }
        });

        openModal('modal-edit-guru');
    }

    function confirmDeleteGuru(guruId, guruNama) {
        document.getElementById('form-delete-guru').action = '/guru/' + guruId;
        document.getElementById('delete-guru-name').textContent = guruNama;
        openModal('modal-confirm-delete-guru');
    }

    function confirmResetPasswordGuru(guruId, guruNama) {
        document.getElementById('form-reset-password-guru').action = '/guru/' + guruId + '/reset-password';
        document.getElementById('reset-password-guru-name').textContent = guruNama;
        openModal('modal-confirm-reset-password-guru');
    }

    function openAssignModal(guruId, guruNama, guruJenjangStr) {
        document.getElementById('assign-guru-id').value = guruId;
        document.getElementById('modal-assign-title').textContent = 'Tugaskan Siswa ke ' + guruNama;
        document.getElementById('modal-assign-subtitle').textContent = 'Kualifikasi Guru: ' + guruJenjangStr;

        const allowedJenjangs = guruJenjangStr.split(',');
        const select = document.getElementById('assign-siswa-select');

        for (let i = 0; i < select.options.length; i++) {
            const opt = select.options[i];
            if (!opt.value) continue;
            const jj = opt.getAttribute('data-jenjang');
            if (allowedJenjangs.includes(jj)) {
                opt.style.display = '';
                opt.disabled = false;
            } else {
                opt.style.display = 'none';
                opt.disabled = true;
            }
        }

        openModal('modal-assign-guru');
    }

    let selectedKualifikasi = '';

    function setKualifikasiFilter(kualifikasi, btnEl) {
        selectedKualifikasi = kualifikasi;
        document.querySelectorAll('.kualifikasi-filter-btn').forEach(function(btn) {
            if (btn === btnEl) {
                btn.className = 'kualifikasi-filter-btn shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer bg-blue-900 text-white shadow-2xs';
            } else {
                btn.className = 'kualifikasi-filter-btn shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer bg-white border border-slate-200 text-slate-700 hover:bg-slate-100';
            }
        });
        filterGuruCards();
    }

    function filterGuruCards() {
        const query = (document.getElementById('search-guru-input').value || '').toLowerCase().trim();
        const cards = document.querySelectorAll('.guru-card-item');
        const clearBtn = document.getElementById('clear-search-guru');
        let visibleCount = 0;

        if (clearBtn) {
            if (query.length > 0) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
            }
        }

        cards.forEach(function(card) {
            const name = (card.getAttribute('data-guru-name') || '').toLowerCase();
            const kualifikasiList = (card.getAttribute('data-guru-kualifikasi') || '').split(',').map(s => s.trim()).filter(Boolean);
            const matchName = !query || name.includes(query);
            const matchKualifikasi = !selectedKualifikasi || kualifikasiList.includes(selectedKualifikasi);

            if (matchName && matchKualifikasi) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const noResult = document.getElementById('no-guru-found');
        if (noResult) {
            noResult.classList.toggle('hidden', visibleCount > 0);
        }
    }

    function clearGuruSearch() {
        const input = document.getElementById('search-guru-input');
        if (input) {
            input.value = '';
            filterGuruCards();
            input.focus();
        }
    }
</script>
@endsection

