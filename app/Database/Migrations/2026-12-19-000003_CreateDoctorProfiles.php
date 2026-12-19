<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDoctorProfiles extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            // Match tenants.id in this application.
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'user_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'specialty_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'doctor_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'middle_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'suffix' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'license_number' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_doctor_profiles_tenant_id');
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('specialty_id');
        $this->forge->addUniqueKey(['tenant_id', 'doctor_code']);
        $this->forge->createTable('doctor_profiles', true);
    }

    public function down()
    {
        $this->forge->dropTable('doctor_profiles', true);
    }
}
