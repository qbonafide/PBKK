Laporan dibuat oleh:
```
Nama: Christina Tan
NRP: 5025241060
```

Latihan PBKK Week 14 - Membuat aplikasi Ticketin: Online Ticket Booking & Management System

<br>

## Ringkasan Aplikasi

Ticketin adalah aplikasi web pemesanan dan pengelolaan tiket acara, seperti konser, seminar, workshop, festival, dan kegiatan komunitas. Aplikasi ini mencakup seluruh alur tiket:

1. Penyelenggara membuat acara dan kategori tiket.
2. Admin menyetujui dan mempublikasikan acara.
3. Customer mencari acara, memesan, lalu membayar.
4. Setelah pembayaran terverifikasi, sistem menerbitkan e-ticket ber-QR Code.
5. Petugas memindai QR Code di pintu masuk untuk check-in.
6. Admin dan penyelenggara memantau penjualan lewat dashboard dan laporan PDF/Excel.

Ada empat role pengguna:

| Role | Hak akses utama |
|---|---|
| Super Admin | Mengelola seluruh data: acara, kategori, pengguna, pembayaran, laporan, dan pengaturan |
| Event Organizer | Mengelola acara dan tiket miliknya sendiri, melihat pesanan dan laporan acaranya |
| Ticket Officer | Memindai QR Code (check-in) pada acara yang ditugaskan kepadanya |
| Customer | Mencari acara, memesan dan membayar tiket, mengunduh e-ticket |

<br>

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP CodeIgniter |
| Database | MySQL |
| Frontend | Tailwind CSS v4, Alpine.js, Lucide Icons, Chart.js |
| QR Code | `chillerlan/php-qrcode` (generate di server), `jsQR` (pindai lewat kamera) |
| PDF & Excel | Dompdf, PhpSpreadsheet |

<br>

## Arsitektur Aplikasi

Ticketin memakai pola **MVC CodeIgniter 4** yang ditambah **Service Layer**. Logika bisnis yang penting (stok, pembayaran, e-ticket, check-in) dipisahkan dari controller.

```
┌──────────────────────────────────────────────────────────────┐
│  View (PHP + Tailwind + Alpine.js) — UI                      │
│      ↕                                                        │
│  Filter (auth, guest, role, csrf) — cek login & hak akses     │
│      ↕                                                        │
│  Controller — terima request, validasi input, panggil service │
│      ↕                                                        │
│  Service — logika bisnis + database transaction               │
│   (Booking, Payment, Ticket, Checkin, Report)                 │
│      ↕                                                        │
│  Model (Query Builder) — akses tabel                          │
│      ↕                                                        │
│  MySQL — database db_Ticketin                                  │
└──────────────────────────────────────────────────────────────┘
        ↑ Payment gateway mengirim callback ke /webhooks/payment
```

<br>

## Fitur pada Ticketin

| Fitur | Deskripsi | Kebutuhan PRD |
|---|---|---|
| Autentikasi | Registrasi, login, logout, lupa & reset password, password di-hash | FR-001 – FR-004 |
| Manajemen pengguna & RBAC | Admin menambah/mengubah pengguna, mengaktifkan/menonaktifkan akun, dan menugaskan officer ke acara. Setiap halaman dibatasi per role | FR-005 – FR-007 |
| Manajemen acara | CRUD acara, upload poster, kategori acara, jadwal, lokasi, dan status publikasi (draf → review → publikasi → arsip) | FR-008 – FR-015 |
| Katalog acara | Daftar acara dengan pencarian dan filter kategori, kota, waktu, rentang harga, dan "hanya acara gratis" | FR-016, FR-017 |
| Kategori tiket | Harga, kuota, periode penjualan, maksimal tiket per pesanan, sisa stok, aktif/nonaktif | FR-018 – FR-025 |
| Pemesanan | Pilih tiket, total dihitung otomatis, data pemesan dan peserta, kode booking unik, batas waktu bayar 15 menit, booking kedaluwarsa dibatalkan otomatis | FR-026 – FR-035 |
| Pembayaran | Virtual Account, QRIS, e-wallet, webhook dengan verifikasi signature, verifikasi manual oleh admin, histori dan log callback, bukti transaksi PDF | FR-036 – FR-044 |
| E-Ticket | Diterbitkan otomatis setelah lunas, kode unik + QR Code, bisa diunduh sebagai PDF | FR-045 – FR-049, FR-051 |
| Check-in QR | Pindai lewat kamera atau ketik kode. Sistem mengecek keaslian tiket, status bayar, dan status pemakaian, lalu mencatat waktu check-in | FR-052 – FR-060 |
| Laporan | 7 laporan (acara, penjualan, transaksi, pendapatan, per kategori tiket, peserta, kehadiran), masing-masing bisa diekspor ke PDF dan Excel | FR-061 – FR-067 |
| Dashboard | Statistik pendapatan, penjualan, grafik, dan pesanan terbaru. Isinya berbeda untuk tiap role | FR-068 |
| Pengaturan | Biaya layanan, batas waktu pembayaran, dan wajib persetujuan admin untuk acara baru | — |

