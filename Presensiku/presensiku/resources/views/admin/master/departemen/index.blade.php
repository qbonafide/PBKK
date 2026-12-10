<x-layout::admin judul="Departemen">
    <div class="pk-judul-hal">
        <h1>Departemen</h1>
        <a href="{{ route('admin.departemen.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah departemen</a>
    </div>
    <section class="pk-panel pk-panel--rapat">
        <div class="pk-tabel-wadah">
            <table class="table table-hover pk-tabel">
                <thead><tr><th scope="col">Kode</th><th scope="col">Nama</th><th scope="col" class="angka">Karyawan</th><th scope="col" class="aksi"><span class="visually-hidden">Aksi</span></th></tr></thead>
                <tbody>
                    @forelse ($departemen as $d)
                        <tr>
                            <td class="tnum fw-semibold">{{ $d->kode }}</td>
                            <td>{{ $d->nama }}</td>
                            <td class="angka">{{ $d->karyawan_count }}</td>
                            <td class="aksi">
                                <a href="{{ route('admin.departemen.edit', $d) }}" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Ubah" aria-label="Ubah {{ $d->nama }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                <form method="POST" action="{{ route('admin.departemen.destroy', $d) }}" class="d-inline" data-konfirmasi="Hapus departemen {{ $d->nama }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Hapus" aria-label="Hapus {{ $d->nama }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state pesan="Belum ada departemen. Tambahkan sebelum membuat akun karyawan." ikon="diagram-3" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($departemen->hasPages())<div class="pk-paginasi">{{ $departemen->links() }}</div>@endif
    </section>
</x-layout::admin>
