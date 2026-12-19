<?php

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;
use App\Models\UserModel;

class Users extends BaseController
{
    public function index()
    {
        $users = db_connect()
            ->table('users')
            ->select('users.id, users.fullname, users.username, users.email, users.role_id, users.status, users.tenant_id, users.is_super_admin, roles.name AS role_name, tenants.company_name')
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->join('tenants', 'tenants.id = users.tenant_id', 'left')
            ->where('users.is_super_admin', 0)
            ->orderBy('users.fullname', 'ASC')
            ->get()
            ->getResultArray();

        return view('superadmin/users/index', [
            'title' => 'Manage users',
            'users' => $users,
        ]);
    }

    public function toggle(int $userId)
    {
        $model = new UserModel();
        $user = $model->find($userId);

        if (
            $user
            && (int) $user['is_super_admin'] === 0
            && (int) $user['id'] !== (int) session()->get('user_id')
        ) {
            $model->update($userId, [
                'status' => $user['status'] === 'active' ? 'inactive' : 'active',
                'updated_by' => session()->get('user_id'),
            ]);
        }

        return redirect()->to('/superadmin/users');
    }
}
