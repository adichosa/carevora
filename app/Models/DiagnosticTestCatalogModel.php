<?php

namespace App\Models;

use CodeIgniter\Model;

class DiagnosticTestCatalogModel extends Model
{
    protected $table = 'diagnostic_test_catalog';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'category_id', 'test_code', 'test_name', 'description', 'test_type', 'specimen_type',
        'result_type', 'result_unit', 'reference_range', 'turnaround_minutes', 'requires_fasting', 'status',
    ];
    protected $useTimestamps = true;
}
