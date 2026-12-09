<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Cabang;
use App\Models\Guru;
use App\Models\Setting;
use App\Models\Siswa;
use App\Models\TarifSpp;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\CabangContextService;
use App\Services\GuruService;
use App\Services\PresensiService;
use App\Services\SppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function test_presensi_riwayat_aggregates_via_sql_with_bounded_queries(): void
    {
        $cabang = Cabang::create([
            'kode' => 'RIWAYAT_OPT',
            'nama' => 'Cabang Riwayat Opt',
            'alamat' => 'Alamat',
            'status' => 'aktif',
        ]);

        $guruReguler = Guru::create([
            'nama' => 'Guru Reguler Opt',
            'email' => 'reguler.opt@example.com',
            'no_telp' => '081234500001',
            'no_pegawai' => 'NIP-9001',
            'jenjang' => 'SD',
            'tipe_guru' => 'reguler',
            'is_active' => true,
        ]);

        $guruPrivate = Guru::create([
            'nama' => 'Guru Private Opt',
            'email' => 'private.opt@example.com',
            'no_telp' => '081234500002',
            'no_pegawai' => 'NIP-9002',
            'jenjang' => 'SMP',
            'tipe_guru' => 'private',
            'is_active' => true,
        ]);

        DB::table('guru_cabang')->insert([
            ['guru_id' => $guruReguler->id, 'cabang_id' => $cabang->id],
            ['guru_id' => $guruPrivate->id, 'cabang_id' => $cabang->id],
        ]);

        $d1 = Carbon::create(2026, 12, 1);
        $d2 = Carbon::create(2026, 12, 2);
        $d3 = Carbon::create(2026, 12, 3);
        $d4 = Carbon::create(2026, 12, 4);

        Absensi::create([
            'guru_id' => $guruReguler->id,
            'cabang_id' => $cabang->id,
            'tanggal' => $d1->toDateString(),
            'jam_datang' => $d1->copy()->setTime(17, 55, 0),
            'jam_pulang' => $d1->copy()->setTime(20, 5, 0),
            'status' => 'hadir',
            'metode' => 'qr',
        ]);

        Absensi::create([
            'guru_id' => $guruReguler->id,
            'cabang_id' => $cabang->id,
            'tanggal' => $d2->toDateString(),
            'jam_datang' => $d2->copy()->setTime(18, 10, 0),
            'jam_pulang' => $d2->copy()->setTime(19, 50, 0),
            'status' => 'hadir',
            'metode' => 'qr',
        ]);

        Absensi::create([
            'guru_id' => $guruPrivate->id,
            'cabang_id' => $cabang->id,
            'tanggal' => $d3->toDateString(),
            'jam_datang' => $d3->copy()->setTime(14, 0, 0),
            'jam_pulang' => $d3->copy()->setTime(15, 30, 0),
            'status' => 'hadir',
            'metode' => 'private_gps',
            'lokasi_mulai' => '-7.4,112.6',
        ]);

        Absensi::create([
            'guru_id' => $guruPrivate->id,
            'cabang_id' => $cabang->id,
            'tanggal' => $d4->toDateString(),
            'jam_datang' => $d4->copy()->setTime(18, 30, 0),
            'jam_pulang' => $d4->copy()->setTime(19, 0, 0),
            'status' => 'hadir',
            'metode' => 'manual',
            'is_manual_override' => true,
            'status_validasi' => 'valid',
        ]);

        $response = null;
        $queryCount = $this->countQueries(function () use ($cabang, &$response): void {
            $response = $this->get(route('presensi.riwayat', ['cabang_id' => $cabang->id]));
        });

        $response->assertOk()
            ->assertViewHas('totalHadir', 4)
            ->assertViewHas('totalSelesai', 4)
            ->assertViewHas('avgDurasi', 88);

        $rekap = $response->viewData('rekapBulananGuru');
        $this->assertCount(1, $rekap);
        $this->assertSame(3, $rekap[0]['total_valid']);
        $this->assertSame(1, $rekap[0]['total_tidak_valid']);
        $this->assertSame(4, $rekap[0]['total_semua']);
        $this->assertLessThanOrEqual(12, $queryCount, "Presensi riwayat executed {$queryCount} queries.");
    }

    public function test_non_guru_user_foto_url_executes_zero_queries(): void
    {
        $admin = User::where('role', 'pusat')->firstOrFail();

        $queryCount = $this->countQueries(function () use ($admin): void {
            $this->assertNull($admin->resolveGuru());
            $this->assertNull($admin->foto_url);
        });

        $this->assertSame(0, $queryCount);
    }

    public function test_guru_controller_reset_password_and_destroy_work(): void
    {
        $guru = app(GuruService::class)->createGuru([
            'nama' => 'Guru Uji Auth Import',
            'email' => 'guru.auth.import@example.com',
            'tanggal_lahir' => '1994-03-10',
            'cabang_id' => 'cab-ponokawan',
            'kualifikasi' => ['SD'],
        ]);

        $user = $guru->user()->firstOrFail();
        $user->update(['password' => Hash::make('custom-secret')]);

        $this->post(route('web.guru.reset-password', $guru->id))
            ->assertRedirect();

        $this->assertTrue(Hash::check('1994-03-10', $user->fresh()->password));

        $this->delete(route('web.guru.destroy', $guru->id))
            ->assertRedirect();

        $this->assertFalse((bool) $guru->fresh()->is_active);
    }
}
