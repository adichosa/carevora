<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateClinicServices extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            // Match tenants.id in this application.
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'service_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'service_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'description' => ['type' => 'TEXT', 'null' => true],
            'default_fee' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'duration_minutes' => ['type' => 'INT', 'unsigned' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'service_code']);
        $this->forge->addKey(['tenant_id', 'status']);
        $this->forge->createTable('clinic_services', true);
    }

    public function down()
    {
        $this->forge->dropTable('clinic_services', true);
    }
}
