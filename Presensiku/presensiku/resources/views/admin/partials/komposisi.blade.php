@php
    $total = max(1, $komposisi['total']);
    $bagian = [
        ['k-tepat', $komposisi['tepat_waktu'], 'tepat waktu'],
        ['k-telat', $komposisi['terlambat'], 'terlambat'],
        ['k-izin', $komposisi['izin'], 'izin/sakit/cuti'],
        ['k-belum', $komposisi['belum_hadir'], 'belum hadir'],
    ];
    $label = collect($bagian)->map(fn ($b) => $b[1].' '.$b[2])->join(', ');
@endphp
@if ($komposisi['libur'])
    <p class="pk-small pk-muted mb-2">Hari ini libur: {{ $komposisi['libur'] }}. Tidak ada karyawan yang terjadwal.</p>
@endif
<div class="pk-komposisi__bar" role="img" aria-label="Komposisi hari ini dari {{ $komposisi['total'] }} karyawan: {{ $label }}">
    @foreach ($bagian as [$kelas, $n])
        @if ($n > 0)
            <span class="{{ $kelas }}" style="width: {{ round($n / $total * 100, 2) }}%"></span>
        @endif
    @endforeach
</div>
<ul class="pk-legenda">
    @foreach ($bagian as [$kelas, $n, $teks])
        <li><i class="sw {{ $kelas }}" aria-hidden="true"></i><b>{{ $n }}</b> {{ $teks }}</li>
    @endforeach
</ul>
