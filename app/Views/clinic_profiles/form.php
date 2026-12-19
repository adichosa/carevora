<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($profile['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $profile[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4">
        <p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p>
        <h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit clinic profile' : 'Add clinic profile' ?></h1>
        <p class="text-secondary mb-0">Tenant: <strong><?= esc($tenant['company_name']) ?></strong></p>
    </div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4">
        <form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $profile['id'] : $routeBase) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <?php
                $fields = [
                    ['clinic_name', 'Clinic name', 'text', true, 200], ['clinic_code', 'Clinic code', 'text', true, 50],
                    ['email', 'Contact email', 'email', false, 150], ['phone', 'Contact number', 'tel', false, 30],
                    ['website', 'Website', 'url', false, 255], ['address', 'Main address', 'textarea', false, null],
                    ['city', 'City', 'text', false, 100], ['province', 'Province', 'text', false, 100],
                    ['postal_code', 'Postal code', 'text', false, 20], ['country_code', 'Country code', 'text', true, 2],
                    ['logo', 'Logo path', 'text', false, 255], ['timezone', 'Timezone', 'text', true, 60],
                ];
                foreach ($fields as [$key, $label, $type, $required, $max]):
                    $default = match ($key) { 'country_code' => 'PH', 'timezone' => 'Asia/Manila', default => '' };
                    $current = $value($key, $default);
                    $wide = $key === 'address' ? 'col-12' : 'col-md-6';
                ?>
                    <div class="<?= $wide ?>">
                        <label class="form-label" for="<?= esc($key) ?>"><?= esc($label) ?><?= $required ? ' <span class="text-danger">*</span>' : '' ?></label>
                        <?php if ($type === 'textarea'): ?>
                            <textarea class="form-control" id="<?= esc($key) ?>" name="<?= esc($key) ?>" rows="3" <?= $required ? 'required' : '' ?>><?= esc($current) ?></textarea>
                        <?php else: ?>
                            <input class="form-control" id="<?= esc($key) ?>" type="<?= esc($type) ?>" name="<?= esc($key) ?>" value="<?= esc($current) ?>" <?= $max ? 'maxlength="' . esc($max) . '"' : '' ?> <?= $required ? 'required' : '' ?>>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
                <div class="col-md-6">
                    <label class="form-label" for="status">Status</label>
                    <?php $status = $value('status', 'active'); ?>
                    <select class="form-select" id="status" name="status" required><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select>
                </div>
            </div>
            <hr class="my-4"><div class="d-flex justify-content-end gap-2">
                <a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a>
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Create clinic profile' ?></button>
            </div>
        </form>
    </div></div>
<?= $this->endSection() ?>
