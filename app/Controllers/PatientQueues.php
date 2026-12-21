<?php

namespace App\Controllers;

use App\Models\AppointmentModel;
use App\Models\ClinicBranchModel;
use App\Models\DoctorProfileModel;
use App\Models\PatientModel;
use App\Models\PatientQueueLogModel;
use App\Models\PatientQueueModel;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

class PatientQueues extends BaseController
{
    use TenantContextTrait;

    private const STATUSES = ['waiting', 'called', 'in_progress', 'completed', 'skipped', 'cancelled'];
    private const TYPES = ['appointment', 'walk_in', 'priority'];
    private const PRIORITIES = ['normal', 'urgent', 'emergency'];

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function checkInForTenant(int $tenantId) { return $this->checkIn($tenantId); }
    public function storeForTenant(int $tenantId) { return $this->store($tenantId); }
    public function showForTenant(int $tenantId, int $queueId) { return $this->show($queueId, $tenantId); }
    public function transitionForTenant(int $tenantId, int $queueId) { return $this->transition($queueId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient queues.');

        $branches = (new ClinicBranchModel())->where('tenant_id', $context['tenantId'])->orderBy('branch_name')->findAll();
        $branchId = trim((string) $this->request->getGet('branch_id'));
        $date = trim((string) $this->request->getGet('date'));
        $status = trim((string) $this->request->getGet('status'));
        if ($date === '' || ! $this->validDate($date)) {
            $branch = $branchId !== '' ? (new ClinicBranchModel())->where('tenant_id', $context['tenantId'])->find((int) $branchId) : null;
            $branch ??= $branches[0] ?? null;
            $date = $branch ? $this->localToday($branch) : date('Y-m-d');
        }

        $model = new PatientQueueModel();
        $builder = $model->select('patient_queues.*, patients.patient_no, patients.first_name AS patient_first_name, patients.last_name AS patient_last_name, doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name, clinic_branches.branch_name, appointments.appointment_no, patient_encounters.id AS encounter_id')
            ->join('patients', 'patients.id = patient_queues.patient_id AND patients.tenant_id = patient_queues.tenant_id')
            ->join('doctor_profiles', 'doctor_profiles.id = patient_queues.doctor_id AND doctor_profiles.tenant_id = patient_queues.tenant_id', 'left')
            ->join('clinic_branches', 'clinic_branches.id = patient_queues.branch_id AND clinic_branches.tenant_id = patient_queues.tenant_id')
            ->join('appointments', 'appointments.id = patient_queues.appointment_id AND appointments.tenant_id = patient_queues.tenant_id', 'left')
            ->join('patient_encounters', 'patient_encounters.queue_id = patient_queues.id AND patient_encounters.tenant_id = patient_queues.tenant_id', 'left')
            ->where('patient_queues.tenant_id', $context['tenantId'])
            ->where('patient_queues.queue_date', $date);
        if (ctype_digit($branchId) && (int) $branchId > 0) $builder->where('patient_queues.branch_id', (int) $branchId);
        if (in_array($status, self::STATUSES, true)) $builder->where('patient_queues.status', $status);
        $queues = $builder->orderBy('patient_queues.queue_number', 'ASC')->paginate(50);

        $waitingQuery = db_connect()->table('patient_queues')->where('tenant_id', $context['tenantId'])
            ->where('queue_date', $date)->where('status', 'waiting')->where('deleted_at', null);
        if (ctype_digit($branchId) && (int) $branchId > 0) $waitingQuery->where('branch_id', (int) $branchId);
        return view('patient_queues/index', [
            'title' => 'Patient queue', 'queues' => $queues, 'pager' => $model->pager,
            'branches' => $branches, 'routeBase' => $context['routeBase'], 'date' => $date,
            'branchId' => $branchId, 'status' => $status, 'statuses' => self::STATUSES,
            'waitingCount' => $waitingQuery->countAllResults(),
        ]);
    }

    public function checkIn(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient check-in.');
        $patientId = (int) $this->request->getGet('patient_id');
        return view('patient_queues/check_in', $this->formData($context, $patientId));
    }

    public function store(?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient check-in.');
        $data = $this->readData();
        $errors = [];
        $appointment = null;
        $branch = null;

        if (! in_array($data['queue_type'], self::TYPES, true)) $errors[] = 'Choose a valid queue type.';
        if (! in_array($data['priority_level'], self::PRIORITIES, true)) $errors[] = 'Choose a valid priority level.';
        if ($data['queue_type'] === 'appointment') {
            if (! is_int($data['appointment_id'])) {
                $errors[] = 'Choose an appointment to check in.';
            } else {
                $appointment = (new AppointmentModel())->where('tenant_id', $context['tenantId'])->find($data['appointment_id']);
                if (! $appointment) {
                    $errors[] = 'Appointment not found for this clinic.';
                } elseif (! in_array($appointment['status'], ['pending', 'confirmed'], true)) {
                    $errors[] = 'Only pending or confirmed appointments can be checked in.';
                } else {
                    $data['patient_id'] = (int) $appointment['patient_id'];
                    $data['branch_id'] = (int) $appointment['branch_id'];
                    $data['doctor_id'] = (int) $appointment['doctor_id'];
                    $branch = (new ClinicBranchModel())->where('tenant_id', $context['tenantId'])->find($data['branch_id']);
                    if (! $branch || $appointment['appointment_date'] !== $this->localToday($branch)) {
                        $errors[] = 'This appointment is not scheduled for today at its clinic branch.';
                    }
                    if ((new PatientQueueModel())->where('tenant_id', $context['tenantId'])
                        ->where('appointment_id', $appointment['id'])->countAllResults() > 0) {
                        $errors[] = 'This appointment has already been checked into the queue.';
                    }
                }
            }
        } else {
            if ($data['appointment_id'] !== null) $errors[] = 'Choose Scheduled appointment as the check-in type when linking an appointment.';
            if (! is_int($data['branch_id'])) $errors[] = 'Choose a clinic branch.';
            else {
                $branch = (new ClinicBranchModel())->where('tenant_id', $context['tenantId'])->find($data['branch_id']);
                if (! $branch || $branch['status'] !== 'active') $errors[] = 'Choose an active clinic branch.';
            }
            if ($data['patient_id'] === 'new') {
                if ($data['new_first_name'] === '' || strlen($data['new_first_name']) > 100) $errors[] = 'First name is required and must be 100 characters or fewer.';
                if ($data['new_last_name'] === '' || strlen($data['new_last_name']) > 100) $errors[] = 'Last name is required and must be 100 characters or fewer.';
                if ($data['new_contact_number'] !== null && strlen($data['new_contact_number']) > 30) $errors[] = 'Contact number must be 30 characters or fewer.';
            } elseif (! is_int($data['patient_id']) || ! (new PatientModel())->where('tenant_id', $context['tenantId'])
                ->where('status', 'active')->find($data['patient_id'])) $errors[] = 'Choose an active patient or register a new walk-in patient.';
            if ($data['doctor_id'] !== null && (! is_int($data['doctor_id']) || ! (new DoctorProfileModel())
                ->where('tenant_id', $context['tenantId'])->where('status', 'active')->find($data['doctor_id']))) {
                $errors[] = 'Choose an active doctor or leave the queue unassigned.';
            }
        }
        if ($data['notes'] !== null && strlen($data['notes']) > 65535) $errors[] = 'Queue notes are too long.';
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $tenantId = $context['tenantId'];
        $queueDate = $this->localToday($branch);
        $now = $this->localNow($branch);
        $db = db_connect();
        $db->transBegin();
        try {
            if ($data['patient_id'] === 'new') {
                $data['patient_id'] = $this->registerWalkInPatient($context['tenantId'], $data);
            }
            $number = PatientQueueModel::nextQueueNumber($tenantId, $data['branch_id'], $queueDate);
            $queue = [
                'tenant_id' => $tenantId, 'branch_id' => $data['branch_id'], 'patient_id' => $data['patient_id'],
                'appointment_id' => $appointment['id'] ?? null, 'doctor_id' => $data['doctor_id'],
                'queue_date' => $queueDate, 'queue_number' => $number['queue_number'], 'queue_code' => $number['queue_code'],
                'queue_type' => $data['queue_type'], 'priority_level' => $data['priority_level'], 'status' => 'waiting',
                'checked_in_at' => $now, 'consultation_room' => $data['consultation_room'], 'notes' => $data['notes'],
                'created_by' => session()->get('user_id') ?: null,
            ];
            $queueId = (new PatientQueueModel())->insert($queue);
            if ($queueId === false) throw new \RuntimeException('Could not create the queue entry.');
            $db->table('patient_queue_logs')->insert([
                'tenant_id' => $tenantId, 'queue_id' => $queueId, 'previous_status' => null,
                'new_status' => 'waiting', 'action_notes' => 'Patient checked in.',
                'performed_by' => session()->get('user_id') ?: null, 'performed_at' => $now,
            ]);

            if ($appointment) {
                $db->table('appointments')->where('tenant_id', $tenantId)->where('id', $appointment['id'])
                    ->whereIn('status', ['pending', 'confirmed'])->update([
                        'status' => 'checked_in', 'checked_in_at' => $now,
                        'updated_by' => session()->get('user_id') ?: null, 'updated_at' => $now,
                    ]);
                if ($db->affectedRows() !== 1) throw new \RuntimeException('The appointment status changed before check-in completed.');
                $db->table('appointment_status_logs')->insert(['tenant_id' => $tenantId, 'appointment_id' => $appointment['id'],
                    'action' => 'status_changed', 'old_status' => $appointment['status'], 'new_status' => 'checked_in', 'actor_type' => 'staff',
                    'actor_id' => (int) (session()->get('user_id') ?? 0), 'details' => 'Patient checked in at the clinic.', 'occurred_at' => $now]);
            }
            if (! $db->transStatus()) throw new \RuntimeException('Could not save the queue entry.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Patient queue check-in failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Check-in could not be completed. Please try again.');
        }
        return redirect()->to($context['routeBase'])->with('success', $number['queue_code'] . ' created for today.');
    }

    public function show(int $queueId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to this queue entry.');
        $queue = db_connect()->table('patient_queues')
            ->select('patient_queues.*, patients.patient_no, patients.first_name AS patient_first_name, patients.last_name AS patient_last_name, clinic_branches.branch_name, doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name, appointments.appointment_no')
            ->join('patients', 'patients.id = patient_queues.patient_id AND patients.tenant_id = patient_queues.tenant_id')
            ->join('clinic_branches', 'clinic_branches.id = patient_queues.branch_id AND clinic_branches.tenant_id = patient_queues.tenant_id')
            ->join('doctor_profiles', 'doctor_profiles.id = patient_queues.doctor_id AND doctor_profiles.tenant_id = patient_queues.tenant_id', 'left')
            ->join('appointments', 'appointments.id = patient_queues.appointment_id AND appointments.tenant_id = patient_queues.tenant_id', 'left')
            ->where('patient_queues.tenant_id', $context['tenantId'])->where('patient_queues.id', $queueId)
            ->where('patient_queues.deleted_at', null)->get()->getRowArray();
        if (! $queue) return redirect()->to($context['routeBase'])->with('error', 'Queue entry not found.');

        $logs = (new PatientQueueLogModel())->where('tenant_id', $context['tenantId'])
            ->where('queue_id', $queueId)->orderBy('performed_at', 'ASC')->findAll();
        $encounter = db_connect()->table('patient_encounters')->where('tenant_id', $context['tenantId'])
            ->where('queue_id', $queueId)->get()->getRowArray();
        return view('patient_queues/show', [
            'title' => 'Queue ' . $queue['queue_code'], 'queue' => $queue, 'logs' => $logs,
            'encounter' => $encounter, 'routeBase' => $context['routeBase'],
        ]);
    }

    public function transition(int $queueId, ?int $requestedTenantId = null)
    {
        $context = $this->tenantContext($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient queues.');
        $status = (string) $this->request->getPost('status');
        $notes = trim((string) $this->request->getPost('action_notes')) ?: null;
        try {
            $changed = (new PatientQueueModel())->transitionStatus(
                $context['tenantId'], $queueId, $status,
                session()->get('user_id') ?: null, $notes
            );
        } catch (Throwable $exception) {
            if ($exception instanceof \InvalidArgumentException) {
                return redirect()->back()->with('error', $exception->getMessage());
            }
            log_message('error', 'Patient queue transition failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Queue status could not be updated. Please try again.');
        }
        return redirect()->to($context['routeBase'])->with('success', $changed ? 'Queue status updated.' : 'Queue status is already set.');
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
                ? "/superadmin/tenants/{$tenantId}/patient-queues" : '/tenant/patient-queues',
        ];
    }

    private function formData(array $context, int $patientId = 0): array
    {
        $tenantId = $context['tenantId'];
        $today = date('Y-m-d');
        $appointments = db_connect()->table('appointments a')
            ->select('a.id, a.appointment_no, a.appointment_date, a.start_time, a.end_time, p.patient_no, p.first_name, p.last_name, d.first_name AS doctor_first_name, d.last_name AS doctor_last_name, b.branch_name')
            ->join('patients p', 'p.id = a.patient_id AND p.tenant_id = a.tenant_id')
            ->join('doctor_profiles d', 'd.id = a.doctor_id AND d.tenant_id = a.tenant_id')
            ->join('clinic_branches b', 'b.id = a.branch_id AND b.tenant_id = a.tenant_id')
            ->where('a.tenant_id', $tenantId)->whereIn('a.status', ['pending', 'confirmed'])
            ->where('a.appointment_date >=', date('Y-m-d', strtotime($today . ' -1 day')))
            ->where('a.appointment_date <=', date('Y-m-d', strtotime($today . ' +1 day')))
            ->orderBy('a.appointment_date')->orderBy('a.start_time')->get()->getResultArray();
        return [
            'title' => 'Patient check-in', 'routeBase' => $context['routeBase'],
            'patientRouteBase' => str_replace('/patient-queues', '/patients', $context['routeBase']),
            'branches' => (new ClinicBranchModel())->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('branch_name')->findAll(),
            'patients' => (new PatientModel())->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('last_name')->orderBy('first_name')->findAll(),
            'doctors' => (new DoctorProfileModel())->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('last_name')->orderBy('first_name')->findAll(),
            'appointments' => $appointments, 'patientId' => $patientId,
            'types' => self::TYPES, 'priorities' => self::PRIORITIES,
        ];
    }

    private function readData(): array
    {
        $data = [];
        foreach (['branch_id', 'patient_id', 'appointment_id', 'doctor_id'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $field === 'patient_id' && $value === 'new'
                ? 'new' : ($value === '' ? null : (ctype_digit($value) ? (int) $value : 0));
        }
        foreach (['queue_type', 'priority_level', 'consultation_room', 'notes', 'new_first_name', 'new_last_name', 'new_contact_number'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['queue_type'] = (string) ($data['queue_type'] ?? '');
        $data['priority_level'] = (string) ($data['priority_level'] ?? '');
        $data['new_first_name'] = trim((string) ($data['new_first_name'] ?? ''));
        $data['new_last_name'] = trim((string) ($data['new_last_name'] ?? ''));
        return $data;
    }

    private function localToday(array $branch): string
    {
        try {
            return (new DateTimeImmutable('now', new DateTimeZone($branch['timezone'] ?: date_default_timezone_get())))->format('Y-m-d');
        } catch (Throwable) {
            return date('Y-m-d');
        }
    }

    private function localNow(array $branch): string
    {
        try {
            return (new DateTimeImmutable('now', new DateTimeZone($branch['timezone'] ?: date_default_timezone_get())))->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return date('Y-m-d H:i:s');
        }
    }

    private function registerWalkInPatient(int $tenantId, array $data): int
    {
        $db = db_connect();
        $db->query('INSERT IGNORE INTO patient_sequences (tenant_id, current_number) VALUES (?, 0)', [$tenantId]);
        $sequence = $db->query(
            'SELECT current_number FROM patient_sequences WHERE tenant_id = ? FOR UPDATE',
            [$tenantId]
        )->getRowArray();
        if (! $sequence) throw new \RuntimeException('Could not allocate a patient number.');
        $nextNumber = (int) $sequence['current_number'] + 1;
        $db->table('patient_sequences')->where('tenant_id', $tenantId)->update(['current_number' => $nextNumber]);
        $patientId = (new PatientModel())->insert([
            'tenant_id' => $tenantId,
            'patient_no' => 'CV-' . str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT),
            'first_name' => $data['new_first_name'], 'last_name' => $data['new_last_name'],
            'contact_number' => $data['new_contact_number'], 'status' => 'active',
            'created_by' => session()->get('user_id') ?: null,
        ]);
        if ($patientId === false || ! $db->transStatus()) throw new \RuntimeException('Could not register the walk-in patient.');
        return (int) $patientId;
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
