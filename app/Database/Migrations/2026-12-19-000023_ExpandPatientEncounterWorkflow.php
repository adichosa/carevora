<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandPatientEncounterWorkflow extends Migration
{
    public function up()
    {
        $this->forge->addColumn('patient_encounters', [
            'encounter_no' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'encounter_type' => ['type' => 'ENUM', 'constraint' => ['consultation', 'follow_up', 'walk_in', 'telemedicine', 'emergency'], 'default' => 'consultation'],
            'chief_complaint' => ['type' => 'TEXT', 'null' => true],
            'disposition' => ['type' => 'ENUM', 'constraint' => ['home', 'admitted', 'referred', 'transferred', 'other'], 'null' => true],
            'follow_up_date' => ['type' => 'DATE', 'null' => true],
        ]);
        $this->db->query("UPDATE patient_encounters SET encounter_no = CONCAT('ENC-LEGACY-', id) WHERE encounter_no IS NULL");
        $this->db->query('ALTER TABLE patient_encounters MODIFY encounter_no VARCHAR(50) NOT NULL');
        $this->db->query('ALTER TABLE patient_encounters MODIFY queue_id INT UNSIGNED NULL');
        $this->forge->addUniqueKey(['tenant_id', 'encounter_no'], 'uq_tenant_encounter_no');
        $this->forge->addUniqueKey(['tenant_id', 'appointment_id'], 'uq_patient_encounters_appointment');
        $this->forge->processIndexes('patient_encounters');

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'measured_at' => ['type' => 'DATETIME'],
            'systolic_bp' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'diastolic_bp' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'heart_rate' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'respiratory_rate' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'temperature' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'temperature_unit' => ['type' => 'ENUM', 'constraint' => ['C', 'F'], 'default' => 'C'],
            'oxygen_saturation' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'height' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'weight' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'bmi' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'pain_score' => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'recorded_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'encounter_id', 'measured_at'], false, false, 'idx_encounter_vitals');
        $this->forge->addKey(['tenant_id', 'patient_id', 'measured_at'], false, false, 'idx_patient_vitals');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id'], 'patient_encounters', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_vitals_encounter');
        $this->forge->addForeignKey(['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_vitals_patient');
        $this->forge->createTable('patient_vital_signs', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'doctor_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'amends_note_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'note_type' => ['type' => 'ENUM', 'constraint' => ['soap', 'history', 'physical_examination', 'progress', 'discharge', 'other'], 'default' => 'soap'],
            'subjective' => ['type' => 'TEXT', 'null' => true],
            'objective' => ['type' => 'TEXT', 'null' => true],
            'assessment' => ['type' => 'TEXT', 'null' => true],
            'plan' => ['type' => 'TEXT', 'null' => true],
            'examination_findings' => ['type' => 'TEXT', 'null' => true],
            'amendment_reason' => ['type' => 'TEXT', 'null' => true],
            'note_status' => ['type' => 'ENUM', 'constraint' => ['draft', 'signed', 'amended'], 'default' => 'draft'],
            'signed_at' => ['type' => 'DATETIME', 'null' => true],
            'signed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_patient_clinical_notes_tenant_id');
        $this->forge->addKey(['tenant_id', 'encounter_id'], false, false, 'idx_encounter_notes');
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_patient_notes');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id'], 'patient_encounters', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_notes_encounter');
        $this->forge->addForeignKey(['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_notes_patient');
        $this->forge->addForeignKey(['tenant_id', 'doctor_id'], 'doctor_profiles', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_notes_doctor');
        $this->forge->addForeignKey(['tenant_id', 'amends_note_id'], 'patient_clinical_notes', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_notes_amended_note');
        $this->forge->createTable('patient_clinical_notes', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'previous_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'new_status' => ['type' => 'VARCHAR', 'constraint' => 30],
            'action_notes' => ['type' => 'TEXT', 'null' => true],
            'performed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'performed_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'encounter_id', 'performed_at'], false, false, 'idx_encounter_logs');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id'], 'patient_encounters', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_encounter_logs_encounter');
        $this->forge->createTable('patient_encounter_logs', true);
    }

    public function down()
    {
        foreach (['patient_encounter_logs', 'patient_clinical_notes', 'patient_vital_signs'] as $table) {
            if ($this->db->tableExists($table) && $this->db->table($table)->countAllResults() > 0) {
                throw new \RuntimeException('Encounter workflow records exist; refusing to remove clinical history.');
            }
        }
        if ($this->db->tableExists('patient_encounters')
            && $this->db->table('patient_encounters')->where('queue_id', null)->countAllResults() > 0) {
            throw new \RuntimeException('Appointment-linked encounters exist; refusing to restore a required queue link.');
        }
        $this->forge->dropTable('patient_encounter_logs', true);
        $this->forge->dropTable('patient_clinical_notes', true);
        $this->forge->dropTable('patient_vital_signs', true);
        $this->forge->dropKey('patient_encounters', 'uq_patient_encounters_appointment');
        $this->forge->dropKey('patient_encounters', 'uq_tenant_encounter_no');
        $this->db->query('ALTER TABLE patient_encounters MODIFY queue_id INT UNSIGNED NOT NULL');
        $this->forge->dropColumn('patient_encounters', ['encounter_no', 'encounter_type', 'chief_complaint', 'disposition', 'follow_up_date']);
    }
}
