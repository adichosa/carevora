<?php

namespace App\Controllers;

trait TenantContextTrait
{
    protected function currentTenantId(): int
    {
        if (session()->get('role') === 'superadmin') {
            return (int) session()->get('active_tenant_id');
        }

        return (int) session()->get('tenant_id');
    }

    protected function currentTenant(): ?array
    {
        $tenantId = $this->currentTenantId();
        if ($tenantId <= 0) {
            return null;
        }

        return db_connect()
            ->table('tenants')
            ->where('id', $tenantId)
            ->where('status', 'active')
            ->get()
            ->getRowArray();
    }

    protected function invalidTenantResponse()
    {
        if (session()->get('role') === 'superadmin') {
            session()->remove(['active_tenant_id', 'active_tenant_name', 'active_tenant_code']);

            return redirect()
                ->to('/superadmin')
                ->with('error', 'The selected tenant is unavailable.');
        }

        session()->destroy();

        return redirect()
            ->to('/login')
            ->with('error', 'Your tenant workspace is unavailable.');
    }
}
