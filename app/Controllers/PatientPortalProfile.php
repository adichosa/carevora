<?php

namespace App\Controllers;

use Throwable;

class PatientPortalProfile extends BaseController
{
    public function index()
    {
        $ctx = $this->portalContext();
        if (! $ctx) return redirect()->to('/portal/login');
        $db = db_connect();
        $patient = $ctx['patient'];
        $contacts = $db->table('patient_contacts')->where('tenant_id', $ctx['tenantId'])->where('patient_id', $ctx['patientId'])->where('deleted_at', null)->where('status', 'active')->orderBy('is_emergency', 'DESC')->orderBy('is_primary', 'DESC')->get()->getResultArray();
        $history = $db->table('patient_medical_history')->where('tenant_id', $ctx['tenantId'])->where('patient_id', $ctx['patientId'])->where('deleted_at', null)->orderBy('created_at', 'DESC')->get()->getResultArray();
        $allergies = $db->table('patient_allergies')->where('tenant_id', $ctx['tenantId'])->where('patient_id', $ctx['patientId'])->where('deleted_at', null)->where('status', 'active')->orderBy('allergen')->get()->getResultArray();
        $medications = $db->table('patient_medications')->where('tenant_id', $ctx['tenantId'])->where('patient_id', $ctx['patientId'])->where('deleted_at', null)->where('status', 'active')->orderBy('created_at', 'DESC')->get()->getResultArray();
        $requests = $db->table('patient_profile_change_requests')->where('tenant_id', $ctx['tenantId'])->where('patient_id', $ctx['patientId'])->orderBy('created_at', 'DESC')->limit(20)->get()->getResultArray();
        return view('patient_portal/profile', ['title' => 'My profile', 'patient' => $patient, 'account' => $ctx['account'], 'contacts' => $contacts, 'history' => $history, 'allergies' => $allergies, 'medications' => $medications, 'requests' => $requests]);
    }

