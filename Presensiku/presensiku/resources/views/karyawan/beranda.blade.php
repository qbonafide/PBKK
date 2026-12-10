@php use App\Support\Format; @endphp
<x-layout::karyawan judul="Beranda">
    <div class="pk-beranda">
        <section aria-labelledby="judul-jam">
            <h1 id="judul-jam" class="visually-hidden">Presensi hari ini</h1>
            <p class="pk-sapaan">{{ $sapaan }}, {{ auth()->user()->namaDepan() }}</p>
            <p class="pk-jam" data-jam data-server-ms="{{ $kondisi->sekarang->getTimestampMs() }}" data-zona="{{ config('app.timezone') }}" aria-live="off">
                <span class="pk-jam__utama" data-jam-utama>{{ Format::jam($kondisi->sekarang) }}</span>
                <span class="pk-jam__detik" data-jam-detik>{{ $kondisi->sekarang->format('s') }}</span>
            </p>
            <p class="pk-tanggal">{{ Format::tanggal($kondisi->sekarang) }}</p>
            <p class="pk-jadwal">Jadwal {{ $kondisi->shift->nama }} {{ Format::jamShift($kondisi->shift->jam_masuk) }}–{{ Format::jamShift($kondisi->shift->jam_pulang) }}</p>

            @error('presensi')
                <div class="pk-catatan pk-catatan--bad mb-3" role="alert">{{ $message }}</div>
            @enderror

            @if ($kondisi->tahap() === 'belum')
                <form method="POST" action="{{ route('karyawan.presensi.check-in') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary pk-aksi-utama" @disabled($kondisi->terlaluPagi)>Check in</button>
                </form>
                @if ($kondisi->terlaluPagi)
                    <p class="pk-aksi-ket">{{ $kondisi->keterangan() }}</p>
                @endif
            @elseif ($kondisi->tahap() === 'masuk')
                <form method="POST" action="{{ route('karyawan.presensi.check-out') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary pk-aksi-utama">Check out</button>
                </form>
                <p class="pk-aksi-ket">{{ $kondisi->keterangan() }}</p>
            @else
                <p class="pk-aksi-ket pk-aksi-ket--status">{{ $kondisi->keterangan() }}</p>
            @endif
        </section>

        <div>
            <section class="pk-bagian pk-panel" aria-labelledby="judul-hari-ini">
                <h2 id="judul-hari-ini" class="pk-panel__judul">Hari ini</h2>
                <div class="pk-slot-grup">
                    <x-slot-waktu label="Masuk" :waktu="$kondisi->presensi?->jam_masuk" :cetak="session('tercetak') && $kondisi->tahap() === 'masuk'" />
                    <x-slot-waktu label="Pulang" :waktu="$kondisi->presensi?->jam_keluar" :cetak="session('tercetak') && $kondisi->tahap() === 'selesai'" />
                </div>
                <x-pita-hari :presensi="$kondisi->presensi" :shift="$kondisi->shift" :izin="$kondisi->izin" :tanggal="$kondisi->sekarang" :sumbu="true" />
            </section>

            <section class="pk-bagian" aria-labelledby="judul-minggu">
                <h2 id="judul-minggu">Minggu ini</h2>
                @if ($mingguIni->isEmpty())
                    <x-empty-state pesan="Belum ada hari kerja di minggu ini." ikon="calendar3" />
                @else
                    <ul class="pk-hari">
                        @foreach ($mingguIni as $h)
                            <li>
                                <span class="pk-hari__tgl">{{ Format::hariPendek($h->tanggal) }}</span>
                                <x-pita-hari :presensi="$h->presensi" :shift="$karyawan->shift" :izin="$h->izin" :tanggal="$h->tanggal" :ringkas="true" />
                                @if ($h->presensi)
                                    <span class="pk-hari__jam">{{ Format::rentangJam($h->presensi->jam_masuk, $h->presensi->jam_keluar) }}</span>
                                @else
                                    <span class="pk-hari__ket">{{ $h->libur ?? $h->status->label() }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layout::karyawan>
