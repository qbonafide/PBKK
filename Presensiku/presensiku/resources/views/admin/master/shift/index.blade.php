@php use App\Support\Format; @endphp
<x-layout::admin judul="Shift">
    <div class="pk-judul-hal">
        <h1>Shift</h1>
        <a href="{{ route('admin.shift.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah shift</a>
    </div>
    <section class="pk-panel pk-panel--rapat">
        <div class="pk-tabel-wadah">
            <table class="table table-hover pk-tabel">
                <thead><tr><th scope="col">Nama</th><th scope="col" class="waktu">Masuk</th><th scope="col" class="waktu">Pulang</th><th scope="col" class="angka">Toleransi</th><th scope="col" class="kol-pita"><span class="visually-hidden">Jendela jadwal</span></th><th scope="col" class="angka">Karyawan</th><th scope="col" class="aksi"><span class="visually-hidden">Aksi</span></th></tr></thead>
                <tbody>
                    @forelse ($shift as $s)
                        <tr>
                            <td class="fw-semibold">{{ $s->nama }}</td>
                            <td class="waktu">{{ Format::jamShift($s->jam_masuk) }}</td>
                            <td class="waktu">{{ Format::jamShift($s->jam_pulang) }}</td>
                            <td class="angka">{{ $s->toleransi_menit }} menit</td>
                            <td class="kol-pita"><x-pita-hari :shift="$s" :tanggal="today()->subYear()" :ringkas="true" /></td>
                            <td class="angka">{{ $s->karyawan_count }}</td>
                            <td class="aksi">
                                <a href="{{ route('admin.shift.edit', $s) }}" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Ubah" aria-label="Ubah shift {{ $s->nama }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                <form method="POST" action="{{ route('admin.shift.destroy', $s) }}" class="d-inline" data-konfirmasi="Hapus shift {{ $s->nama }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ikon" data-bs-toggle="tooltip" data-bs-title="Hapus" aria-label="Hapus shift {{ $s->nama }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty-state pesan="Belum ada shift. Tambahkan minimal satu sebelum membuat akun karyawan." ikon="clock" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($shift->hasPages())<div class="pk-paginasi">{{ $shift->links() }}</div>@endif
    </section>
    <p class="pk-small pk-muted mt-3">Mengubah jam shift hanya berlaku untuk presensi berikutnya. Status presensi yang sudah tercatat tidak berubah.</p>
</x-layout::admin>
