<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateClinicSchedules extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            // Match tenants.id in this application.
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'day_of_week' => ['type' => 'TINYINT', 'unsigned' => true],
            'opening_time' => ['type' => 'TIME', 'null' => true],
            'closing_time' => ['type' => 'TIME', 'null' => true],
            'is_closed' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'branch_id', 'day_of_week']);
        $this->forge->addKey(['tenant_id', 'branch_id']);
        $this->forge->createTable('clinic_schedules', true);
    }

    public function down()
    {
        $this->forge->dropTable('clinic_schedules', true);
    }
}
