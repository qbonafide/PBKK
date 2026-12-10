<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala', ['judul' => $judul])
    @vite(['resources/css/app.css'])
</head>
<body>
    <main class="pk-auth" id="konten">
        <div class="pk-auth__kotak">
            <a href="{{ url('/') }}" class="pk-brand"><span class="pk-brand__tanda" aria-hidden="true"></span>Presensiku</a>
            <p class="pk-muted tnum mb-1">Kode {{ $kode }}</p>
            <h1>{{ $judul }}</h1>
            <p>{{ $pesan }}</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
        </div>
    </main>
</body>
</html>
