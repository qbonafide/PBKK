<?php

namespace App\Models;

use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanIzin extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_izin';

    protected $fillable = [
        'karyawan_id',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_hari_kerja',
        'alasan',
        'lampiran',
        'status',
        'catatan_admin',
        'ditinjau_oleh',
        'ditinjau_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'ditinjau_pada' => 'datetime',
            'jenis' => JenisIzin::class,
            'status' => StatusIzin::class,
            'jumlah_hari_kerja' => 'integer',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }

    /** Pengajuan yang "memakan" tanggal: menunggu atau disetujui (I-2). */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', [StatusIzin::Menunggu, StatusIzin::Disetujui]);
    }

    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->where('status', StatusIzin::Disetujui);
    }

    /** Pengajuan yang beririsan dengan rentang tanggal. */
    public function scopeBeririsan(Builder $query, string $mulai, string $selesai): Builder
    {
        return $query->whereDate('tanggal_mulai', '<=', $selesai)
            ->whereDate('tanggal_selesai', '>=', $mulai);
    }

    public function mencakup(string $tanggal): bool
    {
        return $this->tanggal_mulai->toDateString() <= $tanggal
            && $this->tanggal_selesai->toDateString() >= $tanggal;
    }
}