<br>

## Schema Database

Database yang dipakai adalah `db_Ticketin` di MySQL. Seluruh tabel dibuat lewat **migration** (`app/Database/Migrations`), dan data contoh diisi lewat **seeder** (`TicketinSeeder`).

| Tabel | Kolom penting | Keterangan |
|---|---|---|
| roles | id, role_name, label | Master role: admin, organizer, officer, customer |
| users | id, role_id, name, email, password, phone, status, reset_token | Akun pengguna (password di-hash) |
| event_categories | id, category_name, slug, icon | Kategori acara |
| events | id, organizer_id, category_id, event_name, slug, poster, event_date, start_time, venue, city, status | Data acara |
| ticket_categories | id, event_id, ticket_name, price, quota, reserved_qty, sold_qty, max_per_order, sale_start, sale_end, status | Kategori tiket beserta stoknya |
| bookings | id, booking_code, user_id, event_id, customer_*, attendees (JSON), subtotal, admin_fee, total_amount, status, expired_at, paid_at | Pesanan |
| booking_items | id, booking_id, ticket_category_id, ticket_name, quantity, unit_price, subtotal | Rincian pesanan (nama dan harga disimpan sebagai snapshot) |
| payments | id, booking_id, payment_reference, payment_method, va_number, amount, payment_status, verified_by | Transaksi pembayaran |
| payment_logs | id, payment_id, gateway_event_id, payload, signature_valid, result | Log setiap callback payment gateway |
| e_tickets | id, booking_item_id, ticket_code, attendee_name, qr_token, status, used_at | E-ticket per peserta |
| check_ins | id, e_ticket_id, event_id, officer_id, scanned_code, checkin_time, status | Riwayat pemindaian |
| event_officers | id, event_id, officer_id | Penugasan officer ke acara |
| activity_logs | id, user_id, activity, description, ip_address | Audit aktivitas penting |
| settings | key, value | Pengaturan aplikasi |

Relasi dan aturan yang diterapkan:

- **Foreign key:**
  - `users → roles`
  - `events → users` (organizer) dan `events → event_categories`
  - `ticket_categories → events`
  - `bookings → users, events`
  - `booking_items → bookings, ticket_categories`
  - `payments → bookings`
  - `e_tickets → booking_items`
  - `check_ins → e_tickets, events, users`
  - `payment_logs → payments`
- **unique coloumn:** `users.email`, `events.slug`, `bookings.booking_code`, `payments.payment_reference`, `e_tickets.ticket_code`, `e_tickets.qr_token`, dan `payment_logs.gateway_event_id`.
- **Status sebagai ENUM:**
  - acara: `draft / review / published / archived`
  - booking: `pending / paid / expired / cancelled / refunded`
  - tiket: `valid / used / cancelled`
- **Stok tersedia** dihitung dengan rumus `kuota − reserved_qty − sold_qty`.
- **Soft delete** untuk `users`, `events`, `event_categories`, dan `ticket_categories`, sehingga data yang sudah punya transaksi tidak hilang.

<br>

## Cara Menjalankan

```bash
composer install
npm install && npm run build
cp env .env
php spark migrate
php spark db:seed TicketinSeeder
php spark serve                        # http://localhost:8080
```

