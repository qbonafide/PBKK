@php use App\Support\Format; @endphp
<x-layout::admin judul="Hari libur">
    <div class="pk-judul-hal">
        <div>
            <h1>Hari libur</h1>
            <p>Sabtu dan Minggu sudah otomatis libur. Tambahkan libur nasional dan cuti bersama di sini.</p>
        </div>
        <a href="{{ route('admin.hari-libur.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah hari libur</a>
    </div>
    <section class="pk-panel pk-panel--rapat">
        <nav class="pk-tab" aria-label="Tahun">
            @foreach ($daftarTahun as $t)
                <a href="{{ route('admin.hari-libur.index', ['tahun' => $t]) }}" @if ($t === $tahun) aria-current="page" @endif>{{ $t }}</a>
            @endforeach
        </nav>
        <div class="pk-tabel-wadah">
            <table class="table table-hover pk-tabel">
                <thead><tr><th scope="col">Tanggal</th><th scope="col">Keterangan</th><th scope="col" class="aksi"><span class="visually-hidden">Aksi</span></th></tr></thead>
                <tbody>
                    @forelse ($hariLibur as $h)
                        <tr>
                            <td class="tnum text-nowrap">{{ Format::tanggal($h->tanggal) }}</td>
                            <td>{{ $h->keterangan }}</td>
                            <td class="aksi">
                                <a href="{{ route('admin.hari-libur.edit', $h) }}" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Ubah" aria-label="Ubah {{ $h->keterangan }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                <form method="POST" action="{{ route('admin.hari-libur.destroy', $h) }}" class="d-inline" data-konfirmasi="Hapus hari libur {{ $h->keterangan }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Hapus" aria-label="Hapus {{ $h->keterangan }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><x-empty-state pesan="Belum ada hari libur di tahun {{ $tahun }}." ikon="calendar-x" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($hariLibur->hasPages())<div class="pk-paginasi">{{ $hariLibur->links() }}</div>@endif
    </section>
</x-layout::admin>
