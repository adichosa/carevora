<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($type['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $type[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit appointment type' : 'Add appointment type' ?></h1><p class="text-secondary mb-0"><span class="fw-semibold">Examples:</span> New Consultation, Follow-up, Teleconsultation.</p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $type['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="type_name">Type name <span class="text-danger">*</span></label><input class="form-control" id="type_name" name="type_name" maxlength="100" value="<?= esc($value('type_name')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="default_duration">Default duration in minutes <span class="text-danger">*</span></label><input class="form-control" id="default_duration" type="number" name="default_duration" min="1" step="1" value="<?= esc($value('default_duration', 30)) ?>" required></div>
            <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4"><?= esc($value('description')) ?></textarea></div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><?php $status = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Create appointment type' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
