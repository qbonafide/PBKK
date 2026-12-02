<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBookingItems extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_id'         => ['type' => 'INT', 'unsigned' => true],
            'ticket_category_id' => ['type' => 'INT', 'unsigned' => true],
            'ticket_name'        => ['type' => 'VARCHAR', 'constraint' => 80, 'comment' => 'snapshot nama tiket saat transaksi'],
            'quantity'           => ['type' => 'SMALLINT', 'unsigned' => true],
            'unit_price'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'comment' => 'snapshot harga saat transaksi'],
            'subtotal'           => ['type' => 'DECIMAL', 'constraint' => '12,2'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('booking_id');
        $this->forge->addKey('ticket_category_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('ticket_category_id', 'ticket_categories', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('booking_items');
    }

    public function down(): void
    {
        $this->forge->dropTable('booking_items', true);
    }
}
