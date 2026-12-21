<?php

namespace App\Models;

use CodeIgniter\Model;

class DiagnosticResultAttachmentModel extends Model
{
    protected $table = 'diagnostic_result_attachments';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['tenant_id', 'diagnostic_result_id', 'file_name', 'stored_file_name', 'file_path', 'mime_type', 'file_size', 'uploaded_by', 'uploaded_at'];
    protected $useTimestamps = false;
}
