<?php

namespace App\Enums;

enum StatusMasuk: string
{
    case TepatWaktu = 'tepat_waktu';
    case Terlambat = 'terlambat';

    public function label(): string
    {
        return match ($this) {
            self::TepatWaktu => 'Tepat waktu',
            self::Terlambat => 'Terlambat',
        };
    }
}
