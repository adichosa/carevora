<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPatientTenantUniqueKey extends Migration
{
    public function up()
    {
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_patients_tenant_id');
        $this->forge->processIndexes('patients');
    }

    public function down()
    {
        $this->forge->dropKey('patients', 'uq_patients_tenant_id');
    }
}
