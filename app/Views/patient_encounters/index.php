<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><p class="text-uppercase text-primary fw-semibold small mb-1">Clinical care</p><h1 class="h3 page-heading mb-1">Patient encounters</h1><p class="text-secondary mb-0">Review active consultations and completed clinical records.</p></div>
    <a class="btn btn-outline-primary" href="<?= site_url(str_replace('/patient-encounters', '/patient-queues', $routeBase)) ?>"><i class="fa-solid fa-list-ol me-1" aria-hidden="true"></i> Open patient queue</a>
</div>
<form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>">
    <div class="col-sm-7 col-md-5"><label class="visually-hidden" for="search">Search encounters</label><input class="form-control" id="search" name="search" type="search" value="<?= esc($search) ?>" placeholder="Encounter number or patient"></div>
    <div class="col-sm-5 col-md-3"><label class="visually-hidden" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach (['in_progress', 'completed', 'cancelled'] as $option): ?><option value="<?= esc($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $option))) ?></option><?php endforeach ?></select></div>
    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
    <?php if ($search !== '' || $status !== ''): ?><div class="col-auto"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Clear</a></div><?php endif ?>
</form>
<div class="card"><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Encounter</th><th>Patient</th><th>Doctor / branch</th><th>Date / started</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($encounters as $encounter): ?><tr>
    <td class="fw-semibold"><a href="<?= site_url($routeBase . '/' . $encounter['id']) ?>"><?= esc($encounter['encounter_no']) ?></a><div class="small text-secondary"><?= esc(ucwords(str_replace('_', ' ', $encounter['encounter_type']))) ?></div></td>
    <td><?= esc(trim($encounter['patient_first_name'] . ' ' . $encounter['patient_last_name'])) ?><div class="small text-secondary"><?= esc($encounter['patient_no']) ?></div></td>
    <td><?= esc(trim(($encounter['doctor_first_name'] ?? '') . ' ' . ($encounter['doctor_last_name'] ?? '')) ?: 'Unassigned') ?><div class="small text-secondary"><?= esc($encounter['branch_name']) ?></div></td>
    <td><?= esc($encounter['encounter_date']) ?><div class="small text-secondary"><?= esc($encounter['started_at']) ?></div></td>
    <td><span class="badge text-bg-<?= $encounter['status'] === 'completed' ? 'success' : ($encounter['status'] === 'in_progress' ? 'primary' : 'secondary') ?>"><?= esc(ucwords(str_replace('_', ' ', $encounter['status']))) ?></span></td>
    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $encounter['id']) ?>">Open record</a></td>
</tr><?php endforeach ?>
<?php if (! $encounters): ?><tr><td colspan="6" class="py-5 text-center text-secondary">No encounters found. Start a consultation from a checked-in queue entry or appointment.</td></tr><?php endif ?>
</tbody></table></div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
