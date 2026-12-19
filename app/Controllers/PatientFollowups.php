<?php

namespace App\Controllers;

use App\Models\DoctorProfileModel;
use App\Models\PatientFollowupModel;
use DateTimeImmutable;
use Throwable;

class PatientFollowups extends BaseController
{
    use TenantContextTrait;

    public function indexForTenant(int $tenantId) { return $this->index($tenantId); }
    public function createForEncounterForTenant(int $tenantId, int $encounterId) { return $this->createForEncounter($encounterId, $tenantId); }
    public function transitionForTenant(int $tenantId, int $id) { return $this->transition($id, $tenantId); }

    public function index(?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient follow-ups.');
        $model = new PatientFollowupModel();
        $builder = $model->select("patient_followups.*, patients.patient_no, patients.first_name AS patient_first_name, patients.last_name AS patient_last_name, doctor_profiles.first_name AS doctor_first_name, doctor_profiles.last_name AS doctor_last_name, clinic_branches.branch_name, appointments.status AS appointment_status, appointments.appointment_no, CASE WHEN patient_followups.status = 'pending' AND patient_followups.recommended_date < CURDATE() THEN 'overdue' WHEN patient_followups.status = 'scheduled' AND appointments.status = 'no_show' THEN 'missed' WHEN patient_followups.status = 'scheduled' AND appointments.status = 'cancelled' THEN 'cancelled' WHEN patient_followups.status = 'scheduled' AND appointments.appointment_date < CURDATE() AND appointments.status IN ('pending','confirmed') THEN 'overdue' ELSE patient_followups.status END AS display_status")
            ->join('patients', 'patients.id = patient_followups.patient_id AND patients.tenant_id = patient_followups.tenant_id')
            ->join('doctor_profiles', 'doctor_profiles.id = patient_followups.doctor_id AND doctor_profiles.tenant_id = patient_followups.tenant_id')
            ->join('clinic_branches', 'clinic_branches.id = patient_followups.branch_id AND clinic_branches.tenant_id = patient_followups.tenant_id')
            ->join('appointments', 'appointments.id = patient_followups.appointment_id AND appointments.tenant_id = patient_followups.tenant_id', 'left')
            ->where('patient_followups.tenant_id', $context['tenantId']);
        $status = trim((string) $this->request->getGet('status'));
        $search = trim((string) $this->request->getGet('search'));
        if (in_array($status, ['pending', 'scheduled', 'completed', 'overdue', 'cancelled', 'missed'], true)) {
            if ($status === 'overdue') $builder->groupStart()->groupStart()->where('patient_followups.status', 'pending')->where('patient_followups.recommended_date <', date('Y-m-d'))->groupEnd()->orGroupStart()->where('patient_followups.status', 'scheduled')->where('appointments.appointment_date <', date('Y-m-d'))->whereIn('appointments.status', ['pending', 'confirmed'])->groupEnd()->groupEnd();
            elseif ($status === 'missed') $builder->groupStart()->where('patient_followups.status', 'missed')->orGroupStart()->where('patient_followups.status', 'scheduled')->where('appointments.status', 'no_show')->groupEnd()->groupEnd();
            elseif ($status === 'cancelled') $builder->groupStart()->where('patient_followups.status', 'cancelled')->orGroupStart()->where('patient_followups.status', 'scheduled')->where('appointments.status', 'cancelled')->groupEnd()->groupEnd();
            else $builder->where('patient_followups.status', $status);
        }
        if ($search !== '') $builder->groupStart()->like('patient_followups.followup_no', $search)->orLike('patients.patient_no', $search)->orLike('patients.first_name', $search)->orLike('patients.last_name', $search)->groupEnd();
        $followups = $builder->orderBy('patient_followups.recommended_date', 'ASC')->paginate(20);
        return view('patient_followups/index', ['title' => 'Patient follow-ups', 'followups' => $followups,
            'pager' => $model->pager, 'routeBase' => $context['routeBase'], 'status' => $status, 'search' => $search]);
    }

