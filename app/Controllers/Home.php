<?php

namespace App\Controllers;

use App\Libraries\PageAccess;

class Home extends BaseController
{
    use TenantContextTrait;

    public function index()
    {
        if (session()->get('role') === 'superadmin') {
            if ($this->currentTenantId() <= 0) {
                return redirect()->to('/superadmin');
            }
        }

        $tenantId = $this->currentTenantId();
        $tenant = $this->currentTenant();
        if (! $tenant) {
            return $this->invalidTenantResponse();
        }

        $database = db_connect();
        $canReviewPortalAccounts = session()->get('role') === 'superadmin'
            || session()->get('role') === 'tenant_admin'
            || PageAccess::can('patients', true)
            || PageAccess::can('manage_users', true);
        $portalAccountsPending = 0;
        $newPortalAccounts = [];
        $portalAccountsUrl = session()->get('role') === 'superadmin'
            ? '/superadmin/tenants/' . $tenantId . '/patient-portal-accounts'
            : '/tenant/patient-portal-accounts';
        if ($canReviewPortalAccounts) {
            $portalPendingQuery = static fn () => $database->table('patient_portal_accounts')
                ->where('tenant_id', $tenantId)->where('deleted_at', null)
                ->whereIn('patient_link_status', ['unlinked', 'pending'])
                ->whereNotIn('account_status', ['suspended', 'deactivated']);
            $portalAccountsPending = $portalPendingQuery()->countAllResults();
            $newPortalAccounts = $portalPendingQuery()->select('id,first_name,last_name,email,created_at,email_verified_at')
                ->orderBy('created_at', 'DESC')->limit(4)->get()->getResultArray();
        }
        $totalUsers = $database->table('users')
            ->where('tenant_id', $tenantId)
            ->where('is_super_admin', 0)
            ->countAllResults();
        $activeUsers = $database->table('users')
            ->where('tenant_id', $tenantId)
            ->where('is_super_admin', 0)
            ->where('status', 'active')
            ->countAllResults();
        $loginCount = $database->table('login_logs')->where('tenant_id', $tenantId)->countAllResults();
        $formCount = $database->table('forms')->countAllResults();
        $canManageUsers = PageAccess::can('manage_users', true);
        $canViewUsers = PageAccess::can('manage_users');
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime($today . ' +1 day'));
        $appointmentsToday = $database->table('appointments')->where('tenant_id', $tenantId)->where('appointment_date', $today)->whereNotIn('status', ['cancelled', 'no_show'])->countAllResults();
        $encountersOpen = $database->table('patient_encounters')->where('tenant_id', $tenantId)->where('status', 'in_progress')->countAllResults();
        $encountersCompletedToday = $database->table('patient_encounters')->where('tenant_id', $tenantId)->where('status', 'completed')->where('completed_at >=', $today . ' 00:00:00')->where('completed_at <', $tomorrow . ' 00:00:00')->countAllResults();
        $queueWaiting = $database->table('patient_queues')->where('tenant_id', $tenantId)->where('queue_date', $today)->whereIn('status', ['waiting', 'called'])->countAllResults();
        $queueInProgress = $database->table('patient_queues')->where('tenant_id', $tenantId)->where('queue_date', $today)->where('status', 'in_progress')->countAllResults();
        $prescriptionsIssued = $database->table('prescriptions')->where('tenant_id', $tenantId)->where('signed_at >=', $today . ' 00:00:00')->where('signed_at <', $tomorrow . ' 00:00:00')->whereIn('status', ['signed', 'partially_fulfilled', 'fulfilled'])->countAllResults();
        $diagnosticPending = $database->table('diagnostic_requests')->where('tenant_id', $tenantId)->whereIn('status', ['requested', 'in_progress'])->countAllResults();
        $diagnosticCompleted = $database->table('diagnostic_requests')->where('tenant_id', $tenantId)->where('status', 'completed')->where('updated_at >=', $today . ' 00:00:00')->where('updated_at <', $tomorrow . ' 00:00:00')->countAllResults();
        $criticalUnacknowledged = $database->table('diagnostic_critical_alerts')->where('tenant_id', $tenantId)->where('status', 'pending')->countAllResults();
        $criticalUnresolved = $database->table('diagnostic_critical_alerts')->where('tenant_id', $tenantId)->whereIn('status', ['pending', 'acknowledged', 'escalated'])->countAllResults();
        $tat = $database->query("SELECT AVG(TIMESTAMPDIFF(MINUTE, q.requested_at, r.verified_at)) avg_minutes
            FROM diagnostic_results r
            JOIN (SELECT tenant_id, diagnostic_request_item_id, MAX(version_number) latest_version FROM diagnostic_results GROUP BY tenant_id, diagnostic_request_item_id) latest
              ON latest.tenant_id=r.tenant_id AND latest.diagnostic_request_item_id=r.diagnostic_request_item_id AND latest.latest_version=r.version_number
            JOIN diagnostic_requests q ON q.tenant_id=r.tenant_id AND q.id=r.diagnostic_request_id
            WHERE r.tenant_id=? AND r.verified_at IS NOT NULL AND q.requested_at IS NOT NULL", [$tenantId])->getRowArray();
        $upcomingFollowups = $database->table('patient_followups')->where('tenant_id', $tenantId)->whereIn('status', ['pending', 'scheduled'])->where('recommended_date >=', $today)->countAllResults();
        $overdueFollowups = $database->table('patient_followups')->where('tenant_id', $tenantId)->whereIn('status', ['pending', 'scheduled', 'overdue'])->groupStart()->where('recommended_date <', $today)->orWhere('status', 'overdue')->groupEnd()->countAllResults();

        $clinicalMetrics = [
            ['label' => "Today's appointments", 'value' => $appointmentsToday, 'detail' => 'Scheduled visits', 'url' => 'tenant/appointments', 'icon' => 'fa-calendar-check'],
            ['label' => 'Patient encounters', 'value' => $encountersOpen . ' open · ' . $encountersCompletedToday . ' completed today', 'detail' => 'Open and completed consultations', 'url' => 'tenant/patient-encounters', 'icon' => 'fa-stethoscope'],
            ['label' => 'Patient queue', 'value' => $queueWaiting . ' waiting · ' . $queueInProgress . ' in progress', 'detail' => "Today's queue", 'url' => 'tenant/patient-queues', 'icon' => 'fa-users-line'],
            ['label' => 'Prescriptions issued', 'value' => $prescriptionsIssued, 'detail' => 'Signed today', 'url' => 'tenant/patient-encounters', 'icon' => 'fa-prescription'],
            ['label' => 'Diagnostic requests', 'value' => $diagnosticPending . ' pending · ' . $diagnosticCompleted . ' completed today', 'detail' => 'Requested, processing, and completed tests', 'url' => 'tenant/patient-encounters', 'icon' => 'fa-vials'],
            ['label' => 'Critical alerts', 'value' => $criticalUnacknowledged . ' unacknowledged · ' . $criticalUnresolved . ' unresolved', 'detail' => 'Requires clinical attention', 'url' => 'tenant/patient-encounters', 'icon' => 'fa-triangle-exclamation', 'danger' => $criticalUnresolved > 0],
            ['label' => 'Diagnostic turnaround', 'value' => $tat['avg_minutes'] !== null ? number_format((float) $tat['avg_minutes'] / 60, 1) . ' hours' : '—', 'detail' => 'Average request to verified result', 'url' => 'tenant/patient-encounters', 'icon' => 'fa-stopwatch'],
            ['label' => 'Follow-ups', 'value' => $upcomingFollowups . ' upcoming · ' . $overdueFollowups . ' overdue', 'detail' => 'Pending and scheduled follow-ups', 'url' => 'tenant/patient-followups', 'icon' => 'fa-calendar-days'],
        ];

        return view('tenant/dashboard', [
            'title' => 'Dashboard',
            'tenant' => $tenant,
            'isManagingTenant' => session()->get('role') === 'superadmin',
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'loginCount' => $loginCount,
            'formCount' => $formCount,
            'canManageUsers' => $canManageUsers,
            'canViewUsers' => $canViewUsers,
            'clinicalMetrics' => $clinicalMetrics,
            'portalAccountsPending' => $portalAccountsPending,
            'newPortalAccounts' => $newPortalAccounts,
            'portalAccountsUrl' => $portalAccountsUrl,
            'canReviewPortalAccounts' => $canReviewPortalAccounts,
        ]);
    }
}
