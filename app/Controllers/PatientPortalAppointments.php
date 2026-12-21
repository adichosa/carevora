<?php

namespace App\Controllers;

use App\Libraries\PortalAppointmentAvailability;
use App\Models\AppointmentStatusLogModel;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

class PatientPortalAppointments extends BaseController
{
    private const ACTIVE_STATUSES = ['pending', 'confirmed', 'checked_in', 'in_progress'];

    public function index()
    {
        $context = $this->context();
        if (! $context) return redirect()->to('/portal/login');
        $appointments = db_connect()->table('appointments a')->select('a.*,dp.first_name AS doctor_first_name,dp.last_name AS doctor_last_name,cb.branch_name,at.type_name,cs.service_name')
            ->join('doctor_profiles dp', 'dp.id=a.doctor_id AND dp.tenant_id=a.tenant_id', 'left')
            ->join('clinic_branches cb', 'cb.id=a.branch_id AND cb.tenant_id=a.tenant_id', 'left')
            ->join('appointment_types at', 'at.id=a.appointment_type_id AND at.tenant_id=a.tenant_id', 'left')
            ->join('clinic_services cs', 'cs.id=a.service_id AND cs.tenant_id=a.tenant_id', 'left')
            ->where('a.tenant_id', $context['tenantId'])->where('a.patient_id', $context['patientId'])->where('a.deleted_at', null)
            ->orderBy('a.appointment_date', 'DESC')->orderBy('a.start_time', 'DESC')->limit(100)->get()->getResultArray();
        return view('patient_portal_appointments/index', ['title' => 'My appointments', 'appointments' => $appointments]);
    }

    public function book()
    {
        $context = $this->context();
        if (! $context) return redirect()->to('/portal/login');
        return $this->bookingView($context, null);
    }

    public function reschedule(int $appointmentId)
    {
        $context = $this->context();
        if (! $context) return redirect()->to('/portal/login');
        $appointment = $this->ownedAppointment($context, $appointmentId);
        if (! $appointment || ! $this->canPatientManage($appointment)) return redirect()->to('/portal/appointments')->with('error', 'This appointment can no longer be rescheduled.');
        return $this->bookingView($context, $appointment);
    }

    public function create()
    {
        return $this->saveBooking(null);
    }

    public function saveReschedule(int $appointmentId)
    {
        return $this->saveBooking($appointmentId);
    }

