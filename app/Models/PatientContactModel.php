<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientContactModel extends Model
{
    protected $table = 'patient_contacts';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'patient_id', 'full_name', 'relationship', 'contact_number',
        'alternate_number', 'email', 'address', 'is_primary', 'is_emergency',
        'is_guardian', 'status', 'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
}
