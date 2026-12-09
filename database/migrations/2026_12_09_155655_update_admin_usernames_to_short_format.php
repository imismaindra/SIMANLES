<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Map username lama (format email) ke username pendek baru.
     *
     * @var array<string, string>
     */
    private array $usernameMap = [
        'admin@lespintar.id' => 'adminpusat',
        'cabang.jaksel@lespintar.id' => 'cabangjaksel',
        'cabang.ponokawan@lespintar.id' => 'cabangponokawan',
        'cabang.prambon@simulasi.lespintar.id' => 'cabangprambon',
        'cabang.ponokawan.sim@simulasi.lespintar.id' => 'cabangponokawansim',
        'cabang.balongbendo@simulasi.lespintar.id' => 'cabangbalongbendo',
        'cabang.java@simulasi.lespintar.id' => 'cabangjava',
        'cabang.watugolong@simulasi.lespintar.id' => 'cabangwatugolong',
        'cabang.karangpoh@simulasi.lespintar.id' => 'cabangkarangpoh',
        'cabang.gondang@simulasi.lespintar.id' => 'cabanggondang',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->usernameMap as $old => $new) {
            if (! DB::table('users')->where('email', $new)->exists()) {
                DB::table('users')->where('email', $old)->update(['email' => $new]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->usernameMap as $old => $new) {
            if (! DB::table('users')->where('email', $old)->exists()) {
                DB::table('users')->where('email', $new)->update(['email' => $old]);
            }
        }
    }
};
