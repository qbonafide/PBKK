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
| `resources/css` | `tokens.css` (warna dan huruf), `app.css` (halaman karyawan), `admin-theme.css` (tampilan SB Admin) |
| `tests/Feature` | 90 feature test |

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
