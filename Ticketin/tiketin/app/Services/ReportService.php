<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Laporan FR-061 s.d. FR-067 + ekspor PDF/Excel. */
class ReportService
{
    public const TYPES = [
        'events'     => ['calendar-days', 'Daftar acara', 'Semua acara beserta status, kuota, dan penyelenggara.'],
        'sales'      => ['ticket', 'Penjualan tiket', 'Jumlah tiket terjual dan pendapatan per hari.'],
        'payments'   => ['credit-card', 'Transaksi pembayaran', 'Detail pembayaran, metode, dan statusnya.'],
        'revenue'    => ['wallet', 'Pendapatan per acara', 'Pendapatan tiket, biaya layanan, dan total per acara.'],
        'tiers'      => ['layers', 'Penjualan per kategori tiket', 'Perbandingan penjualan tiap kategori tiket.'],
        'attendees'  => ['users', 'Daftar peserta', 'Nama, email, kode tiket, dan kategori setiap peserta.'],
        'attendance' => ['user-check', 'Kehadiran peserta', 'Rekap check-in, waktu masuk, dan petugas.'],
    ];

    /**
     * @param array{from:string,to:string,event_id:?int,organizer_id:?int} $f
     *
     * @return array{columns:list<string>,rows:list<list<mixed>>,money:list<int>}
     */
    public function build(string $type, array $f): array
    {
        $db   = db_connect();
        $from = $f['from'] . ' 00:00:00';
        $to   = $f['to'] . ' 23:59:59';

        $scope = static function (BaseBuilder $b, string $eventCol = 'e.id') use ($f): BaseBuilder {
            if ($f['event_id']) {
                $b->where($eventCol, $f['event_id']);
            }
            if ($f['organizer_id']) {
                $b->where('e.organizer_id', $f['organizer_id']);
            }

            return $b->where('e.deleted_at', null);
        };

        switch ($type) {
            case 'events':
                $b = $db->table('events e')
                    ->select('e.event_name, c.category_name, e.event_date, e.city, u.name AS organizer, e.status,
                              COALESCE(SUM(t.quota),0) quota, COALESCE(SUM(t.sold_qty),0) sold')
                    ->join('event_categories c', 'c.id = e.category_id')->join('users u', 'u.id = e.organizer_id')
                    ->join('ticket_categories t', 't.event_id = e.id AND t.deleted_at IS NULL', 'left')
                    ->groupBy('e.id')->orderBy('e.event_date');
                $rows = $scope($b)->get()->getResultArray();

                return ['columns' => ['Acara', 'Kategori', 'Tanggal', 'Kota', 'Penyelenggara', 'Status', 'Kuota', 'Terjual'], 'money' => [],
                    'rows' => array_map(static fn ($r) => [$r['event_name'], $r['category_name'], tgl($r['event_date']), $r['city'], $r['organizer'], ucfirst($r['status']), (int) $r['quota'], (int) $r['sold']], $rows)];

            case 'sales':
                $b = $db->table('bookings b')
                    ->select('DATE(b.paid_at) d, COUNT(DISTINCT b.id) bookings, SUM(i.quantity) qty, SUM(i.subtotal) revenue')
                    ->join('booking_items i', 'i.booking_id = b.id')->join('events e', 'e.id = b.event_id')
                    ->where('b.status', 'paid')->where('b.paid_at >=', $from)->where('b.paid_at <=', $to)
                    ->groupBy('DATE(b.paid_at)')->orderBy('d');
                $rows = $scope($b)->get()->getResultArray();

                return ['columns' => ['Tanggal', 'Jumlah pesanan', 'Tiket terjual', 'Pendapatan tiket'], 'money' => [3],
                    'rows' => array_map(static fn ($r) => [tgl($r['d']), (int) $r['bookings'], (int) $r['qty'], (float) $r['revenue']], $rows)];

            case 'payments':
                $b = $db->table('payments p')
                    ->select('p.payment_reference, b.booking_code, b.customer_name, e.event_name, p.payment_method, p.amount, p.payment_status, p.paid_at, p.created_at')
                    ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')
                    ->where('p.created_at >=', $from)->where('p.created_at <=', $to)->orderBy('p.created_at', 'DESC');
                $rows = $scope($b)->get()->getResultArray();

                return ['columns' => ['Referensi', 'Booking', 'Pemesan', 'Acara', 'Metode', 'Nominal', 'Status', 'Dibayar'], 'money' => [5],
                    'rows' => array_map(static fn ($r) => [$r['payment_reference'], $r['booking_code'], $r['customer_name'], $r['event_name'], PaymentService::methodName($r['payment_method']), (float) $r['amount'], ucfirst($r['payment_status']), $r['paid_at'] ? date('d/m/Y H:i', strtotime($r['paid_at'])) : '-'], $rows)];

            case 'revenue':
                $b = $db->table('bookings b')
                    ->select('e.event_name, COUNT(b.id) bookings, SUM(b.subtotal) subtotal, SUM(b.admin_fee) fee, SUM(b.total_amount) total,
                              (SELECT SUM(i.quantity) FROM booking_items i JOIN bookings b2 ON b2.id = i.booking_id WHERE b2.event_id = e.id AND b2.status = \'paid\' AND b2.paid_at BETWEEN ' . $db->escape($from) . ' AND ' . $db->escape($to) . ') qty')
                    ->join('events e', 'e.id = b.event_id')
                    ->where('b.status', 'paid')->where('b.paid_at >=', $from)->where('b.paid_at <=', $to)
                    ->groupBy('e.id')->orderBy('total', 'DESC');
                $rows = $scope($b)->get()->getResultArray();

                return ['columns' => ['Acara', 'Pesanan', 'Tiket terjual', 'Pendapatan tiket', 'Biaya layanan', 'Total transaksi'], 'money' => [3, 4, 5],
                    'rows' => array_map(static fn ($r) => [$r['event_name'], (int) $r['bookings'], (int) $r['qty'], (float) $r['subtotal'], (float) $r['fee'], (float) $r['total']], $rows)];

            case 'tiers':
                $b = $db->table('ticket_categories t')
                    ->select('e.event_name, t.ticket_name, t.price, t.quota, t.sold_qty, t.reserved_qty, (t.price * t.sold_qty) revenue')
                    ->join('events e', 'e.id = t.event_id')->where('t.deleted_at', null)->orderBy('e.event_date')->orderBy('t.price');
                $rows = $scope($b)->get()->getResultArray();

                return ['columns' => ['Acara', 'Kategori tiket', 'Harga', 'Kuota', 'Terjual', 'Direservasi', 'Pendapatan'], 'money' => [2, 6],
                    'rows' => array_map(static fn ($r) => [$r['event_name'], $r['ticket_name'], (float) $r['price'], (int) $r['quota'], (int) $r['sold_qty'], (int) $r['reserved_qty'], (float) $r['revenue']], $rows)];

            case 'attendees':
            case 'attendance':
                $b = $db->table('e_tickets t')
                    ->select('t.ticket_code, t.attendee_name, t.attendee_email, i.ticket_name, e.event_name, b.booking_code, t.status, t.used_at,
                              (SELECT u.name FROM check_ins c JOIN users u ON u.id = c.officer_id WHERE c.e_ticket_id = t.id AND c.status = \'success\' LIMIT 1) officer')
                    ->join('booking_items i', 'i.id = t.booking_item_id')->join('bookings b', 'b.id = i.booking_id')->join('events e', 'e.id = b.event_id')
                    ->orderBy('e.event_date')->orderBy('t.attendee_name');
                if ($type === 'attendance') {
                    $b->where('t.status', 'used')->where('t.used_at >=', $from)->where('t.used_at <=', $to);
                }
                $rows = $scope($b)->get()->getResultArray();

                if ($type === 'attendees') {
                    return ['columns' => ['Kode tiket', 'Nama peserta', 'Email', 'Kategori', 'Acara', 'Booking', 'Status'], 'money' => [],
                        'rows' => array_map(static fn ($r) => [$r['ticket_code'], $r['attendee_name'], $r['attendee_email'], $r['ticket_name'], $r['event_name'], $r['booking_code'], ['valid' => 'Valid', 'used' => 'Sudah digunakan', 'cancelled' => 'Dibatalkan'][$r['status']]], $rows)];
                }

                return ['columns' => ['Nama peserta', 'Kode tiket', 'Kategori', 'Acara', 'Waktu check-in', 'Petugas'], 'money' => [],
                    'rows' => array_map(static fn ($r) => [$r['attendee_name'], $r['ticket_code'], $r['ticket_name'], $r['event_name'], date('d/m/Y H:i', strtotime($r['used_at'])), $r['officer'] ?? '-'], $rows)];
        }

        throw new \InvalidArgumentException('Jenis laporan tidak dikenal.');
    }

    public function xlsx(string $title, array $data, string $subtitle): string
    {
        $ss    = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle(mb_substr($title, 0, 31));
        $sheet->setCellValue('A1', $title);
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->fromArray($data['columns'], null, 'A4');
        $last = chr(ord('A') + count($data['columns']) - 1);
        $sheet->getStyle("A4:{$last}4")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle("A4:{$last}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1C1917');

        $sheet->fromArray($data['rows'] ?: [['Tidak ada data']], null, 'A5');
        foreach ($data['money'] as $col) {
            $c = chr(ord('A') + $col);
            $sheet->getStyle("{$c}5:{$c}" . (4 + max(1, count($data['rows']))))->getNumberFormat()->setFormatCode('"Rp"#,##0');
        }
        foreach (range('A', $last) as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        $tmp = tempnam(WRITEPATH . 'cache', 'rpt');
        (new Xlsx($ss))->save($tmp);
        $bin = file_get_contents($tmp);
        @unlink($tmp);

        return $bin;
    }

    /** Batas baris PDF — Dompdf berat untuk tabel ribuan baris; data lengkap tersedia di Excel. */
    public const PDF_MAX_ROWS = 1000;

    public function pdf(string $title, array $data, string $subtitle): string
    {
        @ini_set('memory_limit', '512M');
        $data['truncated'] = max(0, count($data['rows']) - self::PDF_MAX_ROWS);
        $data['rows']      = array_slice($data['rows'], 0, self::PDF_MAX_ROWS);

        $opt = new Options();
        $opt->set('defaultFont', 'Helvetica');
        $pdf = new Dompdf($opt);
        $pdf->loadHtml(view('pdf/report', ['title' => $title, 'subtitle' => $subtitle, 'data' => $data]));
        $pdf->setPaper('A4', count($data['columns']) > 6 ? 'landscape' : 'portrait');
        $pdf->render();

        return $pdf->output();
    }
}
