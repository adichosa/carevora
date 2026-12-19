<?php

namespace App\Controllers;

use App\Models\ClinicBranchModel;

class ClinicBranches extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function newForTenant(int $tenantId) { return $this->new($tenantId); }
    public function createForTenant(int $tenantId) { return $this->create($tenantId); }
    public function editForTenant(int $tenantId, int $branchId) { return $this->edit($branchId, $tenantId); }
    public function updateForTenant(int $tenantId, int $branchId) { return $this->update($branchId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $branchId) { return $this->delete($branchId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to clinic branches.');

        $model = new ClinicBranchModel();
        $query = trim((string) $this->request->getGet('search'));
        $builder = $model->where('tenant_id', $context['tenantId']);
        if ($query !== '') {
            $builder->groupStart()->like('branch_name', $query)->orLike('branch_code', $query)->orLike('email', $query)->groupEnd();
        }
        $branches = $builder->orderBy('is_main', 'DESC')->orderBy('branch_name', 'ASC')->paginate(10);

        return view('clinic_branches/index', [
            'title' => 'Clinic branches', 'branches' => $branches, 'pager' => $model->pager,
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'canManage' => $context['canManage'], 'search' => $query,
        ]);
    }

    public function new(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add branches.');
        return view('clinic_branches/form', $this->formData($context, null));
    }

    public function create(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add branches.');
        $data = $this->readData();
        $errors = $this->validateBranchData($data, $context['tenantId']);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        (new ClinicBranchModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Branch created successfully.');
    }

    public function edit(int $branchId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit branches.');
        $branch = (new ClinicBranchModel())->where('tenant_id', $context['tenantId'])->find($branchId);
        if (! $branch) return redirect()->to($context['routeBase'])->with('error', 'Branch not found.');
        return view('clinic_branches/form', $this->formData($context, $branch));
    }

    public function update(int $branchId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit branches.');
        $model = new ClinicBranchModel();
        $branch = $model->where('tenant_id', $context['tenantId'])->find($branchId);
        if (! $branch) return redirect()->to($context['routeBase'])->with('error', 'Branch not found.');
        $data = $this->readData();
        $errors = $this->validateBranchData($data, $context['tenantId'], $branchId);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $model->update($branchId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Branch updated successfully.');
    }

    public function delete(int $branchId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to delete branches.');
        $model = new ClinicBranchModel();
        $branch = $model->where('tenant_id', $context['tenantId'])->find($branchId);
        if ($branch) $model->delete($branchId);
        return redirect()->to($context['routeBase'])->with($branch ? 'success' : 'error', $branch ? 'Branch deleted.' : 'Branch not found.');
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
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/clinic-branches" : '/tenant/clinic-branches',
            'canManage' => $isSuperAdmin || session()->get('role') === 'tenant_admin',
        ];
    }

    private function formData(array $context, ?array $branch): array
    {
        return ['title' => $branch ? 'Edit branch' : 'Add branch', 'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'], 'branch' => $branch];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['branch_code', 'branch_name', 'email', 'phone', 'address', 'city', 'province', 'postal_code', 'timezone', 'status'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['branch_code'] = strtoupper((string) ($data['branch_code'] ?? ''));
        $data['branch_name'] = (string) ($data['branch_name'] ?? '');
        $data['email'] = $data['email'] === null ? null : strtolower($data['email']);
        $data['timezone'] = (string) ($data['timezone'] ?? '');
        $data['status'] = (string) ($data['status'] ?? '');
        $data['is_main'] = $this->request->getPost('is_main') === '1' ? 1 : 0;
        return $data;
    }

    private function validateBranchData(array $data, int $tenantId, ?int $exceptId = null): array
    {
        $errors = [];
        if ($data['branch_code'] === '' || strlen($data['branch_code']) > 50) $errors[] = 'Branch code is required and must be 50 characters or fewer.';
        if ($data['branch_name'] === '' || strlen($data['branch_name']) > 150) $errors[] = 'Branch name is required and must be 150 characters or fewer.';
        if ($data['email'] !== null && (! filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150)) $errors[] = 'Enter a valid email address of 150 characters or fewer.';
        foreach (['phone' => 30, 'city' => 100, 'province' => 100, 'postal_code' => 20] as $field => $max) {
            if ($data[$field] !== null && strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be {$max} characters or fewer.";
        }
        if (! in_array($data['timezone'], \DateTimeZone::listIdentifiers(), true)) $errors[] = 'Choose a valid timezone.';
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        $duplicate = db_connect()->table('clinic_branches')->where('tenant_id', $tenantId)->where('branch_code', $data['branch_code']);
        if ($exceptId !== null) $duplicate->where('id !=', $exceptId);
        if ($duplicate->countAllResults() > 0) $errors[] = 'That branch code is already in use for this tenant.';
        return $errors;
    }
}
