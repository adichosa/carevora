<?php
namespace App\Models;
use CodeIgniter\Model;
class MedicationBrandFormulationModel extends Model { protected $table='medication_brand_formulations'; protected $primaryKey='id'; protected $returnType='array'; protected $allowedFields=['brand_id','formulation_id','product_code','status']; protected $useTimestamps=true; }
