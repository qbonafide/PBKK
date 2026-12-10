@php use App\Support\Format; @endphp
<x-layout::admin judul="Data presensi">
    <div class="pk-judul-hal">
        <div>
            <h1>Data presensi</h1>
            <p>{{ Format::tanggalTanpaHari($filter['dari']) }} sampai {{ Format::tanggalTanpaHari($filter['sampai']) }} · {{ $presensi->total() }} catatan</p>
        </div>
        <a href="{{ route('admin.presensi.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah presensi manual</a>
    </div>

    <section class="pk-panel pk-panel--rapat">
        <form method="GET" class="pk-filter" data-bebas>
            <div>
                <label class="form-label" for="dari">Dari</label>
                <input type="date" class="form-control @error('dari') is-invalid @enderror" id="dari" name="dari" value="{{ $filter['dari'] }}">
            </div>
            <div>
                <label class="form-label" for="sampai">Sampai</label>
                <input type="date" class="form-control @error('sampai') is-invalid @enderror" id="sampai" name="sampai" value="{{ $filter['sampai'] }}">
            </div>
            <div>
                <label class="form-label" for="departemen_id">Departemen</label>
                <select class="form-select" id="departemen_id" name="departemen_id">
                    <option value="">Semua</option>
                    @foreach ($departemen as $d)
                        <option value="{{ $d->id }}" @selected(($filter['departemen_id'] ?? null) == $d->id)>{{ $d->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="karyawan_id">Karyawan</label>
                <select class="form-select" id="karyawan_id" name="karyawan_id">
                    <option value="">Semua</option>
                    @foreach ($karyawan as $k)
                        <option value="{{ $k->id }}" @selected(($filter['karyawan_id'] ?? null) == $k->id)>{{ $k->user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua</option>
                    @foreach ($statusFilter as $nilai => $teks)
                        <option value="{{ $nilai }}" @selected(($filter['status'] ?? null) === $nilai)>{{ $teks }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pk-filter__aksi">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                <a href="{{ route('admin.presensi.index') }}" class="pk-small fw-semibold">Reset</a>
            </div>
            @if ($errors->hasAny(['dari', 'sampai']))
                <div class="w-100 pk-error" role="alert">{{ $errors->first('dari') ?: $errors->first('sampai') }}</div>
            @endif
        </form>

        <div class="pk-tabel-wadah">
            <table class="table table-hover pk-tabel">
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Nama</th>
                        <th scope="col">Departemen</th>
                        <th scope="col" class="waktu">Masuk</th>
                        <th scope="col" class="waktu">Keluar</th>
                        <th scope="col" class="kol-pita"><span class="visually-hidden">Pita hari</span></th>
                        <th scope="col">Status</th>
                        <th scope="col" class="aksi"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($presensi as $p)
                        @php $status = app(\App\Services\PresensiService::class)->statusHarian($p, null, $p->tanggal, true); @endphp
                        <tr>
                            <td class="tnum text-nowrap">{{ Format::tanggalPendek($p->tanggal) }}<small class="d-block pk-muted">{{ $p->tanggal->translatedFormat('l') }}</small></td>
                            <td class="nama">{{ $p->karyawan->user->name }}<small>{{ $p->karyawan->nip }}</small></td>
                            <td class="pk-muted">{{ $p->karyawan->departemen->nama }}</td>
                            <td class="waktu">{{ Format::jam($p->jam_masuk) }}@if ($p->menit_terlambat)<small class="d-block pk-teks-warn">+{{ $p->menit_terlambat }} mnt</small>@endif</td>
                            <td class="waktu">{{ Format::jam($p->jam_keluar) }}</td>
                            <td class="kol-pita"><x-pita-hari :presensi="$p" :shift="$p->karyawan->shift" :ringkas="true" /></td>
                            <td>
                                <x-badge-status :status="$status" :titik="true" />
                                @if ($p->dikoreksi_pada)<small class="d-block pk-muted">dikoreksi</small>@endif
                            </td>
                            <td class="aksi">
                                <a href="{{ route('admin.presensi.show', $p) }}" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Detail dan koreksi" aria-label="Detail dan koreksi presensi {{ $p->karyawan->user->name }} {{ Format::tanggalPendek($p->tanggal) }}">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty-state pesan="Tidak ada presensi yang cocok dengan filter ini." ikon="search" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($presensi->hasPages())
            <div class="pk-paginasi">{{ $presensi->links() }}</div>
        @endif
    </section>
</x-layout::admin>
