<?php

namespace Database\Factories;

use App\Models\Jabatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Jabatan> */
class JabatanFactory extends Factory
{
    protected $model = Jabatan::class;

    public function definition(): array
    {
        return ['nama' => 'Staf '.fake()->unique()->numberBetween(1, 9999)];
    }
}
