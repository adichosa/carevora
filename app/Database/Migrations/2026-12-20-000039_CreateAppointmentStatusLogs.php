<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAppointmentStatusLogs extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'appointment_id' => ['type' => 'INT', 'unsigned' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 50],
            'old_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'new_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'actor_type' => ['type' => 'ENUM', 'constraint' => ['patient', 'staff', 'system']],
            'actor_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'details' => ['type' => 'TEXT', 'null' => true],
            'occurred_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'appointment_id', 'occurred_at'], false, false, 'idx_appointment_status_log');
        $this->forge->addKey(['tenant_id', 'actor_type', 'actor_id'], false, false, 'idx_appointment_status_actor');
        $this->forge->createTable('appointment_status_logs', true);
    }

    public function down()
    {
        $this->forge->dropTable('appointment_status_logs', true);
    }
}
