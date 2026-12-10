<?php

namespace Tests\Feature;

use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Enums\StatusKeluar;
use App\Enums\StatusMasuk;
use App\Models\HariLibur;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Services\KalenderKerja;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kalender kerja, rekap bulanan, dashboard, dan export (PRD §4.4). */
class RekapTest extends TestCase
{
    use RefreshDatabase;

    public function test_kalender_kerja_mengabaikan_akhir_pekan_dan_hari_libur(): void
    {
        HariLibur::create(['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya Natal']);
        $kalender = app(KalenderKerja::class);

        $this->assertTrue($kalender->adalahHariKerja('2026-12-24'));
        $this->assertFalse($kalender->adalahHariKerja('2026-12-25'));
        $this->assertSame('Hari Raya Natal', $kalender->keteranganLibur('2026-12-25'));
        $this->assertSame('Sabtu', $kalender->keteranganLibur('2026-12-26'));
        // Desember 2026: 23 hari Senin–Jumat dikurangi 1 libur = 22.
        $this->assertSame(22, $kalender->jumlahHariKerja('2026-12-01', '2026-12-31'));
    }

    public function test_rekap_bulanan_menghitung_semua_kolom(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        $k = $this->buatKaryawan(['tanggal_bergabung' => '2026-01-05']);

        // 1 Des tepat waktu, 2 Des terlambat 10 menit + pulang cepat, 3 Des lupa check out,
        // 4 Des cuti disetujui, 7 Des sakit disetujui, 8 Des izin ditolak (alpa), 9 Des alpa, 10 Des hari ini (bukan alpa).
        Presensi::factory()->for($k)->create(['tanggal' => '2026-12-01', 'jam_masuk' => '2026-12-01 07:55', 'jam_keluar' => '2026-12-01 17:05', 'status_keluar' => StatusKeluar::Normal]);
        Presensi::factory()->for($k)->create(['tanggal' => '2026-12-02', 'jam_masuk' => '2026-12-02 08:15', 'status_masuk' => StatusMasuk::Terlambat, 'menit_terlambat' => 10, 'jam_keluar' => '2026-12-02 16:00', 'status_keluar' => StatusKeluar::PulangCepat]);
        Presensi::factory()->for($k)->create(['tanggal' => '2026-12-03', 'jam_masuk' => '2026-12-03 07:59']);
        PengajuanIzin::factory()->for($k)->create(['jenis' => JenisIzin::Cuti, 'tanggal_mulai' => '2026-12-04', 'tanggal_selesai' => '2026-12-04', 'status' => StatusIzin::Disetujui]);
        PengajuanIzin::factory()->for($k)->create(['jenis' => JenisIzin::Sakit, 'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-07', 'status' => StatusIzin::Disetujui]);
        PengajuanIzin::factory()->for($k)->create(['jenis' => JenisIzin::Izin, 'tanggal_mulai' => '2026-12-08', 'tanggal_selesai' => '2026-12-08', 'status' => StatusIzin::Ditolak]);

        $r = app(RekapService::class)->rekapBulanan(2026, 12)->sole();

        $this->assertSame(23, $r['hari_kerja']);
        $this->assertSame(3, $r['hadir']);
        $this->assertSame(1, $r['terlambat']);
        $this->assertSame(10, $r['menit_terlambat']);
        $this->assertSame(1, $r['pulang_cepat']);
        $this->assertSame(0, $r['izin']);
        $this->assertSame(1, $r['sakit']);
        $this->assertSame(1, $r['cuti']);
        $this->assertSame(2, $r['alpa']);
        $this->assertSame(1, $r['tidak_checkout']);
    }

