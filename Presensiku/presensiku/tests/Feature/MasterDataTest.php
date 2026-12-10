<?php

namespace Tests\Feature;

use App\Enums\StatusMasuk;
use App\Models\Departemen;
use App\Models\HariLibur;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Presensi;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** CRUD master data, karyawan, dan koreksi presensi (PRD §4.4). */
class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_departemen(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get(route('admin.departemen.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.departemen.store'), ['kode' => 'gdg', 'nama' => 'Gudang'])
            ->assertRedirect(route('admin.departemen.index'))->assertSessionHas('sukses', 'Departemen ditambahkan');
        $d = Departemen::sole();
        $this->assertSame('GDG', $d->kode);

        $this->actingAs($admin)->post(route('admin.departemen.store'), ['kode' => 'GDG', 'nama' => 'Lain'])
            ->assertSessionHasErrors(['kode' => 'Kode departemen ini sudah dipakai.']);

        $this->actingAs($admin)->put(route('admin.departemen.update', $d), ['kode' => 'GDG', 'nama' => 'Gudang utama'])
            ->assertSessionHas('sukses', 'Perubahan disimpan');
        $this->assertSame('Gudang utama', $d->fresh()->nama);

        $this->actingAs($admin)->delete(route('admin.departemen.destroy', $d))->assertSessionHas('sukses');
        $this->assertDatabaseCount('departemen', 0);
    }

    public function test_master_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatAdmin();
        $k = $this->buatKaryawan();

        $this->actingAs($admin)->delete(route('admin.departemen.destroy', $k->departemen_id))
            ->assertSessionHas('gagal', 'Departemen ini masih dipakai 1 karyawan. Pindahkan karyawan dulu sebelum menghapus.');
        $this->actingAs($admin)->delete(route('admin.jabatan.destroy', $k->jabatan_id))->assertSessionHas('gagal');
        $this->actingAs($admin)->delete(route('admin.shift.destroy', $k->shift_id))->assertSessionHas('gagal');

        $this->assertDatabaseCount('departemen', 1);
        $this->assertDatabaseCount('jabatan', 1);
        $this->assertDatabaseCount('shift', 1);
    }

    public function test_crud_jabatan_shift_dan_hari_libur(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('admin.jabatan.store'), ['nama' => 'Supervisor'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.jabatan.update', Jabatan::sole()), ['nama' => 'Kepala bagian'])->assertSessionHasNoErrors();
        $this->assertSame('Kepala bagian', Jabatan::sole()->nama);

        $this->actingAs($admin)->post(route('admin.shift.store'), ['nama' => 'Siang', 'jam_masuk' => '12:00', 'jam_pulang' => '21:00', 'toleransi_menit' => 5])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.shift.store'), ['nama' => 'Terbalik', 'jam_masuk' => '17:00', 'jam_pulang' => '08:00', 'toleransi_menit' => 5])
            ->assertSessionHasErrors('jam_pulang');
        $this->actingAs($admin)->get(route('admin.shift.index'))->assertOk()->assertSee('12.00');

        $this->actingAs($admin)->post(route('admin.hari-libur.store'), ['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya Natal'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.hari-libur.store'), ['tanggal' => '2026-12-25', 'keterangan' => 'Dobel'])
            ->assertSessionHasErrors(['tanggal' => 'Tanggal ini sudah terdaftar sebagai hari libur.']);
        $this->actingAs($admin)->delete(route('admin.hari-libur.destroy', HariLibur::sole()))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('hari_libur', 0);
    }

    public function test_tambah_karyawan_sekaligus_membuat_akun(): void
    {
        $this->keKamis();
        $admin = $this->buatAdmin();
        $d = Departemen::factory()->create();
        $j = Jabatan::factory()->create();
        $s = Shift::factory()->create();

        $res = $this->actingAs($admin)->post(route('admin.karyawan.store'), [
            'name' => 'Putri Maharani', 'email' => 'putri@presensiku.test', 'nip' => '20240005', 'no_hp' => '081234567890',
            'departemen_id' => $d->id, 'jabatan_id' => $j->id, 'shift_id' => $s->id,
            'tanggal_bergabung' => '2026-12-01', 'jatah_cuti' => 12,
        ]);

        $k = Karyawan::sole();
        $res->assertRedirect(route('admin.karyawan.show', $k))->assertSessionHas('password_awal');
        $password = session('password_awal');

        $user = User::where('email', 'putri@presensiku.test')->sole();
        $this->assertSame('karyawan', $user->role->value);
        $this->assertTrue($user->wajib_ganti_password);
        $this->assertTrue(Hash::check($password, $user->password));

        // Password awal hanya tampil sekali.
        $this->actingAs($admin)->get(route('admin.karyawan.show', $k))->assertSee($password);
        $this->actingAs($admin)->get(route('admin.karyawan.show', $k))->assertDontSee($password);
    }

    public function test_validasi_karyawan_unik(): void
    {
        $admin = $this->buatAdmin();
        $ada = $this->buatKaryawan(['nip' => '111'], user: ['email' => 'ada@presensiku.test']);

        $this->actingAs($admin)->post(route('admin.karyawan.store'), [
            'name' => 'X', 'email' => 'ada@presensiku.test', 'nip' => '111',
            'departemen_id' => $ada->departemen_id, 'jabatan_id' => $ada->jabatan_id, 'shift_id' => $ada->shift_id,
            'tanggal_bergabung' => '2026-12-01', 'jatah_cuti' => 12,
        ])->assertSessionHasErrors(['email' => 'Email ini sudah dipakai akun lain.', 'nip' => 'NIP ini sudah dipakai karyawan lain.']);
    }

    public function test_ubah_dan_nonaktifkan_karyawan(): void
    {
        $this->keKamis();
        $admin = $this->buatAdmin();
        $k = $this->buatKaryawan();

        $this->actingAs($admin)->put(route('admin.karyawan.update', $k), [
            'name' => 'Nama Baru', 'email' => $k->user->email, 'nip' => $k->nip,
            'departemen_id' => $k->departemen_id, 'jabatan_id' => $k->jabatan_id, 'shift_id' => $k->shift_id,
            'tanggal_bergabung' => '2025-01-06', 'jatah_cuti' => 14,
        ])->assertSessionHas('sukses', 'Perubahan disimpan');
        $this->assertSame('Nama Baru', $k->user->fresh()->name);
        $this->assertSame(14, $k->fresh()->jatah_cuti);

        $this->actingAs($admin)->patch(route('admin.karyawan.aktif', $k))->assertSessionHas('sukses', 'Karyawan dinonaktifkan');
        $this->assertFalse($k->user->fresh()->aktif);
        $this->assertDatabaseHas('karyawan', ['id' => $k->id]);

        $this->actingAs($admin)->get(route('admin.karyawan.index'))->assertDontSee('Nama Baru');
        $this->actingAs($admin)->get(route('admin.karyawan.index', ['status' => 'nonaktif']))->assertSee('Nama Baru');
    }

    public function test_koreksi_presensi_menghitung_ulang_status_dan_mencatat_audit(): void
    {
        $this->travelTo('2026-12-11 09:00:00');
        $admin = $this->buatAdmin();
        $k = $this->buatKaryawan();
        $p = Presensi::factory()->for($k)->create(['tanggal' => '2026-12-10', 'jam_masuk' => '2026-12-10 08:20:00', 'status_masuk' => StatusMasuk::Terlambat, 'menit_terlambat' => 15]);

        $this->actingAs($admin)->put(route('admin.presensi.koreksi', $p), ['jam_masuk' => '08:00', 'jam_keluar' => '17:05'])
            ->assertSessionHasErrors(['alasan_koreksi' => 'Tulis alasan koreksi supaya tercatat di jejak audit.']);

        $this->actingAs($admin)->put(route('admin.presensi.koreksi', $p), ['jam_masuk' => '08:00', 'jam_keluar' => '17:05', 'alasan_koreksi' => 'Mesin lambat, dikonfirmasi atasan.'])
            ->assertSessionHas('sukses', 'Presensi dikoreksi');

        $p->refresh();
        $this->assertSame(StatusMasuk::TepatWaktu, $p->status_masuk);
        $this->assertSame(0, $p->menit_terlambat);
        $this->assertSame('17:05', $p->jam_keluar->format('H:i'));
        $this->assertSame($admin->id, $p->dikoreksi_oleh);
        $this->assertNotNull($p->dikoreksi_pada);

        $this->actingAs($admin)->get(route('admin.presensi.show', $p))->assertSee('Mesin lambat, dikonfirmasi atasan.');
    }

    public function test_tambah_presensi_manual(): void
    {
        $this->travelTo('2026-12-11 09:00:00');
        $admin = $this->buatAdmin();
        $k = $this->buatKaryawan();

        $this->actingAs($admin)->post(route('admin.presensi.store'), [
            'karyawan_id' => $k->id, 'tanggal' => '2026-12-10', 'jam_masuk' => '08:10', 'jam_keluar' => '17:00', 'alasan_koreksi' => 'Lupa check in.',
        ])->assertSessionHas('sukses');

        $p = Presensi::sole();
        $this->assertSame(StatusMasuk::Terlambat, $p->status_masuk);
        $this->assertSame(5, $p->menit_terlambat);

        $this->actingAs($admin)->post(route('admin.presensi.store'), [
            'karyawan_id' => $k->id, 'tanggal' => '2026-12-10', 'jam_masuk' => '08:00', 'alasan_koreksi' => 'Dobel.',
        ])->assertSessionHasErrors('tanggal');
        $this->actingAs($admin)->post(route('admin.presensi.store'), [
            'karyawan_id' => $k->id, 'tanggal' => '2026-12-20', 'jam_masuk' => '08:00', 'alasan_koreksi' => 'Masa depan.',
        ])->assertSessionHasErrors('tanggal');
    }

    public function test_data_presensi_admin_dengan_filter(): void
    {
        $this->travelTo('2026-12-11 09:00:00');
        $admin = $this->buatAdmin();
        $a = $this->buatKaryawan(user: ['name' => 'Andi Telat']);
        $b = $this->buatKaryawan(user: ['name' => 'Budi Tepat']);
        Presensi::factory()->for($a)->create(['tanggal' => '2026-12-10', 'status_masuk' => StatusMasuk::Terlambat, 'menit_terlambat' => 9]);
        Presensi::factory()->for($b)->create(['tanggal' => '2026-12-10']);

        $this->actingAs($admin)->get(route('admin.presensi.index', ['status' => 'terlambat']))
            ->assertOk()->assertSee('Andi Telat<small>', false)->assertDontSee('Budi Tepat<small>', false);
        $this->actingAs($admin)->get(route('admin.presensi.index', ['status' => 'tidak_checkout']))
            ->assertSee('Andi Telat<small>', false)->assertSee('Budi Tepat<small>', false);
        $this->actingAs($admin)->get(route('admin.presensi.index', ['dari' => '2026-12-10', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');
    }
}
