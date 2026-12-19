<?php

namespace App\Controllers;

use App\Models\ClinicProfileModel;

class ClinicProfiles extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function newForTenant(int $tenantId) { return $this->new($tenantId); }
    public function createForTenant(int $tenantId) { return $this->create($tenantId); }
    public function editForTenant(int $tenantId, int $profileId) { return $this->edit($profileId, $tenantId); }
    public function updateForTenant(int $tenantId, int $profileId) { return $this->update($profileId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $profileId) { return $this->delete($profileId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to this clinic profile.');

        $model = new ClinicProfileModel();
        $profiles = $model->where('tenant_id', $context['tenantId'])
            ->orderBy('clinic_name', 'ASC')->paginate(10);

        return view('clinic_profiles/index', [
            'title' => 'Clinic profile', 'profiles' => $profiles, 'pager' => $model->pager,
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'canManage' => $context['canManage'],
        ]);
    }

    public function new(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add a clinic profile.');
        if ((new ClinicProfileModel())->where('tenant_id', $context['tenantId'])->first()) {
            return redirect()->to($context['routeBase'])->with('error', 'This tenant already has a clinic profile.');
        }
        return view('clinic_profiles/form', $this->formData($context, null));
    }

    public function create(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add a clinic profile.');
        if ((new ClinicProfileModel())->where('tenant_id', $context['tenantId'])->first()) {
            return redirect()->to($context['routeBase'])->with('error', 'This tenant already has a clinic profile.');
        }
        $data = $this->readData();
        $errors = $this->validateProfileData($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        (new ClinicProfileModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Clinic profile created successfully.');
    }

    public function edit(int $profileId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit this clinic profile.');
        $profile = (new ClinicProfileModel())->where('tenant_id', $context['tenantId'])->find($profileId);
        if (! $profile) return redirect()->to($context['routeBase'])->with('error', 'Clinic profile not found.');
        return view('clinic_profiles/form', $this->formData($context, $profile));
    }

    public function update(int $profileId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit this clinic profile.');
        $model = new ClinicProfileModel();
        $profile = $model->where('tenant_id', $context['tenantId'])->find($profileId);
        if (! $profile) return redirect()->to($context['routeBase'])->with('error', 'Clinic profile not found.');
        $data = $this->readData();
        $errors = $this->validateProfileData($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $model->update($profileId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Clinic profile updated successfully.');
    }

    public function delete(int $profileId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to delete this clinic profile.');
        $model = new ClinicProfileModel();
        $profile = $model->where('tenant_id', $context['tenantId'])->find($profileId);
        if ($profile) $model->delete($profileId);
        return redirect()->to($context['routeBase'])->with($profile ? 'success' : 'error', $profile ? 'Clinic profile deleted.' : 'Clinic profile not found.');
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
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/clinic-profile" : '/tenant/clinic-profile',
            'canManage' => $isSuperAdmin || session()->get('role') === 'tenant_admin',
        ];
    }

    private function formData(array $context, ?array $profile): array
    {
        return ['title' => $profile ? 'Edit clinic profile' : 'Add clinic profile', 'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'], 'profile' => $profile];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['clinic_name', 'clinic_code', 'email', 'phone', 'website', 'address', 'city', 'province', 'postal_code', 'country_code', 'logo', 'timezone', 'status'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['clinic_name'] = (string) ($data['clinic_name'] ?? '');
        $data['clinic_code'] = strtoupper((string) ($data['clinic_code'] ?? ''));
        $data['country_code'] = strtoupper((string) ($data['country_code'] ?? ''));
        $data['status'] = (string) ($data['status'] ?? '');
        $data['timezone'] = (string) ($data['timezone'] ?? '');
        return $data;
    }

    private function validateProfileData(array $data): array
    {
        $errors = [];
        if ($data['clinic_name'] === '' || strlen($data['clinic_name']) > 200) $errors[] = 'Clinic name is required and must be 200 characters or fewer.';
        if ($data['clinic_code'] === '' || strlen($data['clinic_code']) > 50) $errors[] = 'Clinic code is required and must be 50 characters or fewer.';
        if ($data['email'] !== null && (! filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150)) $errors[] = 'Enter a valid email address of 150 characters or fewer.';
        foreach (['phone' => 30, 'website' => 255, 'city' => 100, 'province' => 100, 'postal_code' => 20, 'logo' => 255] as $field => $max) {
            if ($data[$field] !== null && strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be {$max} characters or fewer.";
        }
        if ($data['website'] !== null && filter_var($data['website'], FILTER_VALIDATE_URL) === false) $errors[] = 'Enter a valid website URL including https://.';
        if (strlen((string) ($data['address'] ?? '')) > 65535) $errors[] = 'Address is too long.';
        if (strlen((string) ($data['country_code'] ?? '')) !== 2) $errors[] = 'Country code must be exactly two letters.';
        if ($data['timezone'] === '' || ! in_array($data['timezone'], \DateTimeZone::listIdentifiers(), true)) $errors[] = 'Choose a valid timezone.';
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        return $errors;
    }
}
