<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($contact['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $contact[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Patient contacts</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit contact' : 'Add contact' ?></h1><p class="text-secondary mb-0">For <?= esc(trim($patient['first_name'] . ' ' . $patient['last_name'])) ?> · <?= esc($patient['patient_no']) ?></p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $contact['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="full_name">Full name <span class="text-danger">*</span></label><input class="form-control" id="full_name" name="full_name" maxlength="150" value="<?= esc($value('full_name')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="relationship">Relationship <span class="text-danger">*</span></label><?php $selectedRelationship = $value('relationship'); ?><select class="form-select" id="relationship" name="relationship" required><option value="">Choose relationship</option><?php foreach ($relationships as $relationship): ?><option value="<?= esc($relationship) ?>" <?= $selectedRelationship === $relationship ? 'selected' : '' ?>><?= esc($relationship) ?></option><?php endforeach ?></select></div>
            <div class="col-md-6"><label class="form-label" for="contact_number">Contact number <span class="text-danger">*</span></label><input class="form-control" id="contact_number" name="contact_number" maxlength="30" value="<?= esc($value('contact_number')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="alternate_number">Alternate number</label><input class="form-control" id="alternate_number" name="alternate_number" maxlength="30" value="<?= esc($value('alternate_number')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" id="email" type="email" name="email" maxlength="150" value="<?= esc($value('email')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><?php $status = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
            <div class="col-12"><label class="form-label" for="address">Address</label><textarea class="form-control" id="address" name="address" rows="3"><?= esc($value('address')) ?></textarea></div>
            <?php foreach (['is_primary' => 'Primary contact', 'is_emergency' => 'Emergency contact', 'is_guardian' => 'Guardian'] as $field => $label): ?>
                <div class="col-md-4"><input type="hidden" name="<?= esc($field) ?>" value="0"><div class="form-check"><input class="form-check-input" type="checkbox" id="<?= esc($field) ?>" name="<?= esc($field) ?>" value="1" <?= (string) $value($field, 0) === '1' ? 'checked' : '' ?>><label class="form-check-label" for="<?= esc($field) ?>"><?= esc($label) ?></label></div></div>
            <?php endforeach ?>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Add contact' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
