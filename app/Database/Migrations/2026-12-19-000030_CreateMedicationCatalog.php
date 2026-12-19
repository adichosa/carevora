<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMedicationCatalog extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'generic_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'description' => ['type' => 'TEXT', 'null' => true],
            'therapeutic_class' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'atc_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'catalog_status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('generic_name', false, false, 'idx_generic_name');
        $this->forge->addKey('atc_code', false, false, 'idx_atc_code');
        $this->forge->addKey('catalog_status', false, false, 'idx_catalog_status');
        $this->forge->createTable('medication_catalog', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'ingredient_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'standardized_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'ingredient_code' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ingredient_name', 'uq_ingredient_name');
        $this->forge->addKey('standardized_name', false, false, 'idx_standardized_name');
        $this->forge->createTable('medication_active_ingredients', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'medication_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'dosage_form' => ['type' => 'VARCHAR', 'constraint' => 100],
            'strength' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'route' => ['type' => 'VARCHAR', 'constraint' => 100],
            'release_type' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'packaging_description' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['medication_id', 'dosage_form', 'strength', 'route', 'release_type'], 'uq_medication_formulation');
        $this->forge->addKey('medication_id', false, false, 'idx_medication_id');
        $this->forge->addKey('dosage_form', false, false, 'idx_dosage_form');
        $this->forge->addKey('route', false, false, 'idx_formulation_route');
        $this->forge->addForeignKey('medication_id', 'medication_catalog', 'id', 'CASCADE', 'RESTRICT', 'fk_formulation_medication');
        $this->forge->createTable('medication_formulations', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'formulation_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'ingredient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'ingredient_amount' => ['type' => 'DECIMAL', 'constraint' => '12,4'],
            'amount_unit' => ['type' => 'VARCHAR', 'constraint' => 30],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['formulation_id', 'ingredient_id'], 'uq_formulation_ingredient');
        $this->forge->addKey('ingredient_id', false, false, 'idx_formulation_ingredient');
        $this->forge->addForeignKey('formulation_id', 'medication_formulations', 'id', 'CASCADE', 'RESTRICT', 'fk_mfi_formulation');
        $this->forge->addForeignKey('ingredient_id', 'medication_active_ingredients', 'id', 'CASCADE', 'RESTRICT', 'fk_mfi_ingredient');
        $this->forge->createTable('medication_formulation_ingredients', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'brand_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'manufacturer' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'country_of_origin' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('brand_name', false, false, 'idx_brand_name');
        $this->forge->addKey('manufacturer', false, false, 'idx_manufacturer');
        $this->forge->createTable('medication_brands', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'brand_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'formulation_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'product_code' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['brand_id', 'formulation_id'], 'uq_brand_formulation');
        $this->forge->addKey('formulation_id', false, false, 'idx_brand_formulation_formulation');
        $this->forge->addForeignKey('brand_id', 'medication_brands', 'id', 'CASCADE', 'RESTRICT', 'fk_mbf_brand');
        $this->forge->addForeignKey('formulation_id', 'medication_formulations', 'id', 'CASCADE', 'RESTRICT', 'fk_mbf_formulation');
        $this->forge->createTable('medication_brand_formulations', true);

        $this->forge->addColumn('prescription_items', [
            'formulation_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'brand_formulation_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'ingredient_snapshot' => ['type' => 'LONGTEXT', 'null' => true],
        ]);
        $this->db->query('ALTER TABLE `prescription_items` ADD CONSTRAINT `fk_prescription_item_catalog_medication` FOREIGN KEY (`medication_id`) REFERENCES `medication_catalog` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `prescription_items` ADD CONSTRAINT `fk_prescription_item_formulation` FOREIGN KEY (`formulation_id`) REFERENCES `medication_formulations` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT');
        $this->db->query('ALTER TABLE `prescription_items` ADD CONSTRAINT `fk_prescription_item_brand_formulation` FOREIGN KEY (`brand_formulation_id`) REFERENCES `medication_brand_formulations` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT');
    }

    public function down()
    {
        if ($this->db->table('prescription_items')->where('medication_id IS NOT NULL OR formulation_id IS NOT NULL OR brand_formulation_id IS NOT NULL')->countAllResults() > 0) {
            throw new \RuntimeException('Catalog-linked prescriptions exist; refusing to remove medicine snapshots and catalog references.');
        }
        foreach (['fk_prescription_item_brand_formulation', 'fk_prescription_item_formulation', 'fk_prescription_item_catalog_medication'] as $key) {
            $this->db->query('ALTER TABLE `prescription_items` DROP FOREIGN KEY `' . $key . '`');
        }
        $this->forge->dropColumn('prescription_items', ['formulation_id', 'brand_formulation_id', 'ingredient_snapshot']);
        foreach (['medication_brand_formulations', 'medication_brands', 'medication_formulation_ingredients', 'medication_formulations', 'medication_active_ingredients', 'medication_catalog'] as $table) {
            if ($this->db->table($table)->countAllResults() > 0) throw new \RuntimeException('Medication catalog records exist; refusing to remove global medication reference data.');
            $this->forge->dropTable($table, true);
        }
    }
}
