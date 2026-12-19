<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientVitalSignModel extends Model
{
    protected $table = 'patient_vital_signs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'encounter_id', 'patient_id', 'measured_at', 'systolic_bp', 'diastolic_bp',
        'heart_rate', 'respiratory_rate', 'temperature', 'temperature_unit', 'oxygen_saturation',
        'height', 'weight', 'bmi', 'pain_score', 'notes', 'recorded_by',
    ];
    protected $useTimestamps = true;
}
