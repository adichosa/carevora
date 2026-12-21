<?php

namespace App\Controllers;

use App\Libraries\PageAccess;

class PatientPortalAccounts extends BaseController
{
    use TenantContextTrait;

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'Only clinic administrators can review patient portal accounts.');
        $accounts = db_connect()->table('patient_portal_accounts')
            ->where('tenant_id', $context['tenantId'])->where('deleted_at', null)
            ->orderBy('created_at', 'DESC')->get()->getResultArray();
        return view('patient_portal_accounts/index', ['title' => 'Patient portal accounts', 'accounts' => $accounts, 'routeBase' => $context['routeBase']]);
    }

    public function review(int $accountId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'Only clinic administrators can review patient portal accounts.');
        $db = db_connect();
        $account = $db->table('patient_portal_accounts')->where('tenant_id', $context['tenantId'])->where('id', $accountId)->where('deleted_at', null)->get()->getRowArray();
        if (! $account) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Patient portal account not found.');
        $search = trim((string) $this->request->getGet('patient_search'));
        $patients = [];
        if ($search !== '') {
            $patients = $db->table('patients')->where('tenant_id', $context['tenantId'])
                ->groupStart()->like('patient_no', $search)->orLike('first_name', $search)->orLike('last_name', $search)
                ->orLike('email', $search)->orLike('contact_number', $search)->groupEnd()
                ->orderBy('last_name')->orderBy('first_name')->limit(25)->get()->getResultArray();
        }
        $linkedPatient = null;
        if ($account['patient_id']) {
            $linkedPatient = $db->table('patients')->where('tenant_id', $context['tenantId'])->where('id', $account['patient_id'])->get()->getRowArray();
        }
        return view('patient_portal_accounts/review', ['title' => 'Review portal account', 'account' => $account,
            'patients' => $patients, 'patientSearch' => $search, 'linkedPatient' => $linkedPatient, 'routeBase' => $context['routeBase'], 'canManage' => true]);
    }

    public function link(int $accountId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'Only clinic administrators can link patient portal accounts.');
        $tenantId = $context['tenantId'];
        $patientId = (int) $this->request->getPost('patient_id');
        $db = db_connect();
        $account = $db->table('patient_portal_accounts')->where('tenant_id', $tenantId)->where('id', $accountId)->where('deleted_at', null)->get()->getRowArray();
        $patient = $db->table('patients')->where('tenant_id', $tenantId)->where('id', $patientId)->get()->getRowArray();
        if (! $account || ! $patient) return redirect()->back()->with('error', 'Choose a patient record from this clinic.');
        if (! $account['email_verified_at'] || $account['account_status'] !== 'active') return redirect()->back()->with('error', 'Verify the patient’s email and activate the account before linking it.');
        $db->transBegin();
        try {
            $db->table('patient_portal_accounts')->where('tenant_id', $tenantId)->where('id', $accountId)->update([
                'patient_id' => $patientId, 'patient_link_status' => 'verified', 'linked_at' => date('Y-m-d H:i:s'),
                'linked_by' => (int) session()->get('user_id'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) throw new \RuntimeException('Account link update failed.');
            $this->audit($tenantId, $accountId, 'patient_link_approved', 'Linked portal account to patient record ' . $patient['patient_no'] . '.');
            $db->transCommit();
        } catch (\Throwable $exception) {
            $db->transRollback();
            if (str_contains(strtolower($exception->getMessage()), 'duplicate')) return redirect()->back()->with('error', 'That patient record is already linked to another portal account.');
            log_message('error', 'Patient portal link failed: ' . $exception->getMessage());
            return redirect()->back()->with('error', 'The account could not be linked. Please try again.');
        }
        return redirect()->to($context['routeBase'] . '/' . $accountId)->with('success', 'The account is now linked to patient ' . $patient['patient_no'] . '.');
    }

    public function reject(int $accountId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'Only clinic administrators can update patient portal accounts.');
        $db = db_connect();
        $account = $db->table('patient_portal_accounts')->where('tenant_id', $context['tenantId'])->where('id', $accountId)->where('deleted_at', null)->get()->getRowArray();
        if (! $account) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Patient portal account not found.');
        $db->table('patient_portal_accounts')->where('tenant_id', $context['tenantId'])->where('id', $accountId)->update([
            'patient_id' => null, 'patient_link_status' => 'rejected', 'linked_at' => null, 'linked_by' => (int) session()->get('user_id'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit($context['tenantId'], $accountId, 'patient_link_rejected', 'Clinic administrator rejected patient record linking.');
        return redirect()->to($context['routeBase'])->with('success', 'The patient record link was rejected.');
    }

    public function updateEmailVerification(int $accountId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You are not authorized to update patient email verification.');
        $verified = (string) $this->request->getPost('email_verified') === '1';
        $db = db_connect();
        $account = $db->table('patient_portal_accounts')->where('tenant_id', $context['tenantId'])->where('id', $accountId)->where('deleted_at', null)->get()->getRowArray();
        if (! $account) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Patient portal account not found.');
        $now = date('Y-m-d H:i:s');
        $update = [
            'email_verified_at' => $verified ? ($account['email_verified_at'] ?: $now) : null,
            'updated_at' => $now,
        ];
        if ($verified) {
            if (in_array($account['account_status'], ['pending', 'active'], true)) $update['account_status'] = 'active';
        } else {
            if (in_array($account['account_status'], ['pending', 'active'], true)) $update['account_status'] = 'pending';
            $update += ['patient_id' => null, 'patient_link_status' => 'unlinked', 'linked_at' => null, 'linked_by' => null];
        }
        $db->transBegin();
        try {
            $db->table('patient_portal_accounts')->where('tenant_id', $context['tenantId'])->where('id', $accountId)->update($update);
            $this->audit($context['tenantId'], $accountId, $verified ? 'email_verification_staff_approved' : 'email_verification_revoked',
                $verified ? 'Authorized staff manually marked the email as verified.' : 'Authorized staff revoked email verification and cleared the patient record link.');
            if ($db->transStatus() === false) throw new \RuntimeException('Email verification update failed.');
            $db->transCommit();
        } catch (\Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Patient portal email verification update failed: ' . $exception->getMessage());
            return redirect()->back()->with('error', 'The email verification status could not be updated. Please try again.');
        }
        return redirect()->to($context['routeBase'] . '/' . $accountId)->with('success', $verified
            ? 'Email marked as verified. You can now review and link the patient record.'
            : 'Email verification revoked. The account is pending and its patient record link was cleared.');
    }

    private function context(?int $requestedTenantId): ?array
    {
        $isSuperAdmin = session()->get('role') === 'superadmin';
        if (! $isSuperAdmin && session()->get('role') !== 'tenant_admin'
            && ! PageAccess::can('patients', true) && ! PageAccess::can('manage_users', true)) return null;
        if ($isSuperAdmin) {
            $tenantId = (int) ($requestedTenantId ?? session()->get('active_tenant_id'));
            $routeBase = '/superadmin/tenants/' . $tenantId . '/patient-portal-accounts';
        } else {
            if ($requestedTenantId !== null) return null;
            $tenantId = (int) session()->get('tenant_id');
            $routeBase = '/tenant/patient-portal-accounts';
        }
        if ($tenantId <= 0) return null;
        $tenant = db_connect()->table('tenants')->where('id', $tenantId)->where('status', 'active')->get()->getRowArray();
        return $tenant ? ['tenantId' => $tenantId, 'routeBase' => $routeBase] : null;
    }

    private function audit(int $tenantId, int $accountId, string $action, string $description): void
    {
        db_connect()->table('patient_portal_access_logs')->insert(['tenant_id' => $tenantId, 'account_id' => $accountId,
            'action' => $action, 'description' => $description, 'ip_address' => $this->request->getIPAddress(),
            'user_agent' => substr($this->request->getUserAgent()->getAgentString(), 0, 500), 'created_at' => date('Y-m-d H:i:s')]);
    }
}
