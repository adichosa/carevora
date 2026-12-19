<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientConsents extends Migration
{
    public function up()
    {
        // Required so a consent's document reference can be constrained to its tenant.
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_patient_documents_tenant_id');
        $this->forge->processIndexes('patient_documents');

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            // patients.id is BIGINT UNSIGNED; patient_documents.id is INT UNSIGNED.
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'consent_type' => ['type' => 'ENUM', 'constraint' => [
                'general_treatment', 'data_privacy', 'medical_procedure', 'telemedicine',
                'information_sharing', 'medical_records_release', 'financial_responsibility', 'other',
            ], 'default' => 'other'],
            'consent_title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'consent_description' => ['type' => 'TEXT', 'null' => true],
            'consent_version' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'consent_status' => ['type' => 'ENUM', 'constraint' => ['granted', 'declined', 'revoked', 'expired'], 'default' => 'granted'],
            'consent_date' => ['type' => 'DATETIME'],
            'expiry_date' => ['type' => 'DATETIME', 'null' => true],
            'revoked_at' => ['type' => 'DATETIME', 'null' => true],
            'consent_method' => ['type' => 'ENUM', 'constraint' => ['written', 'electronic', 'verbal', 'representative'], 'default' => 'written'],
            'representative_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'representative_relationship' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'witness_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'document_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'TEXT', 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'recorded_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_tenant_patient');
        $this->forge->addKey('consent_type', false, false, 'idx_consent_type');
        $this->forge->addKey('consent_status', false, false, 'idx_consent_status');
        $this->forge->addKey('consent_date', false, false, 'idx_consent_date');
        $this->forge->addForeignKey(
            ['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'],
            'CASCADE', 'CASCADE', 'fk_patient_consents_patient'
        );
        $this->forge->addForeignKey(
            ['tenant_id', 'document_id'], 'patient_documents', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_patient_consents_document'
        );
        $this->forge->createTable('patient_consents', true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_consents', true);
        $this->forge->dropKey('patient_documents', 'uq_patient_documents_tenant_id');
    }
}
