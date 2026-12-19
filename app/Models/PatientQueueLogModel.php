<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientQueueLogModel extends Model
{
    protected $table = 'patient_queue_logs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'queue_id', 'previous_status', 'new_status', 'action_notes', 'performed_by', 'performed_at',
    ];
    protected $useTimestamps = false;
}
