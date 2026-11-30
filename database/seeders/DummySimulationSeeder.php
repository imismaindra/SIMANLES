<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Cabang;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\PembayaranSpp;
use App\Models\QrToken;
use App\Models\Siswa;
use App\Models\TarifSpp;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DummySimulationSeeder extends Seeder
{
    public const CABANG_PREFIX = 'sim-cab-';

    public const GURU_PREFIX = 'sim-guru-';

    public const EMAIL_PREFIX = 'sim.';

    public const EMAIL_DOMAIN = '@simulasi.lespintar.id';

    public const KWITANSI_PREFIX = 'KW/SIM-';

    public const KAS_PREFIX = '[SIMULASI] ';

    /**
     * Isi data dummy simulasi 3 cabang selama 2 bulan (bulan lalu & bulan ini).
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            self::clear();

            $now = Carbon::now();
            $months = [
                $now->copy()->subMonthNoOverflow()->startOfMonth(),
                $now->copy()->startOfMonth(),
            ];

            $cabangConfigs = [
                [
                    'id' => self::CABANG_PREFIX.'1',
                    'kode' => 'SIM-SBY',
                    'nama' => 'Cabang Simulasi Surabaya',
                    'alamat' => 'Jl. Simulasi Raya No. 10, Surabaya',
                    'pimpinan_email' => self::EMAIL_PREFIX.'cabang.sby'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Simulasi Surabaya',
                ],
                [
                    'id' => self::CABANG_PREFIX.'2',
                    'kode' => 'SIM-MLG',
                    'nama' => 'Cabang Simulasi Malang',
                    'alamat' => 'Jl. Simulasi Pendidikan No. 22, Malang',
                    'pimpinan_email' => self::EMAIL_PREFIX.'cabang.mlg'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Simulasi Malang',
                ],
                [
                    'id' => self::CABANG_PREFIX.'3',
                    'kode' => 'SIM-GRS',
                    'nama' => 'Cabang Simulasi Gresik',
                    'alamat' => 'Jl. Simulasi Mandiri No. 5, Gresik',
                    'pimpinan_email' => self::EMAIL_PREFIX.'cabang.grs'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Simulasi Gresik',
                ],
            ];

            $jenjangTemplates = [
                ['jenjang' => 'TK', 'kelas' => 0, 'kualifikasi' => ['TK', 'SD']],
                ['jenjang' => 'SD', 'kelas' => 3, 'kualifikasi' => ['SD', 'SMP']],
                ['jenjang' => 'SMP', 'kelas' => 8, 'kualifikasi' => ['SD', 'SMP', 'SMA_SMK']],
                ['jenjang' => 'SMA_SMK', 'kelas' => 11, 'kualifikasi' => ['SMP', 'SMA_SMK']],
            ];

            $hariKerja = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

            foreach ($cabangConfigs as $cabIndex => $cfg) {
                $cabang = Cabang::create([
                    'id' => $cfg['id'],
                    'kode' => $cfg['kode'],
                    'nama' => $cfg['nama'],
                    'alamat' => $cfg['alamat'],
                    'status' => 'aktif',
                ]);

                User::create([
                    'name' => $cfg['pimpinan_nama'],
                    'email' => $cfg['pimpinan_email'],
                    'password' => Hash::make('cabang123'),
                    'role' => 'cabang',
                    'cabang_id' => $cabang->id,
                    'is_active' => true,
                ]);

                QrToken::updateOrCreate(
                    ['cabang_id' => $cabang->id, 'tipe' => 'datang'],
                    [
                        'token' => 'SIM-'.($cabIndex + 1).'026',
                        'expires_at' => $now->copy()->addSeconds(30),
                    ]
                );

                // 4 Guru per cabang (total 12 guru di 3 cabang)
                $gurus = [];
                foreach ($jenjangTemplates as $gIndex => $tpl) {
                    $num = ($cabIndex + 1).($gIndex + 1);
                    $email = self::EMAIL_PREFIX."guru{$num}".self::EMAIL_DOMAIN;

                    $guruUser = User::create([
                        'name' => "[SIM] Guru {$cfg['kode']} #".($gIndex + 1),
                        'email' => $email,
                        'password' => Hash::make('guru123'),
                        'role' => 'guru',
                        'cabang_id' => $cabang->id,
                        'is_active' => true,
                    ]);

                    $guru = Guru::create([
                        'id' => self::GURU_PREFIX.$num,
                        'user_id' => $guruUser->id,
                        'nama' => "[SIM] Ustadzah {$cfg['kode']} ".($gIndex + 1),
                        'email' => $email,
                        'no_telp' => '08120000'.$num.'0',
                        'no_pegawai' => 'SIM-NIP-'.$num,
                        'tanggal_lahir' => '1994-05-1'.($gIndex + 1),
                        'alamat' => $cfg['alamat'],
                        'jenjang' => $tpl['jenjang'],
                        'is_active' => true,
                    ]);

                    DB::table('guru_cabang')->insert([
                        'guru_id' => $guru->id,
                        'cabang_id' => $cabang->id,
                    ]);

                    foreach ($tpl['kualifikasi'] as $kual) {
                        DB::table('guru_jenjang')->insert([
                            'guru_id' => $guru->id,
                            'jenjang' => $kual,
                        ]);
                    }

                    foreach ($hariKerja as $hIndex => $hari) {
                        Jadwal::create([
                            'guru_id' => $guru->id,
                            'cabang_id' => $cabang->id,
                            'hari' => $hari,
                            'jam_mulai' => sprintf('%02d:00:00', 14 + $gIndex),
                            'jam_selesai' => sprintf('%02d:30:00', 15 + $gIndex),
                        ]);
                    }

                    $gurus[] = $guru;
                }

                // 14 Siswa per cabang (total 42 siswa, 2 antre guru per cabang)
                $siswas = [];
                for ($s = 1; $s <= 14; $s++) {
                    $tpl = $jenjangTemplates[($s - 1) % count($jenjangTemplates)];
                    $assignedGuru = $s <= 12 ? $gurus[($s - 1) % count($gurus)]->id : null;

                    $siswas[] = Siswa::create([
                        'cabang_id' => $cabang->id,
                        'nama' => "[SIM] Siswa {$cfg['kode']} ".str_pad((string) $s, 2, '0', STR_PAD_LEFT),
                        'tempat_lahir' => 'Sidoarjo',
                        'tanggal_lahir' => sprintf('201%d-%02d-%02d', $s % 8, (($s - 1) % 12) + 1, (($s - 1) % 25) + 1),
                        'alamat' => $cfg['alamat'],
                        'nama_ibu' => "Ibu Simulasi {$cfg['kode']} {$s}",
                        'no_telp_ortu' => '0856000'.($cabIndex + 1).str_pad((string) $s, 3, '0', STR_PAD_LEFT),
                        'jenjang' => $tpl['jenjang'],
                        'kelas' => $tpl['kelas'],
                        'guru_id' => $assignedGuru,
                        'status' => 'aktif',
                    ]);
                }

                // 2 Bulan Data Keuangan (SPP + Buku Kas) & Kehadiran Guru
                foreach ($months as $mOffset => $monthStart) {
                    $bulan = (int) $monthStart->month;
                    $tahun = (int) $monthStart->year;
                    $monthEnd = $monthStart->copy()->endOfMonth();
                    if ($monthEnd->greaterThan($now)) {
                        $monthEnd = $now->copy();
                    }

                    // SPP untuk tiap siswa pada bulan ini
                    $totalSppMasuk = 0.0;
                    $kwCounter = 1;
                    foreach ($siswas as $idx => $siswa) {
                        $nominal = TarifSpp::getRate($siswa->jenjang, $siswa->kelas);
                        $isPaid = (($idx + $mOffset) % 5 !== 0);
                        $tglBayar = null;
                        $noKwitansi = null;

                        if ($isPaid) {
                            $day = min(25, max(2, 5 + ($idx % 18)));
                            $payDate = $monthStart->copy()->day($day);
                            if ($payDate->greaterThan($now)) {
                                $payDate = $now->copy();
                            }
                            $tglBayar = $payDate->toDateString();
                            $noKwitansi = self::KWITANSI_PREFIX."{$cfg['kode']}/{$tahun}/".str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'/'.str_pad((string) $kwCounter, 4, '0', STR_PAD_LEFT);
                            $totalSppMasuk += $nominal;
                            $kwCounter++;
                        }

                        PembayaranSpp::create([
                            'siswa_id' => $siswa->id,
                            'cabang_id' => $cabang->id,
                            'bulan' => $bulan,
                            'tahun' => $tahun,
                            'nominal' => $nominal,
                            'status' => $isPaid ? 'lunas' : 'belum_bayar',
                            'nama_pembayar' => $isPaid ? $siswa->nama_ibu : null,
                            'tanggal_bayar' => $tglBayar,
                            'no_kwitansi' => $noKwitansi,
                            'dikirim_at' => $isPaid ? Carbon::parse($tglBayar.' 15:00:00') : null,
                        ]);
                    }

                    // Transaksi Buku Kas (Masuk & Keluar)
                    $midDate = $monthStart->copy()->day(min(15, $monthEnd->day))->toDateString();
                    $lateDate = $monthStart->copy()->day(min(22, $monthEnd->day))->toDateString();

                    $kasRows = [
                        ['tipe' => 'masuk', 'kategori' => 'SPP', 'nominal' => $totalSppMasuk, 'keterangan' => self::KAS_PREFIX."Pelunasan SPP {$cfg['kode']} {$monthStart->format('m/Y')}", 'tanggal' => $midDate],
                        ['tipe' => 'masuk', 'kategori' => 'Pendaftaran', 'nominal' => 300000.0 + ($cabIndex * 100000), 'keterangan' => self::KAS_PREFIX."Pendaftaran Siswa Baru {$cfg['kode']} {$monthStart->format('m/Y')}", 'tanggal' => $midDate],
                        ['tipe' => 'keluar', 'kategori' => 'Listrik & WiFi', 'nominal' => 450000.0 + ($cabIndex * 50000), 'keterangan' => self::KAS_PREFIX."Listrik & Internet {$cfg['kode']} {$monthStart->format('m/Y')}", 'tanggal' => $lateDate],
                        ['tipe' => 'keluar', 'kategori' => 'Operasional', 'nominal' => 350000.0 + ($mOffset * 75000), 'keterangan' => self::KAS_PREFIX."ATK & Modul {$cfg['kode']} {$monthStart->format('m/Y')}", 'tanggal' => $lateDate],
                    ];

                    foreach ($kasRows as $kr) {
                        Transaksi::create([
                            'cabang_id' => $cabang->id,
                            'tipe' => $kr['tipe'],
                            'kategori' => $kr['kategori'],
                            'nominal' => $kr['nominal'],
                            'keterangan' => $kr['keterangan'],
                            'tanggal' => $kr['tanggal'],
                        ]);
                    }

                    // Kehadiran / Absensi Guru (hari kerja dalam bulan)
                    $cursor = $monthStart->copy();
                    $dayIndex = 0;
                    while ($cursor->lte($monthEnd)) {
                        if ($cursor->isWeekday()) {
                            foreach ($gurus as $gIdx => $guru) {
                                // ~80% valid, ~20% tidak_valid (terlambat / pulang awal)
                                $isInvalid = (($dayIndex + $gIdx + $mOffset) % 5 === 0);
                                $jamDatang = $isInvalid
                                    ? $cursor->copy()->setTime(18, 12 + ($gIdx * 2), 0)
                                    : $cursor->copy()->setTime(17, 50 + $gIdx, 0);
                                $jamPulang = $isInvalid
                                    ? $cursor->copy()->setTime(19, 45, 0)
                                    : $cursor->copy()->setTime(20, 5 + $gIdx, 0);

                                Absensi::create([
                                    'guru_id' => $guru->id,
                                    'user_id' => $guru->user_id,
                                    'cabang_id' => $cabang->id,
                                    'tanggal' => $cursor->toDateString(),
                                    'jam_datang' => $jamDatang,
                                    'jam_pulang' => $jamPulang,
                                    'status_validasi' => $isInvalid ? 'tidak_valid' : 'valid',
                                    'is_manual_override' => false,
                                    'keterangan' => 'Simulasi Presensi',
                                ]);
                            }
                            $dayIndex++;
                        }
                        $cursor->addDay();
                    }
                }
            }
        });
    }

    /**
     * Hapus seluruh data dummy simulasi tanpa menyentuh data real.
     *
     * @return array<string, int>
     */
    public static function clear(): array
    {
        return DB::transaction(function (): array {
            $simCabangIds = Cabang::where('id', 'like', self::CABANG_PREFIX.'%')->pluck('id');
            $simGuruIds = Guru::where('id', 'like', self::GURU_PREFIX.'%')->pluck('id');

            $deletedAbsensi = Absensi::whereIn('cabang_id', $simCabangIds)
                ->orWhereIn('guru_id', $simGuruIds)
                ->delete();

            $deletedSpp = PembayaranSpp::whereIn('cabang_id', $simCabangIds)
                ->orWhere('no_kwitansi', 'like', self::KWITANSI_PREFIX.'%')
                ->delete();

            $deletedTransaksi = Transaksi::whereIn('cabang_id', $simCabangIds)
                ->orWhere('keterangan', 'like', self::KAS_PREFIX.'%')
                ->delete();

            $deletedJadwal = Jadwal::whereIn('cabang_id', $simCabangIds)
                ->orWhereIn('guru_id', $simGuruIds)
                ->delete();

            $deletedSiswa = Siswa::withTrashed()
                ->whereIn('cabang_id', $simCabangIds)
                ->orWhere('nama', 'like', '[SIM] %')
                ->forceDelete();

            DB::table('guru_cabang')->whereIn('guru_id', $simGuruIds)->orWhereIn('cabang_id', $simCabangIds)->delete();
            DB::table('guru_jenjang')->whereIn('guru_id', $simGuruIds)->delete();

            $deletedGuru = Guru::whereIn('id', $simGuruIds)->delete();
            QrToken::whereIn('cabang_id', $simCabangIds)->delete();

            $deletedUsers = User::where('email', 'like', '%'.self::EMAIL_DOMAIN)->delete();
            $deletedCabang = Cabang::whereIn('id', $simCabangIds)->delete();

            return [
                'cabang' => $deletedCabang,
                'users' => $deletedUsers,
                'guru' => $deletedGuru,
                'siswa' => $deletedSiswa,
                'pembayaran_spp' => $deletedSpp,
                'transaksi' => $deletedTransaksi,
                'absensi' => $deletedAbsensi,
                'jadwal' => $deletedJadwal,
            ];
        });
    }
}
