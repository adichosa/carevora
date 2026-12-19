<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientFollowupModel extends Model
{
    protected $table = 'patient_followups';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'tenant_id', 'branch_id', 'patient_id', 'doctor_id', 'encounter_id', 'appointment_id', 'diagnosis_id',
        'treatment_plan_id', 'followup_no', 'followup_type', 'followup_reason', 'followup_instructions',
        'recommended_date', 'scheduled_date', 'priority', 'status', 'completed_at', 'completed_encounter_id',
        'completion_notes', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'reminder_enabled',
        'reminder_days_before', 'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
}
