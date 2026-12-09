<?php

namespace App\Http\Controllers;

use App\Exports\TemplateExcelExport;
use App\Imports\SiswaImport;
use App\Models\Cabang;
use App\Models\Guru;
use App\Models\Setting;
use App\Models\Siswa;
use App\Services\AuditService;
use App\Services\CabangContextService;
use App\Services\SiswaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SiswaController extends Controller
{
    /**
     * Halaman Data & Manajemen Siswa.
     */
    public function index(Request $request, CabangContextService $contextService): View
    {
        $context = $contextService->getContext($request);
        $cabangId = $context['cabangId'];

        $query = Siswa::with(['guru:id,nama', 'cabang:id,nama,kode']);

        // Filter Cabang
        if ($request->filled('cabang_id')) {
            $query->where('cabang_id', $request->query('cabang_id'));
        } elseif ($context['viewRole'] !== 'pusat') {
            $query->where('cabang_id', $cabangId);
        }

        // Filter Pencarian
        if ($request->filled('q')) {
            $search = $request->query('q');
            $query->where(function ($q) use ($search) {
                $q->whereLike('nama', "%{$search}%")
                    ->orWhereLike('nama_ibu', "%{$search}%")
                    ->orWhereLike('no_telp_ortu', "%{$search}%");
            });
        }

        // Filter Jenjang
        if ($request->filled('jenjang')) {
            $query->where('jenjang', $request->query('jenjang'));
        }

        // Filter Status
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        // Filter Guru
        if ($request->filled('guru_filter')) {
            if ($request->query('guru_filter') === 'unassigned') {
                $query->whereNull('guru_id');
            } elseif ($request->query('guru_filter') === 'assigned') {
                $query->whereNotNull('guru_id');
            }
        }

        $siswaList = $query->orderBy('nama', 'asc')->paginate(15)->withQueryString();

        // Rekapitulasi Statistik (1 query agregat)
        $baseStatQuery = Siswa::query();
        if ($request->filled('cabang_id')) {
            $baseStatQuery->where('cabang_id', $request->query('cabang_id'));
        } elseif ($context['viewRole'] !== 'pusat') {
            $baseStatQuery->where('cabang_id', $cabangId);
        }

        $statAgg = $baseStatQuery->toBase()->selectRaw("
            COUNT(*) as total_siswa,
            COALESCE(SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END), 0) as total_aktif,
            COALESCE(SUM(CASE WHEN status = 'aktif' AND guru_id IS NULL THEN 1 ELSE 0 END), 0) as total_belum_ada_guru,
            COALESCE(SUM(CASE WHEN status = 'cuti' THEN 1 ELSE 0 END), 0) as total_cuti,
            COALESCE(SUM(CASE WHEN status = 'keluar' THEN 1 ELSE 0 END), 0) as total_keluar,
            COALESCE(SUM(CASE WHEN status = 'aktif' AND jenjang = 'TK' THEN 1 ELSE 0 END), 0) as count_tk,
            COALESCE(SUM(CASE WHEN status = 'aktif' AND jenjang = 'SD' THEN 1 ELSE 0 END), 0) as count_sd,
            COALESCE(SUM(CASE WHEN status = 'aktif' AND jenjang = 'SMP' THEN 1 ELSE 0 END), 0) as count_smp,
            COALESCE(SUM(CASE WHEN status = 'aktif' AND jenjang = 'SMA_SMK' THEN 1 ELSE 0 END), 0) as count_sma
        ")->first();

        $totalSiswa = (int) ($statAgg?->total_siswa ?? 0);
        $totalAktif = (int) ($statAgg?->total_aktif ?? 0);
        $totalBelumAdaGuru = (int) ($statAgg?->total_belum_ada_guru ?? 0);
        $totalCuti = (int) ($statAgg?->total_cuti ?? 0);
        $totalKeluar = (int) ($statAgg?->total_keluar ?? 0);
        $countTk = (int) ($statAgg?->count_tk ?? 0);
        $countSd = (int) ($statAgg?->count_sd ?? 0);
        $countSmp = (int) ($statAgg?->count_smp ?? 0);
        $countSma = (int) ($statAgg?->count_sma ?? 0);

        // Daftar Guru Cabang untuk dropdown penugasan / form
        $daftarGuru = Guru::select(['id', 'nama', 'jenjang', 'tipe_guru'])
            ->withCount(['siswa' => fn ($q) => $q->where('status', 'aktif')])
            ->forCabang($cabangId)
            ->orderBy('nama')
            ->get();

        $biayaPendaftaranBaku = (float) Setting::get('biaya_pendaftaran', '100000');
        $currentCabang = $context['currentCabang'];

        return view('admin.siswa.index', compact(
            'siswaList',
            'totalSiswa',
            'totalAktif',
            'totalBelumAdaGuru',
            'totalCuti',
            'totalKeluar',
            'countTk',
            'countSd',
            'countSmp',
            'countSma',
            'daftarGuru',
            'biayaPendaftaranBaku',
            'currentCabang',
            'context'
        ));
    }

    /**
     * Daftarkan siswa baru.
     */
    public function store(Request $request, SiswaService $service): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'cabang_id' => 'nullable|string|exists:cabang,id',
            'nama' => 'required|string|max:150',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'alamat' => 'nullable|string',
            'nama_ibu' => 'nullable|string|max:150',
            'no_telp_ortu' => 'nullable|string|max:30',
            'jenjang' => 'nullable|in:TK,SD,SMP,SMA_SMK',
            'kelas' => 'required|integer|min:0|max:12',
            'diskon' => 'nullable|numeric|min:0',
            'guru_id' => 'nullable|string|exists:guru,id',
        ]);

        $siswa = $service->daftar($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Siswa berhasil didaftarkan.',
                'data' => $siswa,
            ], 201);
        }

        return back()->with('success', "Siswa {$siswa->nama} berhasil didaftarkan.");
    }

    /**
     * Perbarui status siswa (aktif, cuti, keluar).
     */
    public function updateStatus(Request $request, string $id, SiswaService $service): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:aktif,cuti,keluar',
        ]);

        $siswa = $service->updateStatus($id, $validated['status']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Status siswa berhasil diubah menjadi {$siswa->status}.",
                'data' => $siswa,
            ]);
        }

        return back()->with('success', "Status siswa {$siswa->nama} diubah menjadi {$siswa->status}.");
    }

    /**
     * Kenaikan kelas massal akhir tahun ajaran.
     */
    public function kenaikanKelas(Request $request, SiswaService $service): JsonResponse|RedirectResponse
    {
        $cabangId = $request->input('cabang_id');
        $result = $service->kenaikanKelasMassal($cabangId);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Kenaikan kelas selesai: {$result['promoted']} naik kelas, {$result['graduated']} lulus.",
                'data' => $result,
            ]);
        }

        return back()->with('success', "Kenaikan kelas massal berhasil ({$result['promoted']} siswa naik, {$result['graduated']} lulus).");
    }

    /**
     * Perbarui profil rincian data siswa.
     */
    public function update(Request $request, string $id, SiswaService $service): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'jenjang' => 'nullable|in:TK,SD,SMP,SMA_SMK',
            'kelas' => 'required|integer|min:0|max:12',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'alamat' => 'nullable|string',
            'nama_ibu' => 'nullable|string|max:255',
            'no_telp_ortu' => 'nullable|string|max:30',
        ]);

        $siswa = $service->updateProfile($id, $validated);

        AuditService::log(
            'Update Profil Siswa',
            "Memperbarui profil siswa {$siswa->nama} (Kelas {$siswa->kelas} {$siswa->jenjang})."
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Profil siswa {$siswa->nama} berhasil diperbarui.",
                'data' => $siswa,
            ]);
        }

        return back()->with('success', "Profil siswa {$siswa->nama} berhasil diperbarui.");
    }

    /**
     * Import data siswa secara massal via Excel (.xlsx / .csv).
     */
    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'cabang_id' => 'required|string|exists:cabang,id',
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV.',
            'cabang_id.required' => 'Cabang tujuan wajib dipilih.',
        ]);

        $cabangId = $request->input('cabang_id');
        $import = new SiswaImport($cabangId);

        try {
            Excel::import($import, $request->file('file'));

            return back()->with('success', "Import selesai: {$import->importedCount} data siswa berhasil dimasukkan.");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses file Excel: '.$e->getMessage());
        }
    }

    /**
     * Soft delete siswa.
     */
    public function destroy(Request $request, string $id, SiswaService $service): JsonResponse|RedirectResponse
    {
        $siswa = Siswa::findOrFail($id);
        $this->assertCabangAccess($siswa->cabang_id);
        $nama = $siswa->nama;

        $service->softDelete($id);

        AuditService::log(
            'Hapus Siswa',
            "Menghapus data siswa {$nama} (soft delete)."
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data siswa berhasil dihapus (soft delete).',
            ]);
        }

        return back()->with('success', 'Data siswa berhasil dihapus.');
    }

    /**
     * Unduh template Excel (.xlsx) untuk import data siswa.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new TemplateExcelExport(
                ['nama', 'kelas', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'nama_ibu', 'no_telp_ortu'],
                [['Budi Santoso', 4, 'Sidoarjo', '2016-05-10', 'Jl. Melati No. 5, Sidoarjo', 'Ibu Siti Aminah', '081234567890']]
            ),
            'template-import-siswa.xlsx'
        );
    }
}
