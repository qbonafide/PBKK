<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Unduh lampiran izin dari disk privat; akses dicek PengajuanIzinPolicy. */
class LampiranController extends Controller
{
    public function __invoke(PengajuanIzin $pengajuan): StreamedResponse
    {
        $this->authorize('unduhLampiran', $pengajuan);

        abort_unless(Storage::disk('local')->exists($pengajuan->lampiran), 404, 'Berkas lampiran tidak ditemukan.');

        $ext = pathinfo($pengajuan->lampiran, PATHINFO_EXTENSION);

        return Storage::disk('local')->response(
            $pengajuan->lampiran,
            "lampiran-{$pengajuan->jenis->value}-{$pengajuan->id}.{$ext}",
            ['Content-Disposition' => 'inline'],
        );
    }
}
