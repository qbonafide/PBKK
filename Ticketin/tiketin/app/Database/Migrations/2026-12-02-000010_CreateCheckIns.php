<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCheckIns extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'e_ticket_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'NULL jika kode tidak dikenali'],
            'event_id'     => ['type' => 'INT', 'unsigned' => true],
            'officer_id'   => ['type' => 'INT', 'unsigned' => true],
            'scanned_code' => ['type' => 'VARCHAR', 'constraint' => 64],
            'checkin_time' => ['type' => 'DATETIME'],
            'status'       => ['type' => 'ENUM', 'constraint' => ['success', 'used', 'invalid']],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['event_id', 'checkin_time']);
        $this->forge->addKey('e_ticket_id');
        $this->forge->addForeignKey('e_ticket_id', 'e_tickets', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('check_ins');
    }

    public function down(): void
    {
        $this->forge->dropTable('check_ins', true);
    }
}
