<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusIzin;
use App\Http\Controllers\Controller;
use App\Models\PengajuanIzin;
use App\Services\RekapService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private RekapService $rekap) {}

    public function index(): View
    {
        return view('admin.dashboard', [
            'komposisi' => $this->rekap->komposisiHariIni(),
            'log' => $this->rekap->logHariIni(),
            'menunggu' => PengajuanIzin::with(['karyawan.user', 'karyawan.departemen'])
                ->where('status', StatusIzin::Menunggu)
                ->latest()
                ->limit(5)
                ->get(),
            'jumlahMenunggu' => PengajuanIzin::where('status', StatusIzin::Menunggu)->count(),
            'grafik' => $this->rekap->tingkatKehadiran(14),
        ]);
    }

    /** Polling 30 detik: potongan HTML log dan bar komposisi. */
    public function log(): JsonResponse
    {
        return response()->json([
            'log' => view('admin.partials.log-presensi', ['log' => $this->rekap->logHariIni()])->render(),
            'komposisi' => view('admin.partials.komposisi', ['komposisi' => $this->rekap->komposisiHariIni()])->render(),
            'diperbarui' => Format::jam(now()),
        ]);
    }
}
