<?php
namespace App\Models;
use CodeIgniter\Model;
class MedicationActiveIngredientModel extends Model { protected $table='medication_active_ingredients'; protected $primaryKey='id'; protected $returnType='array'; protected $allowedFields=['ingredient_name','standardized_name','ingredient_code','description','status']; protected $useTimestamps=true; }
