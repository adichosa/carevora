<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($service['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $service[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit service' : 'Add service' ?></h1><p class="text-secondary mb-0">Examples: General Consultation, Follow-up Consultation, Medical Certificate.</p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $service['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="service_name">Service name <span class="text-danger">*</span></label><input class="form-control" id="service_name" name="service_name" maxlength="150" value="<?= esc($value('service_name')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="service_code">Service code <span class="text-danger">*</span></label><input class="form-control" id="service_code" name="service_code" maxlength="50" value="<?= esc($value('service_code')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="default_fee">Default fee <span class="text-danger">*</span></label><input class="form-control" id="default_fee" type="number" name="default_fee" min="0" max="9999999999.99" step="0.01" value="<?= esc($value('default_fee', '0.00')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="duration_minutes">Duration in minutes <span class="text-danger">*</span></label><input class="form-control" id="duration_minutes" type="number" name="duration_minutes" min="1" step="1" value="<?= esc($value('duration_minutes', 30)) ?>" required></div>
            <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4"><?= esc($value('description')) ?></textarea></div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><?php $status = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Create service' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
