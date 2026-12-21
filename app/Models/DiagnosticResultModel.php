<?php

namespace App\Models;

use CodeIgniter\Model;

class DiagnosticResultModel extends Model
{
    protected $table = 'diagnostic_results';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'diagnostic_request_id', 'diagnostic_request_item_id', 'patient_id', 'encounter_id',
        'version_number', 'amends_result_id', 'amendment_reason', 'result_type', 'result_value', 'numeric_value',
        'result_unit', 'reference_range', 'abnormal_flag', 'interpretation', 'performed_at', 'recorded_by',
        'reviewed_by', 'verified_by', 'verified_at', 'clinician_reviewed_by', 'clinician_reviewed_at',
        'patient_portal_released_at', 'patient_portal_released_by', 'status', 'rejection_reason',
    ];
    protected $useTimestamps = true;
}
