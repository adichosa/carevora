<?= $this->extend('layouts/main') ?>
<?php
$isEdit = ! empty($document['id']);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $key, mixed $default = '') => old($key, $document[$key] ?? $default);
?>
<?= $this->section('content') ?>
    <div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Patient documents</p><h1 class="h3 page-heading mb-1"><?= $isEdit ? 'Edit document' : 'Upload document' ?></h1><p class="text-secondary mb-0"><?= esc(trim($patient['first_name'] . ' ' . $patient['last_name'])) ?> · <?= esc($patient['patient_no']) ?></p></div>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card shadow-sm"><div class="card-body p-4"><form method="post" enctype="multipart/form-data" action="<?= site_url($isEdit ? $routeBase . '/' . $document['id'] : $routeBase) ?>">
        <?= csrf_field() ?><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="document_title">Document title <span class="text-danger">*</span></label><input class="form-control" id="document_title" name="document_title" maxlength="200" value="<?= esc($value('document_title')) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="document_type">Document type</label><?php $typeValue = $value('document_type', 'other'); ?><select class="form-select" id="document_type" name="document_type" required><?php foreach ($types as $key => $label): ?><option value="<?= esc($key) ?>" <?= $typeValue === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
            <div class="col-12"><label class="form-label" for="document_files"><?= $isEdit ? 'Replace file (optional)' : 'Document files' ?><?= $isEdit ? '' : ' *' ?></label>
                <div id="document-dropzone" class="border border-2 rounded-3 p-4 text-center bg-light" style="border-style:dashed!important;cursor:pointer" role="button" tabindex="0" aria-describedby="document-help">
                    <i class="fa-solid fa-cloud-arrow-up text-primary fs-3 mb-2" aria-hidden="true"></i><div class="fw-semibold">Drop files here or <span class="text-primary text-decoration-underline">browse</span></div><div id="document-file-list" class="small text-secondary mt-2" aria-live="polite">No files selected</div>
                    <input class="visually-hidden" id="document_files" type="file" name="<?= $isEdit ? 'document_file' : 'document_files[]' ?>" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" <?= $isEdit ? '' : 'required' ?> <?= $isEdit ? '' : 'multiple' ?> aria-label="Choose document files">
                </div>
                <div id="document-help" class="form-text">PDF, JPG, PNG, DOC, and DOCX files up to 10 MB each. <?= $isEdit ? 'Choose one replacement file or leave empty to keep the current file.' : 'Details above will be applied to each uploaded file.' ?></div><?php if ($isEdit): ?><div class="small mt-1">Current file: <?= esc($document['original_filename']) ?></div><?php endif ?></div>
            <div class="col-md-6"><label class="form-label" for="document_date">Document date</label><input class="form-control" id="document_date" type="date" name="document_date" value="<?= esc($value('document_date')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="expiry_date">Expiry date</label><input class="form-control" id="expiry_date" type="date" name="expiry_date" value="<?= esc($value('expiry_date')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="visibility">Visibility</label><?php $visibilityValue = $value('visibility', 'clinical'); ?><select class="form-select" id="visibility" name="visibility" required><?php foreach ($visibilities as $visibility): ?><option value="<?= esc($visibility) ?>" <?= $visibilityValue === $visibility ? 'selected' : '' ?>><?= esc(ucfirst($visibility)) ?></option><?php endforeach ?></select></div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><?php $statusValue = $value('status', 'active'); ?><select class="form-select" id="status" name="status" required><?php foreach ($statuses as $status): ?><option value="<?= esc($status) ?>" <?= $statusValue === $status ? 'selected' : '' ?>><?= esc(ucfirst($status)) ?></option><?php endforeach ?></select></div>
            <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4"><?= esc($value('description')) ?></textarea></div>
        </div><hr class="my-4"><div class="d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= $isEdit ? 'Save changes' : 'Upload document' ?></button></div>
    </form></div></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(() => {
    const zone = document.getElementById('document-dropzone');
    const input = document.getElementById('document_files');
    const list = document.getElementById('document-file-list');
    if (!zone || !input || !list) return;
    const update = () => {
        const files = Array.from(input.files || []);
        list.textContent = files.length ? files.map(file => `${file.name} (${(file.size / 1048576).toFixed(2)} MB)`).join(' · ') : 'No files selected';
    };
    zone.addEventListener('click', event => { if (event.target !== input) input.click(); });
    zone.addEventListener('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); input.click(); } });
    input.addEventListener('change', update);
    ['dragenter', 'dragover'].forEach(type => zone.addEventListener(type, event => { event.preventDefault(); zone.classList.add('border-primary'); }));
    ['dragleave', 'drop'].forEach(type => zone.addEventListener(type, event => { event.preventDefault(); zone.classList.remove('border-primary'); }));
    zone.addEventListener('drop', event => {
        const files = Array.from(event.dataTransfer.files || []);
        if (!files.length) return;
        const transfer = new DataTransfer();
        (input.multiple ? files : files.slice(0, 1)).forEach(file => transfer.items.add(file));
        input.files = transfer.files;
        update();
    });
})();
</script>
<?= $this->endSection() ?>
