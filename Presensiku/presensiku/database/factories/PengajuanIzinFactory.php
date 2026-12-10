<?php

namespace Database\Factories;

use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PengajuanIzin> */
class PengajuanIzinFactory extends Factory
{
    protected $model = PengajuanIzin::class;

    public function definition(): array
    {
        return [
            'karyawan_id' => Karyawan::factory(),
            'jenis' => JenisIzin::Izin,
            'tanggal_mulai' => today()->toDateString(),
            'tanggal_selesai' => today()->toDateString(),
            'jumlah_hari_kerja' => 1,
            'alasan' => 'Ada keperluan keluarga yang tidak bisa ditinggal.',
            'status' => StatusIzin::Menunggu,
        ];
    }
}
