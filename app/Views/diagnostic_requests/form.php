<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $editing = ! empty($request['id']); $formItems = old('items'); if (! is_array($formItems)) $formItems = $items ?: []; $field = static fn (array $item, string $name, mixed $default = '') => $item[$name] ?? $default; ?>
<div class="d-flex justify-content-between align-items-start gap-3 mb-4"><div><p class="text-uppercase text-primary fw-semibold small mb-1">Laboratory &amp; diagnostics</p><h1 class="h3 mb-1"><?= esc($editing ? 'Edit draft diagnostic request' : 'New diagnostic request') ?></h1><p class="text-secondary mb-0"><?= esc($encounter['encounter_no']) ?> · <?= esc(trim($encounter['patient_first_name'] . ' ' . $encounter['patient_last_name'])) ?> · Patient #<?= esc($encounter['patient_no']) ?></p></div><a class="btn btn-light" href="<?= site_url($routeBase . '/' . $encounter['id']) ?>">Back to encounter</a></div>
<?php if ($message = session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc($message) ?></div><?php endif ?><?php if ($errors = session()->getFlashdata('errors')): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
<form method="post" action="<?= site_url($editing ? $routeBase . '/' . $encounter['id'] . '/diagnostic-requests/' . $request['id'] : $routeBase . '/' . $encounter['id'] . '/diagnostic-requests') ?>"><?= csrf_field() ?>
<div class="card mb-3"><div class="card-body"><h2 class="h5">Request details</h2><div class="row g-3"><div class="col-md-4"><label class="form-label" for="priority">Request priority</label><select class="form-select" id="priority" name="priority"><?php foreach (['routine' => 'Routine', 'urgent' => 'Urgent', 'stat' => 'STAT'] as $key => $label): ?><option value="<?= $key ?>" <?= old('priority', $request['priority'] ?? 'routine') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></div><div class="col-md-8"><label class="form-label" for="clinical_indication">Clinical indication *</label><input class="form-control" id="clinical_indication" name="clinical_indication" maxlength="65535" required value="<?= esc(old('clinical_indication', $request['clinical_indication'] ?? '')) ?>" placeholder="Reason for the requested tests"></div><div class="col-12"><label class="form-label" for="special_instructions">Special instructions</label><textarea class="form-control" id="special_instructions" name="special_instructions" rows="2"><?= esc(old('special_instructions', $request['special_instructions'] ?? '')) ?></textarea></div></div></div></div>
<div class="card mb-3"><div class="card-body"><h2 class="h5">Select diagnostic tests</h2><label class="form-label" for="test-search">Search active test catalog</label><input class="form-control" id="test-search" type="search" autocomplete="off" placeholder="Search test name, code, category, or specimen"><div id="test-results" class="list-group mt-2"></div><div class="form-text">Select tests to add them. The request stores the selected test name and code as a snapshot.</div></div></div>
<div id="request-items" class="mb-3"><?php foreach ($formItems as $index => $item): ?><section class="card mb-2 request-item"><div class="card-body"><div class="d-flex justify-content-between align-items-start gap-2"><div><h3 class="h6 mb-1"><span class="item-name"><?= esc($field($item, 'test_name_snapshot', 'Selected test')) ?></span></h3><div class="small text-secondary"><span class="item-code"><?= esc($field($item, 'test_code_snapshot')) ?></span></div></div><button class="btn btn-sm btn-outline-danger remove-item" type="button">Remove</button></div><input type="hidden" data-name="diagnostic_test_id" value="<?= esc($field($item, 'diagnostic_test_id')) ?>"><input type="hidden" data-name="test_name_snapshot" value="<?= esc($field($item, 'test_name_snapshot')) ?>"><input type="hidden" data-name="test_code_snapshot" value="<?= esc($field($item, 'test_code_snapshot')) ?>"><div class="row g-2 mt-1"><div class="col-md-3"><label class="form-label">Specimen</label><input class="form-control" data-name="specimen_type" maxlength="100" value="<?= esc($field($item, 'specimen_type')) ?>"></div><div class="col-md-3"><label class="form-label">Priority</label><select class="form-select" data-name="priority"><?php foreach (['routine' => 'Routine', 'urgent' => 'Urgent', 'stat' => 'STAT'] as $key => $label): ?><option value="<?= $key ?>" <?= $field($item, 'priority', 'routine') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></div><div class="col-md-6"><label class="form-label">Collection instructions</label><input class="form-control" data-name="collection_instructions" maxlength="65535" value="<?= esc($field($item, 'collection_instructions')) ?>"></div><div class="col-12"><label class="form-label">Item notes</label><input class="form-control" data-name="notes" maxlength="65535" value="<?= esc($field($item, 'notes')) ?>"></div></div></div></section><?php endforeach ?></div>
<div class="card"><div class="card-body d-flex justify-content-end gap-2"><a class="btn btn-light" href="<?= site_url($routeBase . '/' . $encounter['id']) ?>">Cancel</a><button class="btn btn-primary" type="submit">Save draft</button></div></div>
</form>
<template id="request-item-template"><section class="card mb-2 request-item"><div class="card-body"><div class="d-flex justify-content-between align-items-start gap-2"><div><h3 class="h6 mb-1"><span class="item-name"></span></h3><div class="small text-secondary"><span class="item-code"></span></div></div><button class="btn btn-sm btn-outline-danger remove-item" type="button">Remove</button></div><input type="hidden" data-name="diagnostic_test_id"><input type="hidden" data-name="test_name_snapshot"><input type="hidden" data-name="test_code_snapshot"><div class="row g-2 mt-1"><div class="col-md-3"><label class="form-label">Specimen</label><input class="form-control" data-name="specimen_type" maxlength="100"></div><div class="col-md-3"><label class="form-label">Priority</label><select class="form-select" data-name="priority"><option value="routine">Routine</option><option value="urgent">Urgent</option><option value="stat">STAT</option></select></div><div class="col-md-6"><label class="form-label">Collection instructions</label><input class="form-control" data-name="collection_instructions" maxlength="65535"></div><div class="col-12"><label class="form-label">Item notes</label><input class="form-control" data-name="notes" maxlength="65535"></div></div></div></section></template>
<script>
(() => {
    const list = document.getElementById('request-items');
    const template = document.getElementById('request-item-template');
    const search = document.getElementById('test-search');
    const results = document.getElementById('test-results');
    const endpoint = <?= json_encode(site_url($testSearchUrl)) ?>;
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    const renumber = () => [...list.querySelectorAll('.request-item')].forEach((card, index) => card.querySelectorAll('[data-name]').forEach(input => { input.name = `items[${index}][${input.dataset.name}]`; }));
    const addTest = test => {
        if ([...list.querySelectorAll('[data-name="diagnostic_test_id"]')].some(input => input.value === String(test.id))) return;
        const card = template.content.firstElementChild.cloneNode(true);
        card.querySelector('.item-name').textContent = test.test_name;
        card.querySelector('.item-code').textContent = test.test_code;
        card.querySelector('[data-name="diagnostic_test_id"]').value = test.id;
        card.querySelector('[data-name="test_name_snapshot"]').value = test.test_name;
        card.querySelector('[data-name="test_code_snapshot"]').value = test.test_code;
        card.querySelector('[data-name="specimen_type"]').value = test.specimen_type || '';
        card.querySelector('[data-name="collection_instructions"]').value = test.description || '';
        list.append(card);
        renumber();
    };
    let timer;
    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const query = search.value.trim();
            if (query.length < 2) { results.innerHTML = ''; return; }
            results.innerHTML = '<div class="list-group-item text-secondary">Searching…</div>';
            try {
                const response = await fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {headers: {'Accept': 'application/json'}});
                if (!response.ok) throw new Error('Search failed');
                const tests = await response.json();
                results.innerHTML = tests.map(test => `<button type="button" class="list-group-item list-group-item-action add-test" data-test="${escapeHtml(JSON.stringify(test))}"><strong>${escapeHtml(test.test_name)}</strong> · ${escapeHtml(test.test_code)} <span class="text-secondary">${escapeHtml(test.category_name || test.test_type)}${test.specimen_type ? ' · ' + escapeHtml(test.specimen_type) : ''}</span></button>`).join('') || '<div class="list-group-item text-secondary">No active tests found.</div>';
            } catch { results.innerHTML = '<div class="list-group-item text-danger">Diagnostic catalog search is unavailable.</div>'; }
        }, 250);
    });
    results.addEventListener('click', event => { const button = event.target.closest('.add-test'); if (!button) return; addTest(JSON.parse(button.dataset.test)); });
    list.addEventListener('click', event => { if (event.target.closest('.remove-item')) { event.target.closest('.request-item').remove(); renumber(); } });
    renumber();
})();
</script>
<?= $this->endSection() ?>
