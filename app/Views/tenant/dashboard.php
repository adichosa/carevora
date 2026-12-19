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
