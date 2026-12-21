<?php

namespace App\Controllers;

use App\Models\PatientClinicalNoteModel;
use App\Models\EncounterDiagnosisModel;
use App\Models\EncounterTreatmentPlanModel;
use App\Models\EncounterMedicalProcedureModel;
use App\Models\PatientEncounterModel;
use App\Models\PatientVitalSignModel;
use App\Models\DoctorProfileModel;
use DateTimeImmutable;
use Throwable;

class PatientEncounters extends BaseController
{
    use TenantContextTrait;

    private const ENCOUNTER_TYPES = ['consultation', 'follow_up', 'walk_in', 'telemedicine', 'emergency'];
    private const NOTE_TYPES = ['soap', 'history', 'physical_examination', 'progress', 'discharge', 'other'];

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function showForTenant(int $tenantId, int $id) { return $this->show($id, $tenantId); }
    public function startAppointmentForTenant(int $tenantId, int $appointmentId) { return $this->startFromAppointment($appointmentId, $tenantId); }
    public function saveVitalsForTenant(int $tenantId, int $id) { return $this->saveVitals($id, $tenantId); }
    public function assignDoctorForTenant(int $tenantId, int $id) { return $this->assignDoctor($id, $tenantId); }
    public function saveNoteForTenant(int $tenantId, int $id) { return $this->saveNote($id, $tenantId); }
    public function signNoteForTenant(int $tenantId, int $id, int $noteId) { return $this->signNote($id, $noteId, $tenantId); }
    public function amendNoteForTenant(int $tenantId, int $id, int $noteId) { return $this->amendNote($id, $noteId, $tenantId); }
    public function completeForTenant(int $tenantId, int $id) { return $this->complete($id, $tenantId); }
    public function addDiagnosisForTenant(int $tenantId, int $id) { return $this->addDiagnosis($id, $tenantId); }
    public function addTreatmentPlanForTenant(int $tenantId, int $id) { return $this->addTreatmentPlan($id, $tenantId); }
    public function transitionTreatmentPlanForTenant(int $tenantId, int $id, int $planId) { return $this->transitionTreatmentPlan($id, $planId, $tenantId); }
    public function addProcedureForTenant(int $tenantId, int $id) { return $this->addProcedure($id, $tenantId); }
    public function transitionProcedureForTenant(int $tenantId, int $id, int $procedureId) { return $this->transitionProcedure($id, $procedureId, $tenantId); }
    public function correctProcedureForTenant(int $tenantId, int $id, int $procedureId) { return $this->correctProcedure($id, $procedureId, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $model = new PatientEncounterModel();
        $builder = $model->select('patient_encounters.*, patients.patient_no, patients.first_name AS patient_first_name, patients.last_name AS patient_last_name, doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name, clinic_branches.branch_name')
            ->join('patients', 'patients.id = patient_encounters.patient_id AND patients.tenant_id = patient_encounters.tenant_id')
            ->join('doctor_profiles', 'doctor_profiles.id = patient_encounters.doctor_id AND doctor_profiles.tenant_id = patient_encounters.tenant_id', 'left')
            ->join('clinic_branches', 'clinic_branches.id = patient_encounters.branch_id AND clinic_branches.tenant_id = patient_encounters.tenant_id')
            ->where('patient_encounters.tenant_id', $context['tenantId']);
        $status = trim((string) $this->request->getGet('status'));
        $search = trim((string) $this->request->getGet('search'));
        if (in_array($status, ['in_progress', 'completed', 'cancelled'], true)) $builder->where('patient_encounters.status', $status);
        if ($search !== '') $builder->groupStart()->like('patient_encounters.encounter_no', $search)->orLike('patients.patient_no', $search)
            ->orLike('patients.first_name', $search)->orLike('patients.last_name', $search)->groupEnd();
        $encounters = $builder->orderBy('patient_encounters.encounter_date', 'DESC')->orderBy('patient_encounters.started_at', 'DESC')->paginate(15);
        return view('patient_encounters/index', [
            'title' => 'Patient encounters', 'encounters' => $encounters, 'pager' => $model->pager,
            'routeBase' => $context['routeBase'], 'status' => $status, 'search' => $search,
        ]);
    }

    public function show(int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to this patient encounter.');
        $db = db_connect();
        $encounter = $db->table('patient_encounters')->select('patient_encounters.*, patients.patient_no, patients.first_name AS patient_first_name, patients.last_name AS patient_last_name, patients.birth_date, patients.sex, patients.profile_photo_path, doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name, clinic_branches.branch_name, appointments.appointment_no, patient_queues.queue_code')
            ->join('patients', 'patients.id = patient_encounters.patient_id AND patients.tenant_id = patient_encounters.tenant_id')
            ->join('doctor_profiles', 'doctor_profiles.id = patient_encounters.doctor_id AND doctor_profiles.tenant_id = patient_encounters.tenant_id', 'left')
            ->join('clinic_branches', 'clinic_branches.id = patient_encounters.branch_id AND clinic_branches.tenant_id = patient_encounters.tenant_id')
            ->join('appointments', 'appointments.id = patient_encounters.appointment_id AND appointments.tenant_id = patient_encounters.tenant_id', 'left')
            ->join('patient_queues', 'patient_queues.id = patient_encounters.queue_id AND patient_queues.tenant_id = patient_encounters.tenant_id', 'left')
            ->where('patient_encounters.tenant_id', $context['tenantId'])->where('patient_encounters.id', $id)
            ->get()->getRowArray();
        if (! $encounter) return redirect()->to($context['routeBase'])->with('error', 'Patient encounter not found.');
        $vitals = (new PatientVitalSignModel())->where('tenant_id', $context['tenantId'])->where('encounter_id', $id)->orderBy('measured_at', 'DESC')->findAll();
        $notes = (new PatientClinicalNoteModel())->where('tenant_id', $context['tenantId'])->where('encounter_id', $id)->orderBy('created_at', 'DESC')->findAll();
        $diagnoses = (new EncounterDiagnosisModel())->where('tenant_id', $context['tenantId'])->where('encounter_id', $id)
            ->orderBy('diagnosis_type', 'ASC')->orderBy('created_at', 'ASC')->findAll();
        $plans = $db->table('encounter_treatment_plans p')->select('p.*, d.diagnosis_name')
            ->join('encounter_diagnoses d', 'd.id = p.diagnosis_id AND d.tenant_id = p.tenant_id AND d.encounter_id = p.encounter_id', 'left')
            ->where('p.tenant_id', $context['tenantId'])->where('p.encounter_id', $id)->where('p.deleted_at', null)
            ->orderBy('p.created_at', 'DESC')->get()->getResultArray();
        $prescriptions = $db->table('prescriptions')->where('tenant_id', $context['tenantId'])->where('encounter_id', $id)
            ->where('deleted_at', null)->orderBy('prescription_date', 'DESC')->get()->getResultArray();
        foreach ($prescriptions as &$prescription) {
            $prescription['item_count'] = $db->table('prescription_items')->where('tenant_id', $context['tenantId'])
                ->where('prescription_id', $prescription['id'])->where('deleted_at', null)->countAllResults();
            if (in_array($prescription['status'], ['signed', 'partially_fulfilled'], true)
                && $prescription['valid_until'] && $prescription['valid_until'] < date('Y-m-d')) $prescription['display_status'] = 'expired';
            else $prescription['display_status'] = $prescription['status'];
        }
        unset($prescription);
        $diagnosticRequests = $db->table('diagnostic_requests')->where('tenant_id', $context['tenantId'])->where('encounter_id', $id)
            ->orderBy('request_date', 'DESC')->get()->getResultArray();
        foreach ($diagnosticRequests as &$diagnosticRequest) {
            $diagnosticRequest['item_count'] = $db->table('diagnostic_request_items')->where('tenant_id', $context['tenantId'])
                ->where('diagnostic_request_id', $diagnosticRequest['id'])->countAllResults();
        }
        unset($diagnosticRequest);
        $criticalResults = $db->table('diagnostic_critical_alerts a')->select('a.status alert_status,r.id result_id,r.diagnostic_request_id,r.diagnostic_request_item_id,r.status,r.version_number,i.test_name_snapshot,i.test_code_snapshot')
            ->join('diagnostic_results r', 'r.id=a.diagnostic_result_id AND r.tenant_id=a.tenant_id')
            ->join('diagnostic_request_items i', 'i.id=r.diagnostic_request_item_id AND i.tenant_id=r.tenant_id AND i.diagnostic_request_id=r.diagnostic_request_id')
            ->where('a.tenant_id', $context['tenantId'])->where('a.patient_id', $encounter['patient_id'])->where('a.encounter_id', $id)
            ->whereIn('a.status', ['pending', 'acknowledged', 'escalated'])->orderBy('a.created_at', 'DESC')->get()->getResultArray();
        $procedures = $db->table('encounter_medical_procedures p')->select('p.*, d.diagnosis_name, tp.plan_title, performer.first_name AS performer_first_name, performer.last_name AS performer_last_name, assistant.first_name AS assistant_first_name, assistant.last_name AS assistant_last_name')
            ->join('encounter_diagnoses d', 'd.id = p.diagnosis_id AND d.tenant_id = p.tenant_id AND d.encounter_id = p.encounter_id', 'left')
            ->join('encounter_treatment_plans tp', 'tp.id = p.treatment_plan_id AND tp.tenant_id = p.tenant_id AND tp.encounter_id = p.encounter_id', 'left')
            ->join('doctor_profiles performer', 'performer.id = p.performed_by AND performer.tenant_id = p.tenant_id', 'left')
            ->join('doctor_profiles assistant', 'assistant.id = p.assisted_by AND assistant.tenant_id = p.tenant_id', 'left')
            ->where('p.tenant_id', $context['tenantId'])->where('p.encounter_id', $id)->where('p.deleted_at', null)
            ->orderBy('p.created_at', 'DESC')->get()->getResultArray();
        $procedureRevisions = $db->table('encounter_medical_procedure_revisions r')->select('r.*, users.fullname AS corrected_by_name')
            ->join('users', 'users.id = r.corrected_by', 'left')->where('r.tenant_id', $context['tenantId'])->where('r.encounter_id', $id)
            ->orderBy('r.revision_number', 'DESC')->get()->getResultArray();
        $followups = $db->table('patient_followups f')->select("f.*, a.status AS appointment_status, a.appointment_no, CASE WHEN f.status = 'pending' AND f.recommended_date < CURDATE() THEN 'overdue' WHEN f.status = 'scheduled' AND a.status = 'no_show' THEN 'missed' ELSE f.status END AS display_status")
            ->join('appointments a', 'a.id = f.appointment_id AND a.tenant_id = f.tenant_id', 'left')
            ->where('f.tenant_id', $context['tenantId'])->where('f.encounter_id', $id)->where('f.deleted_at', null)
            ->orderBy('f.recommended_date', 'ASC')->get()->getResultArray();
        $followupAppointments = $db->table('appointments')->where('tenant_id', $context['tenantId'])->where('patient_id', $encounter['patient_id'])
            ->where('doctor_id', $encounter['doctor_id'])->where('branch_id', $encounter['branch_id'])->whereIn('status', ['pending', 'confirmed'])->where('appointment_date >=', date('Y-m-d'))
            ->orderBy('appointment_date')->orderBy('start_time')->get()->getResultArray();
        $followupEncounters = $db->table('patient_encounters')->select('patient_encounters.*, appointments.appointment_no')
            ->join('appointments', 'appointments.id = patient_encounters.appointment_id AND appointments.tenant_id = patient_encounters.tenant_id')
            ->where('patient_encounters.tenant_id', $context['tenantId'])->where('patient_encounters.patient_id', $encounter['patient_id'])
            ->where('patient_encounters.doctor_id', $encounter['doctor_id'])->where('patient_encounters.branch_id', $encounter['branch_id'])
            ->where('patient_encounters.status', 'completed')->where('patient_encounters.id !=', $id)
            ->orderBy('patient_encounters.encounter_date', 'DESC')->get()->getResultArray();
        $followupLogs = $db->table('patient_followup_logs l')->select('l.*, users.fullname AS performed_by_name')
            ->join('users', 'users.id = l.performed_by', 'left')->join('patient_followups f', 'f.id = l.followup_id AND f.tenant_id = l.tenant_id')
            ->where('l.tenant_id', $context['tenantId'])->where('f.encounter_id', $id)->orderBy('l.performed_at', 'DESC')->get()->getResultArray();
        $logs = $db->table('patient_encounter_logs')->select('patient_encounter_logs.*, users.fullname AS performed_by_name')
            ->join('users', 'users.id = patient_encounter_logs.performed_by', 'left')
            ->where('patient_encounter_logs.tenant_id', $context['tenantId'])->where('patient_encounter_logs.encounter_id', $id)
            ->orderBy('patient_encounter_logs.performed_at', 'DESC')->get()->getResultArray();
        $doctors = (new DoctorProfileModel())->where('tenant_id', $context['tenantId'])->where('status', 'active')->orderBy('last_name')->findAll();
        $clinician = $this->authorizedClinician($context['tenantId']);
        $history = $db->table('patient_medical_history')->where('tenant_id', $context['tenantId'])->where('patient_id', $encounter['patient_id'])->where('deleted_at', null)->orderBy('created_at', 'DESC')->get()->getResultArray();
        $allergies = $db->table('patient_allergies')->where('tenant_id', $context['tenantId'])->where('patient_id', $encounter['patient_id'])->where('status', 'active')->where('deleted_at', null)->orderBy('allergen')->get()->getResultArray();
        return view('patient_encounters/show', [
            'title' => $encounter['encounter_no'], 'encounter' => $encounter, 'vitals' => $vitals,
            'notes' => $notes, 'diagnoses' => $diagnoses, 'treatmentPlans' => $plans, 'canManageDiagnoses' => $clinician !== null
                && (int) $clinician['id'] === (int) ($encounter['doctor_id'] ?? 0) && $encounter['status'] === 'in_progress',
            'prescriptions' => $prescriptions,
            'diagnosticRequests' => $diagnosticRequests,
            'criticalResults' => $criticalResults,
            'canManageDiagnosticRequests' => $clinician !== null && (int) $clinician['id'] === (int) ($encounter['doctor_id'] ?? 0) && $encounter['status'] === 'in_progress',
            'canManagePrescriptions' => $clinician !== null && (int) $clinician['id'] === (int) ($encounter['doctor_id'] ?? 0) && $encounter['status'] === 'in_progress',
            'logs' => $logs, 'doctors' => $doctors, 'history' => $history,
            'allergies' => $allergies, 'routeBase' => $context['routeBase'],
            'canManageTreatmentPlans' => $clinician !== null && (int) $clinician['id'] === (int) ($encounter['doctor_id'] ?? 0) && $encounter['status'] === 'in_progress',
            'procedures' => $procedures, 'canManageProcedures' => $clinician !== null && (int) $clinician['id'] === (int) ($encounter['doctor_id'] ?? 0) && $encounter['status'] === 'in_progress',
            'canCorrectProcedures' => $clinician !== null && (int) $clinician['id'] === (int) ($encounter['doctor_id'] ?? 0) && in_array($encounter['status'], ['in_progress', 'completed'], true),
            'procedureRevisions' => $procedureRevisions,
            'followups' => $followups, 'followupAppointments' => $followupAppointments, 'followupEncounters' => $followupEncounters,
            'followupLogs' => $followupLogs,
            'canManageFollowups' => $clinician !== null && (int) $clinician['id'] === (int) ($encounter['doctor_id'] ?? 0) && in_array($encounter['status'], ['in_progress', 'completed'], true),
        ]);
    }

    public function startFromAppointment(int $appointmentId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $db = db_connect();
        $appointment = $db->table('appointments')->where('tenant_id', $context['tenantId'])->where('id', $appointmentId)->get()->getRowArray();
        if (! $appointment) return redirect()->to($context['routeBase'])->with('error', 'Appointment not found.');
        $existing = (new PatientEncounterModel())->where('tenant_id', $context['tenantId'])->where('appointment_id', $appointmentId)->first();
        if ($existing) return redirect()->to($context['routeBase'] . '/' . $existing['id']);
        if (! in_array($appointment['status'], ['checked_in', 'in_progress'], true)) {
            return redirect()->back()->with('error', 'Only checked-in appointments can start an encounter.');
        }
        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            $placeholder = 'ENC-' . str_replace('-', '', $appointment['appointment_date']) . '-' . strtoupper(bin2hex(random_bytes(5)));
            $encounterId = (new PatientEncounterModel())->insert([
                'tenant_id' => $context['tenantId'], 'branch_id' => $appointment['branch_id'],
                'patient_id' => $appointment['patient_id'], 'doctor_id' => $appointment['doctor_id'],
                'appointment_id' => $appointmentId, 'queue_id' => null, 'encounter_no' => $placeholder,
                'encounter_type' => 'consultation', 'encounter_date' => $appointment['appointment_date'],
                'status' => 'in_progress', 'started_at' => $now, 'created_by' => session()->get('user_id') ?: null,
            ]);
            if (! $encounterId) throw new \RuntimeException('Could not start the encounter.');
            $number = 'ENC-' . str_replace('-', '', $appointment['appointment_date']) . '-' . str_pad((string) $encounterId, 6, '0', STR_PAD_LEFT);
            $db->table('patient_encounters')->where('tenant_id', $context['tenantId'])->where('id', $encounterId)->update(['encounter_no' => $number]);
            if ($appointment['status'] === 'checked_in') {
                $db->table('appointments')->where('tenant_id', $context['tenantId'])->where('id', $appointmentId)->update(['status' => 'in_progress', 'started_at' => $now, 'updated_by' => session()->get('user_id') ?: null]);
                $db->table('appointment_status_logs')->insert(['tenant_id' => $context['tenantId'], 'appointment_id' => $appointmentId,
                    'action' => 'status_changed', 'old_status' => 'checked_in', 'new_status' => 'in_progress', 'actor_type' => 'staff',
                    'actor_id' => (int) (session()->get('user_id') ?? 0), 'details' => 'Encounter started.', 'occurred_at' => $now]);
            }
            $this->logEncounter($context['tenantId'], (int) $encounterId, null, 'in_progress', 'Encounter started from appointment.', $now);
            if (! $db->transStatus()) throw new \RuntimeException('Could not save the encounter.');
            $db->transCommit();
            return redirect()->to($context['routeBase'] . '/' . $encounterId)->with('success', 'Encounter started.');
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Encounter start failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Encounter could not be started.');
        }
    }

