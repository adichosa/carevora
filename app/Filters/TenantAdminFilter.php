<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class TenantAdminFilter implements FilterInterface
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
            return null;
        }

        if ((int) $user['role_id'] !== 1 || (int) $user['tenant_id'] !== (int) session()->get('tenant_id')) {
            return redirect()
                ->to('/')
                ->with('error', 'You do not have access to team administration.');
        }

        $tenant = db_connect()
            ->table('tenants')
            ->where('id', $user['tenant_id'])
            ->where('status', 'active')
            ->countAllResults();

        if ($tenant === 0) {
            session()->destroy();

            return redirect()
                ->to('/login')
                ->with('error', 'This account is unavailable.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
