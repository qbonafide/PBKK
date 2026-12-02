<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Membatalkan booking yang melewati batas pembayaran & melepas stok (FR-034).
 * Jadwalkan tiap menit, contoh cron:  * * * * * php /path/tiketin/spark bookings:expire
 */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'Tiketin';
    protected $name        = 'bookings:expire';
    protected $description = 'Kedaluwarsakan booking pending yang melewati batas waktu pembayaran.';

    public function run(array $params): void
    {
        helper('auth');
        $n = (new BookingService())->expireOverdue();
        CLI::write("{$n} booking dikedaluwarsakan.", $n ? 'yellow' : 'green');
    }
}
