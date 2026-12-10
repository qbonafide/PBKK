@php use App\Support\Format; @endphp
<x-layout::admin judul="Dashboard">
    <div class="pk-judul-hal">
        <h1>Hari ini, {{ today()->translatedFormat('l j F') }}</h1>
        <span class="pk-small pk-muted">Diperbarui <time class="tnum" data-diperbarui>{{ Format::jam(now()) }}</time></span>
    </div>

    <section class="pk-panel mb-4" aria-label="Komposisi kehadiran hari ini" data-komposisi>
        @include('admin.partials.komposisi')
    </section>

    <div class="pk-dash mb-4">
        <section class="pk-panel pk-panel--rapat" aria-labelledby="judul-log">
            <div class="pk-panel__kepala">
                <h2 id="judul-log">Log presensi</h2>
                <a href="{{ route('admin.presensi.index', ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]) }}" class="pk-small fw-semibold">Lihat semua</a>
            </div>
            <div class="pk-tabel-wadah" data-log-url="{{ route('admin.dashboard.log') }}">
                <table class="table table-hover pk-tabel">
                    <thead>
                        <tr>
                            <th scope="col" class="waktu">Waktu</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Departemen</th>
                            <th scope="col" class="kol-pita">
                                <span class="visually-hidden">Pita hari</span>
                                <div class="pita__sumbu mb-0" aria-hidden="true">
                                    @foreach ([8, 12, 17] as $j)
                                        <span style="left: {{ round(($j - \App\View\Components\PitaHari::JAM_AWAL) / (\App\View\Components\PitaHari::JAM_AKHIR - \App\View\Components\PitaHari::JAM_AWAL) * 100, 2) }}%">{{ sprintf('%02d', $j) }}</span>
                                    @endforeach
                                </div>
                            </th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @include('admin.partials.log-presensi')
                    </tbody>
                </table>
            </div>
        </section>

        <section class="pk-panel pk-panel--rapat align-self-start" aria-labelledby="judul-menunggu">
            <div class="pk-panel__kepala">
                <h2 id="judul-menunggu">Menunggu ({{ $jumlahMenunggu }})</h2>
                <a href="{{ route('admin.izin.index') }}" class="pk-small fw-semibold">Semua</a>
            </div>
            @if ($menunggu->isEmpty())
                <x-empty-state pesan="Tidak ada pengajuan yang menunggu." ikon="check2-circle" />
            @else
                <ul class="pk-menunggu">
                    @foreach ($menunggu as $p)
                        <li>
                            <div class="d-flex justify-content-between gap-2">
                                <a href="{{ route('admin.izin.show', $p) }}" class="pk-menunggu__nama text-decoration-none">{{ $p->karyawan->user->name }}</a>
                                <span class="pk-small">{{ $p->jenis->label() }} {{ $p->jumlah_hari_kerja }} hr</span>
                            </div>
                            <div class="pk-menunggu__ket">{{ Format::rentangTanggal($p->tanggal_mulai, $p->tanggal_selesai) }} · {{ $p->karyawan->departemen->nama }}</div>
                            <div class="pk-menunggu__aksi">
                                <form method="POST" action="{{ route('admin.izin.setujui', $p) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-primary btn-sm">Setujui</button>
                                </form>
                                <a href="{{ route('admin.izin.show', [$p, 'tolak' => 1]) }}#tolak" class="btn btn-light btn-sm">Tolak</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="pk-panel" aria-labelledby="judul-grafik">
        <div class="pk-panel__kepala mb-3">
            <h2 id="judul-grafik">Kehadiran 14 hari kerja</h2>
        </div>
        @if (empty($grafik['nilai']))
            <x-empty-state pesan="Belum ada data kehadiran." ikon="graph-up" />
        @else
            <div class="pk-grafik">
                <canvas id="grafikKehadiran" data-grafik='@json($grafik)' role="img"
                        aria-label="Grafik tingkat kehadiran 14 hari kerja terakhir, rata-rata {{ number_format(collect($grafik['nilai'])->avg(), 1, ',', '.') }} persen"></canvas>
            </div>
        @endif
    </section>
</x-layout::admin>
