<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($patient['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $patient[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Patient records</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit patient' : 'Register patient' ?></h1><p class="text-secondary mb-0"><?php if ($isEdit): ?>Patient number: <strong><?= esc($patient['patient_no']) ?></strong><?php else: ?>A patient number will be generated automatically for this tenant.<?php endif ?></p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" enctype="multipart/form-data" action="<?= site_url($isEdit ? $routeBase . '/' . $patient['id'] : $routeBase) ?>">
        <?= csrf_field() ?><h2 class="h5 mb-3">Personal information</h2><div class="row g-3">
            <div class="col-12"><label class="form-label" for="profile_photo">Profile photo</label><div class="d-flex align-items-center gap-3 flex-wrap"><div class="border rounded-circle overflow-hidden bg-light d-flex align-items-center justify-content-center" style="width:88px;height:88px"><img id="profile_photo_preview" src="<?= $isEdit && ! empty($patient['profile_photo_path']) ? esc(site_url($routeBase . '/' . $patient['id'] . '/photo')) : '' ?>" alt="Patient profile photo preview" class="w-100 h-100 <?= $isEdit && ! empty($patient['profile_photo_path']) ? '' : 'd-none' ?>" style="object-fit:cover"><i id="profile_photo_placeholder" class="fa-regular fa-user text-secondary <?= $isEdit && ! empty($patient['profile_photo_path']) ? 'd-none' : '' ?>" aria-hidden="true" style="font-size:2rem"></i></div><div class="flex-grow-1"><input class="form-control" id="profile_photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG, or WebP; maximum 5 MB. Choose a file to preview it.</div></div></div></div>
            <div class="col-md-4"><label class="form-label" for="first_name">First name <span class="text-danger">*</span></label><input class="form-control" id="first_name" name="first_name" maxlength="100" value="<?= esc($value('first_name')) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="middle_name">Middle name</label><input class="form-control" id="middle_name" name="middle_name" maxlength="100" value="<?= esc($value('middle_name')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="last_name">Last name <span class="text-danger">*</span></label><input class="form-control" id="last_name" name="last_name" maxlength="100" value="<?= esc($value('last_name')) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="suffix">Suffix</label><input class="form-control" id="suffix" name="suffix" maxlength="20" value="<?= esc($value('suffix')) ?>" placeholder="Jr., III"></div>
            <div class="col-md-4"><label class="form-label" for="birth_date">Date of birth</label><input class="form-control" id="birth_date" type="date" name="birth_date" value="<?= esc($value('birth_date')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="sex">Sex</label><input class="form-control" id="sex" name="sex" maxlength="20" value="<?= esc($value('sex')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="civil_status">Civil status</label><input class="form-control" id="civil_status" name="civil_status" maxlength="30" value="<?= esc($value('civil_status')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="nationality">Nationality</label><input class="form-control" id="nationality" name="nationality" maxlength="100" value="<?= esc($value('nationality')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="blood_type">Blood type</label><input class="form-control" id="blood_type" name="blood_type" maxlength="10" value="<?= esc($value('blood_type')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="contact_number">Contact number</label><input class="form-control" id="contact_number" name="contact_number" maxlength="30" value="<?= esc($value('contact_number')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" id="email" type="email" name="email" maxlength="150" value="<?= esc($value('email')) ?>"></div>
        </div><hr class="my-4"><h2 class="h5 mb-3">Address</h2><div class="row g-3">
            <div class="col-12"><label class="form-label" for="address">Address</label><textarea class="form-control" id="address" name="address" rows="3"><?= esc($value('address')) ?></textarea></div>
            <div class="col-md-6"><label class="form-label" for="barangay">Barangay</label><input class="form-control" id="barangay" name="barangay" maxlength="100" value="<?= esc($value('barangay')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="city">City</label><input class="form-control" id="city" name="city" maxlength="100" value="<?= esc($value('city')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="province">Province</label><input class="form-control" id="province" name="province" maxlength="100" value="<?= esc($value('province')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="postal_code">Postal code</label><input class="form-control" id="postal_code" name="postal_code" maxlength="20" value="<?= esc($value('postal_code')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><?php $status = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Register patient' ?></button></div>
    </form></div></div>
    <script>
        document.getElementById('profile_photo')?.addEventListener('change', function () {
            const file = this.files?.[0];
            if (!file) return;
            const preview = document.getElementById('profile_photo_preview');
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('d-none');
            document.getElementById('profile_photo_placeholder')?.classList.add('d-none');
        });
    </script>
<?= $this->endSection() ?>
