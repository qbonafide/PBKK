<?php

namespace Database\Seeders;

use App\Enums\JenisIzin;
use App\Enums\Role;
use App\Enums\StatusIzin;
use App\Models\Departemen;
use App\Models\HariLibur;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Shift;
use App\Models\User;
use App\Services\KalenderKerja;
use App\Services\PresensiService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo (PRD §12). Deterministik: memakai seed acak tetap dan tanggal relatif hari ini,
 * jadi setiap `migrate:fresh --seed` di hari yang sama menghasilkan data yang sama.
 */
class DatabaseSeeder extends Seeder
{
    private const NAMA = [
        ['Rani Pratiwi', 'karyawan@presensiku.test'],
        ['Dimas Ardiansyah', 'dimas@presensiku.test'],
        ['Sari Wulandari', 'sari@presensiku.test'],
        ['Bagus Santoso', 'bagus@presensiku.test'],
        ['Putri Maharani', 'putri@presensiku.test'],
        ['Andi Saputra', 'andi@presensiku.test'],
        ['Fitri Handayani', 'fitri@presensiku.test'],
        ['Rizky Ramadhan', 'rizky@presensiku.test'],
        ['Dewi Lestari', 'dewi@presensiku.test'],
        ['Yoga Prasetyo', 'yoga@presensiku.test'],
        ['Nadia Kusuma', 'nadia@presensiku.test'],
        ['Hendra Wijaya', 'hendra@presensiku.test'],
    ];

    /** Password akun demo. Di server diisi lewat `presensiku:data-demo`, bukan "password". */
    public string $passwordDemo = 'password';

    /** Admin yang sudah ada (server). Kalau null, seeder membuat admin demo sendiri. */
    public ?User $adminAda = null;

    /** Hanya `presensiku:data-demo` yang boleh menyalakan ini. */
    public bool $izinkanProduksi = false;

