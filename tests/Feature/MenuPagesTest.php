<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\PembayaranSpp;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_page_loads_successfully(): void
    {
        $pusatResponse = $this->get('/dashboard');
        $pusatResponse->assertStatus(200);
        $pusatResponse->assertSee('Dashboard Konsolidasi');

        $response = $this->get('/dashboard?cabang_id=cab-ponokawan');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Operasional');
        $response->assertSee('Sang Siroju Lillah');
        $response->assertSee('dashboard-thumb-qr', false);
        $response->assertSee('dashboard-modal-qr', false);
        $response->assertSee('<svg', false);
    }

    public function test_siswa_page_loads_successfully(): void
    {
        $response = $this->get('/siswa');

        $response->assertStatus(200);
        $response->assertSee('Data & Pendaftaran Siswa');
        $response->assertSee('Form Pendaftaran Siswa Baru');
    }

    public function test_guru_page_loads_successfully(): void
    {
        $response = $this->get('/guru');

        $response->assertStatus(200);
        $response->assertSee('Distribusi', false);
        $response->assertSee('Batas Ketat: Max 6 Siswa / Guru', false);
    }

    public function test_jadwal_page_loads_successfully(): void
    {
        $response = $this->get('/jadwal');

        $response->assertStatus(200);
        $response->assertSee('Jadwal Mengajar');
        $response->assertSee('Siswa Bimbingan');
    }

    public function test_presensi_page_loads_successfully(): void
    {
        $response = $this->get('/presensi');

        $response->assertStatus(200);
        $response->assertSee('Presensi Guru', false);
        $response->assertSee('Layar QR Code', false);
        $response->assertSee('qr-code-wrapper', false);
        $response->assertSee('kiosk-qr-wrapper', false);
        $response->assertSee('<svg', false);
    }

    public function test_spp_page_loads_successfully(): void
    {
        $response = $this->get('/spp');

        $response->assertStatus(200);
        $response->assertSee('Tagihan & SPP Siswa');
        $response->assertSee('Generate Tagihan Massal');
    }

    public function test_kas_page_loads_successfully(): void
    {
        $response = $this->get('/kas');

        $response->assertStatus(200);
        $response->assertSee('Buku Kas & Keuangan');
        $response->assertSee('Daftar Mutasi Buku Kas');
    }

    public function test_pengaturan_page_loads_successfully(): void
    {
        $response = $this->get('/pengaturan');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Cabang');
        $response->assertSee('Master Tarif SPP Global');
    }

    public function test_kwitansi_page_loads_successfully(): void
    {
        $spp = PembayaranSpp::first();
        if (! $spp) {
            $cabang = Cabang::first();
            $siswa = Siswa::first();
            $spp = PembayaranSpp::create([
                'siswa_id' => $siswa->id,
                'cabang_id' => $cabang->id,
                'bulan' => 10,
                'tahun' => 2026,
                'nominal' => 150000,
                'status' => 'lunas',
                'no_kwitansi' => 'KW/CAB-PNK/2026/10/0001',
            ]);
        }

        $response = $this->get("/spp/{$spp->id}/kwitansi");

        $response->assertStatus(200);
        $response->assertSee('KWITANSI RESMI');
        $response->assertSee('LKP Sang Siroju Lillah');
    }
}