    public function createForEncounter(int $encounterId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient encounters.');
        $tenantId = $context['tenantId']; $clinician = $this->authorizedClinician($tenantId); $db = db_connect();
        $type = (string) $this->request->getPost('followup_type');
        $reason = trim((string) $this->request->getPost('followup_reason'));
        $instructions = trim((string) $this->request->getPost('followup_instructions'));
        $date = trim((string) $this->request->getPost('recommended_date'));
        $priority = (string) $this->request->getPost('priority');
        $diagnosisRaw = trim((string) $this->request->getPost('diagnosis_id'));
        $planRaw = trim((string) $this->request->getPost('treatment_plan_id'));
        $diagnosisId = $diagnosisRaw === '' ? null : (int) $diagnosisRaw;
        $planId = $planRaw === '' ? null : (int) $planRaw;
        $errors = [];
        if (! in_array($type, ['routine', 'post_treatment', 'post_procedure', 'lab_review', 'medication_review', 'progress_monitoring', 'other'], true)) $errors[] = 'Choose a valid follow-up type.';
        if ($reason === '' || strlen($reason) > 65535 || strlen($instructions) > 65535) $errors[] = 'Enter a follow-up reason and keep text fields within 65535 characters.';
        if (! $this->validDate($date)) $errors[] = 'Choose a valid recommended date.';
        if (! in_array($priority, ['routine', 'urgent', 'high'], true)) $errors[] = 'Choose a valid follow-up priority.';
        if (($diagnosisRaw !== '' && $diagnosisId <= 0) || ($planRaw !== '' && $planId <= 0)) $errors[] = 'Choose valid related clinical records or leave them blank.';
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $db->transBegin();
        try {
            $encounter = $db->query('SELECT id, tenant_id, branch_id, patient_id, doctor_id, status FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$tenantId, $encounterId])->getRowArray();
            if (! $encounter || ! in_array($encounter['status'], ['in_progress', 'completed'], true) || ! $clinician || (int) $clinician['id'] !== (int) $encounter['doctor_id']) throw new \RuntimeException('Encounter is unavailable or clinician is not assigned.');
            if ($diagnosisId !== null && ! $db->table('encounter_diagnoses')->where('tenant_id', $tenantId)->where('encounter_id', $encounterId)->where('id', $diagnosisId)->where('deleted_at', null)->countAllResults()) throw new \RuntimeException('Diagnosis does not belong to the originating encounter.');
            if ($planId !== null && ! $db->table('encounter_treatment_plans')->where('tenant_id', $tenantId)->where('encounter_id', $encounterId)->where('patient_id', $encounter['patient_id'])->where('id', $planId)->where('deleted_at', null)->countAllResults()) throw new \RuntimeException('Treatment plan does not belong to the originating encounter.');
            $now = date('Y-m-d H:i:s'); $followupNo = 'FU-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $followupId = (new PatientFollowupModel())->insert([
                'tenant_id' => $tenantId, 'branch_id' => $encounter['branch_id'], 'patient_id' => $encounter['patient_id'],
                'doctor_id' => $encounter['doctor_id'], 'encounter_id' => $encounterId, 'diagnosis_id' => $diagnosisId,
                'treatment_plan_id' => $planId, 'followup_no' => $followupNo, 'followup_type' => $type,
                'followup_reason' => $reason, 'followup_instructions' => $instructions ?: null,
                'recommended_date' => $date, 'priority' => $priority, 'status' => 'pending',
                // No communications consent is represented in the current consent model; leave delivery disabled.
                'reminder_enabled' => 0, 'created_by' => session()->get('user_id'),
            ]);
            if (! $followupId) throw new \RuntimeException('Could not save follow-up.');
            $this->audit($tenantId, (int) $followupId, null, 'pending', 'created', 'Recommended for ' . $date . ': ' . $reason, $now);
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Patient follow-up create failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Follow-up could not be saved. Verify linked records and retry.');
        }
        return redirect()->to($context['encounterBase'] . '/' . $encounterId)->with('success', 'Patient follow-up recommended.');
    }

    public function transition(int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to patient follow-ups.');
        $tenantId = $context['tenantId']; $clinician = $this->authorizedClinician($tenantId); $db = db_connect(); $db->transBegin();
        try {
            $followup = $db->table('patient_followups')->where('tenant_id', $tenantId)->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
            if (! $followup || ! $clinician || (int) $clinician['id'] !== (int) $followup['doctor_id']) throw new \RuntimeException('Follow-up not found or clinician unauthorized.');
            $action = (string) $this->request->getPost('action'); $now = date('Y-m-d H:i:s'); $changes = ['updated_by' => session()->get('user_id'), 'updated_at' => $now];
            $details = '';
            if ($action === 'schedule' && $followup['status'] === 'pending') {
                $appointmentId = (int) $this->request->getPost('appointment_id');
                $appointment = $db->table('appointments')->where('tenant_id', $tenantId)->where('id', $appointmentId)->where('patient_id', $followup['patient_id'])->where('doctor_id', $followup['doctor_id'])->where('branch_id', $followup['branch_id'])->whereIn('status', ['pending', 'confirmed'])->get()->getRowArray();
                if (! $appointment) throw new \RuntimeException('Select a valid booked appointment matching the follow-up patient, doctor, and branch.');
                $changes += ['appointment_id' => $appointmentId, 'scheduled_date' => $appointment['appointment_date'], 'status' => 'scheduled'];
                $actionName = 'scheduled'; $details = 'Linked appointment ' . $appointment['appointment_no'] . ' for ' . $appointment['appointment_date'] . '.';
            } elseif ($action === 'complete' && $followup['status'] === 'scheduled') {
                $appointment = $db->table('appointments')->where('tenant_id', $tenantId)->where('id', $followup['appointment_id'])->get()->getRowArray();
                $completedEncounterId = (int) $this->request->getPost('completed_encounter_id');
                $origin = $db->table('patient_encounters')->where('tenant_id', $tenantId)->where('id', $followup['encounter_id'])->get()->getRowArray();
                $completedEncounter = $db->table('patient_encounters')->where('tenant_id', $tenantId)->where('id', $completedEncounterId)->where('patient_id', $followup['patient_id'])->where('doctor_id', $followup['doctor_id'])->where('branch_id', $followup['branch_id'])->where('status', 'completed')->where('id !=', $followup['encounter_id'])->get()->getRowArray();
                if (! $appointment || $appointment['status'] !== 'completed' || ! $origin || ! $completedEncounter || $completedEncounter['encounter_date'] <= $origin['encounter_date'] || (int) $completedEncounter['appointment_id'] !== (int) $appointment['id']) throw new \RuntimeException('Completion requires the booked appointment to be completed and a matching subsequent encounter.');
                $notes = trim((string) $this->request->getPost('completion_notes'));
                if (strlen($notes) > 65535) throw new \RuntimeException('Completion notes are too long.');
                $changes += ['status' => 'completed', 'completed_at' => $now, 'completed_encounter_id' => $completedEncounterId, 'completion_notes' => $notes ?: null];
                $actionName = 'completed'; $details = 'Completed at encounter #' . $completedEncounterId . '.';
            } elseif ($action === 'missed' && $followup['status'] === 'scheduled') {
                $appointment = $db->table('appointments')->where('tenant_id', $tenantId)->where('id', $followup['appointment_id'])->where('status', 'no_show')->get()->getRowArray();
                if (! $appointment) throw new \RuntimeException('The linked appointment must be marked no-show before the follow-up can be marked missed.');
                $changes['status'] = 'missed'; $actionName = 'missed'; $details = 'Linked appointment ' . $appointment['appointment_no'] . ' was marked no-show.';
            } elseif ($action === 'cancel' && in_array($followup['status'], ['pending', 'scheduled', 'overdue'], true)) {
                $reason = trim((string) $this->request->getPost('cancellation_reason'));
                if ($reason === '' || strlen($reason) > 65535) throw new \RuntimeException('A cancellation reason is required.');
                $changes += ['status' => 'cancelled', 'cancelled_at' => $now, 'cancelled_by' => session()->get('user_id'), 'cancellation_reason' => $reason];
                $actionName = 'cancelled'; $details = $reason;
            } else throw new \RuntimeException('This follow-up action is not allowed for its current status.');
            $db->table('patient_followups')->where('tenant_id', $tenantId)->where('id', $id)->update($changes);
            $this->audit($tenantId, $id, $followup['status'], $changes['status'], $actionName, $details, $now);
            if (! $db->transStatus()) throw new \RuntimeException('Follow-up audit write failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Patient follow-up update failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Follow-up could not be updated. Verify the appointment, attendance, and required details.');
        }
        return redirect()->to($context['encounterBase'] . '/' . $followup['encounter_id'])->with('success', 'Follow-up updated.');
    }

    private function audit(int $tenantId, int $id, ?string $old, string $new, string $action, string $details, string $when): void
    {
        db_connect()->table('patient_followup_logs')->insert(['tenant_id' => $tenantId, 'followup_id' => $id, 'old_status' => $old,
            'new_status' => $new, 'action' => $action, 'details' => $details, 'performed_by' => session()->get('user_id') ?: null, 'performed_at' => $when]);
    }

    private function authorizedClinician(int $tenantId): ?array
    {
        $userId = (int) session()->get('user_id');
        return $userId > 0 ? (new DoctorProfileModel())->where('tenant_id', $tenantId)->where('user_id', $userId)->where('status', 'active')->first() : null;
    }

    private function context(?int $requestedTenantId): ?array
    {
        $super = session()->get('role') === 'superadmin';
        $tenantId = $super ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $super && (! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        if (! db_connect()->table('tenants')->where('id', $tenantId)->countAllResults()) return null;
        $base = $super && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}" : '/tenant';
        return ['tenantId' => $tenantId, 'routeBase' => $base . '/patient-followups', 'encounterBase' => $base . '/patient-encounters'];
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
