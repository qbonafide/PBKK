<?php

namespace App\Database\Seeds;

use App\Libraries\MockData;
use CodeIgniter\Database\Seeder;

/**
 * Data awal TIKETIN.
 *
 * Akun uji (password semua: password123):
 *   admin@tiketin.id            Super Admin
 *   halo@senjakreatif.id        Event Organizer
 *   event@ktn.or.id             Event Organizer
 *   hi@desainlokal.id           Event Organizer
 *   bagas.officer@tiketin.id    Ticket Officer
 *   nadia.putri@mail.com        Customer
 *
 * Transaksi dibuat sintetis tetapi konsisten: sold_qty setiap kategori tiket = jumlah e-ticket yang terbit.
 *
 * Jalankan: php spark migrate:refresh && php spark db:seed TiketinSeeder
 */
class TiketinSeeder extends Seeder
{
    private array $codes = [];

    public function run(): void
    {
        mt_srand(2027);
        $now  = date('Y-m-d H:i:s');
        $pass = password_hash('password123', PASSWORD_DEFAULT);

        $this->db->disableForeignKeyChecks();
        foreach (['check_ins', 'payment_logs', 'e_tickets', 'payments', 'booking_items', 'bookings', 'event_officers', 'ticket_categories', 'events', 'event_categories', 'activity_logs', 'users', 'roles', 'settings'] as $t) {
            $this->db->table($t)->truncate();
        }
        $this->db->enableForeignKeyChecks();

        // ---- Roles
        $this->db->table('roles')->insertBatch([
            ['id' => 1, 'role_name' => 'admin', 'label' => 'Super Admin', 'description' => 'Akses penuh terhadap pengguna, acara, transaksi, konfigurasi, dan laporan.'],
            ['id' => 2, 'role_name' => 'organizer', 'label' => 'Event Organizer', 'description' => 'Mengelola acara, tiket, peserta, dan laporan acara miliknya.'],
            ['id' => 3, 'role_name' => 'officer', 'label' => 'Ticket Officer', 'description' => 'Memindai QR Code dan memvalidasi tiket.'],
            ['id' => 4, 'role_name' => 'customer', 'label' => 'Customer', 'description' => 'Mencari acara, memesan, membayar, dan mengunduh e-ticket.'],
        ]);

        // ---- Users
        $staff = [
            [1, 1, 'Admin Tiketin', 'admin@tiketin.id', '0811-0000-0001', 'active'],
            [2, 2, 'Senja Kreatif Production', 'halo@senjakreatif.id', '0812-1111-2222', 'active'],
            [3, 2, 'Komunitas Teknologi Nusantara', 'event@ktn.or.id', '0813-2222-3333', 'active'],
            [4, 2, 'Desain Lokal Studio', 'hi@desainlokal.id', '0816-5555-6666', 'active'],
            [5, 3, 'Bagas Wicaksono', 'bagas.officer@tiketin.id', '0814-3333-4444', 'active'],
            [6, 3, 'Sinta Rahayu', 'sinta.officer@tiketin.id', '0815-4444-5555', 'inactive'],
            [7, 4, 'Nadia Putri', 'nadia.putri@mail.com', '0812-3456-7890', 'active'],
        ];
        $names = ['Rizky Ramadhan', 'Ayu Lestari', 'Bima Saputra', 'Citra Maharani', 'Dimas Pratama', 'Eka Wulandari', 'Fajar Nugroho', 'Gita Anggraini', 'Hendra Wijaya', 'Intan Permata',
            'Joko Susilo', 'Kartika Sari', 'Lestari Handayani', 'Mahendra Putra', 'Nur Aisyah', 'Oka Pradipta', 'Putri Ramadhani', 'Raka Aditya', 'Salsabila Zahra', 'Taufik Hidayat',
            'Umi Kalsum', 'Vino Bastian', 'Wulan Sari', 'Yoga Pratama', 'Zaskia Amelia', 'Arif Rahman', 'Bella Safitri', 'Candra Kirana', 'Dewi Anggraeni', 'Erik Santoso'];
        $users = [];
        foreach ($staff as [$id, $role, $name, $email, $phone, $status]) {
            $users[] = ['id' => $id, 'role_id' => $role, 'name' => $name, 'email' => $email, 'password' => $pass, 'phone' => $phone, 'status' => $status, 'created_at' => date('Y-m-d H:i:s', strtotime("2026-07-01 +{$id} days")), 'updated_at' => $now];
        }
        $customerIds = [7];
        foreach ($names as $i => $n) {
            $id            = 8 + $i;
            $customerIds[] = $id;
            $users[]       = ['id' => $id, 'role_id' => 4, 'name' => $n, 'email' => strtolower(str_replace(' ', '.', $n)) . '@mail.com', 'password' => $pass,
                'phone' => '08' . mt_rand(11, 59) . '-' . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999), 'status' => $i === 3 ? 'inactive' : 'active',
                'created_at' => date('Y-m-d H:i:s', strtotime('2026-08-01 +' . ($i * 3) . ' days')), 'updated_at' => $now];
        }
        $this->db->table('users')->insertBatch($users);
        $userName = array_column($users, 'name', 'id');
        $userMail = array_column($users, 'email', 'id');

