<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\User;
use App\Services\GuruService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Ensure guest state for login tests
        Auth::logout();
    }

    public function test_login_page_renders_without_quick_login(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('SIMANLES');
        $response->assertSee('LKP Sang Siroju Lillah');
        $response->assertSee('Masuk Sekarang');
        $response->assertDontSee('Pilih Akun Cepat');
        $response->assertDontSee('setRole(');
        $response->assertDontSee('value="admin123"', false);
    }

    public function test_user_can_login_with_admin_credentials(): void
    {
        $response = $this->post('/login', [
            'identifier' => 'admin@lespintar.id',
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_all_seeded_gurus_can_login_via_email_nip_name_phone_and_alt_date(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $gurus = Guru::all();
        $this->assertGreaterThan(1, $gurus->count());

        foreach ($gurus as $guru) {
            $dobYmd = $guru->tanggal_lahir->format('Y-m-d');
            $dobDmy = $guru->tanggal_lahir->format('d-m-Y');
            $compactNip = str_replace('-', '', (string) $guru->no_pegawai);

            $identifiers = [
                $guru->email,
                (string) $guru->no_pegawai,
                $compactNip,
                $guru->nama,
                strtolower((string) preg_replace('/^Bu\s+/i', '', $guru->nama)),
                $guru->no_telp,
            ];

            foreach ($identifiers as $idx => $identifier) {
                Auth::logout();
                $password = $idx % 2 === 0 ? $dobYmd : $dobDmy;

                $response = $this->post('/login', [
                    'identifier' => $identifier,
                    'password' => $password,
                ]);

                $response->assertRedirect(route('jadwal.index'));
                $this->assertAuthenticatedAs($guru->user);
            }
        }
    }

    public function test_newly_created_guru_can_login_and_access_jadwal(): void
    {
        $guru = app(GuruService::class)->createGuru([
            'nama' => 'Bu Rina Novitasari',
            'email' => 'rina.novitasari@lespintar.id',
            'no_pegawai' => 'NIP-9901',
            'no_telp' => '081234567890',
            'tanggal_lahir' => '1993-08-17',
            'cabang_id' => 'cab-ponokawan',
            'kualifikasi' => ['SD', 'SMP'],
        ]);

        $response = $this->followingRedirects()->post('/login', [
            'identifier' => 'NIP-9901',
            'password' => '1993-08-17',
        ]);

        $response->assertStatus(200);
        $this->assertAuthenticatedAs($guru->user);
        $this->assertSame(route('jadwal.index'), url()->current());
    }

    public function test_unlinked_guru_record_auto_provisions_user_on_login(): void
    {
        $guru = Guru::create([
            'user_id' => null,
            'nama' => 'Bu Maya Lestari',
            'email' => 'maya.lestari@lespintar.id',
            'no_telp' => '081987654321',
            'no_pegawai' => 'NIP-9902',
            'tanggal_lahir' => '1994-11-20',
            'jenjang' => 'SD',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'identifier' => 'Bu Maya Lestari',
            'password' => '20/11/1994',
        ]);

        $response->assertRedirect(route('jadwal.index'));
        $this->assertAuthenticated();
        $guru->refresh();
        $this->assertNotNull($guru->user_id);
        $this->assertSame($guru->user_id, Auth::id());
    }

    public function test_guru_can_login_and_redirects_to_jadwal(): void
    {
        $response = $this->post('/login', [
            'identifier' => 'nip3101@lespintar.id',
            'password' => '1995-05-14',
        ]);

        $response->assertRedirect(route('jadwal.index'));
        $this->assertAuthenticated();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->from('/login')->post('/login', [
            'identifier' => 'admin@lespintar.id',
            'password' => 'wrongpassword',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_guru_login_ignores_admin_intended_url_and_avoids_403(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $response = $this->followingRedirects()->post('/login', [
            'identifier' => 'nip3101@lespintar.id',
            'password' => '1995-05-14',
        ]);

        $response->assertStatus(200);
        $this->assertAuthenticated();
        $this->assertSame(route('jadwal.index'), url()->current());
    }

    public function test_cabang_login_ignores_pusat_only_intended_url_and_avoids_403(): void
    {
        $this->get('/pengaturan')->assertRedirect('/login');

        $response = $this->followingRedirects()->post('/login', [
            'identifier' => 'cabang.ponokawan@lespintar.id',
            'password' => 'cabang123',
        ]);

        $response->assertStatus(200);
        $this->assertAuthenticated();
        $this->assertSame(route('admin.dashboard'), url()->current());
    }

    public function test_same_role_intended_url_is_preserved_after_login(): void
    {
        $this->get('/presensi/scan')->assertRedirect('/login');

        $response = $this->post('/login', [
            'identifier' => 'nip3101@lespintar.id',
            'password' => '1995-05-14',
        ]);

        $response->assertRedirect(url('/presensi/scan'));
        $this->assertAuthenticated();
    }

    public function test_authenticated_guru_visiting_login_redirects_to_jadwal_without_403(): void
    {
        $guru = User::where('role', 'guru')->firstOrFail();

        $response = $this->actingAs($guru)->followingRedirects()->get('/login');

        $response->assertStatus(200);
        $this->assertSame(route('jadwal.index'), url()->current());
    }
}
