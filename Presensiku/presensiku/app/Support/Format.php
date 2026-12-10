<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Satu-satunya tempat format waktu untuk tampilan (DESIGN.md §3).
 * Jangan memformat waktu manual di view.
 */
class Format
{
    /** 08.02 */
    public static function jam(?CarbonInterface $waktu, string $kosong = '–.–'): string
    {
        return $waktu ? $waktu->format('H.i') : $kosong;
    }

    /** "08:00:00" dari kolom TIME → 08.00 */
    public static function jamShift(?string $time): string
    {
        return $time ? str_replace(':', '.', substr($time, 0, 5)) : '–.–';
    }

    /** 08.02–17.11 (en dash, tanpa spasi). */
    public static function rentangJam(?CarbonInterface $mulai, ?CarbonInterface $selesai): string
    {
        return self::jam($mulai).'–'.($selesai ? self::jam($selesai) : '');
    }

    /** Kamis, 10 Desember 2026 */
    public static function tanggal(CarbonInterface|string|null $tanggal): string
    {
        return $tanggal ? self::carbon($tanggal)->translatedFormat('l, j F Y') : '';
    }

    /** 10 Desember 2026 */
    public static function tanggalTanpaHari(CarbonInterface|string|null $tanggal): string
    {
        return $tanggal ? self::carbon($tanggal)->translatedFormat('j F Y') : '';
    }

    /** 10 Des */
    public static function tanggalPendek(CarbonInterface|string|null $tanggal): string
    {
        return $tanggal ? self::carbon($tanggal)->translatedFormat('j M') : '';
    }

    /** Sen 7 */
    public static function hariPendek(CarbonInterface|string $tanggal): string
    {
        $c = self::carbon($tanggal);

        return mb_substr($c->translatedFormat('l'), 0, 3).' '.$c->day;
    }

    /** Desember 2026 */
    public static function bulan(CarbonInterface|string $tanggal): string
    {
        return self::carbon($tanggal)->translatedFormat('F Y');
    }

    /** 12–13 Des, 30 Des–2 Jan, atau 10 Des bila satu hari. */
    public static function rentangTanggal(CarbonInterface|string $mulai, CarbonInterface|string $selesai): string
    {
        $a = self::carbon($mulai);
        $b = self::carbon($selesai);

        if ($a->isSameDay($b)) {
            return self::tanggalPendek($a);
        }
        if ($a->isSameMonth($b)) {
            return $a->day.'–'.self::tanggalPendek($b);
        }

        return self::tanggalPendek($a).'–'.self::tanggalPendek($b);
    }

    /** 9 jam 9 menit */
    public static function durasi(?int $menit): string
    {
        if ($menit === null) {
            return '–';
        }
        $jam = intdiv($menit, 60);
        $sisa = $menit % 60;

        return match (true) {
            $jam === 0 => $sisa.' menit',
            $sisa === 0 => $jam.' jam',
            default => $jam.' jam '.$sisa.' menit',
        };
    }

    /** Waktu ringkas untuk catatan audit: 10 Des 2026, 08.02 */
    public static function waktuLengkap(?CarbonInterface $waktu): string
    {
        return $waktu ? $waktu->translatedFormat('j M Y').', '.$waktu->format('H.i') : '–';
    }

    private static function carbon(CarbonInterface|string $nilai): CarbonInterface
    {
        return $nilai instanceof CarbonInterface ? $nilai : Carbon::parse($nilai);
    }
}
