<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <p class="text-uppercase text-primary fw-semibold small mb-1">Platform</p>
    <h1 class="h3 page-heading mb-1">Subscriptions &amp; plans</h1>
    <p class="text-secondary mb-0">Review plans, tenant subscription status, renewal dates, and payment activity.</p>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($plans as $key => $plan): ?>
        <div class="col-xl-4 col-md-6">
            <section class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <h2 class="h5 mb-1"><?= esc($plan['name']) ?></h2>
                            <p class="small text-secondary mb-3"><?= esc($plan['summary']) ?></p>
                        </div>
                        <span class="badge text-bg-light border"><?= esc(ucfirst($key)) ?></span>
                    </div>
                    <div class="h4 mb-1">₱<?= number_format((int) $plan['monthly']) ?><small class="fs-6 fw-normal text-secondary"> / month</small></div>
                    <div class="small text-secondary mb-3">₱<?= number_format((int) $plan['annual']) ?> yearly</div>
                    <ul class="list-unstyled small mb-0">
                        <?php foreach ($plan['limits'] as $role => $limit): ?>
                            <li class="mb-1"><i class="fa-solid fa-users text-primary me-2" aria-hidden="true"></i><?= esc($role) ?>: <?= (int) $limit ?></li>
                        <?php endforeach ?>
                        <?php foreach ($plan['features'] as $feature): ?>
                            <li class="mb-1"><i class="fa-solid fa-check text-success me-2" aria-hidden="true"></i><?= esc($feature) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            </section>
        </div>
    <?php endforeach ?>
</div>

<div class="card">
    <div class="card-header bg-white"><h2 class="h5 mb-0">Tenant subscriptions</h2></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Tenant</th><th>Plan</th><th>Subscription</th><th>Paid through</th><th>Payments</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tenants as $tenant): ?>
                <?php
                $status = $tenant['subscription_status'] ?: 'active';
                $badge = match ($status) {
                    'active' => 'success', 'trialing' => 'info', 'past_due' => 'warning', 'suspended', 'cancelled' => 'danger', default => 'secondary',
                };
                $paymentSummary = $paymentsByTenant[(int) $tenant['id']] ?? null;
                ?>
                <tr>
                    <td><div class="fw-semibold"><?= esc($tenant['company_name']) ?></div><small class="text-secondary"><?= esc($tenant['company_code']) ?></small></td>
                    <td><?= esc($tenant['subscription_plan'] ?: 'Legacy') ?></td>
                    <td><span class="badge text-bg-<?= $badge ?>"><?= esc(ucwords(str_replace('_', ' ', $status))) ?></span></td>
                    <td><?= esc($tenant['subscription_expires_at'] ?: 'No end date') ?></td>
                    <td><?= (int) ($paymentSummary['payment_count'] ?? 0) ?> <small class="text-secondary"><?= ! empty($paymentSummary['last_paid_at']) ? '· last paid ' . esc($paymentSummary['last_paid_at']) : '' ?></small></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('superadmin/tenants/' . $tenant['id'] . '/subscription') ?>">Manage</a></td>
                </tr>
            <?php endforeach ?>
            <?php if ($tenants === []): ?><tr><td colspan="6" class="text-center text-secondary py-5">No tenants found.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
