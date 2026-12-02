<?php

namespace App\Libraries;

/**
 * Data sumber untuk seeder (TiketinSeeder) — acara, kategori, dan kategori tiket contoh.
 *
 * Struktur field mengikuti rancangan tabel di PRD (events, ticket_categories, bookings,
 * payments, e_tickets, check_ins, users) supaya nanti tinggal diganti dengan Model CI4.
 * Semua nama acara, penyelenggara, dan peserta di sini fiktif.
 */
class MockData
{
    public static function categories(): array
    {
        return [
            ['id' => 1, 'slug' => 'konser', 'name' => 'Konser & Pertunjukan', 'icon' => 'music', 'events' => 3, 'description' => 'Konser musik, teater, dan pertunjukan seni.', 'tint' => 'bg-brand-50 text-brand-600'],
            ['id' => 2, 'slug' => 'seminar', 'name' => 'Seminar & Workshop', 'icon' => 'presentation', 'events' => 3, 'description' => 'Seminar, talkshow, dan workshop praktis.', 'tint' => 'bg-sand-100 text-sand-700'],
            ['id' => 3, 'slug' => 'pendidikan', 'name' => 'Pendidikan', 'icon' => 'graduation-cap', 'events' => 1, 'description' => 'Kelas, bootcamp, dan kegiatan akademik.', 'tint' => 'bg-stone-100 text-stone-700'],
            ['id' => 4, 'slug' => 'festival', 'name' => 'Festival & Pameran', 'icon' => 'tent', 'events' => 2, 'description' => 'Festival budaya, kuliner, dan pameran.', 'tint' => 'bg-amber-50 text-amber-700'],
            ['id' => 5, 'slug' => 'komunitas', 'name' => 'Komunitas', 'icon' => 'users-round', 'events' => 1, 'description' => 'Meetup, olahraga, dan kegiatan komunitas.', 'tint' => 'bg-emerald-50 text-emerald-700'],
        ];
    }

