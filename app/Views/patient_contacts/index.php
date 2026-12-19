<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Patient contacts</p><h1 class="h3 page-heading mb-1"><?= esc(trim($patient['first_name'] . ' ' . $patient['last_name'])) ?></h1><p class="text-secondary mb-0">Patient no. <?= esc($patient['patient_no']) ?></p></div>
        <div class="d-flex gap-2"><a class="btn btn-light" href="<?= site_url(str_replace('/contacts', '', $routeBase)) ?>">Back to patients</a><a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add contact</a></div>
    </div>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Name</th><th>Relationship</th><th>Contact number</th><th>Flags</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($contacts as $contact): ?><tr>
            <td class="fw-semibold"><?= esc($contact['full_name']) ?><?php if ($contact['is_primary']): ?> <span class="badge text-bg-primary">Primary</span><?php endif ?></td><td><?= esc($contact['relationship']) ?></td>
            <td><?= esc($contact['contact_number']) ?></td><td><?php if ($contact['is_emergency']): ?><span class="badge text-bg-warning">Emergency</span><?php endif ?> <?php if ($contact['is_guardian']): ?><span class="badge text-bg-info">Guardian</span><?php endif ?></td>
            <td><span class="badge text-bg-<?= $contact['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($contact['status'])) ?></span></td>
            <td><div class="d-flex justify-content-end gap-2"><a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $contact['id'] . '/edit') ?>" aria-label="Edit contact"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                <form method="post" action="<?= site_url($routeBase . '/' . $contact['id'] . '/delete') ?>" onsubmit="return confirm('Archive this patient contact?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Archive contact"><i class="fa-solid fa-box-archive" aria-hidden="true"></i></button></form>
            </div></td>
        </tr><?php endforeach ?>
        <?php if (! $contacts): ?><tr><td colspan="6" class="py-5 text-center text-secondary">No contacts have been added for this patient.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
