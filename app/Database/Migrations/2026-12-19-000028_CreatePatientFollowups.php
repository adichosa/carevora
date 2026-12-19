<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientFollowups extends Migration
{
    public function up()
    {
        $this->ensureUniqueIndex('clinic_branches', 'uq_followup_branches_scope', 'tenant_id, id');
        $this->ensureUniqueIndex('doctor_profiles', 'uq_followup_doctors_scope', 'tenant_id, id');
        $this->ensureUniqueIndex('patients', 'uq_followup_patients_scope', 'tenant_id, id');
        $this->ensureUniqueIndex('patient_encounters', 'uq_followup_encounters_scope', 'tenant_id, id');
        $this->ensureUniqueIndex('patient_encounters', 'uq_followup_encounter_owners', 'tenant_id, id, patient_id, doctor_id, branch_id');
        $this->ensureUniqueIndex('patient_encounters', 'uq_followup_encounter_completion', 'tenant_id, id, patient_id, doctor_id, branch_id, appointment_id');
        $this->ensureUniqueIndex('appointments', 'uq_followup_appointments_scope', 'tenant_id, id');
        $this->ensureUniqueIndex('appointments', 'uq_followup_appointment_owners', 'tenant_id, id, patient_id, doctor_id, branch_id');
        $this->ensureUniqueIndex('encounter_diagnoses', 'uq_followup_diagnoses_scope', 'tenant_id, encounter_id, id');
        $this->ensureUniqueIndex('encounter_treatment_plans', 'uq_followup_plans_scope', 'tenant_id, encounter_id, id');

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'doctor_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'appointment_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'diagnosis_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'treatment_plan_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'followup_no' => ['type' => 'VARCHAR', 'constraint' => 30],
            'followup_type' => ['type' => 'ENUM', 'constraint' => ['routine', 'post_treatment', 'post_procedure', 'lab_review', 'medication_review', 'progress_monitoring', 'other'], 'default' => 'routine'],
            'followup_reason' => ['type' => 'TEXT'],
            'followup_instructions' => ['type' => 'TEXT', 'null' => true],
            'recommended_date' => ['type' => 'DATE'],
            'scheduled_date' => ['type' => 'DATE', 'null' => true],
            'priority' => ['type' => 'ENUM', 'constraint' => ['routine', 'urgent', 'high'], 'default' => 'routine'],
            'status' => ['type' => 'ENUM', 'constraint' => ['pending', 'scheduled', 'completed', 'overdue', 'cancelled', 'missed'], 'default' => 'pending'],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'completed_encounter_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'completion_notes' => ['type' => 'TEXT', 'null' => true],
            'cancelled_at' => ['type' => 'DATETIME', 'null' => true],
            'cancelled_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'cancellation_reason' => ['type' => 'TEXT', 'null' => true],
            'reminder_enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'reminder_days_before' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'created_by' => ['type' => 'INT', 'unsigned' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'followup_no'], 'uq_tenant_followup');
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_followup_tenant_id');
        $this->forge->addUniqueKey(['tenant_id', 'encounter_id', 'id'], 'uq_followup_encounter_scope');
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_followup_tenant_patient');
        $this->forge->addKey(['tenant_id', 'doctor_id'], false, false, 'idx_followup_tenant_doctor');
        $this->forge->addKey(['tenant_id', 'encounter_id'], false, false, 'idx_followup_tenant_encounter');
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_followup_tenant_status');
        $this->forge->addKey(['tenant_id', 'recommended_date'], false, false, 'idx_followup_date');
        $this->forge->addKey('appointment_id', false, false, 'idx_followup_appointment');
        $this->forge->addForeignKey(['tenant_id', 'branch_id'], 'clinic_branches', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_followup_branch');
        $this->forge->addForeignKey(['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_followup_patient');
        $this->forge->addForeignKey(['tenant_id', 'doctor_id'], 'doctor_profiles', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_followup_doctor');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id'], 'patient_encounters', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_followup_encounter');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id', 'patient_id', 'doctor_id', 'branch_id'], 'patient_encounters', ['tenant_id', 'id', 'patient_id', 'doctor_id', 'branch_id'], 'CASCADE', 'RESTRICT', 'fk_followup_encounter_owner');
        $this->forge->addForeignKey(['tenant_id', 'completed_encounter_id'], 'patient_encounters', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_followup_completed_encounter');
        $this->forge->addForeignKey(['tenant_id', 'completed_encounter_id', 'patient_id', 'doctor_id', 'branch_id', 'appointment_id'], 'patient_encounters', ['tenant_id', 'id', 'patient_id', 'doctor_id', 'branch_id', 'appointment_id'], 'CASCADE', 'RESTRICT', 'fk_followup_completion_owner');
        $this->forge->addForeignKey(['tenant_id', 'appointment_id'], 'appointments', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_followup_appointment');
        $this->forge->addForeignKey(['tenant_id', 'appointment_id', 'patient_id', 'doctor_id', 'branch_id'], 'appointments', ['tenant_id', 'id', 'patient_id', 'doctor_id', 'branch_id'], 'CASCADE', 'RESTRICT', 'fk_followup_appointment_owner');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id', 'diagnosis_id'], 'encounter_diagnoses', ['tenant_id', 'encounter_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_followup_diagnosis');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id', 'treatment_plan_id'], 'encounter_treatment_plans', ['tenant_id', 'encounter_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_followup_treatment_plan');
        $this->forge->createTable('patient_followups', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'followup_id' => ['type' => 'INT', 'unsigned' => true],
            'old_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'new_status' => ['type' => 'VARCHAR', 'constraint' => 20],
            'action' => ['type' => 'VARCHAR', 'constraint' => 40],
            'details' => ['type' => 'TEXT', 'null' => true],
            'performed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'performed_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'followup_id', 'performed_at'], false, false, 'idx_followup_audit');
        $this->forge->addForeignKey(['tenant_id', 'followup_id'], 'patient_followups', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_followup_audit');
        $this->forge->createTable('patient_followup_logs', true);
        if ($this->db->tableExists('forms') && ! $this->db->table('forms')->where('form_key', 'patient_followups')->countAllResults()) {
            $this->db->table('forms')->insert(['name' => 'Patient follow-ups', 'form_key' => 'patient_followups', 'scope' => 'tenant', 'menu_group' => 'patient_care', 'is_assignable' => 1]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('patient_followup_logs') && $this->db->table('patient_followup_logs')->countAllResults() > 0) throw new \RuntimeException('Follow-up audit events exist; refusing to remove follow-up history.');
        if ($this->db->tableExists('patient_followups') && $this->db->table('patient_followups')->countAllResults() > 0) throw new \RuntimeException('Follow-ups exist; refusing to remove clinical follow-up history.');
        $this->forge->dropTable('patient_followup_logs', true);
        $this->forge->dropTable('patient_followups', true);
        if ($this->db->tableExists('forms')) $this->db->table('forms')->where('form_key', 'patient_followups')->delete();
    }

    private function ensureUniqueIndex(string $table, string $index, string $columns): void
    {
        $indexes = $this->db->getIndexData($table);
        foreach ($indexes as $existing) if (in_array($existing->type, ['UNIQUE', 'PRIMARY'], true) && $existing->fields === explode(', ', $columns)) return;
        if (isset($indexes[$index])) throw new \RuntimeException("Index {$index} exists but does not uniquely cover the follow-up scope.");
        $this->forge->addUniqueKey(explode(', ', $columns), $index);
        $this->forge->processIndexes($table);
    }
}
