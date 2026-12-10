<?php

namespace App\Services;

use App\Enums\JenisIzin;
use App\Enums\StatusHarian;
use App\Enums\StatusKeluar;
use App\Enums\StatusMasuk;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Perhitungan baca: riwayat harian, komposisi dashboard, grafik kehadiran, rekap bulanan.
 * Alpa dan tidak check out dihitung di sini, tidak disimpan.
 */
class RekapService
{
    public function __construct(
        private KalenderKerja $kalender,
        private PresensiService $presensi,
    ) {}

    /**
     * Daftar hari untuk satu karyawan dalam rentang, lengkap dengan status.
     *
     * @return Collection<int, HariKaryawan>
     */
    public function harian(Karyawan $karyawan, CarbonInterface $mulai, CarbonInterface $selesai, bool $hanyaHariKerja = false): Collection
    {
        $a = Carbon::parse($mulai->toDateString());
        $b = Carbon::parse($selesai->toDateString());

        $presensi = $karyawan->presensi()
            ->whereDate('tanggal', '>=', $a)
            ->whereDate('tanggal', '<=', $b)
            ->get()
            ->keyBy(fn (Presensi $p) => $p->tanggal->toDateString());

        $izin = $karyawan->pengajuanIzin()
            ->disetujui()
            ->beririsan($a->toDateString(), $b->toDateString())
            ->get();

        $bergabung = $karyawan->tanggal_bergabung?->toDateString();

        return collect(CarbonPeriod::create($a, $b))
            ->map(function ($d) use ($presensi, $izin, $bergabung) {
                $tanggal = Carbon::parse($d->toDateString());
                $key = $tanggal->toDateString();
                $libur = $this->kalender->keteranganLibur($tanggal);
                $p = $presensi->get($key);
                $i = $izin->first(fn (PengajuanIzin $x) => $x->mencakup($key));
                $sebelumBergabung = $bergabung && $key < $bergabung;

                return new HariKaryawan(
                    tanggal: $tanggal,
                    hariKerja: $libur === null && ! $sebelumBergabung,
                    libur: $libur,
                    presensi: $p,
                    izin: $i,
                    status: $sebelumBergabung && ! $p
                        ? StatusHarian::Libur
                        : $this->presensi->statusHarian($p, $i, $tanggal, $libur === null),
                );
            })
            ->filter(fn (HariKaryawan $h) => ! $hanyaHariKerja || $h->hariKerja || $h->presensi)
            ->values();
    }

    /**
     * Komposisi hari ini untuk bar dashboard admin.
     *
     * @return array{libur: ?string, total: int, tepat_waktu: int, terlambat: int, izin: int, belum_hadir: int}
     */
    public function komposisiHariIni(): array
    {
        $hari = today();
        $libur = $this->kalender->keteranganLibur($hari);

        $karyawan = Karyawan::aktif()
            ->whereDate('tanggal_bergabung', '<=', $hari)
            ->pluck('id');

        $hasil = ['libur' => $libur, 'total' => 0, 'tepat_waktu' => 0, 'terlambat' => 0, 'izin' => 0, 'belum_hadir' => 0];

        $presensi = Presensi::whereDate('tanggal', $hari)
            ->whereIn('karyawan_id', $karyawan)
            ->get()
            ->keyBy('karyawan_id');

        if ($libur !== null) {
            // Hari libur: tidak ada yang terjadwal, tapi tetap hitung yang datang.
            $hasil['tepat_waktu'] = $presensi->where('status_masuk', StatusMasuk::TepatWaktu)->count();
            $hasil['terlambat'] = $presensi->where('status_masuk', StatusMasuk::Terlambat)->count();
            $hasil['total'] = $presensi->count();

            return $hasil;
        }

        $izin = PengajuanIzin::disetujui()
            ->beririsan($hari->toDateString(), $hari->toDateString())
            ->whereIn('karyawan_id', $karyawan)
            ->pluck('karyawan_id')
            ->flip();

        foreach ($karyawan as $id) {
            $p = $presensi->get($id);
            match (true) {
                $p?->status_masuk === StatusMasuk::Terlambat => $hasil['terlambat']++,
                $p !== null => $hasil['tepat_waktu']++,
                $izin->has($id) => $hasil['izin']++,
                default => $hasil['belum_hadir']++,
            };
        }
        $hasil['total'] = $karyawan->count();

        return $hasil;
    }

    /**
     * Log presensi hari ini, urut kejadian terakhir (masuk atau keluar) terbaru.
     *
     * @return Collection<int, Presensi>
     */
    public function logHariIni(): Collection
    {
        return Presensi::with(['karyawan.user', 'karyawan.departemen', 'karyawan.shift'])
            ->whereDate('tanggal', today())
            ->get()
            ->sortByDesc(fn (Presensi $p) => ($p->jam_keluar ?? $p->jam_masuk)->getTimestamp())
            ->values();
    }

