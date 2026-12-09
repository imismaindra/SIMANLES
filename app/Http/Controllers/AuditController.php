<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\CabangContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AuditController extends Controller
{
    /**
     * Tampilkan halaman Audit Log & Keamanan Sistem.
     */
    public function index(Request $request, CabangContextService $contextService): View
    {
        $context = $contextService->getContext($request);

        $query = AuditLog::query()->latest();

        if ($request->filled('q')) {
            $search = $request->query('q');
            $query->where(function ($q) use ($search) {
                $q->whereLike('action', "%{$search}%")
                    ->orWhereLike('user_nama', "%{$search}%")
                    ->orWhereLike('details', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        $logs = $query->paginate(20)->withQueryString();

        $todayStart = Carbon::today()->toDateTimeString();
        $tomorrowStart = Carbon::tomorrow()->toDateTimeString();
        $logAgg = AuditLog::query()
            ->toBase()
            ->selectRaw(
                'COUNT(*) as total_logs, COALESCE(SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END), 0) as today_logs, COUNT(DISTINCT user_nama) as total_users_logged',
                [$todayStart, $tomorrowStart]
            )
            ->first();

        $totalLogs = (int) ($logAgg?->total_logs ?? 0);
        $todayLogs = (int) ($logAgg?->today_logs ?? 0);
        $totalUsersLogged = (int) ($logAgg?->total_users_logged ?? 0);

        $currentCabang = $context['currentCabang'];

        return view('admin.audit.index', compact(
            'logs',
            'totalLogs',
            'todayLogs',
            'totalUsersLogged',
            'currentCabang',
            'context'
        ));
    }
}
