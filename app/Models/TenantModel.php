<?php

namespace App\Models;

use CodeIgniter\Model;

class TenantModel extends Model
{
    protected $table = 'tenants';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'company_name',
        'company_code',
        'email',
        'contact_number',
        'address',
        'logo',
        'status',
        'created_by',
        'subscription_plan',
        'subscription_status',
        'subscription_expires_at',
        'logo_path',
        'letterhead_path',
        'subscription_provider',
        'provider_subscription_id',
        'subscription_cancel_at_period_end',
    ];
    protected $useTimestamps = false;
}
