<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Services\PresensiService;
use App\Services\RekapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(Request $request, PresensiService $presensi, RekapService $rekap): View
    {
        $karyawan = $request->user()->karyawan->load('shift');
        $kondisi = $presensi->kondisiHariIni($karyawan);

        $mingguIni = $rekap->harian(
            $karyawan,
            today()->startOfWeek(),
            today(),
            hanyaHariKerja: true,
        );

        return view('karyawan.beranda', [
            'karyawan' => $karyawan,
            'kondisi' => $kondisi,
            'mingguIni' => $mingguIni,
            'sapaan' => $this->sapaan(),
        ]);
    }

    private function sapaan(): string
    {
        $jam = now()->hour;

        return match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
