<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap presensi {{ \App\Support\Format::bulan($bulan) }}</title>
    <style>{!! file_get_contents(resource_path('css/laporan-cetak.css')) !!}</style>
</head>
<body>
    <div class="kepala">
        <h1>Rekap presensi {{ \App\Support\Format::bulan($bulan) }}</h1>
        <p>{{ $departemenDipilih ? 'Departemen '.$departemenDipilih->nama : 'Semua departemen' }} · {{ $hariKerjaBulan }} hari kerja di bulan ini</p>
    </div>
    @include('admin.laporan.tabel')
    <p class="kaki">Dicetak {{ $dicetak }} dari Presensiku.</p>
</body>
</html>
