<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memisahkan area web presensi (karyawan) dan panel admin.
 * Pemakaian: ->middleware('role:admin').
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user || $user->role->value !== $role) {
            if ($user && $request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'karyawan.beranda');
            }
            abort(403, 'Halaman ini bukan untuk akun kamu.');
        }

        return $next($request);
    }
}
