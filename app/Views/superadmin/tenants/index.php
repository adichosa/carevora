<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-uppercase text-primary fw-semibold small mb-1">Platform</p>
            <h1 class="h3 page-heading mb-1">Tenant management</h1>
            <p class="text-secondary mb-0">Manage registered Carevora organizations and their users.</p>
        </div>
        <a class="btn btn-primary" href="<?= site_url('superadmin/tenants/new') ?>">
            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>
            Add tenant
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Company</th>
                            <th scope="col">Company code</th>
                            <th scope="col">Contact</th>
                            <th scope="col">Subscription</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tenants as $tenant): ?>
                            <?php
                            $statusClass = match ($tenant['status']) {
                                'active' => 'success',
                                'suspended' => 'danger',
                                default => 'secondary',
                            };
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= esc($tenant['company_name']) ?></div>
                                    <small class="text-secondary">Tenant #<?= esc($tenant['id']) ?></small>
                                </td>
                                <td><span class="badge text-bg-light border"><?= esc($tenant['company_code']) ?></span></td>
                                <td>
                                    <div><?= esc($tenant['email'] ?: 'No email') ?></div>
                                    <small class="text-secondary"><?= esc($tenant['contact_number'] ?: 'No phone') ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($tenant['subscription_plan'] ?: 'Legacy') ?></div>
                                    <small class="text-secondary">
                                        <?= esc(ucwords(str_replace('_', ' ', $tenant['subscription_status'] ?: 'active'))) ?>
                                        <?php if ($tenant['subscription_expires_at']): ?>
                                            · through <?= esc($tenant['subscription_expires_at']) ?>
                                        <?php else: ?>
                                            · no expiry
                                        <?php endif ?>
                                    </small>
                                </td>
                                <td><span class="badge text-bg-<?= $statusClass ?>"><?= esc(ucfirst($tenant['status'])) ?></span></td>
                                <td>
                                    <div class="d-flex justify-content-end gap-2">
                                        <?php if ($tenant['status'] === 'active'): ?>
                                            <form method="post" action="<?= site_url('superadmin/tenants/manage/' . $tenant['id']) ?>">
                                                <?= csrf_field() ?>
                                                <button class="btn btn-sm btn-outline-success" type="submit" title="Open tenant workspace">
                                                    <i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i>
                                                    <span class="d-none d-lg-inline">Manage</span>
                                                </button>
                                            </form>
                                        <?php endif ?>
                                        <a
                                            class="btn btn-sm btn-outline-primary"
                                            href="<?= site_url('superadmin/tenants/' . $tenant['id'] . '/users') ?>"
                                            title="Manage tenant users"
                                        >
                                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                                            <span class="d-none d-lg-inline">Users</span>
                                        </a>
                                        <a class="btn btn-sm btn-outline-info" href="<?= site_url('superadmin/tenants/' . $tenant['id'] . '/subscription') ?>" aria-label="Manage subscription for <?= esc($tenant['company_name']) ?>" title="Manage subscription">
                                            <i class="fa-solid fa-credit-card" aria-hidden="true"></i>
                                        </a>
                                        <a
                                            class="btn btn-sm btn-outline-secondary"
                                            href="<?= site_url('superadmin/tenants/' . $tenant['id'] . '/edit') ?>"
                                            aria-label="Edit <?= esc($tenant['company_name']) ?>"
                                        >
                                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                        </a>
                                        <form method="post" action="<?= site_url('superadmin/tenants/' . $tenant['id'] . '/status') ?>">
                                            <?= csrf_field() ?>
                                            <button
                                                class="btn btn-sm btn-outline-warning"
                                                type="submit"
                                                aria-label="<?= $tenant['status'] === 'active' ? 'Deactivate' : 'Activate' ?> <?= esc($tenant['company_name']) ?>"
                                            >
                                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>

                        <?php if (! $tenants): ?>
                            <tr>
                                <td colspan="6" class="py-5 text-center text-secondary">No tenants have been registered yet.</td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?= $this->endSection() ?>
