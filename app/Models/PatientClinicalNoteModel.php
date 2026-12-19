<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientClinicalNoteModel extends Model
{
    protected $table = 'patient_clinical_notes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'encounter_id', 'patient_id', 'doctor_id', 'amends_note_id', 'note_type',
        'subjective', 'objective', 'assessment', 'plan', 'examination_findings', 'amendment_reason',
        'note_status', 'signed_at', 'signed_by',
    ];
    protected $useTimestamps = true;
}
