<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEncounterTreatmentPlans extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'diagnosis_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'plan_title' => ['type' => 'VARCHAR', 'constraint' => 255],
            'treatment_objective' => ['type' => 'TEXT', 'null' => true],
            'treatment_description' => ['type' => 'TEXT'],
            'patient_instructions' => ['type' => 'TEXT', 'null' => true],
            'expected_outcome' => ['type' => 'TEXT', 'null' => true],
            'treatment_type' => ['type' => 'ENUM', 'constraint' => ['medication', 'procedure', 'therapy', 'lifestyle', 'monitoring', 'referral', 'other'], 'default' => 'other'],
            'priority' => ['type' => 'ENUM', 'constraint' => ['routine', 'urgent', 'immediate'], 'default' => 'routine'],
            'status' => ['type' => 'ENUM', 'constraint' => ['draft', 'active', 'completed', 'discontinued'], 'default' => 'draft'],
            'start_date' => ['type' => 'DATE', 'null' => true],
            'end_date' => ['type' => 'DATE', 'null' => true],
            'completion_notes' => ['type' => 'TEXT', 'null' => true],
            'discontinuation_reason' => ['type' => 'TEXT', 'null' => true],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'completed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'encounter_id', 'id'], 'uq_treatment_plans_scope');
        $this->forge->addKey(['tenant_id', 'encounter_id'], false, false, 'idx_tenant_encounter');
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_tenant_patient');
        $this->forge->addKey('diagnosis_id', false, false, 'idx_diagnosis');
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_status');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id'], 'patient_encounters', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_treatment_plans_encounter');
        $this->forge->addForeignKey(['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_treatment_plans_patient');
        $this->forge->createTable('encounter_treatment_plans', true);
    }

    public function down()
    {
        if ($this->db->tableExists('encounter_treatment_plans') && $this->db->table('encounter_treatment_plans')->countAllResults() > 0) {
            throw new \RuntimeException('Encounter treatment plans exist; refusing to remove clinical treatment history.');
        }
        $this->forge->dropTable('encounter_treatment_plans', true);
    }
}
