<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($schedule['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $schedule[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit clinic schedule' : 'Add clinic schedule' ?></h1><p class="text-secondary mb-0">Day numbers: Sunday 0 through Saturday 6.</p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <?php if (! $branches): ?><div class="alert alert-warning">Create a clinic branch before adding its schedule.</div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" action="<?= site_url($isEdit ? $routeBase . '/' . $schedule['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="branch_id">Branch <span class="text-danger">*</span></label><?php $selectedBranch = (string) $value('branch_id'); ?><select class="form-select" id="branch_id" name="branch_id" required <?= ! $branches ? 'disabled' : '' ?>><option value="">Choose a branch</option><?php foreach ($branches as $branch): ?><option value="<?= esc($branch['id']) ?>" <?= $selectedBranch === (string) $branch['id'] ? 'selected' : '' ?>><?= esc($branch['branch_name'] . ' (' . $branch['branch_code'] . ')') ?></option><?php endforeach ?></select></div>
            <div class="col-md-6"><label class="form-label" for="day_of_week">Day of week <span class="text-danger">*</span></label><?php $selectedDay = (string) $value('day_of_week', 0); ?><select class="form-select" id="day_of_week" name="day_of_week" required><?php foreach ($days as $dayNumber => $dayName): ?><option value="<?= $dayNumber ?>" <?= $selectedDay === (string) $dayNumber ? 'selected' : '' ?>><?= $dayNumber ?> — <?= esc($dayName) ?></option><?php endforeach ?></select></div>
            <?php $isClosed = (string) $value('is_closed', 0) === '1'; ?>
            <div class="col-md-6"><label class="form-label" for="opening_time">Opening time</label><input class="form-control" id="opening_time" type="time" name="opening_time" value="<?= esc(substr((string) $value('opening_time'), 0, 5)) ?>" <?= $isClosed ? 'disabled' : '' ?>></div>
            <div class="col-md-6"><label class="form-label" for="closing_time">Closing time</label><input class="form-control" id="closing_time" type="time" name="closing_time" value="<?= esc(substr((string) $value('closing_time'), 0, 5)) ?>" <?= $isClosed ? 'disabled' : '' ?>></div>
            <div class="col-12"><input type="hidden" name="is_closed" value="0"><div class="form-check"><input class="form-check-input" type="checkbox" id="is_closed" name="is_closed" value="1" <?= $isClosed ? 'checked' : '' ?>><label class="form-check-label" for="is_closed">Branch is closed this day</label></div></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit" <?= ! $branches ? 'disabled' : '' ?>><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Create schedule' ?></button></div>
    </form></div></div>
    <script>
        const closedInput = document.getElementById('is_closed');
        const openingInput = document.getElementById('opening_time');
        const closingInput = document.getElementById('closing_time');
        closedInput.addEventListener('change', () => {
            openingInput.disabled = closedInput.checked;
            closingInput.disabled = closedInput.checked;
            if (closedInput.checked) { openingInput.value = ''; closingInput.value = ''; }
        });
    </script>
<?= $this->endSection() ?>
