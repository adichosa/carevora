<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateClinicProfiles extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            // Match tenants.id while retaining compatibility with existing tenant schemas.
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'clinic_name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'clinic_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'email' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'website' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'address' => ['type' => 'TEXT', 'null' => true],
            'city' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'province' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'postal_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'country_code' => ['type' => 'CHAR', 'constraint' => 2, 'default' => 'PH'],
            'logo' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'timezone' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Asia/Manila'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('tenant_id');
        $this->forge->createTable('clinic_profiles', true);
    }

    public function down()
    {
        $this->forge->dropTable('clinic_profiles', true);
    }
}
