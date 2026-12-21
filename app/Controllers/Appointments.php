<?php

namespace App\Controllers;

use App\Models\AppointmentModel;
use App\Models\AppointmentOverrideLogModel;
use App\Models\AppointmentTypeModel;
use App\Models\ClinicBranchModel;
use App\Models\ClinicServiceModel;
use App\Models\DoctorProfileModel;
use App\Models\PatientModel;
use DateTimeImmutable;
use Throwable;

class Appointments extends BaseController
{
    use TenantContextTrait;

    private const STATUSES = ['pending', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show', 'rescheduled'];
    private const SOURCES = ['walk_in', 'phone', 'online', 'staff'];

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function newForTenant(int $tenantId) { return $this->new($tenantId); }
    public function createForTenant(int $tenantId) { return $this->create($tenantId); }
    public function editForTenant(int $tenantId, int $appointmentId) { return $this->edit($appointmentId, $tenantId); }
    public function updateForTenant(int $tenantId, int $appointmentId) { return $this->update($appointmentId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to appointments.');

        $model = new AppointmentModel();
        $builder = $model->select('appointments.*, patients.patient_no, patients.first_name AS patient_first_name, patients.last_name AS patient_last_name, doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name, clinic_branches.branch_name')
            ->join('patients', 'patients.id = appointments.patient_id AND patients.tenant_id = appointments.tenant_id')
            ->join('doctor_profiles', 'doctor_profiles.id = appointments.doctor_id AND doctor_profiles.tenant_id = appointments.tenant_id')
            ->join('clinic_branches', 'clinic_branches.id = appointments.branch_id AND clinic_branches.tenant_id = appointments.tenant_id')
            ->where('appointments.tenant_id', $context['tenantId']);

        $date = trim((string) $this->request->getGet('date'));
        $status = trim((string) $this->request->getGet('status'));
        $search = trim((string) $this->request->getGet('search'));
        if ($date !== '' && $this->validDate($date)) $builder->where('appointments.appointment_date', $date);
        if (in_array($status, self::STATUSES, true)) $builder->where('appointments.status', $status);
        if ($search !== '') {
            $builder->groupStart()->like('appointments.appointment_no', $search)
                ->orLike('patients.patient_no', $search)->orLike('patients.first_name', $search)
                ->orLike('patients.last_name', $search)->orLike('doctor_profiles.first_name', $search)
                ->orLike('doctor_profiles.last_name', $search)->groupEnd();
        }
        $appointments = $builder->orderBy('appointments.appointment_date', 'DESC')
            ->orderBy('appointments.start_time', 'ASC')->paginate(15);
        return view('appointments/index', [
            'title' => 'Appointments', 'appointments' => $appointments, 'pager' => $model->pager,
            'routeBase' => $context['routeBase'], 'date' => $date, 'status' => $status, 'search' => $search,
            'statuses' => self::STATUSES,
        ]);
    }

    public function new(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to appointments.');
        $appointment = null;
        $patientId = (int) $this->request->getGet('patient_id');
        if ($patientId > 0) $appointment = ['patient_id' => $patientId, 'appointment_date' => date('Y-m-d')];
        return view('appointments/form', $this->formData($context, $appointment));
    }

    public function create(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to appointments.');
        $data = $this->readData();
        $restrictions = $this->appointmentRestrictions($data, $context['tenantId']);
        $errors = array_merge(
            $this->validateAppointmentData($data, $context['tenantId']),
            $this->validateOverride($data, $restrictions)
        );
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $overrideReason = $data['override_reason'];
        unset($data['override_restrictions'], $data['override_reason']);
        $db = db_connect();
        $db->transBegin();
        try {
            $data['tenant_id'] = $context['tenantId'];
            $data['appointment_no'] = AppointmentModel::nextAppointmentNumber($context['tenantId'], $data['appointment_date']);
            if ($this->hasScheduleConflict($context['tenantId'], $data)) throw new \DomainException('The selected doctor or patient now has another appointment during that time.');
            $data['created_by'] = session()->get('user_id') ?: null;
            $data = array_merge($data, $this->statusTimestamps($data['status']));
            $id = (new AppointmentModel())->insert($data);
            if ($id === false || ! $db->transStatus()) throw new \RuntimeException('Could not save the appointment.');
            $this->logAppointmentStatus($context['tenantId'], (int) $id, 'created', null, $data['status'], 'Created by clinic staff.');
            if ($restrictions) $this->recordOverrides($context['tenantId'], (int) $id, $restrictions, $overrideReason);
            if (! $db->transStatus()) throw new \RuntimeException('Could not record the availability override audit.');
            $db->transCommit();
        } catch (\DomainException $exception) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Appointment creation failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'The appointment could not be saved. Please try again.');
        }
        return redirect()->to($context['routeBase'])->with('success', 'Appointment ' . $data['appointment_no'] . ' created.');
    }