    public function cancel(int $appointmentId)
    {
        $context = $this->context();
        if (! $context) return redirect()->to('/portal/login');
        $db = db_connect();
        $db->transBegin();
        try {
            $authorizedAccount = $db->query('SELECT id FROM patient_portal_accounts WHERE id = ? AND tenant_id = ? AND patient_id = ? AND account_status = ? AND email_verified_at IS NOT NULL AND patient_link_status = ? AND deleted_at IS NULL FOR UPDATE',
                [$context['accountId'], $context['tenantId'], $context['patientId'], 'active', 'verified'])->getRowArray();
            if (! $authorizedAccount) throw new \DomainException('Your patient portal access changed. Sign in again and contact the clinic if needed.');
            $activePatient = $db->query('SELECT id FROM patients WHERE tenant_id = ? AND id = ? AND status = ? FOR UPDATE', [$context['tenantId'], $context['patientId'], 'active'])->getRowArray();
            if (! $activePatient) throw new \DomainException('Your patient record is not active. Please contact your clinic.');
            $appointment = $db->query('SELECT * FROM appointments WHERE tenant_id = ? AND patient_id = ? AND id = ? AND deleted_at IS NULL FOR UPDATE', [$context['tenantId'], $context['patientId'], $appointmentId])->getRowArray();
            if (! $appointment || ! $this->canPatientManage($appointment)) throw new \DomainException('This appointment can no longer be cancelled.');
            $db->table('appointments')->where('tenant_id', $context['tenantId'])->where('id', $appointmentId)->update([
                'status' => 'cancelled', 'cancellation_reason' => 'Cancelled by patient through the portal.',
                'cancelled_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->logStatus($context, $appointmentId, 'cancelled', $appointment['status'], 'cancelled', 'Cancelled by patient through the portal.');
            if (! $db->transStatus()) throw new \RuntimeException('Could not cancel appointment.');
            $db->transCommit();
        } catch (\DomainException $exception) {
            $db->transRollback();
            return redirect()->to('/portal/appointments')->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Patient portal appointment cancellation failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->to('/portal/appointments')->with('error', 'We could not cancel this appointment. Please try again.');
        }
        return redirect()->to('/portal/appointments')->with('success', 'Appointment cancelled.');
    }

    private function saveBooking(?int $rescheduleId)
    {
        $context = $this->context();
        if (! $context) return redirect()->to('/portal/login');
        $branchId = (int) $this->request->getPost('branch_id');
        $doctorId = (int) $this->request->getPost('doctor_id');
        $serviceId = (int) $this->request->getPost('service_id');
        $typeId = (int) $this->request->getPost('appointment_type_id');
        $date = trim((string) $this->request->getPost('appointment_date'));
        $startTime = trim((string) $this->request->getPost('start_time'));
        $reason = trim((string) $this->request->getPost('reason'));
        if (strlen($reason) < 3 || strlen($reason) > 2000) return redirect()->back()->withInput()->with('error', 'Enter a consultation reason between 3 and 2,000 characters.');
        $options = $this->validatedOptions($context['tenantId'], $branchId, $doctorId, $serviceId, $typeId);
        if (! $options) return redirect()->back()->withInput()->with('error', 'One or more booking selections are no longer available. Please choose again.');
        $duration = max(1, (int) $options['service']['duration_minutes']);
        $db = db_connect();
        $db->transBegin();
        try {
            $authorizedAccount = $db->query('SELECT id FROM patient_portal_accounts WHERE id = ? AND tenant_id = ? AND patient_id = ? AND account_status = ? AND email_verified_at IS NOT NULL AND patient_link_status = ? AND deleted_at IS NULL FOR UPDATE',
                [$context['accountId'], $context['tenantId'], $context['patientId'], 'active', 'verified'])->getRowArray();
            if (! $authorizedAccount) throw new \DomainException('Your patient portal access changed. Sign in again and contact the clinic if needed.');
            $activePatient = $db->query('SELECT id FROM patients WHERE tenant_id = ? AND id = ? AND status = ? FOR UPDATE', [$context['tenantId'], $context['patientId'], 'active'])->getRowArray();
            if (! $activePatient) throw new \DomainException('Your patient record is not active. Please contact your clinic.');
            $old = null;
            if ($rescheduleId !== null) {
                $old = $db->query('SELECT * FROM appointments WHERE tenant_id = ? AND patient_id = ? AND id = ? AND deleted_at IS NULL FOR UPDATE', [$context['tenantId'], $context['patientId'], $rescheduleId])->getRowArray();
                if (! $old || ! $this->canPatientManage($old)) throw new \DomainException('This appointment can no longer be rescheduled.');
            }
            // The tenant/date sequence row is also the transactional mutex for slot booking on that day.
            $db->query('INSERT IGNORE INTO appointment_sequences (tenant_id, appointment_date, current_number) VALUES (?, ?, 0)', [$context['tenantId'], $date]);
            $sequence = $db->query('SELECT current_number FROM appointment_sequences WHERE tenant_id = ? AND appointment_date = ? FOR UPDATE', [$context['tenantId'], $date])->getRowArray();
            if (! $sequence) throw new \RuntimeException('Could not reserve the appointment date.');
            $options = $this->validatedOptions($context['tenantId'], $branchId, $doctorId, $serviceId, $typeId);
            if (! $options) throw new \DomainException('One or more booking selections are no longer available. Please choose again.');
            $duration = max(1, (int) $options['service']['duration_minutes']);
            $availability = (new PortalAppointmentAvailability())->slots($context['tenantId'], $context['patientId'], $branchId, $doctorId, $date, $duration, $old ? (int) $old['id'] : null);
            if ($availability['error'] || ! in_array($startTime, array_column($availability['slots'], 'start_time'), true)) {
                throw new \DomainException($availability['error'] ?: 'That time slot was just booked. Please select another time.');
            }
            $slot = null;
            foreach ($availability['slots'] as $available) if ($available['start_time'] === $startTime) { $slot = $available; break; }
            if (! $slot) throw new \DomainException('That time slot is no longer available.');
            $next = (int) $sequence['current_number'] + 1;
            $db->table('appointment_sequences')->where('tenant_id', $context['tenantId'])->where('appointment_date', $date)->update(['current_number' => $next]);
            $appointmentNo = 'APT-' . str_replace('-', '', $date) . '-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
            if ($old) {
                $db->table('appointments')->where('tenant_id', $context['tenantId'])->where('id', $old['id'])->update([
                    'status' => 'rescheduled', 'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $this->logStatus($context, (int) $old['id'], 'rescheduled', $old['status'], 'rescheduled', 'Patient booked a replacement appointment through the portal.');
            }
            $inserted = $db->table('appointments')->insert([
                'tenant_id' => $context['tenantId'], 'branch_id' => $branchId, 'patient_id' => $context['patientId'],
                'doctor_id' => $doctorId, 'appointment_type_id' => $typeId, 'service_id' => $serviceId,
                'appointment_no' => $appointmentNo, 'appointment_date' => $date, 'start_time' => $slot['start_time'], 'end_time' => $slot['end_time'],
                'reason' => $reason, 'status' => 'pending', 'booking_source' => 'online', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            if (! $inserted) throw new \RuntimeException('Could not save the appointment.');
            $newId = (int) $db->insertID();
            if ($newId <= 0) throw new \RuntimeException('Could not retrieve the new appointment.');
            $this->logStatus($context, (int) $newId, 'created', null, 'pending', $old ? 'Created as a patient requested reschedule.' : 'Booked through the patient portal.');
            if (! $db->transStatus()) throw new \RuntimeException('Appointment transaction failed.');
            $db->transCommit();
        } catch (\DomainException $exception) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Patient portal appointment booking failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'We could not save this appointment. Please try again.');
        }
        return redirect()->to('/portal/appointments')->with('success', $rescheduleId ? 'Reschedule submitted. Your new appointment is pending clinic confirmation.' : 'Appointment request submitted and pending clinic confirmation.');
    }

    private function bookingView(array $context, ?array $reschedule): \CodeIgniter\HTTP\ResponseInterface
    {
        $db = db_connect();
        $tenantId = $context['tenantId'];
        $branchId = (int) ($this->request->getGet('branch_id') ?: ($reschedule['branch_id'] ?? 0));
        $specialtyId = (int) $this->request->getGet('specialty_id');
        $doctorId = (int) ($this->request->getGet('doctor_id') ?: ($reschedule['doctor_id'] ?? 0));
        $serviceId = (int) ($this->request->getGet('service_id') ?: ($reschedule['service_id'] ?? 0));
        $typeId = (int) ($this->request->getGet('appointment_type_id') ?: ($reschedule['appointment_type_id'] ?? 0));
        $date = trim((string) ($this->request->getGet('appointment_date') ?: ($reschedule['appointment_date'] ?? '')));
        $selectedSlot = trim((string) $this->request->getGet('slot'));
        $branches = $db->table('clinic_branches')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('branch_name')->get()->getResultArray();
        $specialties = $db->table('specialties')->where('status', 'active')->orderBy('specialty_name')->get()->getResultArray();
        $doctors = $this->availableDoctors($tenantId, $branchId, $specialtyId);
        $services = $db->table('clinic_services')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('service_name')->get()->getResultArray();
        $types = $db->table('appointment_types')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('type_name')->get()->getResultArray();
        $slots = [];
        $availabilityError = null;
        $validated = $this->validatedOptions($tenantId, $branchId, $doctorId, $serviceId, $typeId);
        if ($date !== '' && $validated) {
            $available = (new PortalAppointmentAvailability())->slots($tenantId, $context['patientId'], $branchId, $doctorId, $date,
                max(1, (int) $validated['service']['duration_minutes']), $reschedule ? (int) $reschedule['id'] : null);
            $slots = $available['slots'];
            $availabilityError = $available['error'];
        }
        return $this->response->setBody(view('patient_portal_appointments/book', [
            'title' => $reschedule ? 'Reschedule appointment' : 'Book an appointment', 'branches' => $branches, 'specialties' => $specialties,
            'doctors' => $doctors, 'services' => $services, 'types' => $types, 'branchId' => $branchId,
            'specialtyId' => $specialtyId, 'doctorId' => $doctorId, 'serviceId' => $serviceId, 'typeId' => $typeId,
            'date' => $date, 'slots' => $slots, 'availabilityError' => $availabilityError, 'selectedSlot' => $selectedSlot,
            'reschedule' => $reschedule, 'reason' => $this->request->getGet('reason') ?: ($reschedule['reason'] ?? ''),
            'patient' => $context['patient'], 'account' => $context['account'],
        ]));
    }

    private function validatedOptions(int $tenantId, int $branchId, int $doctorId, int $serviceId, int $typeId): ?array
    {
        $db = db_connect();
        $branch = $db->table('clinic_branches')->where('tenant_id', $tenantId)->where('id', $branchId)->where('status', 'active')->get()->getRowArray();
        $doctor = $db->table('doctor_profiles')->where('tenant_id', $tenantId)->where('id', $doctorId)->where('status', 'active')->get()->getRowArray();
        $service = $db->table('clinic_services')->where('tenant_id', $tenantId)->where('id', $serviceId)->where('status', 'active')->get()->getRowArray();
        $type = $db->table('appointment_types')->where('tenant_id', $tenantId)->where('id', $typeId)->where('status', 'active')->get()->getRowArray();
        return $branch && $doctor && $service && $type ? ['branch' => $branch, 'doctor' => $doctor, 'service' => $service, 'type' => $type] : null;
    }

    private function availableDoctors(int $tenantId, int $branchId, int $specialtyId): array
    {
        $query = db_connect()->table('doctor_profiles dp')->distinct()
            ->select('dp.id,dp.first_name,dp.middle_name,dp.last_name,dp.specialty_id,s.specialty_name')
            ->join('doctor_branch db', 'db.doctor_id=dp.id AND db.tenant_id=dp.tenant_id')
            ->join('clinic_branches cb', 'cb.id=db.branch_id AND cb.tenant_id=db.tenant_id')
            ->join('specialties s', 's.id=dp.specialty_id', 'left')->where('dp.tenant_id', $tenantId)->where('dp.status', 'active')
            ->where('db.status', 'active')->where('cb.status', 'active');
        if ($branchId > 0) $query->where('db.branch_id', $branchId);
        if ($specialtyId > 0) $query->where('dp.specialty_id', $specialtyId);
        return $query->orderBy('dp.last_name')->orderBy('dp.first_name')->get()->getResultArray();
    }

    private function context(): ?array
    {
        $accountId = (int) session()->get('patient_portal_account_id');
        $tenantId = (int) session()->get('patient_portal_tenant_id');
        if ($accountId <= 0 || $tenantId <= 0) return null;
        if (! db_connect()->table('tenants')->where('id', $tenantId)->where('status', 'active')->countAllResults()) return null;
        $account = db_connect()->table('patient_portal_accounts')->where('id', $accountId)->where('tenant_id', $tenantId)
            ->where('account_status', 'active')->where('email_verified_at !=', null)->where('patient_link_status', 'verified')->where('deleted_at', null)->get()->getRowArray();
        if (! $account || ! $account['patient_id']) return null;
        $patient = db_connect()->table('patients')->where('tenant_id', $tenantId)->where('id', $account['patient_id'])->where('status', 'active')->get()->getRowArray();
        return $patient ? ['accountId' => $accountId, 'tenantId' => $tenantId, 'patientId' => (int) $patient['id'], 'patient' => $patient, 'account' => $account] : null;
    }

    private function ownedAppointment(array $context, int $appointmentId): ?array
    {
        return db_connect()->table('appointments')->where('tenant_id', $context['tenantId'])->where('patient_id', $context['patientId'])->where('id', $appointmentId)->where('deleted_at', null)->get()->getRowArray();
    }

    private function canPatientManage(array $appointment): bool
    {
        if (! in_array($appointment['status'], ['pending', 'confirmed'], true)) return false;
        $branch = db_connect()->table('clinic_branches')->select('timezone')->where('id', $appointment['branch_id'])->where('tenant_id', $appointment['tenant_id'])->get()->getRowArray();
        try { $timezone = new DateTimeZone($branch['timezone'] ?? 'Asia/Manila'); } catch (Throwable) { $timezone = new DateTimeZone('Asia/Manila'); }
        $start = new DateTimeImmutable($appointment['appointment_date'] . ' ' . $appointment['start_time'], $timezone);
        return $start > new DateTimeImmutable('now', $timezone);
    }

    private function logStatus(array $context, int $appointmentId, string $action, ?string $oldStatus, ?string $newStatus, string $details): void
    {
        (new AppointmentStatusLogModel())->insert([
            'tenant_id' => $context['tenantId'], 'appointment_id' => $appointmentId, 'action' => $action,
            'old_status' => $oldStatus, 'new_status' => $newStatus, 'actor_type' => 'patient',
            'actor_id' => $context['accountId'], 'details' => $details, 'occurred_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
