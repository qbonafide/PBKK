<?php

namespace App\Libraries;

use App\Services\PaymentService;

/**
 * Mengubah baris database menjadi struktur array yang dipakai view.
 * Dengan begitu view tidak bergantung langsung pada nama kolom tabel.
 */
class Present
{
    public const ROLES = [
        'admin'     => ['label' => 'Super Admin', 'badge' => 'badge-dark'],
        'organizer' => ['label' => 'Event Organizer', 'badge' => 'badge-sand'],
        'officer'   => ['label' => 'Ticket Officer', 'badge' => 'badge-blue'],
        'customer'  => ['label' => 'Customer', 'badge' => 'badge-gray'],
    ];

    public const CATEGORY_TINTS = [
        'bg-brand-50 text-brand-600', 'bg-sand-100 text-sand-700', 'bg-stone-100 text-stone-700',
        'bg-amber-50 text-amber-700', 'bg-emerald-50 text-emerald-700', 'bg-teal-50 text-teal-700',
    ];

    public static function event(array $r, ?array $tiers = null): array
    {
        $e = [
            'id'            => (int) $r['id'],
            'slug'          => $r['slug'],
            'name'          => $r['event_name'],
            'category'      => $r['category_slug'] ?? '',
            'category_id'   => (int) $r['category_id'],
            'category_name' => $r['category_name'] ?? '',
            'image'         => $r['poster'] ?: '',
            'date'          => $r['event_date'],
            'start'         => substr((string) $r['start_time'], 0, 5),
            'end'           => substr((string) $r['end_time'], 0, 5),
            'venue'         => $r['venue'],
            'city'          => $r['city'],
            'address'       => (string) $r['address'],
            'organizer'     => $r['organizer_name'] ?? '',
            'organizer_id'  => (int) $r['organizer_id'],
            'status'        => $r['status'],
            'featured'      => (bool) $r['is_featured'],
            'tagline'       => (string) $r['tagline'],
            'description'   => (string) $r['description'],
            'min_price'     => (float) ($r['min_price'] ?? 0),
            'quota'         => (int) ($r['quota'] ?? 0),
            'sold'          => (int) ($r['sold'] ?? 0),
            'available'     => (int) ($r['available'] ?? 0),
            'revenue'       => (float) ($r['revenue'] ?? 0),
        ];
        if ($tiers !== null) {
            $e['tiers'] = array_map([self::class, 'tier'], $tiers);
        }

        return $e;
    }

    public static function tier(array $t): array
    {
        return [
            'id'         => (int) $t['id'],
            'name'       => $t['ticket_name'],
            'desc'       => (string) $t['description'],
            'price'      => (float) $t['price'],
            'quota'      => (int) $t['quota'],
            'sold'       => (int) $t['sold_qty'],
            'reserved'   => (int) $t['reserved_qty'],
            'max'        => (int) $t['max_per_order'],
            'sale_start' => $t['sale_start'] ? substr($t['sale_start'], 0, 10) : '',
            'sale_end'   => $t['sale_end'] ? substr($t['sale_end'], 0, 10) : '',
            'sale_end_at' => $t['sale_end'],
            'sale_start_at' => $t['sale_start'],
            'status'     => $t['status'],
        ];
    }

    /** Apakah kategori tiket sedang bisa dibeli. */
    public static function tierOpen(array $t): bool
    {
        $now = date('Y-m-d H:i:s');

        return $t['status'] === 'active'
            && (! $t['sale_start_at'] || $t['sale_start_at'] <= $now)
            && (! $t['sale_end_at'] || $t['sale_end_at'] >= $now);
    }

    public static function booking(array $b, array $items = []): array
    {
        return [
            'id'          => (int) $b['id'],
            'code'        => $b['booking_code'],
            'event_id'    => (int) $b['event_id'],
            'user'        => $b['customer_name'],
            'email'       => $b['customer_email'],
            'phone'       => $b['customer_phone'],
            'items'       => array_map(static fn ($i) => ['tier' => $i['ticket_name'], 'qty' => (int) $i['quantity'], 'price' => (float) $i['unit_price']], $items),
            'subtotal'    => (float) $b['subtotal'],
            'admin_fee'   => (float) $b['admin_fee'],
            'total'       => (float) $b['total_amount'],
            'status'      => $b['status'],
            'method_id'   => $b['payment_method'] ?? null,
            'method'      => PaymentService::methodName($b['payment_method'] ?? ''),
            'created'     => $b['created_at'],
            'expired_at'  => $b['expired_at'],
            'paid_at'     => $b['paid_at'],
            'event'       => isset($b['event_name']) ? [
                'name' => $b['event_name'], 'slug' => $b['event_slug'], 'image' => $b['poster'], 'date' => $b['event_date'],
                'start' => substr((string) $b['start_time'], 0, 5), 'venue' => $b['venue'], 'city' => $b['city'],
            ] : null,
        ];
    }

    public static function ticket(array $t): array
    {
        return [
            'id'       => (int) $t['id'],
            'code'     => $t['ticket_code'],
            'booking'  => $t['booking_code'],
            'event_id' => (int) $t['event_id'],
            'tier'     => $t['tier'],
            'attendee' => $t['attendee_name'],
            'email'    => $t['attendee_email'],
            'status'   => $t['status'],
            'issued'   => $t['issued_at'],
            'token'    => $t['qr_token'],
            'checkin'  => $t['used_at'],
            'date'     => $t['event_date'],
            'event'    => [
                'id' => (int) $t['event_id'], 'name' => $t['event_name'], 'slug' => $t['event_slug'], 'image' => $t['poster'], 'date' => $t['event_date'],
                'start' => substr((string) $t['start_time'], 0, 5), 'end' => substr((string) $t['end_time'], 0, 5),
                'venue' => $t['venue'], 'address' => $t['address'], 'city' => $t['city'], 'category_name' => $t['category_name'],
            ],
        ];
    }

    public static function user(array $u): array
    {
        return [
            'id'     => (int) $u['id'],
            'name'   => $u['name'],
            'email'  => $u['email'],
            'phone'  => (string) $u['phone'],
            'role'   => $u['role_name'],
            'status' => $u['status'],
            'joined' => $u['created_at'],
            'last'   => $u['last_login_at'] ? time_ago($u['last_login_at']) : 'Belum pernah',
        ];
    }

    public static function category(array $c, int $i = 0): array
    {
        return [
            'id'          => (int) $c['id'],
            'slug'        => $c['slug'],
            'name'        => $c['category_name'],
            'icon'        => $c['icon'] ?: 'tag',
            'description' => (string) $c['description'],
            'events'      => (int) ($c['events'] ?? 0),
            'tint'        => self::CATEGORY_TINTS[$i % count(self::CATEGORY_TINTS)],
        ];
    }

    /** Daftar metode pembayaran dalam bentuk [grup => list] untuk view checkout. */
    public static function paymentMethods(): array
    {
        $out = [];
        foreach (PaymentService::METHODS as $group => $list) {
            foreach ($list as $id => $m) {
                $out[$group][] = $m + ['id' => $id];
            }
        }

        return $out;
    }
}
