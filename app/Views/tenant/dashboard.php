<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="mb-4">
        <p class="text-uppercase text-primary fw-semibold small mb-1">
            <?= ! empty($isManagingTenant) ? 'Tenant workspace · Super Admin view' : 'Workspace overview' ?>
        </p>
        <h1 class="h3 page-heading mb-1">Welcome, <?= esc(session()->get('fullname')) ?></h1>
        <p class="text-secondary mb-0">
            <?= esc($tenant['company_name'] ?? 'Your organization') ?>
            · <?= ! empty($isManagingTenant) ? 'You are managing this tenant workspace.' : 'Here is your workspace at a glance.' ?>
        </p>
    </div>

    <?php if ($canReviewPortalAccounts): ?>
        <section class="card border-warning shadow-sm mb-4" aria-labelledby="portal-review-heading">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="rounded-circle bg-warning-subtle text-warning-emphasis d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px"><i class="fa-solid fa-user-shield fs-5" aria-hidden="true"></i></span>
                        <div><p class="text-uppercase text-warning-emphasis fw-bold small mb-1">Patient portal registrations</p><h2 class="h5 mb-1" id="portal-review-heading"><?= (int) $portalAccountsPending ?> unlinked registration<?= $portalAccountsPending === 1 ? '' : 's' ?><?= $portalAccountsPending > 0 ? ' need review' : '' ?></h2><p class="text-secondary mb-0"><?= $portalAccountsPending > 0 ? 'Verify each patient’s identity and link their portal account to the correct clinic record.' : 'No unlinked registrations are waiting for review.' ?></p></div>
                    </div>
                    <a class="btn btn-warning fw-semibold" href="<?= site_url($portalAccountsUrl) ?>">Review registrations <span class="badge text-bg-dark ms-1"><?= (int) $portalAccountsPending ?></span></a>
                </div>
                <?php if ($newPortalAccounts): ?><div class="table-responsive mt-3"><table class="table table-sm align-middle mb-0"><thead><tr><th>Patient</th><th>Email verification</th><th>Registered</th><th></th></tr></thead><tbody><?php foreach ($newPortalAccounts as $portalAccount): ?><tr><td><?= esc($portalAccount['first_name'] . ' ' . $portalAccount['last_name']) ?><br><span class="small text-secondary"><?= esc($portalAccount['email']) ?></span></td><td><span class="badge text-bg-<?= $portalAccount['email_verified_at'] ? 'success' : 'secondary' ?>"><?= $portalAccount['email_verified_at'] ? 'Verified' : 'Waiting for email verification' ?></span></td><td><?= esc($portalAccount['created_at'] ?? '—') ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= site_url($portalAccountsUrl . '/' . $portalAccount['id']) ?>">Open review</a></td></tr><?php endforeach ?></tbody></table></div><?php endif ?>
            </div>
        </section>
    <?php endif ?>

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-4 mb-3">
        <div><h2 class="h5 mb-1">Clinical operations</h2><p class="text-secondary small mb-0">Live counts for <?= esc(date('l, F j, Y')) ?>.</p></div>
        <span class="small text-secondary">Clinic-wide · tenant scoped</span>
    </div>
    <div class="row g-3">
        <?php foreach ($clinicalMetrics as $metric): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100 shadow-sm <?= ! empty($metric['danger']) ? 'border-danger' : '' ?>">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <p class="text-secondary mb-0"><?= esc($metric['label']) ?></p>
                            <i class="fa-solid <?= esc($metric['icon']) ?> <?= ! empty($metric['danger']) ? 'text-danger' : 'text-primary' ?>" aria-hidden="true"></i>
                        </div>
                        <div class="fs-5 fw-semibold mb-1"><?= esc((string) $metric['value']) ?></div>
                        <p class="small text-secondary mb-3"><?= esc($metric['detail']) ?></p>
                        <a class="small text-decoration-none mt-auto" href="<?= site_url($metric['url']) ?>">Open workspace <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i></a>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-4 mb-3">
        <div><h2 class="h5 mb-1">Workspace administration</h2><p class="text-secondary small mb-0">Team accounts and platform access.</p></div>
    </div>
    <div class="row g-3">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <p class="text-secondary mb-2">Team users</p>
                    <div class="display-6 fw-semibold"><?= esc($totalUsers) ?></div>
                    <?php if ($canViewUsers): ?>
                        <a class="small text-decoration-none" href="<?= site_url('tenant/users') ?>">
                            <?= $canManageUsers ? 'Manage team' : 'View team' ?>
                            <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    <?php endif ?>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <p class="text-secondary mb-2">Active users</p>
                    <div class="display-6 fw-semibold"><?= esc($activeUsers) ?></div>
                    <span class="small text-secondary">Accounts with workspace access</span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <p class="text-secondary mb-2">Available forms</p>
                    <div class="display-6 fw-semibold"><?= esc($formCount) ?></div>
                    <span class="small text-secondary">Shared platform forms</span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <p class="text-secondary mb-2">Recorded sign-ins</p>
                    <div class="display-6 fw-semibold"><?= esc($loginCount) ?></div>
                    <span class="small text-secondary">For this organization</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="h5 mb-1">Team access</h2>
                <p class="text-secondary mb-0">Keep your staff accounts and roles up to date.</p>
            </div>
            <?php if ($canManageUsers): ?>
                <a class="btn btn-primary" href="<?= site_url('tenant/users') ?>">
                    <i class="fa-solid fa-users me-1" aria-hidden="true"></i> Manage users
                </a>
            <?php elseif ($canViewUsers): ?>
                <a class="btn btn-outline-primary" href="<?= site_url('tenant/users') ?>">
                    <i class="fa-solid fa-users me-1" aria-hidden="true"></i> View users
                </a>
            <?php endif ?>
        </div>
    </div>
<?= $this->endSection() ?>