        // ---- Kategori acara
        $catId = [];
        foreach (MockData::categories() as $c) {
            $catId[$c['slug']] = $c['id'];
            $this->db->table('event_categories')->insert(['id' => $c['id'], 'category_name' => $c['name'], 'slug' => $c['slug'], 'icon' => $c['icon'], 'description' => $c['description'], 'created_at' => $now, 'updated_at' => $now]);
        }

        // ---- Acara & kategori tiket
        $orgOf  = [1 => 2, 4 => 2, 9 => 2, 2 => 3, 7 => 3, 10 => 3, 3 => 4, 5 => 4, 6 => 4, 8 => 4];
        $events = MockData::events();
        // Acara yang berlangsung hari ini (untuk demo check-in) dan satu acara yang sudah lewat.
        foreach ($events as &$e) {
            if ($e['id'] === 9) {
                $e['date'] = date('Y-m-d');
            }
        }
        unset($e);
        $events[] = ['id' => 11, 'slug' => 'pameran-foto-kota-lama', 'name' => 'Pameran Foto "Kota Lama"', 'category' => 'festival', 'image' => '1460661419201-fd4cecdf8a8b',
            'date' => date('Y-m-d', strtotime('-18 days')), 'start' => '10:00', 'end' => '18:00', 'venue' => 'Galeri Sarang Rupa', 'city' => 'Yogyakarta',
            'address' => 'Jl. Prawirotaman No. 8, Mergangsan, Yogyakarta', 'status' => 'published', 'featured' => false, 'tagline' => 'Arsip visual kawasan kota lama di Jawa.',
            'organizer' => 'Desain Lokal Studio', 'description' => '',
            'tiers' => [['id' => 111, 'name' => 'Tiket Masuk', 'desc' => 'Berlaku satu kali masuk.', 'price' => 30000, 'quota' => 300, 'sold' => 120, 'reserved' => 0, 'max' => 4, 'sale_end' => date('Y-m-d', strtotime('-18 days'))]]];
        $orgOf[11] = 4;

        $tierRows = [];
        foreach ($events as $e) {
            $desc = $e['description'] ?: ($e['tagline'] . "\n\n" . $e['name'] . ' menghadirkan pengalaman acara yang nyaman dari pintu masuk hingga selesai.');
            $this->db->table('events')->insert([
                'id' => $e['id'], 'organizer_id' => $orgOf[$e['id']], 'category_id' => $catId[$e['category']], 'event_name' => $e['name'], 'slug' => $e['slug'],
                'tagline' => $e['tagline'], 'description' => $desc, 'poster' => 'https://images.unsplash.com/photo-' . $e['image'],
                'event_date' => $e['date'], 'start_time' => $e['start'], 'end_time' => $e['end'], 'venue' => $e['venue'], 'city' => $e['city'], 'address' => $e['address'],
                'status' => $e['status'], 'is_featured' => $e['featured'] ? 1 : 0, 'created_at' => '2026-09-15 10:00:00', 'updated_at' => $now,
            ]);
            foreach ($e['tiers'] as $t) {
                $big        = $t['quota'] >= 400;
                $quota      = $big ? (int) round($t['quota'] / 4) : $t['quota'];
                $target     = $big ? (int) round($t['sold'] / 4) : $t['sold'];
                $tierRows[] = ['id' => $t['id'], 'event_id' => $e['id'], 'name' => $t['name'], 'price' => $t['price'], 'max' => $t['max'], 'target' => min($target, $quota), 'date' => $e['date'], 'sale_end' => $t['sale_end']];
                $this->db->table('ticket_categories')->insert([
                    'id' => $t['id'], 'event_id' => $e['id'], 'ticket_name' => $t['name'], 'description' => $t['desc'], 'price' => $t['price'], 'quota' => $quota,
                    'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => $t['max'], 'sale_start' => '2026-10-01 00:00:00', 'sale_end' => $t['sale_end'] . ' 23:59:59',
                    'status' => 'active', 'created_at' => '2026-09-15 10:00:00', 'updated_at' => $now,
                ]);
            }
        }

