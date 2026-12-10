<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** Login dibatasi 5 percobaan per menit per email+IP. */
    public const MAKS_PERCOBAAN = 5;

    /** Batas per IP (lintas email), menahan percobaan banyak akun dari satu sumber. */
    public const MAKS_PERCOBAAN_IP = 20;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $kunci = 'login:'.Str::lower($request->string('email')).'|'.$request->ip();
        $kunciIp = 'login-ip:'.$request->ip();

        foreach ([$kunci => self::MAKS_PERCOBAAN, $kunciIp => self::MAKS_PERCOBAAN_IP] as $k => $maks) {
            if (RateLimiter::tooManyAttempts($k, $maks)) {
                throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($k)]),
                ]);
            }
        }

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('ingat'))) {
            RateLimiter::hit($kunci, 60);
            RateLimiter::hit($kunciIp, 60);
            // Format tetap "LOGIN_GAGAL ip=..." dibaca filter Fail2ban (deploy/fail2ban/).
            Log::channel('keamanan')->warning('LOGIN_GAGAL ip='.$request->ip());

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $user = Auth::user();
        if (! $user->aktif) {
            Auth::logout();
            RateLimiter::hit($kunci, 60);

            throw ValidationException::withMessages([
                'email' => 'Akun kamu sudah dinonaktifkan. Hubungi admin kalau ini keliru.',
            ]);
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('karyawan.beranda'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
