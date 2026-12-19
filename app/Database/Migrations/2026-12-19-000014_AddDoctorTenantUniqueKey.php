<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDoctorTenantUniqueKey extends Migration
{
    public function up()
    {
        $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_doctor_profiles_tenant_id');
        $this->forge->processIndexes('doctor_profiles');
    }

    public function down()
    {
        $this->forge->dropKey('doctor_profiles', 'uq_doctor_profiles_tenant_id');
    }
}
