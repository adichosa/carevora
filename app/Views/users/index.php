<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-uppercase text-primary fw-semibold small mb-1">
                <?= session()->get('role') === 'superadmin' ? 'Tenant users' : 'Team administration' ?>
            </p>
            <h1 class="h3 page-heading mb-1">Manage users</h1>
            <p class="text-secondary mb-0">
                <?= esc($tenant['company_name']) ?> · <?= count($users) ?> shown
            </p>
        </div>
        <?php if ($canManageUsers): ?>
            <a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>">
                <i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i>
                Add user
            </a>
        <?php endif ?>
    </div>

    <form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>">
        <div class="col-sm-8 col-md-5">
            <label class="visually-hidden" for="search">Search users</label>
            <input
                class="form-control"
                id="search"
                type="search"
                name="search"
                value="<?= esc($search) ?>"
                placeholder="Search name, username, or email"
            >
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-primary" type="submit">Search</button>
        </div>
        <?php if ($search !== ''): ?>
            <div class="col-auto">
                <a class="btn btn-light" href="<?= site_url($routeBase) ?>">Clear</a>
            </div>
        <?php endif ?>
    </form>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Full name</th>
                            <th scope="col">Username</th>
                            <th scope="col">Email</th>
                            <?php if (session()->get('role') === 'superadmin'): ?>
                                <th scope="col">Company</th>
                            <?php endif ?>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($user['fullname']) ?></td>
                                <td><?= esc($user['username']) ?></td>
                                <td><?= esc($user['email']) ?></td>
                                <?php if (session()->get('role') === 'superadmin'): ?>
                                    <td><?= esc($user['company_name'] ?? '') ?></td>
                                <?php endif ?>
                                <td><span class="badge text-bg-info"><?= esc(ucfirst($user['role_name'] ?? 'Unknown')) ?></span></td>
                                <td>
                                    <span class="badge text-bg-<?= $user['status'] === 'active' ? 'success' : 'secondary' ?>">
                                        <?= esc(ucfirst($user['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-end gap-2">
                                        <?php if ($canManageUsers): ?>
                                            <a
                                                class="btn btn-sm btn-outline-primary"
                                                href="<?= site_url($routeBase . '/' . $user['id'] . '/edit') ?>"
                                                aria-label="Edit <?= esc($user['fullname']) ?>"
                                            >
                                                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                            </a>
                                            <?php if ((int) $user['id'] !== (int) session()->get('user_id')): ?>
                                                <form method="post" action="<?= site_url($routeBase . '/' . $user['id'] . '/status') ?>">
                                                    <?= csrf_field() ?>
                                                    <button
                                                        class="btn btn-sm btn-outline-warning"
                                                        type="submit"
                                                        aria-label="<?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?> <?= esc($user['fullname']) ?>"
                                                    >
                                                        <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            <?php endif ?>
                                        <?php endif ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>

                        <?php if (! $users): ?>
                            <tr>
                                <td colspan="<?= session()->get('role') === 'superadmin' ? '7' : '6' ?>" class="py-5 text-center text-secondary">
                                    No users found for this tenant.
                                </td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if ($pager->getPageCount() > 1): ?>
            <div class="card-footer bg-white"><?= $pager->links() ?></div>
        <?php endif ?>
    </div>
<?= $this->endSection() ?>
