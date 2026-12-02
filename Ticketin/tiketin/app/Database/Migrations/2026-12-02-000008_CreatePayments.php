<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePayments extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_id'        => ['type' => 'INT', 'unsigned' => true],
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 40],
            'payment_method'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'va_number'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'amount'            => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'payment_status'    => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'failed', 'expired', 'refunded'], 'default' => 'pending'],
            'paid_at'           => ['type' => 'DATETIME', 'null' => true],
            'verified_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'diisi jika verifikasi manual oleh admin'],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('payment_reference');
        $this->forge->addKey('booking_id');
        $this->forge->addKey('payment_status');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('payments');
    }

    public function down(): void
    {
        $this->forge->dropTable('payments', true);
    }
}
