@php use App\Support\Format; $q = array_filter($filter); @endphp
<x-layout::admin judul="Rekap bulanan">
    <div class="pk-judul-hal">
        <div>
            <h1>Rekap {{ Format::bulan($bulan) }}</h1>
            <p>{{ $departemenDipilih ? $departemenDipilih->nama : 'Semua departemen' }} · {{ $hariKerjaBulan }} hari kerja · {{ $rekap->count() }} karyawan aktif</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.laporan.pdf', $q) }}" class="btn btn-primary"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>Unduh PDF</a>
            <a href="{{ route('admin.laporan.csv', $q) }}" class="btn btn-light"><i class="bi bi-filetype-csv" aria-hidden="true"></i>Unduh CSV</a>
            <a href="{{ route('admin.laporan.cetak', $q) }}" class="btn btn-light" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i>Versi cetak</a>
        </div>
    </div>

    <section class="pk-panel pk-panel--rapat">
        <form method="GET" class="pk-filter" data-bebas>
            <div>
                <label class="form-label" for="bulan">Bulan</label>
                <input type="month" class="form-control @error('bulan') is-invalid @enderror" id="bulan" name="bulan" value="{{ $filter['bulan'] }}" max="{{ today()->format('Y-m') }}">
            </div>
            <div>
                <label class="form-label" for="departemen_id">Departemen</label>
                <select class="form-select" id="departemen_id" name="departemen_id">
                    <option value="">Semua</option>
                    @foreach ($departemen as $d)
                        <option value="{{ $d->id }}" @selected($filter['departemen_id'] == $d->id)>{{ $d->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pk-filter__aksi">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                <a href="{{ route('admin.laporan.index') }}" class="pk-small fw-semibold">Reset</a>
            </div>
        </form>

        <div class="pk-tabel-wadah">
            <table class="table table-hover pk-tabel">
                <thead>
                    <tr>
                        <th scope="col">Karyawan</th>
                        <th scope="col" class="angka">Hari kerja</th>
                        <th scope="col" class="angka">Hadir</th>
                        <th scope="col" class="angka">Terlambat</th>
                        <th scope="col" class="angka">Pulang cepat</th>
                        <th scope="col" class="angka">Izin</th>
                        <th scope="col" class="angka">Sakit</th>
                        <th scope="col" class="angka">Cuti</th>
                        <th scope="col" class="angka">Alpa</th>
                        <th scope="col" class="angka">Tidak check out</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekap as $r)
                        <tr>
                            <td><a class="nama" href="{{ route('admin.presensi.index', ['karyawan_id' => $r['karyawan']->id, 'dari' => $bulan->toDateString(), 'sampai' => $bulan->copy()->endOfMonth()->min(today())->toDateString()]) }}">{{ $r['karyawan']->user->name }}</a><small class="d-block pk-muted">{{ $r['karyawan']->departemen->nama }}</small></td>
                            <td class="angka">{{ $r['hari_kerja'] }}</td>
                            <td class="angka">{{ $r['hadir'] }}</td>
                            <td class="angka">{{ $r['terlambat'] }}@if ($r['menit_terlambat'])<small class="d-block pk-muted">{{ $r['menit_terlambat'] }} menit</small>@endif</td>
                            <td class="angka">{{ $r['pulang_cepat'] }}</td>
                            <td class="angka">{{ $r['izin'] }}</td>
                            <td class="angka">{{ $r['sakit'] }}</td>
                            <td class="angka">{{ $r['cuti'] }}</td>
                            <td class="angka">@if ($r['alpa'])<span class="pk-teks-bad fw-semibold">{{ $r['alpa'] }}</span>@else 0 @endif</td>
                            <td class="angka">{{ $r['tidak_checkout'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><x-empty-state pesan="Tidak ada karyawan aktif untuk filter ini." ikon="file-earmark-bar-graph" /></td></tr>
                    @endforelse
                </tbody>
                @if ($rekap->isNotEmpty())
                    <tfoot>
                        <tr class="fw-semibold">
                            <td>Total</td>
                            <td class="angka">–</td>
                            @foreach (['hadir', 'terlambat', 'pulang_cepat', 'izin', 'sakit', 'cuti', 'alpa', 'tidak_checkout'] as $k)
                                <td class="angka">{{ $total[$k] }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
</x-layout::admin>
