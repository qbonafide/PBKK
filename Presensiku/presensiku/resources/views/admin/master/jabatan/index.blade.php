<x-layout::admin judul="Jabatan">
    <div class="pk-judul-hal">
        <h1>Jabatan</h1>
        <a href="{{ route('admin.jabatan.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah jabatan</a>
    </div>
    <section class="pk-panel pk-panel--rapat">
        <div class="pk-tabel-wadah">
            <table class="table table-hover pk-tabel">
                <thead><tr><th scope="col">Nama</th><th scope="col" class="angka">Karyawan</th><th scope="col" class="aksi"><span class="visually-hidden">Aksi</span></th></tr></thead>
                <tbody>
                    @forelse ($jabatan as $j)
                        <tr>
                            <td>{{ $j->nama }}</td>
                            <td class="angka">{{ $j->karyawan_count }}</td>
                            <td class="aksi">
                                <a href="{{ route('admin.jabatan.edit', $j) }}" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Ubah" aria-label="Ubah {{ $j->nama }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                <form method="POST" action="{{ route('admin.jabatan.destroy', $j) }}" class="d-inline" data-konfirmasi="Hapus jabatan {{ $j->nama }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Hapus" aria-label="Hapus {{ $j->nama }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><x-empty-state pesan="Belum ada jabatan." ikon="person-badge" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($jabatan->hasPages())<div class="pk-paginasi">{{ $jabatan->links() }}</div>@endif
    </section>
</x-layout::admin>
