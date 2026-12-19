<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Libraries\PageAccess;

class TenantUsers extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId)
    {
        return $this->index($tenantId);
    }

    public function newForTenant(int $tenantId)
    {
        return $this->new($tenantId);
    }

    public function createForTenant(int $tenantId)
    {
        return $this->create($tenantId);
    }

    public function editForTenant(int $tenantId, int $userId)
    {
        return $this->edit($userId, $tenantId);
    }

    public function updateForTenant(int $tenantId, int $userId)
    {
        return $this->update($userId, $tenantId);
    }

    public function toggleForTenant(int $tenantId, int $userId)
    {
        return $this->toggle($userId, $tenantId);
    }

    public function index(?int $tenantId = null)
    {
        $context = $this->tenantContext($tenantId);
        if (! $context || ! $this->hasManageUsersAccess(false)) {
            return redirect()->to('/')->with('error', 'You do not have permission to view users.');
        }

        $model = (new UserModel())
            ->select('users.*, roles.name AS role_name')
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->where('users.tenant_id', $context['tenantId'])
            ->where('users.is_super_admin', 0);

        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') {
            $model->groupStart()
                ->like('users.username', $search)
                ->orLike('users.fullname', $search)
                ->orLike('users.email', $search)
                ->groupEnd();
        }

        return view('users/index', [
            'title' => 'Manage users',
            'users' => $model->orderBy('users.fullname', 'ASC')->paginate(10),
            'pager' => $model->pager,
            'search' => $search,
            'routeBase' => $context['routeBase'],
            'tenant' => $context['tenant'],
            'canManageUsers' => $this->hasManageUsersAccess(true),
        ]);
    }

    public function new(?int $tenantId = null)
    {
        $context = $this->tenantContext($tenantId);
        if (! $context || ! $this->hasManageUsersAccess(true)) {
            return redirect()->to('/')->with('error', 'You do not have permission to add users.');
        }

        $roles = $this->availableRoles();
        $forms = $this->availableForms();

        return view('users/form', [
            'title' => 'Add user',
            'tenant' => $context['tenant'],
            'routeBase' => $context['routeBase'],
            'roles' => $roles,
            'forms' => $forms,
            'roleDefaults' => $this->roleDefaults($roles, $forms),
            'user' => null,
            'selectedAccessRights' => [],
        ]);
    }

    public function create(?int $tenantId = null)
    {
        $context = $this->tenantContext($tenantId);
        if (! $context || ! $this->hasManageUsersAccess(true) || $context['tenant']['status'] !== 'active') {
            return redirect()
                ->to($context['routeBase'] ?? '/tenant/users')
                ->with('error', 'Users can only be added to an active tenant.');
        }

        $data = $this->readUserData();
        $password = (string) $this->request->getPost('password');
        $verifyPassword = (string) $this->request->getPost('verify_password');
        $errors = $this->validateUserData($data, $password, $verifyPassword, null);
        $accessRights = $this->accessRightsFromPost($data['role_id']);
        if ($accessRights === null) {
            $errors[] = 'Choose a valid access level for each form.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        (new UserModel())->insert([
            'username' => $data['username'],
            'fullname' => $data['fullname'],
            'name_suffix' => $data['name_suffix'],
            'title_prefix' => $data['title_prefix'],
            'title_suffix' => $data['title_suffix'],
            'position' => $data['position'],
            'email' => $data['email'],
            'password' => $password,
            'extra' => $passwordHash,
            'role_id' => $data['role_id'],
            'status' => $data['status'],
            'access_rights' => $accessRights,
            'tenant_id' => $context['tenantId'],
            'is_super_admin' => 0,
            'created_by' => session()->get('user_id'),
        ]);

        return redirect()
            ->to($context['routeBase'])
            ->with('success', 'User created successfully.');
    }

    public function edit(int $userId, ?int $tenantId = null)
    {
        $context = $this->tenantContext($tenantId);
        if (! $context || ! $this->hasManageUsersAccess(true)) {
            return redirect()->to('/')->with('error', 'You do not have permission to edit users.');
        }

        $user = (new UserModel())
            ->where('tenant_id', $context['tenantId'])
            ->where('is_super_admin', 0)
            ->find($userId);

        if (! $user) {
            return redirect()->to($context['routeBase'])->with('error', 'User not found.');
        }

        $roles = $this->availableRoles();
        $forms = $this->availableForms();

        return view('users/form', [
            'title' => 'Edit user',
            'tenant' => $context['tenant'],
            'routeBase' => $context['routeBase'],
            'roles' => $roles,
            'forms' => $forms,
            'roleDefaults' => $this->roleDefaults($roles, $forms),
            'user' => $user,
            'selectedAccessRights' => $this->decodeAccessRights($user['access_rights'] ?? null),
        ]);
    }

    public function update(int $userId, ?int $tenantId = null)
    {
        $context = $this->tenantContext($tenantId);
        if (! $context || ! $this->hasManageUsersAccess(true)) {
            return redirect()->to('/')->with('error', 'You do not have permission to edit users.');
        }

        $model = new UserModel();
        $user = $model
            ->where('tenant_id', $context['tenantId'])
            ->where('is_super_admin', 0)
            ->find($userId);

        if (! $user) {
            return redirect()->to($context['routeBase'])->with('error', 'User not found.');
        }

        $data = $this->readUserData();
        $password = (string) $this->request->getPost('password');
        $verifyPassword = (string) $this->request->getPost('verify_password');
        $errors = $this->validateUserData($data, $password, $verifyPassword, $userId);
        $accessRights = $this->accessRightsFromPost($data['role_id']);
        if ($accessRights === null) {
            $errors[] = 'Choose a valid access level for each form.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $update = [
            'username' => $data['username'],
            'fullname' => $data['fullname'],
            'name_suffix' => $data['name_suffix'],
            'title_prefix' => $data['title_prefix'],
            'title_suffix' => $data['title_suffix'],
            'position' => $data['position'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'status' => $data['status'],
            'access_rights' => $accessRights,
            'updated_by' => session()->get('user_id'),
        ];

        if ($password !== '') {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $update['password'] = $passwordHash;
            $update['extra'] = $passwordHash;
        }

        $model->update($userId, $update);

        return redirect()
            ->to($context['routeBase'])
            ->with('success', 'User updated successfully.');
    }

    public function toggle(int $userId, ?int $tenantId = null)
    {
        $context = $this->tenantContext($tenantId);
        if (! $context || ! $this->hasManageUsersAccess(true)) {
            return redirect()->to('/')->with('error', 'You do not have permission to change user status.');
        }

        $model = new UserModel();
        $user = $model
            ->where('tenant_id', $context['tenantId'])
            ->where('is_super_admin', 0)
            ->find($userId);

        if ($user && (int) $user['id'] !== (int) session()->get('user_id')) {
            $model->update($userId, [
                'status' => $user['status'] === 'active' ? 'inactive' : 'active',
                'updated_by' => session()->get('user_id'),
            ]);
        }

        return redirect()->to($context['routeBase']);
    }

    private function tenantContext(?int $requestedTenantId): ?array
    {
        $isSuperAdmin = session()->get('role') === 'superadmin';
        $tenantId = $isSuperAdmin
            ? (int) ($requestedTenantId ?? $this->currentTenantId())
            : (int) session()->get('tenant_id');

        if (
            $tenantId <= 0
            || (! $isSuperAdmin && ! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true))
            || (! $isSuperAdmin && $requestedTenantId !== null)
        ) {
            return null;
        }

        $tenantQuery = db_connect()
            ->table('tenants')
            ->where('id', $tenantId);
        if ($isSuperAdmin && $requestedTenantId === null) {
            $tenantQuery->where('status', 'active');
        }
        $tenant = $tenantQuery->get()->getRowArray();

        if (! $tenant) {
            return null;
        }

        return [
            'tenantId' => $tenantId,
            'tenant' => $tenant,
            'isSuperAdmin' => $isSuperAdmin,
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null
                ? "/superadmin/tenants/{$tenantId}/users"
                : '/tenant/users',
        ];
    }

    private function readUserData(): array
    {
        return [
            'username' => trim((string) $this->request->getPost('username')),
            'fullname' => trim((string) $this->request->getPost('fullname')),
            'name_suffix' => trim((string) $this->request->getPost('name_suffix')),
            'title_prefix' => trim((string) $this->request->getPost('title_prefix')),
            'title_suffix' => trim((string) $this->request->getPost('title_suffix')),
            'position' => trim((string) $this->request->getPost('position')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'role_id' => (int) $this->request->getPost('role_id'),
            'status' => (string) $this->request->getPost('status'),
        ];
    }

    private function validateUserData(
        array $data,
        string $password,
        string $verifyPassword,
        ?int $exceptId
    ): array
    {
        $errors = [];
        if (strlen($data['username']) < 2 || strlen($data['username']) > 50) {
            $errors[] = 'Username must be between 2 and 50 characters.';
        }
        if ($data['fullname'] === '') {
            $errors[] = 'Full name is required.';
        }
        if (! filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) {
            $errors[] = 'Enter a valid email address.';
        }
        foreach (['name_suffix', 'title_prefix', 'title_suffix'] as $field) {
            if (strlen($data[$field]) > 5) {
                $errors[] = 'Name suffixes and titles must be 5 characters or fewer.';
                break;
            }
        }
        if (strlen($data['position']) > 100) {
            $errors[] = 'Position must be 100 characters or fewer.';
        }
        if ($exceptId === null && strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== '' && $password !== $verifyPassword) {
            $errors[] = 'Password confirmation does not match.';
        }
        if ($password === '' && $exceptId !== null && $verifyPassword !== '') {
            $errors[] = 'Enter a new password or clear the confirmation field.';
        }
        if (! in_array($data['status'], ['active', 'inactive'], true)) {
            $errors[] = 'Choose a valid account status.';
        }

        $roleIsAssignable = (new RoleModel())
            ->where('id', $data['role_id'])
            ->where('special', 0)
            ->countAllResults() > 0;
        if (! $roleIsAssignable) {
            $errors[] = 'Choose a valid role.';
        }

        $duplicate = db_connect()
            ->table('users')
            ->groupStart()
            ->where('username', $data['username'])
            ->orWhere('email', $data['email'])
            ->groupEnd();
        if ($exceptId !== null) {
            $duplicate->where('id !=', $exceptId);
        }
        if ($duplicate->countAllResults() > 0) {
            $errors[] = 'That username or email is already in use.';
        }

        return $errors;
    }

    private function availableRoles(): array
    {
        return (new RoleModel())
            ->where('special', 0)
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    private function hasManageUsersAccess(bool $write): bool
    {
        return PageAccess::can('manage_users', $write);
    }

    private function availableForms(): array
    {
        return db_connect()
            ->table('forms')
            ->select('id, name, form_key')
            ->where('scope', 'tenant')
            ->where('is_assignable', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function roleDefaults(array $roles, array $forms): array
    {
        $defaults = [];
        foreach ($roles as $role) {
            $roleId = (int) $role['id'];
            foreach ($forms as $form) {
                $defaults[$roleId][$form['form_key']] = PageAccess::roleDefault(
                    $role['privileges'] ?? null,
                    $form['form_key'],
                    $roleId
                );
            }
        }

        return $defaults;
    }

    private function accessRightsFromPost(int $roleId): ?string
    {
        $role = (new RoleModel())->find($roleId);
        if (! $role || (int) $role['special'] !== 0) {
            return null;
        }
        $submitted = $this->request->getPost('access_rights');
        $forms = $this->availableForms();
        $rights = [];

        foreach ($forms as $form) {
            $defaultPermission = PageAccess::roleDefault(
                $role['privileges'] ?? null,
                $form['form_key'],
                $roleId
            );
            $permission = is_array($submitted)
                ? ($submitted[$form['id']] ?? $defaultPermission)
                : $defaultPermission;

            if (! in_array($permission, ['none', 'read', 'read/write'], true)) {
                return null;
            }

            $rights[] = [
                'form_key' => $form['form_key'],
                'form' => $form['name'],
                'access_right' => $permission,
            ];
        }

        return serialize($rights);
    }

    private function decodeAccessRights(?string $serialized): array
    {
        if (! $serialized) {
            return [];
        }

        $rights = @unserialize($serialized, ['allowed_classes' => false]);
        if (! is_array($rights)) {
            return [];
        }

        $selected = [];
        foreach ($rights as $right) {
            if (is_array($right) && isset($right['access_right'])) {
                $formKey = PageAccess::canonicalFormKey((string) ($right['form_key'] ?? $right['form'] ?? ''));
                if ($formKey !== '') {
                    $selected[$formKey] = $right['access_right'];
                }
            }
        }

        return $selected;
    }
}
