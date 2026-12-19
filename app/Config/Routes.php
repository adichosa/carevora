<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index', ['filter' => 'auth']);
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');

$routes->group('superadmin', ['filter' => 'superadmin'], static function ($routes): void {
    $routes->get('/', 'SuperAdmin\Dashboard::index');
    $routes->get('subscriptions', 'SuperAdmin\Subscriptions::index');
    $routes->get('tenants/(:num)/subscription', 'SuperAdmin\Subscriptions::show/$1');
    $routes->post('tenants/(:num)/subscription', 'SuperAdmin\Subscriptions::update/$1');

    $routes->get('tenants', 'SuperAdmin\Tenants::index');
    $routes->get('tenants/new', 'SuperAdmin\Tenants::new');
    $routes->post('tenants', 'SuperAdmin\Tenants::create');
    $routes->get('tenants/(:num)/edit', 'SuperAdmin\Tenants::edit/$1');
    $routes->post('tenants/(:num)', 'SuperAdmin\Tenants::update/$1');
    $routes->post('tenants/(:num)/status', 'SuperAdmin\Tenants::toggle/$1');
    $routes->post('tenants/manage/(:num)', 'SuperAdmin\Tenants::manage/$1');
    $routes->post('tenants/exit-manage', 'SuperAdmin\Tenants::exitManage');

    $routes->get('tenants/(:num)/users', 'TenantUsers::indexForTenant/$1');
    $routes->get('tenants/(:num)/users/new', 'TenantUsers::newForTenant/$1');
    $routes->post('tenants/(:num)/users', 'TenantUsers::createForTenant/$1');
    $routes->get('tenants/(:num)/users/(:num)/edit', 'TenantUsers::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/users/(:num)', 'TenantUsers::updateForTenant/$1/$2');
    $routes->post('tenants/(:num)/users/(:num)/status', 'TenantUsers::toggleForTenant/$1/$2');

    $routes->get('tenants/(:num)/clinic-profile', 'ClinicProfiles::indexForTenant/$1');
    $routes->get('tenants/(:num)/clinic-profile/new', 'ClinicProfiles::newForTenant/$1');
    $routes->post('tenants/(:num)/clinic-profile', 'ClinicProfiles::createForTenant/$1');
    $routes->get('tenants/(:num)/clinic-profile/(:num)/edit', 'ClinicProfiles::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-profile/(:num)', 'ClinicProfiles::updateForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-profile/(:num)/delete', 'ClinicProfiles::deleteForTenant/$1/$2');

    $routes->get('tenants/(:num)/clinic-branches', 'ClinicBranches::indexForTenant/$1');
    $routes->get('tenants/(:num)/clinic-branches/new', 'ClinicBranches::newForTenant/$1');
    $routes->post('tenants/(:num)/clinic-branches', 'ClinicBranches::createForTenant/$1');
    $routes->get('tenants/(:num)/clinic-branches/(:num)/edit', 'ClinicBranches::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-branches/(:num)', 'ClinicBranches::updateForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-branches/(:num)/delete', 'ClinicBranches::deleteForTenant/$1/$2');

    $routes->get('tenants/(:num)/doctors', 'DoctorProfiles::indexForTenant/$1');
    $routes->get('tenants/(:num)/doctors/new', 'DoctorProfiles::newForTenant/$1');
    $routes->post('tenants/(:num)/doctors', 'DoctorProfiles::createForTenant/$1');
    $routes->get('tenants/(:num)/doctors/(:num)/edit', 'DoctorProfiles::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/doctors/(:num)', 'DoctorProfiles::updateForTenant/$1/$2');
    $routes->post('tenants/(:num)/doctors/(:num)/delete', 'DoctorProfiles::deleteForTenant/$1/$2');

    $routes->get('tenants/(:num)/clinic-services', 'ClinicServices::indexForTenant/$1');
    $routes->get('tenants/(:num)/clinic-services/new', 'ClinicServices::newForTenant/$1');
    $routes->post('tenants/(:num)/clinic-services', 'ClinicServices::createForTenant/$1');
    $routes->get('tenants/(:num)/clinic-services/(:num)/edit', 'ClinicServices::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-services/(:num)', 'ClinicServices::updateForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-services/(:num)/delete', 'ClinicServices::deleteForTenant/$1/$2');

    $routes->get('tenants/(:num)/appointment-types', 'AppointmentTypes::indexForTenant/$1');
    $routes->get('tenants/(:num)/appointment-types/new', 'AppointmentTypes::newForTenant/$1');
    $routes->post('tenants/(:num)/appointment-types', 'AppointmentTypes::createForTenant/$1');
    $routes->get('tenants/(:num)/appointment-types/(:num)/edit', 'AppointmentTypes::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/appointment-types/(:num)', 'AppointmentTypes::updateForTenant/$1/$2');
    $routes->post('tenants/(:num)/appointment-types/(:num)/delete', 'AppointmentTypes::deleteForTenant/$1/$2');
    $routes->get('tenants/(:num)/appointments', 'Appointments::indexForTenant/$1');
    $routes->get('tenants/(:num)/appointments/new', 'Appointments::newForTenant/$1');
    $routes->post('tenants/(:num)/appointments', 'Appointments::createForTenant/$1');
    $routes->get('tenants/(:num)/appointments/(:num)/edit', 'Appointments::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/appointments/(:num)', 'Appointments::updateForTenant/$1/$2');
    $routes->get('tenants/(:num)/patient-queues', 'PatientQueues::indexForTenant/$1');
    $routes->get('tenants/(:num)/patient-queues/check-in', 'PatientQueues::checkInForTenant/$1');
    $routes->post('tenants/(:num)/patient-queues', 'PatientQueues::storeForTenant/$1');
    $routes->get('tenants/(:num)/patient-queues/(:num)', 'PatientQueues::showForTenant/$1/$2');
    $routes->post('tenants/(:num)/patient-queues/(:num)/status', 'PatientQueues::transitionForTenant/$1/$2');
    $routes->get('tenants/(:num)/patient-encounters', 'PatientEncounters::indexForTenant/$1');
    $routes->get('tenants/(:num)/patient-encounters/(:num)', 'PatientEncounters::showForTenant/$1/$2');
    $routes->post('tenants/(:num)/patient-encounters/from-appointment/(:num)', 'PatientEncounters::startAppointmentForTenant/$1/$2');
    $routes->post('tenants/(:num)/patient-encounters/(:num)/doctor', 'PatientEncounters::assignDoctorForTenant/$1/$2');
    $routes->post('tenants/(:num)/patient-encounters/(:num)/vitals', 'PatientEncounters::saveVitalsForTenant/$1/$2');
    $routes->post('tenants/(:num)/patient-encounters/(:num)/notes', 'PatientEncounters::saveNoteForTenant/$1/$2');
    $routes->post('tenants/(:num)/patient-encounters/(:num)/notes/(:num)/sign', 'PatientEncounters::signNoteForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patient-encounters/(:num)/notes/(:num)/amend', 'PatientEncounters::amendNoteForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patient-encounters/(:num)/diagnoses', 'PatientEncounters::addDiagnosisForTenant/$1/$2');
    $routes->post('tenants/(:num)/patient-encounters/(:num)/complete', 'PatientEncounters::completeForTenant/$1/$2');

    $routes->get('tenants/(:num)/clinic-schedules', 'ClinicSchedules::indexForTenant/$1');
    $routes->get('tenants/(:num)/clinic-schedules/new', 'ClinicSchedules::newForTenant/$1');
    $routes->post('tenants/(:num)/clinic-schedules', 'ClinicSchedules::createForTenant/$1');
    $routes->get('tenants/(:num)/clinic-schedules/(:num)/edit', 'ClinicSchedules::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-schedules/(:num)', 'ClinicSchedules::updateForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-schedules/(:num)/delete', 'ClinicSchedules::deleteForTenant/$1/$2');

    $routes->get('tenants/(:num)/clinic-holidays', 'ClinicHolidays::indexForTenant/$1');
    $routes->get('tenants/(:num)/clinic-holidays/new', 'ClinicHolidays::newForTenant/$1');
    $routes->post('tenants/(:num)/clinic-holidays', 'ClinicHolidays::createForTenant/$1');
    $routes->get('tenants/(:num)/clinic-holidays/(:num)/edit', 'ClinicHolidays::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-holidays/(:num)', 'ClinicHolidays::updateForTenant/$1/$2');
    $routes->post('tenants/(:num)/clinic-holidays/(:num)/delete', 'ClinicHolidays::deleteForTenant/$1/$2');

    $routes->get('tenants/(:num)/patients', 'Patients::indexForTenant/$1');
    $routes->get('tenants/(:num)/patients/(:num)', 'Patients::showForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/new', 'Patients::newForTenant/$1');
    $routes->post('tenants/(:num)/patients', 'Patients::createForTenant/$1');
    $routes->get('tenants/(:num)/patients/(:num)/edit', 'Patients::editForTenant/$1/$2');
    $routes->post('tenants/(:num)/patients/(:num)', 'Patients::updateForTenant/$1/$2');
    $routes->post('tenants/(:num)/patients/(:num)/status', 'Patients::toggleForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/contacts', 'PatientContacts::indexForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/contacts/new', 'PatientContacts::newForTenant/$1/$2');
    $routes->post('tenants/(:num)/patients/(:num)/contacts', 'PatientContacts::createForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/contacts/(:num)/edit', 'PatientContacts::editForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/contacts/(:num)', 'PatientContacts::updateForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/contacts/(:num)/delete', 'PatientContacts::deleteForTenant/$1/$2/$3');
    $routes->get('tenants/(:num)/patients/(:num)/medical-history', 'PatientMedicalHistory::indexForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/medical-history/new', 'PatientMedicalHistory::newForTenant/$1/$2');
    $routes->post('tenants/(:num)/patients/(:num)/medical-history', 'PatientMedicalHistory::createForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/medical-history/(:num)/edit', 'PatientMedicalHistory::editForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/medical-history/(:num)', 'PatientMedicalHistory::updateForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/medical-history/(:num)/delete', 'PatientMedicalHistory::deleteForTenant/$1/$2/$3');
    $routes->get('tenants/(:num)/patients/(:num)/allergies', 'PatientAllergies::indexForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/allergies/new', 'PatientAllergies::newForTenant/$1/$2');
    $routes->post('tenants/(:num)/patients/(:num)/allergies', 'PatientAllergies::createForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/allergies/(:num)/edit', 'PatientAllergies::editForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/allergies/(:num)', 'PatientAllergies::updateForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/allergies/(:num)/delete', 'PatientAllergies::deleteForTenant/$1/$2/$3');
    $routes->get('tenants/(:num)/patients/(:num)/medications', 'PatientMedications::indexForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/medications/new', 'PatientMedications::newForTenant/$1/$2');
    $routes->post('tenants/(:num)/patients/(:num)/medications', 'PatientMedications::createForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/medications/(:num)/edit', 'PatientMedications::editForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/medications/(:num)', 'PatientMedications::updateForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/medications/(:num)/delete', 'PatientMedications::deleteForTenant/$1/$2/$3');
    $routes->get('tenants/(:num)/patients/(:num)/documents', 'PatientDocuments::indexForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/documents/new', 'PatientDocuments::newForTenant/$1/$2');
    $routes->post('tenants/(:num)/patients/(:num)/documents', 'PatientDocuments::createForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/documents/(:num)/edit', 'PatientDocuments::editForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/documents/(:num)', 'PatientDocuments::updateForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/documents/(:num)/delete', 'PatientDocuments::deleteForTenant/$1/$2/$3');
    $routes->get('tenants/(:num)/patients/(:num)/documents/(:num)/download', 'PatientDocuments::downloadForTenant/$1/$2/$3');
    $routes->get('tenants/(:num)/patients/(:num)/documents/(:num)/preview', 'PatientDocuments::previewForTenant/$1/$2/$3');
    $routes->get('tenants/(:num)/patients/(:num)/consents', 'PatientConsents::indexForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/consents/new', 'PatientConsents::newForTenant/$1/$2');
    $routes->post('tenants/(:num)/patients/(:num)/consents', 'PatientConsents::createForTenant/$1/$2');
    $routes->get('tenants/(:num)/patients/(:num)/consents/(:num)/edit', 'PatientConsents::editForTenant/$1/$2/$3');
    $routes->post('tenants/(:num)/patients/(:num)/consents/(:num)', 'PatientConsents::updateForTenant/$1/$2/$3');

    $routes->get('users', 'SuperAdmin\Users::index');
    $routes->post('users/(:num)/status', 'SuperAdmin\Users::toggle/$1');
    $routes->get('specialties', 'SuperAdmin\Specialties::index');
    $routes->get('specialties/new', 'SuperAdmin\Specialties::new');
    $routes->post('specialties', 'SuperAdmin\Specialties::create');
    $routes->get('specialties/(:num)/edit', 'SuperAdmin\Specialties::edit/$1');
    $routes->post('specialties/(:num)', 'SuperAdmin\Specialties::update/$1');
    $routes->post('specialties/(:num)/status', 'SuperAdmin\Specialties::toggle/$1');
});

