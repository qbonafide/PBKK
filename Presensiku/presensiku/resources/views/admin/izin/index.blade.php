@php use App\Support\Format; @endphp
<x-layout::admin judul="Pengajuan izin">
    <div class="pk-judul-hal">
        <h1>Pengajuan izin</h1>
    </div>

    <section class="pk-panel pk-panel--rapat">
        <nav class="pk-tab" aria-label="Status pengajuan">
            @foreach ($tabs as $nilai => $teks)
                <a href="{{ route('admin.izin.index', array_filter(['tab' => $nilai] + $filter + [])) }}" @if ($tab === $nilai) aria-current="page" @endif>
                    {{ $teks }}
                    @if ($nilai === 'menunggu' && $jumlahMenunggu > 0)<span class="pk-badge pk-badge--sky">{{ $jumlahMenunggu }}</span>@endif
                </a>
            @endforeach
        </nav>
        <form method="GET" class="pk-filter" data-bebas>
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div>
                <label class="form-label" for="jenis">Jenis</label>
                <select class="form-select" id="jenis" name="jenis">
                    <option value="">Semua</option>
                    @foreach (\App\Enums\JenisIzin::cases() as $j)
                        <option value="{{ $j->value }}" @selected(($filter['jenis'] ?? null) === $j->value)>{{ $j->label() }}</option>
                    @endforeach
                </select>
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
            <div class="pk-filter__aksi">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                <a href="{{ route('admin.izin.index', ['tab' => $tab]) }}" class="pk-small fw-semibold">Reset</a>
            </div>
        </form>

        <div class="pk-tabel-wadah">
            <table class="table table-hover pk-tabel">
                <thead>
                    <tr>
                        <th scope="col">Karyawan</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col" class="angka">Hari kerja</th>
                        <th scope="col">Alasan</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="aksi"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengajuan as $p)
                        <tr>
                            <td class="nama">{{ $p->karyawan->user->name }}<small>{{ $p->karyawan->departemen->nama }}</small></td>
                            <td>{{ $p->jenis->label() }}</td>
                            <td class="tnum text-nowrap">{{ Format::rentangTanggal($p->tanggal_mulai, $p->tanggal_selesai) }}</td>
                            <td class="angka">{{ $p->jumlah_hari_kerja }}</td>
                            <td class="pk-muted" style="max-width: 18rem">{{ \Illuminate\Support\Str::limit($p->alasan, 60) }}</td>
                            <td>
                                <x-badge-status :status="$p->status" />
                                @if ($p->lampiran)<i class="bi bi-paperclip pk-muted ms-1" aria-label="Ada lampiran"></i>@endif
                            </td>
                            <td class="aksi">
                                <a href="{{ route('admin.izin.show', $p) }}" class="btn btn-light btn-sm">{{ $p->status->value === 'menunggu' ? 'Tinjau' : 'Detail' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty-state :pesan="$tab === 'menunggu' ? 'Tidak ada pengajuan yang menunggu.' : 'Tidak ada pengajuan yang cocok dengan filter ini.'" ikon="envelope-paper" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pengajuan->hasPages())
            <div class="pk-paginasi">{{ $pengajuan->links() }}</div>
        @endif
    </section>
</x-layout::admin>
