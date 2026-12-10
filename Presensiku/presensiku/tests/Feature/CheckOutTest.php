<?php

namespace Tests\Feature;

use App\Enums\StatusHarian;
use App\Enums\StatusKeluar;
use App\Models\Presensi;
use App\Services\PresensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Aturan R-5, R-8, R-9 (PRD §4.2). */
class CheckOutTest extends TestCase
{
    use RefreshDatabase;

    private function sudahCheckIn(string $jam = '07:55:00')
    {
        $this->keKamis($jam);
        $k = $this->buatKaryawan();
        $this->actingAs($k->user)->post(route('karyawan.presensi.check-in'));

        return $k;
    }

    public function test_check_out_normal_setelah_jam_pulang(): void
    {
        $k = $this->sudahCheckIn();
        $this->travelTo('2026-12-10 17:11:05');

        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-out'))
            ->assertSessionHas('sukses', 'Check out tercatat 17.11');

        $p = Presensi::sole();
        $this->assertSame('17:11:05', $p->jam_keluar->format('H:i:s'));
        $this->assertSame(StatusKeluar::Normal, $p->status_keluar);
        $this->assertSame(556, $p->durasiMenit());

        $this->actingAs($k->user)->get(route('karyawan.beranda'))
            ->assertSee('Selesai untuk hari ini. 9 jam 16 menit.')
            ->assertDontSee('>Check out</button>', false);
    }

    /** R-5: pulang cepat. */
    public function test_r5_check_out_sebelum_jam_pulang_tercatat_pulang_cepat(): void
    {
        $k = $this->sudahCheckIn();
        $this->travelTo('2026-12-10 16:30:00');

        $this->actingAs($k->user)->post(route('karyawan.presensi.check-out'));

        $this->assertSame(StatusKeluar::PulangCepat, Presensi::sole()->status_keluar);
    }

    /** R-5: harus sudah check in di hari yang sama. */
    public function test_r5_check_out_tanpa_check_in_ditolak(): void
    {
        $this->keKamis('17:00:00');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-out'))
            ->assertSessionHasErrors(['presensi' => 'Kamu belum check in hari ini.']);
    }

    public function test_r5_check_in_kemarin_tidak_bisa_di_check_out_hari_ini(): void
    {
        $k = $this->sudahCheckIn();
        $this->travelTo('2026-12-11 08:00:00');

        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-out'))
            ->assertSessionHasErrors(['presensi' => 'Kamu belum check in hari ini.']);
        $this->assertNull(Presensi::sole()->jam_keluar);
    }

    /** R-9: check out dua kali tidak menimpa jam pertama. */
    public function test_r9_check_out_kedua_ditolak(): void
    {
        $k = $this->sudahCheckIn();
        $this->travelTo('2026-12-10 17:02:00');
        $this->actingAs($k->user)->post(route('karyawan.presensi.check-out'));

        $this->travelTo('2026-12-10 17:30:00');
        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-out'))
            ->assertSessionHasErrors(['presensi' => 'Kamu sudah check out hari ini pukul 17.02.']);

        $this->assertSame('17:02', Presensi::sole()->jam_keluar->format('H:i'));
    }

    /** R-8: lupa check out dianggap tidak_checkout setelah tanggal berganti (dihitung, tidak disimpan). */
    public function test_r8_tanpa_jam_keluar_setelah_tanggal_berganti_dianggap_tidak_checkout(): void
    {
        $k = $this->sudahCheckIn();
        $p = Presensi::sole();
        $layanan = app(PresensiService::class);

        $this->assertSame(StatusHarian::SedangBekerja, $layanan->statusHarian($p, null, $p->tanggal, true));
        $this->assertFalse($p->tidakCheckout());

        $this->travelTo('2026-12-11 07:00:00');
        $p->refresh();
        $this->assertTrue($p->tidakCheckout());
        $this->assertSame(StatusHarian::TidakCheckout, $layanan->statusHarian($p, null, Carbon::parse('2026-12-10'), true));
        $this->assertDatabaseMissing('presensi', ['status_keluar' => 'tidak_checkout']);

        $this->actingAs($k->user)->get(route('karyawan.riwayat'))->assertSee('Tidak check out');
    }
}
