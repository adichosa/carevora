<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p><h1 class="h3 page-heading mb-1">Clinic holidays</h1><p class="text-secondary mb-0"><?= esc($tenant['company_name']) ?> · All branches or an individual branch</p></div>
        <?php if ($canManage): ?><a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add holiday</a><?php endif ?>
    </div>
    <form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>">
        <div class="col-sm-8 col-md-5"><label class="visually-hidden" for="search">Search holidays</label><input class="form-control" id="search" type="search" name="search" value="<?= esc($search) ?>" placeholder="Search holiday name or date"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Clear</a></div><?php endif ?>
    </form>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Holiday</th><th>Rule</th><th>Date</th><th>Applies to</th><th>Recurring</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($holidays as $holiday): ?><tr>
            <td class="fw-semibold"><?= esc($holiday['holiday_name']) ?></td><td><?= esc(ucwords(str_replace('_', ' ', $holiday['holiday_type']))) ?><?= $holiday['doctor_id'] ? '<div class="small text-secondary">' . esc(trim($holiday['doctor_first_name'] . ' ' . $holiday['doctor_last_name'])) . '</div>' : '' ?></td><td><?= esc($holiday['holiday_date']) ?></td><td><?= esc($holiday['branch_id'] === null ? 'All branches' : ($holiday['branch_name'] ?? 'Branch')) ?></td>
            <td><?= $holiday['is_recurring'] ? 'Yearly' : 'No' ?></td><td><span class="badge text-bg-<?= $holiday['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($holiday['status'])) ?></span></td>
            <td><div class="d-flex justify-content-end gap-2"><?php if ($canManage): ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $holiday['id'] . '/edit') ?>" aria-label="Edit <?= esc($holiday['holiday_name']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                <form method="post" action="<?= site_url($routeBase . '/' . $holiday['id'] . '/delete') ?>" onsubmit="return confirm('Delete this holiday?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= esc($holiday['holiday_name']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></form>
            <?php endif ?></div></td>
        </tr><?php endforeach ?>
        <?php if (! $holidays): ?><tr><td colspan="7" class="py-5 text-center text-secondary">No clinic holidays found.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
