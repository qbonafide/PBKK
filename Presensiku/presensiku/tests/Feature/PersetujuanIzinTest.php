<?php

namespace Tests\Feature;

use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aturan I-5, I-6, I-7 (PRD §4.3) dari sisi admin. */
class PersetujuanIzinTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menyetujui_dan_sisa_cuti_berkurang(): void
    {
        $this->keKamis();
        $admin = $this->buatAdmin();
        $k = $this->buatKaryawan();
        $p = PengajuanIzin::factory()->for($k)->create([
            'jenis' => JenisIzin::Cuti, 'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-15', 'jumlah_hari_kerja' => 2,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.izin.setujui', $p), ['catatan' => 'Selamat berlibur.'])
            ->assertSessionHas('sukses', 'Pengajuan disetujui');

        $p->refresh();
        $this->assertSame(StatusIzin::Disetujui, $p->status);
        $this->assertSame($admin->id, $p->ditinjau_oleh);
        $this->assertNotNull($p->ditinjau_pada);

        $this->actingAs($k->user)->get(route('karyawan.izin.index'))
            ->assertSee('Sisa cuti 10 dari 12 hari')
            ->assertSee('Selamat berlibur.');
    }

    public function test_catatan_opsional_saat_menyetujui(): void
    {
        $this->keKamis();
        $p = PengajuanIzin::factory()->for($this->buatKaryawan())->create();

        $this->actingAs($this->buatAdmin())->patch(route('admin.izin.setujui', $p))->assertSessionHasNoErrors();
        $this->assertSame(StatusIzin::Disetujui, $p->fresh()->status);
    }

    /** I-6: catatan wajib saat menolak. */
    public function test_i6_menolak_tanpa_catatan_ditolak_validasi(): void
    {
        $this->keKamis();
        $p = PengajuanIzin::factory()->for($this->buatKaryawan())->create();

        $this->actingAs($this->buatAdmin())
            ->patch(route('admin.izin.tolak', $p), ['catatan' => ''])
            ->assertSessionHasErrors(['catatan' => 'Tulis alasan penolakan supaya karyawan tahu apa yang perlu diperbaiki.']);

        $this->assertSame(StatusIzin::Menunggu, $p->fresh()->status);
    }

    public function test_i6_menolak_dengan_catatan_dan_karyawan_melihatnya(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        $p = PengajuanIzin::factory()->for($k)->create();

        $this->actingAs($this->buatAdmin())
            ->patch(route('admin.izin.tolak', $p), ['catatan' => 'Ada audit stok di tanggal itu.'])
            ->assertSessionHas('sukses', 'Pengajuan ditolak');

        $this->assertSame(StatusIzin::Ditolak, $p->fresh()->status);
        $this->actingAs($k->user)->get(route('karyawan.izin.index'))
            ->assertSee('Ditolak')
            ->assertSee('Ada audit stok di tanggal itu.');
    }

    /** I-5: status final tidak bisa diubah. */
    public function test_i5_pengajuan_final_tidak_bisa_diproses_ulang(): void
    {
        $this->keKamis();
        $admin = $this->buatAdmin();
        $ditolak = PengajuanIzin::factory()->for($this->buatKaryawan())->create(['status' => StatusIzin::Ditolak, 'catatan_admin' => 'Tidak.']);
        $dibatalkan = PengajuanIzin::factory()->for($this->buatKaryawan())->create(['status' => StatusIzin::Dibatalkan]);

        $this->actingAs($admin)->patch(route('admin.izin.setujui', $ditolak))
            ->assertSessionHasErrors(['status' => 'Pengajuan ini sudah ditolak dan tidak bisa diubah lagi.']);
        $this->actingAs($admin)->patch(route('admin.izin.tolak', $dibatalkan), ['catatan' => 'Coba tolak lagi.'])
            ->assertSessionHasErrors('status');

        $this->assertSame(StatusIzin::Ditolak, $ditolak->fresh()->status);
        $this->assertSame(StatusIzin::Dibatalkan, $dibatalkan->fresh()->status);
    }

    /** I-7: tanggal sudah punya presensi butuh konfirmasi. */
    public function test_i7_menyetujui_tanggal_yang_sudah_ada_presensi_butuh_konfirmasi(): void
    {
        $this->keKamis('10:00:00');
        $admin = $this->buatAdmin();
        $k = $this->buatKaryawan();
        Presensi::factory()->for($k)->create(['tanggal' => '2026-12-09', 'jam_masuk' => '2026-12-09 07:58:00']);
        $p = PengajuanIzin::factory()->for($k)->create([
            'jenis' => JenisIzin::Sakit, 'tanggal_mulai' => '2026-12-09', 'tanggal_selesai' => '2026-12-10', 'jumlah_hari_kerja' => 2,
        ]);

        $this->actingAs($admin)->get(route('admin.izin.show', $p))
            ->assertSee('sudah punya 1 presensi di rentang tanggal ini');

        $this->actingAs($admin)->patch(route('admin.izin.setujui', $p))
            ->assertSessionHasErrors('konfirmasi');
        $this->assertSame(StatusIzin::Menunggu, $p->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.izin.setujui', $p), ['konfirmasi' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(StatusIzin::Disetujui, $p->fresh()->status);
    }

    public function test_karyawan_tidak_bisa_menyetujui_pengajuan(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        $p = PengajuanIzin::factory()->for($k)->create();

        $this->actingAs($k->user)->patch(route('admin.izin.setujui', $p))->assertForbidden();
        $this->assertSame(StatusIzin::Menunggu, $p->fresh()->status);
    }

    public function test_daftar_admin_per_tab_dan_filter(): void
    {
        $this->keKamis();
        $admin = $this->buatAdmin();
        PengajuanIzin::factory()->for($this->buatKaryawan(user: ['name' => 'Sari Menunggu']))->create();
        PengajuanIzin::factory()->for($this->buatKaryawan(user: ['name' => 'Bagus Disetujui']))->create(['status' => StatusIzin::Disetujui]);

        $this->actingAs($admin)->get(route('admin.izin.index'))
            ->assertOk()->assertSee('Sari Menunggu')->assertDontSee('Bagus Disetujui');
        $this->actingAs($admin)->get(route('admin.izin.index', ['tab' => 'disetujui']))
            ->assertSee('Bagus Disetujui')->assertDontSee('Sari Menunggu');
        $this->actingAs($admin)->get(route('admin.izin.index', ['tab' => 'semua', 'jenis' => 'cuti']))
            ->assertSee('Tidak ada pengajuan yang cocok dengan filter ini.');
    }
}
