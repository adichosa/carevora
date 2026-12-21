<?php

namespace App\Controllers;

use App\Libraries\PageAccess;
use App\Models\DoctorProfileModel;
use DateTimeImmutable;

class PatientVisitReports extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId)
    {
        return $this->index($tenantId);
    }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context || ! PageAccess::can('patient_encounters')) {
            return redirect()->to('/')->with('error', 'You do not have access to patient visit reports.');
        }

        $db = db_connect();
        $tenantId = $context['tenantId'];
        $today = date('Y-m-d');
        $from = $this->validDate((string) $this->request->getGet('date_from')) ?: date('Y-m-d', strtotime('-29 days'));
        $to = $this->validDate((string) $this->request->getGet('date_to')) ?: $today;
        if ($from > $to) [$from, $to] = [$to, $from];

        $doctor = (new DoctorProfileModel())->where('tenant_id', $tenantId)->where('user_id', (int) session()->get('user_id'))->where('status', 'active')->first();
        $allowedBranchIds = null;
        $allowedDoctorIds = null;
        $isClinicAdmin = in_array(session()->get('role'), ['tenant_admin', 'superadmin'], true);
        if ($doctor && ! $isClinicAdmin) {
            $allowedBranchIds = array_map('intval', array_column($db->table('doctor_branch')->select('branch_id')->where('tenant_id', $tenantId)->where('doctor_id', $doctor['id'])->where('status', 'active')->get()->getResultArray(), 'branch_id'));
            $allowedDoctorIds = [(int) $doctor['id']];
        }

        $branchesQuery = $db->table('clinic_branches')->where('tenant_id', $tenantId)->orderBy('branch_name');
        if ($allowedBranchIds !== null) {
            if ($allowedBranchIds) $branchesQuery->whereIn('id', $allowedBranchIds);
            else $branchesQuery->where('id', 0);
        }
        $branches = $branchesQuery->get()->getResultArray();
        $branchFilter = trim((string) $this->request->getGet('branch_id'));
        if ($branchFilter !== '' && ! in_array((int) $branchFilter, array_map(static fn ($branch) => (int) $branch['id'], $branches), true)) $branchFilter = '';

        $doctorsQuery = $db->table('doctor_profiles')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('last_name')->orderBy('first_name');
        if ($allowedDoctorIds !== null) $doctorsQuery->whereIn('id', $allowedDoctorIds);
        elseif ($allowedBranchIds !== null) {
            if ($allowedBranchIds) $doctorsQuery->join('doctor_branch', 'doctor_branch.doctor_id=doctor_profiles.id AND doctor_branch.tenant_id=doctor_profiles.tenant_id')->whereIn('doctor_branch.branch_id', $allowedBranchIds)->where('doctor_branch.status', 'active')->distinct();
            else $doctorsQuery->where('id', 0);
        }
        $doctors = $doctorsQuery->get()->getResultArray();
        $doctorFilter = trim((string) $this->request->getGet('doctor_id'));
        if ($doctorFilter !== '' && ! in_array((int) $doctorFilter, array_map(static fn ($item) => (int) $item['id'], $doctors), true)) $doctorFilter = '';

        $types = ['consultation', 'follow_up', 'walk_in', 'telemedicine', 'emergency'];
        $statuses = ['in_progress', 'completed', 'cancelled'];
        $typeFilter = trim((string) $this->request->getGet('encounter_type'));
        if (! in_array($typeFilter, $types, true)) $typeFilter = '';
        $statusFilter = trim((string) $this->request->getGet('status'));
        if (! in_array($statusFilter, $statuses, true)) $statusFilter = '';

        $base = function () use ($db, $tenantId, $from, $to, $branchFilter, $doctorFilter, $typeFilter, $statusFilter, $allowedBranchIds, $allowedDoctorIds) {
            $query = $db->table('patient_encounters e')->where('e.tenant_id', $tenantId)->where('e.encounter_date >=', $from)->where('e.encounter_date <=', $to);
            if ($allowedBranchIds !== null) {
                if ($allowedBranchIds) $query->whereIn('e.branch_id', $allowedBranchIds);
                else $query->where('e.branch_id', 0);
            }
            if ($branchFilter !== '') $query->where('e.branch_id', (int) $branchFilter);
            if ($allowedDoctorIds !== null) $query->whereIn('e.doctor_id', $allowedDoctorIds);
            if ($doctorFilter !== '') $query->where('e.doctor_id', (int) $doctorFilter);
            if ($typeFilter !== '') $query->where('e.encounter_type', $typeFilter);
            if ($statusFilter !== '') $query->where('e.status', $statusFilter);
            return $query;
        };

        $totalVisits = $base()->countAllResults();
        $uniquePatientsRow = $base()->select('COUNT(DISTINCT e.patient_id) total', false)->get()->getRowArray();
        $completed = $base()->where('e.status', 'completed')->countAllResults();
        $cancelled = $base()->where('e.status', 'cancelled')->countAllResults();
        $walkIns = $base()->where('e.encounter_type', 'walk_in')->countAllResults();
        $followUps = $base()->where('e.encounter_type', 'follow_up')->countAllResults();
        $telemedicine = $base()->where('e.encounter_type', 'telemedicine')->countAllResults();

        $byDoctor = $base()->select("e.doctor_id, COALESCE(CONCAT(d.first_name, ' ', d.last_name), 'Unassigned') label, COUNT(*) total", false)
            ->join('doctor_profiles d', 'd.id=e.doctor_id AND d.tenant_id=e.tenant_id', 'left')->groupBy('e.doctor_id,d.first_name,d.last_name')->orderBy('total', 'DESC')->get()->getResultArray();
        $byBranch = $base()->select('e.branch_id,b.branch_name label,COUNT(*) total', false)
            ->join('clinic_branches b', 'b.id=e.branch_id AND b.tenant_id=e.tenant_id')->groupBy('e.branch_id,b.branch_name')->orderBy('total', 'DESC')->get()->getResultArray();
        $dailyTrend = $base()->select('e.encounter_date label,COUNT(*) total', false)->groupBy('e.encounter_date')->orderBy('e.encounter_date')->get()->getResultArray();
        $monthlyTrend = $base()->select("DATE_FORMAT(e.encounter_date, '%Y-%m') label,COUNT(*) total", false)->groupBy("DATE_FORMAT(e.encounter_date, '%Y-%m')")->orderBy("DATE_FORMAT(e.encounter_date, '%Y-%m')")->get()->getResultArray();
        $statusBreakdown = $base()->select('e.status label,COUNT(*) total', false)->groupBy('e.status')->orderBy('e.status')->get()->getResultArray();

        return view('patient_visit_reports/index', [
            'title' => 'Patient visit reports', 'routeBase' => $context['routeBase'], 'branches' => $branches, 'doctors' => $doctors,
            'filters' => ['date_from' => $from, 'date_to' => $to, 'branch_id' => $branchFilter, 'doctor_id' => $doctorFilter, 'encounter_type' => $typeFilter, 'status' => $statusFilter],
            'metrics' => ['total' => $totalVisits, 'unique' => (int) ($uniquePatientsRow['total'] ?? 0), 'completed' => $completed, 'cancelled' => $cancelled, 'walk_in' => $walkIns, 'follow_up' => $followUps, 'telemedicine' => $telemedicine],
            'byDoctor' => $byDoctor, 'byBranch' => $byBranch, 'dailyTrend' => $dailyTrend, 'monthlyTrend' => $monthlyTrend, 'statusBreakdown' => $statusBreakdown,
        ]);
    }

    private function context(?int $requestedTenantId): ?array
    {
        $super = session()->get('role') === 'superadmin';
        $tenantId = $super ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $super && (! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        if (! db_connect()->table('tenants')->where('id', $tenantId)->countAllResults()) return null;
        $base = $super && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}" : '/tenant';
        return ['tenantId' => $tenantId, 'routeBase' => $base . '/patient-visit-reports'];
    }

    private function validDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
