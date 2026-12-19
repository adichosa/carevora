<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Patient documents</p><h1 class="h3 page-heading mb-1"><?= esc(trim($patient['first_name'] . ' ' . $patient['last_name'])) ?></h1><p class="text-secondary mb-0">Patient no. <?= esc($patient['patient_no']) ?></p></div>
        <div class="d-flex gap-2"><a class="btn btn-light" href="<?= site_url(str_replace('/documents', '', $routeBase)) ?>">Back to patient</a><a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-upload me-1" aria-hidden="true"></i> Upload document</a></div>
    </div>
    <form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>"><div class="col-sm-8 col-md-5"><label class="visually-hidden" for="search">Search documents</label><input class="form-control" id="search" type="search" name="search" value="<?= esc($search) ?>" placeholder="Search title or filename"></div><div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div><?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Clear</a></div><?php endif ?></form>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Document</th><th>Type</th><th>Document date</th><th>Visibility</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($documents as $document): ?><tr>
            <td class="fw-semibold"><?= esc($document['document_title']) ?><div class="small text-secondary"><?= esc($document['original_filename']) ?> · <?= number_format((int) $document['file_size'] / 1048576, 2) ?> MB</div></td>
            <td><?= esc(ucwords(str_replace('_', ' ', $document['document_type']))) ?></td><td><?= esc($document['document_date'] ?? '—') ?><?= $document['expiry_date'] ? ' · Expires ' . esc($document['expiry_date']) : '' ?></td>
            <td><?= esc(ucfirst($document['visibility'])) ?></td><td><span class="badge text-bg-<?= $document['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($document['status'])) ?></span></td>
            <td><div class="d-flex justify-content-end gap-2"><a class="btn btn-sm btn-outline-success" href="<?= site_url($routeBase . '/' . $document['id'] . '/download') ?>" aria-label="Download document"><i class="fa-solid fa-download" aria-hidden="true"></i></a><a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $document['id'] . '/edit') ?>" aria-label="Edit document"><i class="fa-solid fa-pen" aria-hidden="true"></i></a><form method="post" action="<?= site_url($routeBase . '/' . $document['id'] . '/delete') ?>" onsubmit="return confirm('Archive this document?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Archive document"><i class="fa-solid fa-box-archive" aria-hidden="true"></i></button></form></div></td>
        </tr><?php endforeach ?>
        <?php if (! $documents): ?><tr><td colspan="6" class="py-5 text-center text-secondary">No documents uploaded.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
