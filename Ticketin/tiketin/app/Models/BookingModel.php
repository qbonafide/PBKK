<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table          = 'bookings';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['booking_code', 'user_id', 'event_id', 'booking_date', 'customer_name', 'customer_email', 'customer_phone', 'attendees', 'subtotal', 'admin_fee', 'discount', 'total_amount', 'status', 'expired_at', 'paid_at'];

    /** Booking + nama acara + metode pembayaran terakhir. */
    public function withEvent(): static
    {
        return $this->select('bookings.*, events.event_name, events.slug AS event_slug, events.poster, events.event_date, events.start_time, events.venue, events.city, events.organizer_id,
                (SELECT p.payment_method FROM payments p WHERE p.booking_id = bookings.id ORDER BY p.id DESC LIMIT 1) AS payment_method')
            ->join('events', 'events.id = bookings.event_id');
    }
}
