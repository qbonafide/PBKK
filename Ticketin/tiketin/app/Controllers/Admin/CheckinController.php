<?php

namespace App\Controllers\Admin;

use App\Libraries\Present;
use App\Models\EventModel;
use App\Services\CheckinService;
use CodeIgniter\HTTP\ResponseInterface;

/** Halaman petugas: pilih acara, pindai QR, riwayat check-in (PRD 9.4). */
class CheckinController extends AdminBaseController
{
    public function index(): string
    {
        $q = model(EventModel::class)->withStats()->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d', strtotime('-1 day')))->orderBy('events.event_date');
        $events = array_map([Present::class, 'event'], $this->scope($q)->findAll());

        $selected = (int) ($this->request->getGet('event') ?: ($events[0]['id'] ?? 0));
        if ($selected && ! in_array($selected, array_column($events, 'id'), true)) {
            $selected = $events[0]['id'] ?? 0;
        }

        return view('admin/checkin', [
            'title'    => 'Check-in QR',
            'assigned' => $events,
            'selected' => $selected,
            'stats'    => $selected ? $this->stats($selected) : ['ok' => 0, 'pending' => 0, 'fail' => 0],
            'checkins' => $selected ? self::history([$selected], 15) : [],
        ]);
    }

    /** AJAX: validasi kode/token QR. */
    public function scan(): ResponseInterface
    {
        $eventId = (int) $this->request->getPost('event_id');
        $this->eventOr404($eventId);

        $result = (new CheckinService())->scan((string) $this->request->getPost('code'), $eventId, auth_id());

        return $this->response->setJSON(['result' => $result, 'stats' => $this->stats($eventId)]);
    }

    private function stats(int $eventId): array
    {
        $r = db_connect()->query("SELECT
                SUM(t.status = 'used') ok, SUM(t.status = 'valid') pending
            FROM e_tickets t JOIN booking_items i ON i.id = t.booking_item_id JOIN bookings b ON b.id = i.booking_id
            WHERE b.event_id = ? AND b.status = 'paid'", [$eventId])->getRowArray();
        $fail = db_connect()->table('check_ins')->where('event_id', $eventId)->where('status !=', 'success')->countAllResults();

        return ['ok' => (int) $r['ok'], 'pending' => (int) $r['pending'], 'fail' => $fail];
    }

    /** Riwayat scan terbaru untuk daftar acara. */
    public static function history(array $eventIds, int $limit): array
    {
        $rows = db_connect()->table('check_ins c')
            ->select('c.checkin_time, c.status, c.scanned_code, t.ticket_code, t.attendee_name, i.ticket_name, u.name officer')
            ->join('e_tickets t', 't.id = c.e_ticket_id', 'left')
            ->join('booking_items i', 'i.id = t.booking_item_id', 'left')
            ->join('users u', 'u.id = c.officer_id')
            ->whereIn('c.event_id', $eventIds ?: [0])->orderBy('c.id', 'DESC')->limit($limit)->get()->getResultArray();

        return array_map(static fn ($r) => [
            'time'     => date('H:i:s', strtotime($r['checkin_time'])),
            'attendee' => $r['attendee_name'] ?? '—',
            'ticket'   => $r['ticket_code'] ?? 'Tidak dikenal',
            'tier'     => $r['ticket_name'] ?? '—',
            'result'   => $r['status'],
            'officer'  => $r['officer'],
        ], $rows);
    }
}
