<?php

namespace App\Services;

use App\Enums\JenisIzin;
use App\Enums\StatusIzin;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\User;
use App\Support\Format;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan pengajuan izin, sakit, dan cuti (PRD §4.3, I-1 sampai I-7).
 */
class IzinService
{
    /** I-1: sakit boleh mundur paling jauh 7 hari. */
    public const SAKIT_MUNDUR_MAKS = 7;

    public function __construct(private KalenderKerja $kalender) {}

    /**
     * @param  array{jenis: string, tanggal_mulai: string, tanggal_selesai: string, alasan: string}  $data
     *
     * @throws ValidationException
     */
    public function ajukan(Karyawan $karyawan, array $data, ?UploadedFile $lampiran): PengajuanIzin
    {
        $jenis = JenisIzin::from($data['jenis']);
        $mulai = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::parse($data['tanggal_selesai'])->startOfDay();

        // I-1
        $this->cekBatasTanggal($jenis, $mulai);

        $jumlah = $this->kalender->jumlahHariKerja($mulai, $selesai);
        if ($jumlah === 0) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Rentang tanggal ini tidak berisi hari kerja. Pilih tanggal di hari kerja.',
            ]);
        }

        // Lampiran wajib untuk sakit lebih dari 1 hari kerja (P1).
        if ($jenis === JenisIzin::Sakit && $jumlah > 1 && ! $lampiran) {
            throw ValidationException::withMessages([
                'lampiran' => 'Sakit lebih dari 1 hari kerja wajib melampirkan surat dokter.',
            ]);
        }

        return DB::transaction(function () use ($karyawan, $jenis, $mulai, $selesai, $jumlah, $data, $lampiran) {
            // Kunci baris karyawan supaya dua pengajuan bersamaan tidak lolos cek tumpang tindih/jatah.
            Karyawan::whereKey($karyawan->id)->lockForUpdate()->first();

            // I-2
            $bentrok = $karyawan->pengajuanIzin()
                ->aktif()
                ->beririsan($mulai->toDateString(), $selesai->toDateString())
                ->first();
            if ($bentrok) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Tanggal ini bertabrakan dengan pengajuan '.mb_strtolower($bentrok->jenis->label())
                        .' '.Format::rentangTanggal($bentrok->tanggal_mulai, $bentrok->tanggal_selesai)
                        .' yang '.mb_strtolower($bentrok->status->label()).'.',
                ]);
            }

            // I-3
            if ($jenis === JenisIzin::Cuti) {
                $tersedia = $this->cutiTersedia($karyawan, $mulai->year);
                if ($jumlah > $tersedia) {
                    throw ValidationException::withMessages([
                        'tanggal_selesai' => "Sisa cuti kamu {$tersedia} hari, pengajuan ini butuh {$jumlah} hari kerja.",
                    ]);
                }
            }

            $path = $lampiran?->store("lampiran-izin/{$karyawan->id}", 'local');

            return $karyawan->pengajuanIzin()->create([
                'jenis' => $jenis,
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_selesai' => $selesai->toDateString(),
                'jumlah_hari_kerja' => $jumlah,
                'alasan' => $data['alasan'],
                'lampiran' => $path,
                'status' => StatusIzin::Menunggu,
            ]);
        });
    }

    /**
     * I-4: batalkan selama masih menunggu.
     *
     * @throws ValidationException
     */
    public function batalkan(PengajuanIzin $pengajuan): PengajuanIzin
    {
        $this->pastikanMenunggu($pengajuan);
        $pengajuan->update(['status' => StatusIzin::Dibatalkan]);

        return $pengajuan;
    }

    /**
     * Setujui. I-5, I-7 (butuh konfirmasi bila tanggal sudah punya presensi).
     *
     * @throws ValidationException
     */
    public function setujui(PengajuanIzin $pengajuan, User $admin, ?string $catatan, bool $konfirmasi = false): PengajuanIzin
    {
        $this->pastikanMenunggu($pengajuan);

        $bentrok = $this->presensiDalamRentang($pengajuan);
        if ($bentrok > 0 && ! $konfirmasi) {
            throw ValidationException::withMessages([
                'konfirmasi' => "Karyawan ini sudah punya {$bentrok} presensi di rentang tanggal tersebut. Centang konfirmasi untuk tetap menyetujui.",
            ]);
        }

        if ($pengajuan->jenis === JenisIzin::Cuti) {
            $sisa = $this->sisaCuti($pengajuan->karyawan, $pengajuan->tanggal_mulai->year);
            if ($pengajuan->jumlah_hari_kerja > $sisa) {
                throw ValidationException::withMessages([
                    'konfirmasi' => "Sisa cuti karyawan ini {$sisa} hari, pengajuan butuh {$pengajuan->jumlah_hari_kerja} hari kerja.",
                ]);
            }
        }

        $pengajuan->update([
            'status' => StatusIzin::Disetujui,
            'catatan_admin' => $catatan ?: null,
            'ditinjau_oleh' => $admin->id,
            'ditinjau_pada' => now(),
        ]);

        return $pengajuan;
    }

    /**
     * Tolak dengan catatan wajib (I-6, dicek di Form Request).
     *
     * @throws ValidationException
     */
    public function tolak(PengajuanIzin $pengajuan, User $admin, string $catatan): PengajuanIzin
    {
        $this->pastikanMenunggu($pengajuan);

        $pengajuan->update([
            'status' => StatusIzin::Ditolak,
            'catatan_admin' => $catatan,
            'ditinjau_oleh' => $admin->id,
            'ditinjau_pada' => now(),
        ]);

        return $pengajuan;
    }

    /** Hari cuti yang sudah disetujui di tahun tertentu. */
    public function cutiTerpakai(Karyawan $karyawan, int $tahun): int
    {
        return (int) $karyawan->pengajuanIzin()
            ->disetujui()
            ->where('jenis', JenisIzin::Cuti)
            ->whereYear('tanggal_mulai', $tahun)
            ->sum('jumlah_hari_kerja');
    }

    /** Sisa jatah cuti: jatah dikurangi cuti disetujui. */
    public function sisaCuti(Karyawan $karyawan, int $tahun): int
    {
        return max(0, $karyawan->jatah_cuti - $this->cutiTerpakai($karyawan, $tahun));
    }

    /** Jatah yang masih bisa diajukan: sisa dikurangi cuti yang sedang menunggu. */
    public function cutiTersedia(Karyawan $karyawan, int $tahun): int
    {
        $menunggu = (int) $karyawan->pengajuanIzin()
            ->where('status', StatusIzin::Menunggu)
            ->where('jenis', JenisIzin::Cuti)
            ->whereYear('tanggal_mulai', $tahun)
            ->sum('jumlah_hari_kerja');

        return max(0, $this->sisaCuti($karyawan, $tahun) - $menunggu);
    }

    /** Jumlah presensi karyawan di rentang pengajuan (I-7). */
    public function presensiDalamRentang(PengajuanIzin $pengajuan): int
    {
        return Presensi::where('karyawan_id', $pengajuan->karyawan_id)
            ->whereDate('tanggal', '>=', $pengajuan->tanggal_mulai)
            ->whereDate('tanggal', '<=', $pengajuan->tanggal_selesai)
            ->count();
    }

    /** I-1: izin & cuti minimal hari ini; sakit mundur paling jauh 7 hari. */
    private function cekBatasTanggal(JenisIzin $jenis, Carbon $mulai): void
    {
        $hariIni = today();

        if ($jenis === JenisIzin::Sakit) {
            $batas = $hariIni->copy()->subDays(self::SAKIT_MUNDUR_MAKS);
            if ($mulai->lt($batas)) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Pengajuan sakit paling jauh 7 hari ke belakang, yaitu mulai '.Format::tanggalTanpaHari($batas).'.',
                ]);
            }

            return;
        }

        if ($mulai->lt($hariIni)) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Pengajuan '.mb_strtolower($jenis->label()).' paling cepat untuk hari ini.',
            ]);
        }
    }

    /** I-5: status final tidak bisa diubah. */
    private function pastikanMenunggu(PengajuanIzin $pengajuan): void
    {
        if ($pengajuan->status->final()) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan ini sudah '.mb_strtolower($pengajuan->status->label()).' dan tidak bisa diubah lagi.',
            ]);
        }
    }
}
