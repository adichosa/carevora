<?php

namespace App\Models;

use CodeIgniter\Model;

class ClinicProfileModel extends Model
{
    protected $table = 'clinic_profiles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'clinic_name', 'clinic_code', 'email', 'phone', 'website',
        'address', 'city', 'province', 'postal_code', 'country_code', 'logo',
        'timezone', 'status',
    ];
    protected $useTimestamps = true;
}
