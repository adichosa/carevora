<?php

namespace App\Controllers;

use App\Models\PatientMedicalHistoryModel;
use App\Models\PatientModel;

class PatientMedicalHistory extends BaseController
{
    use TenantContextTrait;

    private const HISTORY_TYPES = [
        'medical_condition' => 'Medical condition', 'surgical_history' => 'Surgical history',
        'hospitalization' => 'Hospitalization', 'family_history' => 'Family history',
        'chronic_condition' => 'Chronic condition', 'other' => 'Other',
    ];
    private const STATUSES = ['active', 'resolved', 'ongoing', 'unknown'];

    public function indexForTenant(int $tenantId, int $patientId) { return $this->index($patientId, $tenantId); }
    public function newForTenant(int $tenantId, int $patientId) { return $this->new($patientId, $tenantId); }
    public function createForTenant(int $tenantId, int $patientId) { return $this->create($patientId, $tenantId); }
    public function editForTenant(int $tenantId, int $patientId, int $historyId) { return $this->edit($patientId, $historyId, $tenantId); }
    public function updateForTenant(int $tenantId, int $patientId, int $historyId) { return $this->update($patientId, $historyId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $patientId, int $historyId) { return $this->delete($patientId, $historyId, $tenantId); }

    public function index(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientMedicalHistoryModel();
        $builder = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') $builder->groupStart()->like('condition_name', $search)->orLike('description', $search)->groupEnd();
        $history = $builder->orderBy('created_at', 'DESC')->paginate(10);
        return view('patient_medical_history/index', [
            'title' => 'Medical history', 'patient' => $context['patient'], 'history' => $history,
            'pager' => $model->pager, 'routeBase' => $context['routeBase'],
            'historyTypes' => self::HISTORY_TYPES, 'search' => $search,
        ]);
    }

    public function new(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        return view('patient_medical_history/form', $this->formData($context, null));
    }

    public function create(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $data = $this->readData();
        $errors = $this->validateHistoryData($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        $data['patient_id'] = $patientId;
        $data['recorded_by'] = session()->get('user_id') ?: null;
        $data['created_by'] = session()->get('user_id') ?: null;
        (new PatientMedicalHistoryModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Medical history entry added.');
    }

    public function edit(int $patientId, int $historyId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $entry = (new PatientMedicalHistoryModel())->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->find($historyId);
        if (! $entry) return redirect()->to($context['routeBase'])->with('error', 'Medical history entry not found.');
        return view('patient_medical_history/form', $this->formData($context, $entry));
    }

    public function update(int $patientId, int $historyId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientMedicalHistoryModel();
        $entry = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($historyId);
        if (! $entry) return redirect()->to($context['routeBase'])->with('error', 'Medical history entry not found.');
        $data = $this->readData();
        $errors = $this->validateHistoryData($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['updated_by'] = session()->get('user_id') ?: null;
        $model->update($historyId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Medical history entry updated.');
    }

    public function delete(int $patientId, int $historyId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientMedicalHistoryModel();
        $entry = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($historyId);
        if (! $entry) return redirect()->to($context['routeBase'])->with('error', 'Medical history entry not found.');
        $model->delete($historyId);
        return redirect()->to($context['routeBase'])->with('success', 'Medical history entry archived.');
    }

    private function tenantContext(?int $requestedTenantId, int $patientId): ?array
    {
        $isSuperAdmin = session()->get('role') === 'superadmin';
        $tenantId = $isSuperAdmin ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $isSuperAdmin && (session()->get('role') !== 'tenant_admin' || $requestedTenantId !== null))) return null;
        $tenant = db_connect()->table('tenants')->where('id', $tenantId)->get()->getRowArray();
        $patient = (new PatientModel())->where('tenant_id', $tenantId)->find($patientId);
        if (! $tenant || ! $patient) return null;
        $base = $isSuperAdmin && $requestedTenantId !== null
            ? "/superadmin/tenants/{$tenantId}/patients/{$patientId}/medical-history"
            : "/tenant/patients/{$patientId}/medical-history";
        return ['tenantId' => $tenantId, 'tenant' => $tenant, 'patient' => $patient, 'routeBase' => $base];
    }

    private function formData(array $context, ?array $entry): array
    {
        return [
            'title' => $entry ? 'Edit medical history' : 'Add medical history',
            'patient' => $context['patient'], 'routeBase' => $context['routeBase'],
            'entry' => $entry, 'historyTypes' => self::HISTORY_TYPES, 'statuses' => self::STATUSES,
        ];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['history_type', 'condition_name', 'description', 'diagnosed_date', 'resolved_date', 'status', 'treatment', 'notes'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['history_type'] = (string) ($data['history_type'] ?? '');
        $data['condition_name'] = (string) ($data['condition_name'] ?? '');
        $data['status'] = (string) ($data['status'] ?? '');
        return $data;
    }

    private function validateHistoryData(array $data): array
    {
        $errors = [];
        if ($data['condition_name'] === '' || strlen($data['condition_name']) > 200) $errors[] = 'Condition name is required and must be 200 characters or fewer.';
        if (! array_key_exists($data['history_type'], self::HISTORY_TYPES)) $errors[] = 'Choose a valid history type.';
        if (! in_array($data['status'], self::STATUSES, true)) $errors[] = 'Choose a valid history status.';
        foreach (['diagnosed_date', 'resolved_date'] as $field) {
            if ($data[$field] === null) continue;
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data[$field]);
            if (! $date || $date->format('Y-m-d') !== $data[$field]) $errors[] = 'Enter valid diagnosed and resolved dates.';
        }
        if ($data['diagnosed_date'] !== null && $data['resolved_date'] !== null && $data['resolved_date'] < $data['diagnosed_date']) {
            $errors[] = 'Resolved date cannot be earlier than diagnosed date.';
        }
        return $errors;
    }
}
