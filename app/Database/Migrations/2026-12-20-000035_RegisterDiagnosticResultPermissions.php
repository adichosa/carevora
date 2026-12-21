<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RegisterDiagnosticResultPermissions extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('forms')) return;
        foreach ([['Diagnostic results', 'diagnostic_results'], ['Diagnostic result verification', 'diagnostic_result_verification']] as [$name, $key]) {
            if (! $this->db->table('forms')->where('form_key', $key)->countAllResults()) {
                $this->db->table('forms')->insert(['name' => $name, 'form_key' => $key, 'scope' => 'tenant', 'menu_group' => 'patient_care', 'is_assignable' => 1]);
            }
        }
    }

    public function down()
    {
        // Permission definitions may already be assigned to tenant users; retain them on rollback.
    }
}
