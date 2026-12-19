<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="mb-4">
        <p class="text-uppercase text-primary fw-semibold small mb-1">Platform</p>
        <h1 class="h3 page-heading mb-1">Manage users</h1>
        <p class="text-secondary mb-0">Review accounts across all Carevora organizations.</p>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Full name</th>
                            <th scope="col">Username</th>
                            <th scope="col">Email</th>
                            <th scope="col">Company</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($user['fullname']) ?></td>
                                <td><?= esc($user['username']) ?></td>
                                <td><?= esc($user['email']) ?></td>
                                <td><?= esc($user['company_name'] ?: 'Platform') ?></td>
                                <td><span class="badge text-bg-info"><?= esc(ucfirst($user['role_name'] ?? 'Unknown')) ?></span></td>
                                <td>
                                    <span class="badge text-bg-<?= $user['status'] === 'active' ? 'success' : 'secondary' ?>">
                                        <?= esc(ucfirst($user['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if ((int) $user['id'] !== (int) session()->get('user_id')): ?>
                                        <form method="post" action="<?= site_url('superadmin/users/' . $user['id'] . '/status') ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-warning" type="submit">
                                                <?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-secondary small">Current account</span>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>

                        <?php if (! $users): ?>
                            <tr>
                                <td colspan="7" class="py-5 text-center text-secondary">No user accounts found.</td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?= $this->endSection() ?>
