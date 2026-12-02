<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'tagline', 'description', 'poster',
        'event_date', 'start_time', 'end_time', 'venue', 'city', 'address', 'status', 'is_featured',
    ];

    /**
     * Acara + kategori + penyelenggara + agregat stok tiket.
     * available = quota − reserved − sold (PRD 8.4)
     */
    public function withStats(): static
    {
        $agg = "(SELECT event_id,
                    MIN(CASE WHEN status = 'active' THEN price END) AS min_price,
                    SUM(quota) AS quota, SUM(sold_qty) AS sold, SUM(reserved_qty) AS reserved,
                    SUM(price * sold_qty) AS revenue
                 FROM ticket_categories WHERE deleted_at IS NULL GROUP BY event_id) t";

        return $this->select('events.*, event_categories.category_name, event_categories.slug AS category_slug, event_categories.icon AS category_icon,
                    users.name AS organizer_name,
                    COALESCE(t.min_price, 0) AS min_price, COALESCE(t.quota, 0) AS quota, COALESCE(t.sold, 0) AS sold,
                    COALESCE(t.reserved, 0) AS reserved, COALESCE(t.quota - t.reserved - t.sold, 0) AS available, COALESCE(t.revenue, 0) AS revenue')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->join($agg, 't.event_id = events.id', 'left', false);
    }

    /** Daftar acara publik dengan filter (FR-016, FR-017). */
    public function searchPublic(array $f): array
    {
        $b = $this->withStats()->where('events.status', 'published')->where('events.event_date >=', date('Y-m-d'));

        if ($f['q'] !== '') {
            $b->groupStart()
                ->like('events.event_name', $f['q'])
                ->orLike('events.city', $f['q'])
                ->orLike('events.venue', $f['q'])
                ->orLike('users.name', $f['q'])
                ->orLike('event_categories.category_name', $f['q'])
                ->groupEnd();
        }
        if ($f['kategori'] !== '') {
            $b->where('event_categories.slug', $f['kategori']);
        }
        if ($f['kota'] !== '') {
            $b->where('events.city', $f['kota']);
        }
        if ($f['gratis']) {
            $b->where('COALESCE(t.min_price, 0) =', 0, false);
        } else {
            if ($f['min'] !== null) {
                $b->where('COALESCE(t.min_price, 0) >=', $f['min'], false);
            }
            if ($f['max'] !== null) {
                $b->where('COALESCE(t.min_price, 0) <=', $f['max'], false);
            }
        }
        $until = match ($f['waktu']) {
            'minggu' => date('Y-m-d', strtotime('sunday this week')),
            'bulan'  => date('Y-m-t'),
            '3bulan' => date('Y-m-d', strtotime('+3 months')),
            default  => null,
        };
        if ($until) {
            $b->where('events.event_date <=', $until);
        }

        match ($f['sort']) {
            'termurah' => $b->orderBy('min_price', 'ASC'),
            'termahal' => $b->orderBy('min_price', 'DESC'),
            'populer'  => $b->orderBy('sold', 'DESC'),
            default    => $b->orderBy('events.event_date', 'ASC'),
        };

        return $b->findAll();
    }

    public function findPublicBySlug(string $slug): ?array
    {
        return $this->withStats()->where('events.slug', $slug)->where('events.status', 'published')->first();
    }

    /** Buat slug unik dari nama acara. */
    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = url_title($name, '-', true) ?: 'acara';
        $slug = $base;
        for ($i = 2; ; $i++) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if (! $q->countAllResults()) {
                return $slug;
            }
            $slug = $base . '-' . $i;
        }
    }
}
