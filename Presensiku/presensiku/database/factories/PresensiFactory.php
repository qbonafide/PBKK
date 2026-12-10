<?php

namespace Database\Factories;

use App\Enums\StatusMasuk;
use App\Models\Karyawan;
use App\Models\Presensi;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<Presensi> */
class PresensiFactory extends Factory
{
    protected $model = Presensi::class;

    public function definition(): array
    {
        return [
            'karyawan_id' => Karyawan::factory(),
            'tanggal' => today()->toDateString(),
            // Jam masuk selalu di tanggal yang sama dengan kolom tanggal.
            'jam_masuk' => fn (array $a) => Carbon::parse($a['tanggal'])->toDateString().' 07:55:00',
            'status_masuk' => StatusMasuk::TepatWaktu,
            'menit_terlambat' => 0,
        ];
    }
}
