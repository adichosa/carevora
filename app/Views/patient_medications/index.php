<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Patient medications</p><h1 class="h3 page-heading mb-1"><?= esc(trim($patient['first_name'] . ' ' . $patient['last_name'])) ?></h1><p class="text-secondary mb-0">Patient no. <?= esc($patient['patient_no']) ?></p></div>
        <div class="d-flex gap-2"><a class="btn btn-light" href="<?= site_url(str_replace('/medications', '', $routeBase)) ?>">Back to patient</a><a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add medication</a></div>
    </div>
    <form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>"><div class="col-sm-8 col-md-5"><label class="visually-hidden" for="search">Search medications</label><input class="form-control" id="search" type="search" name="search" value="<?= esc($search) ?>" placeholder="Search medication or generic name"></div><div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div><?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Clear</a></div><?php endif ?></form>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Medication</th><th>Dosage / frequency</th><th>Prescribing doctor</th><th>Dates</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($medications as $medication): ?><tr>
            <td class="fw-semibold"><?= esc($medication['medication_name']) ?><?php if ($medication['generic_name']): ?><div class="small text-secondary"><?= esc($medication['generic_name']) ?></div><?php endif ?></td>
            <td><?= esc($medication['dosage'] ?? '—') ?><?php if ($medication['frequency']): ?><div class="small text-secondary"><?= esc($medication['frequency']) ?></div><?php endif ?></td>
            <td><?= esc(trim(($medication['doctor_first_name'] ?? '') . ' ' . ($medication['doctor_last_name'] ?? '')) ?: ($medication['prescribed_by'] ?? '—')) ?></td>
            <td><?= esc($medication['start_date'] ?? '—') ?><?= $medication['end_date'] ? ' – ' . esc($medication['end_date']) : '' ?></td>
            <td><span class="badge text-bg-<?= $medication['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc(ucfirst(str_replace('_', ' ', $medication['status']))) ?></span></td>
            <td><div class="d-flex justify-content-end gap-2"><a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $medication['id'] . '/edit') ?>" aria-label="Edit medication"><i class="fa-solid fa-pen" aria-hidden="true"></i></a><form method="post" action="<?= site_url($routeBase . '/' . $medication['id'] . '/delete') ?>" onsubmit="return confirm('Archive this medication?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Archive medication"><i class="fa-solid fa-box-archive" aria-hidden="true"></i></button></form></div></td>
        </tr><?php endforeach ?>
        <?php if (! $medications): ?><tr><td colspan="6" class="py-5 text-center text-secondary">No medications recorded.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
