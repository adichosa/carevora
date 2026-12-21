<?php

namespace App\Controllers;

use App\Models\DoctorProfileModel;
use App\Models\SpecialtyModel;

class DoctorProfiles extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function newForTenant(int $tenantId) { return $this->new($tenantId); }
    public function createForTenant(int $tenantId) { return $this->create($tenantId); }
    public function editForTenant(int $tenantId, int $doctorId) { return $this->edit($doctorId, $tenantId); }
    public function updateForTenant(int $tenantId, int $doctorId) { return $this->update($doctorId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $doctorId) { return $this->delete($doctorId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to doctor profiles.');
        $model = new DoctorProfileModel();
        $builder = $model->select('doctor_profiles.*, specialties.specialty_name, users.fullname AS linked_user_name')
            ->join('specialties', 'specialties.id = doctor_profiles.specialty_id', 'left')
            ->join('users', 'users.id = doctor_profiles.user_id AND users.tenant_id = doctor_profiles.tenant_id', 'left')
            ->where('doctor_profiles.tenant_id', $context['tenantId']);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') {
            $builder->groupStart()->like('doctor_profiles.doctor_code', $search)
                ->orLike('doctor_profiles.first_name', $search)->orLike('doctor_profiles.middle_name', $search)
                ->orLike('doctor_profiles.last_name', $search)->orLike('doctor_profiles.email', $search)
                ->groupEnd();
        }
        $doctors = $builder->orderBy('doctor_profiles.last_name', 'ASC')->orderBy('doctor_profiles.first_name', 'ASC')->paginate(10);
        return view('doctors/index', [
            'title' => 'Doctor profiles', 'doctors' => $doctors, 'pager' => $model->pager,
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'canManage' => $context['canManage'], 'search' => $search,
        ]);
    }

    public function new(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add doctor profiles.');
        return view('doctors/form', $this->formData($context, null));
    }

    public function create(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add doctor profiles.');
        $data = $this->readData();
        $errors = $this->validateDoctorData($data, $context['tenantId']);
        $branchIds = $this->readBranchIds($context['tenantId'], $errors);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        $db = db_connect();
        $db->transStart();
        $doctorId = (new DoctorProfileModel())->insert($data, true);
        $this->saveBranchAssignments($context['tenantId'], $doctorId, $branchIds);
        $db->transComplete();
        if ($db->transStatus() === false) return redirect()->back()->withInput()->with('error', 'Doctor profile could not be saved. Please try again.');
        return redirect()->to($context['routeBase'])->with('success', 'Doctor profile created.');
    }

    public function edit(int $doctorId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit doctor profiles.');
        $doctor = (new DoctorProfileModel())->where('tenant_id', $context['tenantId'])->find($doctorId);
        if (! $doctor) return redirect()->to($context['routeBase'])->with('error', 'Doctor profile not found.');
        $data = $this->formData($context, $doctor);
        $data['selectedBranchIds'] = array_map('intval', array_column(db_connect()->table('doctor_branch')->select('branch_id')->where('tenant_id', $context['tenantId'])->where('doctor_id', $doctorId)->where('status', 'active')->get()->getResultArray(), 'branch_id'));
        return view('doctors/form', $data);
    }

    public function update(int $doctorId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit doctor profiles.');
        $model = new DoctorProfileModel();
        $doctor = $model->where('tenant_id', $context['tenantId'])->find($doctorId);
        if (! $doctor) return redirect()->to($context['routeBase'])->with('error', 'Doctor profile not found.');
        $data = $this->readData();
        $errors = $this->validateDoctorData($data, $context['tenantId'], $doctorId);
        $branchIds = $this->readBranchIds($context['tenantId'], $errors);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $db = db_connect();
        $db->transStart();
        $model->update($doctorId, $data);
        $this->saveBranchAssignments($context['tenantId'], $doctorId, $branchIds);
        $db->transComplete();
        if ($db->transStatus() === false) return redirect()->back()->withInput()->with('error', 'Doctor profile could not be saved. Please try again.');
        return redirect()->to($context['routeBase'])->with('success', 'Doctor profile updated.');
    }

    public function delete(int $doctorId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to delete doctor profiles.');
        $model = new DoctorProfileModel();
        $doctor = $model->where('tenant_id', $context['tenantId'])->find($doctorId);
        if ($doctor) $model->delete($doctorId);
        return redirect()->to($context['routeBase'])->with($doctor ? 'success' : 'error', $doctor ? 'Doctor profile deleted.' : 'Doctor profile not found.');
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
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/doctors" : '/tenant/doctors',
            'canManage' => $isSuperAdmin || session()->get('role') === 'tenant_admin',
        ];
    }

    private function formData(array $context, ?array $doctor): array
    {
        $users = db_connect()->table('users')->select('id, fullname, email')
            ->where('tenant_id', $context['tenantId'])->where('is_super_admin', 0)
            ->orderBy('fullname', 'ASC')->get()->getResultArray();
        $specialties = (new SpecialtyModel())->orderBy('specialty_name', 'ASC')->findAll();
        $branches = db_connect()->table('clinic_branches')->select('id, branch_name, branch_code, status')->where('tenant_id', $context['tenantId'])->orderBy('branch_name', 'ASC')->get()->getResultArray();
        return [
            'title' => $doctor ? 'Edit doctor profile' : 'Add doctor profile',
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'doctor' => $doctor, 'users' => $users, 'specialties' => $specialties, 'branches' => $branches,
        ];
    }

    private function readBranchIds(int $tenantId, array &$errors): array
    {
        $raw = $this->request->getPost('branch_ids');
        if ($raw === null) return [];
        if (! is_array($raw)) { $errors[] = 'Choose valid clinic branches.'; return []; }
        $ids = array_values(array_unique(array_filter(array_map('intval', $raw), static fn ($id) => $id > 0)));
        if ($ids && db_connect()->table('clinic_branches')->where('tenant_id', $tenantId)->whereIn('id', $ids)->countAllResults() !== count($ids)) {
            $errors[] = 'Choose only branches belonging to this tenant.';
            return [];
        }
        return $ids;
    }

    private function saveBranchAssignments(int $tenantId, int $doctorId, array $branchIds): void
    {
        $db = db_connect();
        $db->table('doctor_branch')->where('tenant_id', $tenantId)->where('doctor_id', $doctorId)->delete();
        foreach ($branchIds as $index => $branchId) {
            $db->table('doctor_branch')->insert([
                'tenant_id' => $tenantId, 'doctor_id' => $doctorId, 'branch_id' => $branchId,
                'is_primary' => $index === 0 ? 1 : 0, 'status' => 'active',
            ]);
        }
    }

    private function readData(): array
    {
        $data = [];
        foreach (['doctor_code', 'first_name', 'middle_name', 'last_name', 'suffix', 'license_number', 'email', 'contact_number'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['doctor_code'] = strtoupper((string) ($data['doctor_code'] ?? ''));
        $data['first_name'] = (string) ($data['first_name'] ?? '');
        $data['last_name'] = (string) ($data['last_name'] ?? '');
        $data['email'] = $data['email'] === null ? null : strtolower($data['email']);
        $userId = $this->request->getPost('user_id');
        $specialtyId = $this->request->getPost('specialty_id');
        $data['user_id'] = $userId !== null && $userId !== '' ? (int) $userId : null;
        $data['specialty_id'] = $specialtyId !== null && $specialtyId !== '' ? (int) $specialtyId : null;
        $data['status'] = (string) $this->request->getPost('status');
        return $data;
    }

    private function validateDoctorData(array $data, int $tenantId, ?int $exceptId = null): array
    {
        $errors = [];
        foreach (['doctor_code' => 50, 'first_name' => 100, 'last_name' => 100] as $field => $max) {
            if ($data[$field] === null || $data[$field] === '' || strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required and must be {$max} characters or fewer.";
        }
        foreach (['middle_name' => 100, 'suffix' => 20, 'license_number' => 100, 'email' => 150, 'contact_number' => 30] as $field => $max) {
            if ($data[$field] !== null && strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be {$max} characters or fewer.";
        }
        if ($data['email'] !== null && ! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid professional email address.';
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        if ($data['user_id'] !== null && ! db_connect()->table('users')->where('id', $data['user_id'])->where('tenant_id', $tenantId)->where('is_super_admin', 0)->countAllResults()) {
            $errors[] = 'Choose a login account belonging to this tenant, or leave it unlinked.';
        }
        if ($data['specialty_id'] !== null && ! (new SpecialtyModel())->where('id', $data['specialty_id'])->countAllResults()) {
            $errors[] = 'Choose a valid specialty or leave it blank.';
        }
        $duplicate = db_connect()->table('doctor_profiles')->where('tenant_id', $tenantId)->where('doctor_code', $data['doctor_code']);
        if ($exceptId !== null) $duplicate->where('id !=', $exceptId);
        if ($duplicate->countAllResults() > 0) $errors[] = 'That doctor code is already in use for this tenant.';
        return $errors;
    }
}
