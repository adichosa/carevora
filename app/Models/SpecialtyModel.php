<?php

namespace App\Models;

use CodeIgniter\Model;

class SpecialtyModel extends Model
{
    protected $table = 'specialties';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'specialty_name', 'specialty_code', 'description', 'status',
    ];
    protected $useTimestamps = false;
}
