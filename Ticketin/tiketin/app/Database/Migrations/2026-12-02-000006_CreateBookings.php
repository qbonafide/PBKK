<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBookings extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_code'   => ['type' => 'VARCHAR', 'constraint' => 20],
            'user_id'        => ['type' => 'INT', 'unsigned' => true],
            'event_id'       => ['type' => 'INT', 'unsigned' => true],
            'booking_date'   => ['type' => 'DATETIME'],
            'customer_name'  => ['type' => 'VARCHAR', 'constraint' => 120],
            'customer_email' => ['type' => 'VARCHAR', 'constraint' => 150],
            'customer_phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'attendees'      => ['type' => 'JSON', 'null' => true],
            'subtotal'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'admin_fee'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'discount'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_amount'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'status'         => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'expired', 'cancelled', 'refunded'], 'default' => 'pending'],
            'expired_at'     => ['type' => 'DATETIME', 'null' => true],
            'paid_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('booking_code');
        $this->forge->addKey('user_id');
        $this->forge->addKey('event_id');
        $this->forge->addKey(['status', 'expired_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('bookings');
    }

    public function down(): void
    {
        $this->forge->dropTable('bookings', true);
    }
}
