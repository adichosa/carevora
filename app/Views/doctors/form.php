<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($doctor['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $doctor[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit doctor profile' : 'Add doctor profile' ?></h1><p class="text-secondary mb-0">A login account is optional. Profiles can represent doctors who do not sign in to Carevora.</p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $doctor['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="doctor_code">Doctor code <span class="text-danger">*</span></label><input class="form-control" id="doctor_code" name="doctor_code" maxlength="50" value="<?= esc($value('doctor_code')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="specialty_id">Specialty</label><?php $selectedSpecialty = (string) $value('specialty_id'); ?><select class="form-select" id="specialty_id" name="specialty_id"><option value="">No specialty selected</option><?php foreach ($specialties as $specialty): ?><option value="<?= esc($specialty['id']) ?>" <?= $selectedSpecialty === (string) $specialty['id'] ? 'selected' : '' ?>><?= esc($specialty['specialty_name']) ?></option><?php endforeach ?></select></div>
            <div class="col-md-4"><label class="form-label" for="first_name">First name <span class="text-danger">*</span></label><input class="form-control" id="first_name" name="first_name" maxlength="100" value="<?= esc($value('first_name')) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="middle_name">Middle name</label><input class="form-control" id="middle_name" name="middle_name" maxlength="100" value="<?= esc($value('middle_name')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="last_name">Last name <span class="text-danger">*</span></label><input class="form-control" id="last_name" name="last_name" maxlength="100" value="<?= esc($value('last_name')) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="suffix">Suffix</label><input class="form-control" id="suffix" name="suffix" maxlength="20" value="<?= esc($value('suffix')) ?>" placeholder="Jr., III"></div>
            <div class="col-md-4"><label class="form-label" for="license_number">License number</label><input class="form-control" id="license_number" name="license_number" maxlength="100" value="<?= esc($value('license_number')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="status">Status</label><?php $status = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
            <div class="col-md-6"><label class="form-label" for="email">Professional email</label><input class="form-control" id="email" type="email" name="email" maxlength="150" value="<?= esc($value('email')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="contact_number">Contact number</label><input class="form-control" id="contact_number" name="contact_number" maxlength="30" value="<?= esc($value('contact_number')) ?>"></div>
            <div class="col-12"><label class="form-label" for="user_id">Linked Carevora user account <span class="text-secondary">(optional)</span></label><?php $selectedUser = (string) $value('user_id'); ?><select class="form-select" id="user_id" name="user_id"><option value="">No login account linked</option><?php foreach ($users as $user): ?><option value="<?= esc($user['id']) ?>" <?= $selectedUser === (string) $user['id'] ? 'selected' : '' ?>><?= esc($user['fullname'] . ' · ' . $user['email']) ?></option><?php endforeach ?></select><div class="form-text">Only accounts belonging to this tenant are listed.</div></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Create doctor profile' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
