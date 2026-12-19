<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEncounterMedicalProcedures extends Migration
{
    public function up()
    {
        // These scoped keys may be absent when earlier migrations have already run.
        $this->ensureUniqueIndex('patients', 'uq_patients_tenant_id', 'tenant_id, id');
        $this->ensureUniqueIndex('patient_encounters', 'uq_encounters_patient_scope', 'tenant_id, id, patient_id');
        $this->ensureUniqueIndex('doctor_profiles', 'uq_doctor_profiles_tenant_id', 'tenant_id, id');
        $this->ensureUniqueIndex('encounter_diagnoses', 'uq_encounter_diagnoses_scope', 'tenant_id, encounter_id, id');
        $this->ensureUniqueIndex('encounter_treatment_plans', 'uq_treatment_plans_scope', 'tenant_id, encounter_id, id');
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'diagnosis_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'treatment_plan_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'procedure_code' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'procedure_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'coding_system' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'procedure_type' => ['type' => 'ENUM', 'constraint' => ['diagnostic', 'therapeutic', 'surgical', 'preventive', 'rehabilitative', 'other'], 'default' => 'other'],
            'procedure_description' => ['type' => 'TEXT', 'null' => true],
            'clinical_indication' => ['type' => 'TEXT', 'null' => true],
            'procedure_findings' => ['type' => 'TEXT', 'null' => true],
            'procedure_outcome' => ['type' => 'TEXT', 'null' => true],
            'complications' => ['type' => 'TEXT', 'null' => true],
            'post_procedure_instructions' => ['type' => 'TEXT', 'null' => true],
            'priority' => ['type' => 'ENUM', 'constraint' => ['routine', 'urgent', 'immediate'], 'default' => 'routine'],
            'status' => ['type' => 'ENUM', 'constraint' => ['planned', 'scheduled', 'in_progress', 'completed', 'cancelled', 'not_performed'], 'default' => 'planned'],
            'scheduled_at' => ['type' => 'DATETIME', 'null' => true],
            'started_at' => ['type' => 'DATETIME', 'null' => true],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'performed_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'assisted_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'cancellation_reason' => ['type' => 'TEXT', 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'encounter_id', 'id'], 'uq_procedure_encounter_scope');
        $this->forge->addKey(['tenant_id', 'encounter_id'], false, false, 'idx_procedure_tenant_encounter');
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_procedure_tenant_patient');
        $this->forge->addKey('diagnosis_id', false, false, 'idx_procedure_diagnosis');
        $this->forge->addKey('treatment_plan_id', false, false, 'idx_procedure_treatment_plan');
        $this->forge->addKey('procedure_code', false, false, 'idx_procedure_code');
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_procedure_status');
        $this->forge->addKey(['tenant_id', 'scheduled_at'], false, false, 'idx_procedure_scheduled');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id'], 'patient_encounters', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_procedure_encounter');
        $this->forge->addForeignKey(['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_procedure_patient');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id', 'patient_id'], 'patient_encounters', ['tenant_id', 'id', 'patient_id'], 'CASCADE', 'RESTRICT', 'fk_procedure_patient_encounter');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id', 'diagnosis_id'], 'encounter_diagnoses', ['tenant_id', 'encounter_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_procedure_diagnosis');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id', 'treatment_plan_id'], 'encounter_treatment_plans', ['tenant_id', 'encounter_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_procedure_treatment_plan');
        $this->forge->addForeignKey(['tenant_id', 'performed_by'], 'doctor_profiles', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_procedure_performer');
        $this->forge->addForeignKey(['tenant_id', 'assisted_by'], 'doctor_profiles', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_procedure_assistant');
        $this->forge->createTable('encounter_medical_procedures', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'procedure_id' => ['type' => 'INT', 'unsigned' => true],
            'revision_number' => ['type' => 'INT', 'unsigned' => true],
            'correction_reason' => ['type' => 'TEXT'],
            'previous_values' => ['type' => 'LONGTEXT'],
            'corrected_values' => ['type' => 'LONGTEXT'],
            'corrected_by' => ['type' => 'INT', 'unsigned' => true],
            'corrected_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'encounter_id', 'procedure_id'], false, false, 'idx_procedure_revision_scope');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id', 'procedure_id'], 'encounter_medical_procedures', ['tenant_id', 'encounter_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_procedure_revision');
        $this->forge->createTable('encounter_medical_procedure_revisions', true);
    }

    public function down()
    {
        if ($this->db->tableExists('encounter_medical_procedure_revisions') && $this->db->table('encounter_medical_procedure_revisions')->countAllResults() > 0) {
            throw new \RuntimeException('Procedure corrections exist; refusing to remove clinical procedure history.');
        }
        if ($this->db->tableExists('encounter_medical_procedures') && $this->db->table('encounter_medical_procedures')->countAllResults() > 0) {
            throw new \RuntimeException('Encounter procedures exist; refusing to remove clinical procedure history.');
        }
        $this->forge->dropTable('encounter_medical_procedure_revisions', true);
        $this->forge->dropTable('encounter_medical_procedures', true);
    }

    private function ensureUniqueIndex(string $table, string $index, string $columns): void
    {
        $found = $this->db->query('SHOW INDEX FROM `' . $table . '` WHERE Key_name = ?', [$index])->getRowArray();
        if (! $found) $this->db->query('ALTER TABLE `' . $table . '` ADD UNIQUE KEY `' . $index . '` (' . $columns . ')');
    }
}
