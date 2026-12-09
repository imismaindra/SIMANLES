<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class GuruService
{
    /**
     * Tugaskan siswa ke seorang guru pengajar dengan validasi ketat:
     * 1. Kompatibilitas jenjang pendidikan
     * 2. Batas maksimal 6 siswa aktif per guru (dengan proteksi race-condition)
     *
     * @throws Exception
     */
    public function assignSiswa(string $guruId, string $siswaId): Siswa
    {
        return DB::transaction(function () use ($guruId, $siswaId) {
            $siswa = Siswa::where('id', $siswaId)->lockForUpdate()->firstOrFail();
            $guru = Guru::where('id', $guruId)->lockForUpdate()->firstOrFail();

            // 1. Validasi kecocokan jenjang
            if (! $guru->canTeachJenjang($siswa->jenjang)) {
                $jenjangListStr = implode('/', $guru->jenjang_list);
                throw ValidationException::withMessages([
                    'guru_id' => "Guru {$guru->nama} ({$jenjangListStr}) tidak memiliki kualifikasi untuk membimbing jenjang {$siswa->jenjang}.",
                ]);
            }

            // 2. Proteksi kuota maksimal 6 siswa aktif (dilewati untuk guru private)
            if (! $guru->isPrivate()) {
                $currentActiveCount = Siswa::where('guru_id', $guruId)
                    ->where('id', '!=', $siswaId)
                    ->where('status', 'aktif')
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->pluck('id')
                    ->count();

                if ($currentActiveCount >= 6) {
                    throw new Exception("Kapasitas guru {$guru->nama} telah penuh (Maksimal 6 siswa aktif).");
                }
            }

            $siswa->update(['guru_id' => $guruId]);

            // Pastikan guru memiliki jadwal mengajar default di cabang siswa
            if (! Jadwal::where('guru_id', $guruId)->exists()) {
                $targetCabangId = $siswa->cabang_id ?? $guru->cabang()->value('cabang.id');
                if ($targetCabangId) {
                    $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
                    foreach ($hariList as $hari) {
                        Jadwal::firstOrCreate([
                            'guru_id' => $guruId,
                            'cabang_id' => $targetCabangId,
                            'hari' => $hari,
                        ], [
                            'jam_mulai' => '13:00:00',
                            'jam_selesai' => '14:30:00',
                        ]);
                    }
                }
            }

            return $siswa;
        });
    }

    /**
     * Lepas bimbingan siswa dari guru pengajar.
     */
    public function unassignSiswa(string $siswaId): Siswa
    {
        $siswa = Siswa::findOrFail($siswaId);
        $siswa->update(['guru_id' => null]);

        return $siswa;
    }

    /**
     * Batch assign sejumlah siswa ke satu guru.
     *
     * @param  list<string>  $siswaIds
     * @return array{assigned: int, failed: list<string>}
     */
    public function batchAssign(string $guruId, array $siswaIds): array
    {
        $assigned = 0;
        $failed = [];

        foreach ($siswaIds as $id) {
            try {
                $this->assignSiswa($guruId, $id);
                $assigned++;
            } catch (Exception $e) {
                $failed[] = "ID {$id}: ".$e->getMessage();
            }
        }

        return [
            'assigned' => $assigned,
            'failed' => $failed,
        ];
    }

    /**
     * Algoritma Cerdas Auto-Assign (Load-Balancing 1-Klik):
     * 1. Ambil seluruh siswa aktif di cabang yang belum memiliki guru.
     * 2. Urutkan alokasi dari jenjang yang lebih spesifik/langka (SMA_SMK, SMP, TK, SD).
     * 3. Cari guru cabang yang kompeten dan sisa slotnya masih ada (< 6).
     * 4. Alokasikan ke guru dengan beban terendah terlebih dahulu (least-loaded first).
     *
     * @return array{assigned_count: int, unassigned_count: int, assignments: list<array<string, mixed>>}
     */
    public function autoAssign(string $cabangId): array
    {
        return DB::transaction(function () use ($cabangId) {
            // Ambil guru yang terafiliasi dengan cabang ini dan berstatus aktif
            $gurus = Guru::with('guruJenjang')
                ->whereHas('cabang', function ($q) use ($cabangId) {
                    $q->where('cabang.id', $cabangId);
                })->where('is_active', true)->lockForUpdate()->get();

            // Peta sisa kuota tiap guru (1 query dengan row lock)
            $guruIds = $gurus->pluck('id')->all();
            $activeCountsByGuru = [];
            if (! empty($guruIds)) {
                $lockedGuruIds = Siswa::whereIn('guru_id', $guruIds)
                    ->where('status', 'aktif')
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->pluck('guru_id')
                    ->all();
                $activeCountsByGuru = array_count_values($lockedGuruIds);
            }

            $slots = [];
            $canTeach = [];

            foreach ($gurus as $g) {
                $slots[$g->id] = (int) ($activeCountsByGuru[$g->id] ?? 0);
                $canTeach[$g->id] = $g->jenjang_list;
            }

            // Ambil siswa belum berguru di cabang ini
            $unassignedStudents = Siswa::where('cabang_id', $cabangId)
                ->where('status', 'aktif')
                ->whereNull('deleted_at')
                ->whereNull('guru_id')
                ->lockForUpdate()
                ->get();

            $assignedCount = 0;
            $unassignedCount = 0;
            $assignments = [];
            $batchUpdatesByGuru = [];

            // Urutkan prioritas jenjang: SMA_SMK, SMP, TK, SD
            $jenjangOrder = ['SMA_SMK', 'SMP', 'TK', 'SD'];

            foreach ($jenjangOrder as $targetJenjang) {
                $group = $unassignedStudents->where('jenjang', $targetJenjang);

                foreach ($group as $siswa) {
                    // Cari guru yang memenuhi syarat dan kuotanya < 6 (guru private tanpa batas), urutkan beban terendah
                    $eligibleGurus = $gurus->filter(function ($g) use ($canTeach, $targetJenjang, $slots) {
                        return in_array($targetJenjang, $canTeach[$g->id], true)
                            && ($g->isPrivate() || $slots[$g->id] < 6);
                    })->sortBy(function ($g) use ($slots) {
                        return $slots[$g->id];
                    });

                    $bestGuru = $eligibleGurus->first();

                    if ($bestGuru) {
                        $batchUpdatesByGuru[$bestGuru->id][] = $siswa->id;
                        $slots[$bestGuru->id]++;
                        $assignedCount++;

                        $assignments[] = [
                            'siswa_id' => $siswa->id,
                            'siswa_nama' => $siswa->nama,
                            'jenjang' => $siswa->jenjang,
                            'guru_id' => $bestGuru->id,
                            'guru_nama' => $bestGuru->nama,
                            'slot_terisi' => $slots[$bestGuru->id],
                        ];
                    } else {
                        $unassignedCount++;
                    }
                }
            }

            foreach ($batchUpdatesByGuru as $targetGuruId => $siswaIds) {
                Siswa::whereIn('id', $siswaIds)->update(['guru_id' => $targetGuruId]);
            }

            if ($assignedCount > 0) {
                CabangContextService::clearCache();
            }

            return [
                'assigned_count' => $assignedCount,
                'unassigned_count' => $unassignedCount,
                'assignments' => $assignments,
            ];
        });
    }

    /**
     * Daftarkan guru baru beserta akun login dan relasi jenjang/cabang.
     *
     * @param  array<string, mixed>  $data
     */
    public function createGuru(array $data): Guru
    {
        return DB::transaction(function () use ($data) {
            $cabangId = $data['cabang_id'] ?? null;
            $rawEmail = trim((string) ($data['email'] ?? ''));
            $email = $rawEmail !== '' ? strtolower($rawEmail) : $this->generateUniqueGuruEmail();
            $tglLahir = $this->normalizeTanggalLahir($data['tanggal_lahir'] ?? null);
            $rawNip = trim((string) ($data['no_pegawai'] ?? ''));
            $nip = $rawNip !== '' ? $rawNip : $this->generateUniqueNip();
            $kualifikasi = (array) ($data['kualifikasi'] ?? [$data['jenjang'] ?? 'SD']);
            $jenjangUtama = $data['jenjang'] ?? ($kualifikasi[0] ?? 'SD');
            $tipeGuru = ($data['tipe_guru'] ?? 'reguler') === 'private' ? 'private' : 'reguler';

            // 1. Buat User akun guru
            $user = User::create([
                'name' => trim((string) $data['nama']),
                'email' => $email,
                'password' => Hash::make($tglLahir),
                'role' => 'guru',
                'no_pegawai' => $nip,
                'tanggal_lahir' => $tglLahir,
                'cabang_id' => $cabangId,
                'is_active' => true,
            ]);

            // 2. Buat profil Guru
            $guru = Guru::create([
                'user_id' => $user->id,
                'nama' => trim((string) $data['nama']),
                'email' => $email,
                'no_telp' => $data['no_telp'] ?? '',
                'no_pegawai' => $nip,
                'tanggal_lahir' => $tglLahir,
                'alamat' => $data['alamat'] ?? '',
                'jenjang' => $jenjangUtama,
                'tipe_guru' => $tipeGuru,
                'is_active' => true,
            ]);

            // 3. Attach ke cabang & jadwal default
            if ($cabangId) {
                $guru->cabang()->syncWithoutDetaching([$cabangId]);

                $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
                foreach ($hariList as $hari) {
                    Jadwal::firstOrCreate([
                        'guru_id' => $guru->id,
                        'cabang_id' => $cabangId,
                        'hari' => $hari,
                    ], [
                        'jam_mulai' => '13:00:00',
                        'jam_selesai' => '14:30:00',
                    ]);
                }
            }

            // 4. Attach kualifikasi jenjang
            foreach ($kualifikasi as $j) {
                DB::table('guru_jenjang')->updateOrInsert([
                    'guru_id' => $guru->id,
                    'jenjang' => $j,
                ]);
            }

            CabangContextService::clearCache();
            PresensiService::clearTargetCache();

            return $guru;
        });
    }

    /**
     * Pastikan data guru memiliki akun User aktif yang tertaut (auto-link / auto-provision).
     */
    public function ensureGuruAccount(Guru $guru): User
    {
        if ($guru->user) {
            return $guru->user;
        }

        return DB::transaction(function () use ($guru) {
            $normalizedEmail = $guru->email ? strtolower(trim($guru->email)) : null;
            $normalizedNip = $guru->no_pegawai ? strtolower(trim($guru->no_pegawai)) : null;

            $user = User::query()
                ->where(function ($q) use ($normalizedEmail, $normalizedNip) {
                    if ($normalizedEmail) {
                        $q->orWhereRaw('LOWER(email) = ?', [$normalizedEmail]);
                    }
                    if ($normalizedNip) {
                        $q->orWhereRaw('LOWER(no_pegawai) = ?', [$normalizedNip]);
                    }
                })
                ->first();

            $tglLahir = $this->normalizeTanggalLahir($guru->tanggal_lahir);
            $cabangId = $guru->cabang()->value('cabang.id');

            if (! $user) {
                $email = $normalizedEmail ?: $this->generateUniqueGuruEmail();
                $user = User::create([
                    'name' => $guru->nama,
                    'email' => $email,
                    'password' => Hash::make($tglLahir),
                    'role' => 'guru',
                    'no_pegawai' => $guru->no_pegawai ?: $this->generateUniqueNip(),
                    'tanggal_lahir' => $tglLahir,
                    'cabang_id' => $cabangId,
                    'is_active' => (bool) $guru->is_active,
                ]);
            } else {
                $updates = [];
                if (! $user->no_pegawai && $guru->no_pegawai) {
                    $updates['no_pegawai'] = $guru->no_pegawai;
                }
                if (! $user->tanggal_lahir) {
                    $updates['tanggal_lahir'] = $tglLahir;
                }
                if (! $user->cabang_id && $cabangId) {
                    $updates['cabang_id'] = $cabangId;
                }
                if (! empty($updates)) {
                    $user->update($updates);
                }
            }

            $guru->update(['user_id' => $user->id]);

            return $user;
        });
    }

    /**
     * Normalisasi tanggal lahir ke format Y-m-d agar konsisten dengan password default akun.
     */
    public function normalizeTanggalLahir(mixed $value, string $fallback = '1995-01-01'): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return $fallback;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $fmt) {
            try {
                $parsed = Carbon::createFromFormat('!'.$fmt, $raw);
                if ($parsed && $parsed->format($fmt) === $raw) {
                    return $parsed->format('Y-m-d');
                }
            } catch (Throwable) {
                // Lanjut coba format berikutnya
            }
        }

        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (Throwable) {
            return $fallback;
        }
    }

    private function generateUniqueGuruEmail(): string
    {
        do {
            $email = 'guru_'.mt_rand(1000, 99999).'@lespintar.id';
        } while (User::whereRaw('LOWER(email) = ?', [$email])->exists() || Guru::whereRaw('LOWER(email) = ?', [$email])->exists());

        return $email;
    }

    private function generateUniqueNip(): string
    {
        do {
            $nip = 'NIP-'.mt_rand(10000, 99999);
        } while (User::where('no_pegawai', $nip)->exists() || Guru::where('no_pegawai', $nip)->exists());

        return $nip;
    }

    /**
     * Update data profil guru & kualifikasi jenjang.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateGuru(string $guruId, array $data): Guru
    {
        return DB::transaction(function () use ($guruId, $data) {
            $guru = Guru::findOrFail($guruId);

            $payload = [
                'nama' => $data['nama'] ?? $guru->nama,
                'no_telp' => $data['no_telp'] ?? $guru->no_telp,
                'alamat' => $data['alamat'] ?? $guru->alamat,
            ];

            if (isset($data['tanggal_lahir'])) {
                $payload['tanggal_lahir'] = $data['tanggal_lahir'];
            }

            if (isset($data['is_active'])) {
                $payload['is_active'] = (bool) $data['is_active'];
            }

            if (isset($data['jenjang'])) {
                $payload['jenjang'] = $data['jenjang'];
            }

            if (isset($data['tipe_guru']) && in_array($data['tipe_guru'], ['reguler', 'private'], true)) {
                $payload['tipe_guru'] = $data['tipe_guru'];
            }

            $guru->update($payload);

            if ($guru->user) {
                $userUpdates = [
                    'name' => $payload['nama'],
                    'is_active' => $payload['is_active'] ?? $guru->user->is_active,
                ];
                if (isset($data['tanggal_lahir'])) {
                    $userUpdates['tanggal_lahir'] = $data['tanggal_lahir'];
                }
                $guru->user->update($userUpdates);
            }

            if (! empty($data['kualifikasi'])) {
                DB::table('guru_jenjang')->where('guru_id', $guru->id)->delete();
                foreach ((array) $data['kualifikasi'] as $j) {
                    DB::table('guru_jenjang')->insert([
                        'guru_id' => $guru->id,
                        'jenjang' => $j,
                    ]);
                }
            }

            if (! empty($data['cabang_id'])) {
                $guru->cabang()->syncWithoutDetaching([$data['cabang_id']]);
                CabangContextService::clearCache();
                PresensiService::clearTargetCache();
            }

            return $guru;
        });
    }

    /**
     * Hapus atau nonaktifkan guru.
     */
    public function deleteGuru(string $guruId): bool
    {
        return DB::transaction(function () use ($guruId) {
            $guru = Guru::findOrFail($guruId);

            // Lepas bimbingan siswa
            Siswa::where('guru_id', $guruId)->update(['guru_id' => null]);

            if ($guru->user) {
                $guru->user->update(['is_active' => false]);
            }

            $guru->update(['is_active' => false]);

            return true;
        });
    }
}
