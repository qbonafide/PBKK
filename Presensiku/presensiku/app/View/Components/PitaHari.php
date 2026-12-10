<?php

namespace App\View\Components;

use App\Enums\StatusMasuk;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Shift;
use App\Support\Format;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Pita hari (DESIGN.md §5): satu hari = satu rel horizontal.
 * Posisi (left/width) dihitung dalam persen di server. Tanpa library chart.
 *
 * Rentang rel tetap 06.00–22.00 supaya semua baris sejajar
 * (diperlebar dari 20.00 agar shift Siang 12.00–21.00 muat).
 */
class PitaHari extends Component
{
    public const JAM_AWAL = 6;

    public const JAM_AKHIR = 22;

    /** @var array{left: float, width: float}|null */
    public ?array $jendela = null;

    /** @var array{left: float, width: float, kelas: string}|null */
    public ?array $kerja = null;

    public ?float $sekarang = null;

    public bool $pola = false;

    public string $label;

    /** @var list<array{jam: string, left: float}> */
    public array $label_sumbu = [];

    public function __construct(
        public ?Presensi $presensi = null,
        public ?Shift $shift = null,
        public ?PengajuanIzin $izin = null,
        public CarbonInterface|string|null $tanggal = null,
        public bool $ringkas = false,
        public bool $sumbu = false,
    ) {
        $tgl = Carbon::parse($tanggal ?? $presensi?->tanggal ?? today())->startOfDay();
        $hariIni = $tgl->isToday();

        if ($shift) {
            $this->jendela = $this->rentang($shift->masukPada($tgl), $shift->pulangPada($tgl));
        }

        if ($presensi) {
            $masuk = $presensi->jam_masuk;
            if ($presensi->jam_keluar) {
                $this->kerja = $this->rentang($masuk, $presensi->jam_keluar) + ['kelas' => ''];
            } elseif ($hariIni) {
                $this->kerja = $this->rentang($masuk, now()) + ['kelas' => 'pita__kerja--terbuka'];
            } else {
                // Tidak check out: bar memudar sampai jam pulang shift.
                $akhir = $shift ? $shift->pulangPada($tgl) : $masuk->copy()->addHours(4);
                $minimal = $masuk->copy()->addMinutes(30);
                if ($akhir->lt($minimal)) {
                    $akhir = $minimal;
                }
                $this->kerja = $this->rentang($masuk, $akhir) + ['kelas' => 'pita__kerja--tidak-checkout'];
            }
        } elseif ($izin) {
            $this->pola = true;
        }

        if ($hariIni) {
            $this->sekarang = $this->persen(now());
        }

        if ($sumbu) {
            foreach ([8, 12, 17] as $jam) {
                $this->label_sumbu[] = ['jam' => sprintf('%02d', $jam), 'left' => $this->persenJam($jam * 60)];
            }
        }

        $this->label = $this->susunLabel($presensi, $izin, $hariIni);
    }

    public function render(): View
    {
        return view('components.pita-hari');
    }

    /** @return array{left: float, width: float} */
    private function rentang(CarbonInterface $mulai, CarbonInterface $selesai): array
    {
        $a = $this->persen($mulai);
        $b = $this->persen($selesai);

        return ['left' => $a, 'width' => max(0.8, $b - $a)];
    }

    private function persen(CarbonInterface $waktu): float
    {
        return $this->persenJam($waktu->hour * 60 + $waktu->minute);
    }

    private function persenJam(int $menit): float
    {
        $awal = self::JAM_AWAL * 60;
        $total = (self::JAM_AKHIR - self::JAM_AWAL) * 60;

        return round(min(100, max(0, ($menit - $awal) / $total * 100)), 2);
    }

    private function susunLabel(?Presensi $p, ?PengajuanIzin $izin, bool $hariIni): string
    {
        if ($p) {
            $teks = 'Masuk '.Format::jam($p->jam_masuk);
            if ($p->status_masuk === StatusMasuk::Terlambat) {
                $teks .= ', terlambat '.$p->menit_terlambat.' menit';
            }
            if ($p->jam_keluar) {
                return $teks.', pulang '.Format::jam($p->jam_keluar);
            }

            return $teks.($hariIni ? ', masih bekerja' : ', tidak check out');
        }
        if ($izin) {
            return $izin->jenis->label();
        }

        return 'Belum ada presensi';
    }
}