    public function saveVitals(int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $encounter = $this->editableEncounter($id, $context['tenantId']);
        if (! $encounter) return redirect()->back()->with('error', 'Vitals can only be recorded while an encounter is in progress.');
        $fields = ['systolic_bp', 'diastolic_bp', 'heart_rate', 'respiratory_rate', 'temperature', 'oxygen_saturation', 'height', 'weight', 'pain_score'];
        $values = [];
        $errors = [];
        foreach ($fields as $field) {
            $raw = trim((string) $this->request->getPost($field));
            $values[$field] = $raw === '' ? null : (is_numeric($raw) ? (float) $raw : -1);
            if ($values[$field] !== null && $values[$field] < 0) $errors[] = 'Enter a valid number for ' . str_replace('_', ' ', $field) . '.';
        }
        if (array_filter($values, static fn ($v) => $v !== null) === []) $errors[] = 'Enter at least one vital sign.';
        if (($values['oxygen_saturation'] ?? 0) > 100) $errors[] = 'Oxygen saturation cannot exceed 100%. ';
        if (($values['pain_score'] ?? 0) > 10) $errors[] = 'Pain score must be from 0 to 10.';
        $unit = (string) $this->request->getPost('temperature_unit');
        if (! in_array($unit, ['C', 'F'], true)) $errors[] = 'Choose Celsius or Fahrenheit.';
        $notes = trim((string) $this->request->getPost('notes'));
        if (strlen($notes) > 65535) $errors[] = 'Vital sign notes are too long.';
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $height = $values['height']; $weight = $values['weight'];
        $bmi = $height && $weight ? round($weight / (($height / 100) ** 2), 2) : null;
        $now = date('Y-m-d H:i:s');
        (new PatientVitalSignModel())->insert([
            'tenant_id' => $context['tenantId'], 'encounter_id' => $id, 'patient_id' => $encounter['patient_id'],
            'measured_at' => $now, 'systolic_bp' => $values['systolic_bp'], 'diastolic_bp' => $values['diastolic_bp'],
            'heart_rate' => $values['heart_rate'], 'respiratory_rate' => $values['respiratory_rate'],
            'temperature' => $values['temperature'], 'temperature_unit' => $unit, 'oxygen_saturation' => $values['oxygen_saturation'],
            'height' => $height, 'weight' => $weight, 'bmi' => $bmi, 'pain_score' => $values['pain_score'],
            'notes' => $notes ?: null, 'recorded_by' => session()->get('user_id') ?: null,
        ]);
        $this->logEncounter($context['tenantId'], $id, $encounter['status'], 'vitals_recorded', 'Vital signs recorded.', $now);
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Vital signs recorded.');
    }

