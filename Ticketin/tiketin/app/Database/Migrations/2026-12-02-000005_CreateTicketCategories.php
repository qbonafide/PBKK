<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTicketCategories extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'event_id'      => ['type' => 'INT', 'unsigned' => true],
            'ticket_name'   => ['type' => 'VARCHAR', 'constraint' => 80],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'price'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'quota'         => ['type' => 'INT', 'unsigned' => true],
            'reserved_qty'  => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'sold_qty'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'max_per_order' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 5],
            'sale_start'    => ['type' => 'DATETIME', 'null' => true],
            'sale_end'      => ['type' => 'DATETIME', 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('event_id');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('ticket_categories');
    }

    public function down(): void
    {
        $this->forge->dropTable('ticket_categories', true);
    }
}
