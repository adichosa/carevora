<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class SubscriptionPlans extends BaseConfig
{
    public int $trialDays = 14;

    public array $plans = [
        'starter' => [
            'name' => 'Starter',
            'monthly' => 699,
            'annual' => 6990,
            'summary' => 'For small teams moving day-to-day work into one workspace.',
            'limits' => ['Admins' => 1, 'Editors' => 3, 'Viewers' => 5],
            'features' => ['Project and cost tracking', 'Purchasing and stock workflows', 'Standard reports'],
        ],
        'growth' => [
            'name' => 'Growth',
            'monthly' => 1599,
            'annual' => 15990,
            'summary' => 'For teams coordinating several active projects and office workflows.',
            'limits' => ['Admins' => 1, 'Editors' => 5, 'Viewers' => 8],
            'features' => ['Everything in Starter', 'Tenant-branded reports', 'Expanded dashboard analytics'],
        ],
        'business' => [
            'name' => 'Business',
            'monthly' => 2999,
            'annual' => 29990,
            'summary' => 'For established organizations that need additional rollout and support.',
            'limits' => ['Admins' => 1, 'Editors' => 7, 'Viewers' => 15],
            'features' => ['Everything in Growth', 'Priority support', 'Guided onboarding'],
        ],
    ];
}
