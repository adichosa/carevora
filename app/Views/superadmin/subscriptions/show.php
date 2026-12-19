<?= $this->extend('layouts/main') ?>

<?php
$errors = session()->getFlashdata('errors') ?? [];
$currentPlan = strtolower((string) ($tenant['subscription_plan'] ?? 'legacy'));
if (! isset($plans[$currentPlan])) {
    foreach ($plans as $planKey => $plan) {
        if (strcasecmp($plan['name'], (string) ($tenant['subscription_plan'] ?? '')) === 0) {
            $currentPlan = $planKey;
            break;
        }
    }
}
if (! isset($plans[$currentPlan])) $currentPlan = 'legacy';
?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <p class="text-uppercase text-primary fw-semibold small mb-1"><a href="<?= site_url('superadmin/subscriptions') ?>">Subscriptions &amp; plans</a></p>
        <h1 class="h3 page-heading mb-1"><?= esc($tenant['company_name']) ?></h1>
        <p class="text-secondary mb-0">Tenant #<?= (int) $tenant['id'] ?> · <?= esc($tenant['company_code']) ?></p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= site_url('superadmin/tenants') ?>">Tenant management</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div>
<?php endif ?>

<div class="row g-4">
    <div class="col-xl-5">
        <section class="card h-100">
            <div class="card-header bg-white"><h2 class="h5 mb-0">Manage subscription</h2></div>
            <div class="card-body">
                <form method="post" action="<?= site_url('superadmin/tenants/' . $tenant['id'] . '/subscription') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="plan">Plan</label>
                        <select class="form-select" id="plan" name="plan" required>
                            <option value="legacy" <?= old('plan', $currentPlan) === 'legacy' ? 'selected' : '' ?>>Legacy / custom</option>
                            <?php foreach ($plans as $key => $plan): ?>
                                <option value="<?= esc($key) ?>" <?= old('plan', $currentPlan) === $key ? 'selected' : '' ?>><?= esc($plan['name']) ?> · ₱<?= number_format((int) $plan['monthly']) ?>/month</option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="subscription_status">Subscription status</label>
                        <?php $status = old('subscription_status', $tenant['subscription_status'] ?: 'active'); ?>
                        <select class="form-select" id="subscription_status" name="subscription_status" required>
                            <?php foreach (['trialing' => 'Trialing', 'active' => 'Active', 'past_due' => 'Past due', 'suspended' => 'Suspended', 'cancelled' => 'Cancelled'] as $value => $label): ?>
                                <option value="<?= esc($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="subscription_expires_at">Paid through / trial ends</label>
                        <input class="form-control" id="subscription_expires_at" type="date" name="subscription_expires_at" value="<?= esc(old('subscription_expires_at', $tenant['subscription_expires_at'] ?? '')) ?>">
                        <div class="form-text">Leave blank for a subscription without a scheduled end date.</div>
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i>Save subscription</button>
                </form>
            </div>
        </section>
    </div>

    <div class="col-xl-7">
        <section class="card h-100">
            <div class="card-header bg-white"><h2 class="h5 mb-0">Payment history</h2></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Reference</th><th>Plan</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <?php $paymentStatus = $payment['status'] ?? 'pending'; ?>
                        <tr>
                            <td><?= esc($payment['paid_at'] ?: $payment['created_at'] ?: '—') ?></td>
                            <td><span class="font-monospace small"><?= esc($payment['reference']) ?></span></td>
                            <td><?= esc($plans[$payment['plan_key']]['name'] ?? ucfirst($payment['plan_key'])) ?></td>
                            <td><?= esc(ucfirst($payment['provider'])) ?></td>
                            <td><?= esc($payment['currency']) ?> <?= number_format(((int) $payment['amount_cents']) / 100, 2) ?></td>
                            <td><span class="badge text-bg-<?= $paymentStatus === 'paid' ? 'success' : ($paymentStatus === 'failed' ? 'danger' : 'secondary') ?>"><?= esc(ucfirst($paymentStatus)) ?></span></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($payments === []): ?><tr><td colspan="6" class="text-center text-secondary py-5">No payment records for this tenant.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
