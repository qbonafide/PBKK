<?php

namespace Tests;

use App\Models\Karyawan;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** Karyawan dengan shift Reguler 08.00–17.00, toleransi 5 menit. */
    protected function buatKaryawan(array $atribut = [], array $shift = [], array $user = []): Karyawan
    {
        return Karyawan::factory()
            ->for(User::factory()->state($user))
            ->for(Shift::factory()->state($shift))
            ->create($atribut)
            ->load(['user', 'shift']);
    }

    protected function buatAdmin(): User
    {
        return User::factory()->admin()->create();
    }

    /** Hari kerja tetap untuk tes: Kamis, 10 Desember 2026. */
    protected function keKamis(string $jam = '08:00:00'): void
    {
        $this->travelTo("2026-12-10 {$jam}");
    }
}
