<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\ActivityLogModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Pembayaran & callback payment gateway (FR-036 s.d. FR-044, PRD 11.5).
 *
 * Gateway pada proyek ini adalah SANDBOX SIMULASI: notifikasi dikirim ke /webhooks/payment
 * dengan header X-Signature = HMAC-SHA256(reference|status|amount, serverKey).
 * Alur verifikasi sama seperti gateway sungguhan (Midtrans/Xendit), sehingga nanti cukup
 * mengganti cara menghitung signature sesuai dokumentasi penyedia.
 */
class PaymentService
{
    public const METHODS = [
        'Virtual Account' => [
            'bca'     => ['name' => 'BCA Virtual Account', 'short' => 'BCA', 'color' => 'bg-sky-700', 'prefix' => '8808'],
            'mandiri' => ['name' => 'Mandiri Virtual Account', 'short' => 'MDR', 'color' => 'bg-amber-500', 'prefix' => '8908'],
            'bni'     => ['name' => 'BNI Virtual Account', 'short' => 'BNI', 'color' => 'bg-orange-600', 'prefix' => '9888'],
            'bri'     => ['name' => 'BRI Virtual Account', 'short' => 'BRI', 'color' => 'bg-blue-800', 'prefix' => '2626'],
        ],
        'QRIS & E-Wallet' => [
            'qris'  => ['name' => 'QRIS', 'short' => 'QR', 'color' => 'bg-stone-900'],
            'gopay' => ['name' => 'GoPay', 'short' => 'GP', 'color' => 'bg-emerald-600'],
            'ovo'   => ['name' => 'OVO', 'short' => 'OVO', 'color' => 'bg-stone-800'],
            'dana'  => ['name' => 'DANA', 'short' => 'DN', 'color' => 'bg-sky-500'],
        ],
    ];

    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public static function method(string $id): ?array
    {
        foreach (self::METHODS as $group => $list) {
            if (isset($list[$id])) {
                return $list[$id] + ['id' => $id, 'group' => $group];
            }
        }

        return $id === 'free' ? ['id' => 'free', 'name' => 'Gratis', 'short' => '—', 'color' => 'bg-emerald-600', 'group' => 'Gratis']
            : ($id === 'manual' ? ['id' => 'manual', 'name' => 'Transfer Bank (manual)', 'short' => 'TRF', 'color' => 'bg-stone-700', 'group' => 'Manual'] : null);
    }

    public static function methodName(?string $id): string
    {
        return self::method((string) $id)['name'] ?? (string) $id;
    }

