<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($specialty['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $specialty[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Global reference data</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit specialty' : 'Add specialty' ?></h1></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? 'superadmin/specialties/' . $specialty['id'] : 'superadmin/specialties') ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="specialty_name">Specialty name <span class="text-danger">*</span></label><input class="form-control" id="specialty_name" name="specialty_name" maxlength="150" value="<?= esc($value('specialty_name')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="specialty_code">Specialty code <span class="text-danger">*</span></label><input class="form-control text-uppercase" id="specialty_code" name="specialty_code" maxlength="50" value="<?= esc($value('specialty_code')) ?>" required></div>
            <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4"><?= esc($value('description')) ?></textarea></div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><?php $status = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url('superadmin/specialties') ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Create specialty' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
