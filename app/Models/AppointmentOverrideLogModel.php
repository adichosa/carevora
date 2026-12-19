<?php

namespace App\Models;

use CodeIgniter\Model;

class AppointmentOverrideLogModel extends Model
{
    protected $table = 'appointment_override_logs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'appointment_id', 'restriction_type', 'restriction_details',
        'override_reason', 'overridden_by', 'overridden_at',
    ];
    protected $useTimestamps = false;
}
