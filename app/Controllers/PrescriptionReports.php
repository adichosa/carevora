<?php

namespace App\Controllers;

use App\Libraries\PageAccess;
use App\Models\DoctorProfileModel;
use DateTimeImmutable;

class PrescriptionReports extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context || ! PageAccess::can('patient_encounters')) return redirect()->to('/')->with('error', 'You do not have access to prescription reports.');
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

        $statuses = ['draft', 'signed', 'partially_fulfilled', 'fulfilled', 'cancelled', 'expired'];
        $statusFilter = trim((string) $this->request->getGet('status'));
        if (! in_array($statusFilter, $statuses, true)) $statusFilter = '';
        $genericFilter = trim((string) $this->request->getGet('generic_name'));
        $brandFilter = trim((string) $this->request->getGet('brand_name'));
        $routeFilter = trim((string) $this->request->getGet('route'));

        $itemOptions = function (string $field) use ($db, $tenantId) {
            return $db->table('prescription_items pi')->select($field)->distinct()->join('prescriptions pr', 'pr.id=pi.prescription_id AND pr.tenant_id=pi.tenant_id')
                ->where('pi.tenant_id', $tenantId)->where("{$field} !=", '')->orderBy($field)->get()->getResultArray();
        };
        $generics = $itemOptions('pi.generic_name');
        $brands = $itemOptions('pi.brand_name');
        $routes = $itemOptions('pi.route');
        $genericFilter = in_array($genericFilter, array_column($generics, 'generic_name'), true) ? $genericFilter : '';
        $brandFilter = in_array($brandFilter, array_column($brands, 'brand_name'), true) ? $brandFilter : '';
        $routeFilter = in_array($routeFilter, array_column($routes, 'route'), true) ? $routeFilter : '';

        $base = function (bool $useSignedDate = true) use ($db, $tenantId, $from, $to, $branchFilter, $doctorFilter, $statusFilter, $genericFilter, $brandFilter, $routeFilter, $allowedBranchIds, $allowedDoctorIds) {
            $query = $db->table('prescriptions pr')
                ->join('patient_encounters e', 'e.id=pr.encounter_id AND e.tenant_id=pr.tenant_id')
                ->join('patients p', 'p.id=pr.patient_id AND p.tenant_id=pr.tenant_id')
                ->join('prescription_items pi', 'pi.prescription_id=pr.id AND pi.tenant_id=pr.tenant_id', 'left')
                ->where('pr.tenant_id', $tenantId)->where('pr.deleted_at', null);
            if ($useSignedDate) $query->where('pr.signed_at >=', $from . ' 00:00:00')->where('pr.signed_at <', date('Y-m-d 00:00:00', strtotime($to . ' +1 day')));
            else $query->groupStart()->groupStart()->where('pr.signed_at >=', $from . ' 00:00:00')->where('pr.signed_at <', date('Y-m-d 00:00:00', strtotime($to . ' +1 day')))->groupEnd()->orGroupStart()->where('pr.status', 'draft')->where('pr.prescription_date >=', $from . ' 00:00:00')->where('pr.prescription_date <', date('Y-m-d 00:00:00', strtotime($to . ' +1 day')))->groupEnd()->groupEnd();
            if ($allowedBranchIds !== null) $allowedBranchIds ? $query->whereIn('pr.branch_id', $allowedBranchIds) : $query->where('pr.branch_id', 0);
            if ($branchFilter !== '') $query->where('pr.branch_id', (int) $branchFilter);
            if ($allowedDoctorIds !== null) $query->whereIn('pr.doctor_id', $allowedDoctorIds);
            if ($doctorFilter !== '') $query->where('pr.doctor_id', (int) $doctorFilter);
            if ($statusFilter !== '') $query->where('pr.status', $statusFilter);
            if ($genericFilter !== '') $query->where('pi.generic_name', $genericFilter);
            if ($brandFilter !== '') $query->where('pi.brand_name', $brandFilter);
            if ($routeFilter !== '') $query->where('pi.route', $routeFilter);
            return $query;
        };

        $active = fn () => $base()->whereNotIn('pr.status', ['draft', 'cancelled']);
        $prescriptionsRow = $active()->select('COUNT(DISTINCT pr.id) total', false)->get()->getRowArray();
        $patientsRow = $active()->select('COUNT(DISTINCT pr.patient_id) total', false)->get()->getRowArray();
        $itemsRow = $active()->select('COUNT(DISTINCT pi.id) total', false)->where('pi.id IS NOT NULL', null, false)->get()->getRowArray();
        $byDoctor = $active()->select("pr.doctor_id,COALESCE(CONCAT(d.first_name,' ',d.last_name),'Unassigned') label,COUNT(DISTINCT pr.id) total", false)
            ->join('doctor_profiles d', 'd.id=pr.doctor_id AND d.tenant_id=pr.tenant_id', 'left')->groupBy('pr.doctor_id,d.first_name,d.last_name')->orderBy('total', 'DESC')->get()->getResultArray();
        $byBranch = $active()->select('pr.branch_id,b.branch_name label,COUNT(DISTINCT pr.id) total', false)
            ->join('clinic_branches b', 'b.id=pr.branch_id AND b.tenant_id=pr.tenant_id')->groupBy('pr.branch_id,b.branch_name')->orderBy('total', 'DESC')->get()->getResultArray();
        $mostMedicines = $active()->select("pi.generic_name,COALESCE(NULLIF(pi.brand_name,''),'Generic') brand_name,COALESCE(NULLIF(pi.strength,''),'') strength,COALESCE(NULLIF(pi.dosage_form,''),'') dosage_form,COUNT(DISTINCT pi.id) total", false)
            ->where('pi.id IS NOT NULL', null, false)->groupBy('pi.generic_name,pi.brand_name,pi.strength,pi.dosage_form')->orderBy('total', 'DESC')->limit(10)->get()->getResultArray();
        $genericBranded = $active()->select("CASE WHEN NULLIF(TRIM(pi.brand_name),'') IS NULL THEN 'Generic' ELSE 'Branded' END label,COUNT(DISTINCT pi.id) total", false)
            ->where('pi.id IS NOT NULL', null, false)->groupBy("CASE WHEN NULLIF(TRIM(pi.brand_name),'') IS NULL THEN 'Generic' ELSE 'Branded' END")->get()->getResultArray();
        $statusDistribution = $base(false)->select('pr.status label,COUNT(DISTINCT pr.id) total', false)->groupBy('pr.status')->orderBy('pr.status')->get()->getResultArray();
        $monthly = $active()->select("DATE_FORMAT(pr.signed_at,'%Y-%m') label,COUNT(DISTINCT pr.id) total", false)->groupBy("DATE_FORMAT(pr.signed_at,'%Y-%m')")->orderBy("DATE_FORMAT(pr.signed_at,'%Y-%m')")->get()->getResultArray();
        $routeDistribution = $active()->select('pi.route label,COUNT(DISTINCT pi.id) total', false)->where('pi.id IS NOT NULL', null, false)->groupBy('pi.route')->orderBy('total', 'DESC')->get()->getResultArray();
        $byEncounterType = $active()->select('e.encounter_type label,COUNT(DISTINCT pr.id) total', false)->groupBy('e.encounter_type')->orderBy('total', 'DESC')->get()->getResultArray();
        $maxMonthly = max(1, ...array_map(static fn ($row) => (int) $row['total'], $monthly ?: [['total' => 0]]));
        $maxMedicine = max(1, ...array_map(static fn ($row) => (int) $row['total'], $mostMedicines ?: [['total' => 0]]));
        $maxRoute = max(1, ...array_map(static fn ($row) => (int) $row['total'], $routeDistribution ?: [['total' => 0]]));
        $maxDoctor = max(1, ...array_map(static fn ($row) => (int) $row['total'], $byDoctor ?: [['total' => 0]]));
        $maxBranch = max(1, ...array_map(static fn ($row) => (int) $row['total'], $byBranch ?: [['total' => 0]]));

        return view('prescription_reports/index', [
            'title' => 'Prescription reports', 'routeBase' => $context['routeBase'], 'branches' => $branches, 'doctors' => $doctors,
            'generics' => $generics, 'brands' => $brands, 'routes' => $routes,
            'filters' => ['date_from' => $from, 'date_to' => $to, 'branch_id' => $branchFilter, 'doctor_id' => $doctorFilter, 'status' => $statusFilter, 'generic_name' => $genericFilter, 'brand_name' => $brandFilter, 'route' => $routeFilter],
            'metrics' => ['prescriptions' => (int) ($prescriptionsRow['total'] ?? 0), 'patients' => (int) ($patientsRow['total'] ?? 0), 'items' => (int) ($itemsRow['total'] ?? 0)],
            'byDoctor' => $byDoctor, 'byBranch' => $byBranch, 'mostMedicines' => $mostMedicines, 'genericBranded' => $genericBranded,
            'statusDistribution' => $statusDistribution, 'monthly' => $monthly, 'routeDistribution' => $routeDistribution, 'byEncounterType' => $byEncounterType,
            'maxMonthly' => $maxMonthly, 'maxMedicine' => $maxMedicine, 'maxRoute' => $maxRoute, 'maxDoctor' => $maxDoctor, 'maxBranch' => $maxBranch,
        ]);
    }

    private function context(?int $requestedTenantId): ?array
    {
        $super = session()->get('role') === 'superadmin';
        $tenantId = $super ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $super && (! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        if (! db_connect()->table('tenants')->where('id', $tenantId)->countAllResults()) return null;
        $base = $super && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}" : '/tenant';
        return ['tenantId' => $tenantId, 'routeBase' => $base . '/prescription-reports'];
    }

    private function validDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
