@extends('layouts.admin')

@section('title', 'Riwayat Pembayaran — LKP Sang Siroju Lillah')

@section('content')
<div class="space-y-5 pb-20 lg:pb-2">

    @include('ortu.partials.spp-alert')

    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-6 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/70">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                    Riwayat Pembayaran
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    @if($selectedAnak)
                        Daftar pembayaran SPP yang sudah dilunasi untuk <strong>{{ $selectedAnak->nama }}</strong> ({{ $selectedAnak->jenjang }} · Kelas {{ $selectedAnak->kelas == 0 ? 'TK' : $selectedAnak->kelas }}).
                    @else
                        Daftar pembayaran SPP yang telah dilakukan orang tua.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($anakList->count() > 1)
                    <form method="GET" action="{{ route('ortu.pembayaran') }}" class="flex items-center gap-2">
                        <label for="select-anak-bayar" class="text-xs font-semibold text-slate-500">Pilih Anak:</label>
                        <select id="select-anak-bayar" name="siswa_id" onchange="this.form.submit()"
                            class="py-1.5 pl-3 pr-8 text-xs font-bold rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                            @foreach($anakList as $anak)
                                <option value="{{ $anak->id }}" {{ $selectedAnak?->id === $anak->id ? 'selected' : '' }}>
                                    {{ $anak->nama }} ({{ $anak->jenjang }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                @if($selectedAnak)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        {{ $riwayatPembayaran->count() }} Pembayaran Lunas
                    </span>
                @endif
            </div>
        </div>

        @if($selectedAnak)
            @if($riwayatPembayaran->isNotEmpty())
                @php
                    $namaBulanList = [
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                    ];
                @endphp
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500 bg-slate-50/70">
                                <th class="py-2.5 px-3">Periode</th>
                                <th class="py-2.5 px-3">Nama Pembayar</th>
                                <th class="py-2.5 px-3">Tanggal Bayar</th>
                                <th class="py-2.5 px-3">No. Kwitansi</th>
                                <th class="py-2.5 px-3 text-right">Nominal</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach($riwayatPembayaran as $bayar)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="py-2.5 px-3 font-semibold text-slate-900 whitespace-nowrap">
                                        {{ $namaBulanList[(int) $bayar->bulan] ?? ('Bulan '.$bayar->bulan) }} {{ $bayar->tahun }}
                                    </td>
                                    <td class="py-2.5 px-3 font-medium text-slate-800">
                                        {{ $bayar->nama_pembayar ?: '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-600 whitespace-nowrap num-tabular">
                                        {{ $bayar->tanggal_bayar ? \Illuminate\Support\Carbon::parse($bayar->tanggal_bayar)->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                        {{ $bayar->no_kwitansi ?: '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-bold text-slate-900 whitespace-nowrap num-tabular">
                                        Rp {{ number_format($bayar->nominal, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            Lunas
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-6 text-center rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-500">
                    Belum ada riwayat pembayaran SPP yang tercatat untuk siswa ini.
                </div>
            @endif
        @else
            <div class="p-6 text-center rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-500">
                Belum ada data siswa yang terhubung dengan akun orang tua ini. Hubungi admin cabang jika memerlukan bantuan.
            </div>
        @endif
    </div>

</div>
@endsection
