<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateClinicHolidays extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            // Match tenants.id in this application.
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'holiday_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'holiday_date' => ['type' => 'DATE'],
            'is_recurring' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'holiday_date']);
        $this->forge->addKey(['tenant_id', 'branch_id']);
        $this->forge->createTable('clinic_holidays', true);
    }

    public function down()
    {
        $this->forge->dropTable('clinic_holidays', true);
    }
}
