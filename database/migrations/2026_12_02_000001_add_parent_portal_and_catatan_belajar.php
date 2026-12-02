<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('cabang')->change();
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->foreignId('parent_user_id')
                ->nullable()
                ->after('guru_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('catatan_belajar', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('siswa_id', 36);
            $table->string('guru_id', 36);
            $table->string('cabang_id', 36);
            $table->foreign('siswa_id')->references('id')->on('siswa')->cascadeOnDelete();
            $table->foreign('guru_id')->references('id')->on('guru')->cascadeOnDelete();
            $table->foreign('cabang_id')->references('id')->on('cabang')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('materi', 150)->nullable();
            $table->text('catatan');
            $table->string('capaian', 30)->default('baik');
            $table->timestamps();

            $table->unique(['siswa_id', 'guru_id', 'tanggal'], 'unique_catatan_siswa_guru_tgl');
            $table->index(['siswa_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catatan_belajar');

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_user_id');
        });
    }
};
