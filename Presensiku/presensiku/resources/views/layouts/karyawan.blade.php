@php
    $menu = [
        ['karyawan.beranda', 'Beranda', 'house', 'karyawan.beranda'],
        ['karyawan.riwayat', 'Riwayat', 'calendar3', 'karyawan.riwayat'],
        ['karyawan.izin.index', 'Izin', 'envelope-paper', 'karyawan.izin.*'],
        ['karyawan.profil', 'Profil', 'person', 'karyawan.profil*'],
    ];
    $user = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala', ['judul' => $judul ?? null])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a href="#konten" class="pk-skip">Langsung ke konten</a>
<div class="pk-app">
    <header class="pk-header">
        <a href="{{ route('karyawan.beranda') }}" class="pk-brand"><span class="pk-brand__tanda" aria-hidden="true"></span>Presensiku</a>
        <nav class="pk-nav-atas" aria-label="Menu utama">
            @foreach ($menu as [$rute, $teks, $ikon, $pola])
                <a href="{{ route($rute) }}" @if (request()->routeIs($pola)) aria-current="page" @endif>{{ $teks }}</a>
            @endforeach
        </nav>
        <div class="dropdown">
            <button class="pk-avatar" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Akun {{ $user->name }}">
                {{ $user->inisial() }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-2"><strong class="d-block">{{ $user->name }}</strong><span class="pk-muted pk-micro">{{ $user->email }}</span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('karyawan.profil') }}">Profil</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}" data-bebas>
                        @csrf
                        <button type="submit" class="dropdown-item">Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <main class="pk-main" id="konten" tabindex="-1">
        {{ $slot }}
    </main>

    <nav class="pk-tabbar" aria-label="Menu utama">
        @foreach ($menu as [$rute, $teks, $ikon, $pola])
            @php $aktif = request()->routeIs($pola); @endphp
            <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif>
                <i class="bi bi-{{ $ikon }}{{ $aktif ? '-fill' : '' }}" aria-hidden="true"></i>{{ $teks }}
            </a>
        @endforeach
    </nav>
</div>
<x-toast />
</body>
</html>
