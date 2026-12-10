<?php

namespace App\Services;

use App\Enums\StatusMasuk;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Shift;
use App\Support\Format;
use Illuminate\Support\Carbon;

/**
 * Ringkasan keadaan hari ini untuk beranda karyawan (DESIGN.md §6, "Status tombol utama").
 */
final readonly class KondisiHariIni
{
    public function __construct(
        public Carbon $sekarang,
        public Shift $shift,
        public ?Presensi $presensi,
        public ?string $libur,
        public ?PengajuanIzin $izin,
        public Carbon $jamBuka,
        public bool $terlaluPagi,
    ) {}

    /** belum | masuk | selesai | libur | izin */
    public function tahap(): string
    {
        return match (true) {
            $this->presensi?->jam_keluar !== null => 'selesai',
            $this->presensi !== null => 'masuk',
            $this->libur !== null => 'libur',
            $this->izin !== null => 'izin',
            default => 'belum',
        };
    }

    public function bisaCheckIn(): bool
    {
        return $this->tahap() === 'belum' && ! $this->terlaluPagi;
    }

    public function bisaCheckOut(): bool
    {
        return $this->tahap() === 'masuk';
    }

    /** Teks pendukung di bawah tombol. */
    public function keterangan(): string
    {
        $p = $this->presensi;

        return match ($this->tahap()) {
            'selesai' => 'Selesai untuk hari ini. '.Format::durasi($p->durasiMenit()).'.',
            'masuk' => 'Masuk '.Format::jam($p->jam_masuk).($p->status_masuk === StatusMasuk::Terlambat
                ? ', terlambat '.$p->menit_terlambat.' menit'
                : ', tepat waktu'),
            'libur' => 'Hari ini libur: '.$this->libur,
            'izin' => 'Kamu sedang '.mb_strtolower($this->izin->jenis->label()).' sampai '.Format::tanggalTanpaHari($this->izin->tanggal_selesai),
            default => $this->terlaluPagi
                ? 'Check in dibuka pukul '.Format::jam($this->jamBuka)
                : 'Jadwal '.$this->shift->nama.' '.Format::jamShift($this->shift->jam_masuk).'–'.Format::jamShift($this->shift->jam_pulang),
        };
    }
}
