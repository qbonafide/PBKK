# ShopEase

![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4.7.6-dd4814)
![PHP](https://img.shields.io/badge/PHP-8.4-777bb4)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479a1)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952b3)

---

## 1. Identitas Proyek

| Item | Keterangan |
|---|---|
| Nama | Christina Tan |
| NRP | 5025241060 |
| Kelas | PBKK D |
| Framework | CodeIgniter 4.7.6 (PHP 8.4) |

Laporan ini membahas cara pengguna memakai aplikasi: perjalanan pembeli dari
melihat katalog sampai melacak paket, dan perjalanan penjual dari menerima pesanan
sampai mengirim barang, beserta kode yang menangani setiap aksi tersebut.

---

## 2. Sekilas ShopEase

ShopEase adalah aplikasi toko online sederhana. Pembeli mencari produk, memesan,
membayar lewat transfer, lalu melacak statusnya. Penjual (admin/operator)
memverifikasi pembayaran dan mengirim paket.

| Peran | Yang dilakukan di laporan ini |
|---|---|
| Customer | Lihat katalog, beli, bayar, lacak pesanan |
| Admin | Verifikasi pembayaran, kelola pesanan |
| Operator | Proses pesanan, kirim paket |

---

## 3. Cara Menjalankan

```bash
composer install
```

Isi `.env`:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

database.default.hostname = localhost
database.default.database = db_shopease
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Buat database, jalankan migration, isi data awal, lalu jalankan server:

```bash
mysql -u root -p -e "CREATE DATABASE db_shopease CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php spark migrate
php spark db:seed DatabaseSeeder
php spark serve
```

---

## 4. Panduan Pembeli

### 4.1 Masuk terlebih dahulu / Login

Membeli barang butuh akun. Saat tamu membuka `/cart`, ia diarahkan ke halaman
login dengan pesan.

![Redirect ke login](docs/screenshots/10-redirect-login.png)

Arahannya ada di filter, bukan di controller. Semua route area pembeli dilindungi
`auth:customer`:

```php
$routes->group('', ['filter' => 'auth:customer'], static function (RouteCollection $routes): void {
    $routes->get('cart', 'CartController::index', ['as' => 'cart.index']);
    $routes->post('cart/add', 'CartController::add', ['as' => 'cart.add']);
    $routes->get('checkout', 'CheckoutController::index', ['as' => 'checkout.index']);
    $routes->post('checkout/process', 'CheckoutController::process', ['as' => 'checkout.process']);
    // ...
});
```

`AuthFilter` yang menjalankannya: belum login → redirect `/login`, peran salah → 403.

### 4.2 Melihat katalog dan mencari produk

Pembeli membuka `/catalog`, mencari nama produk, memfilter kategori, dan mengurutkan
harga — ketiganya bisa dipakai sekaligus.

![Katalog](docs/screenshots/04-catalog.png)

![Pencarian dan filter](docs/screenshots/05-catalog-search-filter.png)

Kode yang menangani: Controller hanya meneruskan input, model menyusun query:

```php
public function catalog(): string
{
    $filters = [
        'q'        => trim((string) $this->request->getGet('q')),
        'category' => (int) ($this->request->getGet('category') ?? 0),
        'sort'     => (string) ($this->request->getGet('sort') ?? ''),
    ];

    $productModel = new ProductModel();
    $products     = $productModel->catalog($filters, self::PER_PAGE);

    return view('frontend/catalog', [
        'products' => $products,
        'pager'    => $productModel->pager,
        // ...
    ]);
}
```

```php
public function catalog(array $filters = [], int $perPage = 8): array
{
    $builder = $this->withCategory()->where('products.status', 'active');

    if (! empty($filters['q'])) {
        $builder->like('products.name', $filters['q']);
    }

    if (! empty($filters['category'])) {
        $builder->where('products.category_id', (int) $filters['category']);
    }
    // urutan harga/nama/terbaru ...
    return $builder->paginate($perPage);
}
```

- `status = 'active'` selalu diterapkan, jadi produk yang sudah dinonaktifkan
  penjual tidak pernah muncul.
- `paginate(8)` membagi 18 produk menjadi 3 halaman.

### 4.3 Melihat detail produk

Dari kartu produk, pembeli membuka `/product/{id}` untuk melihat foto, deskripsi,
harga, dan stok tersedia.

![Detail produk](docs/screenshots/06-product-detail.png)

Form "tambah ke keranjang" hanya muncul untuk customer yang login. Pemeriksaan ada di view (`current_user()`) dan pemeriksaan sebenarnya ada di `CartController::add`.

```php
public function detail(int $id): string
{
    $product = $productModel->withCategory()
        ->where('products.status', 'active')
        ->where('products.id', $id)
        ->first();

    if ($product === null) {
        throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan atau sudah tidak dijual.');
    }
    // ...
}
```

### 4.4 Menambah ke keranjang

Pembeli mengisi jumlah lalu menekan tombol. Bila produk sudah ada di keranjang,
kuantitasnya ditambah.

![Keranjang](docs/screenshots/11-cart.png)

```php
$existing = $itemModel->findProductInCart((int) $cart['id'], $productId);
$wanted   = $existing === null ? $quantity : (int) $existing['quantity'] + $quantity;

if ($wanted > (int) $product['stock']) {
    return redirect()->back()
        ->with('error', 'Total jumlah di keranjang melebihi stok tersedia (' . (int) $product['stock'] . ').');
}
```

Yang penting untuk pembeli:

- Jumlah melebihi stok langsung ditolak dengan pesan berisi sisa stok.
- Pemeriksaan kedua (total setelah digabung) mencegah bolong: beli 5 lalu 5 lagi
  dengan stok 8 akan tertangkap di permintaan kedua.
- Subtotal dan total di halaman keranjang dihitung dari harga di database,
  bukan dari angka yang dikirim browser.
- Mengubah jumlah atau menghapus item memakai form POST ke `/cart/update` dan
  `/cart/remove/{id}`.

### 4.5 Checkout

Tombol "Lanjut ke checkout" membawa pembeli ke ringkasan: pilih alamat, periksa
item, lalu tekan "Buat pesanan".

![Checkout](docs/screenshots/12-checkout.png)

![Detail pesanan](docs/screenshots/13-order-detail.png)

`CheckoutController::process` mengerjakan semuanya dalam satu transaksi database:

```php
$db = \Config\Database::connect();
$db->transBegin();

try {
    foreach ($items as $item) {
        $product = $productModel->find((int) $item['product_id']);

        if ($product === null || $product['status'] !== 'active') {
            throw new RuntimeException('Produk "' . $item['name'] . '" sudah tidak dijual.');
        }

        if ((int) $product['stock'] < (int) $item['quantity']) {
            throw new RuntimeException('Stok "' . $product['name'] . '" tidak mencukupi.');
        }

        $line      = (float) $product['price'] * (int) $item['quantity'];
        $subtotal += $line;
        // ... simpan snapshot
    }

    // orders -> order_items -> kurangi stok -> payments -> kosongkan keranjang
    $db->transCommit();
} catch (\Throwable $e) {
    $db->transRollback();

    return redirect()->to(site_url('checkout'))->with('error', $e->getMessage());
}
```

Untuk pembeli ini berarti: pesanan selalu utuh. Kalau salah satu produk kehabisan
stok tepat saat checkout, pesanan tidak jadi setengah-jadi, keranjang tetap ada
dan pesan error menjelaskan produk mana yang bermasalah.

Nomor pesanan dibuat otomatis dengan format `SE-YYYYMMDD-XXXX`:

```php
$prefix = 'SE-' . date('Ymd') . '-';

for ($attempt = 0; $attempt < 20; $attempt++) {
    $candidate = $prefix . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

    if ($this->where('order_number', $candidate)->countAllResults() === 0) {
        return $candidate;
    }
}
```

### 4.6 Membayar: unggah bukti transfer

Pembayaran dilakukan manual: pembeli transfer ke rekening toko, lalu mengunggah
bukti transfer di halaman detail pesanan. Setelah unggah, status berubah dari
*Menunggu Pembayaran* menjadi *Menunggu Verifikasi*.

![Unggah bukti](docs/screenshots/14-upload-proof.png)

`OrderController::uploadProof` menjaganya:

```php
if ((int) $order['user_id'] !== $this->userId()) {
    return $this->forbidden('Pesanan ini bukan milik akun Anda.');
}

if ($payment['payment_status'] === PaymentModel::STATUS_VERIFIED) {
    return redirect()->to(site_url('orders/' . $id))->with('error', 'Pembayaran pesanan ini sudah terverifikasi.');
}

$rules = [
    'proof' => 'uploaded[proof]|max_size[proof,2048]|ext_in[proof,jpg,jpeg,png,webp]'
        . '|mime_in[proof,image/jpeg,image/png,image/webp]|is_image[proof]',
];

// ... validasi, lalu:
$file = $this->request->getFile('proof');
$name = $file->getRandomName();
$file->move(FCPATH . 'uploads/payments', $name);

$paymentModel->update((int) $payment['id'], [
    'method'         => (string) ($this->request->getPost('method') ?? 'Transfer Bank'),
    'proof_file'     => $name,
    'payment_status' => PaymentModel::STATUS_SUBMITTED,
]);

if (OrderModel::canTransition($order['order_status'], OrderModel::STATUS_WAITING)) {
    $orderModel->update($id, ['order_status' => OrderModel::STATUS_WAITING]);
}
```

Batasan untuk pembeli:

- Pesanan orang lain tidak bisa dibayar — `user_id` dibandingkan dengan session,
  selain itu 403.
- Berkas dibatasi 2 MB dan harus JPG/PNG/WEBP. Nama berkas dibuat acak oleh
  `getRandomName()` sehingga nama asli tidak tersimpan.
- Status pesanan dan status pembayaran berubah bersamaan: pembayaran `submitted`,
  pesanan `waiting_verification`.

### 4.7 Melihat riwayat dan melacak pesanan

Menu "Pesanan" menampilkan semua pesanan milik akun. Setelah penjual mengirim,
detail pesanan menampilkan kurir, nomor resi, dan waktu pengiriman.

![Riwayat pesanan](docs/screenshots/15-order-history.png)

![Pesanan dikirim](docs/screenshots/26-order-shipped.png)

Riwayat hanya memuat pesanan sendiri karena query dibatasi sejak awal:

```php
public function forUser(int $userId, int $perPage = 10): array
{
    return $this->select('orders.*, payments.payment_status')
        ->join('payments', 'payments.order_id = orders.id', 'left')
        ->where('orders.user_id', $userId)
        ->orderBy('orders.order_date', 'DESC')
        ->paginate($perPage);
}
```

Nomor resi dibaca dari tabel `shipments`:

```php
public function forOrder(int $orderId): ?array
{
    return $this->where('order_id', $orderId)->first();
}
```

---

## 5. Panduan Penjual

### 5.1 Melihat pesanan masuk

Admin dan operator membuka `/admin/orders`. Daftar bisa difilter status dan dicari
berdasarkan nomor pesanan atau nama pembeli.

![Pesanan admin](docs/screenshots/21-admin-orders.png)

![Detail pesanan admin](docs/screenshots/22-admin-order-detail.png)

Halaman detail memuat semua yang dibutuhkan sekaligus: rincian item, alamat tujuan,
bukti transfer, dan form pengiriman. Querynya menggabungkan empat tabel:

```php
public function detail(int $orderId): ?array
{
    return $this->select('orders.*, users.name AS customer_name, users.email AS customer_email, addresses.recipient_name, addresses.phone, addresses.address, addresses.city, addresses.province, addresses.postal_code')
        ->join('users', 'users.id = orders.user_id')
        ->join('addresses', 'addresses.id = orders.address_id', 'left')
        ->where('orders.id', $orderId)
        ->first();
}
```

### 5.2 Verifikasi pembayaran

Halaman `/admin/payments` menampilkan antrean bukti transfer yang sudah diunggah
pembeli. Admin menekan Setujui atau Tolak. Penolakan wajib menyertakan
alasan yang ditampilkan ke pembeli.

![Verifikasi pembayaran](docs/screenshots/23-admin-payment-verify.png)

```php
if ($payment['payment_status'] !== PaymentModel::STATUS_SUBMITTED) {
    return redirect()->back()->with('error', 'Hanya pembayaran berstatus menunggu verifikasi yang dapat disetujui.');
}

if (! OrderModel::canTransition($order['order_status'], OrderModel::STATUS_PROCESSING)) {
    return redirect()->back()->with('error', 'Status pesanan tidak memungkinkan untuk disetujui saat ini.');
}

$db->transBegin();
$paymentModel->update($id, [
    'payment_status' => PaymentModel::STATUS_VERIFIED,
    'verified_by'    => $this->userId(),
    'verified_at'    => date('Y-m-d H:i:s'),
]);
$orderModel->update((int) $order['id'], ['order_status' => OrderModel::STATUS_PROCESSING]);
$db->transCommit();
```

Dua pemeriksaan membuat verifikasi aman:

- Pembayaran yang sudah diproses tidak bisa disetujui dua kali.
- Status pesanan ikut bertransisi ke `processing` hanya bila diizinkan peta
  transisi. Keduanya dalam satu transaksi sehingga tidak ada pembayaran
  `verified` tanpa pesanan `processing`, atau sebaliknya.

Kalau bukti ditolak, pesanan kembali ke `pending_payment` dan pembeli bisa
mengunggah ulang.

### 5.3 Mengirim paket

Setelah pembayaran disetujui, operator mengisi nama kurir dan nomor resi di
halaman detail pesanan, lalu menekan "Simpan & tandai dikirim".

![Pengiriman](docs/screenshots/24-admin-shipment.png)

```php
$rules = [
    'courier'         => 'required|min_length[2]|max_length[100]',
    'tracking_number' => 'required|min_length[4]|max_length[100]',
];

// ...
$isFirstShipment = $existing === null;

if ($isFirstShipment && ! OrderModel::canTransition($order['order_status'], OrderModel::STATUS_SHIPPED)) {
    return redirect()->to(site_url('admin/orders/' . $orderId))
        ->with('error', 'Pesanan harus berstatus "Diproses" sebelum dapat dikirim.');
}

$shipmentModel->saveForOrder($orderId, [
    'courier'         => (string) $this->request->getPost('courier'),
    'tracking_number' => (string) $this->request->getPost('tracking_number'),
    'shipment_status' => 'shipped',
    'shipped_at'      => date('Y-m-d H:i:s'),
]);

if ($isFirstShipment) {
    $orderModel->update($orderId, ['order_status' => OrderModel::STATUS_SHIPPED]);
}
```

- Pesanan belum dibayar tidak bisa dikirim. Transisi ditolak sebelum data
  tersimpan.
- Menyimpan ulang resi hanya memperbarui data pengiriman, tidak mengubah status
  pesanan lagi.

### 5.4 Menandai pesanan selesai

Setelah paket diterima pembeli, operator menekan "Tandai Selesai":

```php
if (! OrderModel::canTransition($order['order_status'], $target)) {
    return redirect()->back()->with(
        'error',
        'Perubahan status dari "' . order_status_label($order['order_status']) . '" ke "'
        . order_status_label($target) . '" tidak diizinkan.'
    );
}

$orderModel->update($id, ['order_status' => $target]);

if ($target === OrderModel::STATUS_COMPLETED) {
    $shipmentModel->update((int) $shipment['id'], [
        'shipment_status' => 'delivered',
        'delivered_at'    => date('Y-m-d H:i:s'),
    ]);
}
```

Saat status menjadi `completed`, tabel `shipments` ikut dicatat `delivered`
beserta waktunya.

---

## 6. Status Pesanan

Seluruh perpindahan status dikendalikan satu peta di `OrderModel`. Tombol di
layar hanya menampilkan yang mungkin, keputusan akhir tetap di backend:

```php
public const TRANSITIONS = [
    self::STATUS_PENDING    => [self::STATUS_WAITING, self::STATUS_CANCELLED],
    self::STATUS_WAITING    => [self::STATUS_PROCESSING, self::STATUS_PENDING, self::STATUS_CANCELLED],
    self::STATUS_PROCESSING => [self::STATUS_SHIPPED, self::STATUS_CANCELLED],
    self::STATUS_SHIPPED    => [self::STATUS_COMPLETED],
    self::STATUS_COMPLETED  => [],
    self::STATUS_CANCELLED  => [],
];
```

| Status | Arti bagi pembeli | Dipicu oleh |
|---|---|---|
| `pending_payment` | Pesanan dibuat, menunggu transfer | Checkout |
| `waiting_verification` | Bukti transfer sudah diunggah | Pembeli mengunggah bukti |
| `processing` | Pembayaran diterima, barang disiapkan | Admin menyetujui |
| `shipped` | Paket dikirim, resi bisa dilihat | Operator mengisi resi |
| `completed` | Pesanan selesai | Operator menandai selesai |
| `cancelled` | Pesanan dibatalkan | Admin membatalkan |

## 7. Alur Lengkap Singkat

| No| Aksi | Oleh | Kode |
|---|---|---|---|
| 1 | Lihat katalog / cari / filter | Pembeli | `ProductController::catalog` |
| 2 | Lihat detail produk | Pembeli | `ProductController::detail` |
| 3 | Tambah ke keranjang | Pembeli | `CartController::add` |
| 4 | Checkout | Pembeli | `CheckoutController::process` |
| 5 | Unggah bukti transfer | Pembeli | `OrderController::uploadProof` |
| 6 | Setujui / tolak pembayaran | Admin | `Admin\PaymentController::approve` |
| 7 | Isi kurir + resi | Operator | `Admin\ShipmentController::store` |
| 8 | Tandai selesai | Operator | `Admin\OrderController::updateStatus` |
| 9 | Lihat riwayat & resi | Pembeli | `OrderController::index/detail` |
