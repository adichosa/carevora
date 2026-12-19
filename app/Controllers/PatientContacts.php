<?php

namespace App\Controllers;

use App\Models\PatientContactModel;
use App\Models\PatientModel;
use Throwable;

class PatientContacts extends BaseController
{
    use TenantContextTrait;

    private const RELATIONSHIPS = [
        'Mother', 'Father', 'Spouse', 'Son', 'Daughter', 'Brother', 'Sister',
        'Legal Guardian', 'Partner', 'Other',
    ];

    public function indexForTenant(int $tenantId, int $patientId) { return $this->index($patientId, $tenantId); }
    public function newForTenant(int $tenantId, int $patientId) { return $this->new($patientId, $tenantId); }
    public function createForTenant(int $tenantId, int $patientId) { return $this->create($patientId, $tenantId); }
    public function editForTenant(int $tenantId, int $patientId, int $contactId) { return $this->edit($patientId, $contactId, $tenantId); }
    public function updateForTenant(int $tenantId, int $patientId, int $contactId) { return $this->update($patientId, $contactId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $patientId, int $contactId) { return $this->delete($patientId, $contactId, $tenantId); }

    public function index(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientContactModel();
        $contacts = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)
            ->orderBy('is_primary', 'DESC')->orderBy('full_name', 'ASC')->paginate(10);
        return view('patient_contacts/index', [
            'title' => 'Patient contacts', 'patient' => $context['patient'],
            'contacts' => $contacts, 'pager' => $model->pager, 'routeBase' => $context['routeBase'],
        ]);
    }

    public function new(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        return view('patient_contacts/form', $this->formData($context, null));
    }

    public function create(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $data = $this->readData();
        $errors = $this->validateContactData($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['tenant_id'] = $context['tenantId'];
        $data['patient_id'] = $patientId;
        $data['created_by'] = session()->get('user_id') ?: null;
        return $this->saveContact($context, $data, null);
    }

    public function edit(int $patientId, int $contactId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $contact = (new PatientContactModel())->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->find($contactId);
        if (! $contact) return redirect()->to($context['routeBase'])->with('error', 'Patient contact not found.');
        return view('patient_contacts/form', $this->formData($context, $contact));
    }

    public function update(int $patientId, int $contactId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientContactModel();
        $contact = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($contactId);
        if (! $contact) return redirect()->to($context['routeBase'])->with('error', 'Patient contact not found.');
        $data = $this->readData();
        $errors = $this->validateContactData($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $data['updated_by'] = session()->get('user_id') ?: null;
        return $this->saveContact($context, $data, $contactId);
    }

    public function delete(int $patientId, int $contactId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientContactModel();
        $contact = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($contactId);
        if (! $contact) return redirect()->to($context['routeBase'])->with('error', 'Patient contact not found.');
        $model->delete($contactId);
        return redirect()->to($context['routeBase'])->with('success', 'Patient contact archived.');
    }

    private function saveContact(array $context, array $data, ?int $contactId)
    {
        $db = db_connect();
        $db->transBegin();
        try {
            // Serialize primary-contact changes on the owning patient row.
            $patient = $db->query('SELECT id FROM patients WHERE tenant_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $context['patient']['id']])->getRowArray();
            if (! $patient) throw new \RuntimeException('Patient is no longer available.');
            if ($data['is_primary']) {
                $clear = $db->table('patient_contacts')->where('tenant_id', $context['tenantId'])
                    ->where('patient_id', $patient['id'])->where('deleted_at', null);
                if ($contactId !== null) $clear->where('id !=', $contactId);
                $clear->update(['is_primary' => 0, 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => session()->get('user_id') ?: null]);
            }
            $model = new PatientContactModel();
            if ($contactId === null) $model->insert($data);
            else $model->update($contactId, $data);
            if (! $db->transStatus()) throw new \RuntimeException('Could not save patient contact.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Patient contact save failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Patient contact could not be saved. Please try again.');
        }
        return redirect()->to($context['routeBase'])->with('success', $contactId === null ? 'Patient contact added.' : 'Patient contact updated.');
    }

    private function tenantContext(?int $requestedTenantId, int $patientId): ?array
    {
        $isSuperAdmin = session()->get('role') === 'superadmin';
        $tenantId = $isSuperAdmin ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $isSuperAdmin && (session()->get('role') !== 'tenant_admin' || $requestedTenantId !== null))) return null;
        $tenant = db_connect()->table('tenants')->where('id', $tenantId)->get()->getRowArray();
        $patient = (new PatientModel())->where('tenant_id', $tenantId)->find($patientId);
        if (! $tenant || ! $patient) return null;
        $base = $isSuperAdmin && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/patients/{$patientId}/contacts" : "/tenant/patients/{$patientId}/contacts";
        return ['tenantId' => $tenantId, 'tenant' => $tenant, 'patient' => $patient, 'routeBase' => $base];
    }

    private function formData(array $context, ?array $contact): array
    {
        return ['title' => $contact ? 'Edit contact' : 'Add contact', 'patient' => $context['patient'], 'routeBase' => $context['routeBase'], 'contact' => $contact, 'relationships' => self::RELATIONSHIPS];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['full_name', 'relationship', 'contact_number', 'alternate_number', 'email', 'address'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['is_primary'] = $this->request->getPost('is_primary') === '1' ? 1 : 0;
        $data['is_emergency'] = $this->request->getPost('is_emergency') === '1' ? 1 : 0;
        $data['is_guardian'] = $this->request->getPost('is_guardian') === '1' ? 1 : 0;
        $data['status'] = (string) $this->request->getPost('status');
        return $data;
    }

    private function validateContactData(array $data): array
    {
        $errors = [];
        foreach (['full_name' => 150, 'contact_number' => 30] as $field => $max) {
            if ($data[$field] === null || $data[$field] === '' || strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required and must be {$max} characters or fewer.";
        }
        if ($data['relationship'] === null || ! in_array($data['relationship'], self::RELATIONSHIPS, true)) $errors[] = 'Choose a valid relationship.';
        foreach (['alternate_number' => 30, 'email' => 150] as $field => $max) {
            if ($data[$field] !== null && strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be {$max} characters or fewer.";
        }
        if ($data['email'] !== null && ! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        return $errors;
    }
}
