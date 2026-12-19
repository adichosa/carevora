<?php

namespace App\Controllers;

use App\Models\ClinicScheduleModel;

class ClinicSchedules extends BaseController
{
    use TenantContextTrait;

    private const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function newForTenant(int $tenantId) { return $this->new($tenantId); }
    public function createForTenant(int $tenantId) { return $this->create($tenantId); }
    public function editForTenant(int $tenantId, int $scheduleId) { return $this->edit($scheduleId, $tenantId); }
    public function updateForTenant(int $tenantId, int $scheduleId) { return $this->update($scheduleId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $scheduleId) { return $this->delete($scheduleId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to clinic schedules.');
        $model = new ClinicScheduleModel();
        $schedules = $model->select('clinic_schedules.*, clinic_branches.branch_name, clinic_branches.branch_code')
            ->join('clinic_branches', 'clinic_branches.id = clinic_schedules.branch_id AND clinic_branches.tenant_id = clinic_schedules.tenant_id')
            ->where('clinic_schedules.tenant_id', $context['tenantId'])
            ->orderBy('clinic_branches.branch_name', 'ASC')->orderBy('clinic_schedules.day_of_week', 'ASC')
            ->paginate(10);
        return view('clinic_schedules/index', [
            'title' => 'Clinic schedules', 'schedules' => $schedules, 'pager' => $model->pager,
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'canManage' => $context['canManage'], 'days' => self::DAYS,
        ]);
    }

    public function new(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add schedules.');
        return view('clinic_schedules/form', $this->formData($context, null));
    }

    public function create(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to add schedules.');
        $data = $this->readData();
        $errors = $this->validateScheduleData($data, $context['tenantId']);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        (new ClinicScheduleModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Schedule created.');
    }

    public function edit(int $scheduleId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit schedules.');
        $schedule = (new ClinicScheduleModel())->where('tenant_id', $context['tenantId'])->find($scheduleId);
        if (! $schedule) return redirect()->to($context['routeBase'])->with('error', 'Schedule not found.');
        return view('clinic_schedules/form', $this->formData($context, $schedule));
    }

    public function update(int $scheduleId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit schedules.');
        $model = new ClinicScheduleModel();
        $schedule = $model->where('tenant_id', $context['tenantId'])->find($scheduleId);
        if (! $schedule) return redirect()->to($context['routeBase'])->with('error', 'Schedule not found.');
        $data = $this->readData();
        $errors = $this->validateScheduleData($data, $context['tenantId'], $scheduleId);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $model->update($scheduleId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Schedule updated.');
    }

    public function delete(int $scheduleId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to delete schedules.');
        $model = new ClinicScheduleModel();
        $schedule = $model->where('tenant_id', $context['tenantId'])->find($scheduleId);
        if ($schedule) $model->delete($scheduleId);
        return redirect()->to($context['routeBase'])->with($schedule ? 'success' : 'error', $schedule ? 'Schedule deleted.' : 'Schedule not found.');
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
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/clinic-schedules" : '/tenant/clinic-schedules',
            'canManage' => $isSuperAdmin || session()->get('role') === 'tenant_admin',
        ];
    }

    private function formData(array $context, ?array $schedule): array
    {
        $branches = db_connect()->table('clinic_branches')->select('id, branch_name, branch_code')
            ->where('tenant_id', $context['tenantId'])->orderBy('branch_name', 'ASC')->get()->getResultArray();
        return [
            'title' => $schedule ? 'Edit clinic schedule' : 'Add clinic schedule',
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'schedule' => $schedule, 'branches' => $branches, 'days' => self::DAYS,
        ];
    }

    private function readData(): array
    {
        $isClosed = $this->request->getPost('is_closed') === '1';
        $opening = trim((string) $this->request->getPost('opening_time'));
        $closing = trim((string) $this->request->getPost('closing_time'));
        $dayValue = filter_var($this->request->getPost('day_of_week'), FILTER_VALIDATE_INT);
        return [
            'branch_id' => (int) $this->request->getPost('branch_id'),
            'day_of_week' => $dayValue === false ? -1 : $dayValue,
            'opening_time' => $isClosed || $opening === '' ? null : $opening,
            'closing_time' => $isClosed || $closing === '' ? null : $closing,
            'is_closed' => $isClosed ? 1 : 0,
        ];
    }

    private function validateScheduleData(array $data, int $tenantId, ?int $exceptId = null): array
    {
        $errors = [];
        if ($data['branch_id'] <= 0 || ! db_connect()->table('clinic_branches')->where('id', $data['branch_id'])->where('tenant_id', $tenantId)->countAllResults()) {
            $errors[] = 'Choose a branch belonging to this tenant.';
        }
        if ($data['day_of_week'] < 0 || $data['day_of_week'] > 6) $errors[] = 'Choose a day from Sunday (0) through Saturday (6).';
        if (! $data['is_closed']) {
            foreach (['opening_time', 'closing_time'] as $field) {
                if ($data[$field] === null || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?:\:[0-5]\d)?$/', $data[$field])) {
                    $errors[] = 'Enter valid opening and closing times, or mark the day closed.';
                    break;
                }
            }
        }
        $duplicate = db_connect()->table('clinic_schedules')->where('tenant_id', $tenantId)
            ->where('branch_id', $data['branch_id'])->where('day_of_week', $data['day_of_week']);
        if ($exceptId !== null) $duplicate->where('id !=', $exceptId);
        if ($duplicate->countAllResults() > 0) $errors[] = 'A schedule already exists for that branch and day.';
        return $errors;
    }
}
