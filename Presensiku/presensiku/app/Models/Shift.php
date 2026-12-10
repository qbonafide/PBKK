<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Shift extends Model
{
    use HasFactory;

    protected $table = 'shift';

    protected $fillable = ['nama', 'jam_masuk', 'jam_pulang', 'toleransi_menit'];

    protected function casts(): array
    {
        return [
            'toleransi_menit' => 'integer',
        ];
    }

    public function karyawan(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'shift_id');
    }

    /** Jam masuk shift pada tanggal tertentu. */
    public function masukPada(CarbonInterface $tanggal): Carbon
    {
        return Carbon::parse($tanggal->toDateString().' '.$this->jam_masuk);
    }

    /** Jam pulang shift pada tanggal tertentu. */
    public function pulangPada(CarbonInterface $tanggal): Carbon
    {
        return Carbon::parse($tanggal->toDateString().' '.$this->jam_pulang);
    }
}
