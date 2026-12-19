<?php

namespace App\Models;

use CodeIgniter\Model;

class DoctorProfileModel extends Model
{
    protected $table = 'doctor_profiles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'user_id', 'specialty_id', 'doctor_code', 'first_name',
        'middle_name', 'last_name', 'suffix', 'license_number', 'email',
        'contact_number', 'status',
    ];
    protected $useTimestamps = true;
}