    public function updateContact()
    {
        $ctx = $this->portalContext();
        if (! $ctx) return redirect()->to('/portal/login');
        $contactNumber = trim((string) $this->request->getPost('contact_number'));
        $address = trim((string) $this->request->getPost('address'));
        if (strlen($contactNumber) > 30 || strlen($address) > 1000) return redirect()->back()->withInput()->with('error', 'Contact number or address is too long.');
        db_connect()->table('patients')->where('tenant_id', $ctx['tenantId'])->where('id', $ctx['patientId'])->update([
            'contact_number' => $contactNumber === '' ? null : $contactNumber,
            'address' => $address === '' ? null : $address,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/portal/profile')->with('success', 'Your contact details were updated.');
    }

    public function uploadPhoto()
    {
        $ctx = $this->portalContext();
        if (! $ctx) return redirect()->to('/portal/login');
        $photo = $this->request->getFile('profile_photo');
        if (! $photo || ! $photo->isValid() || $photo->hasMoved() || ! in_array($photo->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true) || $photo->getSizeByUnit('mb') > 5) {
            return redirect()->back()->with('error', 'Choose a JPG, PNG, or WebP photo no larger than 5 MB.');
        }
        $directory = WRITEPATH . 'uploads/patient_profiles';
        if (! is_dir($directory) && ! @mkdir($directory, 0750, true) && ! is_dir($directory)) {
            log_message('error', 'Patient profile upload directory is not writable: {path}', ['path' => $directory]);
            return redirect()->back()->with('error', 'Photo upload is unavailable right now. Please contact the clinic.');
        }
        $name = $photo->getRandomName();
        $photo->move($directory, $name);
        $relative = $name;
        db_connect()->table('patients')->where('tenant_id', $ctx['tenantId'])->where('id', $ctx['patientId'])->update(['profile_photo_path' => $relative, 'updated_at' => date('Y-m-d H:i:s')]);
        $oldPath = $ctx['patient']['profile_photo_path'] ?? null;
        if ($oldPath && preg_match('/^[a-zA-Z0-9._-]+$/', $oldPath) && is_file($directory . DIRECTORY_SEPARATOR . $oldPath)) @unlink($directory . DIRECTORY_SEPARATOR . $oldPath);
        return redirect()->to('/portal/profile')->with('success', 'Profile photo updated.');
    }

    public function photo()
    {
        $ctx = $this->portalContext();
        if (! $ctx) return redirect()->to('/portal/login');
        $name = (string) ($ctx['patient']['profile_photo_path'] ?? '');
        if (! preg_match('/^[a-zA-Z0-9._-]+$/', $name)) return $this->response->setStatusCode(404);
        $path = WRITEPATH . 'uploads/patient_profiles' . DIRECTORY_SEPARATOR . $name;
        if (! is_file($path)) return $this->response->setStatusCode(404);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) return $this->response->setStatusCode(404);
        return $this->response->setHeader('Content-Type', $mime)->setHeader('Cache-Control', 'private, max-age=3600')->setBody((string) file_get_contents($path));
    }

    public function saveEmergencyContact(?int $contactId = null)
    {
        $ctx = $this->portalContext();
        if (! $ctx) return redirect()->to('/portal/login');
        $name = trim((string) $this->request->getPost('full_name'));
        $relationship = trim((string) $this->request->getPost('relationship'));
        $phone = trim((string) $this->request->getPost('contact_number'));
        $email = trim((string) $this->request->getPost('email'));
        if ($name === '' || strlen($name) > 150 || $relationship === '' || strlen($relationship) > 50 || $phone === '' || strlen($phone) > 30 || ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL))) return redirect()->back()->withInput()->with('error', 'Enter a valid emergency contact name, relationship, phone, and email.');
        $db = db_connect();
        $data = ['full_name' => $name, 'relationship' => $relationship, 'contact_number' => $phone, 'email' => $email ?: null, 'is_emergency' => 1, 'status' => 'active', 'updated_at' => date('Y-m-d H:i:s')];
        if ($contactId) {
            $contact = $db->table('patient_contacts')->where('tenant_id', $ctx['tenantId'])->where('patient_id', $ctx['patientId'])->where('id', $contactId)->where('is_emergency', 1)->where('deleted_at', null)->get()->getRowArray();
            if (! $contact) return redirect()->to('/portal/profile')->with('error', 'Emergency contact not found.');
            $db->table('patient_contacts')->where('id', $contactId)->where('tenant_id', $ctx['tenantId'])->update($data);
        } else {
            $data += ['tenant_id' => $ctx['tenantId'], 'patient_id' => $ctx['patientId'], 'is_primary' => 0, 'is_guardian' => 0, 'created_at' => date('Y-m-d H:i:s')];
            $db->table('patient_contacts')->insert($data);
        }
        return redirect()->to('/portal/profile')->with('success', 'Emergency contact saved.');
    }

    public function requestChange()
    {
        $ctx = $this->portalContext();
        if (! $ctx) return redirect()->to('/portal/login');
        $field = (string) $this->request->getPost('field_name');
        $allowed = ['first_name', 'middle_name', 'last_name', 'birth_date', 'sex', 'civil_status', 'allergy'];
        $value = trim((string) $this->request->getPost('requested_value'));
        $reason = trim((string) $this->request->getPost('reason'));
        if (! in_array($field, $allowed, true) || $value === '' || strlen($value) > 2000 || strlen($reason) > 2000) return redirect()->back()->withInput()->with('error', 'Enter a valid requested change and optional reason.');
        $oldValue = $field === 'allergy' ? null : (string) ($ctx['patient'][$field] ?? '');
        db_connect()->table('patient_profile_change_requests')->insert([
            'tenant_id' => $ctx['tenantId'], 'patient_id' => $ctx['patientId'], 'portal_account_id' => $ctx['accountId'],
            'field_name' => $field, 'old_value' => $oldValue, 'requested_value' => $value, 'reason' => $reason ?: null,
            'status' => 'pending', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/portal/profile')->with('success', 'Your change request was sent to the clinic for review.');
    }

    public function cancelRequest(int $requestId)
    {
        $ctx = $this->portalContext();
        if (! $ctx) return redirect()->to('/portal/login');
        db_connect()->table('patient_profile_change_requests')->where('id', $requestId)->where('tenant_id', $ctx['tenantId'])->where('patient_id', $ctx['patientId'])->where('status', 'pending')->update(['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('/portal/profile')->with('success', 'Change request cancelled.');
    }

    public function reviewQueue(?int $tenantId = null)
    {
        $ctx = $this->staffContext($tenantId);
        if (! $ctx) return redirect()->to('/')->with('error', 'You do not have access to profile change requests.');
        $requests = db_connect()->table('patient_profile_change_requests r')->select('r.*,p.patient_no,p.first_name,p.last_name,a.email')
            ->join('patients p', 'p.id=r.patient_id AND p.tenant_id=r.tenant_id')->join('patient_portal_accounts a', 'a.id=r.portal_account_id AND a.tenant_id=r.tenant_id')
            ->where('r.tenant_id', $ctx['tenantId'])->orderBy('FIELD(r.status, "pending", "approved", "rejected", "cancelled")', '', false)->orderBy('r.created_at', 'DESC')->limit(200)->get()->getResultArray();
        return view('patient_profile_change_requests/index', ['title' => 'Patient profile change requests', 'requests' => $requests, 'base' => $ctx['base']]);
    }

    public function review(int $requestId, ?int $tenantId = null)
    {
        $ctx = $this->staffContext($tenantId);
        if (! $ctx) return redirect()->to('/')->with('error', 'You do not have access to profile change requests.');
        $action = (string) $this->request->getPost('decision');
        $notes = trim((string) $this->request->getPost('review_notes'));
        if (! in_array($action, ['approved', 'rejected'], true) || strlen($notes) > 2000) return redirect()->back()->with('error', 'Choose approve or reject and enter valid notes.');
        $db = db_connect();
        $db->transBegin();
        try {
            $request = $db->query('SELECT * FROM patient_profile_change_requests WHERE tenant_id=? AND id=? AND status=? FOR UPDATE', [$ctx['tenantId'], $requestId, 'pending'])->getRowArray();
            if (! $request) throw new \DomainException('This request is no longer pending.');
            if ($action === 'approved') {
                if ($request['field_name'] === 'allergy') {
                    $db->table('patient_allergies')->insert(['tenant_id' => $ctx['tenantId'], 'patient_id' => $request['patient_id'], 'allergen' => $request['requested_value'], 'allergy_type' => 'other', 'severity' => 'unknown', 'status' => 'active', 'created_by' => session()->get('user_id') ?: null, 'recorded_by' => session()->get('user_id') ?: null, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
                } elseif (in_array($request['field_name'], ['first_name', 'middle_name', 'last_name', 'birth_date', 'sex', 'civil_status'], true)) {
                    $db->table('patients')->where('tenant_id', $ctx['tenantId'])->where('id', $request['patient_id'])->update([$request['field_name'] => $request['requested_value'], 'updated_by' => session()->get('user_id') ?: null, 'updated_at' => date('Y-m-d H:i:s')]);
                } else throw new \DomainException('This change type cannot be applied.');
            }
            $db->table('patient_profile_change_requests')->where('id', $requestId)->where('tenant_id', $ctx['tenantId'])->update(['status' => $action, 'reviewed_by' => session()->get('user_id') ?: null, 'reviewed_at' => date('Y-m-d H:i:s'), 'review_notes' => $notes ?: null, 'updated_at' => date('Y-m-d H:i:s')]);
            if (! $db->transStatus()) throw new \RuntimeException('Could not save review decision.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            if ($exception instanceof \DomainException) return redirect()->back()->with('error', $exception->getMessage());
            log_message('error', 'Patient profile request review failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Could not save the review decision.');
        }
        return redirect()->back()->with('success', 'Profile change request ' . $action . '.');
    }

    private function portalContext(): ?array
    {
        $accountId = (int) session()->get('patient_portal_account_id');
        $tenantId = (int) session()->get('patient_portal_tenant_id');
        $account = db_connect()->table('patient_portal_accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->where('account_status', 'active')->where('email_verified_at !=', null)->where('patient_link_status', 'verified')->where('deleted_at', null)->get()->getRowArray();
        if (! $account || ! $account['patient_id']) return null;
        $patient = db_connect()->table('patients')->where('id', $account['patient_id'])->where('tenant_id', $tenantId)->where('status', 'active')->get()->getRowArray();
        return $patient ? ['accountId' => $accountId, 'tenantId' => $tenantId, 'patientId' => (int) $patient['id'], 'account' => $account, 'patient' => $patient] : null;
    }

    private function staffContext(?int $requestedTenantId): ?array
    {
        $super = session()->get('role') === 'superadmin';
        $tenantId = $super ? (int) $requestedTenantId : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $super && session()->get('role') !== 'tenant_admin')) return null;
        $tenant = db_connect()->table('tenants')->where('id', $tenantId)->get()->getRowArray();
        return $tenant ? ['tenantId' => $tenantId, 'base' => $super ? "/superadmin/tenants/{$tenantId}/profile-change-requests" : '/tenant/profile-change-requests'] : null;
    }
}
