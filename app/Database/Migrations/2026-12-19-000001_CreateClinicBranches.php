<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateClinicBranches extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            // tenants.id is INT UNSIGNED in this application.
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'branch_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'email' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'address' => ['type' => 'TEXT', 'null' => true],
            'city' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'province' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'postal_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'timezone' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Asia/Manila'],
            'is_main' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'branch_code']);
        $this->forge->addUniqueKey(['tenant_id', 'id']);
        $this->forge->createTable('clinic_branches', true);
    }

    public function down()
    {
        $this->forge->dropTable('clinic_branches', true);
    }
}
