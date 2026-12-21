<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDiagnosticResults extends Migration
{
    public function up()
    {
        $this->ensureUniqueIndex('diagnostic_requests', 'uq_diagnostic_result_request_owner', ['tenant_id', 'id', 'patient_id', 'encounter_id']);
        $this->ensureUniqueIndex('diagnostic_request_items', 'uq_diagnostic_result_item_owner', ['tenant_id', 'diagnostic_request_id', 'id']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'diagnostic_request_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'diagnostic_request_item_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'version_number' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'amends_result_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'amendment_reason' => ['type' => 'TEXT', 'null' => true],
            'result_type' => ['type' => 'ENUM', 'constraint' => ['numeric', 'text', 'qualitative', 'structured', 'report']],
            'result_value' => ['type' => 'LONGTEXT', 'null' => true],
            'numeric_value' => ['type' => 'DECIMAL', 'constraint' => '15,5', 'null' => true],
            'result_unit' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'reference_range' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'abnormal_flag' => ['type' => 'ENUM', 'constraint' => ['normal', 'low', 'high', 'critical', 'not_applicable'], 'default' => 'not_applicable'],
            'interpretation' => ['type' => 'TEXT', 'null' => true],
            'performed_at' => ['type' => 'DATETIME', 'null' => true],
            'recorded_by' => ['type' => 'INT', 'unsigned' => true],
            'reviewed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'verified_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'verified_at' => ['type' => 'DATETIME', 'null' => true],
            'clinician_reviewed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'clinician_reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['draft', 'pending_review', 'verified', 'rejected', 'amended'], 'default' => 'draft'],
            'rejection_reason' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_diagnostic_result_tenant_id');
        $this->forge->addUniqueKey(['tenant_id', 'diagnostic_request_item_id', 'version_number'], 'uq_diagnostic_result_version');
        $this->forge->addKey(['tenant_id', 'patient_id', 'created_at'], false, false, 'idx_diagnostic_result_patient');
        $this->forge->addKey(['tenant_id', 'encounter_id'], false, false, 'idx_diagnostic_result_encounter');
        $this->forge->addKey(['tenant_id', 'diagnostic_request_id'], false, false, 'idx_diagnostic_result_request');
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_diagnostic_result_status');
        $this->forge->addKey('abnormal_flag', false, false, 'idx_diagnostic_result_abnormal');
        $this->forge->addForeignKey(['tenant_id', 'diagnostic_request_id', 'patient_id', 'encounter_id'], 'diagnostic_requests', ['tenant_id', 'id', 'patient_id', 'encounter_id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_result_request_owner');
        $this->forge->addForeignKey(['tenant_id', 'diagnostic_request_id', 'diagnostic_request_item_id'], 'diagnostic_request_items', ['tenant_id', 'diagnostic_request_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_result_request_item');
        $this->forge->addForeignKey(['tenant_id', 'amends_result_id'], 'diagnostic_results', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_result_amends');
        $this->forge->createTable('diagnostic_results', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'diagnostic_result_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'file_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'stored_file_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'file_path' => ['type' => 'VARCHAR', 'constraint' => 500],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 100],
            'file_size' => ['type' => 'BIGINT', 'unsigned' => true],
            'uploaded_by' => ['type' => 'INT', 'unsigned' => true],
            'uploaded_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'diagnostic_result_id'], false, false, 'idx_diagnostic_result_attachment');
        $this->forge->addForeignKey(['tenant_id', 'diagnostic_result_id'], 'diagnostic_results', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_result_attachment_result');
        $this->forge->createTable('diagnostic_result_attachments', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'diagnostic_result_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 50],
            'previous_value' => ['type' => 'LONGTEXT', 'null' => true],
            'new_value' => ['type' => 'LONGTEXT', 'null' => true],
            'reason' => ['type' => 'TEXT', 'null' => true],
            'actor_id' => ['type' => 'INT', 'unsigned' => true],
            'occurred_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'diagnostic_result_id', 'occurred_at'], false, false, 'idx_diagnostic_result_logs');
        $this->forge->addForeignKey(['tenant_id', 'diagnostic_result_id'], 'diagnostic_results', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_result_log_result');
        $this->forge->createTable('diagnostic_result_logs', true);
    }

    public function down()
    {
        foreach (['diagnostic_result_logs', 'diagnostic_result_attachments', 'diagnostic_results'] as $table) {
            if ($this->db->table($table)->countAllResults() > 0) throw new \RuntimeException('Diagnostic result records exist; refusing to remove clinical result history.');
        }
        $this->forge->dropTable('diagnostic_result_logs', true);
        $this->forge->dropTable('diagnostic_result_attachments', true);
        $this->forge->dropTable('diagnostic_results', true);
    }

    private function ensureUniqueIndex(string $table, string $name, array $columns): void
    {
        if (isset($this->db->getIndexData($table)[$name])) return;
        $this->forge->addUniqueKey($columns, $name);
        $this->forge->processIndexes($table);
    }
}
