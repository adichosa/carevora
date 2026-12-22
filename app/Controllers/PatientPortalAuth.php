<?php

namespace App\Controllers;

class PatientPortalAuth extends BaseController
{
    public function index()
    {
        $accountId = (int) session()->get('patient_portal_account_id');
        $tenantId = (int) session()->get('patient_portal_tenant_id');

        return redirect()->to($accountId > 0 && $tenantId > 0 ? '/portal/home' : '/portal/login');
    }

    public function login()
    {
        $turnstile = new \App\Libraries\Turnstile();
        return view('patient_portal/login', ['title' => 'Patient portal sign in', 'turnstileEnabled' => $turnstile->active() && $turnstile->siteKey() !== '', 'turnstileSiteKey' => $turnstile->siteKey()]);
    }

    public function home()
    {
        $accountId = (int) session()->get('patient_portal_account_id');
        $tenantId = (int) session()->get('patient_portal_tenant_id');
        if (! $accountId || ! $tenantId) return redirect()->to('/portal/login');
        $account = db_connect()->table('patient_portal_accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->where('account_status', 'active')->get()->getRowArray();
        if (! $account) return redirect()->to('/portal/logout');
        if (! $account['email_verified_at'] || $account['patient_link_status'] !== 'verified' || ! $account['patient_id']) {
            return view('patient_portal/home', ['title' => 'Patient portal', 'account' => $account]);
        }

        $db = db_connect();
        $patient = $db->table('patients')->where('tenant_id', $tenantId)->where('id', $account['patient_id'])->get()->getRowArray();
        if (! $patient || $patient['status'] !== 'active') return view('patient_portal/home', ['title' => 'Patient portal', 'account' => $account]);
        $today = date('Y-m-d');
        $upcomingQuery = static function () use ($db, $tenantId, $patient): \CodeIgniter\Database\BaseBuilder {
            return $db->table('appointments a')->where('a.tenant_id', $tenantId)->where('a.patient_id', $patient['id'])
                ->where('a.deleted_at', null)->where('a.appointment_date >=', date('Y-m-d'))->where('a.status !=', 'cancelled');
        };
        $upcomingCount = $upcomingQuery()->countAllResults();
        $appointments = $db->table('appointments a')->select('a.appointment_no,a.appointment_date,a.start_time,a.end_time,a.status,at.type_name,dp.first_name AS doctor_first_name,dp.last_name AS doctor_last_name,cb.branch_name')
            ->join('appointment_types at', 'at.id = a.appointment_type_id AND at.tenant_id = a.tenant_id', 'left')
            ->join('doctor_profiles dp', 'dp.id = a.doctor_id AND dp.tenant_id = a.tenant_id', 'left')
            ->join('clinic_branches cb', 'cb.id = a.branch_id AND cb.tenant_id = a.tenant_id', 'left')
            ->where('a.tenant_id', $tenantId)->where('a.patient_id', $patient['id'])->where('a.deleted_at', null)
            ->where('a.appointment_date >=', $today)->where('a.status !=', 'cancelled')
            ->orderBy('a.appointment_date')->orderBy('a.start_time')->limit(5)->get()->getResultArray();

        $prescriptionBase = static function () use ($db, $tenantId, $patient): \CodeIgniter\Database\BaseBuilder {
            return $db->table('prescriptions p')->where('p.tenant_id', $tenantId)->where('p.patient_id', $patient['id'])
                ->where('p.deleted_at', null)->where('p.signed_at !=', null)->whereIn('p.status', ['signed', 'partially_fulfilled']);
        };
        $prescriptionCount = $prescriptionBase()->countAllResults();
        $prescriptions = $db->table('prescriptions p')->select('p.prescription_no,p.prescription_date,p.valid_until,p.status,dp.first_name AS doctor_first_name,dp.last_name AS doctor_last_name')
            ->join('doctor_profiles dp', 'dp.id = p.doctor_id AND dp.tenant_id = p.tenant_id', 'left')
            ->where('p.tenant_id', $tenantId)->where('p.patient_id', $patient['id'])->where('p.deleted_at', null)
            ->where('p.signed_at !=', null)->whereIn('p.status', ['signed', 'partially_fulfilled'])
            ->orderBy('p.prescription_date', 'DESC')->limit(5)->get()->getResultArray();

        $diagnosticCount = $db->table('diagnostic_results')->where('tenant_id', $tenantId)->where('patient_id', $patient['id'])
            ->where('status', 'verified')->where('verified_at !=', null)->where('patient_portal_released_at !=', null)->countAllResults();
        $diagnostics = $db->table('diagnostic_results dr')->select('dr.id,dr.result_type,dr.numeric_value,dr.result_value,dr.result_unit,dr.reference_range,dr.abnormal_flag,dr.performed_at,dr.verified_at,dr.patient_portal_released_at,dri.test_name_snapshot')
            ->join('diagnostic_request_items dri', 'dri.id = dr.diagnostic_request_item_id AND dri.tenant_id = dr.tenant_id AND dri.diagnostic_request_id = dr.diagnostic_request_id')
            ->where('dr.tenant_id', $tenantId)->where('dr.patient_id', $patient['id'])->where('dr.status', 'verified')
            ->where('dr.verified_at !=', null)->where('dr.patient_portal_released_at !=', null)
            ->orderBy('dr.patient_portal_released_at', 'DESC')->limit(10)->get()->getResultArray();

        $followupBase = static function () use ($db, $tenantId, $patient): \CodeIgniter\Database\BaseBuilder {
            return $db->table('patient_followups')->where('tenant_id', $tenantId)->where('patient_id', $patient['id'])
                ->where('deleted_at', null)->whereIn('status', ['pending', 'scheduled', 'overdue']);
        };
        $followupCount = $followupBase()->countAllResults();
        $followups = $followupBase()->select('followup_type,recommended_date,scheduled_date,priority,status')->orderBy('recommended_date')->limit(5)->get()->getResultArray();
        $encounters = $db->table('patient_encounters e')->select('e.encounter_date,e.status,dp.first_name AS doctor_first_name,dp.last_name AS doctor_last_name')
            ->join('doctor_profiles dp', 'dp.id = e.doctor_id AND dp.tenant_id = e.tenant_id', 'left')
            ->where('e.tenant_id', $tenantId)->where('e.patient_id', $patient['id'])->where('e.status', 'completed')
            ->orderBy('e.encounter_date', 'DESC')->limit(5)->get()->getResultArray();
        $tenant = $db->table('tenants')->select('company_name,email,contact_number')->where('id', $tenantId)->get()->getRowArray() ?? [];
        $this->audit($tenantId, $accountId, 'dashboard_viewed', 'Patient portal dashboard viewed.');
        return view('patient_portal/dashboard', [
            'title' => 'Health overview', 'account' => $account, 'patient' => $patient, 'tenant' => $tenant,
            'upcomingCount' => $upcomingCount, 'appointments' => $appointments,
            'prescriptionCount' => $prescriptionCount, 'prescriptions' => $prescriptions,
            'diagnosticCount' => $diagnosticCount, 'diagnostics' => $diagnostics, 'followupCount' => $followupCount, 'followups' => $followups,
            'encounters' => $encounters,
        ]);
    }

    public function register()
    {
        $tenants = db_connect()->table('tenants')->select('id, company_name')->where('status', 'active')->orderBy('company_name')->get()->getResultArray();
        $turnstile = new \App\Libraries\Turnstile();
        return view('patient_portal/register', ['title' => 'Create patient account', 'tenants' => $tenants, 'turnstileEnabled' => $turnstile->active() && $turnstile->siteKey() !== '', 'turnstileSiteKey' => $turnstile->siteKey()]);
    }

    public function createAccount()
    {
        $turnstile = new \App\Libraries\Turnstile();
        if (! $turnstile->verify((string) $this->request->getPost('cf-turnstile-response'), $this->request->getIPAddress())) {
            return redirect()->back()->withInput()->with('error', 'Please complete the security check and try again.');
        }
        $tenantId = (int) $this->request->getPost('tenant_id');
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $tenant = db_connect()->table('tenants')->where('id', $tenantId)->where('status', 'active')->get()->getRowArray();
        if (! $tenant || ! $this->validate([
            'first_name' => 'required|max_length[100]', 'last_name' => 'required|max_length[100]',
            'email' => 'required|valid_email|max_length[191]', 'password' => 'required|min_length[10]|max_length[72]',
        ])) {
            return redirect()->back()->withInput()->with('error', 'Enter your details and choose an active clinic. Use a password with at least 10 characters.');
        }

        $db = db_connect();
        $existing = $db->table('patient_portal_accounts')->where('tenant_id', $tenantId)->where('email', $email)->where('deleted_at', null)->get()->getRowArray();
        if ($existing) {
            return redirect()->back()->withInput()->with('error', 'An account already exists for this email and clinic. Sign in or reset your password.');
        }
        $now = date('Y-m-d H:i:s');
        $db->table('patient_portal_accounts')->insert([
            'tenant_id' => $tenantId, 'first_name' => trim((string) $this->request->getPost('first_name')),
            'last_name' => trim((string) $this->request->getPost('last_name')), 'email' => $email,
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'account_status' => 'pending',
            'patient_link_status' => 'unlinked', 'password_changed_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $accountId = (int) $db->insertID();
        $sent = $this->sendToken($tenantId, $accountId, 'patient_portal_verifications', 'verify', 86400);
        $this->notifyClinicAdmins($tenantId, $accountId);
        $this->audit($tenantId, $accountId, 'registration', 'Patient portal account registered.');
        if (! $sent) {
            return redirect()->to('/portal/login')->with('error', 'Your account was created, but we could not send the verification email. Please contact your clinic for help.');
        }
        return redirect()->to('/portal/login')->with('success', 'Your account was created. Check your email for a verification link. The clinic must verify and link your patient record before records become available.');
    }

    public function verify(string $token)
    {
        $db = db_connect();
        $row = $db->table('patient_portal_verifications')->where('token_hash', hash('sha256', $token))->where('verified_at', null)->where('expires_at >', date('Y-m-d H:i:s'))->get()->getRowArray();
        if (! $row) return redirect()->to('/portal/login')->with('error', 'This verification link is invalid or expired.');
        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('patient_portal_verifications')->where('id', $row['id'])->update(['verified_at' => $now]);
        $db->table('patient_portal_accounts')->where('id', $row['account_id'])->where('tenant_id', $row['tenant_id'])->update(['email_verified_at' => $now, 'account_status' => 'active', 'updated_at' => $now]);
        $db->transComplete();
        $this->audit((int) $row['tenant_id'], (int) $row['account_id'], 'email_verified', 'Email address verified.');
        return redirect()->to('/portal/login')->with('success', 'Email verified. Your account can sign in once approved; medical records remain unavailable until the clinic links your patient record.');
    }

    public function attempt()
    {
        $turnstile = new \App\Libraries\Turnstile();
        if (! $turnstile->verify((string) $this->request->getPost('cf-turnstile-response'), $this->request->getIPAddress())) {
            return redirect()->back()->withInput()->with('error', 'Please complete the security check and try again.');
        }
        $tenantId = (int) $this->request->getPost('tenant_id');
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $db = db_connect();
        $account = $db->table('patient_portal_accounts')->where('tenant_id', $tenantId)->where('email', $email)->where('deleted_at', null)->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $ok = $account && $account['account_status'] === 'active' && $account['email_verified_at'] && (! $account['locked_until'] || $account['locked_until'] <= $now) && password_verify((string) $this->request->getPost('password'), $account['password_hash']);
        $reason = ! $account ? 'invalid_credentials' : ($account['locked_until'] && $account['locked_until'] > $now ? 'locked' : ($account['account_status'] !== 'active' ? 'inactive' : (! $account['email_verified_at'] ? 'email_unverified' : 'invalid_credentials')));
        $db->table('patient_portal_login_attempts')->insert([
            'tenant_id' => $tenantId, 'account_id' => $account['id'] ?? null, 'email' => $email,
            'ip_address' => $this->request->getIPAddress(), 'user_agent' => substr($this->request->getUserAgent()->getAgentString(), 0, 500),
            'is_successful' => $ok ? 1 : 0, 'failure_reason' => $ok ? null : $reason, 'attempted_at' => $now,
        ]);
        if (! $ok) {
            if ($account) {
                $attempts = (int) $account['failed_login_attempts'] + 1;
                $db->table('patient_portal_accounts')->where('id', $account['id'])->update(['failed_login_attempts' => $attempts, 'locked_until' => $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null]);
            }
            $this->audit($tenantId, $account['id'] ?? null, 'login_failed', $reason);
            return redirect()->back()->withInput()->with('error', 'Sign in failed. Check your clinic, email, password, and email verification status.');
        }
        $db->table('patient_portal_accounts')->where('id', $account['id'])->update(['failed_login_attempts' => 0, 'locked_until' => null, 'last_login_at' => $now]);
        session()->regenerate(true);
        session()->set(['patient_portal_account_id' => (int) $account['id'], 'patient_portal_tenant_id' => $tenantId, 'patient_portal_name' => $account['first_name']]);
        $this->audit($tenantId, (int) $account['id'], 'login_success', 'Patient signed in.');
        return redirect()->to('/portal/home');
    }

    public function forgotPassword()
    {
        $tenants = db_connect()->table('tenants')->select('id, company_name')->where('status', 'active')->orderBy('company_name')->get()->getResultArray();
        return view('patient_portal/forgot_password', ['title' => 'Reset password', 'tenants' => $tenants]);
    }

    public function sendReset()
    {
        $tenantId = (int) $this->request->getPost('tenant_id');
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $account = db_connect()->table('patient_portal_accounts')->where('tenant_id', $tenantId)->where('email', $email)->where('deleted_at', null)->get()->getRowArray();
        if ($account) {
            $this->sendToken($tenantId, (int) $account['id'], 'patient_portal_password_resets', 'reset-password', 3600);
            $this->audit($tenantId, (int) $account['id'], 'password_reset_requested', 'Password reset requested.');
        }
        return redirect()->to('/portal/forgot-password')->with('success', 'If an account matches those details, a password reset link has been sent.');
    }

    public function resetPassword(string $token)
    {
        $row = db_connect()->table('patient_portal_password_resets')->where('token_hash', hash('sha256', $token))->where('used_at', null)->where('expires_at >', date('Y-m-d H:i:s'))->get()->getRowArray();
        if (! $row) return redirect()->to('/portal/forgot-password')->with('error', 'This reset link is invalid or expired.');
        return view('patient_portal/reset_password', ['title' => 'Choose a new password', 'token' => $token]);
    }

    public function updatePassword(string $token)
    {
        $db = db_connect();
        $row = $db->table('patient_portal_password_resets')->where('token_hash', hash('sha256', $token))->where('used_at', null)->where('expires_at >', date('Y-m-d H:i:s'))->get()->getRowArray();
        $password = (string) $this->request->getPost('password');
        if (! $row || strlen($password) < 10 || strlen($password) > 72 || $password !== (string) $this->request->getPost('password_confirm')) return redirect()->back()->with('error', 'Use a matching password between 10 and 72 characters.');
        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('patient_portal_password_resets')->where('id', $row['id'])->update(['used_at' => $now]);
        $db->table('patient_portal_accounts')->where('id', $row['account_id'])->where('tenant_id', $row['tenant_id'])->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'password_changed_at' => $now, 'failed_login_attempts' => 0, 'locked_until' => null, 'updated_at' => $now]);
        $db->transComplete();
        $this->audit((int) $row['tenant_id'], (int) $row['account_id'], 'password_reset', 'Password was reset.');
        return redirect()->to('/portal/login')->with('success', 'Your password has been updated.');
    }

    public function logout()
    {
        $tenantId = (int) session()->get('patient_portal_tenant_id');
        $accountId = (int) session()->get('patient_portal_account_id');
        if ($tenantId && $accountId) $this->audit($tenantId, $accountId, 'logout', 'Patient signed out.');
        session()->remove(['patient_portal_account_id', 'patient_portal_tenant_id', 'patient_portal_name']);
        session()->regenerate(true);
        return redirect()->to('/portal/login');
    }

    private function sendToken(int $tenantId, int $accountId, string $table, string $path, int $ttl): bool
    {
        $db = db_connect();
        $account = $db->table('patient_portal_accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->get()->getRowArray();
        $token = bin2hex(random_bytes(32));
        $db->table($table)->insert(['tenant_id' => $tenantId, 'account_id' => $accountId, 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + $ttl), 'created_at' => date('Y-m-d H:i:s')]);
        $subject = $table === 'patient_portal_verifications'
            ? 'Verify your Carevora patient portal email'
            : 'Reset your Carevora patient portal password';
        $message = implode("\n", [
            'Hello ' . $account['first_name'] . ',',
            '',
            $table === 'patient_portal_verifications'
                ? 'Use this link to verify your Carevora patient portal email:'
                : 'Use this link to reset your Carevora patient portal password:',
            '',
            site_url('portal/' . $path . '/' . $token),
            '',
            'This link expires in ' . (int) ($ttl / 3600) . ' hour(s).',
            'If you did not request this, you can ignore this email.',
        ]);
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: Carevora <noreply@tickageek.store>',
        ];
        if (! mail((string) $account['email'], $subject, $message, implode("\r\n", $headers))) {
            log_message('error', 'Carevora patient portal email failed: PHP mail() returned false for ' . $table . '.');
            return false;
        }
        return true;
    }

