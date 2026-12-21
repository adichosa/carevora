<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientModel extends Model
{
    protected $table = 'patients';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'patient_no', 'first_name', 'middle_name', 'last_name', 'suffix',
        'birth_date', 'sex', 'civil_status', 'nationality', 'contact_number', 'email',
        'address', 'barangay', 'city', 'province', 'postal_code', 'blood_type',
        'profile_photo_path', 'status', 'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;
}
