<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Karyawan;
use App\Http\Controllers\LampiranController;
use Illuminate\Support\Facades\Route;

// ── Autentikasi ──
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Lampiran izin: dipakai kedua role, akses dicek policy.
Route::get('/lampiran-izin/{pengajuan}', LampiranController::class)
    ->middleware(['auth', 'aktif'])
    ->name('lampiran.unduh');

// ── Web presensi (karyawan) ──
Route::middleware(['auth', 'aktif', 'role:karyawan', 'ganti-password'])
    ->name('karyawan.')
    ->group(function () {
        Route::get('/', [Karyawan\BerandaController::class, 'index'])->name('beranda');
        Route::post('/presensi/check-in', [Karyawan\PresensiController::class, 'checkIn'])->name('presensi.check-in');
        Route::post('/presensi/check-out', [Karyawan\PresensiController::class, 'checkOut'])->name('presensi.check-out');

        Route::get('/riwayat', [Karyawan\RiwayatController::class, 'index'])->name('riwayat');

        Route::get('/izin', [Karyawan\IzinController::class, 'index'])->name('izin.index');
        Route::get('/izin/ajukan', [Karyawan\IzinController::class, 'create'])->name('izin.create');
        Route::post('/izin', [Karyawan\IzinController::class, 'store'])->name('izin.store');
        Route::patch('/izin/{pengajuan}/batalkan', [Karyawan\IzinController::class, 'batalkan'])->name('izin.batalkan');

        Route::get('/profil', [Karyawan\ProfilController::class, 'show'])->name('profil');
        Route::patch('/profil', [Karyawan\ProfilController::class, 'update'])->name('profil.update');
        Route::put('/profil/password', [Karyawan\ProfilController::class, 'password'])->name('profil.password');
    });

// ── Panel admin ──
Route::middleware(['auth', 'aktif', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/log', [Admin\DashboardController::class, 'log'])->name('dashboard.log');

        Route::get('/presensi', [Admin\PresensiController::class, 'index'])->name('presensi.index');
        Route::get('/presensi/tambah', [Admin\PresensiController::class, 'create'])->name('presensi.create');
        Route::post('/presensi', [Admin\PresensiController::class, 'store'])->name('presensi.store');
        Route::get('/presensi/{presensi}', [Admin\PresensiController::class, 'show'])->name('presensi.show');
        Route::put('/presensi/{presensi}/koreksi', [Admin\PresensiController::class, 'koreksi'])->name('presensi.koreksi');

        Route::get('/izin', [Admin\IzinController::class, 'index'])->name('izin.index');
        Route::get('/izin/{pengajuan}', [Admin\IzinController::class, 'show'])->name('izin.show');
        Route::patch('/izin/{pengajuan}/setujui', [Admin\IzinController::class, 'setujui'])->name('izin.setujui');
        Route::patch('/izin/{pengajuan}/tolak', [Admin\IzinController::class, 'tolak'])->name('izin.tolak');

        Route::resource('karyawan', Admin\KaryawanController::class)->except('destroy');
        Route::patch('/karyawan/{karyawan}/aktif', [Admin\KaryawanController::class, 'toggleAktif'])->name('karyawan.aktif');
        Route::patch('/karyawan/{karyawan}/reset-password', [Admin\KaryawanController::class, 'resetPassword'])->name('karyawan.reset-password');

        Route::resource('departemen', Admin\DepartemenController::class)->except('show')
            ->parameters(['departemen' => 'departemen']);
        Route::resource('jabatan', Admin\JabatanController::class)->except('show')
            ->parameters(['jabatan' => 'jabatan']);
        Route::resource('shift', Admin\ShiftController::class)->except('show')
            ->parameters(['shift' => 'shift']);
        Route::resource('hari-libur', Admin\HariLiburController::class)->except('show')
            ->parameters(['hari-libur' => 'hariLibur']);

        Route::get('/laporan', [Admin\LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/pdf', [Admin\LaporanController::class, 'pdf'])->name('laporan.pdf');
        Route::get('/laporan/csv', [Admin\LaporanController::class, 'csv'])->name('laporan.csv');
        Route::get('/laporan/cetak', [Admin\LaporanController::class, 'cetak'])->name('laporan.cetak');
    });
