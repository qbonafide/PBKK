<?php

namespace App\Services;

use App\Enums\StatusHarian;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Illuminate\Support\Carbon;

/** Satu hari dalam riwayat seorang karyawan. */
final readonly class HariKaryawan
{
    public function __construct(
        public Carbon $tanggal,
        public bool $hariKerja,
        public ?string $libur,
        public ?Presensi $presensi,
        public ?PengajuanIzin $izin,
        public StatusHarian $status,
    ) {}

    public function hariIni(): bool
    {
        return $this->tanggal->isToday();
    }
}
