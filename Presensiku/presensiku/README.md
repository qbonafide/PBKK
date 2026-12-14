```
Nama kelompok: Mambo
Anggota:
1. Christina Tan (5025241060)
2. Umi Lailatul Khotimah (5025241062)
```

Laporan dibuat oleh:
```
Nama: Christina Tan
NRP: 5025241060
```

Final Project PBKK: Membuat aplikasi Presensiku: Sistem Presensi Karyawan Berbasis Web

Link aplikasi:
[https://presensiku.eastasia.cloudapp.azure.com/](https://presensiku.eastasia.cloudapp.azure.com/)

Link Youtube: [https://youtu.be/jm-gQ7EomQg](https://youtu.be/jm-gQ7EomQg)

[![Video Demo](https://img.youtube.com/vi/jm-gQ7EomQg/hqdefault.jpg)](https://youtu.be/jm-gQ7EomQg)

PRD aplikasi:
[PRD Presensiku](../PRD%20Presensiku.pdf)

Laporan Final Project aplikasi:
[Laporan Final Project Presensiku](../Laporan%20FP%20Presensiku.pdf)

[Testing aplikasi (lihat akun demo)](#akun-demo)

<br>

## Ringkasan Aplikasi

Presensiku adalah aplikasi web untuk mencatat kehadiran karyawan. Karyawan bisa check in dan check out lewat HP atau laptop, lalu mengajukan izin, sakit, atau cuti langsung dari aplikasi. Admin (HRD) bisa memantau siapa saja yang sudah datang, menyetujui pengajuan, membetulkan data yang salah, dan mengunduh rekap bulanan untuk keperluan gaji.

Alurnya kurang lebih seperti ini:

1. Admin mengisi master data (departemen, jabatan, shift, hari libur), lalu membuat akun untuk tiap karyawan.
2. Karyawan login, mengganti password awal, kemudian check in saat datang dan check out saat pulang. Jamnya diambil dari server.
3. Status kehadiran dihitung otomatis dari shift dan toleransinya: tepat waktu, terlambat berapa menit, atau pulang cepat.
4. Karyawan mengajukan izin, sakit, atau cuti. Aplikasi menghitung jumlah hari kerjanya, mengecek apakah tanggalnya bentrok dengan pengajuan lain, dan mengecek sisa cuti.
5. Admin menyetujui atau menolak pengajuan. Kalau ada data presensi yang keliru, admin bisa mengoreksinya dengan menuliskan alasan.
6. Di akhir bulan, admin mengunduh rekap per karyawan dalam bentuk PDF, CSV, atau versi cetak.

Ada dua role pengguna:

| Role | Hak akses utama |
|---|---|
| Admin | Dashboard kehadiran hari ini, data presensi dan koreksinya, persetujuan izin, master data (karyawan, departemen, jabatan, shift, hari libur), laporan |
| Karyawan | Check in/out, riwayat presensi miliknya sendiri, pengajuan izin/sakit/cuti, profil dan ganti password |

<br>

## Latar Belakang

Di banyak usaha kecil dan menengah, presensi masih dicatat di buku, lewat mesin fingerprint yang datanya harus ditarik manual, atau di spreadsheet yang diisi HRD. Cara-cara ini punya beberapa masalah yang cukup sering terjadi.

Pertama, jam presensi gampang diakali karena ditulis tangan atau diambil dari perangkat karyawan sendiri. Kedua, rekap akhir bulan makan waktu karena HRD harus menghitung hadir, terlambat, izin, dan alpa satu per satu. Ketiga, izin dan cuti biasanya diajukan lewat chat, jadi mudah terlewat dan sisa cuti sulit dipantau. Terakhir, kalau ada data yang diubah, tidak ada catatan siapa yang mengubah dan apa alasannya.

Presensiku dibuat untuk mengatasi hal-hal tersebut. Jam presensi selalu diambil dari server, status dihitung otomatis dari aturan shift, pengajuan izin punya alur persetujuan yang jelas, setiap koreksi tersimpan beserta alasannya, dan rekap bulanan bisa diunduh kapan saja.

<br>

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Database | MySQL 8 |
| Frontend | Blade, Bootstrap 5.3, Bootstrap Icons |
| Panel admin | SB Admin (`startbootstrap-sb-admin`, Bootstrap 5) |
| Grafik | Chart.js |
| PDF | `barryvdh/laravel-dompdf` |
| Build tool | Vite |

<br>

## Arsitektur Aplikasi

Aplikasi ini memakai pola MVC bawaan Laravel yang ditambah Service Layer. Controller dibuat sesederhana mungkin, hanya menerima input yang sudah divalidasi lalu memanggil service. Aturan bisnisnya, seperti jam buka check in, perhitungan terlambat, jumlah hari kerja, sisa cuti, dan rekap, semuanya ada di folder `app/Services` supaya gampang diuji.

```
┌──────────────────────────────────────────────────────────────────┐
│  View (Blade + Bootstrap 5 + komponen Blade) — UI                 │
│      ↕                                                            │
│  Middleware — auth, role:admin|karyawan, ganti-password           │
│      ↕                                                            │
│  Form Request — validasi input                                    │
│      ↕                                                            │
│  Controller — terima input, panggil service                       │
│      ↕                                                            │
│  Policy — cek kepemilikan data                                    │
│      ↕                                                            │
│  Service — aturan bisnis + DB transaction + lockForUpdate         │
│   (KalenderKerja, PresensiService, IzinService, RekapService)     │
│      ↕                                                            │
│  Model Eloquent — akses tabel                                     │
│      ↕                                                            │
│  MySQL — database presensiku                                      │
└──────────────────────────────────────────────────────────────────┘
```

<br>

## Fitur pada Presensiku

| Fitur | Deskripsi |
|---|---|
| Autentikasi | Login dengan email dan password, opsi "ingat saya", logout. Login dibatasi 5 kali percobaan per menit untuk tiap akun dan 20 kali per menit untuk tiap IP |
| Role dan otorisasi | Middleware `role:admin` dan `role:karyawan` memisahkan halaman admin dan karyawan. Policy memastikan karyawan hanya bisa melihat datanya sendiri |
| Akun karyawan | Admin membuat akun sekaligus data karyawan. Password awalnya dibuat acak, hanya ditampilkan sekali, dan harus diganti karyawan saat pertama login. Akun bisa dinonaktifkan dan password bisa diatur ulang |
| Check in dan check out | Satu kali sehari dengan jam server. Tidak bisa dilakukan di akhir pekan, hari libur, saat sedang izin atau cuti, dan sebelum jam buka |
| Status otomatis | Tepat waktu, terlambat beserta jumlah menitnya, pulang cepat, sedang bekerja, tidak check out, alpa, dan belum hadir |
| Riwayat | Riwayat presensi per bulan, lengkap dengan timeline jam kerja dan ringkasan jumlah hadir, terlambat, dan pulang cepat |
| Pengajuan izin, sakit, cuti | Jumlah hari kerja dihitung otomatis, tanggal yang bentrok dan sisa cuti dicek. Lampiran surat (jpg, png, pdf, maks. 2 MB) disimpan di folder privat. Pengajuan yang belum ditinjau bisa dibatalkan |
| Persetujuan | Admin bisa menyetujui atau menolak. Penolakan wajib disertai alasan. |
| Koreksi presensi | Admin bisa mengubah jam masuk dan keluar atau menambahkan presensi manual. Statusnya dihitung ulang, dan nama admin, waktu, serta alasannya ikut disimpan |
| Master data | CRUD departemen, jabatan, shift, dan hari libur. Data yang masih dipakai karyawan tidak bisa dihapus |
| Dashboard | Ringkasan kehadiran hari ini, log presensi yang diperbarui tiap 30 detik, daftar pengajuan yang menunggu, dan grafik kehadiran 14 hari kerja terakhir |
| Laporan | Rekap bulanan per karyawan berisi hari kerja, hadir, terlambat (kali dan menit), pulang cepat, izin, sakit, cuti, alpa, dan tidak check out. Bisa difilter per departemen dan diunduh dalam PDF, CSV, atau versi cetak |
| Responsif | Halaman karyawan dirancang untuk HP (mulai lebar 360 px) dengan menu di bagian bawah. Panel admin nyaman dipakai di laptop dan tetap bisa dibuka di HP |

<br>

## Schema Database

Database yang dipakai bernama `presensiku` di MySQL. Semua tabel dibuat lewat migration (`database/migrations`), dan data contohnya diisi lewat seeder (`DatabaseSeeder`).

| Tabel | Kolom penting | Keterangan |
|---|---|---|
| users | id, name, email, password, role, aktif, wajib_ganti_password, remember_token | Akun login. Password disimpan dalam bentuk hash bcrypt, dan `role` berisi `admin` atau `karyawan` |
| departemen | id, kode, nama | Data departemen, misalnya ADM, GDG, KEU |
| jabatan | id, nama | Data jabatan |
| shift | id, nama, jam_masuk, jam_pulang, toleransi_menit | Jadwal kerja, misalnya Reguler 08.00–17.00 dengan toleransi 5 menit |
| karyawan | id, user_id, nip, departemen_id, jabatan_id, shift_id, no_hp, tanggal_bergabung, jatah_cuti | Data kepegawaian. Satu karyawan punya satu akun di `users` |
| hari_libur | id, tanggal, keterangan | Libur nasional dan cuti bersama. Sabtu dan Minggu sudah otomatis dianggap libur |
| presensi | id, karyawan_id, tanggal, jam_masuk, jam_keluar, status_masuk, menit_terlambat, status_keluar, ip_masuk, ip_keluar, user_agent, dikoreksi_oleh, alasan_koreksi, dikoreksi_pada | Satu baris untuk satu karyawan per hari, termasuk catatan koreksinya |
| pengajuan_izin | id, karyawan_id, jenis, tanggal_mulai, tanggal_selesai, jumlah_hari_kerja, alasan, lampiran, status, catatan_admin, ditinjau_oleh, ditinjau_pada | Pengajuan izin, sakit, dan cuti beserta hasil tinjauan admin |
| sessions, cache, jobs | - | Tabel bawaan Laravel. Session disimpan di database |

Relasi dan aturan yang dipakai:

- Foreign key dibuat dengan `constrained()`:
  - `karyawan` ke `users`, `departemen`, `jabatan`, dan `shift`
  - `presensi` ke `karyawan`, serta `presensi.dikoreksi_oleh` ke `users`
  - `pengajuan_izin` ke `karyawan`, serta `pengajuan_izin.ditinjau_oleh` ke `users`
- Aturan hapus:
  - Master data memakai `restrictOnDelete()`, jadi departemen yang masih dipakai tidak bisa dihapus.
  - Kolom pencatat admin (`dikoreksi_oleh`, `ditinjau_oleh`) memakai `nullOnDelete()`.
  - Karyawan tidak pernah dihapus, cukup dinonaktifkan lewat kolom `users.aktif`.
- Kolom unik: `users.email`, `karyawan.user_id`, `karyawan.nip`, `departemen.kode`, `jabatan.nama`, `shift.nama`, `hari_libur.tanggal`, dan pasangan `presensi(karyawan_id, tanggal)` supaya satu karyawan tidak bisa check in dua kali di hari yang sama.
- Index: `presensi(tanggal)`, `pengajuan_izin(karyawan_id, status)`, dan `pengajuan_izin(tanggal_mulai, tanggal_selesai)`.
- Kolom status memakai ENUM, yang di kode dipetakan ke PHP backed enum di `app/Enums`:
  - `users.role`: `admin`, `karyawan`
  - `presensi.status_masuk`: `tepat_waktu`, `terlambat`
  - `presensi.status_keluar`: `normal`, `pulang_cepat`
  - `pengajuan_izin.jenis`: `izin`, `sakit`, `cuti`
  - `pengajuan_izin.status`: `menunggu`, `disetujui`, `ditolak`, `dibatalkan`
- Status alpa dan tidak check out tidak disimpan di database. Keduanya dihitung setiap kali data ditampilkan, berdasarkan hari kerja yang sudah lewat tanpa presensi dan tanpa izin yang disetujui. Jadi kalau admin menambahkan hari libur belakangan, rekapnya langsung menyesuaikan.

<br>

## Cara Menjalankan

Yang perlu disiapkan: PHP 8.3 ke atas (dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`), Composer 2, Node.js 20 ke atas, dan MySQL 8.

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

php artisan migrate:fresh --seed     # membuat tabel dan data contoh
npm run build
php artisan serve                    # http://localhost:8000
```

Bisa juga pakai `composer run dev` untuk menjalankan server Laravel dan Vite sekaligus.

Bagian penting di file `.env`:

```ini
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FAKER_LOCALE=id_ID
DB_CONNECTION=mysql
DB_DATABASE=presensiku
DB_USERNAME=root
DB_PASSWORD=<password mysql>
```

### Akun demo

Akun demo untuk uji coba

| Role | Email | Password |
|---|---|---|
| Admin | `admin@presensiku.test` | `Adminpresensiku123.` |
| Karyawan | `karyawan@presensiku.test` | `Karyawanpresensiku123.` |
<br>

Semua karyawan memakai password `Karyawanpresensiku123.`

| NIP | Nama | Email | Departemen | Jabatan | Shift |
|---|---|---|---|---|---|
| 20240001 | Rani Pratiwi | `karyawan@presensiku.test` | Administrasi | Staf | Reguler |
| 20240002 | Dimas Ardiansyah | `dimas@presensiku.test` | Gudang | Supervisor | Reguler |
| 20240003 | Sari Wulandari | `sari@presensiku.test` | Keuangan | Kepala bagian | Reguler |
| 20240004 | Bagus Santoso | `bagus@presensiku.test` | Administrasi | Manajer | Reguler |
| 20240005 | Putri Maharani | `putri@presensiku.test` | Gudang | Staf | Siang |
| 20240006 | Andi Saputra | `andi@presensiku.test` | Keuangan | Supervisor | Reguler |
| 20240007 | Fitri Handayani | `fitri@presensiku.test` | Administrasi | Kepala bagian | Reguler |
| 20240008 | Rizky Ramadhan | `rizky@presensiku.test` | Gudang | Manajer | Reguler |
| 20240009 | Dewi Lestari | `dewi@presensiku.test` | Keuangan | Staf | Reguler |
| 20240010 | Yoga Prasetyo | `yoga@presensiku.test` | Administrasi | Supervisor | Reguler |
| 20240011 | Nadia Kusuma | `nadia@presensiku.test` | Gudang | Kepala bagian | Siang |
| 20240012 | Hendra Wijaya | `hendra@presensiku.test` | Keuangan | Manajer | Reguler |

<br>

## Demo Aplikasi

### A. Login

Halaman login hanya berisi email dan password. Kalau login gagal, pesannya dibuat umum ("Email atau password salah.") supaya orang lain tidak bisa menebak email mana yang terdaftar. Setelah 5 kali gagal dalam satu menit, login dikunci sebentar.

![](docs/screenshots/01-login.png)

<br>

### B. Karyawan

1. Beranda, riwayat, dan daftar izin (tampilan HP)

Di beranda ada jam yang berjalan sesuai jam server, tanggal hari ini, jadwal shift, dan tombol Check in. Di bawahnya ada timeline jam kerja hari ini. Bagian biru muda menandai jam kerja sesuai shift, dan garis tegak menandai jam sekarang.

Halaman riwayat menampilkan setiap hari kerja dalam satu bulan beserta timeline dan statusnya. Status ditulis dalam bentuk teks, jadi tetap terbaca walaupun warnanya tidak terlihat jelas.

Halaman izin menampilkan sisa cuti dan daftar pengajuan. Kalau pengajuan ditolak, catatan dari admin ikut ditampilkan.

![](docs/screenshots/02-karyawan-beranda-riwayat-izin.png)

<br>

2. Setelah check in, form pengajuan, dan profil

Setelah check in, tombolnya berubah menjadi Check out, dan jam masuk serta keterlambatannya langsung muncul. Di form pengajuan, jumlah hari kerja langsung dihitung setiap kali tanggal diubah. Di halaman profil, karyawan hanya bisa mengubah nomor HP dan password, sedangkan data lainnya diubah oleh admin.

![](docs/screenshots/03-karyawan-checkin-form-profil.png)

<br>

3. Validasi pengajuan

Validasi dilakukan di server. Pada contoh ini, pengajuan cuti lebih dari 14 hari dan alasannya belum diisi. Ringkasan error di bagian atas bisa diklik untuk langsung lompat ke kolom yang salah, dan sisa cuti juga ikut dicek.

![](docs/screenshots/04-izin-validasi.png)

Kalau isiannya sudah benar, pengajuan langsung tersimpan dengan status Menunggu dan muncul notifikasi.

![](docs/screenshots/05-izin-terkirim.png)

<br>

4. Tampilan desktop

Kalau dibuka di layar lebar, beranda terbagi menjadi dua kolom dan menu pindah ke bagian atas.

![](docs/screenshots/06-karyawan-desktop.png)

<br>

### C. Admin

1. Dashboard

Dashboard menampilkan:

- ringkasan kehadiran hari ini (tepat waktu, terlambat, izin/sakit/cuti, belum hadir)
- log presensi yang diperbarui tiap 30 detik tanpa perlu memuat ulang halaman
- daftar pengajuan yang menunggu, lengkap dengan tombol Setujui dan Tolak
- grafik persentase kehadiran 14 hari kerja terakhir

![](docs/screenshots/10-admin-dashboard.png)

<br>

2. Data presensi

Data presensi bisa difilter berdasarkan rentang tanggal, departemen, karyawan, dan status. Jumlah menit terlambat ditampilkan di bawah jam masuk.

![](docs/screenshots/11-admin-presensi.png)

Di halaman detail, admin bisa melihat IP, perangkat yang dipakai, durasi kerja, dan riwayat koreksi. Setiap koreksi wajib diisi alasannya, dan statusnya dihitung ulang dari jam yang baru.

![](docs/screenshots/12-admin-presensi-koreksi.png)

<br>

3. Pengajuan izin

Pengajuan dikelompokkan per status dalam beberapa tab.

![](docs/screenshots/13-admin-izin.png)

Di halaman tinjau, admin bisa melihat detail pengajuan, lampiran, dan pengajuan lain dari karyawan yang sama. Kalau ditolak, alasannya wajib diisi karena nantinya dibaca oleh karyawan.

![](docs/screenshots/14-admin-izin-tinjau.png)

<br>

4. Karyawan

![](docs/screenshots/15-admin-karyawan.png)

Saat menambah karyawan, akun login-nya ikut dibuat.

![](docs/screenshots/16-admin-karyawan-tambah.png)

Password awal dibuat acak dan hanya ditampilkan sekali setelah data disimpan. Kalau halamannya dibuka lagi, password itu sudah tidak muncul. Karyawan juga wajib menggantinya saat pertama kali login.

![](docs/screenshots/17-admin-password-awal.png)

<br>

5. Master data

Contoh halaman shift. Timeline di setiap baris menunjukkan rentang jam kerja shift tersebut.

![](docs/screenshots/18-admin-shift.png)

Halaman hari libur dikelompokkan per tahun. Hari libur yang ditambahkan langsung berlaku untuk check in, perhitungan cuti, dan rekap.

![](docs/screenshots/19-admin-hari-libur.png)

<br>

6. Laporan

Rekap bulanan per karyawan, bisa difilter per departemen.

![](docs/screenshots/20-admin-laporan.png)

Contoh hasil unduhan PDF:

![](docs/screenshots/21-laporan-pdf.png)

<br>

7. Halaman error

Halaman error (403, 404, 419, 429, 500, 503) dibuat dengan tampilan yang sama dengan aplikasi dan memakai Bahasa Indonesia.

![](docs/screenshots/22-halaman-404.png)

<br>

## Penjelasan Kode

Struktur folder utama:

| Folder | Isi |
|---|---|
| `routes/web.php` | Semua route, dikelompokkan per middleware: tamu, karyawan (`auth, aktif, role:karyawan, ganti-password`), dan admin (`auth, aktif, role:admin`, prefix `/admin`) |
| `app/Enums` | `Role`, `JenisIzin`, `StatusIzin`, `StatusMasuk`, `StatusKeluar`, `StatusHarian`. Masing-masing punya method `label()` untuk teks di tampilan |
| `app/Http/Controllers` | Controller untuk karyawan (`Karyawan/`), admin (`Admin/`), dan login (`Auth/`) |
| `app/Http/Middleware` | `EnsureRole`, `EnsureAkunAktif`, `EnsurePasswordDiganti`, `SecurityHeaders` |
| `app/Http/Requests` | Validasi input, satu file per aksi |
| `app/Policies` | `PresensiPolicy`, `PengajuanIzinPolicy` |
| `app/Services` | `KalenderKerja`, `PresensiService`, `IzinService`, `RekapService` |
| `app/Support/Format.php` | Fungsi format waktu yang dipakai di semua halaman, misalnya `08.02` dan `Kamis, 10 Desember 2026` |
| `app/View/Components/PitaHari.php` | Komponen timeline jam kerja. |
| `app/Console/Commands/BuatAdmin.php` | Perintah `php artisan presensiku:buat-admin` untuk membuat akun admin di server |
| `app/Console/Commands/DataDemo.php` | Perintah `php artisan presensiku:data-demo` untuk mengisi data demo di server dengan password pilihan sendiri |
| `resources/css` | `tokens.css` (warna dan huruf), `app.css` (halaman karyawan), `admin-theme.css` (tampilan SB Admin) |
| `tests/Feature` | 94 feature test |

Berikut penjelasan kodenya.

### 1. Autentikasi dan Role

Login ditangani oleh `Auth/LoginController` dengan `Auth::attempt()`, yang mencocokkan password dengan hash bcrypt di database. Jumlah percobaan login dibatasi dua kali: 5 kali per menit untuk kombinasi email dan IP, serta 20 kali per menit untuk satu IP. Batas kedua ini mencegah satu orang mencoba menebak password banyak akun sekaligus. Setelah login berhasil, session dibuat ulang. Akun yang sudah dinonaktifkan tidak bisa masuk.

Pembagian halaman admin dan karyawan diatur di route:

```php
Route::middleware(['auth', 'aktif', 'role:karyawan', 'ganti-password'])->group(...);
Route::prefix('admin')->middleware(['auth', 'aktif', 'role:admin'])->group(...);
```

Role cukup disimpan di satu kolom `users.role`. Middleware `EnsureRole` mengecek kolom ini. Kalau karyawan membuka halaman admin, ia diarahkan kembali ke berandanya. Kalau mencoba mengirim data (POST, PUT, atau DELETE) ke halaman admin, aplikasi menolak dengan kode 403.

```php
if (! $user || $user->role->value !== $role) {
    if ($user && $request->isMethod('GET') && ! $request->expectsJson()) {
        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'karyawan.beranda');
    }
    abort(403, 'Halaman ini bukan untuk akun kamu.');
}
```

Ada dua middleware tambahan. `EnsureAkunAktif` langsung mengeluarkan pengguna yang akunnya dinonaktifkan admin walaupun masih dalam keadaan login. `EnsurePasswordDiganti` menahan karyawan di halaman profil sampai password awalnya diganti.

Untuk data milik masing-masing karyawan, pengecekannya memakai Policy. Contohnya di `PengajuanIzinPolicy`, pengajuan hanya bisa dibatalkan oleh pemiliknya dan selama statusnya masih menunggu:

```php
public function batalkan(User $user, PengajuanIzin $pengajuan): bool
{
    return $this->milik($user, $pengajuan) && $pengajuan->status === StatusIzin::Menunggu;
}
```

### 2. Check In

Logika check in ada di `PresensiService::checkIn()`:

```php
$sekarang = now();                       // jam diambil dari server, bukan dari request

if ($libur = $this->kalender->keteranganLibur($hari)) {          // akhir pekan atau hari libur
    $this->gagal("Hari ini libur ({$libur}). Check in tidak dibuka.");
}
if ($izin = $this->izinDisetujuiPada($karyawan, $hari)) { ... } // sedang izin, sakit, atau cuti
if ($sekarang->lt($buka)) { ... }                                // belum jam buka (2 jam sebelum shift)

return DB::transaction(function () use (...) {
    $ada = Presensi::where('karyawan_id', $karyawan->id)
        ->whereDate('tanggal', $hari)
        ->lockForUpdate()                // kunci data hari itu selama transaksi
        ->first();
    if ($ada) { $this->gagalSudahCheckIn($ada); }
    return Presensi::create([...]);
});
// kalau tetap bentrok, UniqueConstraintViolationException ditangkap
// dan ditampilkan sebagai "Kamu sudah check in hari ini pukul 08.02."
```

Check in ganda bisa terjadi kalau tombolnya ditekan dua kali atau aplikasi dibuka di dua tab. Untuk mencegahnya, ada tiga pengaman. Tombol langsung dinonaktifkan setelah diklik, data hari itu dikunci dengan `lockForUpdate()` di dalam transaksi, dan database punya unique index `(karyawan_id, tanggal)`.

Keterlambatan dihitung mulai dari batas toleransi. Contohnya, untuk shift 08.00 dengan toleransi 5 menit, check in pukul 08.12 dihitung terlambat 7 menit:

```php
$batas = $shift->masukPada($jamMasuk)->addMinutes($shift->toleransi_menit);
if ($jamMasuk->gt($batas)) {
    return [StatusMasuk::Terlambat, max(1, (int) floor($batas->diffInSeconds($jamMasuk) / 60))];
}
```

Kalau ada aturan yang dilanggar, service melempar `ValidationException` sehingga pesannya muncul di halaman.

### 3. Kalender Kerja

Penentuan hari kerja (Senin sampai Jumat, dikurangi tanggal di tabel `hari_libur`) hanya ditulis di satu tempat, yaitu `KalenderKerja`. Class ini dipakai untuk check in, menghitung jumlah hari cuti, dan membuat rekap, jadi hasilnya selalu sama di semua fitur.

```php
public function keteranganLibur(CarbonInterface|string $tanggal): ?string
{
    $t = $this->tanggal($tanggal);
    $libur = $this->liburTahun($t->year)[$t->toDateString()] ?? null;   // disimpan per tahun
    if ($libur !== null) return $libur;              // contoh: "Hari Raya Natal"
    if ($t->isWeekend()) return $t->translatedFormat('l');   // "Sabtu" atau "Minggu"
    return null;                                     // berarti hari kerja
}
```

Supaya tidak query berulang kali, daftar libur disimpan sementara per tahun selama satu request. Simpanan ini dihapus otomatis setiap kali data hari libur ditambah, diubah, atau dihapus.

### 4. Pengajuan Izin, Sakit, dan Cuti

`IzinService::ajukan()` mengecek pengajuan dengan urutan berikut:

1. Izin dan cuti paling cepat untuk hari ini, sedangkan sakit boleh diajukan sampai 7 hari ke belakang.
2. Rentang tanggalnya harus berisi minimal satu hari kerja.
3. Sakit lebih dari 1 hari kerja wajib melampirkan surat dokter.
4. Data karyawan dikunci di dalam transaksi supaya dua pengajuan yang dikirim bersamaan tidak sama-sama lolos.
5. Tanggalnya tidak boleh bentrok dengan pengajuan lain yang masih menunggu atau sudah disetujui.
6. Untuk cuti, jumlah hari kerjanya tidak boleh melebihi sisa cuti. Sisa cuti dihitung dari jatah tahunan dikurangi cuti yang sudah dipakai dan yang masih menunggu.

```php
$jumlah = $this->kalender->jumlahHariKerja($mulai, $selesai);
...
Karyawan::whereKey($karyawan->id)->lockForUpdate()->first();
$bentrok = $karyawan->pengajuanIzin()->aktif()->beririsan($mulai, $selesai)->first();
...
$path = $lampiran?->store("lampiran-izin/{$karyawan->id}", 'local');   // disimpan di folder privat
```

Lampiran divalidasi dengan aturan `mimes:jpg,jpeg,png,pdf|max:2048`, lalu disimpan dengan nama acak di `storage/app/private`, bukan di folder `public/`. File ini hanya bisa diunduh lewat `LampiranController`, yang mengecek hak akses dengan `$this->authorize('unduhLampiran', $pengajuan)`. Jadi yang bisa membukanya hanya pemilik pengajuan dan admin.

### 5. Status Harian

Status alpa, tidak check out, sedang bekerja, dan belum hadir tidak disimpan di database. Statusnya ditentukan oleh `PresensiService::statusHarian()` dari data yang ada:

```php
if ($presensi) {
    if ($presensi->jam_keluar === null) {
        return $tanggal->lt(today()) ? StatusHarian::TidakCheckout : StatusHarian::SedangBekerja;
    }
    ...
}
if ($izin) { return /* Izin, Sakit, atau Cuti */; }
if (! $hariKerja) { return StatusHarian::Libur; }
return $tanggal->lt(today()) ? StatusHarian::Alpa : StatusHarian::BelumHadir;
```

### 6. Rekap dan Laporan

`RekapService::rekapBulanan($tahun, $bulan, $departemen)` mengambil data karyawan, presensi, dan izin yang disetujui untuk bulan tersebut dengan tiga query saja, tanpa query terpisah untuk setiap karyawan. Setelah itu, rekap per karyawan dihitung di PHP memakai `statusHarian()` yang sama. Hari sebelum karyawan mulai bekerja tidak dihitung sebagai alpa, dan karyawan yang sudah nonaktif tidak dimasukkan ke rekap.

Dari data rekap ini, `LaporanController` membuat tiga jenis keluaran:

- PDF dengan Dompdf, dari view `admin/laporan/pdf.blade.php`
- CSV
- Versi cetak berupa halaman HTML yang bisa langsung dicetak dari browser

### 7. Dashboard

Log presensi di dashboard mengambil data baru setiap 30 detik lewat `fetch` ke route `admin.dashboard.log`. Route ini mengembalikan potongan HTML yang sudah jadi dari server, jadi format jam dan status tetap dihitung di PHP dan tidak perlu ditulis ulang di JavaScript. Baris baru diberi warna sorotan sebentar supaya mudah terlihat.

### 8. Timeline Jam Kerja

Timeline jam kerja dibuat sebagai komponen Blade `<x-pita-hari>` (`app/View/Components/PitaHari.php`). Komponen ini menghitung posisi rentang shift, jam kerja, dan jam sekarang dalam bentuk persen, dengan rentang pukul 06.00 sampai 22.00.

<br>
<br>

## Penjelasan Setiap File

Bagian ini menjelaskan isi setiap bagian kode secara garis besar: file ini untuk apa, dan fungsi-fungsi penting di dalamnya dipakai untuk apa. Semua path relatif terhadap folder aplikasi.

### 1. Gambaran Alur Request

Contohnya saat karyawan menekan tombol **Check in**:

```
Browser (form POST /presensi/check-in)
  → routes/web.php            mencari route yang cocok
  → Middleware                sudah login? akun aktif? role karyawan? sudah ganti password?
  → Karyawan\PresensiController@checkIn
  → PresensiService::checkIn  semua aturan presensi dicek di sini, lalu data disimpan
  → Model Presensi            menyimpan ke tabel presensi
  ← redirect ke beranda dengan pesan "Check in tercatat"
```

Prinsip yang dipakai di seluruh aplikasi:
- **Controller dibuat tipis.** Tugasnya hanya menerima input, memanggil service, lalu mengembalikan halaman.
- **Aturan bisnis ada di Service.** Contohnya aturan R-1 sampai R-10 untuk presensi dan I-1 sampai I-7 untuk izin.
- **Validasi input ada di Form Request.**
- **Hak akses diatur di dua tempat.** Middleware memisahkan area per role, sedangkan Policy mengecek kepemilikan data.


### 2. Routes

#### `routes/web.php`
Berisi semua alamat (URL) aplikasi, dibagi menjadi empat kelompok:

| Kelompok | Middleware | Isi |
|---|---|---|
| Autentikasi | `guest` | Halaman login dan proses login. Logout hanya untuk yang sudah login. |
| Lampiran izin | `auth`, `aktif` | Unduh lampiran. Hak aksesnya dicek oleh Policy. |
| Web presensi (`/`) | `auth`, `aktif`, `role:karyawan`, `ganti-password` | Beranda, check in/out, riwayat, izin, profil. |
| Panel admin (`/admin`) | `auth`, `aktif`, `role:admin` | Dashboard, presensi, izin, karyawan, master data, laporan. |

Master data (departemen, jabatan, shift, hari libur) memakai `Route::resource` supaya route CRUD-nya dibuat otomatis.

#### `routes/console.php`
Bawaan Laravel dan tidak dipakai oleh fitur aplikasi.


### 3. Middleware

Middleware adalah pemeriksaan yang berjalan sebelum request sampai ke controller. Semuanya didaftarkan di `bootstrap/app.php`.

| File | Alias | Fungsi |
|---|---|---|
| `EnsureRole.php` | `role:` | Memastikan role pengguna sesuai dengan area yang dibuka. Kalau karyawan membuka halaman admin, ia diarahkan kembali ke berandanya. Selain itu, request ditolak dengan kode 403. |
| `EnsureAkunAktif.php` | `aktif` | Kalau akun dinonaktifkan admin saat pengguna sedang login, pengguna langsung dikeluarkan. |
| `EnsurePasswordDiganti.php` | `ganti-password` | Karyawan baru yang masih memakai password awal dipaksa ke halaman profil untuk mengganti password dulu. |
| `SecurityHeaders.php` | (otomatis di semua halaman) | Menambahkan header keamanan, misalnya anti-sniffing, anti-iframe dari situs lain, dan HSTS di HTTPS. Halaman yang membutuhkan login juga diberi `no-store` supaya tidak disimpan di cache browser. |


### 4. Controller

#### 4.1 Autentikasi

**`Auth/LoginController.php`**
- `create()`: menampilkan halaman login.
- `store()`: memproses login.
  - Ada dua pembatasan: 5 kali percobaan per menit untuk tiap kombinasi email dan IP, serta 20 kali per menit untuk tiap IP.
  - Akun nonaktif ditolak.
  - Login yang gagal dicatat ke `storage/logs/keamanan.log` supaya bisa dibaca Fail2ban di server.
  - Login yang berhasil diarahkan sesuai role.
- `destroy()`: logout, lalu sesi dihapus.

#### 4.2 Web presensi (karyawan)

**`Karyawan/BerandaController.php`**
- `index()`: menyiapkan isi beranda, yaitu sapaan, kondisi hari ini (apakah sudah check in, sedang libur, sedang cuti, dan seterusnya) dan ringkasan minggu ini.

**`Karyawan/PresensiController.php`**
- `checkIn()` dan `checkOut()`: memanggil `PresensiService` dengan IP dan user agent pengguna.
- `balas()`: menyesuaikan bentuk balasan. Form biasa dibalas dengan redirect, sedangkan request lewat `fetch` dibalas dengan JSON.

**`Karyawan/RiwayatController.php`**
- `index()`: menampilkan riwayat presensi satu bulan beserta ringkasannya (hadir, terlambat, dan seterusnya).
- `bulanDipilih()`: membaca bulan dari URL. Kalau tidak valid, dipakai bulan ini.

**`Karyawan/IzinController.php`**
- `index()`: daftar pengajuan milik karyawan dan sisa jatah cuti.
- `create()`: form pengajuan, ditambah daftar hari libur supaya jumlah hari kerja bisa dihitung langsung di form.
- `store()`: mengirim pengajuan lewat `IzinService::ajukan`.
- `batalkan()`: membatalkan pengajuan yang masih menunggu. Kepemilikannya dicek lewat Policy.

**`Karyawan/ProfilController.php`**
- `show()`: halaman profil.
- `update()`: mengubah nomor HP. Hanya kolom ini yang boleh diubah karyawan.
- `password()`: ganti password. Setelah berhasil, sesi di perangkat lain ikut dikeluarkan.

#### 4.3 Lampiran

**`LampiranController.php`**
- `__invoke()`: mengunduh lampiran izin dari storage privat. Policy `unduhLampiran` memastikan hanya pemiliknya atau admin yang bisa mengunduh.

#### 4.4 Panel admin

**`Admin/DashboardController.php`**
- `index()`: halaman dashboard yang berisi komposisi kehadiran hari ini, log presensi, pengajuan menunggu, dan grafik 14 hari kerja.
- `log()`: endpoint JSON yang dipanggil JavaScript setiap 30 detik untuk memperbarui log dan komposisi.

**`Admin/PresensiController.php`**
- `index()`: daftar presensi dengan filter tanggal, departemen, karyawan, dan status.
- `show()`: detail satu presensi, termasuk IP, perangkat, dan riwayat koreksi.
- `koreksi()`: admin mengubah jam masuk atau keluar dengan alasan wajib. Statusnya dihitung ulang.
- `create()` dan `store()`: menambah presensi manual untuk karyawan yang lupa check in.

**`Admin/IzinController.php`**
- `index()`: daftar pengajuan dengan tab per status serta filter jenis dan departemen.
- `show()`: detail pengajuan dan lampiran, ditambah peringatan kalau di tanggal itu sudah ada presensi.
- `setujui()` dan `tolak()`: memproses pengajuan lewat `IzinService`.

**`Admin/KaryawanController.php`**
- `index()`: daftar karyawan dengan pencarian dan filter.
- `create()` dan `store()`: menambah karyawan sekaligus membuat akun login dengan password awal acak. Password awal hanya ditampilkan sekali.
- `show()`: profil karyawan, sisa cuti, dan ringkasan kehadiran.
- `edit()` dan `update()`: mengubah data karyawan.
- `toggleAktif()`: mengaktifkan atau menonaktifkan karyawan. Karyawan tidak pernah dihapus, dan saat dinonaktifkan sesinya ikut dihapus.
- `resetPassword()`: membuat password awal baru dan mengeluarkan karyawan dari semua sesi.
- `pilihan()`: daftar departemen, jabatan, dan shift untuk dropdown form.
- `passwordAwal()`: membuat password acak.

**`Admin/DepartemenController.php`, `JabatanController.php`, `ShiftController.php`, `HariLiburController.php`**

Keempatnya adalah CRUD master data dengan pola yang sama:
- `index`: daftar data, 20 per halaman.
- `create` dan `store`: tambah data.
- `edit` dan `update`: ubah data.
- `destroy`: hapus data.
  - Departemen, jabatan, dan shift tidak bisa dihapus kalau masih dipakai karyawan. Admin mendapat pesan yang menjelaskan alasannya.
  - Hari libur bisa difilter per tahun di `index`, dan setiap perubahannya langsung memengaruhi perhitungan hari kerja.

**`Admin/LaporanController.php`**
- `index()`: tabel rekap bulanan.
- `pdf()`, `csv()`, `cetak()`: rekap yang sama dalam bentuk PDF, CSV, atau halaman cetak.
- `data()`: mengambil filter (bulan, departemen) dan rekap dari `RekapService`. Dipakai bersama oleh keempat format supaya angkanya selalu sama.
- `namaBerkas()`: membuat nama file unduhan.
- `selCsv()`: menetralkan isi sel yang diawali `=`, `+`, `-`, atau `@` supaya tidak dijalankan sebagai rumus di Excel.


### 5. Form Request (Validasi)

Setiap aksi tulis punya satu Form Request di `app/Http/Requests/`. Isinya `rules()` (aturan validasi) dan `messages()` (pesan error berbahasa Indonesia).

| File | Dipakai untuk | Yang divalidasi |
|---|---|---|
| `LoginRequest` | Login | Email dan password wajib diisi |
| `StoreIzinRequest` | Ajukan izin | Jenis, tanggal (selesai ≥ mulai, maksimal 14 hari), alasan 10–500 karakter, lampiran jpg/png/pdf maksimal 2 MB |
| `SetujuiIzinRequest` | Setujui izin | Catatan opsional dan konfirmasi |
| `TolakIzinRequest` | Tolak izin | Catatan wajib |
| `KoreksiPresensiRequest` | Koreksi presensi | Jam masuk, jam keluar (setelah jam masuk), alasan wajib minimal 5 karakter |
| `StorePresensiManualRequest` | Presensi manual | Karyawan, tanggal (tidak di masa depan), jam, alasan |
| `KaryawanRequest` | Tambah/ubah karyawan | NIP dan email unik, relasi departemen/jabatan/shift harus ada, jatah cuti |
| `DepartemenRequest` | Departemen | Kode unik (otomatis diubah ke huruf besar), nama |
| `JabatanRequest` | Jabatan | Nama unik |
| `ShiftRequest` | Shift | Nama unik, jam pulang setelah jam masuk, toleransi 0–120 menit |
| `HariLiburRequest` | Hari libur | Tanggal unik, keterangan |
| `UpdateProfilRequest` | Profil | Format nomor HP |
| `UpdatePasswordRequest` | Ganti password | Password lama benar, password baru minimal 8 karakter berisi huruf dan angka, berbeda dari yang lama, dan dikonfirmasi |

Aturan yang butuh data dari database, seperti tumpang tindih tanggal dan sisa cuti, tidak dicek di sini melainkan di Service.


### 6. Service (Aturan Bisnis)

Ini bagian paling penting. Semua aturan dari PRD ada di folder `app/Services/`.

#### `KalenderKerja.php`
Satu-satunya tempat yang menentukan apakah sebuah tanggal termasuk hari kerja (Senin–Jumat, bukan hari libur). Logika ini tidak ditulis ulang di tempat lain.
- `adalahHariKerja()`: hari kerja atau bukan.
- `keteranganLibur()`: alasan sebuah tanggal libur ("Sabtu", "Natal", dan seterusnya), atau `null` kalau hari kerja.
- `hariKerjaAntara()` dan `jumlahHariKerja()`: daftar atau jumlah hari kerja dalam suatu rentang. Dipakai untuk menghitung jumlah hari cuti.
- `hariKerjaTerakhir()`: N hari kerja terakhir, untuk grafik dashboard.
- `lupakan()`: menghapus cache hari libur. Dipanggil otomatis saat tabel hari libur berubah.

#### `PresensiService.php`
Semua aturan check in dan check out (R-1 sampai R-10).
- `kondisiHariIni()`: merangkum keadaan karyawan hari ini (belum masuk, sudah masuk, selesai, libur, cuti, terlalu pagi) untuk menentukan tombol di beranda.
- `checkIn()`:
  - Memeriksa hari libur, izin yang sudah disetujui, dan jendela waktu (dibuka 2 jam sebelum shift).
  - Menghitung status terlambat.
  - Menyimpan dengan transaksi dan `lockForUpdate` supaya tidak terjadi presensi ganda.
- `checkOut()`: mencatat jam keluar dan status pulang cepat.
- `koreksi()`: dipakai admin untuk mengubah jam presensi. Statusnya dihitung ulang, lalu siapa yang mengoreksi, kapan, dan alasannya dicatat.
- `tambahManual()`: presensi manual oleh admin.
- `hitungStatusMasuk()` dan `hitungStatusKeluar()`: rumus tepat waktu atau terlambat, dan normal atau pulang cepat.
- `statusHarian()`: menentukan status satu hari (tepat waktu, terlambat, alpa, cuti, tidak check out, dan seterusnya). Status alpa dihitung di sini, tidak disimpan di database.
- `izinDisetujuiPada()`: mencari izin yang disetujui pada suatu tanggal.

#### `KondisiHariIni.php`
Objek hasil `kondisiHariIni()`.
- `tahap()`: tahap hari ini.
- `bisaCheckIn()` dan `bisaCheckOut()`: apakah tombol aktif.
- `keterangan()`: teks di bawah tombol, misalnya "Masuk 08.02, terlambat 2 menit".

#### `IzinService.php`
Semua aturan pengajuan izin (I-1 sampai I-7).
- `ajukan()`:
  - Mengecek batas tanggal, jumlah hari kerja, dan lampiran untuk sakit lebih dari 1 hari.
  - Di dalam transaksi, mengecek tumpang tindih dengan pengajuan lain dan sisa jatah cuti.
  - Menyimpan lampiran di storage privat.
- `batalkan()`: pembatalan oleh karyawan, hanya kalau statusnya masih menunggu.
- `setujui()`: persetujuan oleh admin. Kalau di tanggal itu sudah ada presensi, admin diminta konfirmasi dulu.
- `tolak()`: penolakan dengan catatan.
- `cutiTerpakai()`, `sisaCuti()`, `cutiTersedia()`: menghitung jatah cuti tahunan.
- `presensiDalamRentang()`: jumlah presensi di rentang pengajuan, untuk peringatan I-7.

#### `RekapService.php`
Mengolah data untuk tampilan dan laporan.
- `harian()`: daftar hari beserta statusnya untuk seorang karyawan. Dipakai di riwayat dan beranda.
- `komposisiHariIni()`: jumlah karyawan tepat waktu, terlambat, izin/sakit/cuti, dan belum hadir untuk bar di dashboard.
- `logHariIni()`: daftar presensi hari ini untuk log di dashboard.
- `tingkatKehadiran()`: persentase kehadiran 14 hari kerja terakhir untuk grafik.
- `rekapBulanan()`: rekap per karyawan untuk laporan.
- `ringkasHarian()`: menjumlahkan status dari sekumpulan hari.

#### `HariKaryawan.php`
Objek sederhana yang mewakili satu hari milik seorang karyawan: tanggal, libur atau tidak, presensi, izin, dan status. Dihasilkan oleh `RekapService::harian()`.


### 7. Model

Model mewakili tabel database. Karena nama tabelnya berbahasa Indonesia, setiap model menulis `$table` secara eksplisit. Setiap model juga memakai `$fillable` supaya hanya kolom tertentu yang bisa diisi.

| Model | Tabel | Relasi dan fungsi penting |
|---|---|---|
| `User` | `users` | `karyawan()` (punya satu profil karyawan), `isAdmin()`, `isKaryawan()`, `inisial()` untuk avatar, `keluarkanSesi()` untuk menghapus semua sesi login pengguna |
| `Karyawan` | `karyawan` | `user()`, `departemen()`, `jabatan()`, `shift()`, `presensi()`, `pengajuanIzin()`; `scopeAktif()` untuk mengambil karyawan aktif saja; `nama` diambil dari akun |
| `Presensi` | `presensi` | `karyawan()`, `korektor()` (admin yang mengoreksi); `tidakCheckout()`, `durasiMenit()` |
| `PengajuanIzin` | `pengajuan_izin` | `karyawan()`, `peninjau()`; scope `aktif()` (menunggu atau disetujui), `disetujui()`, `beririsan()` (rentang tanggal yang bertabrakan); `mencakup()` |
| `Shift` | `shift` | `karyawan()`; `masukPada()` dan `pulangPada()` menghasilkan jam masuk dan pulang pada tanggal tertentu |
| `Departemen` | `departemen` | `karyawan()` |
| `Jabatan` | `jabatan` | `karyawan()` |
| `HariLibur` | `hari_libur` | Tanggal libur dan keterangannya |

`casts()` di setiap model mengubah kolom menjadi tipe yang sesuai, misalnya tanggal menjadi Carbon dan status menjadi Enum.


### 8. Enum

Folder `app/Enums/` berisi nilai-nilai status yang tetap. Di database nilainya disimpan sebagai string, sedangkan di kode dipakai sebagai Enum supaya tidak salah ketik.

| Enum | Nilai | Fungsi tambahan |
|---|---|---|
| `Role` | admin, karyawan | `label()` |
| `JenisIzin` | izin, sakit, cuti | `label()` |
| `StatusIzin` | menunggu, disetujui, ditolak, dibatalkan | `label()`, `final()` (sudah tidak bisa diubah), `tone()` (warna badge) |
| `StatusMasuk` | tepat_waktu, terlambat | `label()` |
| `StatusKeluar` | normal, pulang_cepat | `label()` |
| `StatusHarian` | tepat waktu, terlambat, pulang cepat, tidak check out, sedang bekerja, izin, sakit, cuti, alpa, belum hadir, libur | `label()`, `tone()`. Ini status hasil perhitungan, bukan kolom database. |


### 9. Policy

Policy memastikan pengguna hanya bisa mengakses data yang memang haknya.

**`PresensiPolicy.php`**
- `view()`: presensi hanya bisa dilihat pemiliknya atau admin.
- `koreksi()`: hanya admin yang bisa mengoreksi.

**`PengajuanIzinPolicy.php`**
- `view()` dan `unduhLampiran()`: hanya pemilik pengajuan atau admin.
- `batalkan()`: hanya pemilik.
- `tinjau()`: hanya admin.


### 10. Support dan View Component

#### `app/Support/Format.php`
Semua format waktu dan tanggal di aplikasi lewat file ini, supaya tampilannya seragam:
- `jam()`, `jamShift()`, `rentangJam()`: menghasilkan format seperti `08.02` atau `08.00–17.00`.
- `tanggal()`, `tanggalTanpaHari()`, `tanggalPendek()`, `hariPendek()`, `bulan()`, `rentangTanggal()`: menghasilkan format seperti "Kamis, 10 Desember 2026" atau "10–12 Des".
- `durasi()`: menghasilkan format seperti "9 jam 9 menit".
- `waktuLengkap()`: tanggal sekaligus jam.

#### `app/View/Components/PitaHari.php`
Komponen *timeline* jam kerja (bar horizontal dari jam 06.00 sampai 22.00).
- Konstruktornya menghitung posisi dalam persen di PHP:
  - jendela shift,
  - bar jam kerja,
  - celah terlambat,
  - garis "sekarang" untuk hari ini,
  - arsiran untuk izin.
- `susunLabel()`: membuat teks untuk pembaca layar, misalnya "Masuk 08.12, terlambat 7 menit".

Tampilannya ada di `resources/views/components/pita-hari.blade.php`.


### 11. Perintah Artisan

| Perintah | File | Fungsi |
|---|---|---|
| `php artisan presensiku:buat-admin` | `Console/Commands/BuatAdmin.php` | Membuat akun admin di server. Password diketik sendiri dan harus kuat (minimal 12 karakter, huruf besar, huruf kecil, angka). |
| `php artisan presensiku:data-demo` | `Console/Commands/DataDemo.php` | Mengisi data demo di server memakai admin yang sudah ada. Password akun karyawan demo diketik sendiri, jadi bukan `password`. |


### 12. Konfigurasi Aplikasi

#### `bootstrap/app.php`
- Mendaftarkan alias middleware (`role`, `aktif`, `ganti-password`) dan memasang `SecurityHeaders` di semua halaman web.
- Mengatur ke mana pengguna diarahkan: tamu ke halaman login, pengguna yang sudah login ke halaman sesuai role.

#### `app/Providers/AppServiceProvider.php`
- Mengatur bahasa tanggal ke Bahasa Indonesia.
- Memakai pagination Bootstrap 5.
- Mendaftarkan folder `views/layouts` sebagai komponen, sehingga layout bisa dipakai sebagai `<x-layout::karyawan>`, `<x-layout::admin>`, dan `<x-layout::auth>`.
- Menghapus cache hari libur di `KalenderKerja` setiap kali data hari libur berubah.

#### `config/logging.php`
Menambahkan channel `keamanan` yang menulis ke `storage/logs/keamanan.log`. Channel ini mencatat login gagal untuk Fail2ban.


### 13. Database

#### Migration (`database/migrations/`)
| File | Isi |
|---|---|
| `create_users_table` | Tabel akun: email, password, role, status aktif, wajib ganti password. Juga tabel sesi dan reset password bawaan Laravel. |
| `create_cache_table`, `create_jobs_table` | Bawaan Laravel (cache, rate limiter, queue). |
| `create_departemen_table` | Kode unik dan nama. |
| `create_jabatan_table` | Nama jabatan. |
| `create_shift_table` | Jam masuk, jam pulang, toleransi menit. |
| `create_karyawan_table` | Profil karyawan, terhubung ke users, departemen, jabatan, shift. Master data tidak bisa dihapus selama masih dipakai (`restrictOnDelete`). |
| `create_hari_libur_table` | Tanggal libur (unik) dan keterangan. |
| `create_presensi_table` | Jam masuk/keluar, status, IP, user agent, data koreksi. Unik per karyawan per tanggal. |
| `create_pengajuan_izin_table` | Jenis, tanggal, jumlah hari kerja, alasan, lampiran, status, catatan dan peninjau. |

#### Seeder (`database/seeders/DatabaseSeeder.php`)
Membuat data demo:
- 1 admin
- 3 departemen, 4 jabatan, 2 shift
- hari libur
- 12 karyawan
- presensi 30 hari kerja terakhir
- contoh pengajuan untuk setiap status

Hasilnya selalu sama karena memakai seed acak yang tetap. Seeder ini menolak jalan di server produksi; untuk server dipakai `presensiku:data-demo`.

#### Factory (`database/factories/`)
Pembuat data palsu untuk tes, satu per model: `UserFactory`, `KaryawanFactory`, `PresensiFactory`, dan seterusnya.


### 14. Tampilan (Blade)

#### Layout (`resources/views/layouts/`)
| File | Fungsi |
|---|---|
| `kepala.blade.php` | Bagian `<head>` yang dipakai bersama (meta, judul, favicon, token CSRF). |
| `karyawan.blade.php` | Kerangka web presensi: header, navigasi bawah di HP atau atas di desktop, area konten. |
| `admin.blade.php` | Kerangka panel admin (SB Admin): topnav, sidebar menu, area konten. |
| `auth.blade.php` | Kerangka halaman login. |

#### Halaman karyawan (`resources/views/karyawan/`)
- `beranda.blade.php`: jam besar, tombol check in/out, kartu hari ini, ringkasan minggu ini.
- `riwayat.blade.php`: riwayat per bulan beserta timeline jam kerja.
- `izin/index.blade.php` dan `izin/create.blade.php`: daftar pengajuan dan form pengajuan.
- `profil.blade.php`: data diri, ubah nomor HP, ganti password.

#### Halaman admin (`resources/views/admin/`)
- `dashboard.blade.php`: komposisi, log presensi, pengajuan menunggu, grafik.
- `partials/komposisi.blade.php` dan `partials/log-presensi.blade.php`: potongan halaman yang juga dikirim lewat JSON saat polling.
- `presensi/`: daftar, detail dan koreksi, tambah manual.
- `izin/`: daftar per tab dan halaman tinjau.
- `karyawan/`: daftar, form, detail.
- `master/{departemen,jabatan,shift,hari-libur}/`: daftar dan form tiap master data.
- `laporan/`: `index` (halaman rekap), `tabel` (tabel rekap yang dipakai bersama), `pdf` (template PDF), `cetak` (versi cetak).

#### Komponen (`resources/views/components/`)
| Komponen | Fungsi |
|---|---|
| `<x-badge-status>` | Label status berwarna yang selalu disertai teks. |
| `<x-pita-hari>` | Timeline jam kerja. |
| `<x-slot-waktu>` | Kotak jam masuk atau jam pulang di beranda. |
| `<x-empty-state>` | Tampilan saat daftar kosong. |
| `<x-field-error>` | Pesan error di bawah field form. |
| `<x-ringkasan-error>` | Ringkasan error di atas form. |
| `<x-toast>` | Notifikasi berhasil atau gagal setelah aksi. |

#### Halaman error (`resources/views/errors/`)
Halaman 403, 404, 419 (sesi habis), 429 (terlalu banyak percobaan), 500, dan 503 dalam Bahasa Indonesia, memakai `layout.blade.php` yang sama.

#### Login (`resources/views/auth/login.blade.php`)
Form email dan password, dengan tombol untuk menampilkan password.


### 15. CSS dan JavaScript

#### CSS (`resources/css/`)
| File | Fungsi |
|---|---|
| `tokens.css` | Semua warna, font, dan ukuran sebagai variabel CSS. Ini satu-satunya tempat kode warna hex ditulis. |
| `komponen.css` | Gaya komponen yang dipakai bersama (badge, timeline, toast, empty state). |
| `app.css` | Gaya web presensi karyawan, mobile-first. |
| `admin-theme.css` | Penyesuaian tampilan SB Admin dengan warna dan gaya Presensiku. |
| `laporan-cetak.css` | Gaya PDF dan versi cetak. Nilai warnanya disalin dari `tokens.css` karena DomPDF tidak mendukung variabel CSS. |

`resources/scss/admin.scss` meng-compile ulang SCSS SB Admin dengan Bootstrap 5.3 dan mengatur tinggi topnav.

#### JavaScript (`resources/js/`)
**`bersama.js`**: fungsi yang dipakai di kedua area:
- `kunciSubmit()`: menonaktifkan tombol saat form dikirim supaya tidak terkirim dua kali.
- `konfirmasiAksi()`: konfirmasi sebelum aksi penting.
- `toast()`: menutup notifikasi otomatis.
- `fokusError()`: memindahkan fokus ke field yang error.
- `tampilSandi()`: tombol tampilkan atau sembunyikan password.

**`app.js`** (web presensi):
- `jamBerjalan()`: jam besar di beranda. Jam ini hanya untuk tampilan, karena waktu yang disimpan tetap dari server.
- `hitunganIzin()`: menghitung jumlah hari kerja secara langsung saat karyawan memilih tanggal di form izin.

**`admin.js`** (panel admin):
- `sidenav()`: buka-tutup sidebar di HP.
- `tooltip()`: mengaktifkan tooltip Bootstrap.
- `grafik()`: grafik tingkat kehadiran dengan Chart.js.
- `pollingLog()`: mengambil log presensi terbaru setiap 30 detik dan menyorot baris yang baru.
- `formTinjau()`: mengatur form setujui/tolak, misalnya catatan wajib saat menolak.


### 16. Bahasa

Folder `lang/id/` berisi terjemahan Bahasa Indonesia untuk pesan validasi (`validation.php`), login (`auth.php`), pagination, dan password. `lang/id.json` berisi terjemahan teks lain yang dipakai di aplikasi.


### 17. Tes

Semua tes ada di `tests/Feature/` dan dijalankan dengan `php artisan test`. Totalnya 94 tes. Jam diatur dengan `travelTo()` supaya hasil tes tidak bergantung pada jam saat tes dijalankan.

| File | Yang diuji |
|---|---|
| `AksesRoleTest` | Login, pengalihan per role, akun nonaktif, batas percobaan login, karyawan tidak bisa membuka admin, policy, ganti password. |
| `CheckInTest` | Semua aturan check in: tepat waktu, terlambat, jam klien diabaikan, jendela waktu, ganda, libur, cuti, IP. |
| `CheckOutTest` | Check out normal, pulang cepat, tanpa check in, ganda, tidak check out. |
| `PengajuanIzinTest` | Validasi form, batas tanggal, tumpang tindih, jatah cuti, lampiran, pembatalan. |
| `PersetujuanIzinTest` | Setujui, tolak (catatan wajib), status final, konfirmasi bila sudah ada presensi. |
| `MasterDataTest` | CRUD master data, master yang dipakai tidak bisa dihapus, tambah karyawan, koreksi, presensi manual. |
| `RekapTest` | Kalender kerja, rekap bulanan, dashboard, polling, ekspor PDF/CSV, riwayat. |
| `KeamananTest` | Header keamanan, login per IP, sesi dihapus saat reset password, CSV aman, pencatatan login gagal. |
| `DataDemoTest` | Perintah data demo untuk server. |

`tests/TestCase.php` berisi fungsi bantu untuk tes, misalnya membuat admin, membuat karyawan, dan mengatur tanggal ke hari kerja tertentu.


### 18. Deploy

| File | Fungsi |
|---|---|
| `deploy/buat-paket.sh` | Dijalankan di laptop. Membuild aset dengan Vite, lalu membungkus kode menjadi `presensiku.tar.gz` (tanpa `.env`, `vendor`, `node_modules`, dan tes). |
| `deploy/setup-server.sh` | Dijalankan di server Ubuntu. Isinya: |

Yang dikerjakan `setup-server.sh`:
- memasang Nginx, PHP 8.4, MySQL, dan Composer
- membuat database dan user MySQL khusus aplikasi
- membuat `.env` produksi
- menjalankan migrate
- mengatur Nginx beserta batas request per IP
- menyalakan firewall UFW
- memasang Fail2ban untuk SSH, login aplikasi, dan batas request;
- memasang HTTPS dari Let's Encrypt.

<br>
<br>

## Kontribusi AI

Dalam proyek ini, saya memakai Claude untuk membantu mengembangkan aplikasi. Bagian yang dibantu oleh Claude meliputi:

- desain tampilan aplikasi
- pengembangan kode
- testing dan pengecekan keamanan

Bagian yang saya kerjakan sendiri secara manual meliputi:

- menentukan fitur aplikasi
- membuat skema database dan alur aplikasi
- testing manual
- revisi manual
