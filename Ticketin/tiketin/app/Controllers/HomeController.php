<?php

namespace App\Controllers;

use App\Libraries\Present;
use App\Models\EventCategoryModel;
use App\Models\EventModel;

class HomeController extends BaseController
{
    public function index(): string
    {
        $events = model(EventModel::class);

        $base = static fn () => model(EventModel::class)->withStats()
            ->where('events.status', 'published')->where('events.event_date >=', date('Y-m-d'));

        $featured = $base()->where('events.is_featured', 1)->orderBy('sold', 'DESC')->findAll(3);
        if (count($featured) < 3) {
            $featured = $base()->orderBy('sold', 'DESC')->findAll(3);
        }

        return view('home/index', [
            'title'      => 'Pesan Tiket Konser, Seminar & Festival',
            'categories' => $this->categories(),
            'featured'   => array_map([Present::class, 'event'], $featured),
            'upcoming'   => array_map([Present::class, 'event'], $base()->orderBy('events.event_date', 'ASC')->findAll(8)),
        ]);
    }

    /** Kategori + jumlah acara publik yang akan datang. */
    private function categories(): array
    {
        $rows = model(EventCategoryModel::class)
            ->select("event_categories.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = event_categories.id AND e.status = 'published' AND e.deleted_at IS NULL AND e.event_date >= CURDATE()) AS events")
            ->orderBy('id')->findAll();

        return array_map([Present::class, 'category'], $rows, array_keys($rows));
    }
}
