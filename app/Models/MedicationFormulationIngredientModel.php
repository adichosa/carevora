<?php
namespace App\Models;
use CodeIgniter\Model;
class MedicationFormulationIngredientModel extends Model { protected $table='medication_formulation_ingredients'; protected $primaryKey='id'; protected $returnType='array'; protected $allowedFields=['formulation_id','ingredient_id','ingredient_amount','amount_unit']; protected $useTimestamps=false; }
