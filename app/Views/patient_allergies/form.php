<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($allergy['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $allergy[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-danger fw-semibold small mb-1">Patient allergies</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit allergy' : 'Add allergy' ?></h1><p class="text-secondary mb-0"><?= esc(trim($patient['first_name'] . ' ' . $patient['last_name'])) ?> · <?= esc($patient['patient_no']) ?></p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $allergy['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="allergen">Allergen <span class="text-danger">*</span></label><input class="form-control" id="allergen" name="allergen" maxlength="200" value="<?= esc($value('allergen')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="allergy_type">Allergy type</label><?php $selectedType = $value('allergy_type', 'other'); ?><select class="form-select" id="allergy_type" name="allergy_type" required><?php foreach ($types as $key => $label): ?><option value="<?= esc($key) ?>" <?= $selectedType === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
            <div class="col-md-4"><label class="form-label" for="severity">Severity</label><?php $selectedSeverity = $value('severity', 'unknown'); ?><select class="form-select" id="severity" name="severity" required><?php foreach ($severities as $severity): ?><option value="<?= esc($severity) ?>" <?= $selectedSeverity === $severity ? 'selected' : '' ?>><?= esc(str_replace('_', ' ', ucfirst($severity))) ?></option><?php endforeach ?></select></div>
            <div class="col-md-4"><label class="form-label" for="onset_date">Onset date</label><input class="form-control" id="onset_date" type="date" name="onset_date" value="<?= esc($value('onset_date')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="status">Status</label><?php $selectedStatus = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><?php foreach ($statuses as $status): ?><option value="<?= esc($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>><?= esc(ucfirst($status)) ?></option><?php endforeach ?></select></div>
            <div class="col-12"><label class="form-label" for="reaction">Reaction</label><textarea class="form-control" id="reaction" name="reaction" rows="3"><?= esc($value('reaction')) ?></textarea></div>
            <div class="col-12"><label class="form-label" for="treatment">Treatment</label><textarea class="form-control" id="treatment" name="treatment" rows="3"><?= esc($value('treatment')) ?></textarea></div>
            <div class="col-12"><label class="form-label" for="notes">Notes</label><textarea class="form-control" id="notes" name="notes" rows="3"><?= esc($value('notes')) ?></textarea></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Add allergy' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
