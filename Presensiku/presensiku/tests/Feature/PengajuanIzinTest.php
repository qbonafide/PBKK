<?php

namespace Tests\Feature;

use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Models\HariLibur;
use App\Models\PengajuanIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Aturan I-1 sampai I-4 dan validasi form (PRD §4.3). */
class PengajuanIzinTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $ubah = []): array
    {
        return array_merge([
            'jenis' => 'izin',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-10',
            'alasan' => 'Mengurus perpanjangan SIM di Samsat.',
        ], $ubah);
    }

    public function test_karyawan_bisa_mengajukan_izin(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data())
            ->assertRedirect(route('karyawan.izin.index'))
            ->assertSessionHas('sukses', 'Pengajuan terkirim');

        $p = PengajuanIzin::sole();
        $this->assertSame(StatusIzin::Menunggu, $p->status);
        $this->assertSame(1, $p->jumlah_hari_kerja);
        $this->assertSame($k->id, $p->karyawan_id);

        $this->actingAs($k->user)->get(route('karyawan.izin.index'))->assertSee('Menunggu')->assertSee('Mengurus perpanjangan SIM');
    }

    public function test_form_pengajuan_tampil(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->get(route('karyawan.izin.create'))
            ->assertOk()->assertSee('Kirim pengajuan')->assertSee('Sisa cuti kamu 12 hari');
    }

    /** I-1: izin dan cuti minimal hari ini. */
    public function test_i1_izin_untuk_tanggal_lampau_ditolak(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['tanggal_mulai' => '2026-12-09', 'tanggal_selesai' => '2026-12-09']))
            ->assertSessionHasErrors(['tanggal_mulai' => 'Pengajuan izin paling cepat untuk hari ini.']);

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['jenis' => 'cuti', 'tanggal_mulai' => '2026-12-09', 'tanggal_selesai' => '2026-12-10']))
            ->assertSessionHasErrors(['tanggal_mulai' => 'Pengajuan cuti paling cepat untuk hari ini.']);

        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    /** I-1: sakit boleh mundur sampai 7 hari. */
    public function test_i1_sakit_boleh_mundur_tujuh_hari(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['jenis' => 'sakit', 'tanggal_mulai' => '2026-12-03', 'tanggal_selesai' => '2026-12-03']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pengajuan_izin', 1);
    }

    public function test_i1_sakit_lebih_dari_tujuh_hari_ke_belakang_ditolak(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['jenis' => 'sakit', 'tanggal_mulai' => '2026-12-02', 'tanggal_selesai' => '2026-12-02']))
            ->assertSessionHasErrors('tanggal_mulai');
    }

    /** I-2: tidak boleh tumpang tindih dengan pengajuan menunggu/disetujui. */
    public function test_i2_tumpang_tindih_dengan_pengajuan_menunggu_ditolak(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        PengajuanIzin::factory()->for($k)->create(['tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-16', 'jumlah_hari_kerja' => 3]);

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['tanggal_mulai' => '2026-12-16', 'tanggal_selesai' => '2026-12-17']))
            ->assertSessionHasErrors(['tanggal_mulai' => 'Tanggal ini bertabrakan dengan pengajuan izin 14–16 Des yang menunggu.']);
    }

    public function test_i2_tumpang_tindih_dengan_pengajuan_disetujui_ditolak(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        PengajuanIzin::factory()->for($k)->create(['tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-14', 'status' => StatusIzin::Disetujui]);

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['tanggal_mulai' => '2026-12-11', 'tanggal_selesai' => '2026-12-14']))
            ->assertSessionHasErrors('tanggal_mulai');
    }

    public function test_i2_boleh_mengajukan_ulang_tanggal_yang_ditolak_atau_dibatalkan(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        PengajuanIzin::factory()->for($k)->create(['tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-14', 'status' => StatusIzin::Ditolak]);
        PengajuanIzin::factory()->for($k)->create(['tanggal_mulai' => '2026-12-15', 'tanggal_selesai' => '2026-12-15', 'status' => StatusIzin::Dibatalkan]);

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-15']))
            ->assertSessionHasNoErrors();
    }

    public function test_i2_pengajuan_karyawan_lain_tidak_dianggap_bentrok(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        $lain = $this->buatKaryawan();
        PengajuanIzin::factory()->for($lain)->create(['tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2026-12-10']);

        $this->actingAs($k->user)->post(route('karyawan.izin.store'), $this->data())->assertSessionHasNoErrors();
    }

    /** I-3: cuti hanya menghitung hari kerja (lewati akhir pekan dan hari libur). */
    public function test_i3_cuti_hanya_menghitung_hari_kerja(): void
    {
        $this->keKamis();
        HariLibur::create(['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya Natal']);
        $k = $this->buatKaryawan();

        // Kamis 24 – Senin 28 Des: 24 (Kam), 25 libur, 26–27 akhir pekan, 28 (Sen) = 2 hari kerja.
        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['jenis' => 'cuti', 'tanggal_mulai' => '2026-12-24', 'tanggal_selesai' => '2026-12-28']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, PengajuanIzin::sole()->jumlah_hari_kerja);
    }

    public function test_i3_cuti_melebihi_sisa_jatah_ditolak(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan(['jatah_cuti' => 2]);

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['jenis' => 'cuti', 'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-16']))
            ->assertSessionHasErrors(['tanggal_selesai' => 'Sisa cuti kamu 2 hari, pengajuan ini butuh 3 hari kerja.']);
    }

    public function test_i3_cuti_disetujui_dan_menunggu_mengurangi_jatah_tersedia(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan(['jatah_cuti' => 5]);
        PengajuanIzin::factory()->for($k)->create(['jenis' => JenisIzin::Cuti, 'tanggal_mulai' => '2026-12-01', 'tanggal_selesai' => '2026-12-02', 'jumlah_hari_kerja' => 2, 'status' => StatusIzin::Disetujui]);
        PengajuanIzin::factory()->for($k)->create(['jenis' => JenisIzin::Cuti, 'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-15', 'jumlah_hari_kerja' => 2]);

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['jenis' => 'cuti', 'tanggal_mulai' => '2026-12-17', 'tanggal_selesai' => '2026-12-18']))
            ->assertSessionHasErrors(['tanggal_selesai' => 'Sisa cuti kamu 1 hari, pengajuan ini butuh 2 hari kerja.']);

        $this->actingAs($k->user)->get(route('karyawan.izin.index'))->assertSee('Sisa cuti 3 dari 5 hari');
    }

    public function test_rentang_tanpa_hari_kerja_ditolak(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['tanggal_mulai' => '2026-12-12', 'tanggal_selesai' => '2026-12-13']))
            ->assertSessionHasErrors(['tanggal_selesai' => 'Rentang tanggal ini tidak berisi hari kerja. Pilih tanggal di hari kerja.']);
    }

    public function test_validasi_field_wajib_dan_format(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), [])
            ->assertSessionHasErrors(['jenis', 'tanggal_mulai', 'tanggal_selesai', 'alasan']);

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['jenis' => 'liburan']))
            ->assertSessionHasErrors('jenis');
    }

    public function test_tanggal_selesai_sebelum_tanggal_mulai_ditolak(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['tanggal_mulai' => '2026-12-15', 'tanggal_selesai' => '2026-12-14']))
            ->assertSessionHasErrors(['tanggal_selesai' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.']);
    }

    public function test_rentang_lebih_dari_empat_belas_hari_ditolak(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-27']))
            ->assertSessionHasNoErrors();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['tanggal_mulai' => '2027-01-04', 'tanggal_selesai' => '2027-01-18']))
            ->assertSessionHasErrors(['tanggal_selesai' => 'Rentang pengajuan maksimal 14 hari kalender dari tanggal mulai.']);
    }

    public function test_alasan_minimal_sepuluh_karakter(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['alasan' => 'Pergi']))
            ->assertSessionHasErrors(['alasan' => 'Alasan minimal 10 karakter. Tulis sedikit lebih jelas.']);
    }

    public function test_lampiran_disimpan_di_disk_privat(): void
    {
        Storage::fake('local');
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->post(route('karyawan.izin.store'), $this->data([
            'jenis' => 'sakit',
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2026-12-10',
            'lampiran' => UploadedFile::fake()->create('surat-dokter.pdf', 300, 'application/pdf'),
        ]))->assertSessionHasNoErrors();

        $p = PengajuanIzin::sole();
        $this->assertStringStartsWith("lampiran-izin/{$k->id}/", $p->lampiran);
        Storage::disk('local')->assertExists($p->lampiran);

        $this->actingAs($k->user)->get(route('lampiran.unduh', $p))->assertOk();
    }

    public function test_lampiran_harus_jpg_png_pdf_maksimal_2mb(): void
    {
        Storage::fake('local');
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['lampiran' => UploadedFile::fake()->create('virus.exe', 10)]))
            ->assertSessionHasErrors(['lampiran' => 'Lampiran harus berupa JPG, PNG, atau PDF.']);

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['lampiran' => UploadedFile::fake()->create('besar.pdf', 2100, 'application/pdf')]))
            ->assertSessionHasErrors(['lampiran' => 'Ukuran lampiran maksimal 2 MB.']);
    }

    public function test_sakit_lebih_dari_satu_hari_kerja_wajib_lampiran(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['jenis' => 'sakit', 'tanggal_mulai' => '2026-12-09', 'tanggal_selesai' => '2026-12-10']))
            ->assertSessionHasErrors(['lampiran' => 'Sakit lebih dari 1 hari kerja wajib melampirkan surat dokter.']);

        $this->actingAs($k->user)
            ->post(route('karyawan.izin.store'), $this->data(['jenis' => 'sakit']))
            ->assertSessionHasNoErrors();
    }

    /** I-4: batalkan selama menunggu. */
    public function test_i4_karyawan_bisa_membatalkan_pengajuan_menunggu(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        $p = PengajuanIzin::factory()->for($k)->create();

        $this->actingAs($k->user)
            ->patch(route('karyawan.izin.batalkan', $p))
            ->assertSessionHas('sukses', 'Pengajuan dibatalkan');

        $this->assertSame(StatusIzin::Dibatalkan, $p->fresh()->status);
    }

    public function test_i4_pengajuan_yang_sudah_disetujui_tidak_bisa_dibatalkan(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        $p = PengajuanIzin::factory()->for($k)->create(['status' => StatusIzin::Disetujui]);

        $this->actingAs($k->user)->patch(route('karyawan.izin.batalkan', $p))->assertForbidden();
        $this->assertSame(StatusIzin::Disetujui, $p->fresh()->status);
    }

    public function test_i4_karyawan_tidak_bisa_membatalkan_pengajuan_orang_lain(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();
        $p = PengajuanIzin::factory()->for($this->buatKaryawan())->create();

        $this->actingAs($k->user)->patch(route('karyawan.izin.batalkan', $p))->assertForbidden();
        $this->assertSame(StatusIzin::Menunggu, $p->fresh()->status);
    }

    public function test_daftar_kosong_menampilkan_empty_state(): void
    {
        $this->keKamis();
        $k = $this->buatKaryawan();

        $this->actingAs($k->user)->get(route('karyawan.izin.index'))
            ->assertSee('Belum ada pengajuan. Ajukan izin kalau kamu perlu libur.');
    }
}
