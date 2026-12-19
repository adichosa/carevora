<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEncounterDiagnoses extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'diagnosis_code' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'coding_system' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'ICD-10'],
            'diagnosis_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'diagnosis_type' => ['type' => 'ENUM', 'constraint' => ['primary', 'secondary'], 'default' => 'secondary'],
            'diagnosis_status' => ['type' => 'ENUM', 'constraint' => ['provisional', 'confirmed', 'differential'], 'default' => 'provisional'],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'recorded_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'encounter_id', 'id'], 'uq_encounter_diagnoses_scope');
        $this->forge->addKey(['tenant_id', 'encounter_id', 'diagnosis_type'], false, false, 'idx_encounter_diagnoses_type');
        $this->forge->addKey(['tenant_id', 'diagnosis_code'], false, false, 'idx_encounter_diagnoses_code');
        $this->forge->addKey(['tenant_id', 'diagnosis_status'], false, false, 'idx_encounter_diagnoses_status');
        $this->forge->addForeignKey(
            ['tenant_id', 'encounter_id'], 'patient_encounters', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_encounter_diagnoses_encounter'
        );
        $this->forge->createTable('encounter_diagnoses', true);
    }

    public function down()
    {
        if ($this->db->tableExists('encounter_diagnoses') && $this->db->table('encounter_diagnoses')->countAllResults() > 0) {
            throw new \RuntimeException('Encounter diagnoses exist; refusing to remove clinical diagnosis history.');
        }
        $this->forge->dropTable('encounter_diagnoses', true);
    }
}
