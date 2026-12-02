<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEvents extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'organizer_id' => ['type' => 'INT', 'unsigned' => true],
            'category_id'  => ['type' => 'INT', 'unsigned' => true],
            'event_name'   => ['type' => 'VARCHAR', 'constraint' => 160],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 180],
            'tagline'      => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'description'  => ['type' => 'TEXT', 'null' => true],
            'poster'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'event_date'   => ['type' => 'DATE'],
            'start_time'   => ['type' => 'TIME'],
            'end_time'     => ['type' => 'TIME', 'null' => true],
            'venue'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'city'         => ['type' => 'VARCHAR', 'constraint' => 80],
            'address'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'       => ['type' => 'ENUM', 'constraint' => ['draft', 'review', 'published', 'archived'], 'default' => 'draft'],
            'is_featured'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['status', 'event_date']);
        $this->forge->addKey('organizer_id');
        $this->forge->addKey('category_id');
        $this->forge->addForeignKey('organizer_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('category_id', 'event_categories', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('events');
    }

    public function down(): void
    {
        $this->forge->dropTable('events', true);
    }
}
