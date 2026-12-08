<?php

namespace App\Http\Controllers;

use App\Models\CatatanBelajar;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Siswa;
use App\Services\AuditService;
use App\Services\CabangContextService;
use App\Services\JadwalService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class JadwalController extends Controller
{
    /**
     * Halaman Jadwal Mengajar & Deteksi Bentrok Lintas Cabang.
     */
    public function index(Request $request, CabangContextService $contextService): View
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];
        $user = Auth::user();
        $isGuru = $user?->role === 'guru';
        $loggedGuru = $isGuru ? $user?->resolveGuru() : null;

        $assignedStudents = ($isGuru && $loggedGuru)
            ? Siswa::where('guru_id', $loggedGuru->id)->where('status', 'aktif')->orderBy('nama', 'asc')->get()
            : collect();

        $query = Jadwal::with([
            'guru.siswa' => fn ($q) => $q->where('status', 'aktif')->orderBy('nama', 'asc'),
            'guru.guruJenjang',
            'guru.user:id,foto,no_pegawai,email',
            'siswa',
            'cabang',
        ]);

        if ($isGuru && $loggedGuru) {
            $query->where('guru_id', $loggedGuru->id);
        } else {
            if ($request->filled('cabang_id')) {
                $query->where('cabang_id', $request->query('cabang_id'));
            } elseif ($context['viewRole'] !== 'pusat') {
                $query->where('cabang_id', $cabangId);
            }

            if ($request->filled('guru_id')) {
                $query->where('guru_id', $request->query('guru_id'));
            }
        }

        $allJadwal = $query->orderBy('jam_mulai', 'asc')->get();

        // Satu entri representasi per guru (karena jadwal mengajar harian sama setiap hari)
        $jadwalPerGuru = $allJadwal->unique('guru_id')->values();

        // Jika guru login belum memiliki record di tabel jadwal, buat jadwal default agar siswa dan sesi langsung terdeteksi
        if ($isGuru && $loggedGuru && $jadwalPerGuru->isEmpty()) {
            $cabangIdForGuru = $loggedGuru->cabang->first()?->id ?? $cabangId;
            $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
            foreach ($hariList as $hari) {
                Jadwal::firstOrCreate([
                    'guru_id' => $loggedGuru->id,
                    'cabang_id' => $cabangIdForGuru,
                    'hari' => $hari,
                ], [
                    'jam_mulai' => '13:00:00',
                    'jam_selesai' => '14:30:00',
                ]);
            }
            $allJadwal = Jadwal::with([
                'guru.siswa' => fn ($q) => $q->where('status', 'aktif')->orderBy('nama', 'asc'),
                'guru.guruJenjang',
                'guru.user:id,foto,no_pegawai,email',
                'siswa',
                'cabang',
            ])
                ->where('guru_id', $loggedGuru->id)
                ->orderBy('jam_mulai', 'asc')
                ->get();
            $jadwalPerGuru = $allJadwal->unique('guru_id')->values();
        }

        // Daftar Guru & Siswa untuk form tambah jadwal & alokasi siswa
        $daftarGuru = Guru::with(['siswa' => fn ($q) => $q->where('status', 'aktif'), 'guruJenjang'])
            ->where('is_active', true)
            ->whereHas('cabang', fn ($q) => $q->where('cabang.id', $cabangId))
            ->orderBy('nama', 'asc')
            ->get();

        if (! $isGuru) {
            $jadwalPerGuru = $jadwalPerGuru->sortBy(function ($j): string {
                $count = $j->guru ? $j->guru->siswa->count() : 0;

                return sprintf('%d-%02d-%s', $count >= 6 ? 1 : 0, $count, strtolower($j->guru->nama ?? ''));
            })->values();
        }

        $unassignedStudents = ! $isGuru
            ? Siswa::where('cabang_id', $cabangId)
                ->where('status', 'aktif')
                ->whereNull('guru_id')
                ->orderBy('jenjang', 'asc')
                ->orderBy('nama', 'asc')
                ->get()
            : collect();

        $daftarSiswa = Siswa::query()
            ->select(['id', 'cabang_id', 'nama', 'jenjang', 'kelas', 'guru_id', 'status'])
            ->where('cabang_id', $cabangId)
            ->where('status', 'aktif')
            ->orderBy('nama', 'asc')
            ->get();

        $totalGuruTerjadwal = $isGuru ? 1 : $jadwalPerGuru->count();
        $totalSiswaTerjadwal = $isGuru
            ? $assignedStudents->count()
            : $jadwalPerGuru->sum(fn ($j) => $j->guru ? $j->guru->siswa->where('status', 'aktif')->count() : ($j->siswa ? 1 : 0));
        $currentCabang = $context['currentCabang'];

        $today = now()->toDateString();
        $tomorrow = now()->copy()->addDay()->toDateString();
        $todayNotes = ($isGuru && $loggedGuru)
            ? CatatanBelajar::where('guru_id', $loggedGuru->id)
                ->where('tanggal', '>=', $today)
                ->where('tanggal', '<', $tomorrow)
                ->get()
                ->keyBy('siswa_id')
            : collect();

        return view('admin.jadwal.index', compact(
            'jadwalPerGuru',
            'daftarGuru',
            'daftarSiswa',
            'totalGuruTerjadwal',
            'totalSiswaTerjadwal',
            'currentCabang',
            'context',
            'isGuru',
            'loggedGuru',
            'assignedStudents',
            'unassignedStudents',
            'todayNotes'
        ));
    }

    /**
     * Buat jadwal baru dengan validasi bentrok lintas cabang.
     */
    public function store(Request $request, JadwalService $service): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'guru_id' => 'required|string|exists:guru,id',
            'siswa_id' => 'nullable|string|exists:siswa,id',
            'cabang_id' => 'required|string|exists:cabang,id',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
        ]);

        try {
            $jadwal = $service->createJadwal($validated);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Jadwal berhasil ditambahkan tanpa bentrok.',
                    'data' => $jadwal,
                ], 201);
            }

            return back()->with('success', 'Jadwal mengajar berhasil ditambahkan.');
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * Update jadwal.
     */
    public function update(Request $request, string $id, JadwalService $service): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'guru_id' => 'sometimes|string|exists:guru,id',
            'siswa_id' => 'nullable|string|exists:siswa,id',
            'cabang_id' => 'sometimes|string|exists:cabang,id',
            'hari' => 'sometimes|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'sometimes|date_format:H:i',
            'jam_selesai' => 'sometimes|date_format:H:i',
        ]);

        try {
            $jadwal = $service->updateJadwal($id, $validated);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Jadwal berhasil diperbarui.',
                    'data' => $jadwal,
                ]);
            }

            return back()->with('success', 'Jadwal berhasil diperbarui.');
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * Hapus jadwal.
     */
    public function destroy(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $jadwal = Jadwal::findOrFail($id);
        $this->assertCabangAccess($jadwal->cabang_id);
        $jadwal->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Jadwal berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    /**
     * Simpan atau perbarui catatan belajar harian siswa oleh guru.
     */
    public function storeCatatan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'siswa_id' => 'required|string|exists:siswa,id',
            'materi' => 'nullable|string|max:150',
            'capaian' => 'required|in:sangat_baik,baik,cukup,perlu_pendampingan,sakit,izin,tidak_masuk',
            'catatan' => 'required|string|max:1000',
        ], [
            'catatan.required' => 'Catatan perkembangan belajar siswa wajib diisi.',
        ]);

        $user = Auth::user();
        $siswa = Siswa::findOrFail($validated['siswa_id']);

        if ($user?->role === 'guru') {
            $guru = $user->resolveGuru();
            if (! $guru) {
                abort(403, 'Profil guru tidak ditemukan.');
            }

            if ($siswa->guru_id !== $guru->id) {
                abort(403, 'Anda tidak ditugaskan sebagai pembimbing siswa ini.');
            }
        } else {
            $guru = $siswa->guru_id ? Guru::findOrFail($siswa->guru_id) : null;
            if (! $guru) {
                return back()->withErrors(['catatan' => 'Siswa belum memiliki guru pembimbing.']);
            }
        }

        CatatanBelajar::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'guru_id' => $guru->id,
                'tanggal' => now()->toDateString(),
            ],
            [
                'cabang_id' => $siswa->cabang_id,
                'materi' => $validated['materi'] ?? null,
                'capaian' => $validated['capaian'],
                'catatan' => trim($validated['catatan']),
            ]
        );

        AuditService::log(
            'Catatan Belajar Harian',
            "Guru {$guru->nama} mengisi catatan belajar harian untuk {$siswa->nama}."
        );

        return back()->with('success', "Catatan belajar {$siswa->nama} hari ini berhasil disimpan.");
    }
}
