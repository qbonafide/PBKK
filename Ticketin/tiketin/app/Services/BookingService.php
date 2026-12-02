<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Logika pemesanan: reservasi stok, kedaluwarsa, pembatalan, refund.
 * Semua perubahan stok dilakukan dalam database transaction + row lock (SELECT ... FOR UPDATE)
 * supaya tidak terjadi overselling (PRD 8.3, 8.4, NFR-007).
 */
class BookingService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
        helper('auth');
    }

    /**
     * Membuat booking baru dan mereservasi stok.
     *
     * @param array<int,int> $qtyByTier [ticket_category_id => qty]
     * @param list<array{name:string,email:string}> $attendees
     *
     * @return string booking_code
     */
    public function create(int $userId, array $event, array $qtyByTier, array $buyer, array $attendees, string $method): string
    {
        $qtyByTier = array_filter(array_map('intval', $qtyByTier), static fn ($q) => $q > 0);
        if (! $qtyByTier) {
            throw new BusinessException('Pilih minimal satu tiket.');
        }
        if ($event['status'] !== 'published' || $event['event_date'] < date('Y-m-d')) {
            throw new BusinessException('Acara ini tidak lagi menerima pemesanan.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $ids   = array_keys($qtyByTier);
            $tiers = $this->db->query(
                'SELECT * FROM ticket_categories WHERE id IN ? AND event_id = ? AND deleted_at IS NULL FOR UPDATE',
                [$ids, $event['id']]
            )->getResultArray();

            if (count($tiers) !== count($ids)) {
                throw new BusinessException('Kategori tiket tidak ditemukan.');
            }

            $subtotal = 0;
            $items    = [];
            $count    = 0;
            foreach ($tiers as $t) {
                $qty   = $qtyByTier[$t['id']];
                $avail = (int) $t['quota'] - (int) $t['reserved_qty'] - (int) $t['sold_qty'];

                if ($t['status'] !== 'active') {
                    throw new BusinessException("Tiket {$t['ticket_name']} sedang tidak dijual.");
                }
                if (($t['sale_start'] && $t['sale_start'] > $now) || ($t['sale_end'] && $t['sale_end'] < $now)) {
                    throw new BusinessException("Penjualan tiket {$t['ticket_name']} belum dibuka atau sudah ditutup.");
                }
                if ($qty > (int) $t['max_per_order']) {
                    throw new BusinessException("Maksimal {$t['max_per_order']} tiket {$t['ticket_name']} per pesanan.");
                }
                if ($avail < $qty) {
                    throw new BusinessException($avail > 0 ? "Tiket {$t['ticket_name']} hanya tersisa {$avail}." : "Tiket {$t['ticket_name']} sudah habis.");
                }

                $line     = (float) $t['price'] * $qty;
                $subtotal += $line;
                $count    += $qty;
                $items[]  = ['ticket_category_id' => $t['id'], 'ticket_name' => $t['ticket_name'], 'quantity' => $qty, 'unit_price' => $t['price'], 'subtotal' => $line];
            }

            $fee   = $subtotal > 0 ? (float) setting('admin_fee') : 0;
            $total = $subtotal + $fee;
            $code  = $this->newCode('TKT', 'bookings', 'booking_code');

            // Lengkapi data peserta: jika kosong pakai data pemesan.
            $att = [];
            for ($i = 0; $i < $count; $i++) {
                $name  = trim($attendees[$i]['name'] ?? '');
                $email = trim($attendees[$i]['email'] ?? '');
                $att[] = ['name' => $name !== '' ? $name : $buyer['name'], 'email' => $email !== '' ? $email : $buyer['email']];
            }

            $this->db->table('bookings')->insert([
                'booking_code'   => $code,
                'user_id'        => $userId,
                'event_id'       => $event['id'],
                'booking_date'   => $now,
                'customer_name'  => $buyer['name'],
                'customer_email' => $buyer['email'],
                'customer_phone' => $buyer['phone'],
                'attendees'      => json_encode($att),
                'subtotal'       => $subtotal,
                'admin_fee'      => $fee,
                'discount'       => 0,
                'total_amount'   => $total,
                'status'         => 'pending',
                'expired_at'     => date('Y-m-d H:i:s', strtotime('+' . (int) setting('payment_expiry') . ' minutes')),
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $bookingId = (int) $this->db->insertID();

            foreach ($items as $it) {
                $this->db->table('booking_items')->insert($it + ['booking_id' => $bookingId]);
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$it['quantity'], $it['ticket_category_id']]);
            }

            $payments = new PaymentService();
            $payments->createPayment($bookingId, $total, $total > 0 ? $method : 'free');

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        model(ActivityLogModel::class)->record($userId, 'booking.create', "Membuat pesanan {$code}");

        // Tiket gratis: langsung lunas tanpa pembayaran.
        if ($total <= 0) {
            (new PaymentService())->settleBooking($bookingId);
        }

        return $code;
    }

    /** Batalkan semua booking pending yang melewati batas waktu (FR-034). */
    public function expireOverdue(): int
    {
        $ids = array_column($this->db->table('bookings')->select('id')
            ->where('status', 'pending')->where('expired_at <', date('Y-m-d H:i:s'))->get()->getResultArray(), 'id');

        foreach ($ids as $id) {
            $this->release((int) $id, 'expired', 'expired');
        }

        return count($ids);
    }

    /** Pembatalan oleh customer / admin untuk booking yang belum dibayar. */
    public function cancel(int $bookingId, ?int $byUserId): void
    {
        if (! $this->release($bookingId, 'cancelled', 'failed')) {
            throw new BusinessException('Hanya pesanan yang menunggu pembayaran yang bisa dibatalkan.');
        }
        model(ActivityLogModel::class)->record($byUserId, 'booking.cancel', 'Membatalkan pesanan #' . $bookingId);
    }

    /** Refund pesanan lunas: tiket dibatalkan dan stok terjual dikembalikan. */
    public function refund(int $bookingId, ?int $byUserId): void
    {
        $this->db->transBegin();

        try {
            $b = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
            if (! $b || $b['status'] !== 'paid') {
                throw new BusinessException('Hanya pesanan lunas yang bisa direfund.');
            }
            $used = $this->db->query('SELECT COUNT(*) n FROM e_tickets t JOIN booking_items i ON i.id = t.booking_item_id WHERE i.booking_id = ? AND t.status = ?', [$bookingId, 'used'])->getRow()->n;
            if ($used > 0) {
                throw new BusinessException('Pesanan tidak bisa direfund karena sebagian tiket sudah digunakan.');
            }

            foreach ($this->items($bookingId) as $it) {
                $this->db->query('UPDATE ticket_categories SET sold_qty = GREATEST(sold_qty - ?, 0) WHERE id = ?', [$it['quantity'], $it['ticket_category_id']]);
            }
            $this->db->query('UPDATE e_tickets t JOIN booking_items i ON i.id = t.booking_item_id SET t.status = ? WHERE i.booking_id = ?', ['cancelled', $bookingId]);
            $this->db->table('bookings')->where('id', $bookingId)->update(['status' => 'refunded', 'updated_at' => date('Y-m-d H:i:s')]);
            $this->db->table('payments')->where('booking_id', $bookingId)->where('payment_status', 'paid')->update(['payment_status' => 'refunded', 'updated_at' => date('Y-m-d H:i:s')]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        model(ActivityLogModel::class)->record($byUserId, 'booking.refund', "Refund pesanan {$b['booking_code']}");
    }

    /** Lepas reservasi stok booking pending. Return false jika status sudah bukan pending. */
    private function release(int $bookingId, string $bookingStatus, string $paymentStatus): bool
    {
        $this->db->transBegin();

        try {
            $b = $this->db->query('SELECT status FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
            if (! $b || $b['status'] !== 'pending') {
                $this->db->transRollback();

                return false;
            }

            foreach ($this->items($bookingId) as $it) {
                $this->db->query('UPDATE ticket_categories SET reserved_qty = GREATEST(CAST(reserved_qty AS SIGNED) - ?, 0) WHERE id = ?', [$it['quantity'], $it['ticket_category_id']]);
            }
            $now = date('Y-m-d H:i:s');
            $this->db->table('bookings')->where('id', $bookingId)->update(['status' => $bookingStatus, 'updated_at' => $now]);
            $this->db->table('payments')->where('booking_id', $bookingId)->where('payment_status', 'pending')->update(['payment_status' => $paymentStatus, 'updated_at' => $now]);

            $this->db->transCommit();

            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    private function items(int $bookingId): array
    {
        return $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
    }

    /** Kode unik format PREFIX-XXXX-XXXX (tanpa karakter yang mirip seperti 0/O, 1/I). */
    public function newCode(string $prefix, string $table, string $column): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        do {
            $s = '';
            for ($i = 0; $i < 8; $i++) {
                $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = $prefix . '-' . substr($s, 0, 4) . '-' . substr($s, 4);
        } while ($this->db->table($table)->where($column, $code)->countAllResults() > 0);

        return $code;
    }
}
