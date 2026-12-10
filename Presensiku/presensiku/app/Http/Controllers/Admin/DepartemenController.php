<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartemenRequest;
use App\Models\Departemen;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartemenController extends Controller
{
    public function index(): View
    {
        return view('admin.master.departemen.index', [
            'departemen' => Departemen::withCount('karyawan')->orderBy('nama')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.departemen.form', ['departemen' => new Departemen]);
    }

    public function store(DepartemenRequest $request): RedirectResponse
    {
        Departemen::create($request->validated());

        return redirect()->route('admin.departemen.index')->with('sukses', 'Departemen ditambahkan');
    }

    public function edit(Departemen $departemen): View
    {
        return view('admin.master.departemen.form', ['departemen' => $departemen]);
    }

    public function update(DepartemenRequest $request, Departemen $departemen): RedirectResponse
    {
        $departemen->update($request->validated());

        return redirect()->route('admin.departemen.index')->with('sukses', 'Perubahan disimpan');
    }

    /** Data yang masih dipakai tidak bisa dihapus. */
    public function destroy(Departemen $departemen): RedirectResponse
    {
        $dipakai = $departemen->karyawan()->count();
        if ($dipakai > 0) {
            return back()->with('gagal', "Departemen ini masih dipakai {$dipakai} karyawan. Pindahkan karyawan dulu sebelum menghapus.");
        }
        $departemen->delete();

        return redirect()->route('admin.departemen.index')->with('sukses', 'Departemen dihapus');
    }
}