    public function assignDoctor(int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $encounter = $this->editableEncounter($id, $context['tenantId']);
        $doctorId = (int) $this->request->getPost('doctor_id');
        $doctor = (new DoctorProfileModel())->where('tenant_id', $context['tenantId'])->where('status', 'active')->find($doctorId);
        if (! $encounter || ! $doctor) return redirect()->back()->with('error', 'Choose an active doctor for this encounter.');
        (new PatientEncounterModel())->where('tenant_id', $context['tenantId'])->update($id, ['doctor_id' => $doctorId, 'updated_by' => session()->get('user_id') ?: null]);
        $this->logEncounter($context['tenantId'], $id, $encounter['status'], 'doctor_assigned', 'Encounter assigned to ' . trim($doctor['first_name'] . ' ' . $doctor['last_name']) . '.', date('Y-m-d H:i:s'));
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Doctor assigned.');
    }

    public function saveNote(int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $encounter = $this->editableEncounter($id, $context['tenantId']);
        if (! $encounter) return redirect()->back()->with('error', 'Notes can only be added while an encounter is in progress.');
        if (! $encounter['doctor_id']) return redirect()->back()->with('error', 'Assign a doctor before adding clinical notes.');
        $noteType = (string) $this->request->getPost('note_type');
        if (! in_array($noteType, self::NOTE_TYPES, true)) return redirect()->back()->with('error', 'Choose a valid note type.');
        $data = $this->noteContent();
        if (array_filter($data, static fn ($value) => $value !== null) === []) return redirect()->back()->with('error', 'Enter clinical note content before saving.');
        $chiefComplaint = trim((string) $this->request->getPost('chief_complaint'));
        $encounterType = (string) $this->request->getPost('encounter_type');
        if (! in_array($encounterType, self::ENCOUNTER_TYPES, true)) return redirect()->back()->with('error', 'Choose a valid encounter type.');
        if (strlen($chiefComplaint) > 65535) return redirect()->back()->with('error', 'Chief complaint is too long.');
        foreach ($data as $field => $value) if ($value !== null && strlen($value) > 65535) return redirect()->back()->with('error', ucfirst($field) . ' is too long.');
        $db = db_connect(); $db->transBegin();
        try {
            (new PatientClinicalNoteModel())->insert(array_merge($data, [
                'tenant_id' => $context['tenantId'], 'encounter_id' => $id, 'patient_id' => $encounter['patient_id'],
                'doctor_id' => $encounter['doctor_id'], 'note_type' => $noteType, 'note_status' => 'draft',
            ]));
            $db->table('patient_encounters')->where('tenant_id', $context['tenantId'])->where('id', $id)->update([
                'chief_complaint' => $chiefComplaint ?: $encounter['chief_complaint'], 'encounter_type' => $encounterType,
            ]);
            $this->logEncounter($context['tenantId'], $id, $encounter['status'], 'note_draft', 'Clinical note saved as draft.', date('Y-m-d H:i:s'));
            if (! $db->transStatus()) throw new \RuntimeException('Could not save clinical note.');
            $db->transCommit();
        } catch (Throwable $exception) { $db->transRollback(); log_message('error', 'Clinical note save failed: {message}', ['message' => $exception->getMessage()]); return redirect()->back()->with('error', 'Clinical note could not be saved.'); }
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Clinical note saved as draft.');
    }

