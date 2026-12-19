<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatients extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            // Match tenants.id in this application.
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'patient_no' => ['type' => 'VARCHAR', 'constraint' => 30],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'middle_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'suffix' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'birth_date' => ['type' => 'DATE', 'null' => true],
            'sex' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'civil_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'nationality' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'address' => ['type' => 'TEXT', 'null' => true],
            'barangay' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'city' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'province' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'postal_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'blood_type' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_patients_tenant_id');
        $this->forge->addUniqueKey(['tenant_id', 'patient_no'], 'uq_patient_no');
        $this->forge->addKey(['tenant_id', 'last_name', 'first_name']);
        $this->forge->addKey(['tenant_id', 'email']);
        $this->forge->createTable('patients', true);

        $this->forge->addField([
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'current_number' => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addKey('tenant_id', true);
        $this->forge->createTable('patient_sequences', true);
    }

    public function down()
    {
        $this->forge->dropTable('patients', true);
        $this->forge->dropTable('patient_sequences', true);
    }
}
