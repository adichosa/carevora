<?= $this->extend('layouts/main') ?>

<?php
$isEdit = ! empty($tenant['id']);
$action = $isEdit
    ? site_url('superadmin/tenants/' . $tenant['id'])
    : site_url('superadmin/tenants');
$errors = session()->getFlashdata('errors') ?? [];
?>

<?= $this->section('content') ?>
    <div class="mb-4">
        <p class="text-uppercase text-primary fw-semibold small mb-1">Tenant management</p>
        <h1 class="h3 page-heading mb-1"><?= esc($title) ?></h1>
        <p class="text-secondary mb-0">Company registration and subscription information.</p>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <form method="post" action="<?= $action ?>">
                <?= csrf_field() ?>

                <h2 class="h5 mb-3">Company information</h2>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="company_name">Company name <span class="text-danger">*</span></label>
                        <input
                            class="form-control"
                            id="company_name"
                            name="company_name"
                            maxlength="150"
                            value="<?= esc(old('company_name', $tenant['company_name'] ?? '')) ?>"
                            required
                        >
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="company_code">Company code <span class="text-danger">*</span></label>
                        <input
                            class="form-control text-uppercase"
                            id="company_code"
                            name="company_code"
                            maxlength="50"
                            value="<?= esc(old('company_code', $tenant['company_code'] ?? '')) ?>"
                            required
                        >
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email address</label>
                        <input
                            class="form-control"
                            id="email"
                            type="email"
                            name="email"
                            maxlength="100"
                            value="<?= esc(old('email', $tenant['email'] ?? '')) ?>"
                        >
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact_number">Contact number</label>
                        <input
                            class="form-control"
                            id="contact_number"
                            name="contact_number"
                            maxlength="30"
                            value="<?= esc(old('contact_number', $tenant['contact_number'] ?? '')) ?>"
                        >
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address">Company address</label>
                        <textarea class="form-control" id="address" name="address" rows="3"><?= esc(old('address', $tenant['address'] ?? '')) ?></textarea>
                    </div>
                </div>

                <?php if ($isEdit): ?>
                    <hr class="my-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="h5 mb-1">Subscription</h2>
                            <p class="text-secondary mb-0">Current plan: <?= esc($tenant['subscription_plan'] ?: 'Legacy') ?> · <?= esc(ucwords(str_replace('_', ' ', $tenant['subscription_status'] ?: 'active'))) ?></p>
                        </div>
                        <a class="btn btn-outline-primary" href="<?= site_url('superadmin/tenants/' . $tenant['id'] . '/subscription') ?>">Manage subscription</a>
                    </div>
                <?php endif ?>

                <hr class="my-4">
                <div class="d-flex justify-content-end gap-2">
                    <a class="btn btn-light" href="<?= site_url('superadmin/tenants') ?>">Cancel</a>
                    <button class="btn btn-primary" type="submit">
                        <i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i>
                        <?= $isEdit ? 'Save changes' : 'Register tenant' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?= $this->endSection() ?>
