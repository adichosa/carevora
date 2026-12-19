<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'username',
        'fullname',
        'name_suffix',
        'title_prefix',
        'title_suffix',
        'position',
        'email',
        'password',
        'role_id',
        'status',
        'access_rights',
        'extra',
        'tenant_id',
        'is_super_admin',
        'created_by',
        'updated_by',
    ];
    protected $useTimestamps = true;
    protected $beforeInsert = ['hashPassword'];

    protected function hashPassword(array $data): array
    {
        if (isset($data['data']['password'])) {
            $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
        }

        return $data;
    }
}
