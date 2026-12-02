<?php

namespace App\Services;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Dompdf\Dompdf;
use Dompdf\Options;

/** Penerbitan e-ticket, QR Code, dan PDF (FR-045 s.d. FR-051). */
class TicketService
{
    /** Dipanggil di dalam transaksi settleBooking. */
    public function issueForBooking(array $booking, array $items): void
    {
        $db        = db_connect();
        $attendees = json_decode((string) $booking['attendees'], true) ?: [];
        $codes     = new BookingService();
        $i         = 0;
        $now       = date('Y-m-d H:i:s');

        foreach ($items as $it) {
            for ($k = 0; $k < (int) $it['quantity']; $k++, $i++) {
                $db->table('e_tickets')->insert([
                    'booking_item_id' => $it['id'],
                    'ticket_code'     => $codes->newCode('ETK', 'e_tickets', 'ticket_code'),
                    'attendee_name'   => $attendees[$i]['name'] ?? $booking['customer_name'],
                    'attendee_email'  => $attendees[$i]['email'] ?? $booking['customer_email'],
                    // Token acak 160-bit — QR tidak memuat nomor urut tiket (PRD 11.4)
                    'qr_token'        => bin2hex(random_bytes(20)),
                    'status'          => 'valid',
                    'issued_at'       => $now,
                ]);
            }
        }
    }

    public static function qrDataUri(string $token, int $scale = 6): string
    {
        $opt = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale'           => $scale,
            'quietzoneSize'   => 1,
            'outputBase64'    => true,
        ]);

        return (new QRCode($opt))->render($token);
    }

    /** Render satu atau beberapa e-ticket menjadi PDF. */
    public function pdf(array $tickets): string
    {
        $html = view('pdf/eticket', ['tickets' => $tickets]);

        $opt = new Options();
        $opt->set('isRemoteEnabled', true);
        $opt->set('defaultFont', 'Helvetica');
        $pdf = new Dompdf($opt);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4');
        $pdf->render();

        return $pdf->output();
    }
}
