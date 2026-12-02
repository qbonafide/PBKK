<?php

namespace App\Services;

use App\Models\ETicketModel;

/** Validasi QR Code saat check-in (FR-052 s.d. FR-059, PRD 11.4). */
class CheckinService
{
    /**
     * @return array{type:string,title:string,desc:string,name:string,code:string,tier:string,time:string}
     */
    public function scan(string $code, int $eventId, int $officerId): array
    {
        $db   = db_connect();
        $code = trim($code);
        $now  = date('Y-m-d H:i:s');

        $t = $code === '' ? null : model(ETicketModel::class)->withDetail()
            ->groupStart()->where('e_tickets.qr_token', $code)->orWhere('e_tickets.ticket_code', strtoupper($code))->groupEnd()
            ->first();

        $base = ['name' => '—', 'code' => '—', 'tier' => '—', 'time' => date('H:i:s')];

        if (! $t || (int) $t['event_id'] !== $eventId) {
            $result = $base + ['type' => 'invalid', 'title' => 'Tiket tidak valid', 'desc' => $t ? 'Tiket ini untuk acara lain.' : 'QR Code tidak dikenali.'];
        } elseif ($t['booking_status'] !== 'paid' || $t['status'] === 'cancelled') {
            $result = ['type' => 'invalid', 'title' => 'Tiket tidak valid', 'desc' => 'Tiket dibatalkan atau pembayaran belum lunas.', 'name' => $t['attendee_name'], 'code' => $t['ticket_code'], 'tier' => $t['tier'], 'time' => date('H:i:s')];
        } else {
            // Update atomik: hanya berhasil jika status masih 'valid' — mencegah dua petugas memvalidasi bersamaan.
            $db->query("UPDATE e_tickets SET status = 'used', used_at = ? WHERE id = ? AND status = 'valid'", [$now, $t['id']]);

            if ($db->affectedRows() === 1) {
                $result = ['type' => 'success', 'title' => 'Check-in berhasil', 'desc' => 'Tiket valid. Silakan masuk.', 'name' => $t['attendee_name'], 'code' => $t['ticket_code'], 'tier' => $t['tier'], 'time' => date('H:i:s')];
            } else {
                $usedAt = $db->table('e_tickets')->select('used_at')->where('id', $t['id'])->get()->getRow()->used_at;
                $result = ['type' => 'used', 'title' => 'Tiket sudah digunakan', 'desc' => 'Tiket ini sudah check-in sebelumnya. Tolak masuk.', 'name' => $t['attendee_name'], 'code' => $t['ticket_code'], 'tier' => $t['tier'], 'time' => date('d/m H:i:s', strtotime($usedAt))];
            }
        }

        $db->table('check_ins')->insert([
            'e_ticket_id'  => $t['id'] ?? null,
            'event_id'     => $eventId,
            'officer_id'   => $officerId,
            'scanned_code' => mb_substr($code, 0, 64),
            'checkin_time' => $now,
            'status'       => $result['type'],
        ]);

        return $result;
    }
}
