<?php

namespace App\Controllers;

class Home extends BaseController
{
    use TenantContextTrait;

    public function index()
    {
        if (session()->get('role') === 'superadmin') {
            if ($this->currentTenantId() <= 0) {
                return redirect()->to('/superadmin');
            }
        }

        $tenantId = $this->currentTenantId();
        $tenant = $this->currentTenant();
        if (! $tenant) {
            return $this->invalidTenantResponse();
        }

        $database = db_connect();
        $totalUsers = $database->table('users')
            ->where('tenant_id', $tenantId)
            ->where('is_super_admin', 0)
            ->countAllResults();
        $activeUsers = $database->table('users')
            ->where('tenant_id', $tenantId)
            ->where('is_super_admin', 0)
            ->where('status', 'active')
            ->countAllResults();
        $loginCount = $database->table('login_logs')->where('tenant_id', $tenantId)->countAllResults();
        $formCount = $database->table('forms')->countAllResults();
        $canManageUsers = in_array((int) session()->get('role_id'), [1, 4], true);
        $canViewUsers = $canManageUsers;
        $accessRights = session()->get('access_rights');
        if (is_string($accessRights)) {
            $accessRights = @unserialize($accessRights, ['allowed_classes' => false]);
        }
        if (! $canManageUsers && is_array($accessRights)) {
            foreach ($accessRights as $right) {
                $right = (array) $right;
                if (
                    ($right['form'] ?? '') === 'Manage Users'
                    && in_array($right['access_right'] ?? '', ['read', 'read/write'], true)
                ) {
                    $canViewUsers = true;
                    if (($right['access_right'] ?? '') === 'read/write') {
                        $canManageUsers = true;
                    }
                }
            }
        }

        return view('tenant/dashboard', [
            'title' => 'Dashboard',
            'tenant' => $tenant,
            'isManagingTenant' => session()->get('role') === 'superadmin',
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'loginCount' => $loginCount,
            'formCount' => $formCount,
            'canManageUsers' => $canManageUsers,
            'canViewUsers' => $canViewUsers,
        ]);
    }
}
