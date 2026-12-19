<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientEncounters extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'queue_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'appointment_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'doctor_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'encounter_date' => ['type' => 'DATE'],
            'status' => ['type' => 'ENUM', 'constraint' => ['in_progress', 'completed', 'cancelled'], 'default' => 'in_progress'],
            'started_at' => ['type' => 'DATETIME'],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_patient_encounters_tenant_id');
        $this->forge->addUniqueKey(['tenant_id', 'queue_id'], 'uq_patient_encounters_queue');
        $this->forge->addKey(['tenant_id', 'patient_id', 'encounter_date'], false, false, 'idx_patient_encounters_patient');
        $this->forge->addKey(['tenant_id', 'doctor_id', 'encounter_date'], false, false, 'idx_patient_encounters_doctor');
        $this->forge->addForeignKey(
            ['tenant_id', 'queue_id'], 'patient_queues', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_encounters_queue'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'branch_id'], 'clinic_branches', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_encounters_branch'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_encounters_patient'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'appointment_id'], 'appointments', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_encounters_appointment'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'doctor_id'], 'doctor_profiles', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_encounters_doctor'
        );
        $this->forge->createTable('patient_encounters', true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_encounters', true);
    }
}
