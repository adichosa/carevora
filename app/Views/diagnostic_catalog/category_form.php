<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 mb-0"><?= esc($title) ?></h1><a class="btn btn-outline-secondary" href="<?= site_url('superadmin/diagnostic-catalog/categories') ?>">Back to categories</a></div>
<?php if ($message = session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc($message) ?></div><?php endif ?><?php if ($errors = session()->getFlashdata('errors')): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
<?php $value = static fn (string $key, mixed $default = '') => old($key, $category[$key] ?? $default); ?>
<form method="post" action="<?= site_url($category ? 'superadmin/diagnostic-catalog/categories/' . $category['id'] : 'superadmin/diagnostic-catalog/categories') ?>" class="card"><div class="card-body row g-3"><?= csrf_field() ?>
    <div class="col-md-8"><label class="form-label" for="category_name">Category name *</label><input class="form-control" id="category_name" name="category_name" required maxlength="150" value="<?= esc($value('category_name')) ?>"></div>
    <div class="col-md-4"><label class="form-label" for="category_code">Category code *</label><input class="form-control text-uppercase" id="category_code" name="category_code" required maxlength="50" value="<?= esc($value('category_code')) ?>"></div>
    <div class="col-md-4"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="active" <?= $value('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $value('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
    <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3"><?= esc($value('description')) ?></textarea></div>
    <div class="col-12 d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url('superadmin/diagnostic-catalog/categories') ?>">Cancel</a><button class="btn btn-primary">Save category</button></div>
</div></form>
<?= $this->endSection() ?>
