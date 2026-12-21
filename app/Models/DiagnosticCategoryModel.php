<?php

namespace App\Models;

use CodeIgniter\Model;

class DiagnosticCategoryModel extends Model
{
    protected $table = 'diagnostic_categories';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['category_name', 'category_code', 'description', 'status'];
    protected $useTimestamps = true;
}
