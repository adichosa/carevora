<?php

namespace App\Models;

use CodeIgniter\Model;

class DiagnosticRequestItemModel extends Model
{
    protected $table = 'diagnostic_request_items';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'diagnostic_request_id', 'diagnostic_test_id', 'test_name_snapshot', 'test_code_snapshot',
        'specimen_type', 'collection_instructions', 'priority', 'status', 'notes',
    ];
    protected $useTimestamps = true;
}
