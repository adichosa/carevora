<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Patient consents</p><h1 class="h3 page-heading mb-1"><?= esc(trim($patient['first_name'] . ' ' . $patient['last_name'])) ?></h1><p class="text-secondary mb-0">Patient no. <?= esc($patient['patient_no']) ?></p></div>
        <div class="d-flex gap-2"><a class="btn btn-light" href="<?= site_url(str_replace('/consents', '', $routeBase)) ?>">Back to patient</a><a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Record consent</a></div>
    </div>
    <form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>"><div class="col-sm-8 col-md-5"><label class="visually-hidden" for="search">Search consents</label><input class="form-control" id="search" type="search" name="search" value="<?= esc($search) ?>" placeholder="Search consent title or description"></div><div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div><?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Clear</a></div><?php endif ?></form>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Consent</th><th>Type</th><th>Status</th><th>Date</th><th>Method</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($consents as $consent): ?><tr>
            <td class="fw-semibold"><?= esc($consent['consent_title']) ?><?php if ($consent['consent_version']): ?><div class="small text-secondary">Version <?= esc($consent['consent_version']) ?></div><?php endif ?></td>
            <td><?= esc(ucwords(str_replace('_', ' ', $consent['consent_type']))) ?></td>
            <td><span class="badge text-bg-<?= $consent['consent_status'] === 'granted' ? 'success' : ($consent['consent_status'] === 'revoked' ? 'danger' : 'secondary') ?>"><?= esc(ucfirst($consent['consent_status'])) ?></span><?php if ($consent['revoked_at']): ?><div class="small text-secondary">Revoked <?= esc($consent['revoked_at']) ?></div><?php endif ?></td>
            <td><?= esc($consent['consent_date']) ?><?= $consent['expiry_date'] ? '<div class="small text-secondary">Expires ' . esc($consent['expiry_date']) . '</div>' : '' ?></td>
            <td><?= esc(ucfirst($consent['consent_method'])) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $consent['id'] . '/edit') ?>" aria-label="Edit consent"><i class="fa-solid fa-pen" aria-hidden="true"></i></a></td>
        </tr><?php endforeach ?>
        <?php if (! $consents): ?><tr><td colspan="6" class="py-5 text-center text-secondary">No consent records found.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
