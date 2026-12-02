<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table          = 'ticket_categories';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['event_id', 'ticket_name', 'description', 'price', 'quota', 'reserved_qty', 'sold_qty', 'max_per_order', 'sale_start', 'sale_end', 'status'];

    public function forEvent(int $eventId): array
    {
        return $this->where('event_id', $eventId)->orderBy('price', 'ASC')->findAll();
    }
}
