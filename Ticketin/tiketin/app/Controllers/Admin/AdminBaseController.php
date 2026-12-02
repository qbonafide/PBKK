<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Present;
use App\Models\EventModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Dasar controller management portal.
 * Menerapkan otorisasi berbasis kepemilikan data (PRD bagian 3):
 *  - admin     → semua acara
 *  - organizer → acara miliknya (events.organizer_id)
 *  - officer   → acara yang ditugaskan (event_officers)
 */
abstract class AdminBaseController extends BaseController
{
    /** @return list<int>|null null = tanpa batasan (admin) */
    protected function scopedEventIds(): ?array
    {
        $role = auth_role();
        if ($role === 'admin') {
            return null;
        }
        $db = db_connect();
        if ($role === 'organizer') {
            return array_map('intval', array_column($db->table('events')->select('id')->where('organizer_id', auth_id())->where('deleted_at', null)->get()->getResultArray(), 'id'));
        }

        return array_map('intval', array_column($db->table('event_officers')->select('event_id')->where('officer_id', auth_id())->get()->getResultArray(), 'event_id'));
    }

    /** Terapkan batasan acara ke query builder. */
    protected function scope($builder, string $column = 'events.id')
    {
        $ids = $this->scopedEventIds();
        if ($ids !== null) {
            $ids ? $builder->whereIn($column, $ids) : $builder->where('1 = 0', null, false);
        }

        return $builder;
    }

    /** Ambil acara + cek akses; 404 jika bukan miliknya. */
    protected function eventOr404(int $id): array
    {
        $ids = $this->scopedEventIds();
        if ($ids !== null && ! in_array($id, $ids, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return model(EventModel::class)->withStats()->where('events.id', $id)->first() ?? throw PageNotFoundException::forPageNotFound();
    }

    /** Daftar acara yang terlihat (untuk dropdown filter). */
    protected function eventOptions(): array
    {
        $q = model(EventModel::class)->withStats()->orderBy('events.event_date', 'DESC');

        return array_map([Present::class, 'event'], $this->scope($q)->findAll());
    }
}