    public static function events(): array
    {
        $e = [
            [
                'id' => 1, 'slug' => 'senandung-senja-festival-2027', 'name' => 'Senandung Senja Festival 2027',
                'category' => 'konser', 'image' => '1470229722913-7c0e2dbbafd3',
                'date' => '2027-02-13', 'start' => '15:00', 'end' => '23:00',
                'venue' => 'Lapangan Parkir Timur Senayan', 'city' => 'Jakarta', 'address' => 'Jl. Pintu Satu Senayan, Gelora, Tanah Abang, Jakarta Pusat',
                'organizer' => 'Senja Kreatif Production', 'status' => 'published', 'featured' => true,
                'tagline' => 'Dua panggung, 14 penampil, satu senja yang panjang.',
                'tiers' => [
                    ['id' => 11, 'name' => 'Early Bird', 'desc' => 'Akses festival 1 hari, harga terbatas.', 'price' => 275000, 'quota' => 1000, 'sold' => 1000, 'reserved' => 0, 'max' => 4, 'sale_end' => '2026-11-30'],
                    ['id' => 12, 'name' => 'Regular', 'desc' => 'Akses festival 1 hari ke area umum.', 'price' => 350000, 'quota' => 3000, 'sold' => 2140, 'reserved' => 36, 'max' => 5, 'sale_end' => '2027-02-12'],
                    ['id' => 13, 'name' => 'VIP', 'desc' => 'Area depan panggung, jalur masuk khusus, merchandise.', 'price' => 850000, 'quota' => 400, 'sold' => 362, 'reserved' => 8, 'max' => 2, 'sale_end' => '2027-02-12'],
                ],
            ],
            [
                'id' => 2, 'slug' => 'tech-summit-indonesia-2027', 'name' => 'Tech Summit Indonesia 2027',
                'category' => 'seminar', 'image' => '1540575467063-178a50c2df87',
                'date' => '2027-01-23', 'start' => '08:00', 'end' => '17:00',
                'venue' => 'Jakarta Convention Center', 'city' => 'Jakarta', 'address' => 'Jl. Gatot Subroto, Senayan, Jakarta Pusat',
                'organizer' => 'Komunitas Teknologi Nusantara', 'status' => 'published', 'featured' => true,
                'tagline' => 'Konferensi teknologi tahunan: AI, cloud, dan produk digital.',
                'tiers' => [
                    ['id' => 21, 'name' => 'Pelajar / Mahasiswa', 'desc' => 'Wajib menunjukkan kartu pelajar saat check-in.', 'price' => 75000, 'quota' => 500, 'sold' => 431, 'reserved' => 12, 'max' => 1, 'sale_end' => '2027-01-20'],
                    ['id' => 22, 'name' => 'Regular', 'desc' => 'Akses seluruh sesi utama dan area pameran.', 'price' => 150000, 'quota' => 1200, 'sold' => 712, 'reserved' => 20, 'max' => 5, 'sale_end' => '2027-01-22'],
                    ['id' => 23, 'name' => 'Professional Pass', 'desc' => 'Termasuk workshop, makan siang, dan sertifikat.', 'price' => 450000, 'quota' => 200, 'sold' => 88, 'reserved' => 4, 'max' => 3, 'sale_end' => '2027-01-22'],
                ],
            ],
            [
                'id' => 3, 'slug' => 'workshop-uiux-riset-ke-prototipe', 'name' => 'Workshop UI/UX: Dari Riset ke Prototipe',
                'category' => 'seminar', 'image' => '1543269865-cbf427effbad',
                'date' => '2027-01-09', 'start' => '09:00', 'end' => '15:00',
                'venue' => 'Koridor Coworking Space', 'city' => 'Surabaya', 'address' => 'Gedung Siola Lt. 3, Jl. Tunjungan No. 1, Surabaya',
                'organizer' => 'Desain Lokal Studio', 'status' => 'published', 'featured' => false,
                'tagline' => 'Belajar alur kerja desain produk langsung dari praktisi.',
                'tiers' => [
                    ['id' => 31, 'name' => 'Regular', 'desc' => 'Materi, sertifikat, dan coffee break.', 'price' => 125000, 'quota' => 60, 'sold' => 51, 'reserved' => 3, 'max' => 2, 'sale_end' => '2027-01-08'],
                ],
            ],
            [
                'id' => 4, 'slug' => 'jazz-di-taman-kota', 'name' => 'Jazz di Taman Kota',
                'category' => 'konser', 'image' => '1514525253161-7a46d19cd819',
                'date' => '2027-03-06', 'start' => '18:30', 'end' => '22:30',
                'venue' => 'Taman Musik Centrum', 'city' => 'Bandung', 'address' => 'Jl. Belitung No. 1, Merdeka, Bandung',
                'organizer' => 'Bandung Jazz Collective', 'status' => 'published', 'featured' => true,
                'tagline' => 'Malam jazz terbuka bersama musisi lokal Bandung.',
                'tiers' => [
                    ['id' => 41, 'name' => 'Festival', 'desc' => 'Area berdiri, akses semua penampil.', 'price' => 180000, 'quota' => 800, 'sold' => 214, 'reserved' => 10, 'max' => 4, 'sale_end' => '2027-03-05'],
                    ['id' => 42, 'name' => 'Tribun Duduk', 'desc' => 'Kursi bernomor di tribun.', 'price' => 300000, 'quota' => 200, 'sold' => 97, 'reserved' => 2, 'max' => 4, 'sale_end' => '2027-03-05'],
                ],
            ],
            [
                'id' => 5, 'slug' => 'pameran-seni-ruang-antara', 'name' => 'Pameran Seni Rupa "Ruang Antara"',
                'category' => 'festival', 'image' => '1460661419201-fd4cecdf8a8b',
                'date' => '2027-02-20', 'start' => '10:00', 'end' => '20:00',
                'venue' => 'Galeri Sarang Rupa', 'city' => 'Yogyakarta', 'address' => 'Jl. Prawirotaman No. 8, Mergangsan, Yogyakarta',
                'organizer' => 'Kolektif Ruang Antara', 'status' => 'published', 'featured' => false,
                'tagline' => 'Karya 24 perupa muda tentang kota dan ingatan.',
                'tiers' => [
                    ['id' => 51, 'name' => 'Tiket Masuk', 'desc' => 'Berlaku satu kali masuk pada hari terpilih.', 'price' => 35000, 'quota' => 1500, 'sold' => 402, 'reserved' => 6, 'max' => 6, 'sale_end' => '2027-02-20'],
                ],
            ],
            [
                'id' => 6, 'slug' => 'festival-kuliner-nusantara', 'name' => 'Festival Kuliner Nusantara',
                'category' => 'festival', 'image' => '1555939594-58d7cb561ad1',
                'date' => '2027-04-10', 'start' => '11:00', 'end' => '22:00',
                'venue' => 'Kawasan Kota Lama', 'city' => 'Semarang', 'address' => 'Jl. Letjen Suprapto, Tanjung Mas, Semarang',
                'organizer' => 'Rasa Nusantara Event', 'status' => 'published', 'featured' => false,
                'tagline' => '120 tenant kuliner dari 20 provinsi dalam satu kawasan.',
                'tiers' => [
                    ['id' => 61, 'name' => 'Tiket Masuk', 'desc' => 'Termasuk voucher jajan Rp10.000.', 'price' => 25000, 'quota' => 5000, 'sold' => 980, 'reserved' => 15, 'max' => 10, 'sale_end' => '2027-04-10'],
                ],
            ],
            [
                'id' => 7, 'slug' => 'seminar-nasional-literasi-digital', 'name' => 'Seminar Nasional Literasi Digital',
                'category' => 'pendidikan', 'image' => '1505373877841-8d25f7d46678',
                'date' => '2027-01-16', 'start' => '08:30', 'end' => '12:30',
                'venue' => 'Auditorium Kampus Sukolilo', 'city' => 'Surabaya', 'address' => 'Jl. Raya Sukolilo, Keputih, Surabaya',
                'organizer' => 'Himpunan Mahasiswa Informatika', 'status' => 'published', 'featured' => false,
                'tagline' => 'Membangun kebiasaan digital yang aman dan kritis.',
                'tiers' => [
                    ['id' => 71, 'name' => 'Umum', 'desc' => 'E-sertifikat dan snack.', 'price' => 30000, 'quota' => 400, 'sold' => 288, 'reserved' => 5, 'max' => 3, 'sale_end' => '2027-01-15'],
                    ['id' => 72, 'name' => 'Gratis (Mahasiswa)', 'desc' => 'Kuota terbatas, tanpa sertifikat cetak.', 'price' => 0, 'quota' => 100, 'sold' => 100, 'reserved' => 0, 'max' => 1, 'sale_end' => '2027-01-15'],
                ],
            ],
            [
                'id' => 8, 'slug' => 'fun-run-komunitas-10k', 'name' => 'Fun Run Komunitas 10K',
                'category' => 'komunitas', 'image' => '1452626038306-9aae5e071dd3',
                'date' => '2027-03-21', 'start' => '05:30', 'end' => '10:00',
                'venue' => 'Alun-Alun Tugu', 'city' => 'Malang', 'address' => 'Jl. Tugu, Kiduldalem, Malang',
                'organizer' => 'Malang Runners Club', 'status' => 'published', 'featured' => false,
                'tagline' => 'Lari pagi keliling kota, kategori 5K dan 10K.',
                'tiers' => [
                    ['id' => 81, 'name' => '5K', 'desc' => 'Race pack, medali finisher.', 'price' => 150000, 'quota' => 1000, 'sold' => 455, 'reserved' => 9, 'max' => 2, 'sale_end' => '2027-03-10'],
                    ['id' => 82, 'name' => '10K', 'desc' => 'Race pack, medali, chip timing.', 'price' => 225000, 'quota' => 600, 'sold' => 318, 'reserved' => 4, 'max' => 2, 'sale_end' => '2027-03-10'],
                ],
            ],
            [
                'id' => 9, 'slug' => 'malam-akustik-kampus', 'name' => 'Malam Akustik Kampus',
                'category' => 'konser', 'image' => '1475721027785-f74eccf877e2',
                'date' => '2026-12-19', 'start' => '19:00', 'end' => '22:00',
                'venue' => 'Plaza Kampus Sukolilo', 'city' => 'Surabaya', 'address' => 'Jl. Raya Sukolilo, Keputih, Surabaya',
                'organizer' => 'UKM Musik Kampus', 'status' => 'published', 'featured' => false,
                'tagline' => 'Penutup semester dengan musik akustik di bawah bintang.',
                'tiers' => [
                    ['id' => 91, 'name' => 'Regular', 'desc' => 'Area lesehan.', 'price' => 40000, 'quota' => 300, 'sold' => 241, 'reserved' => 7, 'max' => 4, 'sale_end' => '2026-12-19'],
                ],
            ],
            [
                'id' => 10, 'slug' => 'bootcamp-data-science-akhir-pekan', 'name' => 'Bootcamp Data Science Akhir Pekan',
                'category' => 'pendidikan', 'image' => '1504384308090-c894fdcc538d',
                'date' => '2027-02-06', 'start' => '09:00', 'end' => '16:00',
                'venue' => 'Ruang Belajar Kolabora', 'city' => 'Bandung', 'address' => 'Jl. Dago No. 112, Coblong, Bandung',
                'organizer' => 'Kolabora Academy', 'status' => 'draft', 'featured' => false,
                'tagline' => 'Dua hari belajar Python, pandas, dan visualisasi data.',
                'tiers' => [
                    ['id' => 101, 'name' => 'Regular', 'desc' => 'Materi 2 hari, sertifikat, makan siang.', 'price' => 350000, 'quota' => 40, 'sold' => 0, 'reserved' => 0, 'max' => 1, 'sale_end' => '2027-02-04'],
                ],
            ],
        ];

        $cats = array_column(self::categories(), null, 'slug');

        foreach ($e as &$ev) {
            $ev['category_name'] = $cats[$ev['category']]['name'];
            $ev['min_price']     = min(array_column($ev['tiers'], 'price'));
            $ev['quota']         = array_sum(array_column($ev['tiers'], 'quota'));
            $ev['sold']          = array_sum(array_column($ev['tiers'], 'sold'));
            $ev['available']     = $ev['quota'] - $ev['sold'] - array_sum(array_column($ev['tiers'], 'reserved'));
            $ev['revenue']       = array_sum(array_map(static fn ($t) => $t['price'] * $t['sold'], $ev['tiers']));
            $ev['description']   = self::description($ev);
        }

        return $e;
    }