    /** Buat transaksi pembayaran (FR-037). Dipanggil di dalam transaksi pembuatan booking. */
    public function createPayment(int $bookingId, float $amount, string $method): string
    {
        $m = self::method($method) ?? throw new BusinessException('Metode pembayaran tidak valid.');

        $ref = 'PAY-' . strtoupper(bin2hex(random_bytes(6)));
        $va  = isset($m['prefix']) ? $m['prefix'] . str_pad((string) random_int(0, 999_999_999_999), 12, '0', STR_PAD_LEFT) : null;

        $this->db->table('payments')->insert([
            'booking_id'        => $bookingId,
            'payment_reference' => $ref,
            'payment_method'    => $method,
            'va_number'         => $va,
            'amount'            => $amount,
            'payment_status'    => 'pending',
            'created_at'        => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);

        return $ref;
    }

    public static function signature(string $reference, string $status, string $amount): string
    {
        return hash_hmac('sha256', $reference . '|' . $status . '|' . $amount, (string) env('payment.serverKey', 'SB-TIKETIN-LOCAL-SECRET-CHANGE-ME'));
    }

    /**
     * Proses notifikasi dari payment gateway (FR-039, FR-040, FR-041).
     * Idempoten: event_id yang sama tidak diproses dua kali.
     *
     * @return string hasil singkat untuk log/response
     */
    public function handleNotification(array $payload, string $signature): string
    {
        $eventId   = (string) ($payload['event_id'] ?? '');
        $reference = (string) ($payload['reference'] ?? '');
        $status    = (string) ($payload['status'] ?? '');
        $amount    = (string) ($payload['amount'] ?? '');

        if ($eventId === '' || $reference === '') {
            throw new BusinessException('Payload tidak lengkap.');
        }

        $payment = $this->db->table('payments')->where('payment_reference', $reference)->get()->getRowArray();
        $valid   = hash_equals(self::signature($reference, $status, $amount), $signature);

        // Idempotensi: callback ber-signature valid dengan event_id sama diabaikan.
        // Hanya log yang valid yang dihitung, supaya callback palsu tidak bisa "memblokir" event_id asli.
        if ($valid && $this->db->table('payment_logs')->where('gateway_event_id', $eventId)->countAllResults()) {
            return 'duplicate';
        }

        $result = match (true) {
            ! $valid  => 'invalid_signature',
            ! $payment => 'unknown_reference',
            (float) $amount !== (float) $payment['amount'] => 'amount_mismatch',
            default   => 'accepted',
        };

        $this->db->table('payment_logs')->insert([
            'payment_id'       => $payment['id'] ?? null,
            // event_id dari callback tidak valid tidak disimpan di kolom unik (tetap ada di payload)
            'gateway_event_id' => $valid ? $eventId : null,
            'payload'          => json_encode($payload),
            'signature_valid'  => $valid ? 1 : 0,
            'result'           => $result,
            'processed_at'     => date('Y-m-d H:i:s'),
        ]);

        if ($result !== 'accepted') {
            return $result;
        }

        if ($status === 'paid') {
            return $this->settleBooking((int) $payment['booking_id'], (int) $payment['id']);
        }
        if (in_array($status, ['failed', 'expired'], true)) {
            $this->db->table('payments')->where('id', $payment['id'])->where('payment_status', 'pending')
                ->update(['payment_status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

            return 'payment_' . $status;
        }

        return 'ignored';
    }

    /**
     * Tandai booking lunas: reserved → sold, terbitkan e-ticket.
     * Atomik & idempoten — hanya satu pembayaran sukses yang boleh menyelesaikan booking (PRD 8.3).
     */
    public function settleBooking(int $bookingId, ?int $paymentId = null, ?int $verifiedBy = null): string
    {
        $this->db->transBegin();

        try {
            $b = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
            if (! $b) {
                throw new BusinessException('Pesanan tidak ditemukan.');
            }
            if ($b['status'] === 'paid') {
                $this->db->transRollback();

                return 'already_paid';
            }
            if ($b['status'] !== 'pending') {
                throw new BusinessException('Pesanan sudah ' . $b['status'] . ' dan tidak dapat dibayar.');
            }

            $now   = date('Y-m-d H:i:s');
            $items = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
            foreach ($items as $it) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = GREATEST(CAST(reserved_qty AS SIGNED) - ?, 0), sold_qty = sold_qty + ? WHERE id = ?',
                    [$it['quantity'], $it['quantity'], $it['ticket_category_id']]
                );
            }

            $this->db->table('bookings')->where('id', $bookingId)->update(['status' => 'paid', 'paid_at' => $now, 'updated_at' => $now]);

            $paymentId ??= (int) ($this->db->table('payments')->select('id')->where('booking_id', $bookingId)->orderBy('id', 'DESC')->get()->getRow()->id ?? 0);
            $this->db->table('payments')->where('id', $paymentId)->update(['payment_status' => 'paid', 'paid_at' => $now, 'verified_by' => $verifiedBy, 'updated_at' => $now]);
            $this->db->table('payments')->where('booking_id', $bookingId)->where('id !=', $paymentId)->where('payment_status', 'pending')
                ->update(['payment_status' => 'failed', 'updated_at' => $now]);

            (new TicketService())->issueForBooking($b, $items);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        model(ActivityLogModel::class)->record($verifiedBy ?? (int) $b['user_id'], 'payment.paid', "Pembayaran {$b['booking_code']} terverifikasi" . ($verifiedBy ? ' (manual)' : ''));

        return 'paid';
    }

    /**
     * SANDBOX: mensimulasikan gateway mengirim notifikasi "paid" ke webhook.
     * Melewati jalur verifikasi yang sama dengan callback asli.
     */
    public function simulatePaid(array $booking): string
    {
        $p = $this->db->table('payments')->where('booking_id', $booking['id'])->where('payment_status', 'pending')->orderBy('id', 'DESC')->get()->getRowArray();
        if (! $p) {
            throw new BusinessException('Tidak ada tagihan yang menunggu pembayaran.');
        }

        $amount  = number_format((float) $p['amount'], 2, '.', '');
        $payload = ['event_id' => 'sim-' . bin2hex(random_bytes(8)), 'reference' => $p['payment_reference'], 'status' => 'paid', 'amount' => $amount, 'method' => $p['payment_method'], 'paid_at' => date('c')];

        return $this->handleNotification($payload, self::signature($p['payment_reference'], 'paid', $amount));
    }
}
