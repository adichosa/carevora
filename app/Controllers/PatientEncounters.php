<?php

namespace App\Controllers;

use App\Models\PatientClinicalNoteModel;
use App\Models\EncounterDiagnosisModel;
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
        $encounter = $db->table('patient_encounters')->select('patient_encounters.*, patients.patient_no, patients.first_name AS patient_first_name, patients.last_name AS patient_last_name, patients.birth_date, patients.sex, doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name, clinic_branches.branch_name, appointments.appointment_no, patient_queues.queue_code')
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
            'notes' => $notes, 'diagnoses' => $diagnoses, 'canManageDiagnoses' => $clinician !== null
                && (int) $clinician['id'] === (int) ($encounter['doctor_id'] ?? 0) && $encounter['status'] === 'in_progress',
            'logs' => $logs, 'doctors' => $doctors, 'history' => $history,
            'allergies' => $allergies, 'routeBase' => $context['routeBase'],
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
            if ($appointment['status'] === 'checked_in') $db->table('appointments')->where('tenant_id', $context['tenantId'])->where('id', $appointmentId)->update(['status' => 'in_progress', 'started_at' => $now, 'updated_by' => session()->get('user_id') ?: null]);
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
            if ($encounter['appointment_id']) $db->table('appointments')->where('tenant_id', $context['tenantId'])->where('id', $encounter['appointment_id'])->whereIn('status', ['checked_in', 'in_progress'])->update(['status' => 'completed', 'completed_at' => $now, 'updated_by' => session()->get('user_id') ?: null, 'updated_at' => $now]);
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
        if (! in_array($status, ['provisional', 'confirmed', 'differential'], true)) $errors[] = 'Choose a valid diagnosis status.';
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
}
