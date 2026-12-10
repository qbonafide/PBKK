<?php

namespace Tests\Feature;

use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Autentikasi, role, policy kepemilikan data (PRD §4.1, §7). */
class AksesRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Masuk');
    }

    public function test_login_admin_diarahkan_ke_panel_admin(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@presensiku.test']);

        $this->post(route('login.store'), ['email' => 'admin@presensiku.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_karyawan_diarahkan_ke_beranda(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan(user: ['email' => 'karyawan@presensiku.test']);

        $this->post(route('login.store'), ['email' => 'karyawan@presensiku.test', 'password' => 'password'])
            ->assertRedirect(route('karyawan.beranda'));
        $this->assertAuthenticatedAs($k->user);
    }

    public function test_password_salah_ditolak_dengan_pesan_indonesia(): void
    {
        User::factory()->create(['email' => 'a@presensiku.test']);

        $this->post(route('login.store'), ['email' => 'a@presensiku.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        User::factory()->nonaktif()->create(['email' => 'mati@presensiku.test']);

        $this->post(route('login.store'), ['email' => 'mati@presensiku.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun kamu sudah dinonaktifkan. Hubungi admin kalau ini keliru.']);
        $this->assertGuest();
    }

    public function test_akun_yang_dinonaktifkan_saat_login_langsung_dikeluarkan(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        $this->actingAs($k->user);
        $k->user->update(['aktif' => false]);

        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_dibatasi_lima_percobaan_per_menit(): void
    {
        User::factory()->create(['email' => 'b@presensiku.test']);

        foreach (range(1, 5) as $_) {
            $this->post(route('login.store'), ['email' => 'b@presensiku.test', 'password' => 'salah']);
        }

        $this->post(route('login.store'), ['email' => 'b@presensiku.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
    }

    public function test_logout(): void
    {
        $this->actingAs($this->buatAdmin())->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_karyawan_tidak_bisa_membuka_panel_admin(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->get('/admin')->assertRedirect(route('karyawan.beranda'));
        $this->actingAs($k->user)->get(route('admin.karyawan.index'))->assertRedirect(route('karyawan.beranda'));
        $this->actingAs($k->user)->post(route('admin.departemen.store'), ['kode' => 'X', 'nama' => 'X'])->assertForbidden();
    }

    public function test_admin_tidak_bisa_check_in(): void
    {
        $this->keKamis();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->post(route('karyawan.presensi.check-in'))->assertForbidden();
        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_karyawan_tidak_bisa_mengunduh_lampiran_orang_lain(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lampiran-izin/99/surat.pdf', 'isi');
        $this->keKamis();
        $pemilik = $this->buatKaryawan();
        $lain = $this->buatKaryawan();
        $p = PengajuanIzin::factory()->for($pemilik)->create(['lampiran' => 'lampiran-izin/99/surat.pdf']);

        $this->actingAs($lain->user)->get(route('lampiran.unduh', $p))->assertForbidden();
        $this->actingAs($pemilik->user)->get(route('lampiran.unduh', $p))->assertOk();
        $this->actingAs($this->buatAdmin())->get(route('lampiran.unduh', $p))->assertOk();
    }

    public function test_policy_presensi_hanya_untuk_pemilik_atau_admin(): void
    {
        $this->keKamis();
        $pemilik = $this->buatKaryawan();
        $lain = $this->buatKaryawan();
        $p = Presensi::factory()->for($pemilik)->create();

        $this->assertTrue($pemilik->user->can('view', $p));
        $this->assertFalse($lain->user->can('view', $p));
        $this->assertTrue($this->buatAdmin()->can('view', $p));
    }

    public function test_wajib_ganti_password_saat_login_pertama(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan(user: ['wajib_ganti_password' => true]);

        $this->actingAs($k->user)->get('/')->assertRedirect(route('karyawan.profil'));
        $this->actingAs($k->user)->get(route('karyawan.profil'))->assertOk()->assertSee('Ganti password awal kamu dulu');

        $this->actingAs($k->user)->put(route('karyawan.profil.password'), [
            'password_lama' => 'password',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($k->user->fresh()->wajib_ganti_password);
        $this->actingAs($k->user->fresh())->get('/')->assertOk();
    }

    public function test_ganti_password_butuh_password_lama_yang_benar(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->put(route('karyawan.profil.password'), [
            'password_lama' => 'keliru',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['password_lama' => 'Password saat ini salah.']);
    }

    public function test_karyawan_hanya_bisa_mengubah_nomor_hp(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan(['nip' => '20240001']);

        $this->actingAs($k->user)->patch(route('karyawan.profil.update'), ['no_hp' => '0812 3456 7890', 'nip' => '999'])
            ->assertSessionHas('sukses', 'Perubahan disimpan');

        $k->refresh();
        $this->assertSame('0812 3456 7890', $k->no_hp);
        $this->assertSame('20240001', $k->nip);
    }
}
