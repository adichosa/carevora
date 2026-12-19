<?php

namespace App\Models;

use CodeIgniter\Model;

class AppointmentTypeModel extends Model
{
    protected $table = 'appointment_types';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'type_name', 'description', 'default_duration', 'status',
    ];
    protected $useTimestamps = false;
}
