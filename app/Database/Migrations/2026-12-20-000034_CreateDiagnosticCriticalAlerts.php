<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDiagnosticCriticalAlerts extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'diagnostic_result_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'alert_type' => ['type' => 'ENUM', 'constraint' => ['critical_low', 'critical_high', 'critical_finding'], 'default' => 'critical_finding'],
            'severity' => ['type' => 'ENUM', 'constraint' => ['critical', 'emergency'], 'default' => 'critical'],
            'alert_message' => ['type' => 'TEXT'],
            'status' => ['type' => 'ENUM', 'constraint' => ['pending', 'acknowledged', 'escalated', 'resolved'], 'default' => 'pending'],
            'assigned_to' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'acknowledged_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'acknowledged_at' => ['type' => 'DATETIME', 'null' => true],
            'resolved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'resolved_at' => ['type' => 'DATETIME', 'null' => true],
            'resolution_notes' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_diagnostic_alert_tenant_id');
        $this->forge->addUniqueKey(['tenant_id', 'diagnostic_result_id'], 'uq_diagnostic_alert_result');
        $this->forge->addKey(['tenant_id', 'patient_id', 'status'], false, false, 'idx_diagnostic_alert_patient_status');
        $this->forge->addKey(['tenant_id', 'encounter_id', 'status'], false, false, 'idx_diagnostic_alert_encounter_status');
        $this->forge->addForeignKey(['tenant_id', 'diagnostic_result_id'], 'diagnostic_results', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_alert_result');
        $this->forge->createTable('diagnostic_critical_alerts', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'diagnostic_critical_alert_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 40],
            'previous_value' => ['type' => 'LONGTEXT', 'null' => true],
            'new_value' => ['type' => 'LONGTEXT', 'null' => true],
            'reason' => ['type' => 'TEXT', 'null' => true],
            'actor_id' => ['type' => 'INT', 'unsigned' => true],
            'occurred_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'diagnostic_critical_alert_id', 'occurred_at'], false, false, 'idx_diagnostic_alert_logs');
        $this->forge->addForeignKey(['tenant_id', 'diagnostic_critical_alert_id'], 'diagnostic_critical_alerts', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_diagnostic_alert_log_alert');
        $this->forge->createTable('diagnostic_alert_logs', true);
    }

    public function down()
    {
        foreach (['diagnostic_alert_logs', 'diagnostic_critical_alerts'] as $table) {
            if ($this->db->table($table)->countAllResults() > 0) throw new \RuntimeException('Critical diagnostic alerts exist; refusing to remove alert history.');
        }
        $this->forge->dropTable('diagnostic_alert_logs', true);
        $this->forge->dropTable('diagnostic_critical_alerts', true);
    }
}