Isi file `.env`:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'
database.default.hostname = 127.0.0.1
database.default.database = db_Ticketin
database.default.username = root
database.default.password = <password mysql>
database.default.DBDriver = MySQLi
payment.serverKey = '<secret key untuk signature webhook>'
```

<br>s

## Demo Aplikasi

Demo disusun mengikuti alur end-to-end seperti berikut:

1. Customer memesan tiket **Malam Akustik Kampus** dan membayarnya.
2. Officer memindai e-ticket tersebut saat check-in.
3. Organizer membuat acara baru, lalu admin menyetujui dan mempublikasikannya.

### A. Pengunjung (belum login)

1. Beranda

Halaman utama berisi pencarian, kategori, acara populer, dan acara terdekat.

![](images/01-beranda-full.png)

<br>

2. Daftar acara, pencarian, dan filter

Filter langsung diterapkan begitu diubah, tanpa perlu menekan tombol. Filter yang aktif tampil sebagai chip yang bisa dihapus.

![](images/02-daftar-acara.png)

Centang **"Hanya acara gratis"**, maka hanya acara gratis yang ditampilkan:

![](images/03-filter-gratis.png)

Pencarian kata kunci "jazz":

![](images/04-pencarian.png)

<br>

3. Detail acara dan pemilihan tiket

Halaman detail menampilkan deskripsi, lokasi, dan syarat. Panel tiket menampilkan sisa stok dan menghitung total secara otomatis. Jumlah tiket dibatasi oleh stok dan batas maksimal per pesanan.

![](images/05-detail-acara.png)

![](images/06-pilih-tiket.png)

Jika pengunjung belum login lalu menekan **Pesan Sekarang**, ia diarahkan ke halaman login. Setelah login, ia otomatis kembali ke halaman checkout.

![](images/07-wajib-login.png)

<br>

4. Registrasi

![](images/08-registrasi.png)

Validasi di sisi server, contohnya email yang sudah terdaftar:

![](images/09-registrasi-validasi.png)

Registrasi berhasil. Pengguna langsung login dan diarahkan kembali ke checkout acara yang tadi dipilih:

![](images/10-registrasi-berhasil.png)

<br>

5. Lupa password

Pengguna memasukkan email, lalu sistem membuat token reset yang berlaku 60 menit. Pesan yang tampil sama untuk email terdaftar maupun tidak, supaya orang lain tidak bisa mengecek email mana yang punya akun.

![](images/11-lupa-password.png)

<br>

### B. Customer

1. Login

Login memakai email dan password. Jika pengguna diarahkan dari halaman lain, misalnya checkout, setelah login ia dikembalikan ke halaman tersebut.

![](images/12-login.png)

<br>

2. Checkout

Customer mengisi data pemesan dan data tiap peserta (nama peserta tercetak di e-ticket), lalu memilih metode pembayaran. Ringkasan tagihan di sisi kanan menampilkan subtotal, biaya layanan, dan total.

![](images/14-checkout-isi.png)

<br>

3. Menunggu pembayaran

Booking dibuat dan stok direservasi. Customer mendapat nomor Virtual Account (atau QR Code untuk QRIS) dan hitung mundur batas waktu pembayaran. Jika waktu habis, booking otomatis kedaluwarsa dan stok dikembalikan.

Virtual Account BCA:

![](images/15-menunggu-pembayaran-va.png)

QRIS:

![](images/21-menunggu-pembayaran-qris.png)

<br>

4. Pembayaran berhasil

Tombol **Bayar** mengirim notifikasi pembayaran lewat jalur verifikasi yang sama dengan webhook payment gateway. Setelah terverifikasi, status pesanan berubah menjadi **Lunas** dan e-ticket untuk setiap peserta langsung diterbitkan.

![](images/16-pembayaran-berhasil.png)

Bukti transaksi (PDF):

![](images/20-bukti-transaksi-pdf.png)

<br>

5. Tiket saya dan e-ticket

![](images/17-tiket-saya.png)

Detail e-ticket berisi QR Code, kode tiket, nama peserta, kategori, jadwal, dan lokasi:

![](images/18-detail-eticket.png)

E-ticket yang diunduh dalam format PDF:

![](images/19-eticket-pdf.png)

<br>

6. Riwayat pesanan dan profil

![](images/22-riwayat-pesanan.png)

Pada halaman profil, customer bisa mengubah data diri dan mengganti password:

![](images/23-profil.png)

<br>

7. Pembatasan akses (RBAC)

Jika customer membuka halaman admin (`/admin/dashboard`), aplikasi menampilkan 404. Halaman yang tidak boleh diakses disamarkan sebagai 404 supaya keberadaannya tidak bocor.

![](images/24-rbac-customer-404.png)

<br>

### C. Event Organizer

1. Dashboard organizer

Dashboard organizer hanya menampilkan statistik dari acara miliknya sendiri.

![](images/30-org-dashboard.png)

<br>

2. Acara saya

![](images/31-org-acara-saya.png)

<br>

3. Membuat acara baru

Form acara dilengkapi upload poster (dengan preview), kategori, jadwal, lokasi, dan status publikasi. Organizer tidak bisa langsung mempublikasikan acara: ia memilih **Kirim untuk review**, lalu admin yang menyetujui.

![](images/33-org-form-acara.png)

Validasi di sisi server, contohnya nama acara terlalu pendek:

![](images/32-org-validasi-acara.png)

<br>

4. Kategori tiket

Setelah acara dibuat, organizer langsung diarahkan untuk menambahkan kategori tiket:

![](images/34-org-kategori-tiket-kosong.png)

Form kategori tiket berisi harga, kuota, maksimal pembelian per pesanan, dan periode penjualan:

![](images/35-org-form-kategori-tiket.png)

Daftar kategori tiket beserta ringkasan kuota, terjual, direservasi, dan tersedia. Penjualan tiap kategori bisa dihentikan lewat toggle:

![](images/36-org-kategori-tiket.png)

Acara baru berstatus **Menunggu review**:

![](images/37-org-acara-review.png)

<br>

5. Pesanan dan laporan acara milik organizer

![](images/38-org-pesanan.png)

![](images/39-org-laporan.png)

<br>

6. Pembatasan akses

Organizer tidak boleh membuka menu khusus admin, misalnya Pengguna:

![](images/40-rbac-organizer-404.png)

<br>

### D. Super Admin

1. Dashboard admin

Dashboard berisi:

- statistik pendapatan 30 hari, tiket terjual, transaksi lunas, dan acara aktif;
- grafik pendapatan harian;
- tiket terjual per kategori;
- rekap check-in hari ini;
- transaksi terbaru dan acara terlaris.

![](images/50-admin-dashboard-full.png)

<br>

2. Persetujuan dan publikasi acara

Admin melihat acara yang menunggu review:

![](images/51-admin-acara-review.png)

Admin mempublikasikan acara tersebut:

![](images/52-admin-publikasi-acara.png)

![](images/53-admin-daftar-acara.png)

Acara langsung tampil di halaman publik dan tiketnya bisa dibeli:

![](images/54-acara-baru-publik.png)

<br>

3. Kategori acara dan pengguna

![](images/55-admin-kategori.png)

Admin bisa menambah atau mengubah pengguna, menonaktifkan akun, dan menugaskan officer ke acara tertentu:

![](images/56-admin-pengguna.png)

<br>

4. Pemesanan

![](images/57-admin-pesanan.png)

<br>

5. Pembayaran

Halaman pembayaran menampilkan seluruh transaksi beserta statusnya:

![](images/61-admin-pembayaran.png)

Pesanan QRIS milik customer yang masih menunggu bisa diverifikasi manual oleh admin, misalnya setelah bukti transfer dicek:

![](images/58-admin-verifikasi-manual.png)

![](images/59-admin-verifikasi-berhasil.png)

Log callback payment gateway untuk setiap transaksi, termasuk status verifikasi signature:

![](images/60-admin-log-webhook.png)

<br>

6. E-ticket dan peserta

![](images/62-admin-eticket.png)

<br>

7. Laporan

Laporan bisa difilter berdasarkan periode dan acara, lalu diunduh dalam format PDF atau Excel. Di bagian bawah halaman ada ringkasan pendapatan per acara.

![](images/63-admin-laporan-full.png)

Contoh hasil ekspor PDF, laporan pendapatan per acara:

![](images/64-laporan-pendapatan-pdf.png)

Laporan kehadiran peserta:

![](images/65-laporan-kehadiran-pdf.png)

<br>

8. Pengaturan

Pengaturan berisi biaya layanan, batas waktu pembayaran, dan opsi wajib persetujuan admin untuk acara baru.

![](images/66-admin-pengaturan.png)

<br>

### E. Ticket Officer

1. Dashboard officer

Officer hanya melihat menu Dashboard dan Check-in QR, khusus untuk acara yang ditugaskan kepadanya.

![](images/70-officer-dashboard.png)

<br>

2. Check-in QR

QR Code bisa dipindai lewat kamera, pemindai barcode USB, atau dengan mengetik kode tiket. Di bagian atas ada rekap jumlah peserta yang sudah masuk, belum masuk, dan ditolak. Riwayat pemindaian tampil di sisi kanan.

![](images/71-checkin.png)

E-ticket milik customer dari demo B dipindai dan check-in berhasil:

![](images/72-checkin-berhasil.png)

Tiket yang sama dipindai lagi dan ditolak karena **sudah digunakan**:

![](images/73-checkin-sudah-digunakan.png)

Kode yang tidak dikenal ditolak dengan status **tidak valid**:

![](images/74-checkin-tidak-valid.png)

Officer tidak bisa membuka manajemen acara:

![](images/75-rbac-officer-404.png)

<br>

### F. Uji Webhook Payment Gateway

Endpoint `POST /webhooks/payment` diuji langsung dengan `curl` terhadap satu booking yang masih pending:

```text
1) signature palsu  → {"ok":false,"result":"invalid_signature"}  HTTP 401
2) signature asli   → {"ok":true,"result":"paid"}                HTTP 200
3) kirim ulang      → {"ok":true,"result":"duplicate"}           HTTP 200
```

Setelah langkah 2, status booking dan payment berubah menjadi `paid` dan e-ticket terbit. Callback yang dikirim ulang tidak diproses dua kali.

<br>

## Penjelasan Kode

Struktur folder utama di dalam `app/`:

| Folder | Isi |
|---|---|
| `Config/Routes.php` | Semua route diberi nama dan dikelompokkan per filter akses |
| `Filters` | `AuthFilter`, `GuestFilter`, `RoleFilter` (RBAC) |
| `Controllers` | Controller publik dan customer |
| `Controllers/Admin` | Controller portal manajemen (admin, organizer, officer) |
| `Services` | Logika bisnis: `BookingService`, `PaymentService`, `TicketService`, `CheckinService`, `ReportService` |
| `Models` | 14 model (Query Builder CodeIgniter) |
| `Database/Migrations`, `Database/Seeds` | Pembuatan tabel dan data contoh |
| `Libraries/Present.php` | Mengubah baris database menjadi format yang siap dipakai view |
| `Helpers` | `auth_helper` (user login, role) dan `ui_helper` (format rupiah, tanggal, ikon) |
| `Views` | Layout publik, auth, dan admin, halaman-halaman, serta template PDF |
| `Commands/ExpireBookings.php` | Perintah `php spark bookings:expire` untuk cron |

Penjelasan bagian penting per fitur:

### 1. Autentikasi & RBAC

- **Login** (`AuthController::attemptLogin`):
  - Input divalidasi dulu, lalu password dicek dengan `password_verify()` terhadap hash di database.
  - Data user disimpan di session `auth`.
  - Login gagal maupun berhasil dicatat di `activity_logs`.
  - Jika user sebelumnya diarahkan dari halaman lain (misalnya checkout), URL tujuannya disimpan di session `intended` dan user dikembalikan ke sana setelah login.
- **Pembatasan akses** dilakukan di route:
  ```php
  $routes->group('admin', ['filter' => 'role:admin,organizer'], function ($routes) { ... });
  ```
- **`RoleFilter`** mencocokkan role user dengan daftar role yang diizinkan. Jika tidak cocok, filter melempar 404 agar halaman admin tidak ketahuan ada:
  ```php
  if ($arguments && ! in_array($auth['role'], $arguments, true)) {
      throw PageNotFoundException::forPageNotFound();
  }
  ```
- **Kepemilikan data** dicek di `AdminBaseController::scope()`:
  - admin melihat semua data;
  - organizer hanya acara dengan `organizer_id` miliknya;
  - officer hanya acara yang ada di `event_officers`.

  Semua query di portal admin melewati method ini, sehingga pembatasannya tidak perlu ditulis ulang di setiap controller.

### 2. Manajemen Acara & Upload Poster

`Admin/EventController` menangani CRUD acara:

- **Slug** dibuat otomatis dan dijamin unik (`EventModel::uniqueSlug`).
- **Publikasi oleh organizer:** jika pengaturan *wajib persetujuan admin* aktif, status `published` dari organizer otomatis diubah menjadi `review`.
- **Hapus acara:** acara yang sudah punya transaksi tidak bisa dihapus, hanya bisa diarsipkan.
- **Upload poster** diamankan berlapis:
  ```php
  'poster' => 'max_size[poster,2048]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|ext_in[poster,jpg,jpeg,png,webp]',
  ```
  1. Aturan validasi CodeIgniter di atas: ukuran maksimal 2 MB dan harus berupa gambar.
  2. Ekstensi file ditentukan dari **MIME asli** (bukan nama file dari pengguna), dicek ulang dengan `getimagesize()`, lalu disimpan dengan nama acak `bin2hex(random_bytes(16))`.
  3. Folder `public/uploads` diberi `.htaccess` yang melarang eksekusi skrip.

### 3. Pemesanan & Stok (anti-overselling)

`BookingService::create()` adalah bagian paling krusial. Jika dua orang membeli tiket terakhir di waktu yang sama, hanya satu yang boleh berhasil. Karena itu baris kategori tiket dikunci dengan `SELECT … FOR UPDATE` di dalam database transaction:

```php
$this->db->transBegin();
$tiers = $this->db->query(
    'SELECT * FROM ticket_categories WHERE id IN ? AND event_id = ? AND deleted_at IS NULL FOR UPDATE',
    [$ids, $event['id']]
)->getResultArray();

