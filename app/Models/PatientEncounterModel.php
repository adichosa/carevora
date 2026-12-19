<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientEncounterModel extends Model
{
    protected $table = 'patient_encounters';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'branch_id', 'patient_id', 'doctor_id', 'appointment_id', 'queue_id', 'encounter_no',
        'encounter_type', 'encounter_date', 'started_at', 'completed_at', 'chief_complaint', 'status',
        'disposition', 'follow_up_date', 'notes', 'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;
}
