<?php

namespace App\Controllers;

use App\Models\PatientConsentModel;
use App\Models\PatientDocumentModel;
use App\Models\PatientModel;
use DateTimeImmutable;

class PatientConsents extends BaseController
{
    use TenantContextTrait;

    private const TYPES = [
        'general_treatment' => 'General treatment', 'data_privacy' => 'Data privacy',
        'medical_procedure' => 'Medical procedure', 'telemedicine' => 'Telemedicine',
        'information_sharing' => 'Information sharing', 'medical_records_release' => 'Medical records release',
        'financial_responsibility' => 'Financial responsibility', 'other' => 'Other',
    ];
    private const STATUSES = ['granted', 'declined', 'revoked', 'expired'];
    private const METHODS = ['written', 'electronic', 'verbal', 'representative'];

    public function indexForTenant(int $tenantId, int $patientId) { return $this->index($patientId, $tenantId); }
    public function newForTenant(int $tenantId, int $patientId) { return $this->new($patientId, $tenantId); }
    public function createForTenant(int $tenantId, int $patientId) { return $this->create($patientId, $tenantId); }
    public function editForTenant(int $tenantId, int $patientId, int $consentId) { return $this->edit($patientId, $consentId, $tenantId); }
    public function updateForTenant(int $tenantId, int $patientId, int $consentId) { return $this->update($patientId, $consentId, $tenantId); }

    public function index(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientConsentModel();
        $builder = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') $builder->groupStart()->like('consent_title', $search)->orLike('consent_description', $search)->groupEnd();
        $consents = $builder->orderBy('consent_date', 'DESC')->paginate(10);
        return view('patient_consents/index', [
            'title' => 'Patient consents', 'patient' => $context['patient'], 'consents' => $consents,
            'pager' => $model->pager, 'routeBase' => $context['routeBase'], 'search' => $search,
        ]);
    }

    public function new(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        return view('patient_consents/form', $this->formData($context, null));
    }

    public function create(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $data = $this->readData();
        $errors = $this->validateConsentData($data, $context['tenantId'], $patientId);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $data['tenant_id'] = $context['tenantId'];
        $data['patient_id'] = $patientId;
        $data['recorded_by'] = session()->get('user_id') ?: null;
        $data['created_by'] = session()->get('user_id') ?: null;
        $data['ip_address'] = $this->request->getIPAddress();
        $data['user_agent'] = substr((string) $this->request->getUserAgent(), 0, 65535);
        $data['revoked_at'] = $data['consent_status'] === 'revoked' ? date('Y-m-d H:i:s') : null;
        (new PatientConsentModel())->insert($data);
        return redirect()->to($context['routeBase'])->with('success', 'Consent recorded.');
    }

    public function edit(int $patientId, int $consentId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $consent = (new PatientConsentModel())->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->find($consentId);
        if (! $consent) return redirect()->to($context['routeBase'])->with('error', 'Consent not found.');
        return view('patient_consents/form', $this->formData($context, $consent));
    }

    public function update(int $patientId, int $consentId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientConsentModel();
        $consent = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($consentId);
        if (! $consent) return redirect()->to($context['routeBase'])->with('error', 'Consent not found.');
        $data = $this->readData();
        $errors = $this->validateConsentData($data, $context['tenantId'], $patientId);
        if ($consent['consent_status'] === 'revoked' && $data['consent_status'] !== 'revoked') {
            $errors[] = 'A revoked consent record cannot be reactivated. Record a new consent instead.';
        }
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $data['revoked_at'] = $consent['revoked_at'];
        if ($data['consent_status'] === 'revoked' && $data['revoked_at'] === null) $data['revoked_at'] = date('Y-m-d H:i:s');
        $data['updated_by'] = session()->get('user_id') ?: null;
        $model->update($consentId, $data);
        return redirect()->to($context['routeBase'])->with('success', 'Consent updated.');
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
            ? "/superadmin/tenants/{$tenantId}/patients/{$patientId}/consents"
            : "/tenant/patients/{$patientId}/consents";
        return ['tenantId' => $tenantId, 'patient' => $patient, 'routeBase' => $base];
    }

    private function formData(array $context, ?array $consent): array
    {
        $documents = (new PatientDocumentModel())->withDeleted()->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $context['patient']['id'])->orderBy('created_at', 'DESC')->findAll();
        return [
            'title' => $consent ? 'Edit patient consent' : 'Record patient consent',
            'patient' => $context['patient'], 'routeBase' => $context['routeBase'], 'consent' => $consent,
            'documents' => $documents, 'types' => self::TYPES, 'statuses' => self::STATUSES, 'methods' => self::METHODS,
        ];
    }

    private function readData(): array
    {
        $data = [];
        foreach ([
            'consent_type', 'consent_title', 'consent_description', 'consent_version', 'consent_status',
            'consent_date', 'expiry_date', 'consent_method', 'representative_name',
            'representative_relationship', 'witness_name', 'document_id', 'notes',
        ] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        foreach (['consent_type', 'consent_title', 'consent_status', 'consent_method'] as $field) $data[$field] = (string) ($data[$field] ?? '');
        if ($data['document_id'] !== null && ctype_digit((string) $data['document_id'])) $data['document_id'] = (int) $data['document_id'];
        return $data;
    }

    private function validateConsentData(array &$data, int $tenantId, int $patientId): array
    {
        $errors = [];
        if (! array_key_exists($data['consent_type'], self::TYPES)) $errors[] = 'Choose a valid consent type.';
        if ($data['consent_title'] === '' || strlen($data['consent_title']) > 200) $errors[] = 'Consent title is required and must be 200 characters or fewer.';
        if (! in_array($data['consent_status'], self::STATUSES, true)) $errors[] = 'Choose a valid consent status.';
        if (! in_array($data['consent_method'], self::METHODS, true)) $errors[] = 'Choose a valid consent method.';
        foreach (['consent_version' => 50, 'representative_name' => 150, 'representative_relationship' => 100, 'witness_name' => 150] as $field => $max) {
            if ($data[$field] !== null && strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be {$max} characters or fewer.";
        }
        foreach (['consent_date', 'expiry_date'] as $field) {
            if ($data[$field] === null) {
                if ($field === 'consent_date') $errors[] = 'Consent date is required.';
                continue;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', (string) $data[$field]);
            if (! $date || $date->format('Y-m-d\\TH:i') !== $data[$field]) {
                $errors[] = 'Enter valid consent and expiry date/times.';
                continue;
            }
            $data[$field] = $date->format('Y-m-d H:i:s');
        }
        if ($data['document_id'] !== null) {
            if (! is_int($data['document_id'])) {
                $errors[] = 'Choose a valid patient document.';
            } else {
                $document = (new PatientDocumentModel())->where('tenant_id', $tenantId)
                    ->where('patient_id', $patientId)->find($data['document_id']);
                if (! $document) $errors[] = 'Choose a document belonging to this patient.';
            }
        }
        return $errors;
    }
}
