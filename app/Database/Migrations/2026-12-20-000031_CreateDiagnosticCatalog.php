<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDiagnosticCatalog extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'category_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'category_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('category_code', 'uq_diagnostic_category_code');
        $this->forge->addKey('category_name', false, false, 'idx_diagnostic_category_name');
        $this->forge->addKey('status', false, false, 'idx_diagnostic_category_status');
        $this->forge->createTable('diagnostic_categories', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'category_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'test_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'test_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'description' => ['type' => 'TEXT', 'null' => true],
            'test_type' => ['type' => 'ENUM', 'constraint' => ['laboratory', 'imaging', 'procedure', 'other'], 'default' => 'laboratory'],
            'specimen_type' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'result_type' => ['type' => 'ENUM', 'constraint' => ['numeric', 'text', 'qualitative', 'structured', 'report'], 'default' => 'structured'],
            'result_unit' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'reference_range' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'turnaround_minutes' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'requires_fasting' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('test_code', 'uq_diagnostic_test_code');
        $this->forge->addKey('category_id', false, false, 'idx_diagnostic_test_category');
        $this->forge->addKey('test_name', false, false, 'idx_diagnostic_test_name');
        $this->forge->addKey('test_type', false, false, 'idx_diagnostic_test_type');
        $this->forge->addKey('status', false, false, 'idx_diagnostic_test_status');
        $this->forge->addForeignKey('category_id', 'diagnostic_categories', 'id', 'CASCADE', 'RESTRICT', 'fk_diagnostic_test_category');
        $this->forge->createTable('diagnostic_test_catalog', true);
    }

    public function down()
    {
        if ($this->db->table('diagnostic_test_catalog')->countAllResults() > 0 || $this->db->table('diagnostic_categories')->countAllResults() > 0) {
            throw new \RuntimeException('Diagnostic catalog records exist; refusing to remove test history references.');
        }
        $this->forge->dropTable('diagnostic_test_catalog', true);
        $this->forge->dropTable('diagnostic_categories', true);
    }
}
