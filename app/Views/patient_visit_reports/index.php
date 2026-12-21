<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$trendMax = max(1, ...array_map(static fn ($row) => (int) $row['total'], $dailyTrend ?: [['total' => 0]]));
$trendCount = max(1, count($dailyTrend));
$trendPoints = [];
foreach ($dailyTrend as $index => $row) {
    $x = $trendCount === 1 ? 360 : 24 + ($index * 672 / ($trendCount - 1));
    $y = 178 - ((int) $row['total'] / $trendMax * 150);
    $trendPoints[] = round($x, 1) . ',' . round($y, 1);
}
$maxMonthly = max(1, ...array_map(static fn ($row) => (int) $row['total'], $monthlyTrend ?: [['total' => 0]]));
$maxDoctor = max(1, ...array_map(static fn ($row) => (int) $row['total'], $byDoctor ?: [['total' => 0]]));
$maxBranch = max(1, ...array_map(static fn ($row) => (int) $row['total'], $byBranch ?: [['total' => 0]]));
$typeLabels = ['walk_in' => 'Walk-in visits', 'follow_up' => 'Follow-up visits', 'telemedicine' => 'Telemedicine visits'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><p class="text-uppercase text-primary fw-semibold small mb-1">Clinical reporting</p><h1 class="h3 mb-1">Patient visit reports</h1><p class="text-secondary mb-0">Historical visit activity and clinician workloads across your clinic.</p></div>
    <a class="btn btn-outline-secondary" href="<?= site_url('/dashboard') ?>"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Dashboard</a>
</div>

<form class="card shadow-sm mb-4" method="get" action="<?= site_url($routeBase) ?>"><div class="card-body"><h2 class="h5 mb-3">Report filters</h2><div class="row g-3 align-items-end">
    <div class="col-sm-6 col-lg-2"><label class="form-label" for="date_from">Date from</label><input class="form-control" type="date" id="date_from" name="date_from" value="<?= esc($filters['date_from']) ?>" required></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label" for="date_to">Date to</label><input class="form-control" type="date" id="date_to" name="date_to" value="<?= esc($filters['date_to']) ?>" required></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label" for="branch_id">Branch</label><select class="form-select" id="branch_id" name="branch_id"><option value="">All permitted branches</option><?php foreach ($branches as $branch): ?><option value="<?= (int) $branch['id'] ?>" <?= $filters['branch_id'] == $branch['id'] ? 'selected' : '' ?>><?= esc($branch['branch_name']) ?></option><?php endforeach ?></select></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label" for="doctor_id">Doctor</label><select class="form-select" id="doctor_id" name="doctor_id"><option value="">All permitted doctors</option><?php foreach ($doctors as $doctor): ?><option value="<?= (int) $doctor['id'] ?>" <?= $filters['doctor_id'] == $doctor['id'] ? 'selected' : '' ?>><?= esc(trim($doctor['first_name'] . ' ' . $doctor['last_name'])) ?></option><?php endforeach ?></select></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label" for="encounter_type">Encounter type</label><select class="form-select" id="encounter_type" name="encounter_type"><option value="">All types</option><?php foreach (['consultation', 'follow_up', 'walk_in', 'telemedicine', 'emergency'] as $type): ?><option value="<?= esc($type) ?>" <?= $filters['encounter_type'] === $type ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $type))) ?></option><?php endforeach ?></select></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach (['in_progress', 'completed', 'cancelled'] as $status): ?><option value="<?= esc($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status === 'in_progress' ? 'Open / in progress' : ucfirst($status)) ?></option><?php endforeach ?></select></div>
    <div class="col-12 d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Reset</a><button class="btn btn-primary"><i class="fa-solid fa-filter me-1" aria-hidden="true"></i>Apply filters</button></div>
</div></div></form>

