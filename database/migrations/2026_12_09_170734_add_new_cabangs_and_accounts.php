<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Daftar cabang beserta akun pimpinan cabangnya.
     *
     * @var list<array{id: string, kode: string, nama: string, alamat: string, kota: string, username: string, password: string, pimpinan_nama: string}>
     */
    private array $cabangs = [
        [
            'id' => 'cab-prambon',
            'kode' => 'CAB-PRB',
            'nama' => 'Cabang Prambon',
            'alamat' => 'Jl. Raya Prambon No. 12, Prambon, Sidoarjo',
            'kota' => 'Sidoarjo',
            'username' => 'cabangprambon',
            'password' => 'prambon123',
            'pimpinan_nama' => 'Pimpinan Cabang Prambon',
        ],
        [
            'id' => 'cab-ponokawan',
            'kode' => 'CAB-PNK',
            'nama' => 'Cabang Ponokawan',
            'alamat' => 'Jl. Raya Ponokawan No. 18, Krian, Sidoarjo',
            'kota' => 'Sidoarjo',
            'username' => 'cabangponokawan',
            'password' => 'ponokawan123',
            'pimpinan_nama' => 'Pimpinan Cabang Ponokawan',
        ],
        [
            'id' => 'cab-balongbendo',
            'kode' => 'CAB-BLB',
            'nama' => 'Cabang Balongbendo',
            'alamat' => 'Jl. Raya Balongbendo No. 45, Balongbendo, Sidoarjo',
            'kota' => 'Sidoarjo',
            'username' => 'cabangbalongbendo',
            'password' => 'balongbendo123',
            'pimpinan_nama' => 'Pimpinan Cabang Balongbendo',
        ],
        [
            'id' => 'cab-java-residence',
            'kode' => 'CAB-JVR',
            'nama' => 'Cabang Java Residence',
            'alamat' => 'Perum Java Residence Blok A No. 8, Sidoarjo',
            'kota' => 'Sidoarjo',
            'username' => 'cabangjava',
            'password' => 'java123',
            'pimpinan_nama' => 'Pimpinan Cabang Java Residence',
        ],
        [
            'id' => 'cab-watugolong',
            'kode' => 'CAB-WTG',
            'nama' => 'Cabang Watugolong',
            'alamat' => 'Jl. Raya Watugolong No. 27, Krian, Sidoarjo',
            'kota' => 'Sidoarjo',
            'username' => 'cabangwatugolong',
            'password' => 'watugolong123',
            'pimpinan_nama' => 'Pimpinan Cabang Watugolong',
        ],
        [
            'id' => 'cab-karangpoh',
            'kode' => 'CAB-KRP',
            'nama' => 'Cabang Karangpoh',
            'alamat' => 'Jl. Raya Karangpoh No. 33, Gresik',
            'kota' => 'Gresik',
            'username' => 'cabangkarangpoh',
            'password' => 'karangpoh123',
            'pimpinan_nama' => 'Pimpinan Cabang Karangpoh',
        ],
        [
            'id' => 'cab-gondang',
            'kode' => 'CAB-GDG',
            'nama' => 'Cabang Gondang',
            'alamat' => 'Jl. Raya Gondang No. 19, Mojokerto',
            'kota' => 'Mojokerto',
            'username' => 'cabanggondang',
            'password' => 'gondang123',
            'pimpinan_nama' => 'Pimpinan Cabang Gondang',
        ],
        [
            'id' => 'cab-1',
            'kode' => 'CAB-JKT',
            'nama' => 'Cabang Jakarta Selatan',
            'alamat' => 'Jakarta Selatan',
            'kota' => 'Jakarta Selatan',
            'username' => 'cabangjaksel',
            'password' => 'jaksel123',
            'pimpinan_nama' => 'Pimpinan Cabang Jakarta Selatan',
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        foreach ($this->cabangs as $item) {
            $existingCabang = DB::table('cabang')
                ->where('id', $item['id'])
                ->orWhere('nama', $item['nama'])
                ->first();

            $cabangId = $existingCabang ? $existingCabang->id : $item['id'];

            if (! $existingCabang) {
                $kode = $item['kode'];
                if (DB::table('cabang')->where('kode', $kode)->exists()) {
                    $kode = $kode.'-2';
                }

                DB::table('cabang')->insert([
                    'id' => $cabangId,
                    'kode' => $kode,
                    'nama' => $item['nama'],
                    'alamat' => $item['alamat'],
                    'kota' => $item['kota'],
                    'status' => 'aktif',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $passwordHash = Hash::make($item['password']);

            if (DB::table('users')->where('email', $item['username'])->exists()) {
                DB::table('users')->where('email', $item['username'])->update([
                    'password' => $passwordHash,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('users')->insert([
                    'name' => $item['pimpinan_nama'],
                    'email' => $item['username'],
                    'password' => $passwordHash,
                    'role' => 'cabang',
                    'cabang_id' => $cabangId,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $idsToDelete = [
            'cab-prambon',
            'cab-balongbendo',
            'cab-java-residence',
            'cab-watugolong',
            'cab-karangpoh',
            'cab-gondang',
        ];

        $usernamesToDelete = [
            'cabangprambon',
            'cabangbalongbendo',
            'cabangjava',
            'cabangwatugolong',
            'cabangkarangpoh',
            'cabanggondang',
        ];

        DB::table('users')->whereIn('email', $usernamesToDelete)->whereIn('cabang_id', $idsToDelete)->delete();
        DB::table('cabang')->whereIn('id', $idsToDelete)->delete();
    }
};

