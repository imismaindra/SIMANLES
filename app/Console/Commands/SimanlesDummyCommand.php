<?php

namespace App\Console\Commands;

use Database\Seeders\DummySimulationSeeder;
use Illuminate\Console\Command;

class SimanlesDummyCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'simanles:dummy {action=seed : Aksi: seed (isi data dummy) atau clear (hapus data dummy)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Isi atau hapus data dummy simulasi (3 cabang, 2 bulan) tanpa menyentuh data real';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = strtolower((string) $this->argument('action'));

        if ($action === 'clear') {
            $deleted = DummySimulationSeeder::clear();
            $this->info('Data dummy simulasi berhasil dihapus:');
            foreach ($deleted as $table => $count) {
                $this->line(" - {$table}: {$count} baris");
            }

            return self::SUCCESS;
        }

        if ($action !== 'seed') {
            $this->error("Aksi tidak dikenal: {$action}. Gunakan 'seed' atau 'clear'.");

            return self::FAILURE;
        }

        (new DummySimulationSeeder)->run();
        $this->info('Data dummy simulasi (3 cabang, 2 bulan: siswa, guru, jadwal, SPP, kas, presensi) berhasil dibuat.');
        $this->line('Untuk menghapus semua data dummy nanti, jalankan: php artisan simanles:dummy clear');

        return self::SUCCESS;
    }
}
