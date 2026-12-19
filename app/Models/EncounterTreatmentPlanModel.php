<?php

namespace App\Models;

use CodeIgniter\Model;

class EncounterTreatmentPlanModel extends Model
{
    protected $table = 'encounter_treatment_plans';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'tenant_id', 'encounter_id', 'patient_id', 'diagnosis_id', 'plan_title', 'treatment_objective',
        'treatment_description', 'patient_instructions', 'expected_outcome', 'treatment_type', 'priority',
        'status', 'start_date', 'end_date', 'completion_notes', 'discontinuation_reason', 'completed_at',
        'completed_by', 'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}
