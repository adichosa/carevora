<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientContacts extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            // patients.id is BIGINT UNSIGNED in the existing patient schema.
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'relationship' => ['type' => 'VARCHAR', 'constraint' => 50],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 30],
            'alternate_number' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'address' => ['type' => 'TEXT', 'null' => true],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_emergency' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_guardian' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_tenant_patient');
        $this->forge->addKey(['tenant_id', 'patient_id', 'deleted_at']);
        $this->forge->addForeignKey(
            ['tenant_id', 'patient_id'],
            'patients',
            ['tenant_id', 'id'],
            'CASCADE',
            'CASCADE',
            'fk_patient_contacts_patient'
        );
        $this->forge->createTable('patient_contacts', true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_contacts', true);
    }
}
