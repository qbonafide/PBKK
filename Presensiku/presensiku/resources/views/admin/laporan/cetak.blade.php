<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap presensi {{ \App\Support\Format::bulan($bulan) }} · Presensiku</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>{!! file_get_contents(resource_path('css/laporan-cetak.css')) !!} body { padding: 24px; }</style>
</head>
<body>
    <div class="tombol-cetak">
        <button type="button" onclick="window.print()">Cetak halaman ini</button>
        <a href="{{ route('admin.laporan.index', array_filter($filter)) }}">Kembali ke laporan</a>
    </div>
    <div class="kepala">
        <h1>Rekap presensi {{ \App\Support\Format::bulan($bulan) }}</h1>
        <p>{{ $departemenDipilih ? 'Departemen '.$departemenDipilih->nama : 'Semua departemen' }} · {{ $hariKerjaBulan }} hari kerja di bulan ini</p>
    </div>
    @include('admin.laporan.tabel')
    <p class="kaki">Dicetak {{ $dicetak }} dari Presensiku.</p>
</body>
</html>