    public static function event(string $slug): ?array
    {
        foreach (self::events() as $ev) {
            if ($ev['slug'] === $slug) {
                return $ev;
            }
        }

        return null;
    }

    public static function eventById(int $id): ?array
    {
        foreach (self::events() as $ev) {
            if ($ev['id'] === $id) {
                return $ev;
            }
        }

        return null;
    }

    private static function description(array $ev): string
    {
        return $ev['tagline'] . "\n\n"
            . $ev['name'] . ' diselenggarakan oleh ' . $ev['organizer'] . ' di ' . $ev['venue'] . ', ' . $ev['city']
            . '. Acara ini terbuka untuk umum dan dirancang supaya pengunjung bisa menikmati pengalaman yang nyaman dari pintu masuk hingga acara selesai.'
            . "\n\nTiket berupa e-ticket dengan QR Code unik yang akan dipindai petugas saat check-in. Satu tiket berlaku untuk satu orang dan satu kali masuk.";
    }

    public static function currentUser(): array
    {
        return ['id' => 7, 'name' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'phone' => '0812-3456-7890', 'role' => 'customer', 'joined' => '2026-08-14'];
    }

    public static function bookings(): array
    {
        return [
            ['code' => 'TKT-27B4-QX9M', 'event_id' => 1, 'user' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'items' => [['tier' => 'VIP', 'qty' => 2, 'price' => 850000]], 'admin_fee' => 5000, 'status' => 'pending', 'method' => 'BCA Virtual Account', 'created' => '2026-12-02 13:05', 'expired_at' => '+15 minutes'],
            ['code' => 'TKT-26K1-HT3P', 'event_id' => 2, 'user' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'items' => [['tier' => 'Regular', 'qty' => 1, 'price' => 150000]], 'admin_fee' => 5000, 'status' => 'paid', 'method' => 'QRIS', 'created' => '2026-11-28 20:14'],
            ['code' => 'TKT-26J8-ML2D', 'event_id' => 9, 'user' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'items' => [['tier' => 'Regular', 'qty' => 2, 'price' => 40000]], 'admin_fee' => 3000, 'status' => 'paid', 'method' => 'GoPay', 'created' => '2026-11-20 09:41'],
            ['code' => 'TKT-26H2-ZP7C', 'event_id' => 3, 'user' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'items' => [['tier' => 'Regular', 'qty' => 1, 'price' => 125000]], 'admin_fee' => 5000, 'status' => 'expired', 'method' => 'Mandiri Virtual Account', 'created' => '2026-11-10 16:22'],
            ['code' => 'TKT-26F5-AB1K', 'event_id' => 7, 'user' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'items' => [['tier' => 'Umum', 'qty' => 1, 'price' => 30000]], 'admin_fee' => 3000, 'status' => 'cancelled', 'method' => 'OVO', 'created' => '2026-10-30 11:02'],
        ];
    }

