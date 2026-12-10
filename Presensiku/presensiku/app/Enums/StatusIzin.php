<?php

namespace App\Enums;

enum StatusIzin: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** I-5: status final tidak bisa diubah lagi. */
    public function final(): bool
    {
        return $this !== self::Menunggu;
    }

    /** Varian warna badge (lihat DESIGN.md §2). */
    public function tone(): string
    {
        return match ($this) {
            self::Menunggu => 'warn',
            self::Disetujui => 'ok',
            self::Ditolak => 'bad',
            self::Dibatalkan => 'muted',
        };
    }
}
