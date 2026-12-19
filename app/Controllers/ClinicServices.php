<?php

namespace App\Controllers;

use App\Models\ClinicServiceModel;

class ClinicServices extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function newForTenant(int $tenantId) { return $this->new($tenantId); }
    public function createForTenant(int $tenantId) { return $this->create($tenantId); }
    public function editForTenant(int $tenantId, int $serviceId) { return $this->edit($serviceId, $tenantId); }
    public function updateForTenant(int $tenantId, int $serviceId) { return $this->update($serviceId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $serviceId) { return $this->delete($serviceId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to clinic services.');
        $model = new ClinicServiceModel();
        $builder = $model->where('tenant_id', $context['tenantId']);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') $builder->groupStart()->like('service_name', $search)->orLike('service_code', $search)->groupEnd();
        $services = $builder->orderBy('service_name', 'ASC')->paginate(10);
        return view('clinic_services/index', [
            'title' => 'Clinic services', 'services' => $services, 'pager' => $model->pager,
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'canManage' => $context['canManage'], 'search' => $search,
        ]);
    }

    public function new(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add services.');
        return view('clinic_services/form', $this->formData($context, null));
    }

    public function create(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add services.');
        $data = $this->readData();
        $errors = $this->validateServiceData($data, $context['tenantId']);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        (new ClinicServiceModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Service created.');
    }

    public function edit(int $serviceId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit services.');
        $service = (new ClinicServiceModel())->where('tenant_id', $context['tenantId'])->find($serviceId);
        if (! $service) return redirect()->to($context['routeBase'])->with('error', 'Service not found.');
        return view('clinic_services/form', $this->formData($context, $service));
    }

    public function update(int $serviceId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit services.');
        $model = new ClinicServiceModel();
        $service = $model->where('tenant_id', $context['tenantId'])->find($serviceId);
        if (! $service) return redirect()->to($context['routeBase'])->with('error', 'Service not found.');
        $data = $this->readData();
        $errors = $this->validateServiceData($data, $context['tenantId'], $serviceId);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $model->update($serviceId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Service updated.');
    }

    public function delete(int $serviceId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to delete services.');
        $model = new ClinicServiceModel();
        $service = $model->where('tenant_id', $context['tenantId'])->find($serviceId);
        if ($service) $model->delete($serviceId);
        return redirect()->to($context['routeBase'])->with($service ? 'success' : 'error', $service ? 'Service deleted.' : 'Service not found.');
    }

    private function tenantContext(?int $requestedTenantId): ?array
    {
        $isSuperAdmin = session()->get('role') === 'superadmin';
        $tenantId = $isSuperAdmin ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $isSuperAdmin && (! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        $tenant = db_connect()->table('tenants')->where('id', $tenantId)->get()->getRowArray();
        if (! $tenant) return null;
        return [
            'tenantId' => $tenantId, 'tenant' => $tenant,
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/clinic-services" : '/tenant/clinic-services',
            'canManage' => $isSuperAdmin || session()->get('role') === 'tenant_admin',
        ];
    }

    private function formData(array $context, ?array $service): array
    {
        return ['title' => $service ? 'Edit service' : 'Add service', 'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'], 'service' => $service];
    }

    private function readData(): array
    {
        return [
            'service_code' => strtoupper(trim((string) $this->request->getPost('service_code'))),
            'service_name' => trim((string) $this->request->getPost('service_name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'default_fee' => trim((string) $this->request->getPost('default_fee')),
            'duration_minutes' => (int) $this->request->getPost('duration_minutes'),
            'status' => (string) $this->request->getPost('status'),
        ];
    }

    private function validateServiceData(array $data, int $tenantId, ?int $exceptId = null): array
    {
        $errors = [];
        if ($data['service_code'] === '' || strlen($data['service_code']) > 50) $errors[] = 'Service code is required and must be 50 characters or fewer.';
        if ($data['service_name'] === '' || strlen($data['service_name']) > 150) $errors[] = 'Service name is required and must be 150 characters or fewer.';
        if (! is_numeric($data['default_fee']) || (float) $data['default_fee'] < 0 || (float) $data['default_fee'] > 9999999999.99 || ! preg_match('/^\d{1,10}(\.\d{1,2})?$/', $data['default_fee'])) $errors[] = 'Enter a fee with up to 10 whole digits and 2 decimal places.';
        if ($data['duration_minutes'] < 1 || $data['duration_minutes'] > 4294967295) $errors[] = 'Duration must be a positive number of minutes.';
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        $duplicate = db_connect()->table('clinic_services')->where('tenant_id', $tenantId)->where('service_code', $data['service_code']);
        if ($exceptId !== null) $duplicate->where('id !=', $exceptId);
        if ($duplicate->countAllResults() > 0) $errors[] = 'That service code is already in use for this tenant.';
        return $errors;
    }
}
