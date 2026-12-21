<?php

namespace App\Controllers;

use App\Models\PatientModel;
use App\Models\PatientDocumentModel;
use App\Models\PatientConsentModel;
use App\Models\AppointmentModel;
use App\Libraries\PatientTimelineService;
use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

class Patients extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function newForTenant(int $tenantId) { return $this->new($tenantId); }
    public function createForTenant(int $tenantId) { return $this->create($tenantId); }
    public function editForTenant(int $tenantId, int $patientId) { return $this->edit($patientId, $tenantId); }
    public function updateForTenant(int $tenantId, int $patientId) { return $this->update($patientId, $tenantId); }
    public function toggleForTenant(int $tenantId, int $patientId) { return $this->toggle($patientId, $tenantId); }
    public function showForTenant(int $tenantId, int $patientId) { return $this->show($patientId, $tenantId); }
    public function timelineForTenant(int $tenantId, int $patientId) { return $this->timeline($patientId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patients.');
        $model = new PatientModel();
        $builder = $model->where('tenant_id', $context['tenantId']);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') {
            $builder->groupStart()->like('patient_no', $search)->orLike('first_name', $search)
                ->orLike('last_name', $search)->orLike('email', $search)->orLike('contact_number', $search)->groupEnd();
        }
        $patients = $builder->orderBy('last_name', 'ASC')->orderBy('first_name', 'ASC')->paginate(10);
        return view('patients/index', [
            'title' => 'Patients', 'patients' => $patients, 'pager' => $model->pager,
            'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'],
            'canManage' => $context['canManage'], 'search' => $search,
        ]);
    }

    public function show(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patients.');
        $patient = (new PatientModel())->where('tenant_id', $context['tenantId'])->find($patientId);
        if (! $patient) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Patient not found.');
        $contacts = db_connect()->table('patient_contacts')->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->where('deleted_at', null)->orderBy('is_primary', 'DESC')->get()->getResultArray();
        $allergies = db_connect()->table('patient_allergies')->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->whereIn('status', ['active', 'unconfirmed'])
            ->where('deleted_at', null)->orderBy('severity', 'DESC')->get()->getResultArray();
        $db = db_connect();
        $medications = [];
        if ($db->tableExists('patient_medications')) {
            $medications = $db->table('patient_medications')->where('tenant_id', $context['tenantId'])
                ->where('patient_id', $patientId)->where('status', 'active')
                ->where('deleted_at', null)->orderBy('medication_name', 'ASC')->get()->getResultArray();
        }
        $documents = [];
        if ($db->tableExists('patient_documents')) {
            $documents = (new PatientDocumentModel())->where('tenant_id', $context['tenantId'])
                ->where('patient_id', $patientId)->orderBy('created_at', 'DESC')->findAll(6);
        }
        $consents = [];
        if ($db->tableExists('patient_consents')) {
            $consents = (new PatientConsentModel())->where('tenant_id', $context['tenantId'])
                ->where('patient_id', $patientId)->orderBy('consent_date', 'DESC')->findAll(5);
        }
        $appointments = [];
        if ($db->tableExists('appointments')) {
            $appointments = (new AppointmentModel())->select('appointments.*, doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name, clinic_branches.branch_name')
                ->join('doctor_profiles', 'doctor_profiles.id = appointments.doctor_id AND doctor_profiles.tenant_id = appointments.tenant_id')
                ->join('clinic_branches', 'clinic_branches.id = appointments.branch_id AND clinic_branches.tenant_id = appointments.tenant_id')
                ->where('appointments.tenant_id', $context['tenantId'])->where('appointments.patient_id', $patientId)
                ->orderBy('appointments.appointment_date', 'DESC')->orderBy('appointments.start_time', 'DESC')->findAll(5);
        }
        return view('patients/show', [
            'title' => 'Patient ' . $patient['patient_no'], 'patient' => $patient,
            'contacts' => $contacts, 'allergies' => $allergies, 'medications' => $medications,
            'documents' => $documents, 'consents' => $consents, 'appointments' => $appointments,
            'routeBase' => $context['routeBase'],
            'appointmentsRouteBase' => str_replace('/patients', '/appointments', $context['routeBase']),
            'patientQueuesRouteBase' => str_replace('/patients', '/patient-queues', $context['routeBase']),
        ]);
    }

    public function timeline(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient records.');
        $patient = (new PatientModel())->where('tenant_id', $context['tenantId'])->find($patientId);
        if (! $patient) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Patient not found.');

        $filter = trim((string) $this->request->getGet('type'));
        $allowed = ['consultations', 'diagnoses', 'procedures'];
        if (! in_array($filter, $allowed, true)) $filter = '';
        $events = (new PatientTimelineService())->events($context['tenantId'], $patientId, $context['routeBase']);
        if ($filter !== '') {
            $types = ['consultations' => ['appointment', 'encounter', 'vital_signs'], 'diagnoses' => ['diagnosis'], 'procedures' => ['procedure']];
            $events = array_values(array_filter($events, static fn (array $event): bool => in_array($event['type'], $types[$filter], true)));
        }
        return view('patients/timeline', ['title' => 'Medical timeline · ' . $patient['patient_no'], 'patient' => $patient,
            'events' => $events, 'filter' => $filter, 'routeBase' => $context['routeBase']]);
    }

    public function new(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to register patients.');
        return view('patients/form', $this->formData($context, null));
    }

    public function create(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to register patients.');
        $data = $this->readData();
        $errors = $this->validatePatientData($data);
        $photo = $this->profilePhotoFile($errors);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $db = db_connect();
        $db->transBegin();
        try {
            // Insert the tenant counter once, then lock and increment it in this transaction.
            $db->query('INSERT IGNORE INTO patient_sequences (tenant_id, current_number) VALUES (?, 0)', [$context['tenantId']]);
            $sequence = $db->query(
                'SELECT current_number FROM patient_sequences WHERE tenant_id = ? FOR UPDATE',
                [$context['tenantId']]
            )->getRowArray();
            if (! $sequence) throw new \RuntimeException('Could not allocate a patient number.');

            $nextNumber = (int) $sequence['current_number'] + 1;
            $db->table('patient_sequences')->where('tenant_id', $context['tenantId'])->update(['current_number' => $nextNumber]);
            $data['tenant_id'] = $context['tenantId'];
            $data['patient_no'] = 'CV-' . str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
            $data['created_by'] = session()->get('user_id') ?: null;
            $patientModel = new PatientModel();
            $patientModel->insert($data);
            $patientId = (int) $patientModel->getInsertID();
            if ($photo) {
                $data['profile_photo_path'] = $this->storeProfilePhoto($photo);
                $db->table('patients')->where('tenant_id', $context['tenantId'])->where('id', $patientId)->update(['profile_photo_path' => $data['profile_photo_path']]);
            }
            if (! $db->transStatus()) throw new \RuntimeException('Could not save the patient record.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Patient registration failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Patient registration could not be completed. Please try again.');
        }

        return redirect()->to($context['routeBase'])->with('success', 'Patient registered successfully.');
    }

    public function edit(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit patients.');
        $patient = (new PatientModel())->where('tenant_id', $context['tenantId'])->find($patientId);
        if (! $patient) return redirect()->to($context['routeBase'])->with('error', 'Patient not found.');
        return view('patients/form', $this->formData($context, $patient));
    }

    public function update(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to edit patients.');
        $model = new PatientModel();
        $patient = $model->where('tenant_id', $context['tenantId'])->find($patientId);
        if (! $patient) return redirect()->to($context['routeBase'])->with('error', 'Patient not found.');
        $data = $this->readData();
        $errors = $this->validatePatientData($data);
        $photo = $this->profilePhotoFile($errors);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $oldPhoto = $patient['profile_photo_path'] ?? null;
        if ($photo) $data['profile_photo_path'] = $this->storeProfilePhoto($photo);
        $data['updated_by'] = session()->get('user_id') ?: null;
        $model->update($patientId, $data);
        if ($photo && $oldPhoto && preg_match('/^[a-zA-Z0-9._-]+$/', $oldPhoto)) {
            $oldFile = WRITEPATH . 'uploads/patient_profiles' . DIRECTORY_SEPARATOR . $oldPhoto;
            if (is_file($oldFile)) @unlink($oldFile);
        }
        return redirect()->to($context['routeBase'])->with('success', 'Patient details updated.');
    }

    public function photo(int $patientId, ?int $requestedTenantId = null)
    {
        $superAdmin = session()->get('role') === 'superadmin';
        $role = session()->get('role');
        $tenantId = $superAdmin ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $superAdmin && (! in_array($role, ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return $this->response->setStatusCode(404);
        if (! db_connect()->table('tenants')->where('id', $tenantId)->countAllResults()) return $this->response->setStatusCode(404);
        $patient = (new PatientModel())->where('tenant_id', $tenantId)->find($patientId);
        $name = (string) ($patient['profile_photo_path'] ?? '');
        if (! $patient || ! preg_match('/^[a-zA-Z0-9._-]+$/', $name)) return $this->response->setStatusCode(404);
        $path = WRITEPATH . 'uploads/patient_profiles' . DIRECTORY_SEPARATOR . $name;
        if (! is_file($path)) return $this->response->setStatusCode(404);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) return $this->response->setStatusCode(404);
        return $this->response->setHeader('Content-Type', $mime)->setHeader('Cache-Control', 'private, max-age=3600')->setBody((string) file_get_contents($path));
    }

    public function toggle(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context || ! $context['canManage']) return redirect()->to('/')->with('error', 'You do not have permission to change patient status.');
        $model = new PatientModel();
        $patient = $model->where('tenant_id', $context['tenantId'])->find($patientId);
        if (! $patient) return redirect()->to($context['routeBase'])->with('error', 'Patient not found.');
        $model->update($patientId, [
            'status' => $patient['status'] === 'active' ? 'inactive' : 'active',
            'updated_by' => session()->get('user_id') ?: null,
        ]);
        return redirect()->to($context['routeBase'])->with('success', 'Patient status updated.');
    }

    private function tenantContext(?int $requestedTenantId): ?array
    {
        $isSuperAdmin = session()->get('role') === 'superadmin';
        $tenantId = $isSuperAdmin ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $isSuperAdmin && (session()->get('role') !== 'tenant_admin' || $requestedTenantId !== null))) return null;
        $tenant = db_connect()->table('tenants')->where('id', $tenantId)->get()->getRowArray();
        if (! $tenant) return null;
        return [
            'tenantId' => $tenantId, 'tenant' => $tenant,
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/patients" : '/tenant/patients',
            'canManage' => true,
        ];
    }

    private function formData(array $context, ?array $patient): array
    {
        return ['title' => $patient ? 'Edit patient' : 'Register patient', 'tenant' => $context['tenant'], 'routeBase' => $context['routeBase'], 'patient' => $patient];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['first_name', 'middle_name', 'last_name', 'suffix', 'birth_date', 'sex', 'civil_status', 'nationality', 'contact_number', 'email', 'address', 'barangay', 'city', 'province', 'postal_code', 'blood_type'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['first_name'] = (string) ($data['first_name'] ?? '');
        $data['last_name'] = (string) ($data['last_name'] ?? '');
        $data['email'] = $data['email'] === null ? null : strtolower($data['email']);
        $data['status'] = (string) $this->request->getPost('status');
        return $data;
    }

    private function validatePatientData(array $data): array
    {
        $errors = [];
        foreach (['first_name' => 100, 'last_name' => 100] as $field => $max) {
            if ($data[$field] === '' || strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required and must be {$max} characters or fewer.";
        }
        foreach (['middle_name' => 100, 'suffix' => 20, 'sex' => 20, 'civil_status' => 30, 'nationality' => 100, 'contact_number' => 30, 'email' => 150, 'barangay' => 100, 'city' => 100, 'province' => 100, 'postal_code' => 20, 'blood_type' => 10] as $field => $max) {
            if ($data[$field] !== null && strlen($data[$field]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be {$max} characters or fewer.";
        }
        if ($data['email'] !== null && ! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if ($data['birth_date'] !== null) {
            $birthDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $data['birth_date']);
            if (! $birthDate || $birthDate->format('Y-m-d') !== $data['birth_date']) $errors[] = 'Enter a valid date of birth.';
        }
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        return $errors;
    }

    private function profilePhotoFile(array &$errors): ?UploadedFile
    {
        $photo = $this->request->getFile('profile_photo');
        if (! $photo || $photo->getError() === UPLOAD_ERR_NO_FILE) return null;
        if (! $photo->isValid() || $photo->hasMoved() || ! in_array($photo->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true) || $photo->getSizeByUnit('mb') > 5) {
            $errors[] = 'Choose a JPG, PNG, or WebP profile photo no larger than 5 MB.';
            return null;
        }
        return $photo;
    }

    private function storeProfilePhoto(UploadedFile $photo): string
    {
        $directory = WRITEPATH . 'uploads/patient_profiles';
        if (! is_dir($directory) && ! @mkdir($directory, 0750, true) && ! is_dir($directory)) throw new \RuntimeException('Patient profile photo directory is not writable.');
        $name = $photo->getRandomName();
        $photo->move($directory, $name);
        return $name;
    }
}
