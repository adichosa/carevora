<?php

namespace App\Controllers;

use App\Models\PatientDocumentModel;
use App\Models\PatientModel;
use Throwable;

class PatientDocuments extends BaseController
{
    use TenantContextTrait;

    private const TYPES = [
        'identification' => 'Identification', 'laboratory_result' => 'Laboratory result',
        'prescription' => 'Prescription', 'medical_certificate' => 'Medical certificate',
        'referral_letter' => 'Referral letter', 'medical_record' => 'Medical record',
        'imaging' => 'Imaging', 'consent_form' => 'Consent form', 'other' => 'Other',
    ];
    private const VISIBILITIES = ['clinical', 'administrative', 'restricted'];
    private const STATUSES = ['active', 'archived', 'expired'];
    private const MAX_FILE_SIZE = 10485760;
    private const ALLOWED_MIMES = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    ];

    public function indexForTenant(int $tenantId, int $patientId) { return $this->index($patientId, $tenantId); }
    public function newForTenant(int $tenantId, int $patientId) { return $this->new($patientId, $tenantId); }
    public function createForTenant(int $tenantId, int $patientId) { return $this->create($patientId, $tenantId); }
    public function editForTenant(int $tenantId, int $patientId, int $documentId) { return $this->edit($patientId, $documentId, $tenantId); }
    public function updateForTenant(int $tenantId, int $patientId, int $documentId) { return $this->update($patientId, $documentId, $tenantId); }
    public function deleteForTenant(int $tenantId, int $patientId, int $documentId) { return $this->delete($patientId, $documentId, $tenantId); }
    public function downloadForTenant(int $tenantId, int $patientId, int $documentId) { return $this->download($patientId, $documentId, $tenantId); }
    public function previewForTenant(int $tenantId, int $patientId, int $documentId) { return $this->preview($patientId, $documentId, $tenantId); }

    public function index(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientDocumentModel();
        $builder = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId);
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') $builder->groupStart()->like('document_title', $search)->orLike('original_filename', $search)->groupEnd();
        $documents = $builder->orderBy('created_at', 'DESC')->paginate(10);
        return view('patient_documents/index', [
            'title' => 'Patient documents', 'patient' => $context['patient'], 'documents' => $documents,
            'pager' => $model->pager, 'routeBase' => $context['routeBase'], 'search' => $search,
        ]);
    }

    public function new(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        return view('patient_documents/form', $this->formData($context, null));
    }

    public function create(int $patientId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $data = $this->readData();
        $files = $this->request->getFiles()['document_files'] ?? [];
        if (! is_array($files)) $files = [$files];
        $files = array_values(array_filter($files, static fn ($file) => $file && $file->getError() !== UPLOAD_ERR_NO_FILE));
        $errors = $this->validateDocumentData($data);
        if (! $files) $errors[] = 'Choose at least one document file to upload.';
        foreach ($files as $file) $errors = array_merge($errors, $this->validateUpload($file, true));
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $storedPaths = [];
        $insertedIds = [];
        try {
            $model = new PatientDocumentModel();
            foreach ($files as $file) {
                $fileData = $this->storeUpload($file, $context['tenantId'], $patientId);
                $storedPaths[] = $fileData['file_path'];
                $record = array_merge($data, $fileData, [
                    'tenant_id' => $context['tenantId'], 'patient_id' => $patientId,
                    'uploaded_by' => session()->get('user_id') ?: null,
                    'created_by' => session()->get('user_id') ?: null,
                ]);
                $id = $model->insert($record);
                if ($id === false) throw new \RuntimeException('Could not save document metadata.');
                $insertedIds[] = $id;
            }
        } catch (Throwable $exception) {
            $model = new PatientDocumentModel();
            foreach ($insertedIds as $id) $model->delete($id, true);
            foreach ($storedPaths as $path) @unlink(WRITEPATH . 'uploads/' . $path);
            log_message('error', 'Patient document upload failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'The document could not be saved. Please try again.');
        }
        return redirect()->to($context['routeBase'])->with('success', count($files) === 1 ? 'Document uploaded.' : count($files) . ' documents uploaded.');
    }

    public function edit(int $patientId, int $documentId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $document = (new PatientDocumentModel())->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->find($documentId);
        if (! $document) return redirect()->to($context['routeBase'])->with('error', 'Document not found.');
        return view('patient_documents/form', $this->formData($context, $document));
    }

    public function update(int $patientId, int $documentId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientDocumentModel();
        $document = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($documentId);
        if (! $document) return redirect()->to($context['routeBase'])->with('error', 'Document not found.');
        $data = $this->readData();
        $file = $this->request->getFile('document_file');
        $errors = $this->validateDocumentData($data);
        $errors = array_merge($errors, $this->validateUpload($file, false));
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $newFilePath = null;
        try {
            if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                $fileData = $this->storeUpload($file, $context['tenantId'], $patientId);
                $newFilePath = $fileData['file_path'];
                $data = array_merge($data, $fileData);
            }
            $data['updated_by'] = session()->get('user_id') ?: null;
            if ($model->update($documentId, $data) === false) throw new \RuntimeException('Could not update document metadata.');
        } catch (Throwable $exception) {
            if ($newFilePath !== null) @unlink(WRITEPATH . 'uploads/' . $newFilePath);
            log_message('error', 'Patient document update failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'The document could not be updated. Please try again.');
        }
        if ($newFilePath !== null) $this->removeStoredFile($document['file_path']);
        return redirect()->to($context['routeBase'])->with('success', 'Document updated.');
    }

    public function delete(int $patientId, int $documentId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $model = new PatientDocumentModel();
        $document = $model->where('tenant_id', $context['tenantId'])->where('patient_id', $patientId)->find($documentId);
        if (! $document) return redirect()->to($context['routeBase'])->with('error', 'Document not found.');
        $model->delete($documentId);
        return redirect()->to($context['routeBase'])->with('success', 'Document archived.');
    }

    public function download(int $patientId, int $documentId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $document = (new PatientDocumentModel())->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->find($documentId);
        if (! $document) return redirect()->to($context['routeBase'])->with('error', 'Document not found.');
        $base = realpath(WRITEPATH . 'uploads/patient_documents');
        $path = realpath(WRITEPATH . 'uploads/' . $document['file_path']);
        if ($base === false || $path === false || ! str_starts_with($path, $base . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            return redirect()->to($context['routeBase'])->with('error', 'The stored document file is unavailable.');
        }
        return $this->response->download($path, null)->setFileName($document['original_filename']);
    }

    public function preview(int $patientId, int $documentId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId, $patientId);
        if (! $context) return redirect()->to('/')->with('error', 'Patient not found or unavailable.');
        $document = (new PatientDocumentModel())->where('tenant_id', $context['tenantId'])
            ->where('patient_id', $patientId)->find($documentId);
        if (! $document) return $this->response->setStatusCode(404);

        $previewMimes = ['application/pdf', 'image/jpeg', 'image/png'];
        if (! in_array(strtolower((string) $document['mime_type']), $previewMimes, true)) {
            return $this->response->setStatusCode(415);
        }
        $base = realpath(WRITEPATH . 'uploads/patient_documents');
        $path = realpath(WRITEPATH . 'uploads/' . $document['file_path']);
        if ($base === false || $path === false || ! str_starts_with($path, $base . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            return $this->response->setStatusCode(404);
        }

        return $this->response->setContentType(strtolower($document['mime_type']))
            ->setHeader('Content-Disposition', 'inline')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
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
            ? "/superadmin/tenants/{$tenantId}/patients/{$patientId}/documents"
            : "/tenant/patients/{$patientId}/documents";
        return ['tenantId' => $tenantId, 'tenant' => $tenant, 'patient' => $patient, 'routeBase' => $base];
    }

    private function formData(array $context, ?array $document): array
    {
        return [
            'title' => $document ? 'Edit patient document' : 'Upload patient document',
            'patient' => $context['patient'], 'routeBase' => $context['routeBase'], 'document' => $document,
            'types' => self::TYPES, 'visibilities' => self::VISIBILITIES, 'statuses' => self::STATUSES,
        ];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['document_type', 'document_title', 'description', 'document_date', 'expiry_date', 'visibility', 'status'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['document_type'] = (string) ($data['document_type'] ?? '');
        $data['document_title'] = (string) ($data['document_title'] ?? '');
        $data['visibility'] = (string) ($data['visibility'] ?? '');
        $data['status'] = (string) ($data['status'] ?? '');
        return $data;
    }

    private function validateDocumentData(array $data): array
    {
        $errors = [];
        if ($data['document_title'] === '' || strlen($data['document_title']) > 200) $errors[] = 'Document title is required and must be 200 characters or fewer.';
        if (! array_key_exists($data['document_type'], self::TYPES)) $errors[] = 'Choose a valid document type.';
        if (! in_array($data['visibility'], self::VISIBILITIES, true)) $errors[] = 'Choose a valid visibility.';
        if (! in_array($data['status'], self::STATUSES, true)) $errors[] = 'Choose a valid document status.';
        foreach (['document_date', 'expiry_date'] as $field) {
            if ($data[$field] === null) continue;
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data[$field]);
            if (! $date || $date->format('Y-m-d') !== $data[$field]) $errors[] = 'Enter valid document and expiry dates.';
        }
        if ($data['document_date'] !== null && $data['expiry_date'] !== null && $data['expiry_date'] < $data['document_date']) $errors[] = 'Expiry date cannot be earlier than document date.';
        return $errors;
    }

    private function validateUpload($file, bool $required): array
    {
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) return $required ? ['Choose a document file to upload.'] : [];
        if (! $file->isValid()) return ['The document upload failed. Choose the file again.'];
        if ($file->getSize() > self::MAX_FILE_SIZE) return ['Documents must be 10 MB or smaller.'];
        $extension = strtolower($file->getExtension());
        $mime = strtolower((string) $file->getMimeType());
        if (! isset(self::ALLOWED_MIMES[$extension]) || ! in_array($mime, self::ALLOWED_MIMES[$extension], true)) {
            return ['Allowed files are PDF, JPG, PNG, DOC, and DOCX documents.'];
        }
        return [];
    }

    private function storeUpload($file, int $tenantId, int $patientId): array
    {
        $extension = strtolower($file->getExtension());
        $mimeType = strtolower((string) $file->getMimeType());
        $fileSize = $file->getSize();
        $originalName = basename(str_replace('\\', '/', $file->getClientName()));
        $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName) ?: 'document.' . $extension;
        $directory = WRITEPATH . 'uploads/patient_documents/' . $tenantId . '/' . $patientId;
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) throw new \RuntimeException('Could not create document storage directory.');
        $storedName = bin2hex(random_bytes(20)) . '.' . $extension;
        $file->move($directory, $storedName);
        return [
            'original_filename' => mb_substr($originalName, 0, 255),
            'stored_filename' => $storedName,
            'file_path' => 'patient_documents/' . $tenantId . '/' . $patientId . '/' . $storedName,
            'file_extension' => $extension,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ];
    }

    private function removeStoredFile(string $relativePath): void
    {
        $path = realpath(WRITEPATH . 'uploads/' . $relativePath);
        $base = realpath(WRITEPATH . 'uploads/patient_documents');
        if ($path !== false && $base !== false && str_starts_with($path, $base . DIRECTORY_SEPARATOR) && is_file($path)) @unlink($path);
    }
}
