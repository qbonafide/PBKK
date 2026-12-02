<?php

/**
 * Helper tampilan TIKETIN: format rupiah, tanggal Indonesia, ikon, badge status, gambar.
 */

if (! function_exists('rupiah')) {
    function rupiah(int|float $amount): string
    {
        return $amount <= 0 ? 'Gratis' : 'Rp' . number_format($amount, 0, ',', '.');
    }
}

if (! function_exists('idr')) {
    /** Nominal uang tanpa label "Gratis" (untuk laporan/total). */
    function idr(int|float $amount): string
    {
        return 'Rp' . number_format($amount, 0, ',', '.');
    }
}

if (! function_exists('rupiah_short')) {
    /** Rp12,5 jt / Rp850 rb — untuk kartu statistik. */
    function rupiah_short(int|float $amount): string
    {
        if ($amount >= 1_000_000_000) {
            return 'Rp' . rtrim(rtrim(number_format($amount / 1_000_000_000, 1, ',', '.'), '0'), ',') . ' M';
        }
        if ($amount >= 1_000_000) {
            return 'Rp' . rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',') . ' jt';
        }
        if ($amount >= 1_000) {
            return 'Rp' . number_format($amount / 1_000, 0, ',', '.') . ' rb';
        }

        return idr($amount);
    }
}

if (! function_exists('tgl')) {
    /**
     * Format tanggal Indonesia.
     * $format: 'long' = Sabtu, 14 Februari 2027 | 'short' = 14 Feb 2027 | 'day' = Sab | 'dm' = 14 Feb
     */
    function tgl(string $date, string $format = 'short'): string
    {
        $ts     = strtotime($date);
        $hari   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan  = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $d      = (int) date('j', $ts);
        $m      = (int) date('n', $ts);
        $y      = date('Y', $ts);

        return match ($format) {
            'long'  => $hari[(int) date('w', $ts)] . ', ' . $d . ' ' . $bulan[$m] . ' ' . $y,
            'day'   => mb_substr($hari[(int) date('w', $ts)], 0, 3),
            'dm'    => $d . ' ' . mb_substr($bulan[$m], 0, 3),
            'month' => mb_strtoupper(mb_substr($bulan[$m], 0, 3)),
            'd'     => (string) $d,
            default => $d . ' ' . mb_substr($bulan[$m], 0, 3) . ' ' . $y,
        };
    }
}

if (! function_exists('icon')) {
    /** Ikon Lucide (dirender oleh lucide.min.js). */
    function icon(string $name, string $class = ''): string
    {
        return '<i data-lucide="' . esc($name, 'attr') . '"' . ($class !== '' ? ' class="' . esc($class, 'attr') . '"' : '') . ' aria-hidden="true"></i>';
    }
}

if (! function_exists('unsplash')) {
    /**
     * URL gambar poster dengan ukuran tertentu.
     * Menerima: URL Unsplash, path upload lokal (uploads/...), atau ID foto Unsplash.
     */
    function unsplash(?string $src, int $w = 800, int $h = 0): string
    {
        $src = (string) $src;
        if ($src === '') {
            return base_url('assets/img/poster-placeholder.svg');
        }
        if (str_starts_with($src, 'uploads/')) {
            return base_url($src);
        }
        if (! str_starts_with($src, 'http')) {
            $src = 'https://images.unsplash.com/photo-' . $src;
        }
        if (str_contains($src, 'images.unsplash.com')) {
            return strtok($src, '?') . '?auto=format&fit=crop&q=75&w=' . $w . ($h ? '&h=' . $h : '');
        }

        return $src;
    }
}

if (! function_exists('time_ago')) {
    function time_ago(string $datetime): string
    {
        $d = time() - strtotime($datetime);

        return match (true) {
            $d < 60        => 'Baru saja',
            $d < 3600      => floor($d / 60) . ' menit lalu',
            $d < 86400     => floor($d / 3600) . ' jam lalu',
            $d < 172800    => 'Kemarin',
            $d < 2592000   => floor($d / 86400) . ' hari lalu',
            default        => tgl($datetime),
        };
    }
}

if (! function_exists('jam')) {
    function jam(?string $datetime): string
    {
        return $datetime ? date('H:i', strtotime($datetime)) : '—';
    }
}

if (! function_exists('status_badge')) {
    /** Badge untuk status booking / pembayaran / tiket / acara / pengguna. */
    function status_badge(string $status): string
    {
        $map = [
            // booking & payment
            'pending'   => ['badge-amber', 'Menunggu Pembayaran'],
            'paid'      => ['badge-green', 'Lunas'],
            'failed'    => ['badge-red', 'Gagal'],
            'expired'   => ['badge-gray', 'Kedaluwarsa'],
            'cancelled' => ['badge-red', 'Dibatalkan'],
            'refunded'  => ['badge-teal', 'Dikembalikan'],
            // e-ticket
            'valid'     => ['badge-green', 'Valid'],
            'used'      => ['badge-blue', 'Sudah Digunakan'],
            // event
            'published' => ['badge-green', 'Dipublikasikan'],
            'draft'     => ['badge-gray', 'Draf'],
            'review'    => ['badge-amber', 'Menunggu Review'],
            'archived'  => ['badge-gray', 'Diarsipkan'],
            'soldout'   => ['badge-red', 'Habis'],
            // umum
            'active'    => ['badge-green', 'Aktif'],
            'inactive'  => ['badge-gray', 'Nonaktif'],
        ];
        [$cls, $label] = $map[$status] ?? ['badge-gray', ucfirst($status)];

        return '<span class="badge badge-dot ' . $cls . '">' . $label . '</span>';
    }
}

if (! function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));

        return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
    }
}

if (! function_exists('avatar')) {
    function avatar(string $name, string $size = 'size-9 text-xs'): string
    {
        $palette = ['bg-brand-100 text-brand-700', 'bg-sand-100 text-sand-700', 'bg-stone-200 text-stone-700', 'bg-emerald-100 text-emerald-700', 'bg-amber-100 text-amber-800', 'bg-teal-100 text-teal-700'];
        $cls     = $palette[crc32($name) % count($palette)];

        return '<span class="inline-flex shrink-0 items-center justify-center rounded-full font-semibold ' . $size . ' ' . $cls . '">' . esc(initials($name)) . '</span>';
    }
}

if (! function_exists('stock_percent')) {
    function stock_percent(array $tier): int
    {
        return $tier['quota'] > 0 ? (int) min(100, round(($tier['sold'] + $tier['reserved']) / $tier['quota'] * 100)) : 0;
    }
}
