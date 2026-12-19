<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p><h1 class="h3 page-heading mb-1">Doctor profiles</h1><p class="text-secondary mb-0"><?= esc($tenant['company_name']) ?> · <?= count($doctors) ?> shown</p></div>
        <?php if ($canManage): ?><a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add doctor</a><?php endif ?>
    </div>
    <form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>">
        <div class="col-sm-8 col-md-5"><label class="visually-hidden" for="search">Search doctors</label><input class="form-control" id="search" type="search" name="search" value="<?= esc($search) ?>" placeholder="Search name, doctor code, or email"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Clear</a></div><?php endif ?>
    </form>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Doctor</th><th>Code</th><th>Specialty</th><th>Professional email</th><th>Login account</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($doctors as $doctor): ?><tr>
            <td class="fw-semibold"><?= esc(trim($doctor['first_name'] . ' ' . ($doctor['middle_name'] ?? '') . ' ' . $doctor['last_name'] . ' ' . ($doctor['suffix'] ?? ''))) ?></td>
            <td><?= esc($doctor['doctor_code']) ?></td><td><?= esc($doctor['specialty_name'] ?? '—') ?></td><td><?= esc($doctor['email'] ?? '—') ?></td><td><?= esc($doctor['linked_user_name'] ?? 'Not linked') ?></td>
            <td><span class="badge text-bg-<?= $doctor['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($doctor['status'])) ?></span></td>
            <td><div class="d-flex justify-content-end gap-2"><?php if ($canManage): ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $doctor['id'] . '/edit') ?>" aria-label="Edit doctor profile"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                <form method="post" action="<?= site_url($routeBase . '/' . $doctor['id'] . '/delete') ?>" onsubmit="return confirm('Delete this doctor profile?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete doctor profile"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></form>
            <?php endif ?></div></td>
        </tr><?php endforeach ?>
        <?php if (! $doctors): ?><tr><td colspan="7" class="py-5 text-center text-secondary">No doctor profiles found for this tenant.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
