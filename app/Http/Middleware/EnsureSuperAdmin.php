<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya super admin yang boleh lewat. Dipasang setelah middleware role:admin.
 * Peran dicek ke database (bukan hanya session) supaya perubahan peran langsung berlaku.
 */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $adalahSuperAdmin = DB::table('admin')
            ->where('id_admin', session('user_id'))
            ->where('peran', 'super_admin')
            ->exists();

        if (! $adalahSuperAdmin) {
            abort(403, 'Halaman ini hanya untuk super admin.');
        }

        return $next($request);
    }
}