    /** Booking milik semua pelanggan — untuk halaman admin. */
    public static function allBookings(): array
    {
        $names = ['Rizky Ramadhan', 'Ayu Lestari', 'Bima Saputra', 'Citra Maharani', 'Dimas Pratama', 'Eka Wulandari', 'Fajar Nugroho', 'Gita Anggraini', 'Hendra Wijaya', 'Intan Permata', 'Joko Susilo', 'Kartika Sari'];
        $status = ['paid', 'paid', 'pending', 'paid', 'expired', 'paid', 'paid', 'cancelled', 'paid', 'pending', 'paid', 'refunded'];
        $method = ['QRIS', 'BCA Virtual Account', 'GoPay', 'BNI Virtual Account', 'OVO', 'Mandiri Virtual Account', 'ShopeePay', 'DANA', 'QRIS', 'BRI Virtual Account', 'Transfer Bank', 'QRIS'];
        $events = [1, 2, 1, 4, 3, 1, 8, 5, 2, 6, 4, 1];
        $tiers  = [['Regular', 350000], ['Professional Pass', 450000], ['VIP', 850000], ['Tribun Duduk', 300000], ['Regular', 125000], ['Regular', 350000], ['10K', 225000], ['Tiket Masuk', 35000], ['Regular', 150000], ['Tiket Masuk', 25000], ['Festival', 180000], ['VIP', 850000]];
        $out    = [];

        foreach ($names as $i => $n) {
            $qty   = [2, 1, 2, 3, 1, 4, 1, 2, 1, 5, 2, 1][$i];
            $out[] = [
                'code'      => sprintf('TKT-%s-%s', strtoupper(substr(md5((string) $i), 0, 4)), strtoupper(substr(md5($n), 0, 4))),
                'event_id'  => $events[$i],
                'user'      => $n,
                'email'     => strtolower(str_replace(' ', '.', $n)) . '@mail.com',
                'items'     => [['tier' => $tiers[$i][0], 'qty' => $qty, 'price' => $tiers[$i][1]]],
                'admin_fee' => 5000,
                'status'    => $status[$i],
                'method'    => $method[$i],
                'created'   => date('Y-m-d H:i', strtotime('2026-12-02 12:40') - $i * 5400),
            ];
        }

        return $out;
    }

