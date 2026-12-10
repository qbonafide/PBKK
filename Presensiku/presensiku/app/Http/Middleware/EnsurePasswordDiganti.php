<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Karyawan dengan password awal wajib menggantinya sebelum memakai aplikasi (PRD §4.4, P1).
 */
class EnsurePasswordDiganti
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->wajib_ganti_password && ! $request->routeIs('karyawan.profil*', 'logout')) {
            return redirect()->route('karyawan.profil')
                ->with('peringatan', 'Ganti password awal kamu dulu sebelum mulai memakai Presensiku.');
        }

        return $next($request);
    }
}
