<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Global reference data</p><h1 class="h3 page-heading mb-1">Medical specialties</h1><p class="text-secondary mb-0">Shared by all tenants</p></div>
        <a class="btn btn-primary" href="<?= site_url('superadmin/specialties/new') ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add specialty</a>
    </div>
    <form class="row g-2 mb-3" method="get" action="<?= site_url('superadmin/specialties') ?>">
        <div class="col-sm-8 col-md-5"><label class="visually-hidden" for="search">Search specialties</label><input class="form-control" id="search" type="search" name="search" value="<?= esc($search) ?>" placeholder="Search specialty name or code"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-light" href="<?= site_url('superadmin/specialties') ?>">Clear</a></div><?php endif ?>
    </form>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Name</th><th>Code</th><th>Description</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($specialties as $specialty): ?><tr>
            <td class="fw-semibold"><?= esc($specialty['specialty_name']) ?></td><td><?= esc($specialty['specialty_code']) ?></td><td><?= esc($specialty['description'] ?? '—') ?></td>
            <td><span class="badge text-bg-<?= $specialty['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($specialty['status'])) ?></span></td>
            <td><div class="d-flex justify-content-end gap-2"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('superadmin/specialties/' . $specialty['id'] . '/edit') ?>" aria-label="Edit <?= esc($specialty['specialty_name']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                <form method="post" action="<?= site_url('superadmin/specialties/' . $specialty['id'] . '/status') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-warning" type="submit" aria-label="<?= $specialty['status'] === 'active' ? 'Deactivate' : 'Activate' ?> <?= esc($specialty['specialty_name']) ?>"><i class="fa-solid fa-power-off" aria-hidden="true"></i></button></form>
            </div></td>
        </tr><?php endforeach ?>
        <?php if (! $specialties): ?><tr><td colspan="5" class="py-5 text-center text-secondary">No specialties found.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
