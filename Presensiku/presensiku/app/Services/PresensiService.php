<?php

namespace App\Services;

use App\Enums\JenisIzin;
use App\Enums\StatusHarian;
use App\Enums\StatusKeluar;
use App\Enums\StatusMasuk;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Shift;
use App\Models\User;
use App\Support\Format;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan check in / check out (PRD §4.2, R-1 sampai R-10) dan koreksi admin.
 * Waktu selalu now() di server; tidak pernah dari request.
 */
class PresensiService
{
    /** R-3: check in dibuka 2 jam sebelum jam masuk shift. */
    public const JAM_BUKA_SEBELUM_SHIFT = 2;

    public function __construct(private KalenderKerja $kalender) {}

    /**
     * Kondisi beranda karyawan untuk tanggal hari ini.
     */
    public function kondisiHariIni(Karyawan $karyawan, ?CarbonInterface $sekarang = null): KondisiHariIni
    {
        $sekarang = Carbon::instance($sekarang ?? now());
        $hari = $sekarang->copy()->startOfDay();
        $shift = $karyawan->shift;

        $presensi = $karyawan->presensi()->whereDate('tanggal', $hari)->first();
        $libur = $this->kalender->keteranganLibur($hari);
        $izin = $this->izinDisetujuiPada($karyawan, $hari);
        $buka = $shift->masukPada($hari)->subHours(self::JAM_BUKA_SEBELUM_SHIFT);

        return new KondisiHariIni(
            sekarang: $sekarang,
            shift: $shift,
            presensi: $presensi,
            libur: $libur,
            izin: $izin,
            jamBuka: $buka,
            terlaluPagi: $sekarang->lt($buka),
        );
    }