        // ---- Petugas
        $this->db->table('event_officers')->insertBatch([
            ['event_id' => 9, 'officer_id' => 5, 'assigned_at' => $now],
            ['event_id' => 2, 'officer_id' => 5, 'assigned_at' => $now],
            ['event_id' => 1, 'officer_id' => 5, 'assigned_at' => $now],
            ['event_id' => 1, 'officer_id' => 6, 'assigned_at' => $now],
        ]);

        // ---- Transaksi sintetis
        $B = $I = $P = $T = $C = [];
        $bid = $iid = $pid = $tid = 0;
        $methods = ['bca', 'mandiri', 'bni', 'bri', 'qris', 'qris', 'gopay', 'ovo', 'dana'];
        $fee     = 5000;
        $sold    = [];

        $add = function (int $userId, array $tier, int $qty, string $status, string $createdAt, array $attNames = []) use (&$B, &$I, &$P, &$T, &$bid, &$iid, &$pid, &$tid, &$sold, $methods, $fee, $userName, $userMail, $names): int {
            $bid++;
            $iid++;
            $pid++;
            $sub    = $tier['price'] * $qty;
            $f      = $sub > 0 ? $fee : 0;
            $method = $sub > 0 ? $methods[mt_rand(0, count($methods) - 1)] : 'free';
            $paidAt = $status === 'paid' || $status === 'refunded' ? date('Y-m-d H:i:s', strtotime($createdAt) + mt_rand(60, 600)) : null;
            $att    = [];
            for ($k = 0; $k < $qty; $k++) {
                $n     = $attNames[$k] ?? ($k === 0 ? $userName[$userId] : $names[mt_rand(0, count($names) - 1)]);
                $att[] = ['name' => $n, 'email' => $k === 0 ? $userMail[$userId] : strtolower(str_replace(' ', '.', $n)) . '@mail.com'];
            }
            $B[] = ['id' => $bid, 'booking_code' => $this->code('TKT'), 'user_id' => $userId, 'event_id' => $tier['event_id'], 'booking_date' => $createdAt,
                'customer_name' => $userName[$userId], 'customer_email' => $userMail[$userId], 'customer_phone' => '0812-0000-' . str_pad((string) $userId, 4, '0', STR_PAD_LEFT),
                'attendees' => json_encode($att), 'subtotal' => $sub, 'admin_fee' => $f, 'discount' => 0, 'total_amount' => $sub + $f, 'status' => $status,
                'expired_at' => date('Y-m-d H:i:s', strtotime($createdAt) + 900), 'paid_at' => $paidAt, 'created_at' => $createdAt, 'updated_at' => $paidAt ?? $createdAt];
            $I[] = ['id' => $iid, 'booking_id' => $bid, 'ticket_category_id' => $tier['id'], 'ticket_name' => $tier['name'], 'quantity' => $qty, 'unit_price' => $tier['price'], 'subtotal' => $sub];
            $payStatus = ['paid' => 'paid', 'pending' => 'pending', 'expired' => 'expired', 'cancelled' => 'failed', 'refunded' => 'refunded'][$status];
            $P[] = ['id' => $pid, 'booking_id' => $bid, 'payment_reference' => 'PAY-' . strtoupper(bin2hex(random_bytes(6))), 'payment_method' => $method,
                'va_number' => in_array($method, ['bca', 'mandiri', 'bni', 'bri'], true) ? '8808' . str_pad((string) mt_rand(0, 999999999), 12, '0', STR_PAD_LEFT) : null,
                'amount' => $sub + $f, 'payment_status' => $payStatus, 'paid_at' => $paidAt, 'created_at' => $createdAt, 'updated_at' => $paidAt ?? $createdAt];
            if ($status === 'paid' || $status === 'refunded') {
                foreach ($att as $a) {
                    $tid++;
                    $T[] = ['id' => $tid, 'booking_item_id' => $iid, 'ticket_code' => $this->code('ETK'), 'attendee_name' => $a['name'], 'attendee_email' => $a['email'],
                        'qr_token' => bin2hex(random_bytes(20)), 'status' => $status === 'refunded' ? 'cancelled' : 'valid', 'issued_at' => $paidAt, 'used_at' => null];
                }
            }
            if ($status === 'paid') {
                $sold[$tier['id']] = ($sold[$tier['id']] ?? 0) + $qty;
            }

            return $bid;
        };

