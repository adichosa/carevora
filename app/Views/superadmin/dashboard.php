<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="mb-4">
        <p class="text-uppercase text-primary fw-semibold small mb-1">Carevora platform</p>
        <h1 class="h3 page-heading mb-1">Super Admin Dashboard</h1>
        <p class="text-secondary mb-0">A snapshot of your organizations and user accounts.</p>
    </div>

    <div class="row g-3">
        <div class="col-sm-6 col-xl-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-secondary mb-2">Total tenants</p>
                        <div class="display-6 fw-semibold"><?= esc($totalTenants) ?></div>
                    </div>
                    <span class="rounded-circle bg-primary-subtle text-primary p-3">
                        <i class="fa-solid fa-building fa-lg" aria-hidden="true"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-secondary mb-2">Active tenants</p>
                        <div class="display-6 fw-semibold"><?= esc($activeTenants) ?></div>
                    </div>
                    <span class="rounded-circle bg-success-subtle text-success p-3">
                        <i class="fa-solid fa-circle-check fa-lg" aria-hidden="true"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-secondary mb-2">Tenant users</p>
                        <div class="display-6 fw-semibold"><?= esc($totalUsers) ?></div>
                    </div>
                    <span class="rounded-circle bg-info-subtle text-info p-3">
                        <i class="fa-solid fa-users fa-lg" aria-hidden="true"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="h5 mb-1">Platform management</h2>
                <p class="text-secondary mb-0">Manage organizations and review user access.</p>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-primary" href="<?= site_url('superadmin/tenants') ?>">
                    <i class="fa-solid fa-building me-1" aria-hidden="true"></i> Manage tenants
                </a>
                <a class="btn btn-outline-primary" href="<?= site_url('superadmin/users') ?>">
                    <i class="fa-solid fa-users me-1" aria-hidden="true"></i> Manage users
                </a>
            </div>
        </div>
    </div>
<?= $this->endSection() ?>
