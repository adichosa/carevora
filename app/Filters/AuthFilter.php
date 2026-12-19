<?php

namespace App\Filters;

use App\Libraries\PageAccess;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = (int) session()->get('user_id');

        if ($userId <= 0) {
            return redirect()->to('/login');
        }

        $user = db_connect()
            ->table('users')
            ->where('id', $userId)
            ->where('status', 'active')
            ->get()
            ->getRowArray();

        if (! $user) {
            session()->destroy();

            return redirect()->to('/login');
        }

        if ((int) $user['is_super_admin'] === 1) {
            session()->set([
                'tenant_id' => null,
                'role' => 'superadmin',
                'role_id' => (int) $user['role_id'],
                'is_super_admin' => true,
                'username' => $user['username'],
                'fullname' => $user['fullname'],
                'name' => $user['fullname'],
                'email' => $user['email'],
                'access_rights' => $user['access_rights'],
            ]);

            return null;
        }

        $userTenantId = (int) ($user['tenant_id'] ?? 0);
        if ($userTenantId <= 0 || $userTenantId !== (int) session()->get('tenant_id')) {
            session()->destroy();

            return redirect()
                ->to('/login')
                ->with('error', 'Your account’s tenant assignment changed. Sign in again.');
        }

        $tenant = db_connect()
            ->table('tenants')
            ->where('id', $userTenantId)
            ->get()
            ->getRowArray();

        if (! $tenant || $tenant['status'] !== 'active') {
            session()->destroy();

            return redirect()
                ->to('/login')
                ->with('error', 'This account is unavailable.');
        }

        $role = db_connect()
            ->table('roles')
            ->select('privileges')
            ->where('id', (int) $user['role_id'])
            ->get()
            ->getRowArray();

        session()->set([
            'role' => (int) $user['role_id'] === 1 ? 'tenant_admin' : 'tenant_user',
            'role_id' => (int) $user['role_id'],
            'is_super_admin' => false,
            'username' => $user['username'],
            'fullname' => $user['fullname'],
            'name' => $user['fullname'],
            'email' => $user['email'],
            'access_rights' => $user['access_rights'],
            'role_privileges' => $role['privileges'] ?? null,
        ]);

        $pageAccess = PageAccess::tenantRoutePermission($request->getUri()->getPath(), $request->getMethod());
        if ($pageAccess !== null && ! PageAccess::can($pageAccess['form_key'], $pageAccess['write'])) {
            return redirect()->to('/')->with('error', 'You do not have permission to access this page.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
