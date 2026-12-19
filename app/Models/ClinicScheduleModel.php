<?php

namespace App\Models;

use CodeIgniter\Model;

class ClinicScheduleModel extends Model
{
    protected $table = 'clinic_schedules';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'branch_id', 'day_of_week', 'opening_time', 'closing_time', 'is_closed',
    ];
    protected $useTimestamps = true;
}
