@php use App\Support\Format; @endphp
@forelse ($log as $p)
    @php
        $status = app(\App\Services\PresensiService::class)->statusHarian($p, null, $p->tanggal, true);
        $terakhir = $p->jam_keluar ?? $p->jam_masuk;
    @endphp
    <tr data-id="{{ $p->id }}" data-versi="{{ $p->updated_at?->getTimestamp() }}">
        <td class="waktu">
            <time datetime="{{ $terakhir->toIso8601String() }}">{{ Format::jam($terakhir) }}</time>
            <small class="d-block pk-muted">{{ $p->jam_keluar ? 'keluar' : 'masuk' }}</small>
        </td>
        <td><a class="nama" href="{{ route('admin.presensi.show', $p) }}">{{ $p->karyawan->user->name }}</a></td>
        <td class="pk-muted">{{ $p->karyawan->departemen->nama }}</td>
        <td class="kol-pita"><x-pita-hari :presensi="$p" :shift="$p->karyawan->shift" :ringkas="true" /></td>
        <td><x-badge-status :status="$status" :titik="true" /></td>
    </tr>
@empty
    <tr><td colspan="5"><x-empty-state pesan="Belum ada yang check in hari ini." ikon="clock" class="py-4" /></td></tr>
@endforelse
