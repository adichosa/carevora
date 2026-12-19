<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientConsentModel extends Model
{
    protected $table = 'patient_consents';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'patient_id', 'consent_type', 'consent_title', 'consent_description',
        'consent_version', 'consent_status', 'consent_date', 'expiry_date', 'revoked_at',
        'consent_method', 'representative_name', 'representative_relationship', 'witness_name',
        'document_id', 'ip_address', 'user_agent', 'notes', 'recorded_by', 'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;
}
