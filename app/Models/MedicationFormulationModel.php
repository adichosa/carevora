<?php
namespace App\Models;
use CodeIgniter\Model;
class MedicationFormulationModel extends Model { protected $table='medication_formulations'; protected $primaryKey='id'; protected $returnType='array'; protected $allowedFields=['medication_id','dosage_form','strength','route','release_type','packaging_description','status']; protected $useTimestamps=true; }
