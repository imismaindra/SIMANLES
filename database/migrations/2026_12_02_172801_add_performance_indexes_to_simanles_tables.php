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
        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'cabang_id'], 'idx_users_role_cabang');
            $table->index('no_pegawai', 'idx_users_no_pegawai');
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->index('user_id', 'idx_guru_user_id');
            $table->index('is_active', 'idx_guru_is_active');
            $table->index('email', 'idx_guru_email');
            $table->index('no_pegawai', 'idx_guru_no_pegawai');
            $table->index('no_telp', 'idx_guru_no_telp');
        });

        Schema::table('guru_cabang', function (Blueprint $table) {
            $table->index('cabang_id', 'idx_guru_cabang_cabang_id');
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->index(['cabang_id', 'status', 'deleted_at'], 'idx_siswa_cabang_status_del');
            $table->index(['guru_id', 'status', 'deleted_at'], 'idx_siswa_guru_status_del');
            $table->index(['status', 'deleted_at'], 'idx_siswa_status_del');
            $table->index('parent_user_id', 'idx_siswa_parent_user');
            $table->index('no_telp_ortu', 'idx_siswa_no_telp_ortu');
        });

        Schema::table('pembayaran_spp', function (Blueprint $table) {
            $table->index(['cabang_id', 'bulan', 'tahun', 'status'], 'idx_spp_cabang_periode_status');
            $table->index(['cabang_id', 'status'], 'idx_spp_cabang_status');
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->index(['cabang_id', 'tipe', 'tanggal'], 'idx_transaksi_cabang_tipe_tgl');
            $table->index(['tipe', 'tanggal'], 'idx_transaksi_tipe_tgl');
        });

        Schema::table('jadwal', function (Blueprint $table) {
            $table->index(['cabang_id', 'hari'], 'idx_jadwal_cabang_hari');
            $table->index(['cabang_id', 'jam_mulai'], 'idx_jadwal_cabang_jam');
        });

        Schema::table('absensi', function (Blueprint $table) {
            $table->index(['cabang_id', 'tanggal'], 'idx_absensi_cabang_tgl');
            $table->index(['cabang_id', 'updated_at'], 'idx_absensi_cabang_updated');
        });

        Schema::table('qr_token', function (Blueprint $table) {
            $table->index(['cabang_id', 'expires_at'], 'idx_qr_token_cabang_exp');
            $table->index('expires_at', 'idx_qr_token_exp');
        });

        Schema::table('catatan_belajar', function (Blueprint $table) {
            $table->index(['guru_id', 'tanggal'], 'idx_catatan_guru_tgl');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index('created_at', 'idx_audit_logs_created');
            $table->index(['role', 'created_at'], 'idx_audit_logs_role_created');
            $table->index('user_nama', 'idx_audit_logs_user_nama');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_role_cabang');
            $table->dropIndex('idx_users_no_pegawai');
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->dropIndex('idx_guru_user_id');
            $table->dropIndex('idx_guru_is_active');
            $table->dropIndex('idx_guru_email');
            $table->dropIndex('idx_guru_no_pegawai');
            $table->dropIndex('idx_guru_no_telp');
        });

        Schema::table('guru_cabang', function (Blueprint $table) {
            $table->dropIndex('idx_guru_cabang_cabang_id');
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropIndex('idx_siswa_cabang_status_del');
            $table->dropIndex('idx_siswa_guru_status_del');
            $table->dropIndex('idx_siswa_status_del');
            $table->dropIndex('idx_siswa_parent_user');
            $table->dropIndex('idx_siswa_no_telp_ortu');
        });

        Schema::table('pembayaran_spp', function (Blueprint $table) {
            $table->dropIndex('idx_spp_cabang_periode_status');
            $table->dropIndex('idx_spp_cabang_status');
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropIndex('idx_transaksi_cabang_tipe_tgl');
            $table->dropIndex('idx_transaksi_tipe_tgl');
        });

        Schema::table('jadwal', function (Blueprint $table) {
            $table->dropIndex('idx_jadwal_cabang_hari');
            $table->dropIndex('idx_jadwal_cabang_jam');
        });

        Schema::table('absensi', function (Blueprint $table) {
            $table->dropIndex('idx_absensi_cabang_tgl');
            $table->dropIndex('idx_absensi_cabang_updated');
        });

        Schema::table('qr_token', function (Blueprint $table) {
            $table->dropIndex('idx_qr_token_cabang_exp');
            $table->dropIndex('idx_qr_token_exp');
        });

        Schema::table('catatan_belajar', function (Blueprint $table) {
            $table->dropIndex('idx_catatan_guru_tgl');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('idx_audit_logs_created');
            $table->dropIndex('idx_audit_logs_role_created');
            $table->dropIndex('idx_audit_logs_user_nama');
        });
    }
};
