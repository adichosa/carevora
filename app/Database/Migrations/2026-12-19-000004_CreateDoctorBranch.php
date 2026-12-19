<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDoctorBranch extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            // Match tenants.id in this application.
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'doctor_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'doctor_id', 'branch_id']);
        $this->forge->addKey(['tenant_id', 'branch_id']);
        $this->forge->addKey(['tenant_id', 'doctor_id']);
        $this->forge->createTable('doctor_branch', true);
    }

    public function down()
    {
        $this->forge->dropTable('doctor_branch', true);
    }
}
