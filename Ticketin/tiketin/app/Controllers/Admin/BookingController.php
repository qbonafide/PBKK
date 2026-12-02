<?php

namespace App\Controllers\Admin;

use App\Exceptions\BusinessException;
use App\Libraries\Present;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Services\BookingService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/** Data pemesanan untuk admin/organizer. */
class BookingController extends AdminBaseController
{
    public function index(): string
    {
        $filter  = (string) $this->request->getGet('status');
        $eventId = (int) $this->request->getGet('event');
        $search  = trim((string) $this->request->getGet('q'));

        $q = $this->scope(model(BookingModel::class)->withEvent(), 'bookings.event_id')->orderBy('bookings.id', 'DESC');
        if (in_array($filter, ['pending', 'paid', 'expired', 'cancelled', 'refunded'], true)) {
            $q->where('bookings.status', $filter);
        }
        if ($eventId) {
            $q->where('bookings.event_id', $eventId);
        }
        if ($search !== '') {
            $q->groupStart()->like('bookings.booking_code', $search)->orLike('bookings.customer_name', $search)->orLike('bookings.customer_email', $search)->groupEnd();
        }

        $rows  = $q->paginate(20);
        $items = $rows ? model(BookingItemModel::class)->whereIn('booking_id', array_column($rows, 'id'))->findAll() : [];
        $byB   = [];
        foreach ($items as $it) {
            $byB[$it['booking_id']][] = $it;
        }

        $counts = $this->scope(db_connect()->table('bookings'), 'event_id')->select('status, COUNT(*) n')->groupBy('status')->get()->getResultArray();

        return view('admin/bookings', [
            'title'  => 'Pemesanan',
            'list'   => array_map(static fn ($b) => Present::booking($b, $byB[$b['id']] ?? []), $rows),
            'pager'  => model(BookingModel::class)->pager,
            'counts' => array_column($counts, 'n', 'status'),
            'filter' => $filter,
            'events' => $this->eventOptions(),
            'event'  => $eventId,
            'q'      => $search,
        ]);
    }

    public function cancel(int $id): RedirectResponse
    {
        $this->bookingOr404($id);
        try {
            (new BookingService())->cancel($id, auth_id());
        } catch (BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('toast', 'Booking dibatalkan dan stok dilepas.');
    }

    public function refund(int $id): RedirectResponse
    {
        $this->bookingOr404($id);
        try {
            (new BookingService())->refund($id, auth_id());
        } catch (BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('toast', 'Refund diproses. E-ticket dibatalkan dan stok dikembalikan.');
    }

    private function bookingOr404(int $id): array
    {
        $b = model(BookingModel::class)->find($id) ?? throw PageNotFoundException::forPageNotFound();
        $this->eventOr404((int) $b['event_id']);

        return $b;
    }
}