    public function run(KalenderKerja $kalender, PresensiService $presensiService): void
    {
        // Seeder biasa memakai password "password", jadi tidak boleh jalan di produksi.
        if (app()->isProduction() && ! $this->izinkanProduksi) {
            $this->command?->error('Seeder demo tidak boleh dijalankan di produksi. Pakai `php artisan presensiku:data-demo`.');

            return;
        }

        mt_srand(20261210);
        $hariIni = today();
        $password = Hash::make($this->passwordDemo);

        // ── Admin ──
        $admin = $this->adminAda ?? User::create([
            'name' => 'Admin HRD',
            'email' => 'admin@presensiku.test',
            'password' => $password,
            'role' => Role::Admin,
        ]);

        // ── Master data ──
        $departemen = collect([
            ['kode' => 'ADM', 'nama' => 'Administrasi'],
            ['kode' => 'GDG', 'nama' => 'Gudang'],
            ['kode' => 'KEU', 'nama' => 'Keuangan'],
        ])->map(fn ($d) => Departemen::create($d));

        $jabatan = collect(['Staf', 'Supervisor', 'Kepala bagian', 'Manajer'])
            ->map(fn ($n) => Jabatan::create(['nama' => $n]));

        $reguler = Shift::create(['nama' => 'Reguler', 'jam_masuk' => '08:00', 'jam_pulang' => '17:00', 'toleransi_menit' => 5]);
        $siang = Shift::create(['nama' => 'Siang', 'jam_masuk' => '12:00', 'jam_pulang' => '21:00', 'toleransi_menit' => 5]);

        // Hari libur nasional Desember 2026 sampai Januari 2027.
        foreach ([
            '2026-12-24' => 'Cuti bersama Natal',
            '2026-12-25' => 'Hari Raya Natal',
            '2027-01-01' => 'Tahun Baru 2027 Masehi',
        ] as $tanggal => $keterangan) {
            HariLibur::create(['tanggal' => $tanggal, 'keterangan' => $keterangan]);
        }
        $kalender->lupakan();

        // ── Karyawan ──
        $karyawan = collect(self::NAMA)->values()->map(function ($n, $i) use ($password, $departemen, $jabatan, $reguler, $siang, $hariIni) {
            $user = User::create([
                'name' => $n[0],
                'email' => $n[1],
                'password' => $password,
                'role' => Role::Karyawan,
            ]);

            return Karyawan::create([
                'user_id' => $user->id,
                'nip' => sprintf('2024%04d', $i + 1),
                'departemen_id' => $departemen[$i % 3]->id,
                'jabatan_id' => $jabatan[$i === 0 ? 0 : ($i % 4)]->id,
                // Dua karyawan gudang memakai shift siang.
                'shift_id' => in_array($i, [4, 10], true) ? $siang->id : $reguler->id,
                'no_hp' => sprintf('0812%08d', 34560000 + $i * 1111),
                'tanggal_bergabung' => $hariIni->copy()->subMonths(6 + $i)->startOfMonth()->toDateString(),
                'jatah_cuti' => 12,
            ]);
        });
        $karyawan->each->load('shift');
        $rani = $karyawan[0];

        // ── Pengajuan izin (semua status) ──
        $hariKerjaLalu = $kalender->hariKerjaTerakhir(31, $hariIni->copy()->subDay()); // 30 hari kerja + cadangan
        $hk = fn (int $mundur) => $hariKerjaLalu[$hariKerjaLalu->count() - $mundur]; // 1 = kemarin (hari kerja)
        $hkDepan = $kalender->hariKerjaAntara($hariIni->copy()->addDay(), $hariIni->copy()->addDays(40))->values();

        $izin = [
            // Rani: cuti disetujui 2 hari, izin ditolak, cuti menunggu, izin dibatalkan.
            [$rani, JenisIzin::Cuti, $hk(12), $hk(11), StatusIzin::Disetujui, 'Acara pernikahan saudara di luar kota.', 'Selamat, semoga lancar.'],
            [$rani, JenisIzin::Izin, $hkDepan[1], $hkDepan[1], StatusIzin::Ditolak, 'Mengurus perpanjangan SIM di Samsat.', 'Tanggal itu ada audit stok. Ajukan ulang minggu depan ya.'],
            [$rani, JenisIzin::Cuti, $hkDepan[8], $hkDepan[9], StatusIzin::Menunggu, 'Liburan akhir tahun bersama keluarga.', null],
            [$rani, JenisIzin::Izin, $hk(20), $hk(20), StatusIzin::Dibatalkan, 'Mengantar orang tua kontrol ke rumah sakit.', null],
            // Lainnya.
            [$karyawan[1], JenisIzin::Sakit, $hk(5), $hk(4), StatusIzin::Disetujui, 'Demam tinggi, surat dokter menyusul.', null],
            [$karyawan[3], JenisIzin::Cuti, $hk(18), $hk(16), StatusIzin::Disetujui, 'Pulang kampung, ada acara keluarga.', null],
            [$karyawan[6], JenisIzin::Izin, $hk(9), $hk(9), StatusIzin::Ditolak, 'Ada urusan pribadi yang mendadak.', 'Alasan terlalu umum, mohon dijelaskan lebih rinci.'],
            [$karyawan[2], JenisIzin::Cuti, $hkDepan[2], $hkDepan[3], StatusIzin::Menunggu, 'Menghadiri wisuda adik di Yogyakarta.', null],
            [$karyawan[5], JenisIzin::Izin, $hkDepan[0], $hkDepan[0], StatusIzin::Menunggu, 'Mengurus dokumen KTP di kelurahan.', null],
            [$karyawan[8], JenisIzin::Sakit, $hk(1), $hk(1), StatusIzin::Menunggu, 'Sakit perut sejak semalam, istirahat di rumah.', null],
            [$karyawan[9], JenisIzin::Cuti, $hariIni->copy(), $hariIni->copy(), StatusIzin::Disetujui, 'Menemani istri melahirkan.', 'Selamat!'],
        ];

        foreach ($izin as [$k, $jenis, $mulai, $selesai, $status, $alasan, $catatan]) {
            $mulai = Carbon::parse($mulai);
            $selesai = Carbon::parse($selesai);
            $final = in_array($status, [StatusIzin::Disetujui, StatusIzin::Ditolak], true);
            $diajukan = $mulai->copy()->subDays(3)->setTime(9, 15);
            if ($diajukan->gt(now()->subDay())) {
                $diajukan = now()->subDays(2)->setTime(9, 15);
            }
            PengajuanIzin::create([
                'karyawan_id' => $k->id,
                'jenis' => $jenis,
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_selesai' => $selesai->toDateString(),
                'jumlah_hari_kerja' => $kalender->jumlahHariKerja($mulai, $selesai),
                'alasan' => $alasan,
                'status' => $status,
                'catatan_admin' => $catatan,
                'ditinjau_oleh' => $final ? $admin->id : null,
                'ditinjau_pada' => $final ? $diajukan->copy()->addDay() : null,
            ])->forceFill(['created_at' => $diajukan, 'updated_at' => $final ? $diajukan->copy()->addDay() : $diajukan])->save();
        }

        // ── Presensi 30 hari kerja ke belakang ──
        $disetujui = PengajuanIzin::disetujui()->get();
        $hari30 = $hariKerjaLalu->slice(-30)->values();
        $baris = [];

        foreach ($karyawan as $idx => $k) {
            foreach ($hari30 as $i => $tanggal) {
                $t = $tanggal->toDateString();
                if ($t < $k->tanggal_bergabung->toDateString()) {
                    continue;
                }
                if ($disetujui->first(fn ($p) => $p->karyawan_id === $k->id && $p->mencakup($t))) {
                    continue;
                }

                $r = mt_rand(1, 100);
                // ~3% alpa (tidak ada catatan). Rani tidak pernah alpa supaya demo rapi.
                if ($r <= 3 && $idx !== 0) {
                    continue;
                }

                $shiftMasuk = $k->shift->masukPada($tanggal);
                $shiftPulang = $k->shift->pulangPada($tanggal);

                // Jam masuk: mayoritas tepat waktu, ~18% terlambat.
                $masuk = $r <= 21
                    ? $shiftMasuk->copy()->addMinutes(mt_rand(7, 40))->addSeconds(mt_rand(0, 59))
                    : $shiftMasuk->copy()->subMinutes(mt_rand(0, 25))->addMinutes(mt_rand(0, 4))->addSeconds(mt_rand(0, 59));

                // Jam keluar: ~4% lupa check out, ~6% pulang cepat, sisanya normal/lembur sedikit.
                $rk = mt_rand(1, 100);
                $keluar = match (true) {
                    $rk <= 4 => null,
                    $rk <= 10 => $shiftPulang->copy()->subMinutes(mt_rand(20, 90)),
                    default => $shiftPulang->copy()->addMinutes(mt_rand(0, 45))->addSeconds(mt_rand(0, 59)),
                };

                [$status, $menit] = $presensiService->hitungStatusMasuk($k->shift, $masuk);

                $baris[] = [
                    'karyawan_id' => $k->id,
                    'tanggal' => $t,
                    'jam_masuk' => $masuk->toDateTimeString(),
                    'jam_keluar' => $keluar?->toDateTimeString(),
                    'status_masuk' => $status->value,
                    'menit_terlambat' => $menit,
                    'status_keluar' => $keluar ? $presensiService->hitungStatusKeluar($k->shift, $keluar)->value : null,
                    'ip_masuk' => '192.168.1.'.(20 + $idx),
                    'ip_keluar' => $keluar ? '192.168.1.'.(20 + $idx) : null,
                    'user_agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36',
                    'created_at' => $masuk->toDateTimeString(),
                    'updated_at' => ($keluar ?? $masuk)->toDateTimeString(),
                ];
            }
        }

        // Satu baris lupa check out yang sudah dikoreksi admin, untuk contoh jejak audit.
        foreach (array_chunk($baris, 200) as $chunk) {
            Presensi::insert($chunk);
        }
        $contoh = Presensi::where('karyawan_id', $karyawan[3]->id)->whereNull('jam_keluar')->first()
            ?? Presensi::where('karyawan_id', $karyawan[3]->id)->orderByDesc('tanggal')->first();
        if ($contoh) {
            $presensiService->koreksi(
                $contoh,
                $contoh->jam_masuk->format('H:i'),
                '17:05',
                'Lupa check out, dikonfirmasi atasan lewat telepon.',
                $admin,
            );
        }

        // ── Hari ini: beberapa karyawan shift reguler sudah check in (kecuali Rani, untuk demo) ──
        if ($kalender->adalahHariKerja($hariIni)) {
            $sekarang = now();
            foreach ($karyawan->slice(1) as $idx => $k) {
                if ($disetujui->first(fn ($p) => $p->karyawan_id === $k->id && $p->mencakup($hariIni->toDateString()))) {
                    continue;
                }
                if ($idx % 4 === 3) {
                    continue; // sebagian belum hadir
                }
                $masuk = $k->shift->masukPada($hariIni)->subMinutes(mt_rand(-20, 25))->addSeconds(mt_rand(0, 59));
                if ($masuk->gt($sekarang)) {
                    continue;
                }
                [$status, $menit] = $presensiService->hitungStatusMasuk($k->shift, $masuk);
                Presensi::create([
                    'karyawan_id' => $k->id,
                    'tanggal' => $hariIni->toDateString(),
                    'jam_masuk' => $masuk,
                    'status_masuk' => $status,
                    'menit_terlambat' => $menit,
                    'ip_masuk' => '192.168.1.'.(20 + $idx),
                    'user_agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36',
                ]);
            }
        }
    }
}
