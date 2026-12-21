<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="mb-4"><p class="text-uppercase text-primary fw-semibold small mb-1">Access management</p><h1 class="h3 page-heading mb-1">Patient portal accounts</h1><p class="text-secondary mb-0">Review email verification and link each account to the correct patient record within this clinic.</p></div>
<?php if ($success = session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc($success) ?></div><?php endif ?>
<?php if ($error = session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif ?>
<div class="card"><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Patient account</th><th>Email status</th><th>Account</th><th>Patient record link</th><th>Registered</th><th></th></tr></thead><tbody>
<?php foreach ($accounts as $account): ?><tr>
    <td><strong><?= esc($account['first_name'] . ' ' . $account['last_name']) ?></strong><br><span class="text-secondary small"><?= esc($account['email']) ?></span></td>
    <td><span class="badge text-bg-<?= $account['email_verified_at'] ? 'success' : 'warning' ?>"><?= $account['email_verified_at'] ? 'Verified' : 'Unverified' ?></span></td>
    <td><?= esc(ucfirst($account['account_status'])) ?></td>
    <td><span class="badge text-bg-<?= $account['patient_link_status'] === 'verified' ? 'success' : ($account['patient_link_status'] === 'rejected' ? 'danger' : 'secondary') ?>"><?= esc(ucfirst($account['patient_link_status'])) ?></span></td>
    <td><?= esc($account['created_at'] ?? '—') ?></td>
    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $account['id']) ?>">Review</a></td>
</tr><?php endforeach ?>
<?php if (! $accounts): ?><tr><td colspan="6" class="py-5 text-center text-secondary">No patient portal accounts have registered for this clinic.</td></tr><?php endif ?>
</tbody></table></div></div></div>
<?= $this->endSection() ?>
