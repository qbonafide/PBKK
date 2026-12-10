<x-layout::admin judul="Karyawan">
    <div class="pk-judul-hal">
        <div>
            <h1>Karyawan</h1>
            <p>{{ $karyawan->total() }} karyawan {{ $filter['status'] === 'semua' ? '' : $filter['status'] }}</p>
        </div>
        <a href="{{ route('admin.karyawan.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah karyawan</a>
    </div>

    <section class="pk-panel pk-panel--rapat">
        <form method="GET" class="pk-filter" data-bebas role="search">
            <div>
                <label class="form-label" for="q">Cari</label>
                <input type="search" class="form-control" id="q" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Nama, email, atau NIP">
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
                <label class="form-label" for="status">Status akun</label>
                <select class="form-select" id="status" name="status">
                    <option value="aktif" @selected($filter['status'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filter['status'] === 'nonaktif')>Nonaktif</option>
                    <option value="semua" @selected($filter['status'] === 'semua')>Semua</option>
                </select>
            </div>
            <div class="pk-filter__aksi">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                <a href="{{ route('admin.karyawan.index') }}" class="pk-small fw-semibold">Reset</a>
            </div>
        </form>

        <div class="pk-tabel-wadah">
            <table class="table table-hover pk-tabel">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">NIP</th>
                        <th scope="col">Departemen</th>
                        <th scope="col">Jabatan</th>
                        <th scope="col">Shift</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="aksi"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($karyawan as $k)
                        <tr>
                            <td><a class="nama" href="{{ route('admin.karyawan.show', $k) }}">{{ $k->user->name }}</a><small class="d-block pk-muted">{{ $k->user->email }}</small></td>
                            <td class="tnum">{{ $k->nip }}</td>
                            <td>{{ $k->departemen->nama }}</td>
                            <td>{{ $k->jabatan->nama }}</td>
                            <td>{{ $k->shift->nama }}</td>
                            <td>
                                @if ($k->user->aktif)
                                    <span class="pk-titik pk-titik--ok">Aktif</span>
                                @else
                                    <span class="pk-titik pk-titik--muted">Nonaktif</span>
                                @endif
                            </td>
                            <td class="aksi">
                                <a href="{{ route('admin.karyawan.edit', $k) }}" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Ubah" aria-label="Ubah {{ $k->user->name }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                <form method="POST" action="{{ route('admin.karyawan.aktif', $k) }}" class="d-inline"
                                      @if ($k->user->aktif) data-konfirmasi="Nonaktifkan {{ $k->user->name }}? Akunnya tidak bisa login sampai diaktifkan lagi." @endif>
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="{{ $k->user->aktif ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $k->user->aktif ? 'Nonaktifkan' : 'Aktifkan' }} {{ $k->user->name }}">
                                        <i class="bi bi-{{ $k->user->aktif ? 'person-slash' : 'person-check' }}" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">
                            <x-empty-state pesan="Tidak ada karyawan yang cocok dengan filter ini." ikon="people">
                                <a href="{{ route('admin.karyawan.create') }}" class="btn btn-outline-primary btn-sm">Tambah karyawan</a>
                            </x-empty-state>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($karyawan->hasPages())
            <div class="pk-paginasi">{{ $karyawan->links() }}</div>
        @endif
    </section>
</x-layout::admin>
