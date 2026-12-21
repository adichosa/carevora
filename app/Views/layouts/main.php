<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Carevora') ?> · Carevora</title>
    <link rel="icon" href="<?= base_url('images/favicon.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= base_url('css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .brand-link { display: flex; align-items: center; gap: .65rem; color: inherit; font-weight: 700; text-decoration: none; }
        .brand-mark { width: 34px; height: 34px; border-radius: 8px; background: #fff; object-fit: cover; }
        .app-sidebar { background: #12344b; }
        .sidebar-brand { padding: .8rem 1rem; }
        .nav-link.active { background: #078d91; }
        .card { border: 0; box-shadow: 0 1px 3px #1f29371a; }
        .page-heading { color: #173d54; }
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg">
    <?php
    $isSuperAdmin = session()->get('role') === 'superadmin';
    $canPage = static fn (string $key): bool => \App\Libraries\PageAccess::can($key);
    $canViewUsers = $canPage('manage_users');
    $patientPages = ['patients', 'appointments', 'patient_queues', 'patient_encounters', 'patient_followups'];
    $clinicPages = ['clinic_profile', 'clinic_branches', 'doctor_profiles', 'clinic_services', 'appointment_types', 'clinic_schedules', 'clinic_holidays'];
    $showPatientCare = false;
    foreach ($patientPages as $pageKey) {
        $showPatientCare = $showPatientCare || $canPage($pageKey);
    }
    $showClinicConfiguration = false;
    foreach ($clinicPages as $pageKey) {
        $showClinicConfiguration = $showClinicConfiguration || $canPage($pageKey);
    }
    $activeTenantId = $isSuperAdmin ? (int) session()->get('active_tenant_id') : 0;
    ?>
    <div class="app-wrapper">
        <nav class="app-header navbar navbar-expand bg-white">
            <div class="container-fluid">
                <a class="nav-link" data-lte-toggle="sidebar" href="#">
                    <i class="fa-solid fa-bars"></i>
                </a>
                <ul class="navbar-nav align-items-center ms-auto">
                    <?php if ($activeTenantId > 0): ?>
                        <li class="nav-item">
                            <form method="post" action="<?= site_url('superadmin/tenants/exit-manage') ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-warning" type="submit">
                                    <i class="fa-solid fa-arrow-right-from-bracket me-1" aria-hidden="true"></i>
                                    Exit workspace
                                </button>
                            </form>
                        </li>
                    <?php endif ?>
                    <li class="nav-item">
                        <span class="nav-link"><?= esc(session()->get('fullname') ?? session()->get('name') ?? '') ?></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= site_url('logout') ?>">Sign out</a>
                    </li>
                </ul>
            </div>
        </nav>

        <aside class="app-sidebar">
            <div class="sidebar-brand">
                <a class="brand-link text-white" href="<?= site_url($isSuperAdmin ? '/superadmin' : '/dashboard') ?>">
                    <img class="brand-mark" src="<?= base_url('images/favicon.png') ?>" alt="">
                    <span>Carevora</span>
                </a>
            </div>
            <div class="sidebar-wrapper">
                <nav class="mt-2">
                    <ul class="nav sidebar-menu flex-column">
                        <?php if (! $isSuperAdmin): ?>
                            <li class="nav-item">
                                <a class="nav-link text-white" href="<?= site_url('/dashboard') ?>">
                                    <i class="nav-icon fa-solid fa-gauge"></i><p>Overview</p>
                                </a>
                            </li>
                            <?php if ($showPatientCare): ?>
                                <li class="nav-header text-white-50">PATIENT CARE</li>
                                <?php if ($canPage('patients')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/patients') ?>"><i class="nav-icon fa-solid fa-hospital-user"></i><p>Patients</p></a></li><?php endif ?>
                                <?php if ($canPage('appointments')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/appointments') ?>"><i class="nav-icon fa-solid fa-calendar-check"></i><p>Appointments</p></a></li><?php endif ?>
                                <?php if ($canPage('patient_queues')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/patient-queues') ?>"><i class="nav-icon fa-solid fa-list-ol"></i><p>Patient queue</p></a></li><?php endif ?>
                                <?php if ($canPage('patient_encounters')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/patient-encounters') ?>"><i class="nav-icon fa-solid fa-stethoscope"></i><p>Patient encounters</p></a></li><?php endif ?>
                                <?php if ($canPage('patient_encounters')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/patient-visit-reports') ?>"><i class="nav-icon fa-solid fa-chart-column"></i><p>Patient visit reports</p></a></li><?php endif ?>
                                <?php if ($canPage('patient_encounters')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/diagnosis-reports') ?>"><i class="nav-icon fa-solid fa-file-medical"></i><p>Diagnosis reports</p></a></li><?php endif ?>
                                <?php if ($canPage('patient_encounters')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/prescription-reports') ?>"><i class="nav-icon fa-solid fa-prescription-bottle-medical"></i><p>Prescription reports</p></a></li><?php endif ?>
                                <?php if ($canPage('patient_followups')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/patient-followups') ?>"><i class="nav-icon fa-solid fa-calendar-check"></i><p>Patient follow-ups</p></a></li><?php endif ?>
                            <?php endif ?>
                            <?php if ($showClinicConfiguration): ?>
                                <li class="nav-header text-white-50">CLINIC CONFIGURATION</li>
                                <?php if ($canPage('clinic_profile')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-profile') ?>"><i class="nav-icon fa-solid fa-house-medical"></i><p>Clinic profile</p></a></li><?php endif ?>
                                <?php if ($canPage('clinic_branches')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-branches') ?>"><i class="nav-icon fa-solid fa-code-branch"></i><p>Clinic branches</p></a></li><?php endif ?>
                                <?php if ($canPage('doctor_profiles')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/doctors') ?>"><i class="nav-icon fa-solid fa-user-doctor"></i><p>Doctor profiles</p></a></li><?php endif ?>
                                <?php if ($canPage('clinic_services')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-services') ?>"><i class="nav-icon fa-solid fa-briefcase-medical"></i><p>Clinic services</p></a></li><?php endif ?>
                                <?php if ($canPage('appointment_types')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/appointment-types') ?>"><i class="nav-icon fa-solid fa-calendar-check"></i><p>Appointment types</p></a></li><?php endif ?>
                                <?php if ($canPage('clinic_schedules')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-schedules') ?>"><i class="nav-icon fa-solid fa-clock"></i><p>Clinic schedules</p></a></li><?php endif ?>
                                <?php if ($canPage('clinic_holidays')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-holidays') ?>"><i class="nav-icon fa-solid fa-calendar-days"></i><p>Clinic holidays</p></a></li><?php endif ?>
                            <?php endif ?>
                            <?php if ($canViewUsers): ?>
                                <li class="nav-header text-white-50">ACCESS MANAGEMENT</li>
                                <li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/users') ?>"><i class="nav-icon fa-solid fa-users"></i><p>Manage users</p></a></li>
                            <?php endif ?>
                            <?php if (session()->get('role') === 'tenant_admin' || \App\Libraries\PageAccess::can('patient_portal_accounts', true)): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/patient-portal-accounts') ?>"><i class="nav-icon fa-solid fa-user-shield"></i><p>Patient portal accounts</p></a></li><?php endif ?>
                            <?php if (session()->get('role') === 'tenant_admin'): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/profile-change-requests') ?>"><i class="nav-icon fa-solid fa-user-pen"></i><p>Profile change requests</p></a></li><?php endif ?>
                        <?php else: ?>
                            <?php if ($activeTenantId > 0): ?>
                                <li class="nav-header text-white-50">MANAGING: <?= esc(session()->get('active_tenant_name') ?: 'Tenant #' . $activeTenantId) ?></li>
                                <?php if ($canViewUsers): ?><li class="nav-header text-white-50">ACCESS MANAGEMENT</li><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/users') ?>"><i class="nav-icon fa-solid fa-users"></i><p>Tenant users</p></a></li><?php endif ?>
                                <?php if ($activeTenantId > 0): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants/' . $activeTenantId . '/patient-portal-accounts') ?>"><i class="nav-icon fa-solid fa-user-shield"></i><p>Patient portal accounts</p></a></li><?php endif ?>
                                <?php if ($showPatientCare): ?>
                                    <li class="nav-header text-white-50">PATIENT CARE</li>
                                    <?php if ($canPage('patients')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants/' . $activeTenantId . '/patients') ?>"><i class="nav-icon fa-solid fa-hospital-user"></i><p>Patients</p></a></li><?php endif ?>
                                    <?php if ($canPage('appointments')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants/' . $activeTenantId . '/appointments') ?>"><i class="nav-icon fa-solid fa-calendar-check"></i><p>Appointments</p></a></li><?php endif ?>
                                    <?php if ($canPage('patient_queues')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants/' . $activeTenantId . '/patient-queues') ?>"><i class="nav-icon fa-solid fa-list-ol"></i><p>Patient queue</p></a></li><?php endif ?>
                                    <?php if ($canPage('patient_encounters')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants/' . $activeTenantId . '/patient-encounters') ?>"><i class="nav-icon fa-solid fa-stethoscope"></i><p>Patient encounters</p></a></li><?php endif ?>
                                    <?php if ($canPage('patient_encounters')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants/' . $activeTenantId . '/patient-visit-reports') ?>"><i class="nav-icon fa-solid fa-chart-column"></i><p>Patient visit reports</p></a></li><?php endif ?>
                                    <?php if ($canPage('patient_encounters')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants/' . $activeTenantId . '/diagnosis-reports') ?>"><i class="nav-icon fa-solid fa-file-medical"></i><p>Diagnosis reports</p></a></li><?php endif ?>
                                    <?php if ($canPage('patient_encounters')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants/' . $activeTenantId . '/prescription-reports') ?>"><i class="nav-icon fa-solid fa-prescription-bottle-medical"></i><p>Prescription reports</p></a></li><?php endif ?>
                                    <?php if ($canPage('patient_followups')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants/' . $activeTenantId . '/patient-followups') ?>"><i class="nav-icon fa-solid fa-calendar-check"></i><p>Patient follow-ups</p></a></li><?php endif ?>
                                <?php endif ?>
                                <?php if ($showClinicConfiguration): ?>
                                    <li class="nav-header text-white-50">CLINIC CONFIGURATION</li>
                                    <?php if ($canPage('clinic_profile')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-profile') ?>"><i class="nav-icon fa-solid fa-house-medical"></i><p>Clinic profile</p></a></li><?php endif ?>
                                    <?php if ($canPage('clinic_branches')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-branches') ?>"><i class="nav-icon fa-solid fa-code-branch"></i><p>Clinic branches</p></a></li><?php endif ?>
                                    <?php if ($canPage('doctor_profiles')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/doctors') ?>"><i class="nav-icon fa-solid fa-user-doctor"></i><p>Doctor profiles</p></a></li><?php endif ?>
                                    <?php if ($canPage('clinic_services')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-services') ?>"><i class="nav-icon fa-solid fa-briefcase-medical"></i><p>Clinic services</p></a></li><?php endif ?>
                                    <?php if ($canPage('appointment_types')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/appointment-types') ?>"><i class="nav-icon fa-solid fa-calendar-check"></i><p>Appointment types</p></a></li><?php endif ?>
                                    <?php if ($canPage('clinic_schedules')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-schedules') ?>"><i class="nav-icon fa-solid fa-clock"></i><p>Clinic schedules</p></a></li><?php endif ?>
                                    <?php if ($canPage('clinic_holidays')): ?><li class="nav-item"><a class="nav-link text-white" href="<?= site_url('tenant/clinic-holidays') ?>"><i class="nav-icon fa-solid fa-calendar-days"></i><p>Clinic holidays</p></a></li><?php endif ?>
                                <?php endif ?>
                            <?php endif ?>
                            <li class="nav-header text-white-50">PLATFORM ADMINISTRATION</li>
                            <li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin') ?>"><i class="nav-icon fa-solid fa-gauge-high"></i><p>Platform dashboard</p></a></li>
                            <li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/tenants') ?>"><i class="nav-icon fa-solid fa-building"></i><p>Tenant management</p></a></li>
                            <li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/subscriptions') ?>"><i class="nav-icon fa-solid fa-credit-card"></i><p>Subscriptions &amp; plans</p></a></li>
                            <li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/specialties') ?>"><i class="nav-icon fa-solid fa-stethoscope"></i><p>Medical specialties</p></a></li>
                            <li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/medication-catalog') ?>"><i class="nav-icon fa-solid fa-capsules"></i><p>Medication catalog</p></a></li>
                            <li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/diagnostic-catalog') ?>"><i class="nav-icon fa-solid fa-vials"></i><p>Diagnostic test catalog</p></a></li>
                            <li class="nav-item"><a class="nav-link text-white" href="<?= site_url('superadmin/users') ?>"><i class="nav-icon fa-solid fa-users"></i><p>Manage users</p></a></li>
                        <?php endif ?>
                    </ul>
                </nav>
            </div>
        </aside>

        <main class="app-main">
            <div class="app-content">
                <div class="container-fluid py-4">
                    <?php if ($message = session()->getFlashdata('message')): ?>
                        <div class="alert alert-success"><?= esc($message) ?></div>
                    <?php endif ?>
                    <?php if ($success = session()->getFlashdata('success')): ?>
                        <div class="alert alert-success"><?= esc($success) ?></div>
                    <?php endif ?>
                    <?php if ($error = session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger"><?= esc($error) ?></div>
                    <?php endif ?>
                    <?= $this->renderSection('content') ?>
                </div>
            </div>
        </main>
    </div>

    <script src="<?= base_url('js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= base_url('js/adminlte.min.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
