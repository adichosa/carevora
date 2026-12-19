<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-success fw-semibold small mb-1">Patient queue entry</p><h1 class="h3 page-heading mb-1"><?= esc($queue['queue_code']) ?></h1><p class="text-secondary mb-0"><?= esc(trim($queue['patient_first_name'] . ' ' . $queue['patient_last_name'])) ?> · <?= esc($queue['patient_no']) ?></p></div>
        <a class="btn btn-light" href="<?= site_url($routeBase . '?branch_id=' . $queue['branch_id'] . '&date=' . $queue['queue_date']) ?>">Back to queue</a>
    </div>
    <div class="row g-3">
        <div class="col-lg-5"><div class="card h-100"><div class="card-body"><h2 class="h5 mb-3">Check-in details</h2><dl class="row mb-0">
            <dt class="col-sm-5">Status</dt><dd class="col-sm-7"><?= esc(ucwords(str_replace('_', ' ', $queue['status']))) ?></dd>
            <dt class="col-sm-5">Queue date / time</dt><dd class="col-sm-7"><?= esc($queue['queue_date']) ?> · <?= esc($queue['checked_in_at']) ?></dd>
            <dt class="col-sm-5">Branch</dt><dd class="col-sm-7"><?= esc($queue['branch_name']) ?></dd>
            <dt class="col-sm-5">Queue type</dt><dd class="col-sm-7"><?= esc(ucwords(str_replace('_', ' ', $queue['queue_type']))) ?></dd>
            <dt class="col-sm-5">Priority</dt><dd class="col-sm-7"><?= esc(ucfirst($queue['priority_level'])) ?></dd>
            <dt class="col-sm-5">Doctor</dt><dd class="col-sm-7"><?= $queue['doctor_id'] ? esc(trim($queue['doctor_first_name'] . ' ' . $queue['doctor_last_name'])) : 'General clinic queue' ?></dd>
            <dt class="col-sm-5">Appointment</dt><dd class="col-sm-7"><?= $queue['appointment_no'] ? esc($queue['appointment_no']) : 'Walk-in' ?></dd>
            <dt class="col-sm-5">Consultation room</dt><dd class="col-sm-7"><?= esc($queue['consultation_room'] ?: '—') ?></dd>
            <dt class="col-sm-5">Check-in notes</dt><dd class="col-sm-7"><?= nl2br(esc($queue['notes'] ?: '—')) ?></dd>
        </dl></div></div></div>
        <div class="col-lg-7"><div class="card h-100"><div class="card-body"><h2 class="h5 mb-3">Workflow action</h2>
            <?php $actions = match ($queue['status']) { 'waiting' => ['called' => 'Call patient', 'skipped' => 'Skip', 'cancelled' => 'Cancel queue entry'], 'called' => ['in_progress' => 'Start consultation', 'skipped' => 'Skip', 'cancelled' => 'Cancel queue entry'], 'in_progress' => ['cancelled' => 'Cancel consultation'], default => [] }; ?>
            <?php if ($actions): ?><p class="text-secondary">Choose the next queue status. Starting consultation creates a patient encounter and records the transition in the audit log.</p><?php foreach ($actions as $nextStatus => $label): ?><form class="border rounded p-3 mb-3" method="post" action="<?= site_url($routeBase . '/' . $queue['id'] . '/status') ?>">
                <?= csrf_field() ?><input type="hidden" name="status" value="<?= esc($nextStatus) ?>"><label class="form-label" for="action_notes_<?= esc($nextStatus) ?>">Action notes <span class="text-secondary">(optional)</span></label><textarea class="form-control mb-2" id="action_notes_<?= esc($nextStatus) ?>" name="action_notes" rows="2"></textarea><button class="btn <?= $nextStatus === 'completed' ? 'btn-success' : ($nextStatus === 'cancelled' ? 'btn-outline-secondary' : 'btn-primary') ?>" type="submit"><?= esc($label) ?></button>
            </form><?php endforeach ?><?php else: ?><p class="text-secondary mb-0"><?= $queue['status'] === 'in_progress' ? 'Continue and complete this consultation from the patient encounter record below.' : 'This queue entry is complete and has no further status actions.' ?></p><?php endif ?>
        </div></div></div>
        <?php if ($encounter): ?><div class="col-12"><div class="card"><div class="card-body"><div class="d-flex justify-content-between align-items-center"><h2 class="h5 mb-0">Patient encounter <?= esc($encounter['encounter_no'] ?? ('#' . (int) $encounter['id'])) ?></h2><a class="btn btn-sm btn-outline-primary" href="<?= site_url(str_replace('/patient-queues', '/patient-encounters', $routeBase) . '/' . $encounter['id']) ?>">Open clinical record</a></div><dl class="row mt-3 mb-0"><dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= esc(ucfirst(str_replace('_', ' ', $encounter['status']))) ?></dd><dt class="col-sm-3">Started</dt><dd class="col-sm-9"><?= esc($encounter['started_at']) ?></dd><dt class="col-sm-3">Completed</dt><dd class="col-sm-9"><?= esc($encounter['completed_at'] ?? '—') ?></dd><dt class="col-sm-3">Chief complaint</dt><dd class="col-sm-9"><?= nl2br(esc($encounter['chief_complaint'] ?? '—')) ?></dd></dl></div></div></div><?php endif ?>
        <div class="col-12"><div class="card"><div class="card-body"><h2 class="h5 mb-3">Queue status history</h2><?php if ($logs): ?><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>When</th><th>Transition</th><th>Notes</th></tr></thead><tbody><?php foreach ($logs as $log): ?><tr><td><?= esc($log['performed_at']) ?></td><td><?= esc($log['previous_status'] ? ucfirst(str_replace('_', ' ', $log['previous_status'])) : 'Created') ?> → <?= esc(ucfirst(str_replace('_', ' ', $log['new_status']))) ?></td><td><?= esc($log['action_notes'] ?? '—') ?></td></tr><?php endforeach ?></tbody></table></div><?php else: ?><p class="text-secondary mb-0">No status changes have been logged.</p><?php endif ?></div></div></div>
    </div>
<?= $this->endSection() ?>
