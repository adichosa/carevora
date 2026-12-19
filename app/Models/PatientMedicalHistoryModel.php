<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientMedicalHistoryModel extends Model
{
    protected $table = 'patient_medical_history';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'patient_id', 'history_type', 'condition_name', 'description',
        'diagnosed_date', 'resolved_date', 'status', 'treatment', 'notes',
        'recorded_by', 'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
}
