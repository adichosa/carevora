<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('user_id')) {
            return redirect()->to('/dashboard');
        }

        $turnstile = new \App\Libraries\Turnstile();
        return view('auth/login', ['title' => 'Sign in', 'turnstileEnabled' => $turnstile->active() && $turnstile->siteKey() !== '', 'turnstileSiteKey' => $turnstile->siteKey()]);
    }

    public function attempt()
    {
        $turnstile = new \App\Libraries\Turnstile();
        if (! $turnstile->verify((string) $this->request->getPost('cf-turnstile-response'), $this->request->getIPAddress())) {
            return redirect()->back()->withInput()->with('error', 'Please complete the security check and try again.');
        }
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $user = (new UserModel())
            ->where('email', $email)
            ->first();

        if (! $user || $user['status'] !== 'active' || ! password_verify($password, $user['extra'] ?? '')) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Email or password is incorrect.');
        }

        $isSuperAdmin = (int) ($user['is_super_admin'] ?? 0) === 1;
        $tenantId = $isSuperAdmin ? null : (int) ($user['tenant_id'] ?? 0);

        if (! $isSuperAdmin) {
            if ($tenantId <= 0) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', 'Your account is not assigned to a company.');
            }

            $tenant = db_connect()
                ->table('tenants')
                ->where('id', $tenantId)
                ->get()
                ->getRowArray();

            if (! $tenant || $tenant['status'] !== 'active') {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', 'Your company account is inactive or suspended.');
            }
        }

        $roleId = (int) ($user['role_id'] ?? 0);
        $role = $isSuperAdmin ? 'superadmin' : ($roleId === 1 ? 'tenant_admin' : 'tenant_user');

        session()->regenerate(true);
        session()->remove(['active_tenant_id', 'active_tenant_name', 'active_tenant_code']);
        session()->set([
            'user_id' => (int) $user['id'],
            'tenant_id' => $tenantId,
            'role' => $role,
            'role_id' => $roleId,
            'is_super_admin' => $isSuperAdmin,
            'username' => $user['username'],
            'fullname' => $user['fullname'],
            'name' => $user['fullname'],
            'email' => $user['email'],
            'access_rights' => $user['access_rights'],
        ]);

        $userAgent = $this->request->getUserAgent()->getAgentString();
        db_connect()->table('login_logs')->insert([
            'user_id' => $user['id'],
            'tenant_id' => $tenantId,
            'ip_address' => $this->request->getIPAddress(),
            'user_agent' => $userAgent,
            'logged_at' => (string) time(),
        ]);

        return redirect()->to($isSuperAdmin ? '/superadmin' : '/dashboard');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login');
    }
}