$routes->group('tenant', ['filter' => 'auth'], static function ($routes): void {
    $routes->get('users', 'TenantUsers::index');
    $routes->get('users/new', 'TenantUsers::new');
    $routes->post('users', 'TenantUsers::create');
    $routes->get('users/(:num)/edit', 'TenantUsers::edit/$1');
    $routes->post('users/(:num)', 'TenantUsers::update/$1');
    $routes->post('users/(:num)/status', 'TenantUsers::toggle/$1');

    $routes->get('clinic-profile', 'ClinicProfiles::index');
    $routes->get('clinic-profile/new', 'ClinicProfiles::new');
    $routes->post('clinic-profile', 'ClinicProfiles::create');
    $routes->get('clinic-profile/(:num)/edit', 'ClinicProfiles::edit/$1');
    $routes->post('clinic-profile/(:num)', 'ClinicProfiles::update/$1');
    $routes->post('clinic-profile/(:num)/delete', 'ClinicProfiles::delete/$1');

    $routes->get('clinic-branches', 'ClinicBranches::index');
    $routes->get('clinic-branches/new', 'ClinicBranches::new');
    $routes->post('clinic-branches', 'ClinicBranches::create');
    $routes->get('clinic-branches/(:num)/edit', 'ClinicBranches::edit/$1');
    $routes->post('clinic-branches/(:num)', 'ClinicBranches::update/$1');
    $routes->post('clinic-branches/(:num)/delete', 'ClinicBranches::delete/$1');

    $routes->get('doctors', 'DoctorProfiles::index');
    $routes->get('doctors/new', 'DoctorProfiles::new');
    $routes->post('doctors', 'DoctorProfiles::create');
    $routes->get('doctors/(:num)/edit', 'DoctorProfiles::edit/$1');
    $routes->post('doctors/(:num)', 'DoctorProfiles::update/$1');
    $routes->post('doctors/(:num)/delete', 'DoctorProfiles::delete/$1');

    $routes->get('clinic-services', 'ClinicServices::index');
    $routes->get('clinic-services/new', 'ClinicServices::new');
    $routes->post('clinic-services', 'ClinicServices::create');
    $routes->get('clinic-services/(:num)/edit', 'ClinicServices::edit/$1');
    $routes->post('clinic-services/(:num)', 'ClinicServices::update/$1');
    $routes->post('clinic-services/(:num)/delete', 'ClinicServices::delete/$1');

    $routes->get('appointment-types', 'AppointmentTypes::index');
    $routes->get('appointment-types/new', 'AppointmentTypes::new');
    $routes->post('appointment-types', 'AppointmentTypes::create');
    $routes->get('appointment-types/(:num)/edit', 'AppointmentTypes::edit/$1');
    $routes->post('appointment-types/(:num)', 'AppointmentTypes::update/$1');
    $routes->post('appointment-types/(:num)/delete', 'AppointmentTypes::delete/$1');
    $routes->get('appointments', 'Appointments::index');
    $routes->get('appointments/new', 'Appointments::new');
    $routes->post('appointments', 'Appointments::create');
    $routes->get('appointments/(:num)/edit', 'Appointments::edit/$1');
    $routes->post('appointments/(:num)', 'Appointments::update/$1');
    $routes->get('patient-queues', 'PatientQueues::index');
    $routes->get('patient-queues/check-in', 'PatientQueues::checkIn');
    $routes->post('patient-queues', 'PatientQueues::store');
    $routes->get('patient-queues/(:num)', 'PatientQueues::show/$1');
    $routes->post('patient-queues/(:num)/status', 'PatientQueues::transition/$1');
    $routes->get('patient-encounters', 'PatientEncounters::index');
    $routes->get('patient-encounters/(:num)', 'PatientEncounters::show/$1');
    $routes->post('patient-encounters/from-appointment/(:num)', 'PatientEncounters::startFromAppointment/$1');
    $routes->post('patient-encounters/(:num)/doctor', 'PatientEncounters::assignDoctor/$1');
    $routes->post('patient-encounters/(:num)/vitals', 'PatientEncounters::saveVitals/$1');
    $routes->post('patient-encounters/(:num)/notes', 'PatientEncounters::saveNote/$1');
    $routes->post('patient-encounters/(:num)/notes/(:num)/sign', 'PatientEncounters::signNote/$1/$2');
    $routes->post('patient-encounters/(:num)/notes/(:num)/amend', 'PatientEncounters::amendNote/$1/$2');
    $routes->post('patient-encounters/(:num)/diagnoses', 'PatientEncounters::addDiagnosis/$1');
    $routes->post('patient-encounters/(:num)/complete', 'PatientEncounters::complete/$1');

    $routes->get('clinic-schedules', 'ClinicSchedules::index');
    $routes->get('clinic-schedules/new', 'ClinicSchedules::new');
    $routes->post('clinic-schedules', 'ClinicSchedules::create');
    $routes->get('clinic-schedules/(:num)/edit', 'ClinicSchedules::edit/$1');
    $routes->post('clinic-schedules/(:num)', 'ClinicSchedules::update/$1');
    $routes->post('clinic-schedules/(:num)/delete', 'ClinicSchedules::delete/$1');

    $routes->get('clinic-holidays', 'ClinicHolidays::index');
    $routes->get('clinic-holidays/new', 'ClinicHolidays::new');
    $routes->post('clinic-holidays', 'ClinicHolidays::create');
    $routes->get('clinic-holidays/(:num)/edit', 'ClinicHolidays::edit/$1');
    $routes->post('clinic-holidays/(:num)', 'ClinicHolidays::update/$1');
    $routes->post('clinic-holidays/(:num)/delete', 'ClinicHolidays::delete/$1');

    $routes->get('patients', 'Patients::index');
    $routes->get('patients/(:num)', 'Patients::show/$1');
    $routes->get('patients/new', 'Patients::new');
    $routes->post('patients', 'Patients::create');
    $routes->get('patients/(:num)/edit', 'Patients::edit/$1');
    $routes->post('patients/(:num)', 'Patients::update/$1');
    $routes->post('patients/(:num)/status', 'Patients::toggle/$1');
    $routes->get('patients/(:num)/contacts', 'PatientContacts::index/$1');
    $routes->get('patients/(:num)/contacts/new', 'PatientContacts::new/$1');
    $routes->post('patients/(:num)/contacts', 'PatientContacts::create/$1');
    $routes->get('patients/(:num)/contacts/(:num)/edit', 'PatientContacts::edit/$1/$2');
    $routes->post('patients/(:num)/contacts/(:num)', 'PatientContacts::update/$1/$2');
    $routes->post('patients/(:num)/contacts/(:num)/delete', 'PatientContacts::delete/$1/$2');
    $routes->get('patients/(:num)/medical-history', 'PatientMedicalHistory::index/$1');
    $routes->get('patients/(:num)/medical-history/new', 'PatientMedicalHistory::new/$1');
    $routes->post('patients/(:num)/medical-history', 'PatientMedicalHistory::create/$1');
    $routes->get('patients/(:num)/medical-history/(:num)/edit', 'PatientMedicalHistory::edit/$1/$2');
    $routes->post('patients/(:num)/medical-history/(:num)', 'PatientMedicalHistory::update/$1/$2');
    $routes->post('patients/(:num)/medical-history/(:num)/delete', 'PatientMedicalHistory::delete/$1/$2');
    $routes->get('patients/(:num)/allergies', 'PatientAllergies::index/$1');
    $routes->get('patients/(:num)/allergies/new', 'PatientAllergies::new/$1');
    $routes->post('patients/(:num)/allergies', 'PatientAllergies::create/$1');
    $routes->get('patients/(:num)/allergies/(:num)/edit', 'PatientAllergies::edit/$1/$2');
    $routes->post('patients/(:num)/allergies/(:num)', 'PatientAllergies::update/$1/$2');
    $routes->post('patients/(:num)/allergies/(:num)/delete', 'PatientAllergies::delete/$1/$2');
    $routes->get('patients/(:num)/medications', 'PatientMedications::index/$1');
    $routes->get('patients/(:num)/medications/new', 'PatientMedications::new/$1');
    $routes->post('patients/(:num)/medications', 'PatientMedications::create/$1');
    $routes->get('patients/(:num)/medications/(:num)/edit', 'PatientMedications::edit/$1/$2');
    $routes->post('patients/(:num)/medications/(:num)', 'PatientMedications::update/$1/$2');
    $routes->post('patients/(:num)/medications/(:num)/delete', 'PatientMedications::delete/$1/$2');
    $routes->get('patients/(:num)/documents', 'PatientDocuments::index/$1');
    $routes->get('patients/(:num)/documents/new', 'PatientDocuments::new/$1');
    $routes->post('patients/(:num)/documents', 'PatientDocuments::create/$1');
    $routes->get('patients/(:num)/documents/(:num)/edit', 'PatientDocuments::edit/$1/$2');
    $routes->post('patients/(:num)/documents/(:num)', 'PatientDocuments::update/$1/$2');
    $routes->post('patients/(:num)/documents/(:num)/delete', 'PatientDocuments::delete/$1/$2');
    $routes->get('patients/(:num)/documents/(:num)/download', 'PatientDocuments::download/$1/$2');
    $routes->get('patients/(:num)/documents/(:num)/preview', 'PatientDocuments::preview/$1/$2');
    $routes->get('patients/(:num)/consents', 'PatientConsents::index/$1');
    $routes->get('patients/(:num)/consents/new', 'PatientConsents::new/$1');
    $routes->post('patients/(:num)/consents', 'PatientConsents::create/$1');
    $routes->get('patients/(:num)/consents/(:num)/edit', 'PatientConsents::edit/$1/$2');
    $routes->post('patients/(:num)/consents/(:num)', 'PatientConsents::update/$1/$2');
});
