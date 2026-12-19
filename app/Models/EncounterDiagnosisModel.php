<?php

namespace App\Models;

use CodeIgniter\Model;

class EncounterDiagnosisModel extends Model
{
    protected $table = 'encounter_diagnoses';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'encounter_id', 'diagnosis_code', 'coding_system', 'diagnosis_name',
        'diagnosis_type', 'diagnosis_status', 'notes', 'recorded_by', 'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
}