    public static function bookingTotal(array $b): int
    {
        return array_sum(array_map(static fn ($it) => $it['qty'] * $it['price'], $b['items'])) + $b['admin_fee'];
    }

    public static function booking(string $code): ?array
    {
        foreach (array_merge(self::bookings(), self::allBookings()) as $b) {
            if ($b['code'] === $code) {
                return $b;
            }
        }

        return null;
    }

    public static function tickets(): array
    {
        return [
            ['code' => 'ETK-8F3A-21C7', 'booking' => 'TKT-26K1-HT3P', 'event_id' => 2, 'tier' => 'Regular', 'attendee' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'status' => 'valid', 'issued' => '2026-11-28 20:15', 'token' => 'q7Zr1LxP9mVt2KcW8sNd'],
            ['code' => 'ETK-5B9E-77D2', 'booking' => 'TKT-26J8-ML2D', 'event_id' => 9, 'tier' => 'Regular', 'attendee' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'status' => 'valid', 'issued' => '2026-11-20 09:42', 'token' => 'h3Yw8QeR5tUi0OpA2sDf'],
            ['code' => 'ETK-5B9E-77D3', 'booking' => 'TKT-26J8-ML2D', 'event_id' => 9, 'tier' => 'Regular', 'attendee' => 'Raka Aditya', 'email' => 'raka.aditya@mail.com', 'status' => 'valid', 'issued' => '2026-11-20 09:42', 'token' => 'm9Bn4VcX7zLk1JhG6fDs'],
            ['code' => 'ETK-1C2D-90AA', 'booking' => 'TKT-25X1-OLD1', 'event_id' => 5, 'tier' => 'Tiket Masuk', 'attendee' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'status' => 'used', 'issued' => '2026-09-01 10:00', 'token' => 'p0Oi9Uy8Tr7Ee6Ww5Qq4', 'checkin' => '2026-09-14 10:21', 'date_override' => '2026-09-14'],
        ];
    }

