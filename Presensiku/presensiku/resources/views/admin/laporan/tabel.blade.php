{{-- Tabel rekap yang sama untuk PDF dan versi cetak. --}}
<table>
    <thead>
        <tr>
            <th>NIP</th>
            <th>Nama</th>
            <th>Departemen</th>
            <th class="angka">Hari kerja</th>
            <th class="angka">Hadir</th>
            <th class="angka">Terlambat</th>
            <th class="angka">Menit telat</th>
            <th class="angka">Pulang cepat</th>
            <th class="angka">Izin</th>
            <th class="angka">Sakit</th>
            <th class="angka">Cuti</th>
            <th class="angka">Alpa</th>
            <th class="angka">Tidak check out</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rekap as $r)
            <tr>
                <td>{{ $r['karyawan']->nip }}</td>
                <td>{{ $r['karyawan']->user->name }}</td>
                <td>{{ $r['karyawan']->departemen->nama }}</td>
                <td class="angka">{{ $r['hari_kerja'] }}</td>
                <td class="angka">{{ $r['hadir'] }}</td>
                <td class="angka">{{ $r['terlambat'] }}</td>
                <td class="angka">{{ $r['menit_terlambat'] }}</td>
                <td class="angka">{{ $r['pulang_cepat'] }}</td>
                <td class="angka">{{ $r['izin'] }}</td>
                <td class="angka">{{ $r['sakit'] }}</td>
                <td class="angka">{{ $r['cuti'] }}</td>
                <td class="angka">{{ $r['alpa'] }}</td>
                <td class="angka">{{ $r['tidak_checkout'] }}</td>
            </tr>
        @empty
            <tr><td colspan="13">Tidak ada karyawan aktif untuk filter ini.</td></tr>
        @endforelse
    </tbody>
    @if ($rekap->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="4">Total {{ $rekap->count() }} karyawan</td>
                <td class="angka">{{ $total['hadir'] }}</td>
                <td class="angka">{{ $total['terlambat'] }}</td>
                <td class="angka">{{ $total['menit_terlambat'] }}</td>
                <td class="angka">{{ $total['pulang_cepat'] }}</td>
                <td class="angka">{{ $total['izin'] }}</td>
                <td class="angka">{{ $total['sakit'] }}</td>
                <td class="angka">{{ $total['cuti'] }}</td>
                <td class="angka">{{ $total['alpa'] }}</td>
                <td class="angka">{{ $total['tidak_checkout'] }}</td>
            </tr>
        </tfoot>
    @endif
</table>