    public function signNote(int $id, int $noteId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $encounter = $this->editableEncounter($id, $context['tenantId']);
        $note = (new PatientClinicalNoteModel())->where('tenant_id', $context['tenantId'])->where('encounter_id', $id)->where('note_status', 'draft')->find($noteId);
        if (! $encounter || ! $note) return redirect()->back()->with('error', 'Only a draft on an active encounter can be signed.');
        $now = date('Y-m-d H:i:s');
        $db = db_connect(); $db->transBegin();
        (new PatientClinicalNoteModel())->update($noteId, ['note_status' => 'signed', 'signed_at' => $now, 'signed_by' => session()->get('user_id') ?: null]);
        $this->logEncounter($context['tenantId'], $id, $encounter['status'], 'note_signed', 'Clinical note #' . $noteId . ' signed.', $now);
        if (! $db->transStatus()) { $db->transRollback(); return redirect()->back()->with('error', 'Clinical note could not be signed.'); }
        $db->transCommit();
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Clinical note signed and locked.');
    }

    public function amendNote(int $id, int $noteId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $encounter = (new PatientEncounterModel())->where('tenant_id', $context['tenantId'])->find($id);
        $original = (new PatientClinicalNoteModel())->where('tenant_id', $context['tenantId'])->where('encounter_id', $id)->whereIn('note_status', ['signed', 'amended'])->find($noteId);
        if (! $encounter || ! $original || ! $encounter['doctor_id']) return redirect()->back()->with('error', 'A signed note and assigned doctor are required to create an amendment.');
        $reason = trim((string) $this->request->getPost('amendment_reason'));
        if (strlen($reason) < 10 || strlen($reason) > 2000) return redirect()->back()->withInput()->with('error', 'Amendment reason must be between 10 and 2,000 characters.');
        $data = $this->noteContent();
        if (array_filter($data, static fn ($value) => $value !== null) === []) return redirect()->back()->with('error', 'Enter amendment content before saving.');
        foreach ($data as $field => $value) if ($value !== null && strlen($value) > 65535) return redirect()->back()->with('error', ucfirst($field) . ' is too long.');
        $db = db_connect(); $db->transBegin();
        try {
            (new PatientClinicalNoteModel())->insert(array_merge($data, [
                'tenant_id' => $context['tenantId'], 'encounter_id' => $id, 'patient_id' => $encounter['patient_id'],
                'doctor_id' => $encounter['doctor_id'], 'amends_note_id' => $noteId, 'note_type' => $original['note_type'],
                'amendment_reason' => $reason, 'note_status' => 'amended', 'signed_at' => date('Y-m-d H:i:s'),
                'signed_by' => session()->get('user_id') ?: null,
            ]));
            $this->logEncounter($context['tenantId'], $id, $encounter['status'], 'note_amended', 'Clinical note #' . $noteId . ' amended. Reason: ' . $reason, date('Y-m-d H:i:s'));
            if (! $db->transStatus()) throw new \RuntimeException('Could not create note amendment.');
            $db->transCommit();
        } catch (Throwable $exception) { $db->transRollback(); log_message('error', 'Clinical note amendment failed: {message}', ['message' => $exception->getMessage()]); return redirect()->back()->with('error', 'The amendment could not be saved.'); }
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Amendment added. The original note remains unchanged.');
    }

