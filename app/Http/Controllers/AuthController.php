<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RoleMiddleware;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AuditService;
use App\Services\GuruService;
use App\Services\SiswaService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    /**
     * Tampilkan formulir login.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return match (Auth::user()->role) {
                'guru' => redirect()->route('jadwal.index'),
                'ortu' => redirect()->route('ortu.dashboard'),
                default => redirect()->route('admin.dashboard'),
            };
        }

        return view('auth.login');
    }

    /**
     * Proses otentikasi login pengguna via Email, NIP / No Pegawai, Nama Guru, atau No. HP.
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => 'required|string',
            'password' => 'required|string',
        ], [
            'identifier.required' => 'Email, NIP, atau Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $identifier = trim($validated['identifier']);
        $password = trim($validated['password']);

        $candidates = $this->resolveCandidateUsers($identifier);
        $user = $candidates->first(fn (User $candidate): bool => $this->verifyPassword($candidate, $password));

        if (! $user) {
            throw ValidationException::withMessages([
                'identifier' => 'Email / NIP atau password yang Anda masukkan salah.',
            ]);
        }

        if (! $user->is_active || ($user->role === 'guru' && $user->resolveGuru()?->is_active === false)) {
            throw ValidationException::withMessages([
                'identifier' => 'Akun ini sedang dinonaktifkan. Silakan hubungi Administrator.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditService::log('Login Pengguna', "Pengguna {$user->name} ({$user->role}) berhasil masuk ke sistem.", $user);

        $redirectUrl = $this->resolvePostLoginUrl($request, $user);

        if ($user->role === 'guru') {
            return redirect($redirectUrl)->with('success', "Selamat datang, {$user->name}!");
        }

        return redirect($redirectUrl)->with('success', "Selamat datang di Sistem Informasi Manajemen Les, {$user->name}!");
    }

    /**
     * Kumpulkan kandidat akun pengguna berdasarkan email, NIP, nama guru, atau nomor HP.
     *
     * @return Collection<int, User>
     */
    private function resolveCandidateUsers(string $identifier): Collection
    {
        $normalized = strtolower($identifier);
        $compact = str_replace(['-', ' '], '', $normalized);
        $digits = preg_replace('/[^0-9]/', '', $identifier) ?? '';
        $guruService = app(GuruService::class);
        $candidates = collect();

        $pushUser = function (?User $u) use (&$candidates): void {
            if ($u && ! $candidates->contains('id', $u->id)) {
                $candidates->push($u);
            }
        };

        $isCaseInsensitiveDriver = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        // 1. Exact email / NIP match pada tabel users
        User::query()
            ->when(
                $isCaseInsensitiveDriver,
                fn ($q) => $q->where('email', $normalized)->orWhere('no_pegawai', $normalized),
                fn ($q) => $q->whereRaw('LOWER(email) = ?', [$normalized])->orWhereRaw('LOWER(no_pegawai) = ?', [$normalized])
            )
            ->get()
            ->each($pushUser);

        // 2. Exact email / NIP match pada tabel guru (auto-provision User bila belum tertaut)
        Guru::with('user')
            ->when(
                $isCaseInsensitiveDriver,
                fn ($q) => $q->where('email', $normalized)->orWhere('no_pegawai', $normalized),
                fn ($q) => $q->whereRaw('LOWER(email) = ?', [$normalized])->orWhereRaw('LOWER(no_pegawai) = ?', [$normalized])
            )
            ->get()
            ->each(fn (Guru $g) => $pushUser($g->user ?? $guruService->ensureGuruAccount($g)));

        // 3. NIP tanpa tanda hubung / spasi (mis. nip3102 -> NIP-3102)
        if ($candidates->isEmpty() && $compact !== '') {
            User::whereNotNull('no_pegawai')
                ->whereRaw("REPLACE(REPLACE(LOWER(no_pegawai), '-', ''), ' ', '') = ?", [$compact])
                ->get()
                ->each($pushUser);

            if ($candidates->isEmpty()) {
                Guru::with('user')
                    ->whereNotNull('no_pegawai')
                    ->whereRaw("REPLACE(REPLACE(LOWER(no_pegawai), '-', ''), ' ', '') = ?", [$compact])
                    ->get()
                    ->each(fn (Guru $g) => $pushUser($g->user ?? $guruService->ensureGuruAccount($g)));
            }
        }

        // 4. Local-part email untuk akun guru/user tanpa domain (mis. nip3102 -> nip3102@...)
        if ($candidates->isEmpty() && preg_match('/^[a-z0-9.+-]+$/', $normalized) === 1) {
            User::query()
                ->when(
                    $isCaseInsensitiveDriver,
                    fn ($q) => $q->where('email', 'like', $normalized.'@%'),
                    fn ($q) => $q->whereRaw('LOWER(email) LIKE ?', [$normalized.'@%'])
                )
                ->get()
                ->each($pushUser);
        }

        // 5. Nomor HP Guru
        if ($candidates->isEmpty() && $digits !== '' && ! str_contains($identifier, '@')) {
            Guru::with('user')
                ->where('no_telp', $identifier)
                ->orWhere('no_telp', $digits)
                ->get()
                ->each(fn (Guru $g) => $pushUser($g->user ?? $guruService->ensureGuruAccount($g)));
        }

        // 6. Nama Guru (mis. "Bu Nida", "Nida", "bu nida")
        if ($candidates->isEmpty()) {
            $nameVariants = array_values(array_unique([
                $normalized,
                'bu '.$normalized,
                'ibu '.$normalized,
                'pak '.$normalized,
                'bpk '.$normalized,
                'ustadz '.$normalized,
                'ustadzah '.$normalized,
            ]));

            User::where('role', 'guru')
                ->where(function ($q) use ($nameVariants, $compact) {
                    $q->whereIn(DB::raw('LOWER(name)'), $nameVariants)
                        ->orWhereRaw("REPLACE(LOWER(name), ' ', '') = ?", [$compact]);
                })
                ->get()
                ->each($pushUser);

            if ($candidates->isEmpty()) {
                Guru::with('user')
                    ->whereIn(DB::raw('LOWER(nama)'), $nameVariants)
                    ->orWhereRaw("REPLACE(LOWER(nama), ' ', '') = ?", [$compact])
                    ->get()
                    ->each(fn (Guru $g) => $pushUser($g->user ?? $guruService->ensureGuruAccount($g)));
            }
        }

        // 7. Login Orang Tua via No. HP Ortu (auto-provision akun jika belum ada)
        if ($candidates->isEmpty() && $digits !== '' && ! str_contains($identifier, '@')) {
            $siswaOrtu = Siswa::where('no_telp_ortu', $identifier)
                ->orWhere('no_telp_ortu', $digits)
                ->first();
            if ($siswaOrtu) {
                $pushUser(app(SiswaService::class)->ensureParentAccount($siswaOrtu));
            }
        }

        return $candidates;
    }

    /**
     * Verifikasi password pengguna termasuk format tanggal alternatif (DD-MM-YYYY, DD/MM/YYYY) untuk guru & ortu.
     */
    private function verifyPassword(User $user, string $password): bool
    {
        if (Hash::check($password, $user->password)) {
            return true;
        }

        if (! in_array($user->role, ['guru', 'ortu'], true)) {
            return false;
        }

        foreach (['d-m-Y', 'd/m/Y', 'Y/m/d', 'Ymd'] as $fmt) {
            try {
                $parsed = Carbon::createFromFormat('!'.$fmt, $password);
                if ($parsed && $parsed->format($fmt) === $password && Hash::check($parsed->format('Y-m-d'), $user->password)) {
                    return true;
                }
            } catch (Throwable) {
                // Abaikan format tanggal yang tidak cocok
            }
        }

        return false;
    }

    /**
     * Resolve URL tujuan setelah login agar url.intended lintas role tidak memicu 403.
     */
    private function resolvePostLoginUrl(Request $request, User $user): string
    {
        $defaultUrl = match ($user->role) {
            'guru' => route('jadwal.index'),
            'ortu' => route('ortu.dashboard'),
            default => route('admin.dashboard'),
        };

        $intendedUrl = $request->session()->pull('url.intended');
        if (! is_string($intendedUrl) || $intendedUrl === '') {
            return $defaultUrl;
        }

        $parsed = parse_url($intendedUrl);
        if ($parsed === false) {
            return $defaultUrl;
        }

        if (isset($parsed['host']) && strcasecmp($parsed['host'], $request->getHost()) !== 0) {
            return $defaultUrl;
        }

        $path = $parsed['path'] ?? '/';
        $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';

        try {
            $route = Route::getRoutes()->match(Request::create($path.$query, 'GET'));
        } catch (Throwable) {
            return $defaultUrl;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }

            $roleList = null;
            if (str_starts_with($middleware, 'role:')) {
                $roleList = substr($middleware, 5);
            } elseif (str_starts_with($middleware, RoleMiddleware::class.':')) {
                $roleList = substr($middleware, strlen(RoleMiddleware::class) + 1);
            }

            if ($roleList !== null) {
                $allowedRoles = explode(',', $roleList);
                if (! in_array($user->role, $allowedRoles, true)) {
                    return $defaultUrl;
                }
            }
        }

        return $intendedUrl;
    }

    /**
     * Proses keluar (logout).
     */
    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            AuditService::log('Logout Pengguna', "Pengguna {$user->name} keluar dari sistem.", $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
