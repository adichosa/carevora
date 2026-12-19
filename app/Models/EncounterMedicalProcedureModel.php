<?php

namespace App\Models;

use CodeIgniter\Model;

class EncounterMedicalProcedureModel extends Model
{
    protected $table = 'encounter_medical_procedures';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'tenant_id', 'encounter_id', 'patient_id', 'diagnosis_id', 'treatment_plan_id', 'procedure_code',
        'procedure_name', 'coding_system', 'procedure_type', 'procedure_description', 'clinical_indication',
        'procedure_findings', 'procedure_outcome', 'complications', 'post_procedure_instructions', 'priority',
        'status', 'scheduled_at', 'started_at', 'completed_at', 'performed_by', 'assisted_by',
        'cancellation_reason', 'notes', 'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
}
