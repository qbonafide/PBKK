<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShiftRequest;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        return view('admin.master.shift.index', [
            'shift' => Shift::withCount('karyawan')->orderBy('jam_masuk')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.shift.form', ['shift' => new Shift(['toleransi_menit' => 5])]);
    }

    public function store(ShiftRequest $request): RedirectResponse
    {
        Shift::create($request->validated());

        return redirect()->route('admin.shift.index')->with('sukses', 'Shift ditambahkan');
    }

    public function edit(Shift $shift): View
    {
        return view('admin.master.shift.form', ['shift' => $shift]);
    }

    /** Mengubah shift tidak mengubah status presensi lama (status tersimpan saat check in). */
    public function update(ShiftRequest $request, Shift $shift): RedirectResponse
    {
        $shift->update($request->validated());

        return redirect()->route('admin.shift.index')->with('sukses', 'Perubahan disimpan');
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        $dipakai = $shift->karyawan()->count();
        if ($dipakai > 0) {
            return back()->with('gagal', "Shift ini masih dipakai {$dipakai} karyawan. Pindahkan karyawan ke shift lain dulu sebelum menghapus.");
        }
        $shift->delete();

        return redirect()->route('admin.shift.index')->with('sukses', 'Shift dihapus');
    }
}
