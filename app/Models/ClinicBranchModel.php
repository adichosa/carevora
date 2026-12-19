<?php

namespace App\Models;

use CodeIgniter\Model;

class ClinicBranchModel extends Model
{
    protected $table = 'clinic_branches';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'branch_code', 'branch_name', 'email', 'phone', 'address',
        'city', 'province', 'postal_code', 'timezone', 'is_main', 'status',
    ];
    protected $useTimestamps = true;
}
