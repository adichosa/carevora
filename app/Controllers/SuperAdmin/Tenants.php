<?php

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;
use App\Models\TenantModel;

class Tenants extends BaseController
{
    public function index()
    {
        $tenants = (new TenantModel())
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('superadmin/tenants/index', [
            'title' => 'Tenant management',
            'tenants' => $tenants,
        ]);
    }

    public function new()
    {
        return view('superadmin/tenants/form', [
            'title' => 'Register new tenant',
            'tenant' => null,
        ]);
    }

    public function create()
    {
        $data = [
            'company_name' => trim((string) $this->request->getPost('company_name')),
            'company_code' => strtoupper(trim((string) $this->request->getPost('company_code'))),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'contact_number' => trim((string) $this->request->getPost('contact_number')),
            'address' => trim((string) $this->request->getPost('address')),
        ];
        $errors = $this->validateTenantData($data, true);

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $data += [
            'status' => 'active',
            'created_by' => session()->get('user_id'),
            'subscription_plan' => config('SubscriptionPlans')->plans['starter']['name'],
            'subscription_status' => 'trialing',
            'subscription_expires_at' => date('Y-m-d', strtotime('+' . config('SubscriptionPlans')->trialDays . ' days')),
        ];

        (new TenantModel())->insert($data);

        return redirect()
            ->to('/superadmin/tenants')
            ->with('success', 'Tenant successfully registered.');
    }

    public function edit(int $tenantId)
    {
        $tenant = (new TenantModel())->find($tenantId);

        if (! $tenant) {
            return redirect()->to('/superadmin/tenants')->with('error', 'Tenant not found.');
        }

        return view('superadmin/tenants/form', [
            'title' => 'Edit tenant',
            'tenant' => $tenant,
        ]);
    }

    public function update(int $tenantId)
    {
        $model = new TenantModel();
        $tenant = $model->find($tenantId);

        if (! $tenant) {
            return redirect()->to('/superadmin/tenants')->with('error', 'Tenant not found.');
        }

        $data = [
            'company_name' => trim((string) $this->request->getPost('company_name')),
            'company_code' => strtoupper(trim((string) $this->request->getPost('company_code'))),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'contact_number' => trim((string) $this->request->getPost('contact_number')),
            'address' => trim((string) $this->request->getPost('address')),
        ];
        $errors = $this->validateTenantData($data, false, $tenantId);

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $data['email'] = $data['email'] ?: '';
        $data['contact_number'] = $data['contact_number'] ?: null;
        $data['address'] = $data['address'] ?: null;
        $model->update($tenantId, $data);

        return redirect()
            ->to('/superadmin/tenants')
            ->with('success', 'Tenant successfully updated.');
    }

    public function toggle(int $tenantId)
    {
        $model = new TenantModel();
        $tenant = $model->find($tenantId);

        if (! $tenant) {
            return redirect()->to('/superadmin/tenants')->with('error', 'Tenant not found.');
        }

        $newStatus = $tenant['status'] === 'active' ? 'inactive' : 'active';
        $model->update($tenantId, ['status' => $newStatus]);

        if ($newStatus !== 'active' && (int) session()->get('active_tenant_id') === $tenantId) {
            session()->remove(['active_tenant_id', 'active_tenant_name', 'active_tenant_code']);
        }

        return redirect()->to('/superadmin/tenants')->with('success', 'Tenant status updated.');
    }

    public function manage(int $tenantId)
    {
        $tenant = (new TenantModel())
            ->where('status', 'active')
            ->find($tenantId);

        if (! $tenant) {
            return redirect()
                ->to('/superadmin/tenants')
                ->with('error', 'Tenant not found or is not active.');
        }

        session()->set([
            'active_tenant_id' => (int) $tenant['id'],
            'active_tenant_name' => $tenant['company_name'],
            'active_tenant_code' => $tenant['company_code'],
        ]);

        return redirect()
            ->to('/dashboard')
            ->with('success', 'Now managing ' . $tenant['company_name'] . '.');
    }

    public function exitManage()
    {
        session()->remove([
            'active_tenant_id',
            'active_tenant_name',
            'active_tenant_code',
        ]);

        return redirect()
            ->to('/superadmin')
            ->with('success', 'You have exited the tenant workspace.');
    }

    private function validateTenantData(array $data, bool $isNew, ?int $tenantId = null): array
    {
        $errors = [];
        if ($data['company_name'] === '' || strlen($data['company_name']) > 150) {
            $errors[] = 'Company name is required and must be 150 characters or fewer.';
        }
        if ($data['company_code'] === '' || strlen($data['company_code']) > 50) {
            $errors[] = 'Company code is required and must be 50 characters or fewer.';
        }
        if ($data['email'] !== '' && (! filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100)) {
            $errors[] = 'Enter a valid email address up to 100 characters.';
        }
        if (strlen($data['contact_number']) > 30) {
            $errors[] = 'Contact number must be 30 characters or fewer.';
        }
        if ($isNew || $tenantId !== null) {
            $query = db_connect()
                ->table('tenants')
                ->where('company_code', $data['company_code']);
            if ($tenantId !== null) {
                $query->where('id !=', $tenantId);
            }
            if ($query->countAllResults() > 0) {
                $errors[] = 'Company code already exists.';
            }
        }

        return $errors;
    }
}
