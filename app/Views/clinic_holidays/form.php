<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($holiday['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $holiday[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit holiday' : 'Add holiday' ?></h1><p class="text-secondary mb-0">Choose all branches to close the whole tenant, or select one branch.</p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $holiday['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="holiday_name">Holiday name <span class="text-danger">*</span></label><input class="form-control" id="holiday_name" name="holiday_name" maxlength="150" value="<?= esc($value('holiday_name')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="holiday_date">Holiday date <span class="text-danger">*</span></label><input class="form-control" id="holiday_date" type="date" name="holiday_date" value="<?= esc($value('holiday_date')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="branch_id">Applies to</label><?php $selectedBranch = (string) $value('branch_id'); ?><select class="form-select" id="branch_id" name="branch_id"><option value="">All branches</option><?php foreach ($branches as $branch): ?><option value="<?= esc($branch['id']) ?>" <?= $selectedBranch === (string) $branch['id'] ? 'selected' : '' ?>><?= esc($branch['branch_name'] . ' (' . $branch['branch_code'] . ')') ?></option><?php endforeach ?></select></div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><?php $status = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
            <div class="col-12"><input type="hidden" name="is_recurring" value="0"><div class="form-check"><input class="form-check-input" type="checkbox" id="is_recurring" name="is_recurring" value="1" <?= (string) $value('is_recurring', 0) === '1' ? 'checked' : '' ?>><label class="form-check-label" for="is_recurring">Repeat this holiday every year</label></div></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Create holiday' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
