<?php

namespace Database\Factories;

use App\Models\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shift> */
class ShiftFactory extends Factory
{
    protected $model = Shift::class;

    /** Default: Reguler 08.00–17.00, toleransi 5 menit. */
    public function definition(): array
    {
        return [
            'nama' => 'Reguler '.fake()->unique()->numberBetween(1, 9999),
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '17:00:00',
            'toleransi_menit' => 5,
        ];
    }
}
