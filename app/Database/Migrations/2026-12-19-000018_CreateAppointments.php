<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAppointments extends Migration
{
    public function up()
    {
        // These composite unique keys let appointments reference tenant-owned records safely.
        $this->ensureTenantReferenceIndex('appointment_types', 'uq_appointment_types_tenant_id');
        $this->ensureTenantReferenceIndex('clinic_services', 'uq_clinic_services_tenant_id');

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            // Match each referenced table's existing primary key width.
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'doctor_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'appointment_type_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'service_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'appointment_no' => ['type' => 'VARCHAR', 'constraint' => 50],
            'appointment_date' => ['type' => 'DATE'],
            'start_time' => ['type' => 'TIME'],
            'end_time' => ['type' => 'TIME'],
            'reason' => ['type' => 'TEXT', 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => [
                'pending', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show', 'rescheduled',
            ], 'default' => 'pending'],
            'booking_source' => ['type' => 'ENUM', 'constraint' => ['walk_in', 'phone', 'online', 'staff'], 'default' => 'staff'],
            'cancellation_reason' => ['type' => 'TEXT', 'null' => true],
            'cancelled_at' => ['type' => 'DATETIME', 'null' => true],
            'checked_in_at' => ['type' => 'DATETIME', 'null' => true],
            'started_at' => ['type' => 'DATETIME', 'null' => true],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'appointment_no'], 'uq_tenant_appointment_no');
        $this->forge->addKey(['tenant_id', 'branch_id', 'appointment_date'], false, false, 'idx_tenant_branch_date');
        $this->forge->addKey(['tenant_id', 'doctor_id', 'appointment_date'], false, false, 'idx_tenant_doctor_date');
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_tenant_patient');
        $this->forge->addKey(['tenant_id', 'status', 'appointment_date'], false, false, 'idx_appointment_status');
        // Tenant-owned parent FKs enforce the appointment tenant; tenants.id is signed INT,
        // while tenant_id on the parent clinical tables is INT UNSIGNED.
        $this->forge->addForeignKey(
            ['tenant_id', 'branch_id'], 'clinic_branches', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_appointments_branch'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_appointments_patient'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'doctor_id'], 'doctor_profiles', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_appointments_doctor'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'appointment_type_id'], 'appointment_types', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_appointments_type'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'service_id'], 'clinic_services', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_appointments_service'
        );
        $this->forge->createTable('appointments', true);

        // One row per tenant and appointment date; updated under a row lock when numbers are allocated.
        $this->forge->addField([
            // Match tenants.id, which is signed INT in the existing schema.
            'tenant_id' => ['type' => 'INT'],
            'appointment_date' => ['type' => 'DATE'],
            'current_number' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addKey(['tenant_id', 'appointment_date'], true, false, 'pk_appointment_sequences');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT', 'fk_appointment_sequences_tenant');
        $this->forge->createTable('appointment_sequences', true);
    }

    public function down()
    {
        $this->forge->dropTable('appointments', true);
        $this->forge->dropTable('appointment_sequences', true);
        $this->dropTenantReferenceIndex('appointment_types', 'uq_appointment_types_tenant_id');
        $this->dropTenantReferenceIndex('clinic_services', 'uq_clinic_services_tenant_id');
    }

    private function ensureTenantReferenceIndex(string $table, string $indexName): void
    {
        $indexes = $this->db->getIndexData($table);
        foreach ($indexes as $index) {
            if (in_array($index->type, ['UNIQUE', 'PRIMARY'], true) && $index->fields === ['tenant_id', 'id']) {
                return;
            }
        }

        if (isset($indexes[$indexName])) {
            throw new \RuntimeException("Index {$indexName} exists but does not uniquely cover tenant_id and id.");
        }

        $this->forge->addUniqueKey(['tenant_id', 'id'], $indexName);
        $this->forge->processIndexes($table);
    }

    private function dropTenantReferenceIndex(string $table, string $indexName): void
    {
        $indexes = $this->db->getIndexData($table);
        if (isset($indexes[$indexName]) && $indexes[$indexName]->type === 'UNIQUE'
            && $indexes[$indexName]->fields === ['tenant_id', 'id']) {
            $this->forge->dropKey($table, $indexName);
        }
    }
}
