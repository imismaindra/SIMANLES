<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Setting;
use App\Models\TarifSpp;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CabangContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PengaturanController extends Controller
{
    /**
     * Halaman Master Data, Tarif SPP & Kelola Cabang.
     */
    public function index(Request $request, CabangContextService $contextService): View
    {
        $context = $contextService->getContext($request);

        $cabangs = Cabang::withCount(['siswa' => fn ($q) => $q->where('status', 'aktif')])
            ->withCount('guru')
            ->get();

        $pimpinanByCabang = User::where('role', 'cabang')
            ->whereIn('cabang_id', $cabangs->pluck('id'))
            ->get(['id', 'cabang_id', 'email'])
            ->keyBy('cabang_id');

        $cabangs->each(function (Cabang $cb) use ($pimpinanByCabang): void {
            $cb->setAttribute('pimpinan_username', $pimpinanByCabang->get($cb->id)?->email ?? '');
        });

        $tarifSpps = TarifSpp::all();
        $biayaPendaftaran = (float) Setting::get('biaya_pendaftaran', '100000');
        $currentCabang = $context['currentCabang'];

        return view('admin.pengaturan.index', compact(
            'cabangs',
            'tarifSpps',
            'biayaPendaftaran',
            'currentCabang',
            'context'
        ));
    }

    /**
     * Perbarui Master Tarif SPP & Biaya Pendaftaran.
     */
    public function updateTarif(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tarif' => 'required|array',
            'tarif.*' => 'numeric|min:0',
            'biaya_pendaftaran' => 'required|numeric|min:0',
        ]);

        foreach ($validated['tarif'] as $jenjang => $nominal) {
            TarifSpp::where('jenjang', $jenjang)->update(['nominal' => $nominal]);
        }

        TarifSpp::clearCache();
        Setting::set('biaya_pendaftaran', (string) $validated['biaya_pendaftaran']);

        AuditService::log(
            'Update Tarif SPP & Pendaftaran',
            'Pimpinan Pusat memperbarui daftar nominal tarif SPP dan biaya pendaftaran (Rp '.number_format($validated['biaya_pendaftaran'], 0, ',', '.').').'
        );

        return back()->with('success', 'Master tarif SPP dan biaya pendaftaran berhasil diperbarui.');
    }

    /**
     * Tambah Cabang Baru.
     */
    public function storeCabang(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'kode' => 'required|string|max:20|unique:cabang,kode',
            'alamat' => 'nullable|string',
            'username' => 'required|string|max:100|regex:/^[a-zA-Z0-9._-]+$/|unique:users,email',
            'password' => 'required|string|min:6',
        ], [
            'username.required' => 'Username login pimpinan cabang wajib diisi.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung (tanpa spasi).',
            'username.unique' => 'Username tersebut sudah digunakan akun lain.',
            'password.required' => 'Password login wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $username = strtolower(trim($validated['username']));

        $cabang = DB::transaction(function () use ($validated, $username): Cabang {
            $cabang = Cabang::create([
                'id' => (string) Str::uuid(),
                'nama' => $validated['nama'],
                'kode' => strtoupper($validated['kode']),
                'alamat' => $validated['alamat'] ?? '',
                'status' => 'aktif',
            ]);

            User::create([
                'name' => 'Pimpinan '.$cabang->nama,
                'email' => $username,
                'password' => Hash::make($validated['password']),
                'role' => 'cabang',
                'cabang_id' => $cabang->id,
                'no_pegawai' => $cabang->kode,
                'is_active' => true,
            ]);

            return $cabang;
        });

        AuditService::log(
            'Tambah Cabang Baru',
            "Membuka cabang baru {$cabang->nama} (Kode: {$cabang->kode}) dengan username login {$username}."
        );

        return back()->with('success', "Cabang {$validated['nama']} berhasil ditambahkan. Login pimpinan cabang: {$username}");
    }

    /**
     * Perbarui data rincian cabang beserta username/password pimpinan cabang.
     */
    public function updateCabang(Request $request, string $id): RedirectResponse
    {
        $cabang = Cabang::findOrFail($id);
        $pimpinan = User::where('role', 'cabang')->where('cabang_id', $cabang->id)->first();

        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'alamat' => 'nullable|string',
            'status' => 'nullable|in:aktif,nonaktif',
            'pimpinan_username' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'email')->ignore($pimpinan?->id),
            ],
            'pimpinan_password' => 'nullable|string|min:6',
        ], [
            'pimpinan_username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung (tanpa spasi).',
            'pimpinan_username.unique' => 'Username tersebut sudah digunakan akun lain.',
            'pimpinan_password.min' => 'Password minimal 6 karakter.',
        ]);

        DB::transaction(function () use ($cabang, $pimpinan, $validated): void {
            $cabang->update([
                'nama' => $validated['nama'],
                'alamat' => $validated['alamat'] ?? $cabang->alamat,
                'status' => $validated['status'] ?? $cabang->status,
            ]);

            $newUsername = isset($validated['pimpinan_username']) ? strtolower(trim($validated['pimpinan_username'])) : '';
            $newPassword = $validated['pimpinan_password'] ?? '';

            if ($pimpinan) {
                $userUpdates = ['name' => 'Pimpinan '.$cabang->nama];
                if ($newUsername !== '') {
                    $userUpdates['email'] = $newUsername;
                }
                if ($newPassword !== '') {
                    $userUpdates['password'] = Hash::make($newPassword);
                }
                $pimpinan->update($userUpdates);
            } elseif ($newUsername !== '' && $newPassword !== '') {
                User::create([
                    'name' => 'Pimpinan '.$cabang->nama,
                    'email' => $newUsername,
                    'password' => Hash::make($newPassword),
                    'role' => 'cabang',
                    'cabang_id' => $cabang->id,
                    'is_active' => true,
                ]);
            }
        });

        AuditService::log(
            'Update Data Cabang',
            "Memperbarui data & akun cabang {$cabang->nama} (Status: {$cabang->status})."
        );

        return back()->with('success', "Data dan akun cabang {$cabang->nama} berhasil diperbarui.");
    }

    /**
     * Perbarui username dan password akun Admin Pusat yang sedang login.
     */
    public function updateAkunPusat(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => 'nullable|string|min:6',
        ], [
            'username.required' => 'Username Admin Pusat wajib diisi.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung (tanpa spasi).',
            'username.unique' => 'Username tersebut sudah digunakan akun lain.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $newUsername = strtolower(trim($validated['username']));
        $updates = ['email' => $newUsername];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $user->update($updates);

        AuditService::log(
            'Update Akun Pusat',
            "Memperbarui kredensial Admin Pusat (username: {$newUsername})."
        );

        return back()->with('success', "Akun Admin Pusat berhasil diperbarui (Username: {$newUsername}).");
    }

    /**
     * Toggle status aktif/nonaktif cabang.
     */
    public function toggleCabangStatus(string $id): RedirectResponse
    {
        $cabang = Cabang::findOrFail($id);
        $newStatus = $cabang->status === 'aktif' ? 'nonaktif' : 'aktif';

        DB::transaction(function () use ($cabang, $newStatus): void {
            $cabang->update(['status' => $newStatus]);
            User::where('role', 'cabang')
                ->where('cabang_id', $cabang->id)
                ->update(['is_active' => $newStatus === 'aktif']);
        });

        CabangContextService::clearCache();

        AuditService::log(
            'Ubah Status Cabang',
            "Mengubah status cabang {$cabang->nama} menjadi {$newStatus}."
        );

        return back()->with('success', "Status cabang {$cabang->nama} diubah menjadi {$newStatus}.");
    }

    /**
     * Hapus cabang (hanya jika belum memiliki data siswa, guru, atau transaksi).
     */
    public function destroyCabang(string $id): RedirectResponse
    {
        $cabang = Cabang::findOrFail($id);

        $hasData = DB::table('siswa')->where('cabang_id', $cabang->id)->exists()
            || DB::table('guru_cabang')->where('cabang_id', $cabang->id)->exists()
            || DB::table('transaksi')->where('cabang_id', $cabang->id)->exists()
            || DB::table('pembayaran_spp')->where('cabang_id', $cabang->id)->exists();

        if ($hasData) {
            return back()->with('error', "Cabang {$cabang->nama} tidak dapat dihapus karena masih memiliki data siswa, guru, atau transaksi. Gunakan tombol Nonaktifkan agar histori tetap aman.");
        }

        $namaCabang = $cabang->nama;

        DB::transaction(function () use ($cabang): void {
            DB::table('qr_token')->where('cabang_id', $cabang->id)->delete();
            DB::table('jadwal')->where('cabang_id', $cabang->id)->delete();
            DB::table('absensi')->where('cabang_id', $cabang->id)->delete();
            DB::table('catatan_belajar')->where('cabang_id', $cabang->id)->delete();
            User::where('role', 'cabang')->where('cabang_id', $cabang->id)->delete();
            $cabang->delete();
        });

        CabangContextService::clearCache();

        AuditService::log(
            'Hapus Cabang',
            "Menghapus cabang {$namaCabang} beserta akun pimpinan cabangnya."
        );

        return back()->with('success', "Cabang {$namaCabang} berhasil dihapus.");
    }
}