    public static function ticket(string $code): ?array
    {
        foreach (self::tickets() as $t) {
            if ($t['code'] === $code) {
                return $t;
            }
        }

        return null;
    }

    public static function users(): array
    {
        return [
            ['id' => 1, 'name' => 'Admin Tiketin', 'email' => 'admin@tiketin.id', 'phone' => '0811-0000-0001', 'role' => 'admin', 'status' => 'active', 'joined' => '2026-06-01', 'last' => '2 menit lalu'],
            ['id' => 2, 'name' => 'Senja Kreatif Production', 'email' => 'halo@senjakreatif.id', 'phone' => '0812-1111-2222', 'role' => 'organizer', 'status' => 'active', 'joined' => '2026-07-12', 'last' => '1 jam lalu'],
            ['id' => 3, 'name' => 'Komunitas Teknologi Nusantara', 'email' => 'event@ktn.or.id', 'phone' => '0813-2222-3333', 'role' => 'organizer', 'status' => 'active', 'joined' => '2026-07-20', 'last' => 'Kemarin'],
            ['id' => 4, 'name' => 'Bagas Wicaksono', 'email' => 'bagas.officer@tiketin.id', 'phone' => '0814-3333-4444', 'role' => 'officer', 'status' => 'active', 'joined' => '2026-08-02', 'last' => '3 hari lalu'],
            ['id' => 5, 'name' => 'Sinta Rahayu', 'email' => 'sinta.officer@tiketin.id', 'phone' => '0815-4444-5555', 'role' => 'officer', 'status' => 'inactive', 'joined' => '2026-08-05', 'last' => '2 minggu lalu'],
            ['id' => 6, 'name' => 'Desain Lokal Studio', 'email' => 'hi@desainlokal.id', 'phone' => '0816-5555-6666', 'role' => 'organizer', 'status' => 'active', 'joined' => '2026-09-01', 'last' => '5 jam lalu'],
            ['id' => 7, 'name' => 'Nadia Putri', 'email' => 'nadia.putri@mail.com', 'phone' => '0812-3456-7890', 'role' => 'customer', 'status' => 'active', 'joined' => '2026-08-14', 'last' => 'Baru saja'],
            ['id' => 8, 'name' => 'Rizky Ramadhan', 'email' => 'rizky.ramadhan@mail.com', 'phone' => '0817-6666-7777', 'role' => 'customer', 'status' => 'active', 'joined' => '2026-09-21', 'last' => '1 hari lalu'],
            ['id' => 9, 'name' => 'Ayu Lestari', 'email' => 'ayu.lestari@mail.com', 'phone' => '0818-7777-8888', 'role' => 'customer', 'status' => 'active', 'joined' => '2026-10-03', 'last' => '4 hari lalu'],
            ['id' => 10, 'name' => 'Bima Saputra', 'email' => 'bima.saputra@mail.com', 'phone' => '0819-8888-9999', 'role' => 'customer', 'status' => 'inactive', 'joined' => '2026-10-17', 'last' => '1 bulan lalu'],
        ];
    }

