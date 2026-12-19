<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientDocuments extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            // patients.id is BIGINT UNSIGNED in the existing patient schema.
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'document_type' => ['type' => 'ENUM', 'constraint' => ['identification', 'laboratory_result', 'prescription', 'medical_certificate', 'referral_letter', 'medical_record', 'imaging', 'consent_form', 'other'], 'default' => 'other'],
            'document_title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'description' => ['type' => 'TEXT', 'null' => true],
            'original_filename' => ['type' => 'VARCHAR', 'constraint' => 255],
            'stored_filename' => ['type' => 'VARCHAR', 'constraint' => 255],
            'file_path' => ['type' => 'VARCHAR', 'constraint' => 500],
            'file_extension' => ['type' => 'VARCHAR', 'constraint' => 20],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 100],
            'file_size' => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'document_date' => ['type' => 'DATE', 'null' => true],
            'expiry_date' => ['type' => 'DATE', 'null' => true],
            'visibility' => ['type' => 'ENUM', 'constraint' => ['clinical', 'administrative', 'restricted'], 'default' => 'clinical'],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'archived', 'expired'], 'default' => 'active'],
            'uploaded_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'patient_id'], false, false, 'idx_tenant_patient');
        $this->forge->addKey('document_type', false, false, 'idx_document_type');
        $this->forge->addKey('status', false, false, 'idx_document_status');
        $this->forge->addKey('document_date', false, false, 'idx_document_date');
        $this->forge->addForeignKey(
            ['tenant_id', 'patient_id'], 'patients', ['tenant_id', 'id'],
            'CASCADE', 'CASCADE', 'fk_patient_documents_patient'
        );
        $this->forge->createTable('patient_documents', true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_documents', true);
    }
}