    /**
     * Tingkat kehadiran N hari kerja terakhir (persen hadir dari karyawan aktif terjadwal).
     *
     * @return array{label: list<string>, nilai: list<float>}
     */
    public function tingkatKehadiran(int $jumlahHari = 14): array
    {
        $hari = $this->kalender->hariKerjaTerakhir($jumlahHari);
        if ($hari->isEmpty()) {
            return ['label' => [], 'nilai' => []];
        }

        $bergabung = Karyawan::aktif()->pluck('tanggal_bergabung')
            ->map(fn ($t) => Carbon::parse($t)->toDateString());

        $hadir = Presensi::query()
            ->whereDate('tanggal', '>=', $hari->first())
            ->whereDate('tanggal', '<=', $hari->last())
            ->whereIn('karyawan_id', Karyawan::aktif()->select('id'))
            ->selectRaw('tanggal, count(*) as jumlah')
            ->groupBy('tanggal')
            ->pluck('jumlah', 'tanggal')
            ->mapWithKeys(fn ($v, $k) => [Carbon::parse($k)->toDateString() => (int) $v]);

        $label = [];
        $nilai = [];
        foreach ($hari as $d) {
            $key = $d->toDateString();
            $terjadwal = $bergabung->filter(fn ($t) => $t <= $key)->count();
            $label[] = $d->translatedFormat('j M');
            $nilai[] = $terjadwal > 0 ? round(($hadir[$key] ?? 0) / $terjadwal * 100, 1) : 0.0;
        }

        return ['label' => $label, 'nilai' => $nilai];
    }

    /**
     * Rekap bulanan per karyawan (PRD §4.4 Laporan).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rekapBulanan(int $tahun, int $bulan, ?int $departemenId = null): Collection
    {
        $awal = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $akhir = $awal->copy()->endOfMonth()->startOfDay();
        $hariIni = today();

        $hariKerjaBulan = $this->kalender->hariKerjaAntara($awal, $akhir)
            ->map(fn (Carbon $d) => $d->toDateString());

        $karyawan = Karyawan::with(['user', 'departemen', 'jabatan'])
            ->aktif()
            ->when($departemenId, fn ($q) => $q->where('departemen_id', $departemenId))
            ->whereDate('tanggal_bergabung', '<=', $akhir)
            ->get()
            ->sortBy(fn (Karyawan $k) => $k->user->name)
            ->values();

        $ids = $karyawan->pluck('id');

        $presensi = Presensi::whereIn('karyawan_id', $ids)
            ->whereDate('tanggal', '>=', $awal)
            ->whereDate('tanggal', '<=', $akhir)
            ->get()
            ->groupBy('karyawan_id');

        $izin = PengajuanIzin::disetujui()
            ->whereIn('karyawan_id', $ids)
            ->beririsan($awal->toDateString(), $akhir->toDateString())
            ->get()
            ->groupBy('karyawan_id');

        return $karyawan->map(function (Karyawan $k) use ($hariKerjaBulan, $presensi, $izin, $hariIni) {
            $bergabung = $k->tanggal_bergabung->toDateString();
            $hariKerja = $hariKerjaBulan->filter(fn ($d) => $d >= $bergabung)->values();

            /** @var Collection<string, Presensi> $p */
            $p = ($presensi->get($k->id) ?? collect())->keyBy(fn (Presensi $x) => $x->tanggal->toDateString());
            $i = $izin->get($k->id) ?? collect();

            $hitung = ['izin' => 0, 'sakit' => 0, 'cuti' => 0];
            $alpa = 0;
            foreach ($hariKerja as $d) {
                $cover = $i->first(fn (PengajuanIzin $x) => $x->mencakup($d));
                if ($cover && ! $p->has($d)) {
                    $hitung[$cover->jenis->value]++;
                } elseif (! $cover && ! $p->has($d) && $d < $hariIni->toDateString()) {
                    $alpa++;
                }
            }

            return [
                'karyawan' => $k,
                'hari_kerja' => $hariKerja->count(),
                'hadir' => $p->count(),
                'terlambat' => $p->filter(fn (Presensi $x) => $x->status_masuk === StatusMasuk::Terlambat)->count(),
                'menit_terlambat' => (int) $p->sum('menit_terlambat'),
                'pulang_cepat' => $p->filter(fn (Presensi $x) => $x->status_keluar === StatusKeluar::PulangCepat)->count(),
                'izin' => $hitung[JenisIzin::Izin->value],
                'sakit' => $hitung[JenisIzin::Sakit->value],
                'cuti' => $hitung[JenisIzin::Cuti->value],
                'alpa' => $alpa,
                'tidak_checkout' => $p->filter(fn (Presensi $x) => $x->tidakCheckout())->count(),
            ];
        });
    }

    /**
     * Ringkasan satu bulan untuk riwayat karyawan: "19 hadir, 3 terlambat, 1 cuti".
     *
     * @param  Collection<int, HariKaryawan>  $hari
     * @return array<string, int>
     */
    public function ringkasHarian(Collection $hari): array
    {
        $hasil = [];
        foreach ($hari as $h) {
            if ($h->presensi) {
                $hasil['hadir'] = ($hasil['hadir'] ?? 0) + 1;
            }
            $kunci = match ($h->status) {
                StatusHarian::Terlambat => 'terlambat',
                StatusHarian::PulangCepat => 'pulang cepat',
                StatusHarian::TidakCheckout => 'tidak check out',
                StatusHarian::Izin => 'izin',
                StatusHarian::Sakit => 'sakit',
                StatusHarian::Cuti => 'cuti',
                StatusHarian::Alpa => 'alpa',
                default => null,
            };
            if ($kunci) {
                $hasil[$kunci] = ($hasil[$kunci] ?? 0) + 1;
            }
        }

        return $hasil;
    }
}
