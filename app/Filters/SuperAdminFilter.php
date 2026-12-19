<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SuperAdminFilter implements FilterInterface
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
            ->where('is_super_admin', 1)
            ->where('status', 'active')
            ->get()
            ->getRowArray();

        if (! $user) {
            session()->destroy();

            return redirect()->to('/login');
        }

        $activeTenantId = (int) session()->get('active_tenant_id');
        if ($activeTenantId > 0) {
            $activeTenant = db_connect()
                ->table('tenants')
                ->where('id', $activeTenantId)
                ->where('status', 'active')
                ->get()
                ->getRowArray();

            if (! $activeTenant) {
                session()->remove(['active_tenant_id', 'active_tenant_name', 'active_tenant_code']);
                session()->setFlashdata('error', 'The selected tenant is unavailable.');
            } else {
                session()->set([
                    'active_tenant_name' => $activeTenant['company_name'],
                    'active_tenant_code' => $activeTenant['company_code'],
                ]);
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
