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
        'holiday_type', 'doctor_id', 'restricted_start_time', 'restricted_end_time', 'opening_time', 'closing_time',
    ];
    protected $useTimestamps = true;
}
