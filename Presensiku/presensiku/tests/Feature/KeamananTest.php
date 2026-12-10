<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** Pengamanan tambahan untuk hosting: header, rate limit per IP, sesi, CSV injection. */
class KeamananTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_keamanan_terpasang(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_halaman_login_tidak_menampilkan_akun_demo(): void
    {
        $this->get(route('login'))->assertDontSee('presensiku.test')->assertDontSee('Akun demo');
    }

    public function test_login_dibatasi_per_ip_lintas_email(): void
    {
        User::factory()->create(['email' => 'asli@presensiku.test']);

        foreach (range(1, 20) as $i) {
            $this->post(route('login.store'), ['email' => "tebak{$i}@presensiku.test", 'password' => 'salah']);
        }

        $this->post(route('login.store'), ['email' => 'asli@presensiku.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_reset_password_oleh_admin_mengeluarkan_sesi_karyawan(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        DB::table('sessions')->insert(['id' => 'sesi-lama', 'user_id' => $k->user->id, 'payload' => '', 'last_activity' => time()]);
        config(['session.driver' => 'database']);

        $this->actingAs($this->buatAdmin())->patch(route('admin.karyawan.reset-password', $k))->assertSessionHas('password_awal');

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama']);
    }

    public function test_csv_menetralkan_formula(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        $this->buatKaryawan(['tanggal_bergabung' => '2026-01-05'], user: ['name' => '=HYPERLINK("http://jahat")']);

        $csv = $this->actingAs($this->buatAdmin())->get(route('admin.laporan.csv', ['bulan' => '2026-12']))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_login_gagal_dicatat_untuk_fail2ban(): void
    {
        $log = \Mockery::mock();
        $log->shouldReceive('warning')->once()->with('LOGIN_GAGAL ip=127.0.0.1');
        Log::shouldReceive('channel')->with('keamanan')->andReturn($log);

        $this->post(route('login.store'), ['email' => 'siapa@presensiku.test', 'password' => 'salah']);
    }
}
