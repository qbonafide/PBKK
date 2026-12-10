<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Services\PresensiService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PresensiController extends Controller
{
    public function __construct(private PresensiService $presensi) {}

    public function checkIn(Request $request): RedirectResponse|JsonResponse
    {
        $p = $this->presensi->checkIn($request->user()->karyawan, $request->ip(), $request->userAgent());

        return $this->balas($request, 'Check in tercatat '.Format::jam($p->jam_masuk));
    }

    public function checkOut(Request $request): RedirectResponse|JsonResponse
    {
        $p = $this->presensi->checkOut($request->user()->karyawan, $request->ip());

        return $this->balas($request, 'Check out tercatat '.Format::jam($p->jam_keluar));
    }

    private function balas(Request $request, string $pesan): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan]);
        }

        return redirect()->route('karyawan.beranda')->with('sukses', $pesan)->with('tercetak', true);
    }
}
