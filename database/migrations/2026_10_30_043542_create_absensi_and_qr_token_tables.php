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
        Schema::create('absensi', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('guru_id', 36)->nullable();
            $table->foreign('guru_id')->references('id')->on('guru')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('cabang_id', 36);
            $table->foreign('cabang_id')->references('id')->on('cabang')->cascadeOnDelete();
            $table->date('tanggal');
            $table->dateTime('jam_datang')->nullable();
            $table->dateTime('jam_pulang')->nullable();
            $table->timestamps();

            $table->unique(['guru_id', 'tanggal'], 'unique_absensi_guru_tgl');
        });

        Schema::create('qr_token', function (Blueprint $table) {
            $table->string('token', 20)->primary();
            $table->string('cabang_id', 36);
            $table->foreign('cabang_id')->references('id')->on('cabang')->cascadeOnDelete();
            $table->enum('tipe', ['datang', 'pulang'])->default('datang');
            $table->dateTime('expires_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_token');
        Schema::dropIfExists('absensi');
    }
};
