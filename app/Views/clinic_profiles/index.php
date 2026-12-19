<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p>
            <h1 class="h3 page-heading mb-1">Clinic profile</h1>
            <p class="text-secondary mb-0"><?= esc($tenant['company_name']) ?> · <?= count($profiles) ?> shown</p>
        </div>
        <?php if ($canManage && ! $profiles): ?>
            <a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add clinic profile</a>
        <?php endif ?>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Clinic name</th><th>Code</th><th>Email</th><th>Phone</th><th>City</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($profiles as $profile): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($profile['clinic_name']) ?></td><td><?= esc($profile['clinic_code']) ?></td>
                            <td><?= esc($profile['email'] ?? '—') ?></td><td><?= esc($profile['phone'] ?? '—') ?></td><td><?= esc($profile['city'] ?? '—') ?></td>
                            <td><span class="badge text-bg-<?= $profile['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($profile['status'])) ?></span></td>
                            <td><div class="d-flex justify-content-end gap-2">
                                <?php if ($canManage): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $profile['id'] . '/edit') ?>" aria-label="Edit <?= esc($profile['clinic_name']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                    <form method="post" action="<?= site_url($routeBase . '/' . $profile['id'] . '/delete') ?>" onsubmit="return confirm('Delete this clinic profile?')">
                                        <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= esc($profile['clinic_name']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                    </form>
                                <?php endif ?>
                            </div></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (! $profiles): ?><tr><td colspan="7" class="py-5 text-center text-secondary">No clinic profile has been added for this tenant.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?>
    </div>
<?= $this->endSection() ?>
