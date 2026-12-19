<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($consent['id']);
$errors = session()->getFlashdata('errors') ?? [];
$dateInput = static function (string $key, string $default = '') use ($consent): string {
    $value = old($key, $consent[$key] ?? $default);
    if ($value !== '' && str_contains((string) $value, ' ')) return str_replace(' ', 'T', substr((string) $value, 0, 16));
    return (string) $value;
};
$value = static fn (string $key, mixed $default = '') => old($key, $consent[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Patient consents</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit consent' : 'Record consent' ?></h1><p class="text-secondary mb-0"><?= esc(trim($patient['first_name'] . ' ' . $patient['last_name'])) ?> · <?= esc($patient['patient_no']) ?></p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <?php if ($isEdit && $consent['consent_status'] === 'revoked'): ?><div class="alert alert-warning" role="status">This consent was revoked on <?= esc($consent['revoked_at'] ?? 'a previous date') ?>. Revoked records cannot be reactivated.</div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $consent['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="consent_title">Consent title <span class="text-danger">*</span></label><input class="form-control" id="consent_title" name="consent_title" maxlength="200" value="<?= esc($value('consent_title')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="consent_type">Consent type</label><?php $selectedType = $value('consent_type', 'other'); ?><select class="form-select" id="consent_type" name="consent_type" required><?php foreach ($types as $key => $label): ?><option value="<?= esc($key) ?>" <?= $selectedType === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
            <div class="col-md-4"><label class="form-label" for="consent_status">Status</label><?php $selectedStatus = $value('consent_status', 'granted'); ?><select class="form-select" id="consent_status" name="consent_status" required <?= $isEdit && $consent['consent_status'] === 'revoked' ? 'disabled' : '' ?>><?php foreach ($statuses as $status): ?><option value="<?= esc($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>><?= esc(ucfirst($status)) ?></option><?php endforeach ?></select><?php if ($isEdit && $consent['consent_status'] === 'revoked'): ?><input type="hidden" name="consent_status" value="revoked"><?php endif ?></div>
            <div class="col-md-4"><label class="form-label" for="consent_method">Consent method</label><?php $selectedMethod = $value('consent_method', 'written'); ?><select class="form-select" id="consent_method" name="consent_method" required><?php foreach ($methods as $method): ?><option value="<?= esc($method) ?>" <?= $selectedMethod === $method ? 'selected' : '' ?>><?= esc(ucfirst($method)) ?></option><?php endforeach ?></select></div>
            <div class="col-md-4"><label class="form-label" for="consent_version">Version</label><input class="form-control" id="consent_version" name="consent_version" maxlength="50" value="<?= esc($value('consent_version')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="consent_date">Consent date and time <span class="text-danger">*</span></label><input class="form-control" id="consent_date" type="datetime-local" name="consent_date" value="<?= esc($dateInput('consent_date', date('Y-m-d\TH:i'))) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="expiry_date">Expiry date and time</label><input class="form-control" id="expiry_date" type="datetime-local" name="expiry_date" value="<?= esc($dateInput('expiry_date')) ?>"></div>
            <div class="col-12"><label class="form-label" for="consent_description">Description</label><textarea class="form-control" id="consent_description" name="consent_description" rows="3"><?= esc($value('consent_description')) ?></textarea></div>
            <div class="col-md-6"><label class="form-label" for="representative_name">Representative name</label><input class="form-control" id="representative_name" name="representative_name" maxlength="150" value="<?= esc($value('representative_name')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="representative_relationship">Representative relationship</label><input class="form-control" id="representative_relationship" name="representative_relationship" maxlength="100" value="<?= esc($value('representative_relationship')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="witness_name">Witness name</label><input class="form-control" id="witness_name" name="witness_name" maxlength="150" value="<?= esc($value('witness_name')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="document_id">Related document</label><select class="form-select" id="document_id" name="document_id"><option value="">None</option><?php foreach ($documents as $document): ?><option value="<?= esc($document['id']) ?>" <?= (string) $value('document_id') === (string) $document['id'] ? 'selected' : '' ?>><?= esc($document['document_title']) ?> · <?= esc($document['original_filename']) ?></option><?php endforeach ?></select></div>
            <div class="col-12"><label class="form-label" for="notes">Notes</label><textarea class="form-control" id="notes" name="notes" rows="3"><?= esc($value('notes')) ?></textarea></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Record consent' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
