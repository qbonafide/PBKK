<?php

namespace App\Models;

use App\Enums\StatusKeluar;
use App\Enums\StatusMasuk;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presensi extends Model
{
    use HasFactory;

    protected $table = 'presensi';

    protected $fillable = [
        'karyawan_id',
        'tanggal',
        'jam_masuk',
        'jam_keluar',
        'status_masuk',
        'menit_terlambat',
        'status_keluar',
        'ip_masuk',
        'ip_keluar',
        'user_agent',
        'lat_masuk',
        'lng_masuk',
        'dikoreksi_oleh',
        'alasan_koreksi',
        'dikoreksi_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jam_masuk' => 'datetime',
            'jam_keluar' => 'datetime',
            'dikoreksi_pada' => 'datetime',
            'status_masuk' => StatusMasuk::class,
            'status_keluar' => StatusKeluar::class,
            'menit_terlambat' => 'integer',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function korektor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikoreksi_oleh');
    }

    /** R-8: setelah tanggal berganti, baris tanpa jam_keluar dianggap tidak check out. */
    public function tidakCheckout(): bool
    {
        return $this->jam_keluar === null && $this->tanggal->lt(today());
    }

    /** Durasi kerja dalam menit, null bila belum check out. */
    public function durasiMenit(): ?int
    {
        if ($this->jam_keluar === null) {
            return null;
        }

        return (int) $this->jam_masuk->diffInMinutes($this->jam_keluar);
    }
}
