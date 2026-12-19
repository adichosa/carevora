<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientMedicalHistory extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            // patients.id is BIGINT UNSIGNED in the existing patient schema.
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'history_type' => [
                'type' => 'ENUM',
                'constraint' => ['medical_condition', 'surgical_history', 'hospitalization', 'family_history', 'chronic_condition', 'other'],
                'default' => 'other',
            ],
            'condition_name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'description' => ['type' => 'TEXT', 'null' => true],
            'diagnosed_date' => ['type' => 'DATE', 'null' => true],
            'resolved_date' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'resolved', 'ongoing', 'unknown'], 'default' => 'unknown'],
            'treatment' => ['type' => 'TEXT', 'null' => true],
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
        $this->forge->addKey('history_type', false, false, 'idx_history_type');
        $this->forge->addKey('condition_name', false, false, 'idx_condition_name');
        $this->forge->addForeignKey(
            ['tenant_id', 'patient_id'],
            'patients',
            ['tenant_id', 'id'],
            'CASCADE',
            'CASCADE',
            'fk_patient_medical_history_patient'
        );
        $this->forge->createTable('patient_medical_history', true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_medical_history', true);
    }
}
