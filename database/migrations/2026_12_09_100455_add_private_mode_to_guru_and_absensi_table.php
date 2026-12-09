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
        Schema::table('guru', function (Blueprint $table) {
            $table->string('tipe_guru', 20)->default('reguler')->after('jenjang');
        });

        Schema::table('absensi', function (Blueprint $table) {
            $table->string('lokasi_mulai', 64)->nullable()->after('metode');
            $table->string('lokasi_terakhir', 64)->nullable()->after('lokasi_mulai');
            $table->string('lokasi_selesai', 64)->nullable()->after('lokasi_terakhir');
            $table->timestamp('lokasi_updated_at')->nullable()->after('lokasi_selesai');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            $table->dropColumn(['lokasi_mulai', 'lokasi_terakhir', 'lokasi_selesai', 'lokasi_updated_at']);
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->dropColumn('tipe_guru');
        });
    }
};
