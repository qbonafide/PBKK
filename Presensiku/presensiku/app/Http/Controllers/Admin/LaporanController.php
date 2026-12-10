<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Departemen;
use App\Services\KalenderKerja;
use App\Services\RekapService;
use App\Support\Format;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(private RekapService $rekap, private KalenderKerja $kalender) {}

    public function index(Request $request): View
    {
        return view('admin.laporan.index', $this->data($request) + [
            'departemen' => Departemen::orderBy('nama')->get(),
        ]);
    }

    public function pdf(Request $request): Response
    {
        $data = $this->data($request);

        return Pdf::loadView('admin.laporan.pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download($this->namaBerkas($data, 'pdf'));
    }

    public function cetak(Request $request): View
    {
        return view('admin.laporan.cetak', $this->data($request));
    }

    public function csv(Request $request): StreamedResponse
    {
        $data = $this->data($request);

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['NIP', 'Nama', 'Departemen', 'Hari kerja', 'Hadir', 'Terlambat (kali)', 'Terlambat (menit)', 'Pulang cepat', 'Izin', 'Sakit', 'Cuti', 'Alpa', 'Tidak check out'], ';');
            foreach ($data['rekap'] as $r) {
                fputcsv($out, [
                    $this->selCsv($r['karyawan']->nip),
                    $this->selCsv($r['karyawan']->user->name),
                    $this->selCsv($r['karyawan']->departemen->nama),
                    $r['hari_kerja'], $r['hadir'], $r['terlambat'], $r['menit_terlambat'], $r['pulang_cepat'],
                    $r['izin'], $r['sakit'], $r['cuti'], $r['alpa'], $r['tidak_checkout'],
                ], ';');
            }
            fclose($out);
        }, $this->namaBerkas($data, 'csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        $filter = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'departemen_id' => ['nullable', 'integer', 'exists:departemen,id'],
        ]);

        $bulan = isset($filter['bulan'])
            ? Carbon::createFromFormat('Y-m-d', $filter['bulan'].'-01')->startOfDay()
            : today()->startOfMonth();
        $departemen = isset($filter['departemen_id']) ? Departemen::find($filter['departemen_id']) : null;

        $rekap = $this->rekap->rekapBulanan($bulan->year, $bulan->month, $departemen?->id);

        $total = collect(['hadir', 'terlambat', 'menit_terlambat', 'pulang_cepat', 'izin', 'sakit', 'cuti', 'alpa', 'tidak_checkout'])
            ->mapWithKeys(fn ($k) => [$k => $rekap->sum($k)])
            ->all();

        return [
            'bulan' => $bulan,
            'filter' => ['bulan' => $bulan->format('Y-m'), 'departemen_id' => $departemen?->id],
            'departemenDipilih' => $departemen,
            'rekap' => $rekap,
            'total' => $total,
            'hariKerjaBulan' => $this->kalender->jumlahHariKerja($bulan, $bulan->copy()->endOfMonth()),
            'dicetak' => Format::waktuLengkap(now()),
        ];
    }

    /** @param array<string, mixed> $data */
    private function namaBerkas(array $data, string $ext): string
    {
        $dept = $data['departemenDipilih'] ? '-'.str($data['departemenDipilih']->kode)->lower() : '';

        return 'rekap-presensi-'.$data['bulan']->format('Y-m').$dept.'.'.$ext;
    }

    /** Cegah CSV/formula injection: teks yang diawali = + - @ tidak dibaca Excel sebagai rumus. */
    private function selCsv(?string $nilai): string
    {
        $nilai = (string) $nilai;

        return preg_match('/^[=+\-@\t\r]/', $nilai) ? "'".$nilai : $nilai;
    }
}
