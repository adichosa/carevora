<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePatientPortalAuthentication extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'email' => ['type' => 'VARCHAR', 'constraint' => 191],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'email_verified_at' => ['type' => 'DATETIME', 'null' => true],
            'phone_verified_at' => ['type' => 'DATETIME', 'null' => true],
            'account_status' => ['type' => 'ENUM', 'constraint' => ['pending', 'active', 'suspended', 'deactivated'], 'default' => 'pending'],
            'patient_link_status' => ['type' => 'ENUM', 'constraint' => ['unlinked', 'pending', 'verified', 'rejected'], 'default' => 'unlinked'],
            'failed_login_attempts' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'locked_until' => ['type' => 'DATETIME', 'null' => true],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'password_changed_at' => ['type' => 'DATETIME', 'null' => true],
            'linked_at' => ['type' => 'DATETIME', 'null' => true],
            'linked_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addUniqueKey(['tenant_id', 'email'], 'uk_portal_email');
        $this->forge->addUniqueKey(['tenant_id', 'patient_id'], 'uk_portal_patient');
        $this->forge->addKey(['tenant_id', 'account_status'], false, false, 'idx_portal_status');
        $this->forge->addKey('patient_id', false, false, 'idx_portal_patient');
        $this->forge->createTable('patient_portal_accounts', true);

        $this->createTokenTable('patient_portal_verifications', 'verified_at');
        $this->createTokenTable('patient_portal_password_resets', 'used_at');

        $this->forge->addField([
            'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'account_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 191],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'is_successful' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'failure_reason' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'attempted_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey(['tenant_id', 'email'], false, false, 'idx_login_email');
        $this->forge->addKey('attempted_at', false, false, 'idx_login_attempted');
        $this->forge->createTable('patient_portal_login_attempts', true);

        $this->forge->addField([
            'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'account_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'TEXT', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey(['tenant_id', 'account_id'], false, false, 'idx_access_account');
        $this->forge->addKey('action', false, false, 'idx_access_action');
        $this->forge->addKey('created_at', false, false, 'idx_access_date');
        $this->forge->createTable('patient_portal_access_logs', true);
    }

    private function createTokenTable(string $table, string $consumedColumn): void
    {
        $this->forge->addField([
            'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'account_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'expires_at' => ['type' => 'DATETIME'],
            $consumedColumn => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addUniqueKey('token_hash', 'uk_' . ($table === 'patient_portal_verifications' ? 'verification' : 'reset') . '_token');
        $this->forge->addKey('account_id', false, false, $table === 'patient_portal_verifications' ? 'idx_verification_account' : 'idx_reset_account');
        $this->forge->createTable($table, true);
    }

    public function down()
    {
        $this->forge->dropTable('patient_portal_access_logs', true);
        $this->forge->dropTable('patient_portal_login_attempts', true);
        $this->forge->dropTable('patient_portal_password_resets', true);
        $this->forge->dropTable('patient_portal_verifications', true);
        $this->forge->dropTable('patient_portal_accounts', true);
    }
}
