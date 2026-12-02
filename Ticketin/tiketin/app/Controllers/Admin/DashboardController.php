<?php

namespace App\Controllers\Admin;

use App\Libraries\Present;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\CheckInModel;
use App\Models\EventModel;

/** Dashboard statistik (FR-068, PRD 9.4) — isi berbeda per role. */
class DashboardController extends AdminBaseController
{
    public function index(): string
    {
        $db   = db_connect();
        $role = auth_role();

        if ($role === 'officer') {
            return view('admin/dashboard', ['title' => 'Dashboard'] + $this->officerData());
        }

        $events = array_map([Present::class, 'event'], $this->scope(model(EventModel::class)->withStats())->findAll());
        $ids    = array_column($events, 'id') ?: [0];

        // Pendapatan & tiket 30 hari terakhir (booking lunas)
        $from   = date('Y-m-d', strtotime('-29 days'));
        $daily  = $db->table('bookings b')->select('DATE(b.paid_at) d, SUM(b.subtotal) rev, SUM((SELECT SUM(quantity) FROM booking_items i WHERE i.booking_id = b.id)) qty')
            ->where('b.status', 'paid')->where('b.paid_at >=', $from)->whereIn('b.event_id', $ids)->groupBy('DATE(b.paid_at)')->get()->getResultArray();
        $daily  = array_column($daily, null, 'd');
        $labels = $rev = $qty = [];
        for ($i = 29; $i >= 0; $i--) {
            $d        = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = tgl($d, 'dm');
            $rev[]    = (float) ($daily[$d]['rev'] ?? 0);
            $qty[]    = (int) ($daily[$d]['qty'] ?? 0);
        }

        $sumPaid = static fn (string $from, string $to) => $db->table('bookings')->select('COALESCE(SUM(subtotal),0) rev, COUNT(*) n')
            ->where('status', 'paid')->where('paid_at >=', $from)->where('paid_at <', $to)->whereIn('event_id', $ids)->get()->getRowArray();
        $now  = $sumPaid(date('Y-m-d', strtotime('-29 days')), date('Y-m-d', strtotime('+1 day')));
        $prev = $sumPaid(date('Y-m-d', strtotime('-59 days')), date('Y-m-d', strtotime('-29 days')));
        $qtyNow  = array_sum($qty);
        $qtyPrev = (int) $db->query('SELECT COALESCE(SUM(i.quantity),0) n FROM booking_items i JOIN bookings b ON b.id = i.booking_id WHERE b.status = ? AND b.paid_at >= ? AND b.paid_at < ? AND b.event_id IN ?',
            ['paid', date('Y-m-d', strtotime('-59 days')), date('Y-m-d', strtotime('-29 days')), $ids])->getRow()->n;
        $delta = static fn ($a, $b) => $b > 0 ? round(($a - $b) / $b * 100, 1) : null;

        $sold      = array_sum(array_column($events, 'sold'));
        $published = count(array_filter($events, static fn ($e) => $e['status'] === 'published' && $e['date'] >= date('Y-m-d')));
        $review    = count(array_filter($events, static fn ($e) => in_array($e['status'], ['review', 'draft'], true)));

        $kpis = $role === 'organizer' ? [
            ['label' => 'Acara dikelola', 'value' => count($events), 'icon' => 'calendar-days', 'delta' => null, 'note' => $published . ' sedang dijual'],
            ['label' => 'Tiket terjual', 'value' => number_format($sold, 0, ',', '.'), 'icon' => 'ticket', 'delta' => $delta($qtyNow, $qtyPrev), 'note' => 'vs 30 hari sebelumnya'],
            ['label' => 'Tiket tersedia', 'value' => number_format(array_sum(array_column($events, 'available')), 0, ',', '.'), 'icon' => 'package', 'delta' => null, 'note' => 'dari ' . number_format(array_sum(array_column($events, 'quota')), 0, ',', '.') . ' kuota'],
            ['label' => 'Pendapatan 30 hari', 'value' => rupiah_short((float) $now['rev']), 'icon' => 'wallet', 'delta' => $delta((float) $now['rev'], (float) $prev['rev']), 'note' => 'vs 30 hari sebelumnya'],
        ] : [
            ['label' => 'Pendapatan 30 hari', 'value' => rupiah_short((float) $now['rev']), 'icon' => 'wallet', 'delta' => $delta((float) $now['rev'], (float) $prev['rev']), 'note' => 'vs 30 hari sebelumnya'],
            ['label' => 'Tiket terjual', 'value' => number_format($sold, 0, ',', '.'), 'icon' => 'ticket', 'delta' => $delta($qtyNow, $qtyPrev), 'note' => '30 hari: ' . number_format($qtyNow, 0, ',', '.')],
            ['label' => 'Transaksi lunas (30 hari)', 'value' => number_format((int) $now['n'], 0, ',', '.'), 'icon' => 'receipt-text', 'delta' => $delta((int) $now['n'], (int) $prev['n']), 'note' => 'vs 30 hari sebelumnya'],
            ['label' => 'Acara aktif', 'value' => $published, 'icon' => 'calendar-days', 'delta' => null, 'note' => $review . ' draf / menunggu review'],
        ];

        $byCategory = $db->query('SELECT c.category_name name, c.icon, COALESCE(SUM(t.sold_qty),0) sold FROM event_categories c
                JOIN events e ON e.category_id = c.id AND e.deleted_at IS NULL JOIN ticket_categories t ON t.event_id = e.id AND t.deleted_at IS NULL
                WHERE e.id IN ? GROUP BY c.id HAVING sold > 0 ORDER BY sold DESC', [$ids])->getResultArray();

        $recent = [];
        foreach (model(BookingModel::class)->withEvent()->whereIn('bookings.event_id', $ids)->orderBy('bookings.id', 'DESC')->findAll(6) as $b) {
            $recent[] = Present::booking($b, model(BookingItemModel::class)->where('booking_id', $b['id'])->findAll());
        }

        $top = $events;
        usort($top, static fn ($a, $b) => $b['sold'] <=> $a['sold']);

        $today = $db->query("SELECT
                (SELECT COUNT(*) FROM e_tickets t JOIN booking_items i ON i.id = t.booking_item_id JOIN bookings b ON b.id = i.booking_id JOIN events e ON e.id = b.event_id WHERE e.event_date = CURDATE() AND b.status = 'paid' AND t.status != 'cancelled' AND e.id IN ?) total,
                (SELECT COUNT(*) FROM e_tickets t JOIN booking_items i ON i.id = t.booking_item_id JOIN bookings b ON b.id = i.booking_id JOIN events e ON e.id = b.event_id WHERE e.event_date = CURDATE() AND t.status = 'used' AND e.id IN ?) used",
            [$ids, $ids])->getRowArray();

        return view('admin/dashboard', [
            'title'      => 'Dashboard',
            'kpis'       => $kpis,
            'chart'      => ['labels' => $labels, 'revenue' => $rev, 'qty' => $qty],
            'byCategory' => $byCategory,
            'bookings'   => $recent,
            'topEvents'  => array_slice(array_values(array_filter($top, static fn ($e) => $e['quota'] > 0)), 0, 5),
            'today'      => $today,
        ]);
    }

    private function officerData(): array
    {
        $ids      = $this->scopedEventIds() ?: [0];
        $assigned = array_map([Present::class, 'event'], model(EventModel::class)->withStats()->whereIn('events.id', $ids)
            ->where('events.event_date >=', date('Y-m-d'))->orderBy('events.event_date')->findAll());

        foreach ($assigned as &$e) {
            $e['checked_in'] = (int) db_connect()->query("SELECT COUNT(*) n FROM e_tickets t JOIN booking_items i ON i.id = t.booking_item_id JOIN bookings b ON b.id = i.booking_id WHERE b.event_id = ? AND t.status = 'used'", [$e['id']])->getRow()->n;
        }

        return [
            'assigned' => $assigned,
            'checkins' => CheckinController::history($ids, 8),
        ];
    }
}
