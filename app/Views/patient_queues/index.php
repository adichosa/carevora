<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-success fw-semibold small mb-1">Patient flow</p><h1 class="h3 page-heading mb-1">Patient queue</h1><p class="text-secondary mb-0">Check in, call, and move patients through consultation.</p></div>
        <a class="btn btn-success" href="<?= site_url($routeBase . '/check-in') ?>"><i class="fa-solid fa-right-to-bracket me-1" aria-hidden="true"></i> Patient check-in</a>
    </div>
    <div class="row g-3 mb-3"><div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-secondary small">Waiting patients</div><div class="fs-3 fw-semibold text-primary"><?= (int) $waitingCount ?></div></div></div></div><div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-secondary small">Queue date</div><div class="fs-5 fw-semibold"><?= esc($date) ?></div></div></div></div></div>
    <form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>">
        <div class="col-sm-6 col-md-3"><label class="visually-hidden" for="branch_id">Branch</label><select class="form-select" id="branch_id" name="branch_id"><option value="">All branches</option><?php foreach ($branches as $branch): ?><option value="<?= esc($branch['id']) ?>" <?= (string) $branchId === (string) $branch['id'] ? 'selected' : '' ?>><?= esc($branch['branch_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-sm-6 col-md-3"><label class="visually-hidden" for="date">Queue date</label><input class="form-control" id="date" type="date" name="date" value="<?= esc($date) ?>"></div>
        <div class="col-sm-6 col-md-3"><label class="visually-hidden" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach ($statuses as $option): ?><option value="<?= esc($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $option))) ?></option><?php endforeach ?></select></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
    </form>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Queue</th><th>Patient</th><th>Doctor</th><th>Branch</th><th>Priority</th><th>Status</th><th class="text-end">Workflow</th></tr></thead><tbody>
        <?php foreach ($queues as $queue): ?><tr>
            <td><a class="fw-bold text-decoration-none" href="<?= site_url($routeBase . '/' . $queue['id']) ?>"><?= esc($queue['queue_code']) ?></a><div class="small text-secondary"><?= esc(ucwords(str_replace('_', ' ', $queue['queue_type']))) ?> · <?= esc(substr($queue['checked_in_at'], 11, 5)) ?></div></td>
            <td><?= esc(trim($queue['patient_first_name'] . ' ' . $queue['patient_last_name'])) ?><div class="small text-secondary"><?= esc($queue['patient_no']) ?><?= $queue['appointment_no'] ? ' · ' . esc($queue['appointment_no']) : '' ?></div></td>
            <td><?= $queue['doctor_id'] ? esc(trim($queue['doctor_first_name'] . ' ' . $queue['doctor_last_name'])) : '<span class="text-secondary">General clinic</span>' ?></td>
            <td><?= esc($queue['branch_name']) ?></td>
            <td><?php if ($queue['priority_level'] !== 'normal'): ?><span class="badge text-bg-<?= $queue['priority_level'] === 'emergency' ? 'danger' : 'warning' ?>"><?= esc(ucfirst($queue['priority_level'])) ?></span><?php else: ?><span class="text-secondary">Normal</span><?php endif ?></td>
            <td><span class="badge text-bg-<?= $queue['status'] === 'completed' ? 'success' : (in_array($queue['status'], ['cancelled', 'skipped'], true) ? 'secondary' : ($queue['status'] === 'in_progress' ? 'primary' : 'info')) ?>"><?= esc(ucwords(str_replace('_', ' ', $queue['status']))) ?></span><?php if ($queue['encounter_id']): ?><div class="small"><a href="<?= site_url(str_replace('/patient-queues', '/patient-encounters', $routeBase) . '/' . $queue['encounter_id']) ?>">Open encounter #<?= (int) $queue['encounter_id'] ?></a></div><?php endif ?></td>
            <td><div class="d-flex justify-content-end flex-wrap gap-1">
                <?php $actions = match ($queue['status']) { 'waiting' => ['called' => 'Call', 'skipped' => 'Skip', 'cancelled' => 'Cancel'], 'called' => ['in_progress' => 'Start consultation', 'skipped' => 'Skip', 'cancelled' => 'Cancel'], 'in_progress' => ['cancelled' => 'Cancel'], default => [] }; ?>
                <?php foreach ($actions as $nextStatus => $label): ?><form method="post" action="<?= site_url($routeBase . '/' . $queue['id'] . '/status') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= esc($nextStatus) ?>"><button class="btn btn-sm <?= $nextStatus === 'cancelled' || $nextStatus === 'skipped' ? 'btn-outline-secondary' : 'btn-outline-primary' ?>" type="submit"><?= esc($label) ?></button></form><?php endforeach ?>
                <a class="btn btn-sm btn-light" href="<?= site_url($routeBase . '/' . $queue['id']) ?>" aria-label="View queue details"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></a>
            </div></td>
        </tr><?php endforeach ?>
        <?php if (! $queues): ?><tr><td colspan="7" class="py-5 text-center text-secondary">No queue entries for these filters.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
