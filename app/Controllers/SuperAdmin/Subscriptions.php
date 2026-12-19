<?php

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;
use App\Models\TenantModel;

class Subscriptions extends BaseController
{
    public function index()
    {
        $tenants = (new TenantModel())->orderBy('company_name', 'ASC')->findAll();
        $paymentsByTenant = [];

        if ($tenants !== []) {
            $paymentRows = db_connect()->table('subscription_payments')
                ->select('tenant_id, COUNT(*) AS payment_count, MAX(paid_at) AS last_paid_at')
                ->whereIn('tenant_id', array_column($tenants, 'id'))
                ->groupBy('tenant_id')
                ->get()->getResultArray();
            foreach ($paymentRows as $row) {
                $paymentsByTenant[(int) $row['tenant_id']] = $row;
            }
        }

        return view('superadmin/subscriptions/index', [
            'title' => 'Subscriptions and plans',
            'tenants' => $tenants,
            'paymentsByTenant' => $paymentsByTenant,
            'plans' => config('SubscriptionPlans')->plans,
        ]);
    }

    public function show(int $tenantId)
    {
        $tenant = (new TenantModel())->find($tenantId);
        if (! $tenant) {
            return redirect()->to('/superadmin/subscriptions')->with('error', 'Tenant not found.');
        }

        $payments = db_connect()->table('subscription_payments')
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        return view('superadmin/subscriptions/show', [
            'title' => 'Subscription · ' . $tenant['company_name'],
            'tenant' => $tenant,
            'payments' => $payments,
            'plans' => config('SubscriptionPlans')->plans,
        ]);
    }

    public function update(int $tenantId)
    {
        $model = new TenantModel();
        $tenant = $model->find($tenantId);
        if (! $tenant) {
            return redirect()->to('/superadmin/subscriptions')->with('error', 'Tenant not found.');
        }

        $planKey = (string) $this->request->getPost('plan');
        $status = (string) $this->request->getPost('subscription_status');
        $expiresAt = trim((string) $this->request->getPost('subscription_expires_at'));
        $plans = config('SubscriptionPlans')->plans;
        $errors = [];

        if (! isset($plans[$planKey]) && $planKey !== 'legacy') {
            $errors[] = 'Choose a valid plan.';
        }
        if (! in_array($status, ['trialing', 'active', 'past_due', 'suspended', 'cancelled'], true)) {
            $errors[] = 'Choose a valid subscription status.';
        }
        if ($expiresAt !== '' && (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiresAt) || ! checkdate((int) substr($expiresAt, 5, 2), (int) substr($expiresAt, 8, 2), (int) substr($expiresAt, 0, 4)))) {
            $errors[] = 'Enter a valid paid-through or trial end date.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $model->update($tenantId, [
            'subscription_plan' => $planKey === 'legacy' ? 'Legacy' : $plans[$planKey]['name'],
            'subscription_status' => $status,
            'subscription_expires_at' => $expiresAt !== '' ? $expiresAt : null,
        ]);

        return redirect()->to('/superadmin/tenants/' . $tenantId . '/subscription')
            ->with('success', 'Tenant subscription updated.');
    }
}
