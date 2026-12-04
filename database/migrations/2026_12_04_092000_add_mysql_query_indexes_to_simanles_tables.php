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
        Schema::table('pembayaran_spp', function (Blueprint $table) {
            $table->index(['cabang_id', 'created_at'], 'idx_spp_cabang_created');
            $table->index(['tahun', 'bulan', 'status'], 'idx_spp_tahun_bulan_status');
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->index(['cabang_id', 'deleted_at', 'nama'], 'idx_siswa_cabang_del_nama');
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->index(['cabang_id', 'kategori'], 'idx_transaksi_cabang_kategori');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropIndex('idx_transaksi_cabang_kategori');
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropIndex('idx_siswa_cabang_del_nama');
        });

        Schema::table('pembayaran_spp', function (Blueprint $table) {
            $table->dropIndex('idx_spp_tahun_bulan_status');
            $table->dropIndex('idx_spp_cabang_created');
        });
    }
};
