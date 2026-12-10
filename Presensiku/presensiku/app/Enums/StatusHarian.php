<?php

namespace App\Enums;

/**
 * Status tampilan satu hari untuk satu karyawan. Dihitung saat dibaca,
 * tidak disimpan (alpa dan tidak_checkout menurut CLAUDE.md).
 */
enum StatusHarian: string
{
    case TepatWaktu = 'tepat_waktu';
    case Terlambat = 'terlambat';
    case PulangCepat = 'pulang_cepat';
    case TidakCheckout = 'tidak_checkout';
    case SedangBekerja = 'sedang_bekerja';
    case Izin = 'izin';
    case Sakit = 'sakit';
    case Cuti = 'cuti';
    case Alpa = 'alpa';
    case BelumHadir = 'belum_hadir';
    case Libur = 'libur';

    public function label(): string
    {
        return match ($this) {
            self::TepatWaktu => 'Tepat waktu',
            self::Terlambat => 'Terlambat',
            self::PulangCepat => 'Pulang cepat',
            self::TidakCheckout => 'Tidak check out',
            self::SedangBekerja => 'Sedang bekerja',
            self::Izin => 'Izin',
            self::Sakit => 'Sakit',
            self::Cuti => 'Cuti',
            self::Alpa => 'Alpa',
            self::BelumHadir => 'Belum hadir',
            self::Libur => 'Libur',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::TepatWaktu => 'ok',
            self::Terlambat, self::PulangCepat => 'warn',
            self::TidakCheckout, self::Alpa => 'bad',
            self::Izin, self::Sakit, self::Cuti => 'leave',
            self::SedangBekerja => 'ok',
            self::BelumHadir, self::Libur => 'muted',
        };
    }
}
