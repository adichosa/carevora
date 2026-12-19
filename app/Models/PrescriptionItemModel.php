<?php

namespace App\Models;

use CodeIgniter\Model;

class PrescriptionItemModel extends Model
{
    protected $table = 'prescription_items';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'tenant_id', 'prescription_id', 'medication_id', 'formulation_id', 'brand_formulation_id', 'ingredient_snapshot', 'generic_name', 'brand_name', 'dosage_form', 'strength',
        'dose', 'dose_unit', 'route', 'frequency', 'frequency_instructions', 'duration_value', 'duration_unit',
        'quantity', 'quantity_unit', 'refills', 'is_prn', 'prn_reason', 'start_date', 'end_date', 'patient_instructions',
        'substitution_allowed', 'status', 'cancellation_reason', 'dispensed_quantity', 'dispensed_at', 'dispensed_by',
        'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
}
