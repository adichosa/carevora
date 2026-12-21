<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPatientPortalDiagnosticRelease extends Migration
{
    public function up()
    {
        $this->forge->addColumn('diagnostic_results', [
            'patient_portal_released_at' => ['type' => 'DATETIME', 'null' => true],
            'patient_portal_released_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('diagnostic_results', ['patient_portal_released_at', 'patient_portal_released_by']);
    }
}
