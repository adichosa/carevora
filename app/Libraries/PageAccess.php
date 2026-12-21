<?php

namespace App\Libraries;

class PageAccess
{
    private const LEGACY_NAMES = [
        'Overview' => 'overview',
        'Patients' => 'patients',
        'Appointments' => 'appointments',
        'Patient queue' => 'patient_queues',
        'Patient encounters' => 'patient_encounters',
        'Clinic profile' => 'clinic_profile',
        'Clinic branches' => 'clinic_branches',
        'Doctor profiles' => 'doctor_profiles',
        'Clinic services' => 'clinic_services',
        'Appointment types' => 'appointment_types',
        'Clinic schedules' => 'clinic_schedules',
        'Clinic holidays' => 'clinic_holidays',
        'Manage Users' => 'manage_users',
    ];

    private const TENANT_PATHS = [
        'patients' => 'patients',
        'patient-portal-accounts' => 'patient_portal_accounts',
        'appointments' => 'appointments',
        'patient-queues' => 'patient_queues',
        'patient-encounters' => 'patient_encounters',
        'diagnostic-tests' => 'patient_encounters',
        'diagnostic-results' => 'patient_encounters',
        'clinic-profile' => 'clinic_profile',
        'clinic-branches' => 'clinic_branches',
        'doctors' => 'doctor_profiles',
        'clinic-services' => 'clinic_services',
        'appointment-types' => 'appointment_types',
        'clinic-schedules' => 'clinic_schedules',
        'clinic-holidays' => 'clinic_holidays',
        'users' => 'manage_users',
    ];

    public static function can(string $formKey, bool $write = false, ?array $rights = null, ?int $roleId = null): bool
    {
        $roleId ??= (int) session()->get('role_id');

        if ($formKey === 'patient_portal_accounts') {
            return self::can('patients', true, $rights, $roleId) || self::can('manage_users', true, $rights, $roleId);
        }

        if (session()->get('role') === 'superadmin' || $roleId === 1) {
            return true;
        }

        if ($roleId === 4 && $formKey === 'manage_users') {
            return true;
        }

        $rights ??= self::decode(session()->get('access_rights'));
        $level = 'none';
        $found = false;

        foreach ($rights as $right) {
            $right = (array) $right;
            $key = self::canonicalFormKey((string) ($right['form_key'] ?? $right['form'] ?? ''));
            if ($key !== $formKey) {
                continue;
            }

            $found = true;
            $candidate = (string) ($right['access_right'] ?? 'none');
            if ($candidate === 'read/write' || ($candidate === 'read' && $level === 'none')) {
                $level = $candidate;
            }
        }

        if (! $found) {
            $level = self::roleDefault(
                session()->get('role_privileges'),
                $formKey,
                $roleId
            );
        }

        return $write ? $level === 'read/write' : in_array($level, ['read', 'read/write'], true);
    }

    public static function roleDefault(array|string|null $privileges, string $formKey, ?int $roleId = null): string
    {
        if ($roleId === 1) {
            return 'read/write';
        }

        $privileges = self::normalizePrivileges($privileges);

        if ($formKey === 'manage_users') {
            return in_array('manage_users', $privileges, true) ? 'read/write' : 'none';
        }
        if (in_array('edit_content', $privileges, true)) {
            return 'read/write';
        }
        if (in_array('view_content', $privileges, true)) {
            return 'read';
        }

        return 'none';
    }

    public static function canonicalFormKey(string $value): string
    {
        if (isset(self::LEGACY_NAMES[$value])) {
            return self::LEGACY_NAMES[$value];
        }

        return $value;
    }

    public static function tenantRoutePermission(string $path, string $method): ?array
    {
        $segments = explode('/', trim(parse_url($path, PHP_URL_PATH) ?: '', '/'));
        if (($segments[0] ?? '') !== 'tenant') {
            return null;
        }

        $formKey = self::TENANT_PATHS[$segments[1] ?? ''] ?? null;
        $safeMethod = in_array(strtoupper($method), ['GET', 'HEAD', 'OPTIONS'], true);
        $writePage = in_array('new', $segments, true)
            || in_array('edit', $segments, true)
            || in_array('check-in', $segments, true);

        return [
            // Fail closed when a tenant route has not been added to the map.
            'form_key' => $formKey ?? '__unmapped_tenant_route__',
            'write' => ! $safeMethod || $writePage,
        ];
    }

    public static function decode(mixed $serialized): array
    {
        if (is_array($serialized)) {
            return $serialized;
        }
        if (! is_string($serialized) || $serialized === '') {
            return [];
        }

        $rights = @unserialize($serialized, ['allowed_classes' => false]);
        if (is_array($rights)) {
            return $rights;
        }

        $rights = json_decode($serialized, true);

        return is_array($rights) ? $rights : [];
    }

    private static function normalizePrivileges(array|string|null $privileges): array
    {
        if (is_string($privileges)) {
            $decoded = json_decode($privileges, true);
            if (! is_array($decoded)) {
                $decoded = @unserialize($privileges, ['allowed_classes' => false]);
            }
            if (! is_array($decoded)) {
                $decoded = preg_split('/\s*,\s*/', $privileges, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }
            $privileges = $decoded;
        }

        if (! is_array($privileges)) {
            return [];
        }

        $normalized = [];
        foreach ($privileges as $key => $value) {
            if (is_string($key) && $value) {
                $normalized[] = $key;
            } elseif (is_string($value)) {
                $normalized[] = $value;
            }
        }

        return $normalized;
    }
}
