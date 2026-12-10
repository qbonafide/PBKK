<?php

namespace Tests\Feature;

use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Enums\StatusMasuk;
use App\Models\HariLibur;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aturan R-1 sampai R-4, R-6, R-7, R-9, R-10 (PRD §4.2). */
class CheckInTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_in_tepat_waktu_tercatat_dengan_jam_server(): void
    {
        $this->keKamis('08:03:20');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-in'))
            ->assertRedirect(route('karyawan.beranda'))
            ->assertSessionHas('sukses', 'Check in tercatat 08.03');

        $p = Presensi::sole();
        $this->assertSame('2026-12-10', $p->tanggal->toDateString());
        $this->assertSame('2026-12-10 08:03:20', $p->jam_masuk->toDateTimeString());
        $this->assertSame(StatusMasuk::TepatWaktu, $p->status_masuk);
        $this->assertSame(0, $p->menit_terlambat);
    }

    public function test_masih_dalam_toleransi_dianggap_tepat_waktu(): void
    {
        $this->keKamis('08:05:00');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->post(route('karyawan.presensi.check-in'));

        $this->assertSame(StatusMasuk::TepatWaktu, Presensi::sole()->status_masuk);
    }

    /** R-4 dan skenario demo: 08.12 dengan toleransi 5 menit = terlambat 7 menit. */
    public function test_r4_lewat_toleransi_tercatat_terlambat_beserta_menitnya(): void
    {
        $this->keKamis('08:12:40');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->post(route('karyawan.presensi.check-in'));

        $p = Presensi::sole();
        $this->assertSame(StatusMasuk::Terlambat, $p->status_masuk);
        $this->assertSame(7, $p->menit_terlambat);

        $this->actingAs($k->user)->get(route('karyawan.beranda'))->assertSee('Masuk 08.12, terlambat 7 menit');
    }

    /** R-2: jam dari request diabaikan. */
    public function test_r2_jam_dari_klien_diabaikan(): void
    {
        $this->keKamis('08:30:00');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->post(route('karyawan.presensi.check-in'), [
            'jam_masuk' => '2026-12-10 07:00:00',
            'waktu' => '07:00',
        ]);

        $p = Presensi::sole();
        $this->assertSame('08:30:00', $p->jam_masuk->format('H:i:s'));
        $this->assertSame(StatusMasuk::Terlambat, $p->status_masuk);
    }

    /** R-3: dibuka 2 jam sebelum jam masuk shift. */
    public function test_r3_check_in_sebelum_jendela_dibuka_ditolak(): void
    {
        $this->keKamis('05:59:59');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->from(route('karyawan.beranda'))
            ->post(route('karyawan.presensi.check-in'))
            ->assertRedirect(route('karyawan.beranda'))
            ->assertSessionHasErrors(['presensi' => 'Check in dibuka pukul 06.00.']);

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_r3_check_in_tepat_saat_jendela_dibuka_diterima(): void
    {
        $this->keKamis('06:00:00');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->post(route('karyawan.presensi.check-in'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('presensi', 1);
    }

    public function test_r3_jendela_mengikuti_shift_karyawan(): void
    {
        $this->keKamis('09:30:00');
        $k = $this->buatKaryawan(shift: ['jam_masuk' => '12:00', 'jam_pulang' => '21:00']);

        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-in'))
            ->assertSessionHasErrors(['presensi' => 'Check in dibuka pukul 10.00.']);
    }

    /** R-1: satu baris per karyawan per tanggal. */
    public function test_r1_check_in_kedua_di_hari_yang_sama_ditolak(): void
    {
        $this->keKamis('08:02:00');
        $k = $this->buatKaryawan();
        $this->actingAs($k->user)->post(route('karyawan.presensi.check-in'));

        $this->travelTo('2026-12-10 08:10:00');
        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-in'))
            ->assertSessionHasErrors(['presensi' => 'Kamu sudah check in hari ini pukul 08.02.']);

        $this->assertDatabaseCount('presensi', 1);
    }

    /** R-9: unique index (karyawan_id, tanggal) jadi pengaman terakhir. */
    public function test_r9_unique_index_menolak_baris_ganda(): void
    {
        $this->keKamis('08:00:00');
        $k = $this->buatKaryawan();
        Presensi::factory()->for($k)->create(['tanggal' => '2026-12-10']);

        $this->expectException(UniqueConstraintViolationException::class);
        Presensi::factory()->for($k)->create(['tanggal' => '2026-12-10']);
    }

    /** R-7: Sabtu/Minggu. */
    public function test_r7_akhir_pekan_tidak_bisa_check_in_dan_tombol_tidak_tampil(): void
    {
        $this->travelTo('2026-12-12 08:00:00'); // Sabtu
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->get(route('karyawan.beranda'))
            ->assertOk()
            ->assertSee('Hari ini libur: Sabtu')
            ->assertDontSee('>Check in</button>', false);

        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-in'))
            ->assertSessionHasErrors('presensi');
        $this->assertDatabaseCount('presensi', 0);
    }

    /** R-7: tanggal di tabel hari_libur. */
    public function test_r7_hari_libur_nasional_tidak_bisa_check_in(): void
    {
        $this->travelTo('2026-12-25 08:00:00'); // Jumat
        HariLibur::create(['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya Natal']);
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->get(route('karyawan.beranda'))->assertSee('Hari ini libur: Hari Raya Natal');
        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-in'))
            ->assertSessionHasErrors(['presensi' => 'Hari ini libur (Hari Raya Natal). Check in tidak dibuka.']);
    }

    /** R-6: izin/sakit/cuti disetujui. */
    public function test_r6_tidak_bisa_check_in_saat_cuti_disetujui(): void
    {
        $this->keKamis('08:00:00');
        $k = $this->buatKaryawan();
        PengajuanIzin::factory()->for($k)->create([
            'jenis' => JenisIzin::Cuti,
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2026-12-11',
            'jumlah_hari_kerja' => 3,
            'status' => StatusIzin::Disetujui,
        ]);

        $this->actingAs($k->user)->get(route('karyawan.beranda'))->assertSee('Kamu sedang cuti sampai 11 Desember 2026');
        $this->actingAs($k->user)
            ->post(route('karyawan.presensi.check-in'))
            ->assertSessionHasErrors(['presensi' => 'Kamu sedang cuti hari ini, jadi tidak perlu check in.']);
    }

    public function test_r6_pengajuan_yang_masih_menunggu_tidak_menghalangi_check_in(): void
    {
        $this->keKamis('08:00:00');
        $k = $this->buatKaryawan();
        PengajuanIzin::factory()->for($k)->create(['tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2026-12-10']);

        $this->actingAs($k->user)->post(route('karyawan.presensi.check-in'))->assertSessionHasNoErrors();
    }

    /** R-10: jejak audit. */
    public function test_r10_ip_dan_user_agent_tersimpan(): void
    {
        $this->keKamis('07:58:00');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])
            ->withHeader('User-Agent', 'TesBrowser/1.0')
            ->post(route('karyawan.presensi.check-in'));

        $p = Presensi::sole();
        $this->assertSame('10.1.2.3', $p->ip_masuk);
        $this->assertSame('TesBrowser/1.0', $p->user_agent);
    }

    public function test_check_in_lewat_fetch_mengembalikan_json(): void
    {
        $this->keKamis('08:01:00');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->postJson(route('karyawan.presensi.check-in'))
            ->assertOk()
            ->assertJson(['pesan' => 'Check in tercatat 08.01']);
    }

    public function test_beranda_menampilkan_tombol_check_in_di_jendela(): void
    {
        $this->keKamis('07:30:00');
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->get(route('karyawan.beranda'))
            ->assertOk()
            ->assertSee('Check in')
            ->assertSee('Kamis, 10 Desember 2026')
            ->assertSee('07.30');
    }
}
