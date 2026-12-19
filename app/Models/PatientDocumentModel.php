<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientDocumentModel extends Model
{
    protected $table = 'patient_documents';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'patient_id', 'document_type', 'document_title', 'description',
        'original_filename', 'stored_filename', 'file_path', 'file_extension', 'mime_type',
        'file_size', 'document_date', 'expiry_date', 'visibility', 'status', 'uploaded_by',
        'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
}