        $tierById = array_column($tierRows, null, 'id');

        // Data milik Nadia (customer demo)
        $add(7, $tierById[22], 1, 'paid', date('Y-m-d H:i:s', strtotime('-4 days 20:14')));
        $add(7, $tierById[91], 2, 'paid', date('Y-m-d H:i:s', strtotime('-12 days 09:41')), ['Nadia Putri', 'Raka Aditya']);
        $add(7, $tierById[31], 1, 'expired', date('Y-m-d H:i:s', strtotime('-22 days 16:22')));
        $add(7, $tierById[71], 1, 'cancelled', date('Y-m-d H:i:s', strtotime('-33 days 11:02')));
        $nadiaPast = $add(7, $tierById[111], 1, 'paid', date('Y-m-d H:i:s', strtotime('-25 days 10:00')));

        foreach ($tierRows as $t) {
            $remaining = $t['target'] - ($sold[$t['id']] ?? 0);
            $end       = min(time() - 600, strtotime($t['sale_end'] . ' 23:59:59'));
            $start     = max(strtotime('2026-10-01'), $end - 60 * 86400);
            while ($remaining > 0) {
                $qty = min(mt_rand(1, min($t['max'], 4)), $remaining);
                // Pembelian lebih ramai mendekati hari ini (distribusi miring ke akhir)
                $ts = (int) ($start + ($end - $start) * (1 - (mt_rand(0, 1000) / 1000) ** 2.2));
                $add($customerIds[mt_rand(1, count($customerIds) - 1)], $t, $qty, 'paid', date('Y-m-d H:i:s', $ts));
                $remaining -= $qty;
                // sesekali ada transaksi gagal/kedaluwarsa/refund
                $r = mt_rand(1, 100);
                if ($r <= 8) {
                    $add($customerIds[mt_rand(1, count($customerIds) - 1)], $t, mt_rand(1, 2), 'expired', date('Y-m-d H:i:s', $ts + 3600));
                } elseif ($r <= 10) {
                    $add($customerIds[mt_rand(1, count($customerIds) - 1)], $t, 1, 'cancelled', date('Y-m-d H:i:s', $ts + 7200));
                } elseif ($r === 11 && $t['price'] > 0) {
                    $add($customerIds[mt_rand(1, count($customerIds) - 1)], $t, 1, 'refunded', date('Y-m-d H:i:s', $ts + 5400));
                }
            }
        }

        // Booking pending (menunggu pembayaran) — berlaku 15 menit sejak seeding
        $add(7, $tierById[13], 2, 'pending', $now);
        $add(9, $tierById[41], 2, 'pending', date('Y-m-d H:i:s', time() - 300));

        // Urutkan id sesuai waktu supaya rapi tidak wajib; simpan
        foreach (array_chunk($B, 300) as $chunk) {
            $this->db->table('bookings')->insertBatch($chunk);
        }
        foreach (array_chunk($I, 300) as $chunk) {
            $this->db->table('booking_items')->insertBatch($chunk);
        }
        foreach (array_chunk($P, 300) as $chunk) {
            $this->db->table('payments')->insertBatch($chunk);
        }
        foreach (array_chunk($T, 300) as $chunk) {
            $this->db->table('e_tickets')->insertBatch($chunk);
        }

