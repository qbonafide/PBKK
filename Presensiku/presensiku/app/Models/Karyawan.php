<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Karyawan extends Model
{
    use HasFactory;

    protected $table = 'karyawan';

    protected $fillable = [
        'user_id',
        'nip',
        'departemen_id',
        'jabatan_id',
        'shift_id',
        'no_hp',
        'tanggal_bergabung',
        'jatah_cuti',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bergabung' => 'date',
            'jatah_cuti' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class, 'departemen_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'karyawan_id');
    }

    public function pengajuanIzin(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'karyawan_id');
    }

    /** Karyawan dengan akun aktif. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereHas('user', fn (Builder $q) => $q->where('aktif', true));
    }

    public function getNamaAttribute(): string
    {
        return $this->user?->name ?? '';
    }
}
