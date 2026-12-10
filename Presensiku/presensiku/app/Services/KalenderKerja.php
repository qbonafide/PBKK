<?php

namespace App\Services;

use App\Models\HariLibur;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu-satunya tempat logika hari kerja: Senin–Jumat dikurangi hari_libur.
 * Dipakai presensi, perhitungan hari cuti, dan rekap.
 */
class KalenderKerja
{
    /** @var array<int, array<string, string>> libur per tahun: [tahun => [Y-m-d => keterangan]] */
    private array $cache = [];

    public function adalahHariKerja(CarbonInterface|string $tanggal): bool
    {
        return $this->keteranganLibur($tanggal) === null;
    }

    /**
     * Keterangan kenapa tanggal bukan hari kerja, atau null kalau hari kerja.
     * Contoh: "Natal", "Sabtu", "Minggu".
     */
    public function keteranganLibur(CarbonInterface|string $tanggal): ?string
    {
        $t = $this->tanggal($tanggal);
        $libur = $this->liburTahun($t->year)[$t->toDateString()] ?? null;

        if ($libur !== null) {
            return $libur;
        }
        if ($t->isWeekend()) {
            return $t->translatedFormat('l');
        }

        return null;
    }

    /**
     * Daftar hari kerja dalam rentang (inklusif).
     *
     * @return Collection<int, Carbon>
     */
    public function hariKerjaAntara(CarbonInterface|string $mulai, CarbonInterface|string $selesai): Collection
    {
        $a = $this->tanggal($mulai);
        $b = $this->tanggal($selesai);

        if ($a->gt($b)) {
            return collect();
        }

        return collect(CarbonPeriod::create($a, $b))
            ->map(fn ($d) => Carbon::parse($d->toDateString()))
            ->filter(fn (Carbon $d) => $this->adalahHariKerja($d))
            ->values();
    }

    public function jumlahHariKerja(CarbonInterface|string $mulai, CarbonInterface|string $selesai): int
    {
        return $this->hariKerjaAntara($mulai, $selesai)->count();
    }

    /**
     * N hari kerja terakhir sampai (dan termasuk) tanggal tertentu, urut lama ke baru.
     *
     * @return Collection<int, Carbon>
     */
    public function hariKerjaTerakhir(int $jumlah, CarbonInterface|string|null $sampai = null): Collection
    {
        $t = $this->tanggal($sampai ?? today());
        $hasil = [];
        $batas = 0;

        while (count($hasil) < $jumlah && $batas < 400) {
            if ($this->adalahHariKerja($t)) {
                $hasil[] = $t->copy();
            }
            $t = $t->copy()->subDay();
            $batas++;
        }

        return collect(array_reverse($hasil));
    }

    /** Lupakan cache libur (dipanggil saat tabel hari_libur berubah). */
    public function lupakan(): void
    {
        $this->cache = [];
    }

    /** @return array<string, string> */
    private function liburTahun(int $tahun): array
    {
        return $this->cache[$tahun] ??= HariLibur::query()
            ->whereYear('tanggal', $tahun)
            ->get(['tanggal', 'keterangan'])
            ->mapWithKeys(fn (HariLibur $h) => [$h->tanggal->toDateString() => $h->keterangan])
            ->all();
    }

    private function tanggal(CarbonInterface|string $nilai): Carbon
    {
        return Carbon::parse($nilai instanceof CarbonInterface ? $nilai->toDateString() : $nilai)->startOfDay();
    }
}
