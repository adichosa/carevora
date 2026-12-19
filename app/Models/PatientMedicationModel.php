<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientMedicationModel extends Model
{
    protected $table = 'patient_medications';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'patient_id', 'prescription_item_id', 'medication_name', 'generic_name', 'medication_type',
        'dosage', 'route', 'frequency', 'instructions', 'start_date', 'end_date', 'status',
        'prescribing_doctor_id', 'prescribed_by', 'pharmacy', 'notes', 'recorded_by',
        'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
}
