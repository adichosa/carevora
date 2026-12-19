<?php

namespace App\Models;

use CodeIgniter\Model;

class ClinicHolidayModel extends Model
{
    protected $table = 'clinic_holidays';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'branch_id', 'holiday_name', 'holiday_date', 'is_recurring', 'status',
    ];
    protected $useTimestamps = true;
}
