<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientMedications extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            // patients.id and doctor_profiles.id are BIGINT UNSIGNED.
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'medication_name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'generic_name' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'medication_type' => ['type' => 'ENUM', 'constraint' => ['prescription', 'otc', 'supplement', 'herbal', 'other'], 'default' => 'prescription'],
            'dosage' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'route' => ['type' => 'ENUM', 'constraint' => ['oral', 'topical', 'injection', 'inhalation', 'ophthalmic', 'otic', 'rectal', 'other'], 'default' => 'oral', 'null' => true],
            'frequency' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'instructions' => ['type' => 'TEXT', 'null' => true],
            'start_date' => ['type' => 'DATE', 'null' => true],
            'end_date' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'completed', 'discontinued', 'on_hold'], 'default' => 'active'],
            'prescribing_doctor_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'prescribed_by' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'pharmacy' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'recorded_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_tenant_patient');
        $this->forge->addKey('medication_name', false, false, 'idx_medication_name');
        $this->forge->addKey('status', false, false, 'idx_medication_status');
        $this->forge->addKey('start_date', false, false, 'idx_start_date');
        $this->forge->addKey(['tenant_id', 'prescribing_doctor_id']);
        $this->forge->addForeignKey(
            ['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'],
            'CASCADE', 'CASCADE', 'fk_patient_medications_patient'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'prescribing_doctor_id'], 'doctor_profiles', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_medications_doctor'
        );
        $this->forge->createTable('patient_medications', true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_medications', true);
    }
}
