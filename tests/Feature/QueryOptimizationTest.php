<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Guru;
use App\Models\Setting;
use App\Models\Siswa;
use App\Models\TarifSpp;
use App\Models\Transaksi;
use App\Services\CabangContextService;
use App\Services\PresensiService;
use App\Services\SppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QueryOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_dashboard_pusat_and_cabang_execute_bounded_queries(): void
    {
        $pusatCount = $this->countQueries(function (): void {
            $this->get('/')->assertStatus(200);
        });

        $cabangCount = $this->countQueries(function (): void {
            $this->get('/?cabang_id=cab-ponokawan')->assertStatus(200);
        });

        $this->assertLessThanOrEqual(20, $pusatCount, "Dashboard pusat executed {$pusatCount} queries.");
        $this->assertLessThanOrEqual(25, $cabangCount, "Dashboard cabang executed {$cabangCount} queries.");
    }

    public function test_guru_and_jadwal_pages_have_no_n_plus_one_queries(): void
    {
        $guruCount = $this->countQueries(function (): void {
            $this->get('/guru?cabang_id=cab-ponokawan')->assertStatus(200);
        });

        $jadwalCount = $this->countQueries(function (): void {
            $this->get('/jadwal?cabang_id=cab-ponokawan')->assertStatus(200);
        });

        $this->assertLessThanOrEqual(15, $guruCount, "Guru page executed {$guruCount} queries.");
        $this->assertLessThanOrEqual(15, $jadwalCount, "Jadwal page executed {$jadwalCount} queries.");
    }

    public function test_presensi_live_data_executes_minimal_queries_and_returns_accurate_data(): void
    {
        $cabang = Cabang::findOrFail('cab-ponokawan');
        $guru = Guru::whereHas('cabang', fn ($q) => $q->where('cabang.id', $cabang->id))->firstOrFail();

        $presensiService = app(PresensiService::class);
        $token = $presensiService->generateQrToken($cabang->id, 'auto', 60);
        $presensiService->scan($token->token, $guru->id);

        $response = null;
        $queryCount = $this->countQueries(function () use ($cabang, &$response): void {
            $response = $this->getJson(route('web.presensi.live-data', ['cabang_id' => $cabang->id]));
        });

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('summary.sudahDatang', 1)
            ->assertJsonPath('latestScan.guru_nama', $guru->nama);

        $this->assertLessThanOrEqual(12, $queryCount, "Live data polling executed {$queryCount} queries.");

        // Second poll with warm CabangContext & target caches should be minimal
        $warmQueryCount = $this->countQueries(function () use ($cabang, &$response): void {
            $response = $this->getJson(route('web.presensi.live-data', ['cabang_id' => $cabang->id]));
        });

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('summary.sudahDatang', 1)
            ->assertJsonPath('latestScan.guru_nama', $guru->nama);

        $this->assertLessThanOrEqual(5, $warmQueryCount, "Warm live data polling executed {$warmQueryCount} queries.");
    }

    public function test_cabang_context_is_cached_across_requests_and_invalidates_on_mutations(): void
    {
        CabangContextService::clearCache();

        $service = app(CabangContextService::class);
        $initialContext = $service->getContext(Request::create('/dashboard', 'GET', ['cabang_id' => 'cab-ponokawan']));
        $initialKas = (float) $initialContext['currentCabang']['kas_bersih'];

        $cachedQueries = $this->countQueries(function () use ($service): void {
            $service->getContext(Request::create('/siswa', 'GET', ['cabang_id' => 'cab-ponokawan']));
        });
        $this->assertSame(0, $cachedQueries);

        Transaksi::create([
            'cabang_id' => 'cab-ponokawan',
            'tipe' => 'masuk',
            'kategori' => 'Uji Cache',
            'nominal' => 250000,
            'keterangan' => 'Test invalidasi cache CabangContext',
            'tanggal' => now()->toDateString(),
        ]);

        $updatedContext = $service->getContext(Request::create('/dashboard', 'GET', ['cabang_id' => 'cab-ponokawan']));
        $this->assertSame($initialKas + 250000.0, (float) $updatedContext['currentCabang']['kas_bersih']);
    }

    public function test_tarif_spp_and_setting_cache_invalidate_on_update(): void
    {
        // Warm cache
        $initialRate = TarifSpp::getRate('SD', 1);
        $initialSetting = Setting::get('biaya_pendaftaran', '100000');

        // Cached reads should take 0 DB queries
        $cachedQueries = $this->countQueries(function (): void {
            TarifSpp::getRate('SD', 1);
            Setting::get('biaya_pendaftaran', '100000');
        });
        $this->assertSame(0, $cachedQueries);

        // Update via PengaturanController and verify immediate invalidation
        $this->post(route('web.pengaturan.tarif'), [
            'tarif' => ['SD' => 185000],
            'biaya_pendaftaran' => 125000,
        ])->assertRedirect();

        $this->assertSame(185000.0, TarifSpp::getRate('SD', 1));
        $this->assertSame('125000', Setting::get('biaya_pendaftaran'));
        $this->assertNotEquals($initialRate, 185000.0);
        $this->assertNotEquals($initialSetting, '125000');
    }

    public function test_bulk_monthly_spp_billing_is_fast_and_idempotent(): void
    {
        $cabang = Cabang::create([
            'kode' => 'BULK_SPP',
            'nama' => 'Cabang Bulk SPP',
            'alamat' => 'Alamat',
            'status' => 'aktif',
        ]);

        for ($i = 1; $i <= 25; $i++) {
            Siswa::create([
                'cabang_id' => $cabang->id,
                'nama' => "Siswa Bulk {$i}",
                'tanggal_lahir' => '2015-01-01',
                'alamat' => 'Alamat',
                'nama_ibu' => 'Ibu',
                'no_telp_ortu' => '081234567890',
                'jenjang' => 'SD',
                'kelas' => 4,
                'status' => 'aktif',
            ]);
        }

        // Warm TarifSpp cache
        TarifSpp::getRate('SD', 4);

        $service = app(SppService::class);
        $result1 = null;
        $queryCount = $this->countQueries(function () use ($service, $cabang, &$result1): void {
            $result1 = $service->generateMonthlyBilling(12, 2026, $cabang->id);
        });

        $this->assertSame(25, $result1['created']);
        $this->assertSame(0, $result1['skipped']);
        $this->assertLessThanOrEqual(5, $queryCount, "Bulk billing executed {$queryCount} queries for 25 students.");

        $result2 = $service->generateMonthlyBilling(12, 2026, $cabang->id);
        $this->assertSame(0, $result2['created']);
        $this->assertSame(25, $result2['skipped']);
    }
}
