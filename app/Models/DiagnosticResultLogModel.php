<?php

namespace App\Models;

use CodeIgniter\Model;

class DiagnosticResultLogModel extends Model
{
    protected $table = 'diagnostic_result_logs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['tenant_id', 'diagnostic_result_id', 'action', 'previous_value', 'new_value', 'reason', 'actor_id', 'occurred_at'];
    protected $useTimestamps = false;
}
