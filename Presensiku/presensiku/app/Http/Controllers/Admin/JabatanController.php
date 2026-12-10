<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\JabatanRequest;
use App\Models\Jabatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(): View
    {
        return view('admin.master.jabatan.index', [
            'jabatan' => Jabatan::withCount('karyawan')->orderBy('nama')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.jabatan.form', ['jabatan' => new Jabatan]);
    }

    public function store(JabatanRequest $request): RedirectResponse
    {
        Jabatan::create($request->validated());

        return redirect()->route('admin.jabatan.index')->with('sukses', 'Jabatan ditambahkan');
    }

    public function edit(Jabatan $jabatan): View
    {
        return view('admin.master.jabatan.form', ['jabatan' => $jabatan]);
    }

    public function update(JabatanRequest $request, Jabatan $jabatan): RedirectResponse
    {
        $jabatan->update($request->validated());

        return redirect()->route('admin.jabatan.index')->with('sukses', 'Perubahan disimpan');
    }

    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        $dipakai = $jabatan->karyawan()->count();
        if ($dipakai > 0) {
            return back()->with('gagal', "Jabatan ini masih dipakai {$dipakai} karyawan. Ubah jabatan karyawan dulu sebelum menghapus.");
        }
        $jabatan->delete();

        return redirect()->route('admin.jabatan.index')->with('sukses', 'Jabatan dihapus');
    }
}
