@php
    $user = auth()->user();
    $jumlahMenunggu = \App\Models\PengajuanIzin::where('status', 'menunggu')->count();
    $menu = [
        'Utama' => [
            ['admin.dashboard', 'Dashboard', 'grid-1x2', 'admin.dashboard'],
            ['admin.presensi.index', 'Presensi', 'clock-history', 'admin.presensi.*'],
            ['admin.izin.index', 'Izin', 'envelope-paper', 'admin.izin.*'],
        ],
        'Master data' => [
            ['admin.karyawan.index', 'Karyawan', 'people', 'admin.karyawan.*'],
            ['admin.departemen.index', 'Departemen', 'diagram-3', 'admin.departemen.*'],
            ['admin.jabatan.index', 'Jabatan', 'person-badge', 'admin.jabatan.*'],
            ['admin.shift.index', 'Shift', 'clock', 'admin.shift.*'],
            ['admin.hari-libur.index', 'Hari libur', 'calendar-x', 'admin.hari-libur.*'],
        ],
        'Laporan' => [
            ['admin.laporan.index', 'Rekap bulanan', 'file-earmark-bar-graph', 'admin.laporan.*'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala', ['judul' => $judul ?? null])
    @vite(['resources/scss/admin.scss', 'resources/css/admin-theme.css', 'resources/js/admin.js'])
</head>
<body class="sb-nav-fixed">
<a href="#konten" class="pk-skip">Langsung ke konten</a>
<nav class="sb-topnav navbar navbar-expand pk-topnav" aria-label="Navigasi atas">
    <button class="btn btn-link pk-menu-toggle" id="sidebarToggle" type="button" aria-label="Tampilkan atau sembunyikan menu" aria-controls="layoutSidenav_nav" aria-expanded="false">
        <i class="bi bi-list fs-4" aria-hidden="true"></i>
    </button>
    <a class="navbar-brand" href="{{ route('admin.dashboard') }}"><span class="pk-brand__tanda" aria-hidden="true"></span>Presensiku</a>
    <ul class="navbar-nav ms-auto me-3 me-lg-4">
        <li class="nav-item dropdown">
            <a class="nav-link d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="pk-avatar" aria-hidden="true">{{ $user->inisial() }}</span>
                <span class="d-none d-md-inline">{{ $user->name }}</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-2"><span class="pk-muted pk-micro">{{ $user->email }}</span></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}" data-bebas>
                        @csrf
                        <button type="submit" class="dropdown-item">Keluar</button>
                    </form>
                </li>
            </ul>
        </li>
    </ul>
</nav>
<div id="layoutSidenav">
    <div id="layoutSidenav_nav">
        <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion" aria-label="Menu admin">
            <div class="sb-sidenav-menu">
                <div class="nav">
                    @foreach ($menu as $kelompok => $item)
                        <div class="sb-sidenav-menu-heading">{{ $kelompok }}</div>
                        @foreach ($item as [$rute, $teks, $ikon, $pola])
                            @php $aktif = request()->routeIs($pola); @endphp
                            <a class="nav-link {{ $aktif ? 'active' : '' }}" href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif>
                                <div class="sb-nav-link-icon"><i class="bi bi-{{ $ikon }}" aria-hidden="true"></i></div>
                                {{ $teks }}
                                @if ($rute === 'admin.izin.index' && $jumlahMenunggu > 0)
                                    <span class="pk-badge pk-badge--sky" aria-label="{{ $jumlahMenunggu }} menunggu">{{ $jumlahMenunggu }}</span>
                                @endif
                            </a>
                        @endforeach
                    @endforeach
                </div>
            </div>
        </nav>
    </div>
    <div id="layoutSidenav_content">
        <main class="pk-konten" id="konten" tabindex="-1">
            @foreach (['konfirmasi', 'status'] as $kunciError)
                @error($kunciError)
                    <div class="pk-catatan pk-catatan--bad mb-4" role="alert">{{ $message }}</div>
                @enderror
            @endforeach
            {{ $slot }}
        </main>
    </div>
</div>
<x-toast />
</body>
</html>