    public function test_rekap_tidak_menghitung_alpa_sebelum_tanggal_bergabung_dan_karyawan_nonaktif(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        $baru = $this->buatKaryawan(['tanggal_bergabung' => '2026-12-09']);
        $this->buatKaryawan(['tanggal_bergabung' => '2026-01-05'], user: ['aktif' => false]);

        $rekap = app(RekapService::class)->rekapBulanan(2026, 12);

        $this->assertCount(1, $rekap);
        $this->assertSame($baru->id, $rekap[0]['karyawan']->id);
        $this->assertSame(1, $rekap[0]['alpa']); // hanya 9 Des
    }

    public function test_komposisi_dashboard_hari_ini(): void
    {
        $this->keKamis('09:00:00');
        $a = $this->buatKaryawan();
        $b = $this->buatKaryawan();
        $c = $this->buatKaryawan();
        $this->buatKaryawan();
        Presensi::factory()->for($a)->create(['tanggal' => '2026-12-10']);
        Presensi::factory()->for($b)->create(['tanggal' => '2026-12-10', 'status_masuk' => StatusMasuk::Terlambat, 'menit_terlambat' => 7]);
        PengajuanIzin::factory()->for($c)->create(['status' => StatusIzin::Disetujui]);

        $komposisi = app(RekapService::class)->komposisiHariIni();

        $this->assertSame(['libur' => null, 'total' => 4, 'tepat_waktu' => 1, 'terlambat' => 1, 'izin' => 1, 'belum_hadir' => 1], $komposisi);
    }

    public function test_dashboard_admin_dan_polling_log(): void
    {
        $this->keKamis('08:31:00');
        $admin = $this->buatAdmin();
        $k = $this->buatKaryawan(user: ['name' => 'Dimas Ardiansyah']);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada yang check in hari ini.')
            ->assertSee('Kehadiran 14 hari kerja');

        Presensi::factory()->for($k)->create(['tanggal' => '2026-12-10', 'jam_masuk' => '2026-12-10 08:29:00']);

        $json = $this->actingAs($admin)->getJson(route('admin.dashboard.log'))->assertOk()->json();
        $this->assertStringContainsString('Dimas Ardiansyah', $json['log']);
        $this->assertStringContainsString('08.29', $json['log']);
        $this->assertSame('08.31', $json['diperbarui']);
    }

    public function test_laporan_tampil_dan_bisa_diunduh_pdf_serta_csv(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        $admin = $this->buatAdmin();
        $k = $this->buatKaryawan(['tanggal_bergabung' => '2026-01-05'], user: ['name' => 'Rani Pratiwi']);
        Presensi::factory()->for($k)->create(['tanggal' => '2026-12-01']);

        $this->actingAs($admin)->get(route('admin.laporan.index', ['bulan' => '2026-12']))
            ->assertOk()->assertSee('Rekap Desember 2026')->assertSee('Rani Pratiwi');

        $pdf = $this->actingAs($admin)->get(route('admin.laporan.pdf', ['bulan' => '2026-12']));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('rekap-presensi-2026-12.pdf', $pdf->headers->get('content-disposition'));

        $csv = $this->actingAs($admin)->get(route('admin.laporan.csv', ['bulan' => '2026-12']));
        $csv->assertOk();
        $this->assertStringContainsString('Rani Pratiwi', $csv->streamedContent());

        $this->actingAs($admin)->get(route('admin.laporan.cetak', ['bulan' => '2026-12']))->assertOk()->assertSee('Cetak halaman ini');
    }

    public function test_riwayat_karyawan_per_bulan(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        $k = $this->buatKaryawan(['tanggal_bergabung' => '2026-01-05']);
        Presensi::factory()->for($k)->create(['tanggal' => '2026-12-01', 'jam_masuk' => '2026-12-01 08:01', 'jam_keluar' => '2026-12-01 17:05', 'status_keluar' => StatusKeluar::Normal]);

        $this->actingAs($k->user)->get(route('karyawan.riwayat'))
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSee('08.01–17.05')
            ->assertSee('Alpa');

        $this->actingAs($k->user)->get(route('karyawan.riwayat', ['bulan' => '2026-11']))->assertOk()->assertSee('November 2026');
    }
}
