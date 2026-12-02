<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePaymentLogs extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'payment_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 64],
            'payload'          => ['type' => 'TEXT'],
            'signature_valid'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'result'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'processed_at'     => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('gateway_event_id');
        $this->forge->addKey('payment_id');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('payment_logs');
    }

    public function down(): void
    {
        $this->forge->dropTable('payment_logs', true);
    }
}
