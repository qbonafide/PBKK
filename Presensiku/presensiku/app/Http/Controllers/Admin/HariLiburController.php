<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\HariLiburRequest;
use App\Models\HariLibur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HariLiburController extends Controller
{
    public function index(Request $request): View
    {
        $valid = $request->validate(['tahun' => ['nullable', 'integer', 'min:2000', 'max:2100']]);
        $tahun = (int) ($valid['tahun'] ?? today()->year);

        return view('admin.master.hari-libur.index', [
            'hariLibur' => HariLibur::whereYear('tanggal', $tahun)->orderBy('tanggal')->paginate(20)->withQueryString(),
            'tahun' => $tahun,
            'daftarTahun' => range(today()->year - 1, today()->year + 1),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.hari-libur.form', ['hariLibur' => new HariLibur]);
    }

    public function store(HariLiburRequest $request): RedirectResponse
    {
        $libur = HariLibur::create($request->validated());

        return redirect()->route('admin.hari-libur.index', ['tahun' => $libur->tanggal->year])
            ->with('sukses', 'Hari libur ditambahkan');
    }

    public function edit(HariLibur $hariLibur): View
    {
        return view('admin.master.hari-libur.form', ['hariLibur' => $hariLibur]);
    }

    public function update(HariLiburRequest $request, HariLibur $hariLibur): RedirectResponse
    {
        $hariLibur->update($request->validated());

        return redirect()->route('admin.hari-libur.index', ['tahun' => $hariLibur->tanggal->year])
            ->with('sukses', 'Perubahan disimpan');
    }

    public function destroy(HariLibur $hariLibur): RedirectResponse
    {
        $tahun = $hariLibur->tanggal->year;
        $hariLibur->delete();

        return redirect()->route('admin.hari-libur.index', ['tahun' => $tahun])->with('sukses', 'Hari libur dihapus');
    }
}
