<?php

namespace App\Controllers\Admin;

use App\Libraries\Present;
use App\Models\ETicketModel;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/** Data e-ticket & peserta per acara. */
class ETicketController extends AdminBaseController
{
    public function index(): string
    {
        $events  = $this->eventOptions();
        $eventId = (int) ($this->request->getGet('event') ?: ($events[0]['id'] ?? 0));
        if (! in_array($eventId, array_column($events, 'id'), true)) {
            $eventId = $events[0]['id'] ?? 0;
        }
        $status = (string) $this->request->getGet('status');
        $search = trim((string) $this->request->getGet('q'));

        $model = model(ETicketModel::class);
        $q     = $model->withDetail()->where('events.id', $eventId)->orderBy('e_tickets.id', 'DESC');
        if (in_array($status, ['valid', 'used', 'cancelled'], true)) {
            $q->where('e_tickets.status', $status);
        }
        if ($search !== '') {
            $q->groupStart()->like('e_tickets.ticket_code', $search)->orLike('e_tickets.attendee_name', $search)->orLike('e_tickets.attendee_email', $search)->groupEnd();
        }
        $rows = $q->paginate(25);

        $counts = db_connect()->query('SELECT t.status, COUNT(*) n FROM e_tickets t JOIN booking_items i ON i.id = t.booking_item_id JOIN bookings b ON b.id = i.booking_id WHERE b.event_id = ? GROUP BY t.status', [$eventId])->getResultArray();

        return view('admin/etickets', [
            'title'   => 'E-Ticket & Peserta',
            'tickets' => array_map([Present::class, 'ticket'], $rows),
            'pager'   => $model->pager,
            'events'  => $events,
            'event'   => $eventId,
            'counts'  => array_column($counts, 'n', 'status'),
            'status'  => $status,
            'q'       => $search,
        ]);
    }

    public function pdf(int $id): ResponseInterface
    {
        $t = model(ETicketModel::class)->withDetail()->where('e_tickets.id', $id)->first() ?? throw PageNotFoundException::forPageNotFound();
        $this->eventOr404((int) $t['event_id']);

        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="e-ticket-' . $t['ticket_code'] . '.pdf"')
            ->setBody((new TicketService())->pdf([$t]));
    }
}
