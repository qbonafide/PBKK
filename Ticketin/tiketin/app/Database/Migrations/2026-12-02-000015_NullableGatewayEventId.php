<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Callback dengan signature tidak valid dicatat tanpa gateway_event_id,
 * sehingga callback palsu tidak bisa memakai event_id milik callback asli.
 */
class NullableGatewayEventId extends Migration
{
    public function up(): void
    {
        $this->forge->modifyColumn('payment_logs', [
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
        ]);
    }

    public function down(): void
    {
        $this->forge->modifyColumn('payment_logs', [
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => false],
        ]);
    }
}
