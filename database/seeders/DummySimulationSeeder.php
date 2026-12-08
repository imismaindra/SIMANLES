<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\AuditLog;
use App\Models\Cabang;
use App\Models\CatatanBelajar;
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

    public const EMAIL_DOMAIN = '@simulasi.lespintar.id';

    /**
     * Isi data dummy realistis 7 cabang (Prambon, Ponokawan, Balongbendo, Java Residence,
     * Watugolong, Karangpoh, Gondang) dengan keuangan & riwayat hadir November–Desember 2026.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            self::clear();

            $now = Carbon::now();
            $months = [
                Carbon::create(2026, 11, 1)->startOfMonth(),
                Carbon::create(2026, 12, 1)->startOfMonth(),
            ];

            $cabangConfigs = [
                [
                    'id' => self::CABANG_PREFIX.'prambon',
                    'kode' => 'CAB-PRB',
                    'nama' => 'Cabang Prambon',
                    'alamat' => 'Jl. Raya Prambon No. 12, Prambon, Sidoarjo',
                    'kota' => 'Sidoarjo',
                    'pimpinan_email' => 'cabang.prambon'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Prambon',
                    'guru_count' => 2,
                    'siswa_count' => 11,
                ],
                [
                    'id' => self::CABANG_PREFIX.'ponokawan',
                    'kode' => 'CAB-PNK-SIM',
                    'nama' => 'Cabang Ponokawan',
                    'alamat' => 'Jl. Raya Ponokawan No. 18, Krian, Sidoarjo',
                    'kota' => 'Sidoarjo',
                    'pimpinan_email' => 'cabang.ponokawan.sim'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Ponokawan',
                    'guru_count' => 9,
                    'siswa_count' => 59,
                    'skip_if_exists_id' => 'cab-ponokawan',
                ],
                [
                    'id' => self::CABANG_PREFIX.'balongbendo',
                    'kode' => 'CAB-BLB',
                    'nama' => 'Cabang Balongbendo',
                    'alamat' => 'Jl. Raya Balongbendo No. 45, Balongbendo, Sidoarjo',
                    'kota' => 'Sidoarjo',
                    'pimpinan_email' => 'cabang.balongbendo'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Balongbendo',
                    'guru_count' => 10,
                    'siswa_count' => 86,
                ],
                [
                    'id' => self::CABANG_PREFIX.'java-residence',
                    'kode' => 'CAB-JVR',
                    'nama' => 'Cabang Java Residence',
                    'alamat' => 'Perum Java Residence Blok A No. 8, Sidoarjo',
                    'kota' => 'Sidoarjo',
                    'pimpinan_email' => 'cabang.java'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Java Residence',
                    'guru_count' => 7,
                    'siswa_count' => 42,
                ],
                [
                    'id' => self::CABANG_PREFIX.'watugolong',
                    'kode' => 'CAB-WTG',
                    'nama' => 'Cabang Watugolong',
                    'alamat' => 'Jl. Raya Watugolong No. 27, Krian, Sidoarjo',
                    'kota' => 'Sidoarjo',
                    'pimpinan_email' => 'cabang.watugolong'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Watugolong',
                    'guru_count' => 9,
                    'siswa_count' => 82,
                ],
                [
                    'id' => self::CABANG_PREFIX.'karangpoh',
                    'kode' => 'CAB-KRP',
                    'nama' => 'Cabang Karangpoh',
                    'alamat' => 'Jl. Raya Karangpoh No. 33, Gresik',
                    'kota' => 'Gresik',
                    'pimpinan_email' => 'cabang.karangpoh'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Karangpoh',
                    'guru_count' => 11,
                    'siswa_count' => 77,
                ],
                [
                    'id' => self::CABANG_PREFIX.'gondang',
                    'kode' => 'CAB-GDG',
                    'nama' => 'Cabang Gondang',
                    'alamat' => 'Jl. Raya Gondang No. 19, Mojokerto',
                    'kota' => 'Mojokerto',
                    'pimpinan_email' => 'cabang.gondang'.self::EMAIL_DOMAIN,
                    'pimpinan_nama' => 'Pimpinan Cabang Gondang',
                    'guru_count' => 5,
                    'siswa_count' => 26,
                ],
            ];

            $guruPool = [
                ['nama' => 'Ustadzah Siti Rahmawati', 'jenjang' => 'TK', 'kualifikasi' => ['TK', 'SD']],
                ['nama' => 'Ustadzah Nurul Hidayah', 'jenjang' => 'SD', 'kualifikasi' => ['SD', 'SMP']],
                ['nama' => 'Ustadz Ahmad Fauzi', 'jenjang' => 'SMP', 'kualifikasi' => ['SD', 'SMP', 'SMA_SMK']],
                ['nama' => 'Ustadzah Dewi Lestari', 'jenjang' => 'SMA_SMK', 'kualifikasi' => ['SMP', 'SMA_SMK']],
                ['nama' => 'Ustadzah Fitriani', 'jenjang' => 'TK', 'kualifikasi' => ['TK']],
                ['nama' => 'Ustadzah Aisyah Putri', 'jenjang' => 'SD', 'kualifikasi' => ['TK', 'SD']],
                ['nama' => 'Ustadzah Ratna Sari', 'jenjang' => 'SD', 'kualifikasi' => ['SD']],
                ['nama' => 'Ustadz Muhammad Rizki', 'jenjang' => 'SMP', 'kualifikasi' => ['SMP', 'SMA_SMK']],
                ['nama' => 'Ustadzah Indah Permata', 'jenjang' => 'SD', 'kualifikasi' => ['SD', 'SMP']],
                ['nama' => 'Ustadzah Kartika Sari', 'jenjang' => 'TK', 'kualifikasi' => ['TK', 'SD']],
                ['nama' => 'Ustadzah Hana Mardiyah', 'jenjang' => 'SMP', 'kualifikasi' => ['SD', 'SMP']],
                ['nama' => 'Ustadzah Nadia Kusuma', 'jenjang' => 'SMA_SMK', 'kualifikasi' => ['SMP', 'SMA_SMK']],
            ];

            $siswaFirst = [
                'Ahmad', 'Nabila', 'Muhammad', 'Kayla', 'Rafa', 'Aisyah', 'Dimas', 'Zahra',
                'Farel', 'Keisha', 'Bilal', 'Safa', 'Arka', 'Syifa', 'Naufal', 'Aurel',
                'Daffa', 'Citra', 'Hafizh', 'Khansa', 'Bagas', 'Nadia', 'Gibran', 'Talitha',
                'Reyhan', 'Aqila', 'Zidan', 'Alisa', 'Alvaro', 'Mikayla', 'Fathan', 'Shabrina',
                'Kenzo', 'Hana', 'Rizky', 'Tiara', 'Azka', 'Clarissa', 'Fajar', 'Qonita',
                'Ilham', 'Vania', 'Galang', 'Maira', 'Raka', 'Naura', 'Bima', 'Selina',
            ];
            $siswaLast = [
                'Pratama', 'Azzahra', 'Hakim', 'Salsabila', 'Alfarizi', 'Humaira', 'Saputra',
                'Maulida', 'Anandita', 'Ramadhan', 'Marwah', 'Prawira', 'Nadira', 'Wijaya',
                'Kurniawan', 'Safira', 'Maulana', 'Azalia', 'Zahrani', 'Fathurrahman', 'Maharani',
                'Mahendra', 'Mubarak', 'Putri', 'Nugroho', 'Kusuma', 'Syahputra', 'Aurelia',
            ];
            $ibuFirst = [
                'Ibu Sri', 'Ibu Endang', 'Ibu Ratna', 'Ibu Rina', 'Ibu Yuli', 'Ibu Nur',
                'Ibu Lilis', 'Ibu Fitri', 'Ibu Dwi', 'Ibu Maya', 'Ibu Aminah', 'Ibu Sulastri',
                'Ibu Dian', 'Ibu Wulan', 'Ibu Indri', 'Ibu Tri', 'Ibu Susilo', 'Ibu Murni',
                'Ibu Puspita', 'Ibu Sumiati', 'Ibu Hartini', 'Ibu Novi', 'Ibu Eka', 'Ibu Lestari',
            ];
            $ibuLast = [
                'Wahyuni', 'Susanti', 'Dewi', 'Kartika', 'Handayani', 'Astuti', 'Suryani',
                'Anggraini', 'Wardani', 'Ningsih', 'Puspita', 'Rahmawati', 'Setyowati', 'Hidayati',
            ];

            $jenjangMap = [
                'TK' => [0],
                'SD' => [1, 2, 3, 4, 5, 6],
                'SMP' => [7, 8, 9],
                'SMA_SMK' => [10, 11, 12],
            ];
            $hariKerja = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

            foreach ($cabangConfigs as $cabIndex => $cfg) {
                if (! empty($cfg['skip_if_exists_id']) && Cabang::where('id', $cfg['skip_if_exists_id'])->exists()) {
                    continue;
                }

                $nowStr = $now->toDateTimeString();
                DB::table('cabang')->insert([
                    'id' => $cfg['id'],
                    'kode' => $cfg['kode'],
                    'nama' => $cfg['nama'],
                    'alamat' => $cfg['alamat'],
                    'status' => 'aktif',
                    'created_at' => $nowStr,
                    'updated_at' => $nowStr,
                ]);
                $cabang = Cabang::findOrFail($cfg['id']);

                $pimpinanUser = User::create([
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
                        'token' => 'QR-'.$cfg['kode'].'-'.($cabIndex + 1),
                        'expires_at' => $now->copy()->addSeconds(30),
                    ]
                );

                // Guru per cabang sesuai konfigurasi tabel
                $gurus = [];
                $guruCountTarget = (int) ($cfg['guru_count'] ?? 12);
                for ($gIndex = 0; $gIndex < $guruCountTarget; $gIndex++) {
                    $gTpl = $guruPool[$gIndex % count($guruPool)];
                    $num = ($cabIndex + 1).str_pad((string) ($gIndex + 1), 2, '0', STR_PAD_LEFT);
                    $email = "guru{$num}".self::EMAIL_DOMAIN;
                    $namaGuru = $gTpl['nama'].($cabIndex > 0 ? ' '.chr(65 + ($cabIndex % 20)).'.' : '');
                    $nip = 'NIP-'.$cfg['kode'].'-'.str_pad((string) ($gIndex + 1), 2, '0', STR_PAD_LEFT);
                    $tglLahir = '199'.($gIndex % 6).'-0'.(($gIndex % 9) + 1).'-1'.($gIndex % 9);

                    $guruUser = User::create([
                        'name' => $namaGuru,
                        'email' => $email,
                        'password' => Hash::make($tglLahir),
                        'role' => 'guru',
                        'cabang_id' => $cabang->id,
                        'no_pegawai' => $nip,
                        'tanggal_lahir' => $tglLahir,
                        'is_active' => true,
                    ]);

                    $guruId = self::GURU_PREFIX.$num;
                    DB::table('guru')->insert([
                        'id' => $guruId,
                        'user_id' => $guruUser->id,
                        'nama' => $namaGuru,
                        'email' => $email,
                        'no_telp' => '081234'.$num.'0',
                        'no_pegawai' => $nip,
                        'tanggal_lahir' => $tglLahir,
                        'alamat' => $cfg['alamat'],
                        'jenjang' => $gTpl['jenjang'],
                        'is_active' => true,
                        'created_at' => $nowStr,
                        'updated_at' => $nowStr,
                    ]);
                    $guru = Guru::findOrFail($guruId);

                    DB::table('guru_cabang')->insert([
                        'guru_id' => $guru->id,
                        'cabang_id' => $cabang->id,
                    ]);

                    foreach ($gTpl['kualifikasi'] as $kual) {
                        DB::table('guru_jenjang')->insert([
                            'guru_id' => $guru->id,
                            'jenjang' => $kual,
                        ]);
                    }

                    foreach ($hariKerja as $hari) {
                        $startTime = Carbon::createFromTime(13 + ($gIndex % 6), ($gIndex % 2) * 30, 0);
                        Jadwal::create([
                            'guru_id' => $guru->id,
                            'cabang_id' => $cabang->id,
                            'hari' => $hari,
                            'jam_mulai' => $startTime->format('H:i:s'),
                            'jam_selesai' => $startTime->copy()->addMinutes(90)->format('H:i:s'),
                        ]);
                    }

                    $gurus[] = ['model' => $guru, 'jenjang' => $gTpl['jenjang']];
                }

                // Siswa per cabang sesuai konfigurasi tabel (alokasi max 6 siswa/guru, sisanya antre)
                $siswas = [];
                $siswaCountTarget = (int) ($cfg['siswa_count'] ?? 71);
                $maxAssignable = count($gurus) * 6;
                $assignableCount = min($siswaCountTarget, $maxAssignable);
                $sCounter = 0;

                for ($i = 0; $i < $assignableCount; $i++) {
                    $gWrap = $gurus[$i % count($gurus)];
                    $jenjang = $gWrap['jenjang'];
                    $kelasOptions = $jenjangMap[$jenjang];
                    $sCounter++;

                    $siswas[] = $this->createDummyStudent(
                        $cabang->id,
                        $cfg['kota'],
                        $cabIndex,
                        $sCounter,
                        $jenjang,
                        $kelasOptions[$sCounter % count($kelasOptions)],
                        $gWrap['model']->id,
                        $siswaFirst,
                        $siswaLast,
                        $ibuFirst,
                        $ibuLast
                    );
                }

                $antreJenjangs = ['TK', 'SD', 'SMP', 'SMA_SMK'];
                while ($sCounter < $siswaCountTarget) {
                    $sCounter++;
                    $antreJenjang = $antreJenjangs[$sCounter % count($antreJenjangs)];
                    $kelasOptions = $jenjangMap[$antreJenjang];
                    $siswas[] = $this->createDummyStudent(
                        $cabang->id,
                        $cfg['kota'],
                        $cabIndex,
                        $sCounter,
                        $antreJenjang,
                        $kelasOptions[$sCounter % count($kelasOptions)],
                        null,
                        $siswaFirst,
                        $siswaLast,
                        $ibuFirst,
                        $ibuLast
                    );
                }

                // Keuangan 3 Bulan & Kehadiran Guru 2 Bulan terakhir
                foreach ($months as $mOffset => $monthStart) {
                    $bulan = (int) $monthStart->month;
                    $tahun = (int) $monthStart->year;
                    $namaBulan = $monthStart->locale('id')->translatedFormat('F Y');
                    $monthEnd = $monthStart->copy()->endOfMonth();
                    if ($monthEnd->greaterThan($now)) {
                        $monthEnd = $now->copy();
                    }

                    // Persentase lunas makin tinggi untuk bulan yang lebih lama (95%, 88%, 80%)
                    $unpaidMod = match ($mOffset) {
                        0 => 20,
                        1 => 9,
                        default => 5,
                    };

                    $totalSppMasuk = 0.0;
                    $kwCounter = 1;
                    foreach ($siswas as $idx => $siswa) {
                        $nominal = TarifSpp::getRate($siswa->jenjang, $siswa->kelas);
                        $isPaid = ($idx % 15 !== 0)
                            && ! ($idx % 11 === 1 && $mOffset >= 1)
                            && (($idx + $mOffset) % $unpaidMod !== 0);
                        $tglBayar = null;
                        $noKwitansi = null;

                        if ($isPaid) {
                            $day = min($monthEnd->day, max(2, 4 + ($idx % 20)));
                            $payDate = $monthStart->copy()->day($day);
                            $tglBayar = $payDate->toDateString();
                            $noKwitansi = "KW/{$cfg['kode']}/{$tahun}/".str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'/'.str_pad((string) $kwCounter, 4, '0', STR_PAD_LEFT);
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

                    $midDate = $monthStart->copy()->day(min(15, $monthEnd->day))->toDateString();
                    $lateDate = $monthStart->copy()->day(min(25, $monthEnd->day))->toDateString();

                    $sppGel1 = round($totalSppMasuk * 0.65, -3);
                    $sppGel2 = max(0.0, $totalSppMasuk - $sppGel1);

                    $kasRows = [
                        ['tipe' => 'masuk', 'kategori' => 'SPP', 'nominal' => $sppGel1, 'keterangan' => "Pelunasan SPP {$cfg['nama']} Gelombang 1 ({$namaBulan})", 'tanggal' => $midDate],
                        ['tipe' => 'masuk', 'kategori' => 'SPP', 'nominal' => $sppGel2, 'keterangan' => "Pelunasan SPP {$cfg['nama']} Gelombang 2 ({$namaBulan})", 'tanggal' => $lateDate],
                        ['tipe' => 'masuk', 'kategori' => 'Pendaftaran', 'nominal' => 400000.0 + ($cabIndex * 100000), 'keterangan' => "Biaya Pendaftaran Siswa Baru {$cfg['nama']} ({$namaBulan})", 'tanggal' => $midDate],
                        ['tipe' => 'keluar', 'kategori' => 'Honor Guru', 'nominal' => 4800000.0 + ($cabIndex * 150000), 'keterangan' => "Honor Mengajar 12 Guru {$cfg['nama']} ({$namaBulan})", 'tanggal' => $lateDate],
                        ['tipe' => 'keluar', 'kategori' => 'Listrik & WiFi', 'nominal' => 650000.0 + ($cabIndex * 50000), 'keterangan' => "Pembayaran Listrik PLN & Internet {$cfg['nama']}", 'tanggal' => $midDate],
                        ['tipe' => 'keluar', 'kategori' => 'Operasional', 'nominal' => 550000.0 + ($mOffset * 75000), 'keterangan' => "Pembelian Modul Belajar & ATK {$cfg['nama']}", 'tanggal' => $lateDate],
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

                    // Kehadiran / Absensi Guru untuk 2 bulan (November & Desember)
                    $cursor = $monthStart->copy();
                    $dayIndex = 0;
                    while ($cursor->lte($monthEnd)) {
                        if ($cursor->isWeekday()) {
                            foreach ($gurus as $gIdx => $gWrap) {
                                $guru = $gWrap['model'];
                                $isInvalid = (($dayIndex + $gIdx + $mOffset) % 6 === 0);
                                $jamDatang = $isInvalid
                                    ? $cursor->copy()->setTime(18, 10 + ($gIdx % 10), 0)
                                    : $cursor->copy()->setTime(17, 45 + ($gIdx % 12), 0);
                                $jamPulang = $isInvalid
                                    ? $cursor->copy()->setTime(19, 45, 0)
                                    : $cursor->copy()->setTime(20, 2 + ($gIdx % 10), 0);

                                Absensi::create([
                                    'guru_id' => $guru->id,
                                    'user_id' => $guru->user_id,
                                    'cabang_id' => $cabang->id,
                                    'tanggal' => $cursor->toDateString(),
                                    'jam_datang' => $jamDatang,
                                    'jam_pulang' => $jamPulang,
                                    'status_validasi' => $isInvalid ? 'tidak_valid' : 'valid',
                                    'is_manual_override' => false,
                                    'keterangan' => 'Presensi Harian QR',
                                ]);
                            }
                            $dayIndex++;
                        }
                        $cursor->addDay();
                    }
                }

                // Catatan Belajar Harian contoh (5 hari kerja terakhir) untuk portal orang tua
                $capaianList = ['sangat_baik', 'baik', 'baik', 'cukup', 'perlu_pendampingan'];
                $materiList = [
                    'Membaca & Menulis Permulaan',
                    'Operasi Hitung Campuran',
                    'Pemahaman Teks & Kosakata',
                    'Latihan Soal Persiapan Ujian',
                    'Konsep Pecahan & Desimal',
                ];
                $noteDay = $now->copy();
                $seededNoteDays = 0;
                while ($seededNoteDays < 5) {
                    if ($noteDay->isWeekday()) {
                        foreach ($siswas as $sIdx => $sw) {
                            if (! $sw->guru_id) {
                                continue;
                            }
                            if ($seededNoteDays === 0 && $sIdx % 4 === 0) {
                                continue; // Sisakan sebagian untuk demo wajib isi catatan hari ini
                            }
                            $capaian = $capaianList[($sIdx + $seededNoteDays) % count($capaianList)];
                            CatatanBelajar::create([
                                'siswa_id' => $sw->id,
                                'guru_id' => $sw->guru_id,
                                'cabang_id' => $cabang->id,
                                'tanggal' => $noteDay->toDateString(),
                                'materi' => $materiList[($sIdx + $seededNoteDays) % count($materiList)],
                                'capaian' => $capaian,
                                'catatan' => match ($capaian) {
                                    'sangat_baik' => 'Ananda sangat aktif, fokus, dan mampu menyelesaikan seluruh latihan mandiri dengan tepat.',
                                    'baik' => 'Ananda mengikuti bimbingan dengan baik dan mulai memahami materi yang diberikan.',
                                    'cukup' => 'Ananda cukup memahami materi, disarankan mengulang 10–15 menit latihan soal di rumah.',
                                    default => 'Ananda masih perlu pendampingan tambahan pada konsep dasar, akan diulang pada sesi berikutnya.',
                                },
                            ]);
                        }
                        $seededNoteDays++;
                    }
                    $noteDay->subDay();
                }

                AuditLog::create([
                    'user_id' => $pimpinanUser->id,
                    'user_nama' => $pimpinanUser->name,
                    'role' => 'cabang',
                    'action' => 'Generate Tagihan SPP Bulanan',
                    'details' => "Membuat tagihan SPP {$cfg['nama']} untuk ".count($siswas).' siswa aktif.',
                    'ip_address' => '127.0.0.1',
                ]);
            }

            // Isi juga data dummy keuangan (3 bulan) & akademik (absensi + catatan) untuk Cabang Ponokawan bila ada
            $this->seedExistingCabangData('cab-ponokawan', $months, $now);
        });
    }

    /**
     * Isi data dummy keuangan & akademik untuk cabang bawaan (mis. Ponokawan) dengan penanda aman untuk clear().
     *
     * @param  array<int, Carbon>  $months
     */
    private function seedExistingCabangData(string $cabangId, array $months, Carbon $now): void
    {
        $cabang = Cabang::find($cabangId);
        if (! $cabang) {
            return;
        }

        $siswas = Siswa::where('cabang_id', $cabang->id)->where('status', 'aktif')->get();
        $gurus = Guru::whereHas('cabang', fn ($q) => $q->where('cabang.id', $cabang->id))
            ->where('is_active', true)
            ->get();

        if ($siswas->isEmpty() || $gurus->isEmpty()) {
            return;
        }

        foreach ($months as $mOffset => $monthStart) {
            $bulan = (int) $monthStart->month;
            $tahun = (int) $monthStart->year;
            $namaBulan = $monthStart->locale('id')->translatedFormat('F Y');
            $monthEnd = $monthStart->copy()->endOfMonth();
            if ($monthEnd->greaterThan($now)) {
                $monthEnd = $now->copy();
            }

            $totalSppMasuk = 0.0;
            $kwCounter = 1;
            $unpaidMod = match ($mOffset) {
                0 => 10,
                1 => 7,
                default => 5,
            };

            foreach ($siswas as $idx => $siswa) {
                $nominal = TarifSpp::getRate($siswa->jenjang, $siswa->kelas);
                $isPaid = ($idx % 15 !== 0)
                    && ! ($idx % 11 === 1 && $mOffset >= 1)
                    && (($idx + $mOffset) % $unpaidMod !== 0);
                $tglBayar = null;
                $noKwitansi = null;

                if ($isPaid) {
                    $day = min($monthEnd->day, max(2, 3 + ($idx % 20)));
                    $tglBayar = $monthStart->copy()->day($day)->toDateString();
                    $noKwitansi = "KW/{$cabang->kode}/{$tahun}/".str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'/'.str_pad((string) $kwCounter, 4, '0', STR_PAD_LEFT);
                    $totalSppMasuk += $nominal;
                    $kwCounter++;
                }

                $exists = PembayaranSpp::where('siswa_id', $siswa->id)
                    ->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->exists();

                if (! $exists) {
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
                        'kwitansi_url' => 'sim-dummy',
                        'dikirim_at' => $isPaid ? Carbon::parse($tglBayar.' 15:00:00') : null,
                    ]);
                }
            }

            $midDate = $monthStart->copy()->day(min(15, $monthEnd->day))->toDateString();
            $lateDate = $monthStart->copy()->day(min(25, $monthEnd->day))->toDateString();

            if ($totalSppMasuk > 0) {
                $kasRows = [
                    ['tipe' => 'masuk', 'kategori' => 'SPP', 'nominal' => $totalSppMasuk, 'keterangan' => "Pelunasan SPP {$cabang->nama} ({$namaBulan})", 'tanggal' => $midDate],
                    ['tipe' => 'masuk', 'kategori' => 'Pendaftaran', 'nominal' => 500000.0, 'keterangan' => "Biaya Pendaftaran Siswa Baru {$cabang->nama} ({$namaBulan})", 'tanggal' => $midDate],
                    ['tipe' => 'keluar', 'kategori' => 'Honor Guru', 'nominal' => 4500000.0, 'keterangan' => "Honor Mengajar Guru {$cabang->nama} ({$namaBulan})", 'tanggal' => $lateDate],
                    ['tipe' => 'keluar', 'kategori' => 'Listrik & WiFi', 'nominal' => 650000.0, 'keterangan' => "Listrik & Internet {$cabang->nama} ({$namaBulan})", 'tanggal' => $midDate],
                    ['tipe' => 'keluar', 'kategori' => 'Operasional', 'nominal' => 450000.0, 'keterangan' => "ATK & Modul Belajar {$cabang->nama} ({$namaBulan})", 'tanggal' => $lateDate],
                ];

                foreach ($kasRows as $kr) {
                    Transaksi::create([
                        'cabang_id' => $cabang->id,
                        'tipe' => $kr['tipe'],
                        'kategori' => $kr['kategori'],
                        'nominal' => $kr['nominal'],
                        'keterangan' => $kr['keterangan'],
                        'tanggal' => $kr['tanggal'],
                        'referensi_id' => 'sim-dummy',
                    ]);
                }
            }

            $cursor = $monthStart->copy();
            $dayIndex = 0;
            while ($cursor->lte($monthEnd)) {
                if ($cursor->isWeekday()) {
                    foreach ($gurus as $gIdx => $guru) {
                        $tgl = $cursor->toDateString();
                        if (Absensi::where('guru_id', $guru->id)->whereDate('tanggal', $tgl)->exists()) {
                            continue;
                        }
                        $isInvalid = (($dayIndex + $gIdx + $mOffset) % 6 === 0);
                        Absensi::create([
                            'guru_id' => $guru->id,
                            'user_id' => $guru->user_id,
                            'cabang_id' => $cabang->id,
                            'tanggal' => $tgl,
                            'jam_datang' => $isInvalid ? $cursor->copy()->setTime(18, 12, 0) : $cursor->copy()->setTime(17, 50, 0),
                            'jam_pulang' => $isInvalid ? $cursor->copy()->setTime(19, 45, 0) : $cursor->copy()->setTime(20, 5, 0),
                            'status_validasi' => $isInvalid ? 'tidak_valid' : 'valid',
                            'is_manual_override' => false,
                            'keterangan' => 'Simulasi Presensi Harian',
                        ]);
                    }
                    $dayIndex++;
                }
                $cursor->addDay();
            }
        }
    }

    /**
     * @param  array<int, string>  $siswaFirst
     * @param  array<int, string>  $siswaLast
     * @param  array<int, string>  $ibuFirst
     * @param  array<int, string>  $ibuLast
     */
    private function createDummyStudent(
        string $cabangId,
        string $kota,
        int $cabIndex,
        int $sCounter,
        string $jenjang,
        int $kelas,
        ?string $guruId,
        array $siswaFirst,
        array $siswaLast,
        array $ibuFirst,
        array $ibuLast
    ): Siswa {
        $f = $siswaFirst[($sCounter + ($cabIndex * 7)) % count($siswaFirst)];
        $l = $siswaLast[($sCounter * 3 + $cabIndex) % count($siswaLast)];
        $if = $ibuFirst[($sCounter + ($cabIndex * 5)) % count($ibuFirst)];
        $il = $ibuLast[($sCounter * 2 + $cabIndex) % count($ibuLast)];

        return Siswa::create([
            'cabang_id' => $cabangId,
            'nama' => "{$f} {$l}",
            'tempat_lahir' => $kota,
            'tanggal_lahir' => sprintf('201%d-%02d-%02d', $sCounter % 8, ($sCounter % 12) + 1, ($sCounter % 25) + 1),
            'alamat' => 'Perum '.$kota.' Asri Blok '.chr(65 + ($sCounter % 8)).' No. '.($sCounter + 3),
            'nama_ibu' => "{$if} {$il}",
            'no_telp_ortu' => '0856480'.($cabIndex + 1).str_pad((string) $sCounter, 3, '0', STR_PAD_LEFT),
            'jenjang' => $jenjang,
            'kelas' => $kelas,
            'guru_id' => $guruId,
            'status' => 'aktif',
        ]);
    }

    /**
     * Hapus seluruh data dummy simulasi tanpa menyentuh data real.
     *
     * @return array<string, int>
     */
    public static function clear(): array
    {
        return DB::transaction(function (): array {
            $simCabangIds = Cabang::where('id', 'like', self::CABANG_PREFIX.'%')
                ->orWhereIn('kode', ['CAB-PRB', 'CAB-PNK-SIM', 'CAB-BLB', 'CAB-JVR', 'CAB-WTG', 'CAB-KRP', 'CAB-GDG', 'CAB-SBY', 'CAB-MLG', 'CAB-GRS', 'CAB-SDA', 'CAB-MJK', 'SIM-SBY', 'SIM-MLG', 'SIM-GRS'])
                ->pluck('id');
            $simGuruIds = Guru::where('id', 'like', self::GURU_PREFIX.'%')
                ->orWhere('email', 'like', '%'.self::EMAIL_DOMAIN)
                ->pluck('id');
            $simUserIds = User::whereIn('cabang_id', $simCabangIds)
                ->orWhere('email', 'like', '%'.self::EMAIL_DOMAIN)
                ->pluck('id');

            $deletedAudit = AuditLog::whereIn('user_id', $simUserIds)->delete();

            $deletedCatatan = CatatanBelajar::whereIn('cabang_id', $simCabangIds)
                ->orWhereIn('guru_id', $simGuruIds)
                ->delete();

            $deletedAbsensi = Absensi::whereIn('cabang_id', $simCabangIds)
                ->orWhereIn('guru_id', $simGuruIds)
                ->orWhere('keterangan', 'Simulasi Presensi Harian')
                ->delete();

            $deletedSpp = PembayaranSpp::whereIn('cabang_id', $simCabangIds)
                ->orWhere('kwitansi_url', 'sim-dummy')
                ->delete();

            $deletedTransaksi = Transaksi::whereIn('cabang_id', $simCabangIds)
                ->orWhere('referensi_id', 'sim-dummy')
                ->delete();

            $deletedJadwal = Jadwal::whereIn('cabang_id', $simCabangIds)
                ->orWhereIn('guru_id', $simGuruIds)
                ->delete();

            $deletedSiswa = Siswa::withTrashed()
                ->whereIn('cabang_id', $simCabangIds)
                ->forceDelete();

            DB::table('guru_cabang')->whereIn('guru_id', $simGuruIds)->orWhereIn('cabang_id', $simCabangIds)->delete();
            DB::table('guru_jenjang')->whereIn('guru_id', $simGuruIds)->delete();

            $deletedGuru = Guru::whereIn('id', $simGuruIds)->delete();
            QrToken::whereIn('cabang_id', $simCabangIds)->delete();

            $deletedUsers = User::whereIn('id', $simUserIds)->delete();
            $deletedCabang = Cabang::whereIn('id', $simCabangIds)->delete();

            return [
                'cabang' => $deletedCabang,
                'users' => $deletedUsers,
                'guru' => $deletedGuru,
                'siswa' => $deletedSiswa,
                'pembayaran_spp' => $deletedSpp,
                'transaksi' => $deletedTransaksi,
                'absensi' => $deletedAbsensi,
                'catatan_belajar' => $deletedCatatan,
                'jadwal' => $deletedJadwal,
                'audit_logs' => $deletedAudit,
            ];
        });
    }
}
