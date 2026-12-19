<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Patient records</p><h1 class="h3 page-heading mb-1">Patients</h1><p class="text-secondary mb-0"><?= esc($tenant['company_name']) ?> · <?= count($patients) ?> shown</p></div>
        <?php if ($canManage): ?><a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i> Register patient</a><?php endif ?>
    </div>
    <form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>">
        <div class="col-sm-8 col-md-5"><label class="visually-hidden" for="search">Search patients</label><input class="form-control" id="search" type="search" name="search" value="<?= esc($search) ?>" placeholder="Search patient number, name, email, or phone"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Clear</a></div><?php endif ?>
    </form>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Patient no.</th><th>Patient name</th><th>Contact</th><th>Date of birth</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($patients as $patient): ?><tr>
            <td class="fw-semibold"><a href="<?= site_url($routeBase . '/' . $patient['id']) ?>"><?= esc($patient['patient_no']) ?></a></td>
            <td><?= esc(trim($patient['first_name'] . ' ' . ($patient['middle_name'] ?? '') . ' ' . $patient['last_name'] . ' ' . ($patient['suffix'] ?? ''))) ?></td>
            <td><?= esc($patient['contact_number'] ?? $patient['email'] ?? '—') ?></td><td><?= esc($patient['birth_date'] ?? '—') ?></td>
            <td><span class="badge text-bg-<?= $patient['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($patient['status'])) ?></span></td>
            <td><div class="d-flex justify-content-end gap-2"><?php if ($canManage): ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $patient['id'] . '/edit') ?>" aria-label="Edit patient <?= esc($patient['patient_no']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                <a class="btn btn-sm btn-outline-info" href="<?= site_url($routeBase . '/' . $patient['id'] . '/contacts') ?>" aria-label="Manage contacts for patient <?= esc($patient['patient_no']) ?>"><i class="fa-solid fa-address-book" aria-hidden="true"></i></a>
                <a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $patient['id'] . '/medical-history') ?>" aria-label="Medical history for patient <?= esc($patient['patient_no']) ?>"><i class="fa-solid fa-file-medical" aria-hidden="true"></i></a>
                <a class="btn btn-sm btn-outline-danger" href="<?= site_url($routeBase . '/' . $patient['id'] . '/allergies') ?>" aria-label="Allergies for patient <?= esc($patient['patient_no']) ?>"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></a>
                <a class="btn btn-sm btn-outline-success" href="<?= site_url($routeBase . '/' . $patient['id'] . '/medications') ?>" aria-label="Medications for patient <?= esc($patient['patient_no']) ?>"><i class="fa-solid fa-prescription-bottle-medical" aria-hidden="true"></i></a>
                <a class="btn btn-sm btn-outline-secondary" href="<?= site_url($routeBase . '/' . $patient['id'] . '/documents') ?>" aria-label="Documents for patient <?= esc($patient['patient_no']) ?>"><i class="fa-solid fa-folder-open" aria-hidden="true"></i></a>
                <form method="post" action="<?= site_url($routeBase . '/' . $patient['id'] . '/status') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-warning" type="submit" aria-label="<?= $patient['status'] === 'active' ? 'Deactivate' : 'Activate' ?> patient <?= esc($patient['patient_no']) ?>"><i class="fa-solid fa-power-off" aria-hidden="true"></i></button></form>
            <?php endif ?></div></td>
        </tr><?php endforeach ?>
        <?php if (! $patients): ?><tr><td colspan="6" class="py-5 text-center text-secondary">No patient records found.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
