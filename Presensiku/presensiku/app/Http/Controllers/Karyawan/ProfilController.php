<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfilRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function show(Request $request): View
    {
        return view('karyawan.profil', [
            'user' => $request->user(),
            'karyawan' => $request->user()->karyawan->load(['departemen', 'jabatan', 'shift']),
        ]);
    }

    /** Hanya nomor HP yang boleh diubah karyawan. */
    public function update(UpdateProfilRequest $request): RedirectResponse
    {
        $request->user()->karyawan->update(['no_hp' => $request->validated('no_hp')]);

        return back()->with('sukses', 'Perubahan disimpan');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
            'wajib_ganti_password' => false,
        ]);
        $request->session()->regenerate();
        $request->user()->keluarkanSesi(kecuali: $request->session()->getId());

        return redirect()->route('karyawan.profil')->with('sukses', 'Password diganti');
    }
}
