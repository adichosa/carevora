<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($entry['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $entry[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Patient medical history</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit history entry' : 'Add history entry' ?></h1><p class="text-secondary mb-0"><?= esc(trim($patient['first_name'] . ' ' . $patient['last_name'])) ?> · <?= esc($patient['patient_no']) ?></p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $entry['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="condition_name">Condition or event <span class="text-danger">*</span></label><input class="form-control" id="condition_name" name="condition_name" maxlength="200" value="<?= esc($value('condition_name')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="history_type">History type</label><?php $selectedType = $value('history_type', 'other'); ?><select class="form-select" id="history_type" name="history_type" required><?php foreach ($historyTypes as $key => $label): ?><option value="<?= esc($key) ?>" <?= $selectedType === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
            <div class="col-md-6"><label class="form-label" for="diagnosed_date">Diagnosed date</label><input class="form-control" id="diagnosed_date" type="date" name="diagnosed_date" value="<?= esc($value('diagnosed_date')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="resolved_date">Resolved date</label><input class="form-control" id="resolved_date" type="date" name="resolved_date" value="<?= esc($value('resolved_date')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><?php $selectedStatus = $value('status', 'unknown'); ?><select class="form-select" id="status" name="status" required><?php foreach ($statuses as $statusOption): ?><option value="<?= esc($statusOption) ?>" <?= $selectedStatus === $statusOption ? 'selected' : '' ?>><?= esc(ucfirst($statusOption)) ?></option><?php endforeach ?></select></div>
            <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3"><?= esc($value('description')) ?></textarea></div>
            <div class="col-12"><label class="form-label" for="treatment">Treatment</label><textarea class="form-control" id="treatment" name="treatment" rows="3"><?= esc($value('treatment')) ?></textarea></div>
            <div class="col-12"><label class="form-label" for="notes">Notes</label><textarea class="form-control" id="notes" name="notes" rows="3"><?= esc($value('notes')) ?></textarea></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Add history entry' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
