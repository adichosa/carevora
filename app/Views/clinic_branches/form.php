<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($branch['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $branch[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit branch' : 'Add branch' ?></h1><p class="text-secondary mb-0">Tenant: <strong><?= esc($tenant['company_name']) ?></strong></p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $branch['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
        <?php
        $fields = [
            ['branch_name', 'Branch name', 'text', 150, true], ['branch_code', 'Branch code', 'text', 50, true],
            ['email', 'Branch email', 'email', 150, false], ['phone', 'Contact number', 'tel', 30, false],
            ['address', 'Physical address', 'textarea', null, false], ['city', 'City', 'text', 100, false],
            ['province', 'Province', 'text', 100, false], ['postal_code', 'Postal code', 'text', 20, false],
            ['timezone', 'Timezone', 'text', 60, true],
        ];
        foreach ($fields as [$key, $label, $type, $max, $required]):
            $default = $key === 'timezone' ? 'Asia/Manila' : '';
            $current = $value($key, $default);
        ?>
            <div class="<?= $key === 'address' ? 'col-12' : 'col-md-6' ?>">
                <label class="form-label" for="<?= esc($key) ?>"><?= esc($label) ?><?= $required ? ' <span class="text-danger">*</span>' : '' ?></label>
                <?php if ($type === 'textarea'): ?><textarea class="form-control" id="<?= esc($key) ?>" name="<?= esc($key) ?>" rows="3"><?= esc($current) ?></textarea>
                <?php else: ?><input class="form-control" id="<?= esc($key) ?>" type="<?= esc($type) ?>" name="<?= esc($key) ?>" value="<?= esc($current) ?>" <?= $max ? 'maxlength="' . esc($max) . '"' : '' ?> <?= $required ? 'required' : '' ?>><?php endif ?>
            </div>
        <?php endforeach ?>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><?php $status = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
            <div class="col-md-6 d-flex align-items-end"><div class="form-check mb-2"><input type="hidden" name="is_main" value="0"><input class="form-check-input" type="checkbox" id="is_main" name="is_main" value="1" <?= (string) $value('is_main', 0) === '1' ? 'checked' : '' ?>><label class="form-check-label" for="is_main">Main branch</label></div></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Create branch' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
