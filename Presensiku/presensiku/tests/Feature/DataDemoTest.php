<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Perintah `presensiku:data-demo` untuk server. */
class DataDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_mengisi_data_demo_dengan_admin_yang_ada_dan_password_pilihan(): void
    {
        $this->keKamis();
        $admin = $this->buatAdmin();

        $this->artisan('presensiku:data-demo')
            ->expectsQuestion('Password untuk semua akun karyawan demo (min. 10 karakter, huruf dan angka)', 'Demo2026rahasia')
            ->expectsQuestion('Ulangi password', 'Demo2026rahasia')
            ->assertSuccessful();

        $this->assertSame(12, Karyawan::count());
        $this->assertGreaterThan(0, Presensi::count());
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame($admin->id, User::where('role', 'admin')->value('id'));

        $rani = User::where('email', 'karyawan@presensiku.test')->sole();
        $this->assertTrue(Hash::check('Demo2026rahasia', $rani->password));
        $this->assertFalse(Hash::check('password', $rani->password));
    }

    public function test_menolak_password_lemah_dan_database_yang_sudah_berisi(): void
    {
        $this->keKamis();
        $this->buatAdmin();

        $this->artisan('presensiku:data-demo')
            ->expectsQuestion('Password untuk semua akun karyawan demo (min. 10 karakter, huruf dan angka)', 'password')
            ->expectsQuestion('Ulangi password', 'password')
            ->assertFailed();
        $this->assertSame(0, Karyawan::count());

        $this->buatKaryawan();
        $this->artisan('presensiku:data-demo')->assertFailed();
    }

    public function test_seeder_biasa_tetap_menolak_produksi(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
        $this->assertSame(0, Karyawan::count());
    }
}
