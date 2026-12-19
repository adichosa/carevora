<?php
namespace App\Models;
use CodeIgniter\Model;
class MedicationBrandModel extends Model { protected $table='medication_brands'; protected $primaryKey='id'; protected $returnType='array'; protected $allowedFields=['brand_name','manufacturer','country_of_origin','description','status']; protected $useTimestamps=true; }
