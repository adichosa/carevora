<?php

namespace App\Models;

use CodeIgniter\Model;

class DiagnosticRequestModel extends Model
{
    protected $table = 'diagnostic_requests';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'branch_id', 'patient_id', 'encounter_id', 'doctor_id', 'request_no', 'request_date',
        'priority', 'clinical_indication', 'special_instructions', 'status', 'requested_at', 'cancelled_at',
        'cancelled_by', 'cancellation_reason', 'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;
}
