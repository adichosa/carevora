<?php
namespace App\Models;
use CodeIgniter\Model;
class MedicationCatalogModel extends Model { protected $table='medication_catalog'; protected $primaryKey='id'; protected $returnType='array'; protected $allowedFields=['generic_name','description','therapeutic_class','atc_code','catalog_status']; protected $useTimestamps=true; }
