<?php

namespace App\Controllers;

use App\Models\AppointmentTypeModel;

class AppointmentTypes extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function newForTenant(int $tenantId) { return $this->new($tenantId); }
    public function createForTenant(int $tenantId) { return $this->create($tenantId); }
    public function editForTenant(int $tenantId, int $typeId) { return $this->edit($typeId, $tenantId); }
    public function updateForTenant(int $tenantId, int $typeId) { return $this->update($typeId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $typeId) { return $this->delete($typeId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to appointment types.');
        $model = new AppointmentTypeModel();
        $builder = $model->where('tenant_id', $context['tenantId']);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') $builder->groupStart()->like('type_name', $search)->orLike('description', $search)->groupEnd();
        $types = $builder->orderBy('type_name', 'ASC')->paginate(10);
        return view('appointment_types/index', [
            'title' => 'Appointment types', 'types' => $types, 'pager' => $model->pager,
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'canManage' => $context['canManage'], 'search' => $search,
        ]);
    }

    public function new(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add appointment types.');
        return view('appointment_types/form', $this->formData($context, null));
    }

    public function create(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add appointment types.');
        $data = $this->readData();
        $errors = $this->validateTypeData($data, $context['tenantId']);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        (new AppointmentTypeModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Appointment type created.');
    }

    public function edit(int $typeId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit appointment types.');
        $type = (new AppointmentTypeModel())->where('tenant_id', $context['tenantId'])->find($typeId);
        if (! $type) return redirect()->to($context['routeBase'])->with('error', 'Appointment type not found.');
        return view('appointment_types/form', $this->formData($context, $type));
    }

    public function update(int $typeId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit appointment types.');
        $model = new AppointmentTypeModel();
        $type = $model->where('tenant_id', $context['tenantId'])->find($typeId);
        if (! $type) return redirect()->to($context['routeBase'])->with('error', 'Appointment type not found.');
        $data = $this->readData();
        $errors = $this->validateTypeData($data, $context['tenantId'], $typeId);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $model->update($typeId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Appointment type updated.');
    }

    public function delete(int $typeId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to delete appointment types.');
        $model = new AppointmentTypeModel();
        $type = $model->where('tenant_id', $context['tenantId'])->find($typeId);
        if ($type) $model->delete($typeId);
        return redirect()->to($context['routeBase'])->with($type ? 'success' : 'error', $type ? 'Appointment type deleted.' : 'Appointment type not found.');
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
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/appointment-types" : '/tenant/appointment-types',
            'canManage' => $isSuperAdmin || session()->get('role') === 'tenant_admin',
        ];
    }

    private function formData(array $context, ?array $type): array
    {
        return ['title' => $type ? 'Edit appointment type' : 'Add appointment type', 'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'], 'type' => $type];
    }

    private function readData(): array
    {
        return [
            'type_name' => trim((string) $this->request->getPost('type_name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'default_duration' => (int) $this->request->getPost('default_duration'),
            'status' => (string) $this->request->getPost('status'),
        ];
    }

    private function validateTypeData(array $data, int $tenantId, ?int $exceptId = null): array
    {
        $errors = [];
        if ($data['type_name'] === '' || strlen($data['type_name']) > 100) $errors[] = 'Type name is required and must be 100 characters or fewer.';
        if ($data['default_duration'] < 1 || $data['default_duration'] > 4294967295) $errors[] = 'Default duration must be a positive number of minutes.';
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        $duplicate = db_connect()->table('appointment_types')->where('tenant_id', $tenantId)->where('type_name', $data['type_name']);
        if ($exceptId !== null) $duplicate->where('id !=', $exceptId);
        if ($duplicate->countAllResults() > 0) $errors[] = 'That appointment type already exists for this tenant.';
        return $errors;
    }
}