$avail = $t['quota'] - $t['reserved_qty'] - $t['sold_qty'];   // stok tersedia
// cek: status aktif, periode penjualan, maksimal per pesanan, stok cukup
...
UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?
```

- **Harga dihitung ulang di server**, sehingga nilai dari form tidak dipercaya.
- **Snapshot item:** nama dan harga tiket disimpan ke `booking_items`, jadi riwayat pesanan tidak berubah meskipun harga tiket diubah belakangan.
- **Kode booking** dibuat acak dengan format `TKT-XXXX-XXXX`, tanpa huruf yang mirip (O/0, I/1).
- **Booking kedaluwarsa:** `expireOverdue()` mencari booking `pending` yang melewati `expired_at`, mengubahnya menjadi `expired`, lalu mengurangi `reserved_qty` sehingga stok kembali tersedia. Method ini dipanggil setiap ada request (di `BaseController`) dan bisa juga dijalankan lewat cron dengan `php spark bookings:expire`.
- **Error bisnis:** jika ada aturan yang dilanggar, service melempar `BusinessException`. Controller menampilkan pesannya ke pengguna dan transaksi di-rollback.

### 4. Pembayaran & Webhook

**Membuat transaksi.** `PaymentService::createPayment()` membuat transaksi dengan nomor referensi unik `PAY-…` dan nomor Virtual Account sesuai bank.

**Menerima callback.** Callback dari payment gateway diterima `WebhookController`. Route ini tidak memakai sesi dan dikecualikan dari CSRF, jadi keaslian callback dibuktikan lewat **signature HMAC-SHA256**:

```php
public static function signature(string $reference, string $status, string $amount): string
{
    return hash_hmac('sha256', "$reference|$status|$amount", env('payment.serverKey'));
}
```

`handleNotification()` memproses callback dengan urutan berikut:

1. Signature dibandingkan dengan `hash_equals()` (aman dari timing attack).
2. **Idempotensi:** callback valid dengan `event_id` yang sudah pernah diproses diabaikan (`duplicate`). Yang dihitung hanya log ber-signature valid, sehingga callback palsu tidak bisa "memakai" `event_id` milik callback asli.
3. Nominal dicocokkan dengan tagihan (`amount_mismatch` jika berbeda).
4. Semua callback, termasuk yang ditolak, dicatat di `payment_logs`.
5. Jika status `paid`, sistem memanggil `settleBooking()`.

**Pelunasan.** `settleBooking()` berjalan dalam satu transaksi dan mengunci baris booking dengan `FOR UPDATE`. Isinya:

- stok dipindahkan dari `reserved_qty` ke `sold_qty`;
- status booking dan payment diubah menjadi `paid`;
- e-ticket diterbitkan.

Jika ada langkah yang gagal, semuanya di-rollback.

**Jalur lain yang memakai logika yang sama:**

- **Verifikasi manual** oleh admin memanggil `settleBooking()` dengan `verified_by` berisi id admin.
- **Tombol simulasi sandbox** di sisi customer membuat payload bertanda tangan dan memanggil `handleNotification()` yang sama, sehingga alurnya identik dengan callback sungguhan.

### 5. E-Ticket & QR Code

`TicketService::issueForBooking()` membuat satu e-ticket untuk setiap peserta:

```php
'ticket_code' => $codes->newCode('ETK', 'e_tickets', 'ticket_code'),   // ETK-XXXX-XXXX
'qr_token'    => bin2hex(random_bytes(20)),                             // token acak 160-bit
```

- **QR Code** berisi `qr_token` acak, bukan id atau nomor urut, sehingga tiket tidak bisa ditebak atau dipalsukan.
- **Gambar QR** dibuat di server dengan `chillerlan/php-qrcode` sebagai data URI. Gambar ini dipakai di halaman e-ticket maupun di PDF.
- **PDF** e-ticket dan bukti transaksi dirender dengan Dompdf dari view `pdf/eticket.php` dan `pdf/receipt.php`.
- **Akses** e-ticket dan bukti transaksi hanya untuk pemiliknya: `ownTicket()` dan `ownBooking()` mengecek `user_id`.

### 6. Check-in QR

Di halaman check-in, kamera membaca QR Code dengan `jsQR` di browser. Kode yang terbaca dikirim via `fetch` (beserta token CSRF) ke `CheckinController::scan`. Selanjutnya `CheckinService::scan()` melakukan pengecekan berikut:

1. Tiket dicari berdasarkan `qr_token` atau `ticket_code`. Tiket harus ada dan sesuai dengan acara yang sedang dipindai.
2. Pembayarannya harus lunas dan tiket tidak dibatalkan.
3. Status tiket diubah dengan **update atomik**:
   ```php
   UPDATE e_tickets SET status = 'used', used_at = ? WHERE id = ? AND status = 'valid'
   ```
   Jika `affectedRows() === 1`, check-in berhasil. Jika 0, berarti tiket sudah dipakai sebelumnya dan ditolak. Cara ini tetap aman walaupun dua petugas memindai tiket yang sama pada detik yang sama.
4. Setiap pemindaian, baik berhasil, sudah dipakai, maupun tidak valid, dicatat di `check_ins` untuk rekap kehadiran.

### 7. Laporan PDF & Excel

`ReportService::build($type, $filter)` menyusun 7 jenis laporan dalam format yang seragam (`columns`, `rows`, dan daftar kolom uang). Data laporan diambil dengan Query Builder dan otomatis dibatasi ke acara milik organizer jika yang membuka bukan admin.

Dari data yang sama:

- `xlsx()` menghasilkan file Excel lewat PhpSpreadsheet, dengan header berwarna dan format `Rp`;
- `pdf()` menghasilkan PDF lewat Dompdf. PDF dibatasi 1.000 baris agar tidak kehabisan memori; data lengkap tersedia di versi Excel.

### 8. Security

- **CSRF** aktif untuk semua form (kecuali webhook, yang diverifikasi dengan signature).
- **Data dari pengguna** selalu ditampilkan lewat `esc()` untuk mencegah XSS.
- **Query database** memakai Query Builder atau binding parameter (`?`) untuk mencegah SQL Injection.
- **Password** di-hash dengan `password_hash()`. Token reset password berlaku terbatas dan hanya bisa dipakai sekali.
- **Aksi yang mengubah data** hanya bisa dilakukan lewat `POST`.
- **Aktivitas penting** dicatat di `activity_logs`, misalnya login, perubahan acara, verifikasi pembayaran, dan refund.

Penanganan error: kesalahan bisnis dilempar sebagai `BusinessException` lalu ditampilkan sebagai pesan yang ramah ke pengguna. Kesalahan lain membuat database transaction di-rollback, sehingga data stok dan pembayaran tetap konsisten.
