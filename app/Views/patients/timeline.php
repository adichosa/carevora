<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><p class="text-uppercase text-primary fw-semibold small mb-1">Clinical record</p><h1 class="h3 page-heading mb-1">Patient medical timeline</h1><p class="text-secondary mb-0">Patient #<?= esc($patient['patient_no']) ?> · <?= esc(trim($patient['first_name'] . ' ' . ($patient['middle_name'] ?? '') . ' ' . $patient['last_name'])) ?></p></div>
    <a class="btn btn-light" href="<?= site_url($routeBase . '/' . $patient['id']) ?>">Back to patient</a>
</div>
<div class="alert alert-info" role="note">This is a read-only view assembled from current clinical records. Each item links to its source record. Signed notes and their amendments appear as separate events.</div>
<div class="card"><div class="card-body">
    <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Filter timeline">
        <?php foreach (['' => 'All events', 'consultations' => 'Consultations', 'diagnoses' => 'Diagnoses', 'procedures' => 'Procedures'] as $key => $label): ?>
            <a class="btn btn-sm <?= $filter === $key ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= site_url($routeBase . '/' . $patient['id'] . '/timeline' . ($key !== '' ? '?type=' . $key : '')) ?>"><?= esc($label) ?></a>
        <?php endforeach ?>
    </div>
    <?php if ($events): ?><div class="position-relative">
        <?php $currentDay = null; foreach ($events as $event): $day = substr($event['date'], 0, 10); ?>
            <?php if ($day !== $currentDay): $currentDay = $day; ?><h2 class="h6 text-secondary mt-4 mb-3"><?= esc(date('F j, Y', strtotime($day))) ?></h2><?php endif ?>
            <article class="d-flex gap-3 pb-4 border-start ms-2">
                <span class="badge text-bg-light border align-self-start ms-n2" style="min-width: 94px"><?= esc(ucwords(str_replace('_', ' ', $event['type']))) ?></span>
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap justify-content-between gap-2"><h3 class="h6 mb-1"><?= esc($event['title']) ?></h3><time class="small text-secondary" datetime="<?= esc(date('c', strtotime($event['date']))) ?>"><?= esc(date('g:i A', strtotime($event['date']))) ?></time></div>
                    <p class="mb-1 text-secondary"><?= nl2br(esc($event['summary'])) ?></p>
                    <div class="small"><span class="text-secondary"><?= esc($event['reference']) ?></span> · <a href="<?= site_url($event['url']) ?>">View source record</a><?php if (! empty($event['actor'])): ?> · <?= esc($event['actor']) ?><?php endif ?></div>
                </div>
            </article>
        <?php endforeach ?>
    </div><?php else: ?><div class="text-center py-5"><p class="text-secondary mb-0">No timeline events found for this filter.</p></div><?php endif ?>
</div></div>
<?= $this->endSection() ?>
