<?php

namespace App\Controllers;

use App\Libraries\PageAccess;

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
        $canManageUsers = PageAccess::can('manage_users', true);
        $canViewUsers = PageAccess::can('manage_users');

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
