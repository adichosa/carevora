<?php

namespace App\Controllers;

use App\Models\PatientAllergyModel;
use App\Models\PatientModel;

class PatientAllergies extends BaseController
{
    use TenantContextTrait;

    private const TYPES = [
        'medication' => 'Medication', 'food' => 'Food', 'environmental' => 'Environmental',
        'chemical' => 'Chemical', 'insect' => 'Insect', 'latex' => 'Latex', 'other' => 'Other',
    ];
    private const SEVERITIES = ['mild', 'moderate', 'severe', 'life_threatening', 'unknown'];
    private const STATUSES = ['active', 'inactive', 'unconfirmed'];

    public function indexForTenant(int $tenantId, int $patientId) { return $this->index($patientId, $tenantId); }
    public function newForTenant(int $tenantId, int $patientId) { return $this->new($patientId, $tenantId); }
    public function createForTenant(int $tenantId, int $patientId) { return $this->create($patientId, $tenantId); }
    public function editForTenant(int $tenantId, int $patientId, int $allergyId) { return $this->edit($patientId, $allergyId, $tenantId); }
    public function updateForTenant(int $tenantId, int $patientId, int $allergyId) { return $this->update($patientId, $allergyId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $patientId, int $allergyId) { return $this->delete($patientId, $allergyId, $tenantId); }

    public function index(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientAllergyModel();
        $builder = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') $builder->groupStart()->like('allergen', $search)->orLike('reaction', $search)->groupEnd();
        $allergies = $builder->orderBy('created_at', 'DESC')->paginate(10);
        return view('patient_allergies/index', [
            'title' => 'Patient allergies', 'patient' => $context['patient'], 'allergies' => $allergies,
            'pager' => $model->pager, 'routeBase' => $context['routeBase'], 'search' => $search,
        ]);
    }

    public function new(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        return view('patient_allergies/form', $this->formData($context, null));
    }

    public function create(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $data = $this->readData();
        $errors = $this->validateAllergyData($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        $data['patient_id'] = $patientId;
        $data['recorded_by'] = session()->get('user_id') ?: null;
        $data['created_by'] = session()->get('user_id') ?: null;
        (new PatientAllergyModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Allergy added.');
    }

    public function edit(int $patientId, int $allergyId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $allergy = (new PatientAllergyModel())->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->find($allergyId);
        if (! $allergy) return redirect()->to($context['routeBase'])->with('error', 'Allergy not found.');
        return view('patient_allergies/form', $this->formData($context, $allergy));
    }

    public function update(int $patientId, int $allergyId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientAllergyModel();
        $allergy = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($allergyId);
        if (! $allergy) return redirect()->to($context['routeBase'])->with('error', 'Allergy not found.');
        $data = $this->readData();
        $errors = $this->validateAllergyData($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['updated_by'] = session()->get('user_id') ?: null;
        $model->update($allergyId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Allergy updated.');
    }

    public function delete(int $patientId, int $allergyId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientAllergyModel();
        $allergy = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($allergyId);
        if (! $allergy) return redirect()->to($context['routeBase'])->with('error', 'Allergy not found.');
        $model->delete($allergyId);
        return redirect()->to($context['routeBase'])->with('success', 'Allergy archived.');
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
            ? "/superadmin/tenants/{$tenantId}/patients/{$patientId}/allergies"
            : "/tenant/patients/{$patientId}/allergies";
        return ['tenantId' => $tenantId, 'tenant' => $tenant, 'patient' => $patient, 'routeBase' => $base];
    }

    private function formData(array $context, ?array $allergy): array
    {
        return [
            'title' => $allergy ? 'Edit allergy' : 'Add allergy', 'patient' => $context['patient'],
            'routeBase' => $context['routeBase'], 'allergy' => $allergy,
            'types' => self::TYPES, 'severities' => self::SEVERITIES, 'statuses' => self::STATUSES,
        ];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['allergen', 'allergy_type', 'reaction', 'severity', 'onset_date', 'status', 'treatment', 'notes'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['allergen'] = (string) ($data['allergen'] ?? '');
        $data['allergy_type'] = (string) ($data['allergy_type'] ?? '');
        $data['severity'] = (string) ($data['severity'] ?? '');
        $data['status'] = (string) ($data['status'] ?? '');
        return $data;
    }

    private function validateAllergyData(array $data): array
    {
        $errors = [];
        if ($data['allergen'] === '' || strlen($data['allergen']) > 200) $errors[] = 'Allergen is required and must be 200 characters or fewer.';
        if (! array_key_exists($data['allergy_type'], self::TYPES)) $errors[] = 'Choose a valid allergy type.';
        if (! in_array($data['severity'], self::SEVERITIES, true)) $errors[] = 'Choose a valid severity.';
        if (! in_array($data['status'], self::STATUSES, true)) $errors[] = 'Choose a valid allergy status.';
        if ($data['onset_date'] !== null) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data['onset_date']);
            if (! $date || $date->format('Y-m-d') !== $data['onset_date']) $errors[] = 'Enter a valid onset date.';
        }
        return $errors;
    }
}
