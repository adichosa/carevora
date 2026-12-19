<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ReplaceLegacyFormsWithCarevoraPages extends Migration
{
    public function up()
    {
        $this->forge->addColumn('forms', [
            'form_key' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'scope' => ['type' => 'ENUM', 'constraint' => ['tenant', 'platform'], 'default' => 'tenant'],
            'menu_group' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'patient_care'],
            'is_assignable' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);

        $this->db->table('forms')->where('name', 'Manage Users')->update([
            'form_key' => 'manage_users', 'scope' => 'tenant', 'menu_group' => 'access_management', 'is_assignable' => 1,
        ]);
        $this->db->table('forms')->where('name !=', 'Manage Users')->delete();

        $pages = [
            ['Overview', 'overview', 'tenant', 'workspace', 0],
            ['Patients', 'patients', 'tenant', 'patient_care', 1],
            ['Appointments', 'appointments', 'tenant', 'patient_care', 1],
            ['Patient queue', 'patient_queues', 'tenant', 'patient_care', 1],
            ['Patient encounters', 'patient_encounters', 'tenant', 'patient_care', 1],
            ['Clinic profile', 'clinic_profile', 'tenant', 'clinic_configuration', 1],
            ['Clinic branches', 'clinic_branches', 'tenant', 'clinic_configuration', 1],
            ['Doctor profiles', 'doctor_profiles', 'tenant', 'clinic_configuration', 1],
            ['Clinic services', 'clinic_services', 'tenant', 'clinic_configuration', 1],
            ['Appointment types', 'appointment_types', 'tenant', 'clinic_configuration', 1],
            ['Clinic schedules', 'clinic_schedules', 'tenant', 'clinic_configuration', 1],
            ['Clinic holidays', 'clinic_holidays', 'tenant', 'clinic_configuration', 1],
            ['Platform dashboard', 'platform_dashboard', 'platform', 'platform', 0],
            ['Tenant management', 'tenant_management', 'platform', 'platform', 0],
            ['Subscriptions & plans', 'subscriptions', 'platform', 'platform', 0],
            ['Medical specialties', 'medical_specialties', 'platform', 'platform', 0],
            ['Platform user management', 'platform_users', 'platform', 'platform', 0],
        ];
        foreach ($pages as [$name, $key, $scope, $group, $assignable]) {
            $this->db->table('forms')->insert([
                'name' => $name, 'form_key' => $key, 'scope' => $scope,
                'menu_group' => $group, 'is_assignable' => $assignable,
            ]);
        }
        $this->forge->addUniqueKey('form_key', 'uq_forms_form_key');
        $this->forge->processIndexes('forms');
    }

    public function down()
    {
        $this->db->table('forms')->where('form_key !=', 'manage_users')->delete();
        $this->forge->dropKey('forms', 'uq_forms_form_key');
        $this->forge->dropColumn('forms', ['form_key', 'scope', 'menu_group', 'is_assignable']);
    }
}