    public function complete(int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $encounter = $this->editableEncounter($id, $context['tenantId']);
        if (! $encounter) return redirect()->back()->with('error', 'This encounter is already locked or unavailable.');
        $db = db_connect();
        $draftCount = $db->table('patient_clinical_notes')->where('tenant_id', $context['tenantId'])->where('encounter_id', $id)->where('note_status', 'draft')->countAllResults();
        $signedCount = $db->table('patient_clinical_notes')->where('tenant_id', $context['tenantId'])->where('encounter_id', $id)->whereIn('note_status', ['signed', 'amended'])->countAllResults();
        if ($draftCount > 0) return redirect()->back()->with('error', 'Sign or remove draft notes before completing the encounter.');
        if ($signedCount === 0) return redirect()->back()->with('error', 'Add and sign a clinical note before completing the encounter.');
        $disposition = trim((string) $this->request->getPost('disposition'));
        $followUp = trim((string) $this->request->getPost('follow_up_date'));
        if ($disposition !== '' && ! in_array($disposition, ['home', 'admitted', 'referred', 'transferred', 'other'], true)) return redirect()->back()->with('error', 'Choose a valid disposition.');
        if ($followUp !== '' && ! $this->validDate($followUp)) return redirect()->back()->with('error', 'Enter a valid follow-up date.');
        $now = date('Y-m-d H:i:s'); $db->transBegin();
        try {
            $db->table('patient_encounters')->where('tenant_id', $context['tenantId'])->where('id', $id)->where('status', 'in_progress')
                ->update(['status' => 'completed', 'completed_at' => $now, 'disposition' => $disposition ?: null, 'follow_up_date' => $followUp ?: null, 'updated_by' => session()->get('user_id') ?: null]);
            if ($encounter['queue_id']) {
                $db->table('patient_queues')->where('tenant_id', $context['tenantId'])->where('id', $encounter['queue_id'])->where('status', 'in_progress')
                    ->update(['status' => 'completed', 'completed_at' => $now, 'updated_by' => session()->get('user_id') ?: null, 'updated_at' => $now]);
                $db->table('patient_queue_logs')->insert(['tenant_id' => $context['tenantId'], 'queue_id' => $encounter['queue_id'], 'previous_status' => 'in_progress', 'new_status' => 'completed', 'action_notes' => 'Encounter completed.', 'performed_by' => session()->get('user_id') ?: null, 'performed_at' => $now]);
            }
            if ($encounter['appointment_id']) {
                $appointment = $db->table('appointments')->select('id,status')->where('tenant_id', $context['tenantId'])->where('id', $encounter['appointment_id'])->whereIn('status', ['checked_in', 'in_progress'])->get()->getRowArray();
                if ($appointment) {
                    $db->table('appointments')->where('tenant_id', $context['tenantId'])->where('id', $appointment['id'])->update(['status' => 'completed', 'completed_at' => $now, 'updated_by' => session()->get('user_id') ?: null, 'updated_at' => $now]);
                    $db->table('appointment_status_logs')->insert(['tenant_id' => $context['tenantId'], 'appointment_id' => $appointment['id'],
                        'action' => 'status_changed', 'old_status' => $appointment['status'], 'new_status' => 'completed', 'actor_type' => 'staff',
                        'actor_id' => (int) (session()->get('user_id') ?? 0), 'details' => 'Encounter completed.', 'occurred_at' => $now]);
                }
            }
            $this->logEncounter($context['tenantId'], $id, 'in_progress', 'completed', 'Encounter finalized; clinical record locked.', $now);
            if (! $db->transStatus()) throw new \RuntimeException('Could not complete encounter.');
            $db->transCommit();
        } catch (Throwable $exception) { $db->transRollback(); log_message('error', 'Encounter completion failed: {message}', ['message' => $exception->getMessage()]); return redirect()->back()->with('error', 'Encounter could not be completed.'); }
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Encounter completed and locked.');
    }

