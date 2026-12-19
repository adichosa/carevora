<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSpecialties extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'specialty_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'specialty_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('specialty_code');
        $this->forge->addKey('status');
        $this->forge->createTable('specialties', true);
    }

    public function down()
    {
        $this->forge->dropTable('specialties', true);
    }
}
