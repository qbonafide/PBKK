<?php

namespace Database\Factories;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Karyawan> */
class KaryawanFactory extends Factory
{
    protected $model = Karyawan::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nip' => fake()->unique()->numerify('2026####'),
            'departemen_id' => Departemen::factory(),
            'jabatan_id' => Jabatan::factory(),
            'shift_id' => Shift::factory(),
            'no_hp' => fake()->numerify('08##########'),
            'tanggal_bergabung' => '2025-01-06',
            'jatah_cuti' => 12,
        ];
    }
}
