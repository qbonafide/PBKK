@php use App\Support\Format; @endphp
<x-layout::admin :judul="$karyawan->user->name">
    <a href="{{ route('admin.karyawan.index') }}" class="pk-kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i>Karyawan</a>
    <div class="pk-judul-hal">
        <div>
            <h1>{{ $karyawan->user->name }}</h1>
            <p>{{ $karyawan->jabatan->nama }} · {{ $karyawan->departemen->nama }} ·
                @if ($karyawan->user->aktif)<span class="pk-titik pk-titik--ok">Aktif</span>@else<span class="pk-titik pk-titik--muted">Nonaktif</span>@endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.karyawan.edit', $karyawan) }}" class="btn btn-light"><i class="bi bi-pencil" aria-hidden="true"></i>Ubah</a>
            <form method="POST" action="{{ route('admin.karyawan.reset-password', $karyawan) }}" data-konfirmasi="Atur ulang password {{ $karyawan->user->name }}? Password lama tidak bisa dipakai lagi.">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-light"><i class="bi bi-key" aria-hidden="true"></i>Atur ulang password</button>
            </form>
            <form method="POST" action="{{ route('admin.karyawan.aktif', $karyawan) }}"
                  @if ($karyawan->user->aktif) data-konfirmasi="Nonaktifkan {{ $karyawan->user->name }}? Akunnya tidak bisa login sampai diaktifkan lagi." @endif>
                @csrf
                @method('PATCH')
                <button type="submit" class="btn {{ $karyawan->user->aktif ? 'btn-outline-danger' : 'btn-outline-primary' }}">{{ $karyawan->user->aktif ? 'Nonaktifkan' : 'Aktifkan kembali' }}</button>
            </form>
        </div>
    </div>

    @if (session('password_awal'))
        <div class="pk-catatan pk-catatan--warn mb-4" role="alert">
            <strong>Password awal:</strong> <code class="fs-6 tnum">{{ session('password_awal') }}</code><br>
            Catat dan berikan ke karyawan sekarang. Password ini tidak akan ditampilkan lagi; karyawan wajib menggantinya saat login pertama.
        </div>
    @endif

    <div class="pk-grid-2">
        <section class="pk-panel pk-panel--rapat" aria-labelledby="judul-presensi">
            <div class="pk-panel__kepala">
                <h2 id="judul-presensi">Presensi 14 hari terakhir</h2>
                <a href="{{ route('admin.presensi.index', ['karyawan_id' => $karyawan->id, 'dari' => today()->subDays(30)->toDateString()]) }}" class="pk-small fw-semibold">Semua</a>
            </div>
            <div class="pk-tabel-wadah">
                <table class="table pk-tabel">
                    <thead><tr><th scope="col">Tanggal</th><th scope="col" class="waktu">Jam</th><th scope="col" class="kol-pita"><span class="visually-hidden">Pita hari</span></th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @forelse ($hari as $h)
                            <tr>
                                <td class="tnum text-nowrap">{{ Format::hariPendek($h->tanggal) }}</td>
                                <td class="waktu">{{ $h->presensi ? Format::rentangJam($h->presensi->jam_masuk, $h->presensi->jam_keluar) : '–' }}</td>
                                <td class="kol-pita"><x-pita-hari :presensi="$h->presensi" :shift="$karyawan->shift" :izin="$h->izin" :tanggal="$h->tanggal" :ringkas="true" /></td>
                                <td>
                                    <x-badge-status :status="$h->status" :titik="true" />
                                    @if ($h->status->value === 'alpa')
                                        <a class="pk-micro d-block" href="{{ route('admin.presensi.create', ['karyawan_id' => $karyawan->id, 'tanggal' => $h->tanggal->toDateString()]) }}">Tambah manual</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state pesan="Belum ada hari kerja dalam 14 hari terakhir." ikon="calendar3" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="d-flex flex-column gap-4">
            <section class="pk-panel" aria-labelledby="judul-data">
                <h2 id="judul-data" class="pk-panel__judul">Data karyawan</h2>
                <dl class="pk-dl">
                    <dt>NIP</dt><dd class="tnum">{{ $karyawan->nip }}</dd>
                    <dt>Email</dt><dd>{{ $karyawan->user->email }}</dd>
                    <dt>Nomor HP</dt><dd class="tnum">{{ $karyawan->no_hp ?? '–' }}</dd>
                    <dt>Shift</dt><dd>{{ $karyawan->shift->nama }} <span class="tnum">{{ Format::jamShift($karyawan->shift->jam_masuk) }}–{{ Format::jamShift($karyawan->shift->jam_pulang) }}</span></dd>
                    <dt>Bergabung</dt><dd>{{ Format::tanggalTanpaHari($karyawan->tanggal_bergabung) }}</dd>
                    <dt>Sisa cuti {{ today()->year }}</dt><dd>{{ $sisaCuti }} dari {{ $karyawan->jatah_cuti }} hari</dd>
                    <dt>Ganti password</dt><dd>{{ $karyawan->user->wajib_ganti_password ? 'Belum (masih password awal)' : 'Sudah' }}</dd>
                </dl>
            </section>
            <section class="pk-panel" aria-labelledby="judul-izin">
                <h2 id="judul-izin" class="pk-panel__judul">Pengajuan terakhir</h2>
                @if ($pengajuan->isEmpty())
                    <p class="pk-small pk-muted mb-0">Belum ada pengajuan.</p>
                @else
                    <ul class="list-unstyled pk-small mb-0">
                        @foreach ($pengajuan as $p)
                            <li class="d-flex justify-content-between gap-2 py-1">
                                <a href="{{ route('admin.izin.show', $p) }}">{{ $p->jenis->label() }} {{ Format::rentangTanggal($p->tanggal_mulai, $p->tanggal_selesai) }}</a>
                                <x-badge-status :status="$p->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layout::admin>