    private function notifyClinicAdmins(int $tenantId, int $accountId): void
    {
        $db = db_connect();
        $account = $db->table('patient_portal_accounts')->where('tenant_id', $tenantId)->where('id', $accountId)->get()->getRowArray();
        if (! $account) return;
        $recipients = $db->table('users')->select('email')->where('tenant_id', $tenantId)->where('role_id', 1)
            ->where('status', 'active')->where('is_super_admin', 0)->get()->getResultArray();
        $emails = [];
        foreach ($recipients as $recipient) {
            $email = strtolower(trim((string) ($recipient['email'] ?? '')));
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) $emails[$email] = $email;
        }
        if ($emails === []) {
            $tenant = $db->table('tenants')->select('email')->where('id', $tenantId)->get()->getRowArray();
            $fallback = strtolower(trim((string) ($tenant['email'] ?? '')));
            if (filter_var($fallback, FILTER_VALIDATE_EMAIL)) $emails[$fallback] = $fallback;
        }
        if ($emails === []) {
            log_message('warning', 'Patient portal registration has no clinic admin email recipient for tenant ' . $tenantId . '.');
            return;
        }
        $subject = 'New patient portal registration needs review';
        $message = implode("\n", [
            'A patient has registered for the Carevora patient portal and needs clinic review.',
            '',
            'Patient: ' . $account['first_name'] . ' ' . $account['last_name'],
            'Email: ' . $account['email'],
            'Registered: ' . ($account['created_at'] ?: date('Y-m-d H:i:s')),
            'Email verified: ' . ($account['email_verified_at'] ? 'Yes' : 'Pending'),
            '',
            'Review the registration and link it to the correct patient record:',
            site_url('tenant/patient-portal-accounts/' . $accountId),
            '',
            'Patient records remain unavailable until identity verification and patient record linking are complete.',
        ]);
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: Carevora <noreply@tickageek.store>',
            'Reply-To: ' . $account['email'],
        ];
        foreach ($emails as $recipient) {
            if (! mail($recipient, $subject, $message, implode("\r\n", $headers))) {
                log_message('error', 'Carevora patient portal admin notification failed for tenant ' . $tenantId . '.');
            }
        }
    }

    private function audit(int $tenantId, ?int $accountId, string $action, string $description): void
    {
        db_connect()->table('patient_portal_access_logs')->insert(['tenant_id' => $tenantId, 'account_id' => $accountId, 'action' => $action, 'description' => $description, 'ip_address' => $this->request->getIPAddress(), 'user_agent' => substr($this->request->getUserAgent()->getAgentString(), 0, 500), 'created_at' => date('Y-m-d H:i:s')]);
    }
}
