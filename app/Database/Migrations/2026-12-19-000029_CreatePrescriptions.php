<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrescriptions extends Migration
{
    public function up()
    {
        $this->ensureUniqueIndex('patients', 'uq_prescription_patients_scope', ['tenant_id', 'id']);
        $this->ensureUniqueIndex('patient_encounters', 'uq_prescription_encounters_scope', ['tenant_id', 'id']);
        $this->ensureUniqueIndex('doctor_profiles', 'uq_prescription_doctors_scope', ['tenant_id', 'id']);
        $this->ensureUniqueIndex('clinic_branches', 'uq_prescription_branches_scope', ['tenant_id', 'id']);
        $this->ensureUniqueIndex('patient_encounters', 'uq_prescription_encounter_owner', ['tenant_id', 'id', 'patient_id', 'doctor_id', 'branch_id']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            // tenants.id is a signed INT in this application; retain its exact FK type.
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'branch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'encounter_id' => ['type' => 'INT', 'unsigned' => true],
            'doctor_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'prescription_no' => ['type' => 'VARCHAR', 'constraint' => 40],
            'prescription_date' => ['type' => 'DATETIME'],
            'valid_until' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['draft', 'signed', 'partially_fulfilled', 'fulfilled', 'cancelled', 'expired'], 'default' => 'draft'],
            'clinical_notes' => ['type' => 'TEXT', 'null' => true],
            'pharmacy_notes' => ['type' => 'TEXT', 'null' => true],
            'allergy_reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'allergy_reviewed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'signed_at' => ['type' => 'DATETIME', 'null' => true],
            'signed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'fulfilled_at' => ['type' => 'DATETIME', 'null' => true],
            'fulfilled_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'cancelled_at' => ['type' => 'DATETIME', 'null' => true],
            'cancelled_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'cancellation_reason' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'prescription_no'], 'uq_tenant_prescription_no');
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_prescription_tenant_id');
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_prescription_patient');
        $this->forge->addKey(['tenant_id', 'encounter_id'], false, false, 'idx_prescription_encounter');
        $this->forge->addKey(['tenant_id', 'doctor_id'], false, false, 'idx_prescription_doctor');
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_prescription_status');
        $this->forge->addKey(['tenant_id', 'prescription_date'], false, false, 'idx_prescription_date');
        $this->forge->addForeignKey(['tenant_id', 'branch_id'], 'clinic_branches', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_prescription_branch');
        $this->forge->addForeignKey(['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_prescription_patient');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id'], 'patient_encounters', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_prescription_encounter');
        $this->forge->addForeignKey(['tenant_id', 'encounter_id', 'patient_id', 'doctor_id', 'branch_id'], 'patient_encounters', ['tenant_id', 'id', 'patient_id', 'doctor_id', 'branch_id'], 'CASCADE', 'RESTRICT', 'fk_prescription_encounter_owner');
        $this->forge->addForeignKey(['tenant_id', 'doctor_id'], 'doctor_profiles', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_prescription_doctor');
        $this->forge->createTable('prescriptions', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'prescription_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'medication_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'generic_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'brand_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'dosage_form' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'strength' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'dose' => ['type' => 'VARCHAR', 'constraint' => 100],
            'dose_unit' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'route' => ['type' => 'VARCHAR', 'constraint' => 100],
            'frequency' => ['type' => 'VARCHAR', 'constraint' => 100],
            'frequency_instructions' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'duration_value' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'duration_unit' => ['type' => 'ENUM', 'constraint' => ['day', 'week', 'month', 'ongoing'], 'null' => true],
            'quantity' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'quantity_unit' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'refills' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_prn' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'prn_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'start_date' => ['type' => 'DATE', 'null' => true],
            'end_date' => ['type' => 'DATE', 'null' => true],
            'patient_instructions' => ['type' => 'TEXT', 'null' => true],
            'substitution_allowed' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'cancelled'], 'default' => 'active'],
            'cancellation_reason' => ['type' => 'TEXT', 'null' => true],
            'dispensed_quantity' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'dispensed_at' => ['type' => 'DATETIME', 'null' => true],
            'dispensed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_prescription_item_tenant_id');
        $this->forge->addKey(['tenant_id', 'prescription_id'], false, false, 'idx_item_prescription');
        $this->forge->addKey('medication_id', false, false, 'idx_item_medication');
        $this->forge->addKey('generic_name', false, false, 'idx_item_generic_name');
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_item_status');
        $this->forge->addForeignKey(['tenant_id', 'prescription_id'], 'prescriptions', ['tenant_id', 'id'], 'CASCADE', 'RESTRICT', 'fk_item_prescription');
        $this->forge->createTable('prescription_items', true);

        // A source link makes the user-confirmed "patient started this" action idempotent.
        if (! $this->db->fieldExists('prescription_item_id', 'patient_medications')) {
            $this->forge->addColumn('patient_medications', ['prescription_item_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true]]);
        }
        $this->ensureUniqueIndex('patient_medications', 'uq_patient_medication_prescription_item', ['tenant_id', 'prescription_item_id']);
        $this->db->query('ALTER TABLE `patient_medications` ADD CONSTRAINT `fk_patient_medication_prescription_item` FOREIGN KEY (`tenant_id`, `prescription_item_id`) REFERENCES `prescription_items` (`tenant_id`, `id`) ON UPDATE RESTRICT ON DELETE RESTRICT');
    }

    public function down()
    {
        if ($this->db->table('prescription_items')->countAllResults() > 0 || $this->db->table('prescriptions')->countAllResults() > 0) {
            throw new \RuntimeException('Prescription records exist; refusing to remove clinical prescribing history.');
        }
        $this->db->query('ALTER TABLE `patient_medications` DROP FOREIGN KEY `fk_patient_medication_prescription_item`');
        $this->db->query('ALTER TABLE `patient_medications` DROP INDEX `uq_patient_medication_prescription_item`');
        $this->forge->dropColumn('patient_medications', 'prescription_item_id');
        $this->forge->dropTable('prescription_items', true);
        $this->forge->dropTable('prescriptions', true);
    }

    private function ensureUniqueIndex(string $table, string $name, array $columns): void
    {
        $indexes = $this->db->getIndexData($table);
        if (isset($indexes[$name])) return;
        $this->forge->addUniqueKey($columns, $name);
        $this->forge->processIndexes($table);
    }
}
