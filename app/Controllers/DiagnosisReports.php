<?php

namespace App\Controllers;

use App\Libraries\PageAccess;
use App\Models\DoctorProfileModel;
use DateTimeImmutable;

class DiagnosisReports extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context || ! PageAccess::can('patient_encounters')) return redirect()->to('/')->with('error', 'You do not have access to diagnosis reports.');
        $db = db_connect();
        $tenantId = $context['tenantId'];
        $today = date('Y-m-d');
        $from = $this->validDate((string) $this->request->getGet('date_from')) ?: date('Y-m-d', strtotime('-364 days'));
        $to = $this->validDate((string) $this->request->getGet('date_to')) ?: $today;
        if ($from > $to) [$from, $to] = [$to, $from];

        $doctor = (new DoctorProfileModel())->where('tenant_id', $tenantId)->where('user_id', (int) session()->get('user_id'))->where('status', 'active')->first();
        $allowedBranchIds = null;
        $allowedDoctorIds = null;
        if ($doctor && ! in_array(session()->get('role'), ['tenant_admin', 'superadmin'], true)) {
            $allowedBranchIds = array_map('intval', array_column($db->table('doctor_branch')->select('branch_id')->where('tenant_id', $tenantId)->where('doctor_id', $doctor['id'])->where('status', 'active')->get()->getResultArray(), 'branch_id'));
            $allowedDoctorIds = [(int) $doctor['id']];
        }

        $branchesQuery = $db->table('clinic_branches')->where('tenant_id', $tenantId)->orderBy('branch_name');
        if ($allowedBranchIds !== null) $allowedBranchIds ? $branchesQuery->whereIn('id', $allowedBranchIds) : $branchesQuery->where('id', 0);
        $branches = $branchesQuery->get()->getResultArray();
        $branchFilter = trim((string) $this->request->getGet('branch_id'));
        if ($branchFilter !== '' && ! in_array((int) $branchFilter, array_map(static fn ($row) => (int) $row['id'], $branches), true)) $branchFilter = '';

        $doctorsQuery = $db->table('doctor_profiles')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('last_name')->orderBy('first_name');
        if ($allowedDoctorIds !== null) $doctorsQuery->whereIn('id', $allowedDoctorIds);
        elseif ($allowedBranchIds !== null) $allowedBranchIds
            ? $doctorsQuery->join('doctor_branch', 'doctor_branch.doctor_id=doctor_profiles.id AND doctor_branch.tenant_id=doctor_profiles.tenant_id')->whereIn('doctor_branch.branch_id', $allowedBranchIds)->where('doctor_branch.status', 'active')->distinct()
            : $doctorsQuery->where('id', 0);
        $doctors = $doctorsQuery->get()->getResultArray();
        $doctorFilter = trim((string) $this->request->getGet('doctor_id'));
        if ($doctorFilter !== '' && ! in_array((int) $doctorFilter, array_map(static fn ($row) => (int) $row['id'], $doctors), true)) $doctorFilter = '';

        $types = ['primary', 'secondary'];
        $statuses = ['provisional', 'confirmed', 'differential', 'ruled_out', 'resolved'];
        $typeFilter = trim((string) $this->request->getGet('diagnosis_type'));
        if (! in_array($typeFilter, $types, true)) $typeFilter = '';
        $statusFilter = trim((string) $this->request->getGet('diagnosis_status'));
        if (! in_array($statusFilter, $statuses, true)) $statusFilter = '';
        $icdFilter = trim((string) $this->request->getGet('icd_code'));
        $icdFilter = mb_substr($icdFilter, 0, 30);
        $ageGroup = trim((string) $this->request->getGet('age_group'));
        if (! in_array($ageGroup, ['under_18', '18_39', '40_64', '65_plus'], true)) $ageGroup = '';

        $base = function () use ($db, $tenantId, $from, $to, $branchFilter, $doctorFilter, $typeFilter, $statusFilter, $icdFilter, $ageGroup, $allowedBranchIds, $allowedDoctorIds) {
            $query = $db->table('encounter_diagnoses d')
                ->join('patient_encounters e', 'e.id=d.encounter_id AND e.tenant_id=d.tenant_id')
                ->join('patients p', 'p.id=e.patient_id AND p.tenant_id=e.tenant_id')
                ->where('d.tenant_id', $tenantId)->where('d.deleted_at', null)
                ->where('e.encounter_date >=', $from)->where('e.encounter_date <=', $to);
            if ($allowedBranchIds !== null) $allowedBranchIds ? $query->whereIn('e.branch_id', $allowedBranchIds) : $query->where('e.branch_id', 0);
            if ($branchFilter !== '') $query->where('e.branch_id', (int) $branchFilter);
            if ($allowedDoctorIds !== null) $query->whereIn('e.doctor_id', $allowedDoctorIds);
            if ($doctorFilter !== '') $query->where('e.doctor_id', (int) $doctorFilter);
            if ($typeFilter !== '') $query->where('d.diagnosis_type', $typeFilter);
            if ($statusFilter !== '') $query->where('d.diagnosis_status', $statusFilter);
            if ($icdFilter !== '') $query->like('d.diagnosis_code', $icdFilter);
            if ($ageGroup !== '') {
                $query->where('p.birth_date IS NOT NULL', null, false);
                if ($ageGroup === 'under_18') $query->where('TIMESTAMPDIFF(YEAR,p.birth_date,e.encounter_date) < 18', null, false);
                elseif ($ageGroup === '18_39') $query->where('TIMESTAMPDIFF(YEAR,p.birth_date,e.encounter_date) >= 18 AND TIMESTAMPDIFF(YEAR,p.birth_date,e.encounter_date) < 40', null, false);
                elseif ($ageGroup === '40_64') $query->where('TIMESTAMPDIFF(YEAR,p.birth_date,e.encounter_date) >= 40 AND TIMESTAMPDIFF(YEAR,p.birth_date,e.encounter_date) < 65', null, false);
                else $query->where('TIMESTAMPDIFF(YEAR,p.birth_date,e.encounter_date) >= 65', null, false);
            }
            return $query;
        };

        $total = $base()->countAllResults();
        $unique = $base()->select('COUNT(DISTINCT e.patient_id) total', false)->get()->getRowArray();
        $primary = $base()->where('d.diagnosis_type', 'primary')->countAllResults();
        $secondary = $base()->where('d.diagnosis_type', 'secondary')->countAllResults();
        $confirmed = $base()->where('d.diagnosis_status', 'confirmed')->countAllResults();
        $provisional = $base()->where('d.diagnosis_status', 'provisional')->countAllResults();
        $mostCommon = $base()->select("COALESCE(NULLIF(d.diagnosis_code,''),'Uncoded') code,d.diagnosis_name,COUNT(*) total", false)
            ->groupBy('d.diagnosis_code,d.diagnosis_name')->orderBy('total', 'DESC')->limit(10)->get()->getResultArray();
        $byDoctor = $base()->select("e.doctor_id,COALESCE(CONCAT(dp.first_name,' ',dp.last_name),'Unassigned') label,COUNT(*) total", false)
            ->join('doctor_profiles dp', 'dp.id=e.doctor_id AND dp.tenant_id=e.tenant_id', 'left')->groupBy('e.doctor_id,dp.first_name,dp.last_name')->orderBy('total', 'DESC')->get()->getResultArray();
        $byBranch = $base()->select('e.branch_id,b.branch_name label,COUNT(*) total', false)
            ->join('clinic_branches b', 'b.id=e.branch_id AND b.tenant_id=e.tenant_id')->groupBy('e.branch_id,b.branch_name')->orderBy('total', 'DESC')->get()->getResultArray();
        $monthly = $base()->select("DATE_FORMAT(e.encounter_date,'%Y-%m') label,COUNT(*) total", false)
            ->groupBy("DATE_FORMAT(e.encounter_date,'%Y-%m')")->orderBy("DATE_FORMAT(e.encounter_date,'%Y-%m')")->get()->getResultArray();
        $statusBreakdown = $base()->select('d.diagnosis_status label,COUNT(*) total', false)->groupBy('d.diagnosis_status')->orderBy('d.diagnosis_status')->get()->getResultArray();
        $codeBreakdown = $base()->select("COALESCE(NULLIF(d.diagnosis_code,''),'Uncoded') label,COUNT(*) total", false)->groupBy('d.diagnosis_code')->orderBy('total', 'DESC')->limit(20)->get()->getResultArray();
        $maxMonthly = max(1, ...array_map(static fn ($row) => (int) $row['total'], $monthly ?: [['total' => 0]]));
        $maxCommon = max(1, ...array_map(static fn ($row) => (int) $row['total'], $mostCommon ?: [['total' => 0]]));

        return view('diagnosis_reports/index', [
            'title' => 'Diagnosis reports', 'routeBase' => $context['routeBase'], 'branches' => $branches, 'doctors' => $doctors,
            'filters' => ['date_from' => $from, 'date_to' => $to, 'branch_id' => $branchFilter, 'doctor_id' => $doctorFilter, 'diagnosis_type' => $typeFilter, 'diagnosis_status' => $statusFilter, 'icd_code' => $icdFilter, 'age_group' => $ageGroup],
            'metrics' => ['total' => $total, 'unique' => (int) ($unique['total'] ?? 0), 'primary' => $primary, 'secondary' => $secondary, 'confirmed' => $confirmed, 'provisional' => $provisional],
            'mostCommon' => $mostCommon, 'byDoctor' => $byDoctor, 'byBranch' => $byBranch, 'monthly' => $monthly,
            'statusBreakdown' => $statusBreakdown, 'codeBreakdown' => $codeBreakdown, 'maxMonthly' => $maxMonthly, 'maxCommon' => $maxCommon,
        ]);
    }

    private function context(?int $requestedTenantId): ?array
    {
        $super = session()->get('role') === 'superadmin';
        $tenantId = $super ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $super && (! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        if (! db_connect()->table('tenants')->where('id', $tenantId)->countAllResults()) return null;
        $base = $super && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}" : '/tenant';
        return ['tenantId' => $tenantId, 'routeBase' => $base . '/diagnosis-reports'];
    }

    private function validDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
