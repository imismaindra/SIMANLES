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
        Schema::create('guru', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama', 150);
            $table->string('email', 190);
            $table->string('no_telp', 30);
            $table->string('no_pegawai', 50)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat')->nullable();
            $table->enum('jenjang', ['TK', 'SD', 'SMP', 'SMA_SMK'])->default('SD');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('guru_cabang', function (Blueprint $table) {
            $table->string('guru_id', 36);
            $table->string('cabang_id', 36);
            $table->foreign('guru_id')->references('id')->on('guru')->cascadeOnDelete();
            $table->foreign('cabang_id')->references('id')->on('cabang')->cascadeOnDelete();
            $table->primary(['guru_id', 'cabang_id']);
        });

        Schema::create('guru_jenjang', function (Blueprint $table) {
            $table->string('guru_id', 36);
            $table->foreign('guru_id')->references('id')->on('guru')->cascadeOnDelete();
            $table->enum('jenjang', ['TK', 'SD', 'SMP', 'SMA_SMK']);
            $table->primary(['guru_id', 'jenjang']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guru_jenjang');
        Schema::dropIfExists('guru_cabang');
        Schema::dropIfExists('guru');
    }
};
