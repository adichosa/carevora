<?php

namespace App\Models;

use CodeIgniter\Model;

class PrescriptionModel extends Model
{
    protected $table = 'prescriptions';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'tenant_id', 'branch_id', 'patient_id', 'encounter_id', 'doctor_id', 'prescription_no', 'prescription_date',
        'valid_until', 'status', 'clinical_notes', 'pharmacy_notes', 'allergy_reviewed_at', 'allergy_reviewed_by',
        'signed_at', 'signed_by', 'fulfilled_at', 'fulfilled_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason',
        'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
}
