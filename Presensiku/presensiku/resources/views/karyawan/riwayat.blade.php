@php use App\Support\Format; @endphp
<x-layout::karyawan judul="Riwayat">
    <div class="pk-bulan">
        <a class="btn-ikon {{ $sebelumnya ? '' : 'disabled' }}" href="{{ $sebelumnya ? route('karyawan.riwayat', ['bulan' => $sebelumnya->format('Y-m')]) : '#' }}"
           aria-label="Bulan sebelumnya" @unless ($sebelumnya) aria-disabled="true" tabindex="-1" @endunless><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
        <h1>{{ Format::bulan($bulan) }}</h1>
        <a class="btn-ikon {{ $berikutnya ? '' : 'disabled' }}" href="{{ $berikutnya ? route('karyawan.riwayat', ['bulan' => $berikutnya->format('Y-m')]) : '#' }}"
           aria-label="Bulan berikutnya" @unless ($berikutnya) aria-disabled="true" tabindex="-1" @endunless><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
    </div>

    @if ($hari->isEmpty())
        <x-empty-state pesan="Belum ada presensi di bulan ini." ikon="calendar3" />
    @else
        <p class="pk-small mb-3">
            @php $bagian = collect($ringkasan)->map(fn ($n, $k) => $n.' '.$k); @endphp
            {{ $bagian->isEmpty() ? 'Belum ada catatan di bulan ini.' : ucfirst($bagian->join(', ')).'.' }}
        </p>
        <div class="pk-panel py-2">
            <ul class="pk-hari pk-riwayat">
                @foreach ($hari as $h)
                    <li>
                        <span class="pk-hari__tgl">{{ Format::hariPendek($h->tanggal) }}<small>{{ Format::tanggalPendek($h->tanggal) }}</small></span>
                        <x-pita-hari :presensi="$h->presensi" :shift="$karyawan->shift" :izin="$h->izin" :tanggal="$h->tanggal" :ringkas="true" />
                        <span class="pk-riwayat__info">
                            <span class="tnum">
                                @if ($h->presensi)
                                    {{ Format::rentangJam($h->presensi->jam_masuk, $h->presensi->jam_keluar) }}
                                    @if ($h->presensi->durasiMenit() !== null)
                                        <span class="pk-muted">· {{ Format::durasi($h->presensi->durasiMenit()) }}</span>
                                    @endif
                                @elseif ($h->libur)
                                    <span class="pk-muted">{{ $h->libur }}</span>
                                @endif
                            </span>
                            <x-badge-status :status="$h->status" />
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</x-layout::karyawan>
