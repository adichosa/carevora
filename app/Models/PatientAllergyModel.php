<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientAllergyModel extends Model
{
    protected $table = 'patient_allergies';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'patient_id', 'allergen', 'allergy_type', 'reaction', 'severity',
        'onset_date', 'status', 'treatment', 'notes', 'recorded_by', 'created_by',
        'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
}