    /**
     * Check in. R-1, R-2, R-3, R-4, R-6, R-7, R-9, R-10.
     *
     * @throws ValidationException
     */
    public function checkIn(Karyawan $karyawan, ?string $ip, ?string $userAgent): Presensi
    {
        $sekarang = now();
        $hari = $sekarang->copy()->startOfDay();
        $shift = $karyawan->shift;

        // R-7: hari libur
        if ($libur = $this->kalender->keteranganLibur($hari)) {
            $this->gagal("Hari ini libur ({$libur}). Check in tidak dibuka.");
        }

        // R-6: izin/sakit/cuti disetujui
        if ($izin = $this->izinDisetujuiPada($karyawan, $hari)) {
            $this->gagal('Kamu sedang '.mb_strtolower($izin->jenis->label()).' hari ini, jadi tidak perlu check in.');
        }

        // R-3: jendela check in
        $buka = $shift->masukPada($hari)->subHours(self::JAM_BUKA_SEBELUM_SHIFT);
        if ($sekarang->lt($buka)) {
            $this->gagal('Check in dibuka pukul '.Format::jam($buka).'.');
        }

        [$status, $menit] = $this->hitungStatusMasuk($shift, $sekarang);

        try {
            // R-9: transaksi + lockForUpdate; R-1: unique index sebagai pengaman terakhir.
            return DB::transaction(function () use ($karyawan, $hari, $sekarang, $status, $menit, $ip, $userAgent) {
                $ada = Presensi::query()
                    ->where('karyawan_id', $karyawan->id)
                    ->whereDate('tanggal', $hari)
                    ->lockForUpdate()
                    ->first();

                if ($ada) {
                    $this->gagalSudahCheckIn($ada);
                }

                return Presensi::create([
                    'karyawan_id' => $karyawan->id,
                    'tanggal' => $hari->toDateString(),
                    'jam_masuk' => $sekarang,
                    'status_masuk' => $status,
                    'menit_terlambat' => $menit,
                    'ip_masuk' => $ip,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $this->gagalSudahCheckIn(
                Presensi::where('karyawan_id', $karyawan->id)->whereDate('tanggal', $hari)->first()
            );
        }
    }

    /**
     * Check out. R-5, R-9, R-10.
     *
     * @throws ValidationException
     */
    public function checkOut(Karyawan $karyawan, ?string $ip): Presensi
    {
        $sekarang = now();
        $hari = $sekarang->copy()->startOfDay();
        $shift = $karyawan->shift;

        return DB::transaction(function () use ($karyawan, $hari, $sekarang, $shift, $ip) {
            $presensi = Presensi::query()
                ->where('karyawan_id', $karyawan->id)
                ->whereDate('tanggal', $hari)
                ->lockForUpdate()
                ->first();

            if (! $presensi) {
                $this->gagal('Kamu belum check in hari ini.');
            }
            if ($presensi->jam_keluar !== null) {
                $this->gagal('Kamu sudah check out hari ini pukul '.Format::jam($presensi->jam_keluar).'.');
            }

            $presensi->update([
                'jam_keluar' => $sekarang,
                'status_keluar' => $this->hitungStatusKeluar($shift, $sekarang),
                'ip_keluar' => $ip,
            ]);

            return $presensi;
        });
    }

    /**
     * Koreksi admin: ubah jam masuk/keluar dengan alasan. Status dihitung ulang.
     */
    public function koreksi(Presensi $presensi, string $jamMasuk, ?string $jamKeluar, string $alasan, User $admin): Presensi
    {
        $tanggal = $presensi->tanggal->toDateString();
        $shift = $presensi->karyawan->shift;

        $masuk = Carbon::parse("{$tanggal} {$jamMasuk}");
        $keluar = $jamKeluar ? Carbon::parse("{$tanggal} {$jamKeluar}") : null;

        [$status, $menit] = $this->hitungStatusMasuk($shift, $masuk);

        $presensi->update([
            'jam_masuk' => $masuk,
            'jam_keluar' => $keluar,
            'status_masuk' => $status,
            'menit_terlambat' => $menit,
            'status_keluar' => $keluar ? $this->hitungStatusKeluar($shift, $keluar) : null,
            'dikoreksi_oleh' => $admin->id,
            'alasan_koreksi' => $alasan,
            'dikoreksi_pada' => now(),
        ]);

        return $presensi;
    }

    /**
     * Tambah presensi manual oleh admin (P1), mis. karyawan lupa check in.
     *
     * @throws ValidationException
     */
    public function tambahManual(Karyawan $karyawan, string $tanggal, string $jamMasuk, ?string $jamKeluar, string $alasan, User $admin): Presensi
    {
        if (Presensi::where('karyawan_id', $karyawan->id)->whereDate('tanggal', $tanggal)->exists()) {
            throw ValidationException::withMessages([
                'tanggal' => 'Karyawan ini sudah punya presensi di tanggal tersebut. Pakai koreksi untuk mengubahnya.',
            ]);
        }

        $shift = $karyawan->shift;
        $masuk = Carbon::parse("{$tanggal} {$jamMasuk}");
        $keluar = $jamKeluar ? Carbon::parse("{$tanggal} {$jamKeluar}") : null;
        [$status, $menit] = $this->hitungStatusMasuk($shift, $masuk);

        return Presensi::create([
            'karyawan_id' => $karyawan->id,
            'tanggal' => $tanggal,
            'jam_masuk' => $masuk,
            'jam_keluar' => $keluar,
            'status_masuk' => $status,
            'menit_terlambat' => $menit,
            'status_keluar' => $keluar ? $this->hitungStatusKeluar($shift, $keluar) : null,
            'dikoreksi_oleh' => $admin->id,
            'alasan_koreksi' => $alasan,
            'dikoreksi_pada' => now(),
        ]);
    }

    /**
     * R-4: terlambat jika jam_masuk > shift.jam_masuk + toleransi.
     * Menit terlambat dihitung dari batas toleransi (08.12 dengan batas 08.05 = 7 menit).
     *
     * @return array{0: StatusMasuk, 1: int}
     */
    public function hitungStatusMasuk(Shift $shift, CarbonInterface $jamMasuk): array
    {
        $batas = $shift->masukPada($jamMasuk)->addMinutes($shift->toleransi_menit);

        if ($jamMasuk->gt($batas)) {
            $menit = max(1, (int) floor($batas->diffInSeconds($jamMasuk) / 60));

            return [StatusMasuk::Terlambat, $menit];
        }

        return [StatusMasuk::TepatWaktu, 0];
    }

    /** R-5: pulang cepat jika jam_keluar < shift.jam_pulang. */
    public function hitungStatusKeluar(Shift $shift, CarbonInterface $jamKeluar): StatusKeluar
    {
        return $jamKeluar->lt($shift->pulangPada($jamKeluar)) ? StatusKeluar::PulangCepat : StatusKeluar::Normal;
    }

    /**
     * Status tampilan satu hari (dihitung saat dibaca, tidak disimpan).
     */
    public function statusHarian(?Presensi $presensi, ?PengajuanIzin $izin, CarbonInterface $tanggal, bool $hariKerja): StatusHarian
    {
        if ($presensi) {
            if ($presensi->jam_keluar === null) {
                return $tanggal->lt(today()) ? StatusHarian::TidakCheckout : StatusHarian::SedangBekerja;
            }
            if ($presensi->status_masuk === StatusMasuk::Terlambat) {
                return StatusHarian::Terlambat;
            }
            if ($presensi->status_keluar === StatusKeluar::PulangCepat) {
                return StatusHarian::PulangCepat;
            }

            return StatusHarian::TepatWaktu;
        }

        if ($izin) {
            return match ($izin->jenis) {
                JenisIzin::Izin => StatusHarian::Izin,
                JenisIzin::Sakit => StatusHarian::Sakit,
                JenisIzin::Cuti => StatusHarian::Cuti,
            };
        }

        if (! $hariKerja) {
            return StatusHarian::Libur;
        }

        return $tanggal->lt(today()) ? StatusHarian::Alpa : StatusHarian::BelumHadir;
    }

    public function izinDisetujuiPada(Karyawan $karyawan, CarbonInterface $tanggal): ?PengajuanIzin
    {
        $t = $tanggal->toDateString();

        return $karyawan->pengajuanIzin()->disetujui()->beririsan($t, $t)->first();
    }

    /** @throws ValidationException */
    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['presensi' => $pesan]);
    }

    /** @throws ValidationException */
    private function gagalSudahCheckIn(?Presensi $presensi): never
    {
        $jam = $presensi ? ' pukul '.Format::jam($presensi->jam_masuk) : '';

        $this->gagal("Kamu sudah check in hari ini{$jam}.");
    }
}
