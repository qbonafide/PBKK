<?php

namespace App\Controllers;

use App\Libraries\Present;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class EventController extends BaseController
{
    public function index(): string
    {
        $num = static fn ($v) => ($v === null || $v === '') ? null : max(0, (int) preg_replace('/\D/', '', (string) $v));

        $f = [
            'q'        => trim((string) $this->request->getGet('q')),
            'kategori' => (string) $this->request->getGet('kategori'),
            'kota'     => (string) $this->request->getGet('kota'),
            'waktu'    => (string) $this->request->getGet('waktu'),
            'min'      => $num($this->request->getGet('min')),
            'max'      => $num($this->request->getGet('max')),
            'gratis'   => (bool) $this->request->getGet('gratis'),
            'sort'     => (string) ($this->request->getGet('sort') ?: 'terdekat'),
        ];

        $cats       = model(EventCategoryModel::class)->orderBy('id')->findAll();
        $categories = array_map([Present::class, 'category'], $cats, array_keys($cats));
        $cities     = array_column(db_connect()->query("SELECT DISTINCT city FROM events WHERE status = 'published' AND deleted_at IS NULL ORDER BY city")->getResultArray(), 'city');

        return view('events/index', [
            'title'         => 'Jelajahi Acara',
            'events'        => array_map([Present::class, 'event'], model(EventModel::class)->searchPublic($f)),
            'categories'    => $categories,
            'categoryNames' => array_column($categories, 'name', 'slug'),
            'cities'        => $cities,
            'f'             => $f,
        ]);
    }

    public function show(string $slug): string
    {
        $row = model(EventModel::class)->findPublicBySlug($slug) ?? throw PageNotFoundException::forPageNotFound();
        $ev  = Present::event($row, model(TicketCategoryModel::class)->forEvent((int) $row['id']));

        $related = model(EventModel::class)->withStats()
            ->where('events.status', 'published')->where('events.event_date >=', date('Y-m-d'))->where('events.id !=', $ev['id'])
            ->orderBy("events.category_id = {$ev['category_id']}", 'DESC', false)->orderBy('events.event_date', 'ASC')
            ->findAll(4);

        return view('events/show', ['title' => $ev['name'], 'ev' => $ev, 'related' => array_map([Present::class, 'event'], $related)]);
    }
}
