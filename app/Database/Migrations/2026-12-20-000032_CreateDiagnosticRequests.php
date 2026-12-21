<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDiagnosticRequests extends Migration
{
    public function up()
    {
        $this->ensureUniqueIndex('patients', 'uq_diagnostic_request_patients_scope', ['tenant_id', 'id']);
        $this->ensureUniqueIndex('patient_encounters', 'uq_diagnostic_request_encounters_scope', ['tenant_id', 'id']);
        $this->ensureUniqueIndex('doctor_profiles', 'uq_diagnostic_request_doctors_scope', ['tenant_id', 'id']);
        $this->ensureUniqueIndex('clinic_branches', 'uq_diagnostic_request_branches_scope', ['tenant_id', 'id']);
        $this->ensureUniqueIndex('patient_encounters', 'uq_diagnostic_request_encounter_owner', ['tenant_id', 'id', 'patient_id', 'doctor_id', 'branch_id']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'doctor_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'request_no' => ['type' => 'VARCHAR', 'constraint' => 40],
            'request_date' => ['type' => 'DATETIME'],
            'priority' => ['type' => 'ENUM', 'constraint' => ['routine', 'urgent', 'stat'], 'default' => 'routine'],
            'clinical_indication' => ['type' => 'TEXT'],
            'special_instructions' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['draft', 'requested', 'in_progress', 'completed', 'cancelled'], 'default' => 'draft'],
            'requested_at' => ['type' => 'DATETIME', 'null' => true],
            'cancelled_at' => ['type' => 'DATETIME', 'null' => true],
            'cancelled_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'cancellation_reason' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_diagnostic_request_tenant_id');
        $this->forge->addUniqueKey(['tenant_id', 'request_no'], 'uq_diagnostic_request_number');
        $this->forge->addKey(['tenant_id', 'patient_id', 'request_date'], false, false, 'idx_diagnostic_request_patient_date');
        $this->forge->addKey(['tenant_id', 'encounter_id'], false, false, 'idx_diagnostic_request_encounter');
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_diagnostic_request_status');
        $this->forge->addForeignKey(['tenant_id', 'branch_id'], 'clinic_branches', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_request_branch');
        $this->forge->addForeignKey(['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_request_patient');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id'], 'patient_encounters', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_request_encounter');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id', 'patient_id', 'doctor_id', 'branch_id'], 'patient_encounters', ['tenant_id', 'id', 'patient_id', 'doctor_id', 'branch_id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_request_encounter_owner');
        $this->forge->addForeignKey(['tenant_id', 'doctor_id'], 'doctor_profiles', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_request_doctor');
        $this->forge->createTable('diagnostic_requests', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'diagnostic_request_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'diagnostic_test_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'test_name_snapshot' => ['type' => 'VARCHAR', 'constraint' => 255],
            'test_code_snapshot' => ['type' => 'VARCHAR', 'constraint' => 50],
            'specimen_type' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'collection_instructions' => ['type' => 'TEXT', 'null' => true],
            'priority' => ['type' => 'ENUM', 'constraint' => ['routine', 'urgent', 'stat'], 'default' => 'routine'],
            'status' => ['type' => 'ENUM', 'constraint' => ['pending', 'in_progress', 'completed', 'cancelled'], 'default' => 'pending'],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_diagnostic_request_item_tenant_id');
        $this->forge->addKey(['tenant_id', 'diagnostic_request_id'], false, false, 'idx_diagnostic_request_items_request');
        $this->forge->addKey(['diagnostic_test_id'], false, false, 'idx_diagnostic_request_items_test');
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_diagnostic_request_items_status');
        $this->forge->addForeignKey(['tenant_id', 'diagnostic_request_id'], 'diagnostic_requests', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_request_item_request');
        $this->forge->addForeignKey('diagnostic_test_id', 'diagnostic_test_catalog', 'id', 'CASCADE', 'RESTRICT', 'fk_diagnostic_request_item_test');
        $this->forge->createTable('diagnostic_request_items', true);
    }

    public function down()
    {
        if ($this->db->table('diagnostic_request_items')->countAllResults() > 0 || $this->db->table('diagnostic_requests')->countAllResults() > 0) {
            throw new \RuntimeException('Diagnostic requests exist; refusing to remove clinical request history.');
        }
        $this->forge->dropTable('diagnostic_request_items', true);
        $this->forge->dropTable('diagnostic_requests', true);
    }

    private function ensureUniqueIndex(string $table, string $name, array $columns): void
    {
        if (isset($this->db->getIndexData($table)[$name])) return;
        $this->forge->addUniqueKey($columns, $name);
        $this->forge->processIndexes($table);
    }
}
