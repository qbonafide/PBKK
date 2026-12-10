<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIzinRequest;
use App\Models\PengajuanIzin;
use App\Services\IzinService;
use App\Services\KalenderKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IzinController extends Controller
{
    public function __construct(private IzinService $izin) {}

    public function index(Request $request): View
    {
        $karyawan = $request->user()->karyawan;
        $tahun = today()->year;

        return view('karyawan.izin.index', [
            'karyawan' => $karyawan,
            'pengajuan' => $karyawan->pengajuanIzin()->latest()->paginate(20),
            'jatah' => $karyawan->jatah_cuti,
            'sisa' => $this->izin->sisaCuti($karyawan, $tahun),
        ]);
    }

    public function create(Request $request, KalenderKerja $kalender): View
    {
        $karyawan = $request->user()->karyawan;
        $tahun = today()->year;

        // Daftar hari kerja (7 hari ke belakang s.d. 120 hari ke depan) untuk teks hidup
        // "3 hari kerja" di form. Sumbernya tetap KalenderKerja; server menghitung ulang saat simpan.
        $hariKerja = $kalender->hariKerjaAntara(today()->subDays(7), today()->addDays(120))
            ->map->toDateString()->values();

        return view('karyawan.izin.create', [
            'karyawan' => $karyawan,
            'sisa' => $this->izin->sisaCuti($karyawan, $tahun),
            'tersedia' => $this->izin->cutiTersedia($karyawan, $tahun),
            'hariKerja' => $hariKerja,
        ]);
    }

    public function store(StoreIzinRequest $request): RedirectResponse
    {
        $this->izin->ajukan(
            $request->user()->karyawan,
            $request->safe()->only(['jenis', 'tanggal_mulai', 'tanggal_selesai', 'alasan']),
            $request->file('lampiran'),
        );

        return redirect()->route('karyawan.izin.index')->with('sukses', 'Pengajuan terkirim');
    }

    public function batalkan(Request $request, PengajuanIzin $pengajuan): RedirectResponse
    {
        $this->authorize('batalkan', $pengajuan);
        $this->izin->batalkan($pengajuan);

        return redirect()->route('karyawan.izin.index')->with('sukses', 'Pengajuan dibatalkan');
    }
}
