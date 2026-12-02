<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEventCategories extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'category_name' => ['type' => 'VARCHAR', 'constraint' => 80],
            'slug'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'icon'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'tag'],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('event_categories');
    }

    public function down(): void
    {
        $this->forge->dropTable('event_categories', true);
    }
}
