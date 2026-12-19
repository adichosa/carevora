<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientAllergies extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            // patients.id is BIGINT UNSIGNED in the existing patient schema.
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'allergen' => ['type' => 'VARCHAR', 'constraint' => 200],
            'allergy_type' => [
                'type' => 'ENUM',
                'constraint' => ['medication', 'food', 'environmental', 'chemical', 'insect', 'latex', 'other'],
                'default' => 'other',
            ],
            'reaction' => ['type' => 'TEXT', 'null' => true],
            'severity' => ['type' => 'ENUM', 'constraint' => ['mild', 'moderate', 'severe', 'life_threatening', 'unknown'], 'default' => 'unknown'],
            'onset_date' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive', 'unconfirmed'], 'default' => 'active'],
            'treatment' => ['type' => 'TEXT', 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'recorded_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_tenant_patient');
        $this->forge->addKey('allergy_type', false, false, 'idx_allergy_type');
        $this->forge->addKey('severity', false, false, 'idx_severity');
        $this->forge->addKey('status', false, false, 'idx_status');
        $this->forge->addForeignKey(
            ['tenant_id', 'patient_id'],
            'patients',
            ['tenant_id', 'id'],
            'CASCADE',
            'CASCADE',
            'fk_patient_allergies_patient'
        );
        $this->forge->createTable('patient_allergies', true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_allergies', true);
    }
}
