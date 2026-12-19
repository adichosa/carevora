<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientQueues extends Migration
{
    public function up()
    {
        // The appointment FK must include tenant_id so a queue cannot point into another tenant.
        $this->ensureTenantReferenceIndex('appointments', 'uq_appointments_tenant_id');

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'appointment_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'doctor_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'queue_date' => ['type' => 'DATE'],
            'queue_number' => ['type' => 'INT', 'unsigned' => true],
            'queue_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'queue_type' => ['type' => 'ENUM', 'constraint' => ['appointment', 'walk_in', 'priority'], 'default' => 'appointment'],
            'priority_level' => ['type' => 'ENUM', 'constraint' => ['normal', 'urgent', 'emergency'], 'default' => 'normal'],
            'status' => ['type' => 'ENUM', 'constraint' => ['waiting', 'called', 'in_progress', 'completed', 'skipped', 'cancelled'], 'default' => 'waiting'],
            'checked_in_at' => ['type' => 'DATETIME'],
            'called_at' => ['type' => 'DATETIME', 'null' => true],
            'started_at' => ['type' => 'DATETIME', 'null' => true],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'consultation_room' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'branch_id', 'queue_date', 'queue_number'], 'uq_branch_queue_number');
        $this->forge->addUniqueKey(['tenant_id', 'branch_id', 'queue_date', 'queue_code'], 'uq_branch_queue_code');
        $this->forge->addUniqueKey(['tenant_id', 'appointment_id'], 'uq_appointment_queue');
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_patient_queues_tenant_id');
        $this->forge->addKey(['tenant_id', 'branch_id', 'queue_date', 'status'], false, false, 'idx_queue_waiting');
        $this->forge->addKey(['tenant_id', 'doctor_id', 'queue_date', 'status'], false, false, 'idx_queue_doctor');
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_queue_patient');
        $this->forge->addForeignKey(
            ['tenant_id', 'branch_id'], 'clinic_branches', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_queues_branch'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_queues_patient'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'appointment_id'], 'appointments', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_queues_appointment'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'doctor_id'], 'doctor_profiles', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_queues_doctor'
        );
        $this->forge->createTable('patient_queues', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'queue_id' => ['type' => 'INT', 'unsigned' => true],
            'previous_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'new_status' => ['type' => 'VARCHAR', 'constraint' => 30],
            'action_notes' => ['type' => 'TEXT', 'null' => true],
            'performed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'performed_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'queue_id', 'performed_at'], false, false, 'idx_queue_logs');
        $this->forge->addForeignKey(
            ['tenant_id', 'queue_id'], 'patient_queues', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_queue_logs_queue'
        );
        $this->forge->createTable('patient_queue_logs', true);

        // Daily queue sequence is scoped to a tenant and branch and incremented under a row lock.
        $this->forge->addField([
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'queue_date' => ['type' => 'DATE'],
            'current_number' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addKey(['tenant_id', 'branch_id', 'queue_date'], true);
        $this->forge->addForeignKey(
            ['tenant_id', 'branch_id'], 'clinic_branches', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_queue_sequences_branch'
        );
        $this->forge->createTable('patient_queue_sequences', true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_queue_logs', true);
        $this->forge->dropTable('patient_queues', true);
        $this->forge->dropTable('patient_queue_sequences', true);
        $this->dropTenantReferenceIndex('appointments', 'uq_appointments_tenant_id');
    }

    private function ensureTenantReferenceIndex(string $table, string $indexName): void
    {
        $indexes = $this->db->getIndexData($table);
        foreach ($indexes as $index) {
            if (in_array($index->type, ['UNIQUE', 'PRIMARY'], true) && $index->fields === ['tenant_id', 'id']) return;
        }
        if (isset($indexes[$indexName])) throw new \RuntimeException("Index {$indexName} exists but does not uniquely cover tenant_id and id.");
        $this->forge->addUniqueKey(['tenant_id', 'id'], $indexName);
        $this->forge->processIndexes($table);
    }

    private function dropTenantReferenceIndex(string $table, string $indexName): void
    {
        $indexes = $this->db->getIndexData($table);
        if (isset($indexes[$indexName]) && $indexes[$indexName]->type === 'UNIQUE'
            && $indexes[$indexName]->fields === ['tenant_id', 'id']) $this->forge->dropKey($table, $indexName);
    }
}
