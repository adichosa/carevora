<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientProfileChangeRequests extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('profile_photo_path', 'patients')) {
            $this->forge->addColumn('patients', ['profile_photo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]]);
        }
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'portal_account_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'field_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'old_value' => ['type' => 'TEXT', 'null' => true],
            'requested_value' => ['type' => 'TEXT'],
            'reason' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['pending', 'approved', 'rejected', 'cancelled'], 'default' => 'pending'],
            'reviewed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'review_notes' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'status', 'created_at'], false, false, 'idx_profile_change_review');
        $this->forge->addKey(['tenant_id', 'patient_id', 'created_at'], false, false, 'idx_profile_change_patient');
        $this->forge->createTable('patient_profile_change_requests', true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_profile_change_requests', true);
        if ($this->db->fieldExists('profile_photo_path', 'patients')) $this->forge->dropColumn('patients', 'profile_photo_path');
    }
}
