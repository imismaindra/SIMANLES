<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            $table->index(['guru_id', 'metode', 'jam_pulang'], 'idx_absensi_guru_metode_pulang');
            $table->index(['tanggal', 'status', 'cabang_id'], 'idx_absensi_tgl_status_cabang');
        });

        Schema::table('pembayaran_spp', function (Blueprint $table) {
            $table->index(['siswa_id', 'status', 'tahun', 'bulan'], 'idx_spp_siswa_status_periode');
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->index(['is_active', 'nama'], 'idx_guru_active_nama');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->dropIndex('idx_guru_active_nama');
        });

        Schema::table('pembayaran_spp', function (Blueprint $table) {
            $table->dropIndex('idx_spp_siswa_status_periode');
        });

        Schema::table('absensi', function (Blueprint $table) {
            $table->dropIndex('idx_absensi_tgl_status_cabang');
            $table->dropIndex('idx_absensi_guru_metode_pulang');
        });
    }
};
