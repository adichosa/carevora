<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandEncounterDiagnosisStatuses extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE encounter_diagnoses MODIFY diagnosis_status ENUM('provisional','confirmed','differential','ruled_out','resolved') NOT NULL DEFAULT 'provisional'");
    }

    public function down()
    {
        if ($this->db->table('encounter_diagnoses')->whereIn('diagnosis_status', ['ruled_out', 'resolved'])->countAllResults() > 0) {
            throw new \RuntimeException('Diagnoses use the new statuses; refusing to remove their clinical status values.');
        }
        $this->db->query("ALTER TABLE encounter_diagnoses MODIFY diagnosis_status ENUM('provisional','confirmed','differential') NOT NULL DEFAULT 'provisional'");
    }
}
