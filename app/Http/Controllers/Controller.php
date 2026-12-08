<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Memastikan pengguna berwenang mengakses data pada cabang target (mencegah IDOR lintas cabang).
     */
    protected function assertCabangAccess(?string $targetCabangId): void
    {
        $user = Auth::user();

        if (! $user || $user->role !== 'cabang' || ! $user->cabang_id || ! $targetCabangId) {
            return;
        }

        if ($user->cabang_id !== $targetCabangId) {
            abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk mengakses data cabang lain.');
        }
    }
}
