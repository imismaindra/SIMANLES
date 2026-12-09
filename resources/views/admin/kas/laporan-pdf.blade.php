<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan {{ $namaBulan }} {{ $selectedTahun }} — {{ $currentCabang['nama'] ?? 'Cabang' }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 18px 22px;
            line-height: 1.4;
        }
        .header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            margin: 0;
            font-size: 15px;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .header .sub {
            margin-top: 3px;
            font-size: 10px;
            color: #475569;
        }
        .meta-table {
            width: 100%;
            margin-top: 8px;
            border-collapse: collapse;
        }
        .meta-table td {
            font-size: 9.5px;
            padding: 2px 0;
            color: #334155;
        }
        .section-title {
            margin: 14px 0 6px;
            font-size: 11px;
            font-weight: bold;
            color: #1e3a8a;
            border-left: 3px solid #1e3a8a;
            padding-left: 6px;
            text-transform: uppercase;
        }
        .summary-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px;
        }
        .summary-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
            background: #f8fafc;
            vertical-align: top;
        }
        .summary-label {
            font-size: 8.5px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .summary-value {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 3px;
        }
        .summary-note {
            font-size: 8.5px;
            color: #475569;
            margin-top: 2px;
        }
        .text-emerald { color: #065f46; }
        .text-rose { color: #9f1239; }
        .text-blue { color: #1e3a8a; }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data th {
            background: #f1f5f9;
            color: #334155;
            font-size: 8.5px;
            text-transform: uppercase;
            text-align: left;
            padding: 6px 7px;
            border: 1px solid #cbd5e1;
        }
        table.data td {
            padding: 5px 7px;
            border: 1px solid #e2e8f0;
            font-size: 9px;
            vertical-align: top;
        }
        table.data tr:nth-child(even) td {
            background: #fafbfc;
        }
        .right { text-align: right; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
        }
        .badge-lunas { background: #dcfce7; color: #166534; }
        .badge-belum { background: #fef3c7; color: #92400e; }
        .badge-masuk { background: #dcfce7; color: #166534; }
        .badge-keluar { background: #ffe4e6; color: #9f1239; }
        .footer {
            margin-top: 16px;
            font-size: 8.5px;
            color: #64748b;
            text-align: right;
        }
        .two-col {
            width: 100%;
            border-collapse: collapse;
        }
        .two-col > tbody > tr > td {
            width: 50%;
            vertical-align: top;
        }
        .two-col > tbody > tr > td:first-child {
            padding-right: 6px;
        }
        .two-col > tbody > tr > td:last-child {
            padding-left: 6px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Keuangan Bulanan — LKP Sang Siroju Lillah</h1>
        <div class="sub">Rekapitulasi Pembayaran SPP Siswa, Buku Kas Masuk &amp; Pengeluaran Operasional</div>
        <table class="meta-table">
            <tr>
                <td style="width: 55%;"><strong>Cabang:</strong> {{ $currentCabang['nama'] ?? '-' }} ({{ $currentCabang['kode'] ?? '-' }})</td>
                <td style="width: 45%;" class="right"><strong>Periode:</strong> {{ $namaBulan }} {{ $selectedTahun }}</td>
            </tr>
            <tr>
                <td><strong>Dicetak pada:</strong> {{ $printedAt }} WIB</td>
                <td class="right"><strong>Total Tagihan SPP:</strong> {{ $sppSummary['total_tagihan'] }} siswa</td>
            </tr>
        </table>
    </div>

    <!-- Ringkasan Eksekutif -->
    <div class="section-title">1. Ringkasan Keuangan &amp; Pembayaran SPP</div>
    <table class="summary-grid">
        <tr>
            <td class="summary-box" style="width: 25%;">
                <div class="summary-label">Siswa Sudah Bayar</div>
                <div class="summary-value text-emerald">{{ $sppSummary['lunas_count'] }} / {{ $sppSummary['total_tagihan'] }} Siswa</div>
                <div class="summary-note">Nominal: Rp {{ number_format($sppSummary['nominal_lunas'], 0, ',', '.') }}</div>
            </td>
            <td class="summary-box" style="width: 25%;">
                <div class="summary-label">Belum Bayar SPP</div>
                <div class="summary-value text-rose">{{ $sppSummary['belum_bayar_count'] }} Siswa</div>
                <div class="summary-note">Piutang: Rp {{ number_format($sppSummary['nominal_belum_bayar'], 0, ',', '.') }}</div>
            </td>
            <td class="summary-box" style="width: 25%;">
                <div class="summary-label">Total Kas Masuk</div>
                <div class="summary-value text-emerald">Rp {{ number_format($rekap['total_masuk'], 0, ',', '.') }}</div>
                <div class="summary-note">SPP, Pendaftaran &amp; Lainnya</div>
            </td>
            <td class="summary-box" style="width: 25%;">
                <div class="summary-label">Total Pengeluaran</div>
                <div class="summary-value text-rose">Rp {{ number_format($rekap['total_keluar'], 0, ',', '.') }}</div>
                <div class="summary-note">Saldo Bersih: <strong class="text-blue">Rp {{ number_format($rekap['saldo_bersih'], 0, ',', '.') }}</strong></div>
            </td>
        </tr>
    </table>

    <!-- Rincian Per Kategori -->
    <div class="section-title">2. Rincian Pemasukan &amp; Pengeluaran per Kategori</div>
    <table class="two-col">
        <tr>
            <td>
                <table class="data">
                    <thead>
                        <tr>
                            <th>Kategori Kas Masuk</th>
                            <th class="right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rincianMasuk as $kat => $nom)
                            <tr>
                                <td>{{ $kat }}</td>
                                <td class="right bold text-emerald">Rp {{ number_format($nom, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="center">Tidak ada kas masuk pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
            <td>
                <table class="data">
                    <thead>
                        <tr>
                            <th>Kategori Pengeluaran</th>
                            <th class="right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rincianKeluar as $kat => $nom)
                            <tr>
                                <td>{{ $kat }}</td>
                                <td class="right bold text-rose">Rp {{ number_format($nom, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="center">Tidak ada pengeluaran pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <!-- Detail Mutasi Buku Kas -->
    <div class="section-title">3. Rincian Transaksi Buku Kas ({{ $transaksiList->count() }} Transaksi)</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;" class="center">No</th>
                <th style="width: 13%;">Tanggal</th>
                <th style="width: 11%;" class="center">Jenis</th>
                <th style="width: 17%;">Kategori</th>
                <th style="width: 36%;">Keterangan</th>
                <th style="width: 18%;" class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transaksiList as $idx => $trx)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($trx->tanggal)->format('d/m/Y') }}</td>
                    <td class="center">
                        <span class="badge {{ $trx->tipe === 'masuk' ? 'badge-masuk' : 'badge-keluar' }}">
                            {{ $trx->tipe === 'masuk' ? 'MASUK' : 'KELUAR' }}
                        </span>
                    </td>
                    <td class="bold">{{ $trx->kategori }}</td>
                    <td>{{ $trx->keterangan }}</td>
                    <td class="right bold {{ $trx->tipe === 'masuk' ? 'text-emerald' : 'text-rose' }}">
                        {{ $trx->tipe === 'masuk' ? '+' : '-' }} Rp {{ number_format($trx->nominal, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="center">Belum ada mutasi transaksi kas pada periode {{ $namaBulan }} {{ $selectedTahun }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Detail Pembayaran SPP Siswa -->
    <div class="section-title">4. Rincian Pembayaran SPP Siswa ({{ $sppSummary['lunas_count'] }} Lunas / {{ $sppSummary['total_tagihan'] }} Tagihan)</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;" class="center">No</th>
                <th style="width: 24%;">Nama Siswa</th>
                <th style="width: 12%;">Jenjang</th>
                <th style="width: 11%;" class="center">Status</th>
                <th style="width: 13%;">Tgl Bayar</th>
                <th style="width: 19%;">Nama Pembayar</th>
                <th style="width: 16%;" class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sppList as $idx => $spp)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td class="bold">{{ $spp->siswa->nama ?? '-' }}</td>
                    <td>{{ $spp->siswa->jenjang ?? '-' }} · Kls {{ ($spp->siswa?->kelas ?? 0) == 0 ? 'TK' : $spp->siswa->kelas }}</td>
                    <td class="center">
                        <span class="badge {{ $spp->status === 'lunas' ? 'badge-lunas' : 'badge-belum' }}">
                            {{ $spp->status === 'lunas' ? 'LUNAS' : 'BELUM' }}
                        </span>
                    </td>
                    <td>{{ $spp->tanggal_bayar ? \Illuminate\Support\Carbon::parse($spp->tanggal_bayar)->format('d/m/Y') : '-' }}</td>
                    <td>{{ $spp->nama_pembayar ?: '-' }}</td>
                    <td class="right bold">Rp {{ number_format($spp->nominal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="center">Belum ada tagihan SPP pada periode {{ $namaBulan }} {{ $selectedTahun }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini digenerate otomatis oleh SIMANLES — {{ $currentCabang['nama'] ?? 'Cabang' }} ({{ $printedAt }} WIB)
    </div>
</body>
</html>
