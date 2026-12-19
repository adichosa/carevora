<?php

namespace App\Models;

use CodeIgniter\Model;

class DoctorBranchModel extends Model
{
    protected $table = 'doctor_branch';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'doctor_id', 'branch_id', 'is_primary', 'status',
    ];
    protected $useTimestamps = false;
}
