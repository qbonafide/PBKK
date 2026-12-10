<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Services\RekapService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(Request $request, RekapService $rekap): View
    {
        $karyawan = $request->user()->karyawan->load('shift');

        $bulan = $this->bulanDipilih($request->query('bulan'));
        $awal = $bulan->copy()->startOfMonth();
        $akhir = $bulan->copy()->endOfMonth()->startOfDay();
        if ($akhir->gt(today())) {
            $akhir = today();
        }

        $hari = $awal->gt(today())
            ? collect()
            : $rekap->harian($karyawan, $awal, $akhir, hanyaHariKerja: true)->reverse()->values();

        $bergabung = $karyawan->tanggal_bergabung->copy()->startOfMonth();

        return view('karyawan.riwayat', [
            'karyawan' => $karyawan,
            'bulan' => $bulan,
            'hari' => $hari,
            'ringkasan' => $rekap->ringkasHarian($hari),
            'sebelumnya' => $bulan->copy()->subMonth()->gte($bergabung) ? $bulan->copy()->subMonth() : null,
            'berikutnya' => $bulan->copy()->addMonth()->lte(today()->startOfMonth()) ? $bulan->copy()->addMonth() : null,
        ]);
    }

    private function bulanDipilih(?string $nilai): Carbon
    {
        if ($nilai && preg_match('/^\d{4}-\d{2}$/', $nilai)) {
            $b = Carbon::createFromFormat('Y-m-d', $nilai.'-01')->startOfDay();
            if ($b->lte(today()->startOfMonth())) {
                return $b;
            }
        }

        return today()->startOfMonth();
    }
}