    public function addDiagnosis(int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $tenantId = $context['tenantId'];
        $encounter = (new PatientEncounterModel())->where('tenant_id', $tenantId)->find($id);
        $clinician = $this->authorizedClinician($tenantId);
        if (! $encounter || $encounter['status'] !== 'in_progress') return redirect()->back()->with('error', 'Diagnoses can only be recorded on an active encounter.');
        if (! $clinician || (int) $clinician['id'] !== (int) ($encounter['doctor_id'] ?? 0)) {
            return redirect()->back()->with('error', 'Only the active clinician assigned to this encounter can record diagnoses.');
        }

        $code = strtoupper(trim((string) $this->request->getPost('diagnosis_code')));
        $codingSystem = strtoupper(trim((string) $this->request->getPost('coding_system')));
        $name = trim((string) $this->request->getPost('diagnosis_name'));
        $type = (string) $this->request->getPost('diagnosis_type');
        $status = (string) $this->request->getPost('diagnosis_status');
        $notes = trim((string) $this->request->getPost('notes'));
        $errors = [];
        if ($code !== '' && (! preg_match('/^[A-Z][0-9][A-Z0-9](?:\.[A-Z0-9]{1,4})?$/', $code) || strlen($code) > 30)) $errors[] = 'Enter a valid ICD-10 code or leave the code blank.';
        if ($name === '' || strlen($name) > 255) $errors[] = 'Diagnosis name is required and must be 255 characters or fewer.';
        if ($codingSystem !== 'ICD-10') $errors[] = 'Choose ICD-10 as the coding system.';
        if (! in_array($type, ['primary', 'secondary'], true)) $errors[] = 'Choose primary or secondary diagnosis.';
        if (! in_array($status, ['provisional', 'confirmed', 'differential', 'ruled_out', 'resolved'], true)) $errors[] = 'Choose a valid diagnosis status.';
        if (strlen($notes) > 65535) $errors[] = 'Diagnosis notes are too long.';
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $db = db_connect();
        $db->transBegin();
        try {
            // Serialize primary-diagnosis changes per encounter to prevent concurrent duplicate primaries.
            $locked = $db->query('SELECT id, status, doctor_id FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$tenantId, $id])->getRowArray();
            if (! $locked || $locked['status'] !== 'in_progress' || (int) $locked['doctor_id'] !== (int) $clinician['id']) {
                throw new \RuntimeException('The encounter changed or is no longer assigned to this clinician.');
            }
            $previousPrimary = null;
            $now = date('Y-m-d H:i:s');
            if ($type === 'primary') {
                $previousPrimary = $db->table('encounter_diagnoses')->where('tenant_id', $tenantId)
                    ->where('encounter_id', $id)->where('diagnosis_type', 'primary')->where('deleted_at', null)
                    ->get()->getRowArray();
                if ($previousPrimary) {
                    $db->table('encounter_diagnoses')->where('tenant_id', $tenantId)->where('id', $previousPrimary['id'])
                        ->update(['diagnosis_type' => 'secondary', 'updated_by' => session()->get('user_id'), 'updated_at' => $now]);
                }
            }
            $diagnosisId = (new EncounterDiagnosisModel())->insert([
                'tenant_id' => $tenantId, 'encounter_id' => $id, 'diagnosis_code' => $code ?: null,
                'coding_system' => $codingSystem, 'diagnosis_name' => $name, 'diagnosis_type' => $type,
                'diagnosis_status' => $status, 'notes' => $notes ?: null,
                'recorded_by' => session()->get('user_id'), 'created_by' => session()->get('user_id'),
            ]);
            if (! $diagnosisId) throw new \RuntimeException('Could not save the diagnosis.');
            $eventText = ($previousPrimary ? 'Primary diagnosis changed from ' . $previousPrimary['diagnosis_name'] . ' to ' : 'Diagnosis recorded: ')
                . $name . ($code ? ' (' . $code . ')' : '') . ', ' . $status . '.';
            $this->logEncounter($tenantId, $id, 'in_progress', 'diagnosis_recorded', $eventText, $now);
            if (! $db->transStatus()) throw new \RuntimeException('Could not record the diagnosis audit history.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Encounter diagnosis save failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'The diagnosis could not be saved. Please retry.');
        }
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Diagnosis recorded.');
    }

    public function addTreatmentPlan(int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $tenantId = $context['tenantId'];
        $encounter = (new PatientEncounterModel())->where('tenant_id', $tenantId)->find($id);
        $clinician = $this->authorizedClinician($tenantId);
        if (! $encounter || $encounter['status'] !== 'in_progress') return redirect()->back()->with('error', 'Treatment plans can only be added to an active encounter.');
        if (! $clinician || (int) $clinician['id'] !== (int) ($encounter['doctor_id'] ?? 0)) return redirect()->back()->with('error', 'Only the active clinician assigned to this encounter can manage treatment plans.');

        $title = trim((string) $this->request->getPost('plan_title'));
        $description = trim((string) $this->request->getPost('treatment_description'));
        $objective = trim((string) $this->request->getPost('treatment_objective'));
        $instructions = trim((string) $this->request->getPost('patient_instructions'));
        $outcome = trim((string) $this->request->getPost('expected_outcome'));
        $type = (string) $this->request->getPost('treatment_type');
        $priority = (string) $this->request->getPost('priority');
        $startDate = trim((string) $this->request->getPost('start_date'));
        $endDate = trim((string) $this->request->getPost('end_date'));
        $diagnosisRaw = trim((string) $this->request->getPost('diagnosis_id'));
        $diagnosisId = $diagnosisRaw === '' ? null : (int) $diagnosisRaw;
        $types = ['medication', 'procedure', 'therapy', 'lifestyle', 'monitoring', 'referral', 'other'];
        $errors = [];
        if ($title === '' || strlen($title) > 255) $errors[] = 'Plan title is required and must be 255 characters or fewer.';
        if ($description === '' || strlen($description) > 65535) $errors[] = 'Treatment description is required.';
        foreach ([$objective, $instructions, $outcome] as $value) if (strlen($value) > 65535) $errors[] = 'Treatment plan text fields must be 65535 characters or fewer.';
        if (! in_array($type, $types, true)) $errors[] = 'Choose a valid treatment type.';
        if (! in_array($priority, ['routine', 'urgent', 'immediate'], true)) $errors[] = 'Choose a valid priority.';
        if (($startDate !== '' && ! $this->validDate($startDate)) || ($endDate !== '' && ! $this->validDate($endDate))) $errors[] = 'Enter valid treatment dates.';
        if ($startDate !== '' && $endDate !== '' && $endDate < $startDate) $errors[] = 'End date cannot precede the start date.';
        if ($diagnosisRaw !== '' && $diagnosisId <= 0) $errors[] = 'Choose a valid encounter diagnosis or leave it blank.';
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $db = db_connect(); $db->transBegin();
        try {
            $locked = $db->query('SELECT id, patient_id, doctor_id, status FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$tenantId, $id])->getRowArray();
            if (! $locked || $locked['status'] !== 'in_progress' || (int) $locked['doctor_id'] !== (int) $clinician['id']) throw new \RuntimeException('Encounter is finalized or no longer assigned to this clinician.');
            if ($diagnosisId !== null && ! $db->table('encounter_diagnoses')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('id', $diagnosisId)->where('deleted_at', null)->countAllResults()) throw new \RuntimeException('The selected diagnosis does not belong to this encounter.');
            $now = date('Y-m-d H:i:s');
            $planId = (new EncounterTreatmentPlanModel())->insert([
                'tenant_id' => $tenantId, 'encounter_id' => $id, 'patient_id' => $locked['patient_id'], 'diagnosis_id' => $diagnosisId,
                'plan_title' => $title, 'treatment_objective' => $objective ?: null, 'treatment_description' => $description,
                'patient_instructions' => $instructions ?: null, 'expected_outcome' => $outcome ?: null,
                'treatment_type' => $type, 'priority' => $priority, 'status' => 'draft', 'start_date' => $startDate ?: null,
                'end_date' => $endDate ?: null, 'created_by' => session()->get('user_id'),
            ]);
            if (! $planId) throw new \RuntimeException('Could not save treatment plan.');
            $this->logEncounter($tenantId, $id, 'in_progress', 'treatment_plan_created', 'Treatment plan added as draft: ' . $title . '.', $now);
            if (! $db->transStatus()) throw new \RuntimeException('Could not record treatment plan audit history.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Encounter treatment plan create failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Treatment plan could not be saved. Check that its diagnosis belongs to this encounter and retry.');
        }
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Treatment plan saved as draft.');
    }

    public function transitionTreatmentPlan(int $id, int $planId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $tenantId = $context['tenantId']; $clinician = $this->authorizedClinician($tenantId);
        $next = (string) $this->request->getPost('status');
        $completion = trim((string) $this->request->getPost('completion_notes'));
        $reason = trim((string) $this->request->getPost('discontinuation_reason'));
        if (! in_array($next, ['active', 'completed', 'discontinued'], true)) return redirect()->back()->with('error', 'Choose a valid treatment plan status.');
        $db = db_connect(); $db->transBegin();
        try {
            $encounter = $db->query('SELECT id, patient_id, doctor_id, status FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$tenantId, $id])->getRowArray();
            if (! $encounter || $encounter['status'] !== 'in_progress' || ! $clinician || (int) $encounter['doctor_id'] !== (int) $clinician['id']) throw new \RuntimeException('Encounter finalized or clinician unauthorized.');
            $plan = $db->table('encounter_treatment_plans')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('patient_id', $encounter['patient_id'])->where('id', $planId)->where('deleted_at', null)->get()->getRowArray();
            if (! $plan || in_array($plan['status'], ['completed', 'discontinued'], true)) throw new \RuntimeException('Plan does not exist or is already closed.');
            if ($next === 'completed' && $completion === '') throw new \RuntimeException('Completion details are required.');
            if ($next === 'discontinued' && $reason === '') throw new \RuntimeException('A discontinuation reason is required.');
            if (strlen($completion) > 65535 || strlen($reason) > 65535) throw new \RuntimeException('Status details are too long.');
            $now = date('Y-m-d H:i:s');
            $changes = ['status' => $next, 'updated_by' => session()->get('user_id'), 'updated_at' => $now];
            if ($next === 'completed') $changes += ['completion_notes' => $completion, 'completed_at' => $now, 'completed_by' => session()->get('user_id')];
            if ($next === 'discontinued') $changes['discontinuation_reason'] = $reason;
            $db->table('encounter_treatment_plans')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('id', $planId)->update($changes);
            $detail = $next === 'completed' ? ' Completion: ' . $completion : ($next === 'discontinued' ? ' Reason: ' . $reason : '');
            $this->logEncounter($tenantId, $id, 'in_progress', 'treatment_plan_' . $next, 'Treatment plan ' . $plan['plan_title'] . ' changed from ' . $plan['status'] . ' to ' . $next . '.' . $detail, $now);
            if (! $db->transStatus()) throw new \RuntimeException('Audit write failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Encounter treatment plan transition failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Treatment plan status could not be changed. Add required details and retry.');
        }
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Treatment plan status updated.');
    }

    public function addProcedure(int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $tenantId = $context['tenantId']; $clinician = $this->authorizedClinician($tenantId);
        $name = trim((string) $this->request->getPost('procedure_name'));
        $code = trim((string) $this->request->getPost('procedure_code'));
        $coding = trim((string) $this->request->getPost('coding_system'));
        $type = (string) $this->request->getPost('procedure_type');
        $priority = (string) $this->request->getPost('priority');
        $description = trim((string) $this->request->getPost('procedure_description'));
        $indication = trim((string) $this->request->getPost('clinical_indication'));
        $notes = trim((string) $this->request->getPost('notes'));
        $diagnosisRaw = trim((string) $this->request->getPost('diagnosis_id'));
        $planRaw = trim((string) $this->request->getPost('treatment_plan_id'));
        $diagnosisId = $diagnosisRaw === '' ? null : (int) $diagnosisRaw;
        $planId = $planRaw === '' ? null : (int) $planRaw;
        $errors = [];
        if ($name === '' || strlen($name) > 255) $errors[] = 'Procedure name is required and must be 255 characters or fewer.';
        if (strlen($code) > 30 || strlen($coding) > 30) $errors[] = 'Procedure code and coding system must be 30 characters or fewer.';
        if (! in_array($type, ['diagnostic', 'therapeutic', 'surgical', 'preventive', 'rehabilitative', 'other'], true)) $errors[] = 'Choose a valid procedure type.';
        if (! in_array($priority, ['routine', 'urgent', 'immediate'], true)) $errors[] = 'Choose a valid priority.';
        foreach ([$description, $indication, $notes] as $value) if (strlen($value) > 65535) $errors[] = 'Procedure text fields are too long.';
        if (($diagnosisRaw !== '' && $diagnosisId <= 0) || ($planRaw !== '' && $planId <= 0)) $errors[] = 'Choose valid linked clinical records or leave them blank.';
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $db = db_connect(); $db->transBegin();
        try {
            $encounter = $db->query('SELECT id, patient_id, doctor_id, status FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$tenantId, $id])->getRowArray();
            if (! $encounter || $encounter['status'] !== 'in_progress' || ! $clinician || (int) $encounter['doctor_id'] !== (int) $clinician['id']) throw new \RuntimeException('Encounter finalized or clinician unauthorized.');
            if ($diagnosisId !== null && ! $db->table('encounter_diagnoses')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('id', $diagnosisId)->where('deleted_at', null)->countAllResults()) throw new \RuntimeException('Diagnosis does not belong to this encounter.');
            if ($planId !== null && ! $db->table('encounter_treatment_plans')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('patient_id', $encounter['patient_id'])->where('id', $planId)->where('deleted_at', null)->countAllResults()) throw new \RuntimeException('Treatment plan does not belong to this encounter and patient.');
            $procedureId = (new EncounterMedicalProcedureModel())->insert([
                'tenant_id' => $tenantId, 'encounter_id' => $id, 'patient_id' => $encounter['patient_id'],
                'diagnosis_id' => $diagnosisId, 'treatment_plan_id' => $planId, 'procedure_code' => $code ?: null,
                'procedure_name' => $name, 'coding_system' => $coding ?: null, 'procedure_type' => $type,
                'procedure_description' => $description ?: null, 'clinical_indication' => $indication ?: null,
                'notes' => $notes ?: null, 'priority' => $priority, 'status' => 'planned',
                'created_by' => session()->get('user_id'),
            ]);
            if (! $procedureId) throw new \RuntimeException('Could not save procedure.');
            $this->logEncounter($tenantId, $id, 'in_progress', 'procedure_planned', 'Procedure planned: ' . $name . '.', date('Y-m-d H:i:s'));
            if (! $db->transStatus()) throw new \RuntimeException('Could not record procedure audit event.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Encounter procedure create failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Procedure could not be saved. Verify linked diagnosis or treatment plan and retry.');
        }
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Procedure planned.');
    }

    public function transitionProcedure(int $id, int $procedureId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $tenantId = $context['tenantId']; $clinician = $this->authorizedClinician($tenantId);
        $next = (string) $this->request->getPost('status');
        $db = db_connect(); $db->transBegin();
        try {
            $encounter = $db->query('SELECT id, doctor_id, status FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$tenantId, $id])->getRowArray();
            if (! $encounter || $encounter['status'] !== 'in_progress' || ! $clinician || (int) $encounter['doctor_id'] !== (int) $clinician['id']) throw new \RuntimeException('Encounter finalized or clinician unauthorized.');
            $procedure = $db->table('encounter_medical_procedures')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('id', $procedureId)->where('deleted_at', null)->get()->getRowArray();
            if (! $procedure) throw new \RuntimeException('Procedure not found.');
            $valid = ['planned' => ['scheduled', 'in_progress', 'cancelled', 'not_performed'], 'scheduled' => ['in_progress', 'cancelled', 'not_performed'], 'in_progress' => ['completed', 'cancelled', 'not_performed']];
            if (! in_array($next, $valid[$procedure['status']] ?? [], true)) throw new \RuntimeException('Invalid procedure status transition.');
            $now = date('Y-m-d H:i:s'); $changes = ['status' => $next, 'updated_by' => session()->get('user_id'), 'updated_at' => $now];
            if ($next === 'scheduled') {
                $scheduled = trim((string) $this->request->getPost('scheduled_at'));
                $scheduled = str_replace('T', ' ', $scheduled);
                if (! $this->validDateTime($scheduled)) throw new \RuntimeException('Enter a valid scheduled time.');
                $changes['scheduled_at'] = $scheduled . (strlen($scheduled) === 16 ? ':00' : '');
            }
            if ($next === 'in_progress') {
                if ($procedure['scheduled_at'] && $now < $procedure['scheduled_at']) throw new \RuntimeException('A scheduled procedure cannot start before its scheduled time.');
                $changes['started_at'] = $now;
            }
            if ($next === 'completed') {
                if (! $procedure['started_at']) throw new \RuntimeException('Start the procedure before completing it.');
                if ($now < $procedure['started_at'] || ($procedure['scheduled_at'] && $procedure['started_at'] < $procedure['scheduled_at'])) throw new \RuntimeException('Procedure timestamps must be chronological.');
                $findings = trim((string) $this->request->getPost('procedure_findings'));
                $outcome = trim((string) $this->request->getPost('procedure_outcome'));
                $complications = trim((string) $this->request->getPost('complications'));
                $instructions = trim((string) $this->request->getPost('post_procedure_instructions'));
                foreach ([$findings, $outcome, $complications, $instructions] as $value) if (strlen($value) > 65535) throw new \RuntimeException('Procedure outcome text is too long.');
                $changes += ['completed_at' => $now, 'performed_by' => $clinician['id'], 'procedure_findings' => $findings ?: null,
                    'procedure_outcome' => $outcome ?: null, 'complications' => $complications ?: null, 'post_procedure_instructions' => $instructions ?: null];
            }
            if (in_array($next, ['cancelled', 'not_performed'], true)) {
                $reason = trim((string) $this->request->getPost('cancellation_reason'));
                if ($reason === '' || strlen($reason) > 65535) throw new \RuntimeException('A reason is required for cancellation or non-performance.');
                $changes['cancellation_reason'] = $reason;
            }
            $db->table('encounter_medical_procedures')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('id', $procedureId)->update($changes);
            $this->logEncounter($tenantId, $id, 'in_progress', 'procedure_' . $next, 'Procedure ' . $procedure['procedure_name'] . ' changed from ' . $procedure['status'] . ' to ' . $next . '.', $now);
            if (! $db->transStatus()) throw new \RuntimeException('Procedure audit write failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Encounter procedure transition failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Procedure status could not be changed. Check the required details and timestamp order.');
        }
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Procedure status updated.');
    }

    public function correctProcedure(int $id, int $procedureId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $tenantId = $context['tenantId']; $clinician = $this->authorizedClinician($tenantId); $db = db_connect(); $db->transBegin();
        try {
            $encounter = $db->query('SELECT id, doctor_id, status FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$tenantId, $id])->getRowArray();
            if (! $encounter || ! in_array($encounter['status'], ['in_progress', 'completed'], true) || ! $clinician || (int) $encounter['doctor_id'] !== (int) $clinician['id']) throw new \RuntimeException('Encounter unavailable or clinician unauthorized.');
            $procedure = $db->table('encounter_medical_procedures')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('id', $procedureId)->where('status', 'completed')->where('deleted_at', null)->get()->getRowArray();
            if (! $procedure) throw new \RuntimeException('Only completed procedures can be corrected.');
            $reason = trim((string) $this->request->getPost('correction_reason'));
            if (strlen($reason) < 10 || strlen($reason) > 2000) throw new \RuntimeException('Correction reason must be 10 to 2000 characters.');
            $fields = ['procedure_findings', 'procedure_outcome', 'complications', 'post_procedure_instructions', 'notes'];
            $previous = []; $corrected = [];
            foreach ($fields as $field) {
                $value = trim((string) $this->request->getPost($field));
                if (strlen($value) > 65535) throw new \RuntimeException('Correction text is too long.');
                $previous[$field] = $procedure[$field]; $corrected[$field] = $value ?: null;
            }
            $revision = (int) $db->table('encounter_medical_procedure_revisions')->selectMax('revision_number')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('procedure_id', $procedureId)->get()->getRow()->revision_number + 1;
            $now = date('Y-m-d H:i:s');
            $db->table('encounter_medical_procedure_revisions')->insert(['tenant_id' => $tenantId, 'encounter_id' => $id, 'procedure_id' => $procedureId,
                'revision_number' => $revision, 'correction_reason' => $reason, 'previous_values' => json_encode($previous),
                'corrected_values' => json_encode($corrected), 'corrected_by' => session()->get('user_id'), 'corrected_at' => $now]);
            $db->table('encounter_medical_procedures')->where('tenant_id', $tenantId)->where('encounter_id', $id)->where('id', $procedureId)->update($corrected + ['updated_by' => session()->get('user_id'), 'updated_at' => $now]);
            $this->logEncounter($tenantId, $id, $encounter['status'], 'procedure_corrected', 'Completed procedure ' . $procedure['procedure_name'] . ' corrected (revision ' . $revision . '): ' . $reason, $now);
            if (! $db->transStatus()) throw new \RuntimeException('Procedure correction audit write failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Encounter procedure correction failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Procedure correction could not be saved. Add a correction reason and retry.');
        }
        return redirect()->to($context['routeBase'] . '/' . $id)->with('success', 'Procedure correction recorded.');
    }

    private function authorizedClinician(int $tenantId): ?array
    {
        $userId = (int) session()->get('user_id');
        if ($userId <= 0) return null;
        return (new DoctorProfileModel())->where('tenant_id', $tenantId)->where('user_id', $userId)
            ->where('status', 'active')->first();
    }

    private function context(?int $requestedTenantId): ?array
    {
        $super = session()->get('role') === 'superadmin';
        $tenantId = $super ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $super && (! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        if (! db_connect()->table('tenants')->where('id', $tenantId)->countAllResults()) return null;
        return ['tenantId' => $tenantId, 'routeBase' => $super && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/patient-encounters" : '/tenant/patient-encounters'];
    }

    private function editableEncounter(int $id, int $tenantId): ?array
    {
        return (new PatientEncounterModel())->where('tenant_id', $tenantId)->where('status', 'in_progress')->find($id);
    }

    private function noteContent(): array
    {
        $content = [];
        foreach (['subjective', 'objective', 'assessment', 'plan', 'examination_findings'] as $field) {
            $content[$field] = trim((string) $this->request->getPost($field)) ?: null;
        }
        return $content;
    }

    private function logEncounter(int $tenantId, int $id, ?string $previous, string $next, string $notes, string $when): void
    {
        db_connect()->table('patient_encounter_logs')->insert([
            'tenant_id' => $tenantId, 'encounter_id' => $id, 'previous_status' => $previous,
            'new_status' => $next, 'action_notes' => $notes, 'performed_by' => session()->get('user_id') ?: null,
            'performed_at' => $when,
        ]);
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function validDateTime(string $dateTime): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $dateTime);
        return $parsed !== false && $parsed->format('Y-m-d H:i') === $dateTime;
    }
}
