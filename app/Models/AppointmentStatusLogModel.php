<?php

namespace App\Models;

use CodeIgniter\Model;

class AppointmentStatusLogModel extends Model
{
    protected $table = 'appointment_status_logs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['tenant_id', 'appointment_id', 'action', 'old_status', 'new_status', 'actor_type', 'actor_id', 'details', 'occurred_at'];
    protected $useTimestamps = false;
}
