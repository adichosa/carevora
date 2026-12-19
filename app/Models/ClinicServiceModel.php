<?php

namespace App\Models;

use CodeIgniter\Model;

class ClinicServiceModel extends Model
{
    protected $table = 'clinic_services';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'service_code', 'service_name', 'description',
        'default_fee', 'duration_minutes', 'status',
    ];
    protected $useTimestamps = true;
}
