<?php

namespace App\Enums;

enum StatusKeluar: string
{
    case Normal = 'normal';
    case PulangCepat = 'pulang_cepat';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::PulangCepat => 'Pulang cepat',
        };
    }
}
