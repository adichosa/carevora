<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhanceClinicHolidayRules extends Migration
{
    public function up()
    {
        $this->forge->addColumn('clinic_holidays', [
            'holiday_type' => ['type' => 'ENUM', 'constraint' => ['regular', 'special_non_working', 'half_day', 'doctor_leave', 'special_hours'], 'default' => 'regular'],
            'doctor_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'restricted_start_time' => ['type' => 'TIME', 'null' => true],
            'restricted_end_time' => ['type' => 'TIME', 'null' => true],
            'opening_time' => ['type' => 'TIME', 'null' => true],
            'closing_time' => ['type' => 'TIME', 'null' => true],
        ]);
        $this->forge->addKey(['tenant_id', 'doctor_id']);
        $this->forge->addForeignKey(
            ['tenant_id', 'doctor_id'], 'doctor_profiles', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_clinic_holidays_doctor'
        );
        $this->forge->processIndexes('clinic_holidays');
    }

    public function down()
    {
        $this->forge->dropKey('clinic_holidays', 'fk_clinic_holidays_doctor');
        $this->forge->dropColumn('clinic_holidays', [
            'holiday_type', 'doctor_id', 'restricted_start_time', 'restricted_end_time', 'opening_time', 'closing_time',
        ]);
    }
}
