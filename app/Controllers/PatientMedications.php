<?php

namespace App\Controllers;

use App\Models\PatientMedicationModel;
use App\Models\PatientModel;

class PatientMedications extends BaseController
{
    use TenantContextTrait;

    private const TYPES = ['prescription', 'otc', 'supplement', 'herbal', 'other'];
    private const ROUTES = ['oral', 'topical', 'injection', 'inhalation', 'ophthalmic', 'otic', 'rectal', 'other'];
    private const STATUSES = ['active', 'completed', 'discontinued', 'on_hold'];

    public function indexForTenant(int $tenantId, int $patientId) { return $this->index($patientId, $tenantId); }
    public function newForTenant(int $tenantId, int $patientId) { return $this->new($patientId, $tenantId); }
    public function createForTenant(int $tenantId, int $patientId) { return $this->create($patientId, $tenantId); }
    public function editForTenant(int $tenantId, int $patientId, int $medicationId) { return $this->edit($patientId, $medicationId, $tenantId); }
    public function updateForTenant(int $tenantId, int $patientId, int $medicationId) { return $this->update($patientId, $medicationId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $patientId, int $medicationId) { return $this->delete($patientId, $medicationId, $tenantId); }

    public function index(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientMedicationModel();
        $builder = $model->select('patient_medications.*, doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name')
            ->join('doctor_profiles', 'doctor_profiles.id = patient_medications.prescribing_doctor_id AND doctor_profiles.tenant_id = patient_medications.tenant_id', 'left')
            ->where('patient_medications.tenant_id', $context['tenantId'])->where('patient_medications.patient_id', $patientId);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') $builder->groupStart()->like('patient_medications.medication_name', $search)->orLike('patient_medications.generic_name', $search)->groupEnd();
        $medications = $builder->orderBy('patient_medications.created_at', 'DESC')->paginate(10);
        return view('patient_medications/index', [
            'title' => 'Patient medications', 'patient' => $context['patient'],
            'medications' => $medications, 'pager' => $model->pager,
            'routeBase' => $context['routeBase'], 'search' => $search,
        ]);
    }

    public function new(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        return view('patient_medications/form', $this->formData($context, null));
    }

    public function create(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $data = $this->readData();
        $errors = $this->validateMedicationData($data, $context['tenantId']);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        $data['patient_id'] = $patientId;
        $data['recorded_by'] = session()->get('user_id') ?: null;
        $data['created_by'] = session()->get('user_id') ?: null;
        (new PatientMedicationModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Medication added.');
    }

    public function edit(int $patientId, int $medicationId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $medication = (new PatientMedicationModel())->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->find($medicationId);
        if (! $medication) return redirect()->to($context['routeBase'])->with('error', 'Medication not found.');
        return view('patient_medications/form', $this->formData($context, $medication));
    }

    public function update(int $patientId, int $medicationId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientMedicationModel();
        $medication = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($medicationId);
        if (! $medication) return redirect()->to($context['routeBase'])->with('error', 'Medication not found.');
        $data = $this->readData();
        $errors = $this->validateMedicationData($data, $context['tenantId']);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['updated_by'] = session()->get('user_id') ?: null;
        $model->update($medicationId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Medication updated.');
    }

    public function delete(int $patientId, int $medicationId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientMedicationModel();
        $medication = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($medicationId);
        if (! $medication) return redirect()->to($context['routeBase'])->with('error', 'Medication not found.');
        $model->delete($medicationId);
        return redirect()->to($context['routeBase'])->with('success', 'Medication archived.');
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
            ? "/superadmin/tenants/{$tenantId}/patients/{$patientId}/medications"
            : "/tenant/patients/{$patientId}/medications";
        return ['tenantId' => $tenantId, 'tenant' => $tenant, 'patient' => $patient, 'routeBase' => $base];
    }

    private function formData(array $context, ?array $medication): array
    {
        $doctors = db_connect()->table('doctor_profiles')->select('id, first_name, last_name, doctor_code')
            ->where('tenant_id', $context['tenantId'])->where('status', 'active')->orderBy('last_name', 'ASC')->get()->getResultArray();
        return [
            'title' => $medication ? 'Edit medication' : 'Add medication', 'patient' => $context['patient'],
            'routeBase' => $context['routeBase'], 'medication' => $medication, 'doctors' => $doctors,
            'types' => self::TYPES, 'routes' => self::ROUTES, 'statuses' => self::STATUSES,
        ];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['medication_name', 'generic_name', 'medication_type', 'dosage', 'route', 'frequency', 'instructions', 'start_date', 'end_date', 'status', 'prescribed_by', 'pharmacy', 'notes'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['medication_name'] = (string) ($data['medication_name'] ?? '');
        $data['medication_type'] = (string) ($data['medication_type'] ?? '');
        $data['route'] = $data['route'] === null ? null : (string) $data['route'];
        $data['status'] = (string) ($data['status'] ?? '');
        $doctorId = $this->request->getPost('prescribing_doctor_id');
        $data['prescribing_doctor_id'] = $doctorId !== null && $doctorId !== '' ? (int) $doctorId : null;
        return $data;
    }

    private function validateMedicationData(array $data, int $tenantId): array
    {
        $errors = [];
        if ($data['medication_name'] === '' || strlen($data['medication_name']) > 200) $errors[] = 'Medication name is required and must be 200 characters or fewer.';
        foreach (['generic_name' => 200, 'dosage' => 100, 'frequency' => 150, 'prescribed_by' => 150, 'pharmacy' => 150] as $field => $max) {
            if ($data[$field] !== null && strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be {$max} characters or fewer.";
        }
        if (! in_array($data['medication_type'], self::TYPES, true)) $errors[] = 'Choose a valid medication type.';
        if ($data['route'] !== null && ! in_array($data['route'], self::ROUTES, true)) $errors[] = 'Choose a valid medication route.';
        if (! in_array($data['status'], self::STATUSES, true)) $errors[] = 'Choose a valid medication status.';
        foreach (['start_date', 'end_date'] as $field) {
            if ($data[$field] === null) continue;
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data[$field]);
            if (! $date || $date->format('Y-m-d') !== $data[$field]) $errors[] = 'Enter valid start and end dates.';
        }
        if ($data['start_date'] !== null && $data['end_date'] !== null && $data['end_date'] < $data['start_date']) $errors[] = 'End date cannot be earlier than start date.';
        if ($data['prescribing_doctor_id'] !== null && ! db_connect()->table('doctor_profiles')->where('tenant_id', $tenantId)->where('id', $data['prescribing_doctor_id'])->where('status', 'active')->countAllResults()) {
            $errors[] = 'Choose a doctor belonging to this tenant, or leave it blank.';
        }
        return $errors;
    }
}