<div class="row g-3 mb-4">
    <?php foreach ([['Total patient visits', $metrics['total'], 'All encounters in the selected period'], ['Unique patients seen', $metrics['unique'], 'Distinct patients with an encounter'], ['Completed consultations', $metrics['completed'], 'Completed encounters'], ['Cancelled encounters', $metrics['cancelled'], 'Cancelled encounters'], ['Walk-in visits', $metrics['walk_in'], 'Encounter type: walk-in'], ['Follow-up visits', $metrics['follow_up'], 'Encounter type: follow-up'], ['Telemedicine visits', $metrics['telemedicine'], 'Encounter type: telemedicine']] as [$label, $value, $detail]): ?>
        <div class="col-sm-6 col-xl-3"><div class="card h-100 shadow-sm"><div class="card-body"><div class="small text-secondary mb-2"><?= esc($label) ?></div><div class="display-6 fw-semibold"><?= esc($value) ?></div><div class="small text-secondary mt-1"><?= esc($detail) ?></div></div></div></div>
    <?php endforeach ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-8"><div class="card h-100 shadow-sm"><div class="card-body"><h2 class="h5">Daily visits</h2><p class="small text-secondary">Encounter count by day in the selected range.</p><?php if ($dailyTrend): ?><svg viewBox="0 0 720 210" class="w-100" role="img" aria-label="Daily patient visit trend"><line x1="20" y1="180" x2="700" y2="180" stroke="#dee2e6"/><polyline points="<?= esc(implode(' ', $trendPoints)) ?>" fill="none" stroke="#0d6efd" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><?php foreach ($dailyTrend as $index => $row): ?><?php $x = $trendCount === 1 ? 360 : 24 + ($index * 672 / ($trendCount - 1)); $y = 178 - ((int) $row['total'] / $trendMax * 150); ?><circle cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="4" fill="#0d6efd"><title><?= esc($row['label']) ?>: <?= (int) $row['total'] ?> visits</title></circle><?php endforeach ?><text x="20" y="205" font-size="12" fill="#6c757d"><?= esc($dailyTrend[0]['label']) ?></text><text x="700" y="205" text-anchor="end" font-size="12" fill="#6c757d"><?= esc($dailyTrend[array_key_last($dailyTrend)]['label']) ?></text></svg><?php else: ?><p class="text-secondary mb-0">No visits match these filters.</p><?php endif ?></div></div></div>
    <div class="col-xl-4"><div class="card h-100 shadow-sm"><div class="card-body"><h2 class="h5">Monthly trend</h2><p class="small text-secondary">Visits grouped by month.</p><?php if ($monthlyTrend): ?><?php foreach ($monthlyTrend as $row): ?><div class="mb-3"><div class="d-flex justify-content-between small mb-1"><span><?= esc($row['label']) ?></span><strong><?= (int) $row['total'] ?></strong></div><div class="progress" role="progressbar" aria-label="<?= esc($row['label']) ?> visits" aria-valuenow="<?= (int) $row['total'] ?>" aria-valuemin="0" aria-valuemax="<?= $maxMonthly ?>"><div class="progress-bar" style="width: <?= round((int) $row['total'] / $maxMonthly * 100) ?>%"></div></div></div><?php endforeach ?><?php else: ?><p class="text-secondary mb-0">No visits match these filters.</p><?php endif ?></div></div></div>
</div>

<div class="row g-3">
    <?php foreach ([['Visits by doctor', $byDoctor, $maxDoctor, 'fa-user-doctor'], ['Visits by branch', $byBranch, $maxBranch, 'fa-code-branch']] as [$heading, $rows, $maxValue, $icon]): ?>
        <div class="col-lg-6"><div class="card h-100 shadow-sm"><div class="card-body"><h2 class="h5"><i class="fa-solid <?= esc($icon) ?> text-primary me-2" aria-hidden="true"></i><?= esc($heading) ?></h2><?php if ($rows): ?><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th><?= esc(str_replace('Visits by ', '', $heading)) ?></th><th class="text-end">Visits</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><div><?= esc($row['label'] ?: 'Unassigned') ?></div><div class="progress mt-1" style="height:5px"><div class="progress-bar" style="width: <?= round((int) $row['total'] / $maxValue * 100) ?>%"></div></div></td><td class="text-end fw-semibold"><?= (int) $row['total'] ?></td></tr><?php endforeach ?></tbody></table></div><?php else: ?><p class="text-secondary mb-0">No visits match these filters.</p><?php endif ?></div></div></div>
    <?php endforeach ?>
    <div class="col-lg-6"><div class="card h-100 shadow-sm"><div class="card-body"><h2 class="h5">Status breakdown</h2><?php if ($statusBreakdown): ?><ul class="list-group list-group-flush"><?php foreach ($statusBreakdown as $row): ?><li class="list-group-item px-0 d-flex justify-content-between"><span><?= esc($row['label'] === 'in_progress' ? 'Open / in progress' : ucfirst($row['label'])) ?></span><strong><?= (int) $row['total'] ?></strong></li><?php endforeach ?></ul><?php else: ?><p class="text-secondary mb-0">No visits match these filters.</p><?php endif ?></div></div></div>
    <div class="col-lg-6"><div class="card h-100 shadow-sm"><div class="card-body"><h2 class="h5">Encounter mix</h2><?php if ($metrics['total'] > 0): ?><ul class="list-group list-group-flush"><?php foreach ($typeLabels as $type => $label): ?><li class="list-group-item px-0 d-flex justify-content-between"><span><?= esc($label) ?></span><strong><?= (int) $metrics[$type] ?></strong></li><?php endforeach ?></ul><p class="small text-secondary mt-2 mb-0">Consultation and emergency volumes are included in total patient visits.</p><?php else: ?><p class="text-secondary mb-0">No visits match these filters.</p><?php endif ?></div></div></div>
</div>
<?= $this->endSection() ?>