    public function edit(int $appointmentId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to appointments.');
        $appointment = (new AppointmentModel())->where('tenant_id', $context['tenantId'])->find($appointmentId);
        if (! $appointment) return redirect()->to($context['routeBase'])->with('error', 'Appointment not found.');
        return view('appointments/form', $this->formData($context, $appointment));
    }

    public function update(int $appointmentId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to appointments.');
        $model = new AppointmentModel();
        $appointment = $model->where('tenant_id', $context['tenantId'])->find($appointmentId);
        if (! $appointment) return redirect()->to($context['routeBase'])->with('error', 'Appointment not found.');
        $data = $this->readData();
        // The appointment number embeds its original booking date; schedule a new appointment to reschedule.
        $data['appointment_date'] = $appointment['appointment_date'];
        $scheduleChanged = $data['branch_id'] !== (int) $appointment['branch_id']
            || $data['doctor_id'] !== (int) $appointment['doctor_id']
            || $data['start_time'] !== substr($appointment['start_time'], 0, 5)
            || $data['end_time'] !== substr($appointment['end_time'], 0, 5);
        $restrictions = $scheduleChanged ? $this->appointmentRestrictions($data, $context['tenantId']) : [];
        $errors = array_merge(
            $this->validateAppointmentData($data, $context['tenantId'], $appointmentId),
            $this->validateOverride($data, $restrictions)
        );
        if (! $this->canTransition($appointment['status'], $data['status'])) {
            $errors[] = 'That appointment status transition is not allowed. Create a new booking if it must be rescheduled.';
        }
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $overrideReason = $data['override_reason'];
        unset($data['override_restrictions'], $data['override_reason']);
        $data['updated_by'] = session()->get('user_id') ?: null;
        foreach ($this->statusTimestamps($data['status']) as $field => $timestamp) {
            if ($timestamp !== null && $appointment[$field] === null) $data[$field] = $timestamp;
        }
        $db = db_connect();
        $db->transBegin();
        try {
            $db->query('INSERT IGNORE INTO appointment_sequences (tenant_id, appointment_date, current_number) VALUES (?, ?, 0)', [$context['tenantId'], $data['appointment_date']]);
            $db->query('SELECT current_number FROM appointment_sequences WHERE tenant_id = ? AND appointment_date = ? FOR UPDATE', [$context['tenantId'], $data['appointment_date']])->getRowArray();
            if ($scheduleChanged && $this->hasScheduleConflict($context['tenantId'], $data, $appointmentId)) {
                throw new \DomainException('The selected doctor or patient now has another appointment during that time.');
            }
            if ($model->update($appointmentId, $data) === false) throw new \RuntimeException('Could not update the appointment.');
            if ($data['status'] !== $appointment['status']) {
                $action = $data['status'] === 'confirmed' ? 'confirmed' : ($data['status'] === 'cancelled' ? 'cancelled' : ($data['status'] === 'rescheduled' ? 'rescheduled' : 'status_changed'));
                $this->logAppointmentStatus($context['tenantId'], $appointmentId, $action, $appointment['status'], $data['status'], 'Updated by clinic staff.');
            } elseif ($scheduleChanged) {
                $this->logAppointmentStatus($context['tenantId'], $appointmentId, 'schedule_changed', $appointment['status'], $appointment['status'], 'Appointment schedule updated by clinic staff.');
            }
            if ($restrictions) $this->recordOverrides($context['tenantId'], $appointmentId, $restrictions, $overrideReason);
            if (! $db->transStatus()) throw new \RuntimeException('Could not record the availability override audit.');
            $db->transCommit();
        } catch (\DomainException $exception) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Appointment update failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'The appointment could not be updated. Please try again.');
        }
        return redirect()->to($context['routeBase'])->with('success', 'Appointment updated.');
    }

    private function tenantContext(?int $requestedTenantId): ?array
    {
        $isSuperAdmin = session()->get('role') === 'superadmin';
        $role = session()->get('role');
        $tenantId = $isSuperAdmin ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $isSuperAdmin && (! in_array($role, ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        $tenant = db_connect()->table('tenants')->where('id', $tenantId)->get()->getRowArray();
        if (! $tenant) return null;
        return [
            'tenantId' => $tenantId,
            'routeBase' => $isSuperAdmin && $requestedTenantId !== null
                ? "/superadmin/tenants/{$tenantId}/appointments" : '/tenant/appointments',
        ];
    }

    private function formData(array $context, ?array $appointment): array
    {
        $tenantId = $context['tenantId'];
        $canOverride = in_array(session()->get('role'), ['tenant_admin', 'superadmin'], true)
            && (int) session()->get('user_id') > 0;
        return [
            'title' => $appointment && isset($appointment['id']) ? 'Edit appointment' : 'New appointment',
            'routeBase' => $context['routeBase'], 'appointment' => $appointment,
            'patients' => (new PatientModel())->where('tenant_id', $tenantId)->orderBy('last_name')->orderBy('first_name')->findAll(),
            'doctors' => (new DoctorProfileModel())->where('tenant_id', $tenantId)->orderBy('last_name')->orderBy('first_name')->findAll(),
            'branches' => (new ClinicBranchModel())->where('tenant_id', $tenantId)->orderBy('branch_name')->findAll(),
            'types' => (new AppointmentTypeModel())->where('tenant_id', $tenantId)->orderBy('type_name')->findAll(),
            'services' => (new ClinicServiceModel())->where('tenant_id', $tenantId)->orderBy('service_name')->findAll(),
            'statuses' => self::STATUSES, 'sources' => self::SOURCES,
            'canOverride' => $canOverride,
            'overrideLogs' => $appointment && isset($appointment['id'])
                ? (new AppointmentOverrideLogModel())->select('appointment_override_logs.*, users.fullname AS overridden_by_name')
                    ->join('users', 'users.id = appointment_override_logs.overridden_by', 'left')
                    ->where('appointment_override_logs.tenant_id', $tenantId)
                    ->where('appointment_override_logs.appointment_id', $appointment['id'])
                    ->orderBy('appointment_override_logs.overridden_at', 'DESC')->findAll()
                : [],
        ];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['branch_id', 'patient_id', 'doctor_id', 'appointment_type_id', 'service_id'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : (ctype_digit($value) ? (int) $value : 0);
        }
        foreach (['appointment_date', 'start_time', 'end_time', 'reason', 'notes', 'cancellation_reason'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        // MySQL TIME columns return HH:MM:SS, while HTML time inputs use HH:MM.
        foreach (['start_time', 'end_time'] as $field) {
            if (is_string($data[$field]) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $data[$field])) {
                $data[$field] = substr($data[$field], 0, 5);
            }
        }
        $data['status'] = (string) $this->request->getPost('status');
        $data['booking_source'] = (string) $this->request->getPost('booking_source');
        $data['override_restrictions'] = $this->request->getPost('override_restrictions') === '1';
        $data['override_reason'] = trim((string) $this->request->getPost('override_reason'));
        return $data;
    }

    private function validateAppointmentData(array &$data, int $tenantId, ?int $exceptId = null): array
    {
        $errors = [];
        foreach (['branch_id' => 'clinic_branches', 'patient_id' => 'patients', 'doctor_id' => 'doctor_profiles'] as $field => $table) {
            if (! is_int($data[$field]) || ! db_connect()->table($table)->where('tenant_id', $tenantId)->where('id', $data[$field])->countAllResults()) {
                $errors[] = 'Choose a valid ' . str_replace('_id', '', str_replace('_', ' ', $field)) . '.';
            }
        }
        foreach (['appointment_type_id' => 'appointment_types', 'service_id' => 'clinic_services'] as $field => $table) {
            if ($data[$field] !== null && (! is_int($data[$field]) || ! db_connect()->table($table)->where('tenant_id', $tenantId)->where('id', $data[$field])->countAllResults())) {
                $errors[] = 'Choose a valid ' . str_replace('_id', '', str_replace('_', ' ', $field)) . ' or leave it blank.';
            }
        }
        if (! $this->validDate((string) $data['appointment_date'])) $errors[] = 'Enter a valid appointment date.';
        foreach (['start_time', 'end_time'] as $field) {
            $time = $data[$field];
            $parsed = $time === null ? false : DateTimeImmutable::createFromFormat('!H:i', $time);
            if (! $parsed || $parsed->format('H:i') !== $time) $errors[] = 'Enter a valid appointment start and end time.';
        }
        if ($data['start_time'] !== null && $data['end_time'] !== null && $data['end_time'] <= $data['start_time']) {
            $errors[] = 'Appointment end time must be later than start time.';
        }
        if ($data['reason'] !== null && strlen($data['reason']) > 65535) $errors[] = 'Reason is too long.';
        foreach (['notes', 'cancellation_reason'] as $field) {
            if ($data[$field] !== null && strlen($data[$field]) > 65535) $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is too long.';
        }
        if (! in_array($data['status'], self::STATUSES, true)) $errors[] = 'Choose a valid appointment status.';
        if (! in_array($data['booking_source'], self::SOURCES, true)) $errors[] = 'Choose a valid booking source.';
        if ($data['status'] === 'cancelled' && ($data['cancellation_reason'] === null || $data['cancellation_reason'] === '')) {
            $errors[] = 'Enter a cancellation reason.';
        }
        if ($this->hasScheduleConflict($tenantId, $data, $exceptId)) $errors[] = 'The selected doctor or patient already has an appointment during that time.';
        return $errors;
    }

    private function hasScheduleConflict(int $tenantId, array $data, ?int $exceptId = null): bool
    {
        if (! in_array($data['status'], ['pending', 'confirmed', 'checked_in', 'in_progress'], true)
            || ! is_int($data['doctor_id']) || ! is_int($data['patient_id']) || ! $data['appointment_date'] || ! $data['start_time'] || ! $data['end_time']) return false;
        foreach ([['doctor_id', $data['doctor_id']], ['patient_id', $data['patient_id']]] as [$field, $id]) {
            $query = db_connect()->table('appointments')->where('tenant_id', $tenantId)->where($field, $id)
                ->where('appointment_date', $data['appointment_date'])->whereIn('status', ['pending', 'confirmed', 'checked_in', 'in_progress'])
                ->where('start_time <', $data['end_time'])->where('end_time >', $data['start_time'])->where('deleted_at', null);
            if ($exceptId !== null) $query->where('id !=', $exceptId);
            if ($query->countAllResults() > 0) return true;
        }
        return false;
    }

    /** Return each active holiday or operating-hours rule that blocks this appointment. */
    private function appointmentRestrictions(array $data, int $tenantId): array
    {
        if (! is_int($data['branch_id']) || ! is_int($data['doctor_id'])
            || ! $this->validDate((string) $data['appointment_date'])
            || ! is_string($data['start_time']) || ! is_string($data['end_time'])) return [];

        $db = db_connect();
        $branch = $db->table('clinic_branches')->where('tenant_id', $tenantId)
            ->where('id', $data['branch_id'])->get()->getRowArray();
        if (! $branch) return [];

        $restrictions = [];
        $specialHours = [];
        $monthDay = substr($data['appointment_date'], 5);
        $holidays = $db->table('clinic_holidays')->where('tenant_id', $tenantId)
            ->where('status', 'active')->groupStart()->where('branch_id', null)->orWhere('branch_id', $data['branch_id'])->groupEnd()
            ->orderBy('id', 'ASC')->get()->getResultArray();
        foreach ($holidays as $holiday) {
            $matchesDate = $holiday['is_recurring']
                ? substr($holiday['holiday_date'], 5) === $monthDay
                : $holiday['holiday_date'] === $data['appointment_date'];
            if (! $matchesDate) continue;
            $scope = $holiday['branch_id'] === null ? 'Clinic-wide' : 'Branch-specific';
            $name = $holiday['holiday_name'];

            if (in_array($holiday['holiday_type'], ['regular', 'special_non_working'], true)) {
                $restrictions[] = ['type' => 'holiday', 'details' => "{$scope} closure: {$name}."];
            } elseif ($holiday['holiday_type'] === 'doctor_leave'
                && ((int) ($holiday['doctor_id'] ?? 0) === $data['doctor_id'] || (int) ($holiday['doctor_id'] ?? 0) <= 0)) {
                $restrictions[] = ['type' => 'doctor_leave', 'details' => "Doctor leave: {$name}."];
            } elseif ($holiday['holiday_type'] === 'half_day') {
                $blockedStart = $this->timeInMinutes($holiday['restricted_start_time'] ?? null);
                $blockedEnd = $this->timeInMinutes($holiday['restricted_end_time'] ?? null);
                $appointmentStart = $this->timeInMinutes($data['start_time']);
                $appointmentEnd = $this->timeInMinutes($data['end_time']);
                if ($blockedStart === null || $blockedEnd === null || $appointmentStart === null || $appointmentEnd === null
                    || ($appointmentStart < $blockedEnd && $appointmentEnd > $blockedStart)) {
                    $window = $holiday['restricted_start_time'] && $holiday['restricted_end_time']
                        ? ' (' . substr($holiday['restricted_start_time'], 0, 5) . '–' . substr($holiday['restricted_end_time'], 0, 5) . ')'
                        : '';
                    $restrictions[] = ['type' => 'half_day', 'details' => "Half-day closure: {$name}{$window}."];
                }
            } elseif ($holiday['holiday_type'] === 'special_hours') {
                $specialHours[] = $holiday;
            }
        }

        if ($specialHours) {
            // Branch-specific special hours take precedence over clinic-wide special hours.
            usort($specialHours, static fn (array $a, array $b): int => (int) ($b['branch_id'] !== null) <=> (int) ($a['branch_id'] !== null));
            $hours = $specialHours[0];
            $open = $this->timeInMinutes($hours['opening_time'] ?? null);
            $close = $this->timeInMinutes($hours['closing_time'] ?? null);
            $start = $this->timeInMinutes($data['start_time']);
            $end = $this->timeInMinutes($data['end_time']);
            if ($open === null || $close === null || $start === null || $end === null || $start < $open || $end > $close) {
                $range = $hours['opening_time'] && $hours['closing_time']
                    ? ' (' . substr($hours['opening_time'], 0, 5) . '–' . substr($hours['closing_time'], 0, 5) . ')'
                    : '';
                $restrictions[] = ['type' => 'special_hours', 'details' => 'Appointment is outside special operating hours: ' . $hours['holiday_name'] . $range . '.'];
            }
        } else {
            $weekday = (int) DateTimeImmutable::createFromFormat('!Y-m-d', $data['appointment_date'])->format('w');
            $schedule = $db->table('clinic_schedules')->where('tenant_id', $tenantId)
                ->where('branch_id', $data['branch_id'])->where('day_of_week', $weekday)->get()->getRowArray();
            if (! $schedule) {
                $restrictions[] = ['type' => 'operating_hours', 'details' => 'No operating hours are configured for this branch on that day.'];
            } elseif ((int) $schedule['is_closed'] === 1) {
                $restrictions[] = ['type' => 'operating_hours', 'details' => 'The clinic is closed on that day of the week.'];
            } else {
                $open = $this->timeInMinutes($schedule['opening_time'] ?? null);
                $close = $this->timeInMinutes($schedule['closing_time'] ?? null);
                $start = $this->timeInMinutes($data['start_time']);
                $end = $this->timeInMinutes($data['end_time']);
                if ($open === null || $close === null || $start === null || $end === null || $start < $open || $end > $close) {
                    $restrictions[] = ['type' => 'operating_hours', 'details' => 'Appointment is outside the branch operating hours.'];
                }
            }
        }

        return $restrictions;
    }

    private function validateOverride(array $data, array $restrictions): array
    {
        $errors = [];
        $canOverride = in_array(session()->get('role'), ['tenant_admin', 'superadmin'], true)
            && (int) session()->get('user_id') > 0;
        if ($data['override_restrictions'] && ! $canOverride) {
            $errors[] = 'Only an authorized administrator can override clinic availability restrictions.';
            return $errors;
        }
        if (! $restrictions) return $errors;
        if (! $data['override_restrictions']) {
            foreach ($restrictions as $restriction) $errors[] = $restriction['details'];
            return $errors;
        }
        if (strlen(trim((string) $data['override_reason'])) < 10) {
            $errors[] = 'Enter an override reason of at least 10 characters.';
        }
        if (strlen((string) $data['override_reason']) > 2000) $errors[] = 'Override reason must be 2,000 characters or fewer.';
        return $errors;
    }

    private function recordOverrides(int $tenantId, int $appointmentId, array $restrictions, string $reason): void
    {
        $model = new AppointmentOverrideLogModel();
        $now = date('Y-m-d H:i:s');
        foreach ($restrictions as $restriction) {
            if ($model->insert([
                'tenant_id' => $tenantId, 'appointment_id' => $appointmentId,
                'restriction_type' => $restriction['type'], 'restriction_details' => $restriction['details'],
                'override_reason' => trim($reason), 'overridden_by' => (int) session()->get('user_id'),
                'overridden_at' => $now,
            ]) === false) throw new \RuntimeException('Could not save the appointment override audit.');
        }
    }

    private function logAppointmentStatus(int $tenantId, int $appointmentId, string $action, ?string $oldStatus, ?string $newStatus, string $details): void
    {
        if (db_connect()->table('appointment_status_logs')->insert([
            'tenant_id' => $tenantId, 'appointment_id' => $appointmentId, 'action' => $action,
            'old_status' => $oldStatus, 'new_status' => $newStatus, 'actor_type' => 'staff',
            'actor_id' => (int) (session()->get('user_id') ?? 0), 'details' => $details,
            'occurred_at' => date('Y-m-d H:i:s'),
        ]) === false) throw new \RuntimeException('Could not record appointment status history.');
    }

    private function timeInMinutes(?string $time): ?int
    {
        if ($time === null || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d/', $time)) return null;
        [$hours, $minutes] = array_map('intval', explode(':', substr($time, 0, 5)));
        return ($hours * 60) + $minutes;
    }

    private function canTransition(string $current, string $next): bool
    {
        if ($current === $next) return true;
        $transitions = [
            'pending' => ['confirmed', 'cancelled', 'no_show', 'rescheduled'],
            'confirmed' => ['checked_in', 'cancelled', 'no_show', 'rescheduled'],
            'checked_in' => ['in_progress', 'cancelled'],
            'in_progress' => ['completed', 'cancelled'],
            'completed' => [], 'cancelled' => [], 'no_show' => [], 'rescheduled' => [],
        ];
        return in_array($next, $transitions[$current] ?? [], true);
    }

    private function statusTimestamps(string $status): array
    {
        $now = date('Y-m-d H:i:s');
        return [
            'cancelled_at' => $status === 'cancelled' ? $now : null,
            'checked_in_at' => $status === 'checked_in' ? $now : null,
            'started_at' => $status === 'in_progress' ? $now : null,
            'completed_at' => $status === 'completed' ? $now : null,
        ];
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