    public static function roles(): array
    {
        return [
            'admin'     => ['label' => 'Super Admin', 'badge' => 'badge-dark'],
            'organizer' => ['label' => 'Event Organizer', 'badge' => 'badge-sand'],
            'officer'   => ['label' => 'Ticket Officer', 'badge' => 'badge-blue'],
            'customer'  => ['label' => 'Customer', 'badge' => 'badge-gray'],
        ];
    }

    public static function checkins(): array
    {
        return [
            ['time' => '19:42:18', 'attendee' => 'Gita Anggraini', 'ticket' => 'ETK-91AF-0C3D', 'tier' => 'Regular', 'result' => 'success', 'officer' => 'Bagas W.'],
            ['time' => '19:41:55', 'attendee' => 'Hendra Wijaya', 'ticket' => 'ETK-77B2-4E10', 'tier' => 'Regular', 'result' => 'used', 'officer' => 'Bagas W.'],
            ['time' => '19:41:02', 'attendee' => 'Intan Permata', 'ticket' => 'ETK-3D4C-8A21', 'tier' => 'Regular', 'result' => 'success', 'officer' => 'Bagas W.'],
            ['time' => '19:40:37', 'attendee' => '—', 'ticket' => 'Tidak dikenal', 'tier' => '—', 'result' => 'invalid', 'officer' => 'Bagas W.'],
            ['time' => '19:39:11', 'attendee' => 'Joko Susilo', 'ticket' => 'ETK-0A9B-5F66', 'tier' => 'Regular', 'result' => 'success', 'officer' => 'Bagas W.'],
            ['time' => '19:38:48', 'attendee' => 'Kartika Sari', 'ticket' => 'ETK-6E1D-2B90', 'tier' => 'Regular', 'result' => 'success', 'officer' => 'Bagas W.'],
        ];
    }

    public static function paymentMethods(): array
    {
        return [
            'Virtual Account' => [
                ['id' => 'bca', 'name' => 'BCA Virtual Account', 'short' => 'BCA', 'color' => 'bg-sky-700'],
                ['id' => 'mandiri', 'name' => 'Mandiri Virtual Account', 'short' => 'MDR', 'color' => 'bg-amber-500'],
                ['id' => 'bni', 'name' => 'BNI Virtual Account', 'short' => 'BNI', 'color' => 'bg-orange-600'],
                ['id' => 'bri', 'name' => 'BRI Virtual Account', 'short' => 'BRI', 'color' => 'bg-blue-800'],
            ],
            'QRIS & E-Wallet' => [
                ['id' => 'qris', 'name' => 'QRIS', 'short' => 'QR', 'color' => 'bg-stone-900'],
                ['id' => 'gopay', 'name' => 'GoPay', 'short' => 'GP', 'color' => 'bg-emerald-600'],
                ['id' => 'ovo', 'name' => 'OVO', 'short' => 'OVO', 'color' => 'bg-stone-800'],
                ['id' => 'dana', 'name' => 'DANA', 'short' => 'DN', 'color' => 'bg-sky-500'],
            ],
        ];
    }
}
