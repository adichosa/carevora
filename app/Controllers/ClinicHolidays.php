<?php

namespace App\Controllers;

use App\Models\ClinicHolidayModel;
use App\Models\DoctorProfileModel;

class ClinicHolidays extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function newForTenant(int $tenantId) { return $this->new($tenantId); }
    public function createForTenant(int $tenantId) { return $this->create($tenantId); }
    public function editForTenant(int $tenantId, int $holidayId) { return $this->edit($holidayId, $tenantId); }
    public function updateForTenant(int $tenantId, int $holidayId) { return $this->update($holidayId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $holidayId) { return $this->delete($holidayId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to clinic holidays.');
        $model = new ClinicHolidayModel();
        $builder = $model->select('clinic_holidays.*, clinic_branches.branch_name')
            ->join('clinic_branches', 'clinic_branches.id = clinic_holidays.branch_id AND clinic_branches.tenant_id = clinic_holidays.tenant_id', 'left')
            ->select('doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name')
            ->join('doctor_profiles', 'doctor_profiles.id = clinic_holidays.doctor_id AND doctor_profiles.tenant_id = clinic_holidays.tenant_id', 'left')
            ->where('clinic_holidays.tenant_id', $context['tenantId']);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') $builder->groupStart()->like('clinic_holidays.holiday_name', $search)->orLike('clinic_holidays.holiday_date', $search)->groupEnd();
        $holidays = $builder->orderBy('clinic_holidays.holiday_date', 'ASC')->paginate(10);
        return view('clinic_holidays/index', [
            'title' => 'Clinic holidays', 'holidays' => $holidays, 'pager' => $model->pager,
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'canManage' => $context['canManage'], 'search' => $search,
        ]);
    }

    public function new(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add holidays.');
        return view('clinic_holidays/form', $this->formData($context, null));
    }

    public function create(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add holidays.');
        $data = $this->readData();
        $errors = $this->validateHolidayData($data, $context['tenantId']);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        (new ClinicHolidayModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Holiday created.');
    }

    public function edit(int $holidayId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit holidays.');
        $holiday = (new ClinicHolidayModel())->where('tenant_id', $context['tenantId'])->find($holidayId);
        if (! $holiday) return redirect()->to($context['routeBase'])->with('error', 'Holiday not found.');
        return view('clinic_holidays/form', $this->formData($context, $holiday));
    }

    public function update(int $holidayId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit holidays.');
        $model = new ClinicHolidayModel();
        $holiday = $model->where('tenant_id', $context['tenantId'])->find($holidayId);
        if (! $holiday) return redirect()->to($context['routeBase'])->with('error', 'Holiday not found.');
        $data = $this->readData();
        $errors = $this->validateHolidayData($data, $context['tenantId']);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $model->update($holidayId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Holiday updated.');
    }

    public function delete(int $holidayId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to delete holidays.');
        $model = new ClinicHolidayModel();
        $holiday = $model->where('tenant_id', $context['tenantId'])->find($holidayId);
        if ($holiday) $model->delete($holidayId);
        return redirect()->to($context['routeBase'])->with($holiday ? 'success' : 'error', $holiday ? 'Holiday deleted.' : 'Holiday not found.');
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
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/clinic-holidays" : '/tenant/clinic-holidays',
            'canManage' => $isSuperAdmin || session()->get('role') === 'tenant_admin',
        ];
    }

    private function formData(array $context, ?array $holiday): array
    {
        $branches = db_connect()->table('clinic_branches')->select('id, branch_name, branch_code')
            ->where('tenant_id', $context['tenantId'])->orderBy('branch_name', 'ASC')->get()->getResultArray();
        $doctors = (new DoctorProfileModel())->where('tenant_id', $context['tenantId'])->where('status', 'active')
            ->orderBy('last_name')->orderBy('first_name')->findAll();
        return [
            'title' => $holiday ? 'Edit holiday' : 'Add holiday', 'tenant' => $context['tenant'],
            'routeBase' => $context['routeBase'], 'holiday' => $holiday,
            'branches' => $branches, 'doctors' => $doctors,
            'holidayTypes' => [
                'regular' => 'Regular holiday (closed all day)',
                'special_non_working' => 'Special non-working holiday (closed all day)',
                'half_day' => 'Half-day closure', 'doctor_leave' => 'Doctor-specific leave',
                'special_hours' => 'Special operating hours',
            ],
        ];
    }

    private function readData(): array
    {
        $branch = $this->request->getPost('branch_id');
        $doctor = $this->request->getPost('doctor_id');
        $holidayType = (string) $this->request->getPost('holiday_type');
        return [
            'branch_id' => $branch === null || $branch === '' ? null : (int) $branch,
            'holiday_name' => trim((string) $this->request->getPost('holiday_name')),
            'holiday_date' => trim((string) $this->request->getPost('holiday_date')),
            'is_recurring' => $this->request->getPost('is_recurring') === '1' ? 1 : 0,
            'status' => (string) $this->request->getPost('status'),
            'holiday_type' => $holidayType,
            'doctor_id' => $doctor === null || $doctor === '' ? null : (int) $doctor,
            'restricted_start_time' => trim((string) $this->request->getPost('restricted_start_time')) ?: null,
            'restricted_end_time' => trim((string) $this->request->getPost('restricted_end_time')) ?: null,
            'opening_time' => trim((string) $this->request->getPost('opening_time')) ?: null,
            'closing_time' => trim((string) $this->request->getPost('closing_time')) ?: null,
        ];
    }

    private function validateHolidayData(array &$data, int $tenantId): array
    {
        $errors = [];
        if ($data['holiday_name'] === '' || strlen($data['holiday_name']) > 150) $errors[] = 'Holiday name is required and must be 150 characters or fewer.';
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data['holiday_date']);
        if (! $date || $date->format('Y-m-d') !== $data['holiday_date']) $errors[] = 'Choose a valid holiday date.';
        if ($data['branch_id'] !== null && ! db_connect()->table('clinic_branches')->where('id', $data['branch_id'])->where('tenant_id', $tenantId)->countAllResults()) {
            $errors[] = 'Choose a branch belonging to this tenant, or choose all branches.';
        }
        $types = ['regular', 'special_non_working', 'half_day', 'doctor_leave', 'special_hours'];
        if (! in_array($data['holiday_type'], $types, true)) $errors[] = 'Choose a valid holiday rule type.';
        if ($data['holiday_type'] === 'doctor_leave') {
            if ($data['doctor_id'] === null || ! (new DoctorProfileModel())->where('tenant_id', $tenantId)
                ->where('status', 'active')->find($data['doctor_id'])) $errors[] = 'Choose an active doctor for doctor leave.';
        } else {
            $data['doctor_id'] = null;
        }
        if ($data['holiday_type'] === 'half_day') {
            if (! $this->validTimeRange($data['restricted_start_time'], $data['restricted_end_time'])) {
                $errors[] = 'Enter a valid restricted time range for the half-day closure.';
            }
        } else {
            $data['restricted_start_time'] = null;
            $data['restricted_end_time'] = null;
        }
        if ($data['holiday_type'] === 'special_hours') {
            if (! $this->validTimeRange($data['opening_time'], $data['closing_time'])) {
                $errors[] = 'Enter valid opening and closing times for special operating hours.';
            }
        } else {
            $data['opening_time'] = null;
            $data['closing_time'] = null;
        }
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        return $errors;
    }

    private function validTimeRange(?string $opening, ?string $closing): bool
    {
        foreach ([$opening, $closing] as $time) {
            if ($time === null || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?:\:[0-5]\d)?$/', $time)) return false;
        }
        return substr($closing, 0, 5) > substr($opening, 0, 5);
    }
}