        // Stok: sold = tiket lunas, reserved = booking pending yang masih berlaku
        $this->db->query("UPDATE ticket_categories t SET
            sold_qty = (SELECT COALESCE(SUM(i.quantity),0) FROM booking_items i JOIN bookings b ON b.id = i.booking_id WHERE i.ticket_category_id = t.id AND b.status = 'paid'),
            reserved_qty = (SELECT COALESCE(SUM(i.quantity),0) FROM booking_items i JOIN bookings b ON b.id = i.booking_id WHERE i.ticket_category_id = t.id AND b.status = 'pending')");

        // ---- Check-in: acara hari ini (id 9) ~70% hadir, acara lampau (id 11) ~85% hadir
        foreach ([9 => 0.7, 11 => 0.85] as $eventId => $rate) {
            $tickets = $this->db->query("SELECT t.id, t.ticket_code FROM e_tickets t JOIN booking_items i ON i.id = t.booking_item_id JOIN bookings b ON b.id = i.booking_id
                WHERE b.event_id = ? AND t.status = 'valid' ORDER BY t.id", [$eventId])->getResultArray();
            $base = $eventId === 9 ? time() - 3 * 3600 : strtotime('-18 days 10:00');
            foreach ($tickets as $k => $tk) {
                // Tiket Nadia di acara hari ini dibiarkan belum check-in agar bisa dicoba
                if ($eventId === 9 && $k < 2) {
                    continue;
                }
                if (mt_rand(1, 100) / 100 > $rate && ! ($eventId === 11 && $k === 0)) {
                    continue;
                }
                $at = date('Y-m-d H:i:s', $base + mt_rand(0, 3 * 3600 - 60));
                $this->db->table('e_tickets')->where('id', $tk['id'])->update(['status' => 'used', 'used_at' => $at]);
                $C[] = ['e_ticket_id' => $tk['id'], 'event_id' => $eventId, 'officer_id' => 5, 'scanned_code' => $tk['ticket_code'], 'checkin_time' => $at, 'status' => 'success'];
                if (mt_rand(1, 20) === 1) {
                    $C[] = ['e_ticket_id' => $tk['id'], 'event_id' => $eventId, 'officer_id' => 5, 'scanned_code' => $tk['ticket_code'], 'checkin_time' => date('Y-m-d H:i:s', strtotime($at) + 400), 'status' => 'used'];
                }
            }
            $C[] = ['e_ticket_id' => null, 'event_id' => $eventId, 'officer_id' => 5, 'scanned_code' => 'XYZ-INVALID', 'checkin_time' => date('Y-m-d H:i:s', $base + 1800), 'status' => 'invalid'];
        }
        usort($C, static fn ($a, $b) => strcmp($a['checkin_time'], $b['checkin_time']));
        if ($C) {
            $this->db->table('check_ins')->insertBatch($C);
        }

        // ---- Log aktivitas contoh
        $this->db->table('activity_logs')->insertBatch([
            ['user_id' => 7, 'activity' => 'auth.login', 'description' => 'Login berhasil', 'ip_address' => '127.0.0.1', 'user_agent' => 'Seeder', 'created_at' => date('Y-m-d H:i:s', strtotime('-1 hour'))],
            ['user_id' => 7, 'activity' => 'profile.password', 'description' => 'Mengubah password', 'ip_address' => '127.0.0.1', 'user_agent' => 'Seeder', 'created_at' => date('Y-m-d H:i:s', strtotime('-30 days'))],
            ['user_id' => 1, 'activity' => 'auth.login', 'description' => 'Login berhasil', 'ip_address' => '127.0.0.1', 'user_agent' => 'Seeder', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))],
        ]);

        echo 'Seeded: ' . count($B) . ' booking, ' . count($T) . ' e-ticket, ' . count($C) . " check-in.\n";
    }

    private function code(string $prefix): string
    {
        $a = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        do {
            $s = '';
            for ($i = 0; $i < 8; $i++) {
                $s .= $a[mt_rand(0, 31)];
            }
            $c = $prefix . '-' . substr($s, 0, 4) . '-' . substr($s, 4);
        } while (isset($this->codes[$c]));
        $this->codes[$c] = true;

        return $c;
    }
}
