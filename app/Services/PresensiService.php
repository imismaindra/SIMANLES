<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Cabang;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\QrToken;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PresensiService
{
    private const AUTO_CHECKOUT_COOLDOWN_SECONDS = 300;

    private const TARGET_VERSION_KEY = 'simanles:presensi:targets:ver';

    public static function clearTargetCache(): void
    {
        $next = ((int) Cache::get(self::TARGET_VERSION_KEY, 1)) + 1;
        Cache::put(self::TARGET_VERSION_KEY, $next, 86400);
    }

    /**
     * Generate token QR dinamis (default 60 detik) untuk sesi auto, datang, atau pulang.
     * Token baru secara otomatis menggantikan token lama cabang tersebut.
     */
    public function generateQrToken(string $cabangId, string $tipe = 'auto', int $durationSeconds = 60): QrToken
    {
        return DB::transaction(function () use ($cabangId, $tipe, $durationSeconds) {
            $duration = max(10, $durationSeconds);
            $autoRotate = (bool) (Cabang::where('id', $cabangId)->value('qr_auto_rotate') ?? true);

            // Bersihkan token kedaluwarsa yang sudah lewat lebih dari 10 menit
            QrToken::where('expires_at', '<', Carbon::now()->subMinutes(10))->delete();

            // Hapus token aktif sebelumnya untuk cabang ini agar selalu fresh
            QrToken::where('cabang_id', $cabangId)->delete();

            $tokenString = 'SIROJU-'.mt_rand(1000, 9999);
            while (QrToken::where('token', $tokenString)->exists()) {
                $tokenString = 'SIROJU-'.mt_rand(1000, 9999);
            }

            return QrToken::create([
                'token' => $tokenString,
                'cabang_id' => $cabangId,
                'tipe' => $tipe,
                'expires_at' => $autoRotate
                    ? Carbon::now()->addSeconds($duration)
                    : Carbon::now()->addYears(5),
            ]);
        });
    }

    /**
     * Proses scan QR presensi mandiri oleh guru:
     * 1. Normalisasi token (mendukung format plain SIROJU-XXXX, 4 digit angka, maupun URL scan)
     * 2. Cek validitas & kedaluwarsa token QR (dengan grace period 45 detik untuk toleransi koneksi HP & clock drift)
     * 3. Cek apakah guru terdaftar di cabang yang menayangkan QR
     * 4. Smart Auto-Detect: otomatis mencatat jam_datang atau jam_pulang sesuai status hari ini
     *
     * @return array{
     *     ok: bool,
     *     tipe: string,
     *     guru_id: string,
     *     guru_nama: string,
     *     no_pegawai: ?string,
     *     cabang_id: string,
     *     cabang_nama: string,
     *     jam: string,
     *     tanggal: string,
     *     jam_datang: ?string,
     *     jam_pulang: ?string,
     *     durasi_menit: ?int
     * }
     *
     * @throws Exception
     */
    public function scan(string $token, string $guruId, ?string $requestedTipe = null): array
    {
        // Normalisasi token: ekstrak token SIROJU-XXXX bila dikirim sebagai URL lengkap atau angka 4 digit
        $rawToken = trim($token);
        if (preg_match('/SIROJU-[\w\d]+/i', $rawToken, $matches)) {
            $normalizedToken = strtoupper($matches[0]);
        } elseif (preg_match('/^\d{4,6}$/', $rawToken)) {
            $normalizedToken = 'SIROJU-'.$rawToken;
        } else {
            $normalizedToken = strtoupper($rawToken);
        }

        // Cari token QR dengan grace period 45 detik untuk mengantisipasi jeda kamera/jaringan/clock-drift
        $qr = QrToken::where(function ($q) use ($normalizedToken, $rawToken) {
            $q->where('token', $normalizedToken)
                ->orWhere('token', 'SIROJU-'.strtoupper($rawToken))
                ->orWhere('token', strtoupper($rawToken));
        })
            ->where('expires_at', '>', Carbon::now()->subSeconds(45))
            ->latest('created_at')
            ->first();

        if (! $qr) {
            throw ValidationException::withMessages([
                'token' => 'Kode QR telah kedaluwarsa atau tidak valid. Silakan scan atau masukkan kode 4 digit terbaru pada layar cabang.',
            ]);
        }

        $guru = Guru::with('cabang', 'user')->findOrFail($guruId);

        // Verifikasi keanggotaan guru di cabang yang menayangkan QR
        $isMember = DB::table('guru_cabang')
            ->where('guru_id', $guru->id)
            ->where('cabang_id', $qr->cabang_id)
            ->exists()
            || ($guru->user && $guru->user->cabang_id === $qr->cabang_id);

        if (! $isMember) {
            throw ValidationException::withMessages([
                'guru_id' => "Anda ({$guru->nama}) tidak terdaftar mengajar di cabang ini.",
            ]);
        }

        $cabang = Cabang::find($qr->cabang_id);
        $cabangNama = $cabang ? $cabang->nama : 'Cabang';

        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();
        $now = Carbon::now();

        return DB::transaction(function () use ($guru, $qr, $cabangNama, $today, $tomorrow, $now, $requestedTipe) {
            $absensi = Absensi::where('guru_id', $guru->id)
                ->where('tanggal', '>=', $today)
                ->where('tanggal', '<', $tomorrow)
                ->lockForUpdate()
                ->first();

            // Tentukan tipe aksi: apakah diminta spesifik atau otomatis
            $effectiveTipe = $requestedTipe;

            if (! $effectiveTipe || $effectiveTipe === 'auto') {
                if ($qr->tipe === 'auto') {
                    // Auto-detect berdasarkan kondisi kehadiran hari ini
                    if (! $absensi || ! $absensi->jam_datang) {
                        $effectiveTipe = 'datang';
                    } elseif (! $absensi->jam_pulang) {
                        // Proteksi jeda minimal 5 menit agar tidak langsung checkout setelah checkin
                        $elapsedSeconds = $absensi->jam_datang ? (int) $absensi->jam_datang->diffInSeconds($now) : self::AUTO_CHECKOUT_COOLDOWN_SECONDS;
                        if ($absensi->jam_datang && $elapsedSeconds < self::AUTO_CHECKOUT_COOLDOWN_SECONDS) {
                            $jamFormat = $absensi->jam_datang->format('H:i');
                            $sisaMenit = (int) ceil((self::AUTO_CHECKOUT_COOLDOWN_SECONDS - $elapsedSeconds) / 60);
                            throw new Exception("Anda baru saja melakukan absensi datang pada pukul {$jamFormat} WIB. Tunggu minimal {$sisaMenit} menit lagi sebelum melakukan absensi pulang.");
                        }
                        $effectiveTipe = 'pulang';
                    } else {
                        $datangStr = $absensi->jam_datang ? $absensi->jam_datang->format('H:i') : '-';
                        $pulangStr = $absensi->jam_pulang ? $absensi->jam_pulang->format('H:i') : '-';
                        throw new Exception("Anda sudah menyelesaikan absensi datang ({$datangStr} WIB) dan pulang ({$pulangStr} WIB) untuk hari ini.");
                    }
                } else {
                    $effectiveTipe = $qr->tipe;
                }
            }

            if ($effectiveTipe === 'datang') {
                if ($absensi && $absensi->jam_datang) {
                    $jamDatang = $absensi->jam_datang->format('H:i');
                    throw new Exception("Anda sudah melakukan absensi datang hari ini pada pukul {$jamDatang} WIB.");
                }

                if (! $absensi) {
                    $absensi = Absensi::create([
                        'guru_id' => $guru->id,
                        'user_id' => $guru->user_id,
                        'cabang_id' => $qr->cabang_id,
                        'tanggal' => $today,
                        'jam_datang' => $now,
                        'status' => 'hadir',
                        'metode' => 'qr',
                    ]);
                } else {
                    $absensi->update([
                        'jam_datang' => $now,
                        'status' => 'hadir',
                        'metode' => 'qr',
                    ]);
                }

                if (! $absensi->is_manual_override) {
                    $absensi->update([
                        'status_validasi' => $absensi->validitas,
                    ]);
                }

                $jam = $now->format('H:i:s');
            } else {
                // Sesi Pulang
                if (! $absensi || ! $absensi->jam_datang) {
                    throw new Exception('Anda belum melakukan absensi datang hari ini, tidak dapat melakukan absensi pulang.');
                }

                if ($absensi->jam_pulang) {
                    $jamPulang = $absensi->jam_pulang->format('H:i');
                    throw new Exception("Anda sudah melakukan absensi pulang hari ini pada pukul {$jamPulang} WIB.");
                }

                $absensi->update([
                    'jam_pulang' => $now,
                ]);

                if (! $absensi->is_manual_override) {
                    $absensi->update([
                        'status_validasi' => $absensi->validitas,
                    ]);
                }

                $jam = $now->format('H:i:s');
            }

            $diffMinutes = null;
            if ($absensi->jam_datang && $absensi->jam_pulang) {
                $diffMinutes = (int) $absensi->jam_datang->diffInMinutes($absensi->jam_pulang);
            }

            return [
                'ok' => true,
                'tipe' => $effectiveTipe,
                'guru_id' => $guru->id,
                'guru_nama' => $guru->nama,
                'no_pegawai' => $guru->no_pegawai,
                'cabang_id' => $qr->cabang_id,
                'cabang_nama' => $cabangNama,
                'jam' => $jam,
                'tanggal' => $today,
                'jam_datang' => $absensi->jam_datang ? $absensi->jam_datang->format('H:i:s') : null,
                'jam_pulang' => $absensi->jam_pulang ? $absensi->jam_pulang->format('H:i:s') : null,
                'durasi_menit' => $diffMinutes,
            ];
        });
    }

    /**
     * Catat kehadiran manual oleh Admin (bisa untuk izin, sakit, alpa, atau input telat).
     */
    public function recordManual(
        string $cabangId,
        string $guruId,
        string $tanggal,
        string $status = 'hadir',
        ?string $jamDatang = null,
        ?string $jamPulang = null,
        ?string $keterangan = null
    ): Absensi {
        $guru = Guru::findOrFail($guruId);
        $targetDate = Carbon::parse($tanggal)->toDateString();
        $nextDate = Carbon::parse($tanggal)->addDay()->toDateString();

        $absensi = Absensi::where('guru_id', $guruId)
            ->where('tanggal', '>=', $targetDate)
            ->where('tanggal', '<', $nextDate)
            ->first();

        $data = [
            'cabang_id' => $cabangId,
            'guru_id' => $guruId,
            'user_id' => $guru->user_id,
            'tanggal' => $tanggal,
            'status' => $status,
            'keterangan' => $keterangan,
            'metode' => 'manual',
        ];

        if ($status === 'hadir') {
            if ($jamDatang) {
                $data['jam_datang'] = Carbon::parse("{$tanggal} {$jamDatang}");
            } elseif (! $absensi?->jam_datang) {
                $data['jam_datang'] = Carbon::parse("{$tanggal} ".Carbon::now()->format('H:i:s'));
            }

            if ($jamPulang) {
                $data['jam_pulang'] = Carbon::parse("{$tanggal} {$jamPulang}");
            }
        } else {
            // Jika izin, sakit, atau alpa, jam datang/pulang opsional / null
            if ($jamDatang) {
                $data['jam_datang'] = Carbon::parse("{$tanggal} {$jamDatang}");
            }
            if ($jamPulang) {
                $data['jam_pulang'] = Carbon::parse("{$tanggal} {$jamPulang}");
            }
        }

        if (! $absensi) {
            $absensi = Absensi::create($data);
        } else {
            $absensi->update($data);
        }

        if (! $absensi->is_manual_override && $absensi->status === 'hadir') {
            $absensi->update([
                'status_validasi' => $absensi->validitas,
            ]);
        }

        return $absensi->fresh();
    }

    /**
     * Hitung ringkasan statistik kehadiran hari ini untuk suatu cabang dengan sinkronisasi Jadwal.
     *
     * @param  Collection<int, Absensi>|null  $preloadedTodayAbsensi
     * @return array{
     *     totalGuruBertugas: int,
     *     totalGuruCabang: int,
     *     totalGuruTerjadwal: int,
     *     sudahDatang: int,
     *     sudahPulang: int,
     *     sedangMengajar: int,
     *     izinSakit: int,
     *     belumHadir: int,
     *     persentaseKehadiran: float,
     *     hariIni: string
     * }
     */
    public function getHariIniSummary(string $cabangId, ?Collection $preloadedTodayAbsensi = null): array
    {
        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();

        $dayMap = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
        $todayHari = $dayMap[Carbon::today()->dayOfWeekIso] ?? 'Senin';

        $version = (int) Cache::get(self::TARGET_VERSION_KEY, 1);
        $targetCacheKey = "simanles:presensi:targets:v{$version}:{$cabangId}:{$todayHari}";

        $targets = Cache::remember($targetCacheKey, 60, function () use ($cabangId, $todayHari): array {
            // 1. Guru yang memiliki jadwal mengajar di cabang ini pada hari ini
            $totalGuruTerjadwal = (int) Jadwal::where('cabang_id', $cabangId)
                ->where('hari', $todayHari)
                ->distinct()
                ->count('guru_id');

            // 2. Total seluruh guru aktif yang teralokasi di cabang ini
            $totalGuruCabang = Guru::where('is_active', true)
                ->whereHas('cabang', fn ($q) => $q->where('cabang.id', $cabangId))
                ->count();

            return [
                'totalGuruTerjadwal' => $totalGuruTerjadwal,
                'totalGuruCabang' => $totalGuruCabang,
            ];
        });

        $totalGuruTerjadwal = (int) $targets['totalGuruTerjadwal'];
        $totalGuruCabang = (int) $targets['totalGuruCabang'];

        // Jika ada jadwal terdaftar hari ini, gunakan total jadwal sebagai acuan target hadir
        // Jika belum ada jadwal yang disetting sama sekali, fallback ke total guru cabang
        $totalGuruBertugas = $totalGuruTerjadwal > 0 ? $totalGuruTerjadwal : $totalGuruCabang;

        if ($preloadedTodayAbsensi !== null) {
            $sudahDatang = $preloadedTodayAbsensi->filter(fn (Absensi $a): bool => $a->jam_datang !== null)->count();
            $sudahPulang = $preloadedTodayAbsensi->filter(fn (Absensi $a): bool => $a->jam_pulang !== null)->count();
            $izinSakit = $preloadedTodayAbsensi->filter(fn (Absensi $a): bool => in_array($a->status, ['izin', 'sakit', 'alpa'], true))->count();
        } else {
            $absensiAgg = Absensi::where('cabang_id', $cabangId)
                ->where('tanggal', '>=', $today)
                ->where('tanggal', '<', $tomorrow)
                ->selectRaw("
                    COUNT(jam_datang) as sudah_datang,
                    COUNT(jam_pulang) as sudah_pulang,
                    COALESCE(SUM(CASE WHEN status IN ('izin', 'sakit', 'alpa') THEN 1 ELSE 0 END), 0) as izin_sakit
                ")
                ->first();

            $sudahDatang = (int) ($absensiAgg?->sudah_datang ?? 0);
            $sudahPulang = (int) ($absensiAgg?->sudah_pulang ?? 0);
            $izinSakit = (int) ($absensiAgg?->izin_sakit ?? 0);
        }

        $sedangMengajar = max(0, $sudahDatang - $sudahPulang);

        $belumHadir = max(0, $totalGuruBertugas - $sudahDatang - $izinSakit);
        $persentaseKehadiran = $totalGuruBertugas > 0 ? round(($sudahDatang / $totalGuruBertugas) * 100, 1) : 0.0;

        return [
            'totalGuruBertugas' => $totalGuruBertugas,
            'totalGuruCabang' => $totalGuruCabang,
            'totalGuruTerjadwal' => $totalGuruTerjadwal,
            'sudahDatang' => $sudahDatang,
            'sudahPulang' => $sudahPulang,
            'sedangMengajar' => $sedangMengajar,
            'izinSakit' => $izinSakit,
            'belumHadir' => $belumHadir,
            'persentaseKehadiran' => $persentaseKehadiran,
            'hariIni' => $todayHari,
        ];
    }

    /**
     * Cek status presensi guru hari ini (untuk memudahkan tampilan scan mobile).
     *
     * @return array{
     *     guru_id: string,
     *     guru_nama: string,
     *     has_datang: bool,
     *     has_pulang: bool,
     *     jam_datang: ?string,
     *     jam_pulang: ?string,
     *     status: string,
     *     next_action: string,
     *     status_label: string
     * }
     */
    public function getGuruTodayStatus(string $guruId, string $cabangId): array
    {
        $guru = Guru::findOrFail($guruId);
        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();

        $absensi = Absensi::where('guru_id', $guruId)
            ->where('tanggal', '>=', $today)
            ->where('tanggal', '<', $tomorrow)
            ->first();

        $hasDatang = ! empty($absensi?->jam_datang);
        $hasPulang = ! empty($absensi?->jam_pulang);

        if (! $hasDatang) {
            $nextAction = 'datang';
            $statusLabel = 'Belum Presensi Datang';
        } elseif (! $hasPulang) {
            $nextAction = 'pulang';
            $statusLabel = 'Sedang Mengajar (Masuk: '.$absensi->jam_datang->format('H:i').' WIB)';
        } else {
            $nextAction = 'selesai';
            $statusLabel = 'Selesai Mengajar (Pulang: '.$absensi->jam_pulang->format('H:i').' WIB)';
        }

        return [
            'guru_id' => $guru->id,
            'guru_nama' => $guru->nama,
            'has_datang' => $hasDatang,
            'has_pulang' => $hasPulang,
            'jam_datang' => $absensi?->jam_datang?->format('H:i:s'),
            'jam_pulang' => $absensi?->jam_pulang?->format('H:i:s'),
            'status' => $absensi?->status ?? 'belum_hadir',
            'next_action' => $nextAction,
            'status_label' => $statusLabel,
        ];
    }

    /**
     * Render SVG QR Code string bersih tanpa deklarasi XML (inline SVG ready).
     */
    public function renderQrSvg(string $content, int $size = 220): string
    {
        $fill = Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(15, 23, 42));
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1, null, null, $fill),
            new SvgImageBackEnd
        );
        $writer = new Writer($renderer);

        $svg = $writer->writeString($content);

        return trim(preg_replace('/<\?xml.*?\?>/i', '', $svg));
    }
}
