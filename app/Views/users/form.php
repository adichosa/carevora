<?= $this->extend('layouts/main') ?>

<?php
$isEdit = ! empty($user['id']);
$action = $isEdit
    ? site_url($routeBase . '/' . $user['id'])
    : site_url($routeBase);
$errors = session()->getFlashdata('errors') ?? [];
$selectedRole = old('role_id', $user['role_id'] ?? ($roles[0]['id'] ?? ''));
$oldAccessRights = old('access_rights') ?? [];
?>

<?= $this->section('content') ?>
    <div class="mb-4">
        <p class="text-uppercase text-primary fw-semibold small mb-1">User management</p>
        <h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit user' : 'Add user' ?></h1>
        <p class="text-secondary mb-0">Company: <strong><?= esc($tenant['company_name']) ?></strong></p>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <form method="post" action="<?= $action ?>">
                <?= csrf_field() ?>

                <h2 class="h5 mb-3">Account details</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="fullname">Full name <span class="text-danger">*</span></label>
                        <input
                            class="form-control"
                            id="fullname"
                            name="fullname"
                            value="<?= esc(old('fullname', $user['fullname'] ?? '')) ?>"
                            required
                        >
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="username">Username <span class="text-danger">*</span></label>
                        <input
                            class="form-control"
                            id="username"
                            name="username"
                            maxlength="50"
                            value="<?= esc(old('username', $user['username'] ?? '')) ?>"
                            required
                        >
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
                        <input
                            class="form-control"
                            id="email"
                            type="email"
                            name="email"
                            maxlength="100"
                            value="<?= esc(old('email', $user['email'] ?? '')) ?>"
                            required
                        >
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="role_id">Role <span class="text-danger">*</span></label>
                        <select class="form-select" id="role_id" name="role_id" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= esc($role['id']) ?>" <?= (string) $selectedRole === (string) $role['id'] ? 'selected' : '' ?>>
                                    <?= esc(ucfirst($role['name'])) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="name_suffix">Name suffix</label>
                        <input class="form-control" id="name_suffix" name="name_suffix" value="<?= esc(old('name_suffix', $user['name_suffix'] ?? '')) ?>" placeholder="Jr., II">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="title_prefix">Title prefix</label>
                        <input class="form-control" id="title_prefix" name="title_prefix" value="<?= esc(old('title_prefix', $user['title_prefix'] ?? '')) ?>" placeholder="Dr., Engr.">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="title_suffix">Title suffix</label>
                        <input class="form-control" id="title_suffix" name="title_suffix" value="<?= esc(old('title_suffix', $user['title_suffix'] ?? '')) ?>" placeholder="CPA, RN">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="position">Position</label>
                        <input class="form-control" id="position" name="position" value="<?= esc(old('position', $user['position'] ?? '')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="status">Status</label>
                        <?php $status = old('status', $user['status'] ?? 'active'); ?>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password">
                            <?= $isEdit ? 'New password' : 'Password' ?><?= $isEdit ? '' : ' *' ?>
                        </label>
                        <input
                            class="form-control"
                            id="password"
                            type="password"
                            name="password"
                            minlength="8"
                            autocomplete="new-password"
                            <?= $isEdit ? '' : 'required' ?>
                        >
                        <div class="form-text">
                            <?= $isEdit ? 'Leave blank to keep the current password.' : 'At least 8 characters.' ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="verify_password">
                            <?= $isEdit ? 'Confirm new password' : 'Confirm password' ?>
                        </label>
                        <input
                            class="form-control"
                            id="verify_password"
                            type="password"
                            name="verify_password"
                            minlength="8"
                            autocomplete="new-password"
                            <?= $isEdit ? '' : 'required' ?>
                        >
                    </div>
                </div>

                <hr class="my-4">
                <h2 class="h5 mb-1">Access rights</h2>
                <p class="text-secondary small">Role privileges set the starting access level. You can adjust it for each page.</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Page</th>
                                <th scope="col" style="width: 220px">Access</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($forms as $form): ?>
                                <?php
                                $accessValue = $oldAccessRights[$form['id']]
                                    ?? $selectedAccessRights[$form['form_key']]
                                    ?? ($roleDefaults[(int) $selectedRole][$form['form_key']] ?? 'none');
                                ?>
                                <tr>
                                    <td><?= esc($form['name']) ?></td>
                                    <td>
                                        <label class="visually-hidden" for="access_right_<?= esc($form['id']) ?>">
                                            Access to <?= esc($form['name']) ?>
                                        </label>
                                        <select
                                            class="form-select form-select-sm access-right-select"
                                            id="access_right_<?= esc($form['id']) ?>"
                                            data-form-key="<?= esc($form['form_key']) ?>"
                                            name="access_rights[<?= esc($form['id']) ?>]"
                                        >
                                            <option value="none" <?= $accessValue === 'none' ? 'selected' : '' ?>>No access</option>
                                            <option value="read" <?= $accessValue === 'read' ? 'selected' : '' ?>>Read only</option>
                                            <option value="read/write" <?= $accessValue === 'read/write' ? 'selected' : '' ?>>Read and write</option>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

                <hr class="my-4">
                <div class="d-flex justify-content-end gap-2">
                    <a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a>
                    <button class="btn btn-primary" type="submit">
                        <i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i>
                        <?= $isEdit ? 'Save changes' : 'Create user' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <script>
        const roleSelect = document.getElementById('role_id');
        const roleDefaults = <?= json_encode($roleDefaults, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        roleSelect.addEventListener('change', () => {
            const roleId = Number(roleSelect.value);
            document.querySelectorAll('.access-right-select').forEach((select) => {
                select.value = roleDefaults[roleId]?.[select.dataset.formKey] ?? 'none';
            });
        });
    </script>
<?= $this->endSection() ?>
