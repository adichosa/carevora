<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/** Builds a read-only, tenant-scoped timeline from the patient record tables. */
class PatientTimelineService
{
    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    public function events(int $tenantId, int $patientId, string $patientRouteBase = '/tenant/patients'): array
    {
        $events = [];
        $base = substr($patientRouteBase, 0, -strlen('/patients'));
        $patientUrl = $patientRouteBase . '/' . $patientId;
        $add = static function (array &$events, ?string $date, string $type, string $title, string $summary,
            string $reference, string $url, ?string $actor = null): void {
            if (! $date) return;
            $events[] = ['date' => $date, 'type' => $type, 'title' => $title, 'summary' => $summary,
                'reference' => $reference, 'url' => $url, 'actor' => $actor];
        };
        $query = function (string $table) use ($tenantId, $patientId) {
            $builder = $this->db->table($table)->where('tenant_id', $tenantId)->where('patient_id', $patientId);
            if ($this->db->fieldExists('deleted_at', $table)) $builder->where('deleted_at', null);
            return $builder;
        };
        $has = fn (string $table) => $this->db->tableExists($table);

        $patient = $this->db->table('patients')->where('tenant_id', $tenantId)->where('id', $patientId)->get()->getRowArray();
        if ($patient) $add($events, $patient['created_at'] ?? null, 'registration', 'Patient registered',
            'Patient profile created · ' . $patient['patient_no'], 'Patient #' . $patientId, $patientUrl,
            ! empty($patient['created_by']) ? 'Created by user #' . $patient['created_by'] : null);

        if ($has('appointments')) foreach ($query('appointments')->orderBy('appointment_date', 'DESC')->get()->getResultArray() as $row) {
            $date = trim(($row['appointment_date'] ?? '') . ' ' . ($row['start_time'] ?? ''));
            $add($events, $date, 'appointment', 'Consultation ' . str_replace('_', ' ', $row['status']),
                ($row['appointment_no'] ?? '') . ' · ' . ($row['status'] ?? '') . (! empty($row['reason']) ? ' · ' . $row['reason'] : ''),
                $row['appointment_no'] ?? ('Appointment #' . $row['id']), $base . '/appointments?search=' . rawurlencode($row['appointment_no'] ?? ''),
                ! empty($row['created_by']) ? 'Booked by user #' . $row['created_by'] : null);
        }

        if ($has('patient_encounters')) foreach ($query('patient_encounters')->orderBy('encounter_date', 'DESC')->get()->getResultArray() as $row) {
            $id = (int) $row['id'];
            $vitalsCount = $has('patient_vital_signs') ? $this->db->table('patient_vital_signs')->where('tenant_id', $tenantId)->where('patient_id', $patientId)->where('encounter_id', $id)->countAllResults() : 0;
            $summary = ucwords(str_replace('_', ' ', $row['encounter_type'] ?? 'consultation')) . ' · ' . str_replace('_', ' ', $row['status']);
            if ($vitalsCount) $summary .= ' · Vital signs recorded';
            if (! empty($row['chief_complaint'])) $summary .= ' · ' . $row['chief_complaint'];
            $add($events, ($row['encounter_date'] ?? '') . ' ' . ($row['started_at'] ?? '00:00:00'), 'encounter',
                $row['status'] === 'completed' ? 'Consultation completed' : 'Consultation ' . str_replace('_', ' ', $row['status']),
                $summary, $row['encounter_no'] ?? ('Encounter #' . $id), $base . '/patient-encounters/' . $id,
                ! empty($row['doctor_id']) ? 'Attending clinician #' . $row['doctor_id'] : (! empty($row['created_by']) ? 'Created by user #' . $row['created_by'] : null));
        }

        if ($has('patient_encounter_logs') && $has('patient_encounters')) {
            $logs = $this->db->table('patient_encounter_logs l')->select('l.*, e.id AS source_encounter_id, e.encounter_no')
                ->join('patient_encounters e', 'e.id = l.encounter_id AND e.tenant_id = l.tenant_id')
                ->where('l.tenant_id', $tenantId)->where('e.tenant_id', $tenantId)->where('e.patient_id', $patientId)
                ->orderBy('l.performed_at', 'DESC')->get()->getResultArray();
            foreach ($logs as $row) $add($events, $row['performed_at'], str_starts_with($row['new_status'], 'rx_') ? 'prescription' : 'encounter',
                str_starts_with($row['new_status'], 'rx_') ? 'Prescription access or workflow event' : 'Encounter record updated',
                $row['action_notes'] ?: trim(($row['previous_status'] ?? '') . ' → ' . $row['new_status'], ' →'),
                'Encounter log #' . $row['id'] . ' · ' . $row['encounter_no'], $base . '/patient-encounters/' . $row['source_encounter_id'],
                $row['performed_by'] ? 'Performed by user #' . $row['performed_by'] : null);
        }

        if ($has('patient_vital_signs')) foreach ($query('patient_vital_signs')->orderBy('measured_at', 'DESC')->get()->getResultArray() as $row) {
            $summary = [];
            if ($row['systolic_bp'] !== null) $summary[] = 'BP ' . $row['systolic_bp'] . '/' . $row['diastolic_bp'];
            if ($row['heart_rate'] !== null) $summary[] = 'Pulse ' . $row['heart_rate'];
            if ($row['temperature'] !== null) $summary[] = 'Temperature ' . $row['temperature'] . '°' . $row['temperature_unit'];
            if ($row['oxygen_saturation'] !== null) $summary[] = 'SpO₂ ' . $row['oxygen_saturation'] . '%';
            if ($row['weight'] !== null) $summary[] = 'Weight ' . $row['weight'];
            $encounter = (int) $row['encounter_id'];
            $add($events, $row['measured_at'] ?? null, 'vital_signs', 'Vital signs recorded', implode(' · ', $summary) ?: 'Measurements recorded',
                'Vital record #' . $row['id'], $base . '/patient-encounters/' . $encounter);
        }

        if ($has('patient_clinical_notes')) foreach ($query('patient_clinical_notes')->whereIn('note_status', ['signed', 'amended'])->orderBy('signed_at', 'DESC')->get()->getResultArray() as $row) {
            $amendment = ! empty($row['amends_note_id']);
            $text = trim((string) ($row['assessment'] ?? ''));
            $summary = $amendment ? 'Signed amendment · ' . ($row['amendment_reason'] ?: 'Reason recorded') : 'Signed ' . str_replace('_', ' ', $row['note_type']) . ' note';
            if ($text !== '') $summary .= ' · ' . $text;
            $add($events, $row['signed_at'] ?? $row['created_at'] ?? null, 'encounter', $amendment ? 'Clinical note amended' : 'Clinical note signed',
                $summary, 'Clinical note #' . $row['id'] . ($amendment ? ' · amends #' . $row['amends_note_id'] : ''),
                $base . '/patient-encounters/' . $row['encounter_id'], $row['signed_by'] ? 'Signed by user #' . $row['signed_by'] : null);
        }

        if ($has('prescriptions')) foreach ($query('prescriptions')->orderBy('prescription_date', 'DESC')->get()->getResultArray() as $row) {
            $lines = $has('prescription_items') ? $this->db->table('prescription_items')->select('generic_name, strength, dose, dose_unit, route, frequency')
                ->where('tenant_id', $tenantId)->where('prescription_id', $row['id'])->where('deleted_at', null)->orderBy('id')->get()->getResultArray() : [];
            $summary = implode('; ', array_map(static fn ($line) => $line['generic_name'] . ($line['strength'] ? ' ' . $line['strength'] : '') . ' · ' . $line['dose'] . ($line['dose_unit'] ? ' ' . $line['dose_unit'] : '') . ' · ' . $line['route'] . ' · ' . $line['frequency'], $lines));
            if ($row['clinical_notes']) $summary .= ($summary !== '' ? ' · ' : '') . $row['clinical_notes'];
            $date = $row['signed_at'] ?: ($row['created_at'] ?: $row['prescription_date']);
            $label = $row['status'] === 'draft' ? 'Draft prescription created' : 'Prescription ' . str_replace('_', ' ', $row['status']);
            $add($events, $date, 'prescription', $label, $summary ?: 'No medication details available.', $row['prescription_no'],
                $base . '/patient-encounters/' . $row['encounter_id'] . '/prescriptions/' . $row['id'],
                $row['signed_by'] ? 'Signed by user #' . $row['signed_by'] : 'Created by user #' . $row['created_by']);
        }

        if ($has('encounter_diagnoses') && $has('patient_encounters')) {
            $diagnoses = $this->db->table('encounter_diagnoses d')->select('d.*, e.id AS source_encounter_id')
                ->join('patient_encounters e', 'e.id = d.encounter_id AND e.tenant_id = d.tenant_id')
                ->where('d.tenant_id', $tenantId)->where('e.tenant_id', $tenantId)->where('e.patient_id', $patientId)
                ->where('d.deleted_at', null)->orderBy('d.created_at', 'DESC')->get()->getResultArray();
            foreach ($diagnoses as $row) $add($events, $row['created_at'] ?? null, 'diagnosis', 'Diagnosis documented',
                ucfirst($row['diagnosis_type']) . ' diagnosis · ' . $row['diagnosis_name'] . ' · ' . ucfirst($row['diagnosis_status']),
                'Diagnosis #' . $row['id'], $base . '/patient-encounters/' . $row['source_encounter_id'], $row['recorded_by'] ? 'User #' . $row['recorded_by'] : null);
        }

        if ($has('encounter_treatment_plans')) foreach ($query('encounter_treatment_plans')->where('deleted_at', null)->orderBy('updated_at', 'DESC')->get()->getResultArray() as $row) {
            $add($events, $row['updated_at'] ?? $row['created_at'] ?? null, 'treatment_plan', 'Treatment plan ' . ($row['status'] === 'draft' ? 'created' : 'updated'),
                $row['plan_title'] . ' · ' . ucfirst($row['status']) . (! empty($row['patient_instructions']) ? ' · ' . $row['patient_instructions'] : ''),
                'Treatment plan #' . $row['id'], $base . '/patient-encounters/' . $row['encounter_id'], $row['updated_by'] ? 'Updated by user #' . $row['updated_by'] : ($row['created_by'] ? 'Created by user #' . $row['created_by'] : null));
        }

        if ($has('encounter_medical_procedures')) foreach ($query('encounter_medical_procedures')->where('deleted_at', null)->orderBy('updated_at', 'DESC')->get()->getResultArray() as $row) {
            $add($events, $row['completed_at'] ?? $row['updated_at'] ?? $row['created_at'] ?? null, 'procedure', 'Medical procedure ' . str_replace('_', ' ', $row['status']),
                $row['procedure_name'] . (! empty($row['procedure_findings']) ? ' · ' . $row['procedure_findings'] : '') . (! empty($row['notes']) ? ' · ' . $row['notes'] : ''),
                'Procedure #' . $row['id'], $base . '/patient-encounters/' . $row['encounter_id'], $row['performed_by'] ? 'Performed by clinician #' . $row['performed_by'] : null);
        }
        if ($has('encounter_medical_procedure_revisions') && $has('encounter_medical_procedures')) {
            $revisions = $this->db->table('encounter_medical_procedure_revisions r')->select('r.*, p.patient_id, p.encounter_id, p.procedure_name')
                ->join('encounter_medical_procedures p', 'p.id = r.procedure_id AND p.encounter_id = r.encounter_id AND p.tenant_id = r.tenant_id')
                ->where('r.tenant_id', $tenantId)->where('p.tenant_id', $tenantId)->where('p.patient_id', $patientId)
                ->orderBy('r.corrected_at', 'DESC')->get()->getResultArray();
            foreach ($revisions as $row) $add($events, $row['corrected_at'], 'procedure', 'Procedure record corrected',
                $row['procedure_name'] . ' · ' . $row['correction_reason'], 'Procedure revision #' . $row['revision_number'],
                $base . '/patient-encounters/' . $row['encounter_id'], 'Corrected by user #' . $row['corrected_by']);
        }

        if ($has('patient_followups')) foreach ($query('patient_followups')->where('deleted_at', null)->orderBy('recommended_date', 'DESC')->get()->getResultArray() as $row) {
            $add($events, $row['recommended_date'] ?? null, 'followup', 'Recommended follow-up',
                ucfirst(str_replace('_', ' ', $row['followup_type'])) . ' · ' . $row['followup_reason'] . ' · ' . ucfirst($row['status']),
                $row['followup_no'], $base . '/patient-encounters/' . $row['encounter_id'],
                ! empty($row['created_by']) ? 'Created by user #' . $row['created_by'] : null);
        }

        if ($has('patient_followup_logs') && $has('patient_followups')) {
            $logs = $this->db->table('patient_followup_logs l')->select('l.*, f.patient_id, f.encounter_id, f.followup_no')
                ->join('patient_followups f', 'f.id = l.followup_id AND f.tenant_id = l.tenant_id')
                ->where('l.tenant_id', $tenantId)->where('f.tenant_id', $tenantId)->where('f.patient_id', $patientId)
                ->orderBy('l.performed_at', 'DESC')->get()->getResultArray();
            foreach ($logs as $row) $add($events, $row['performed_at'], 'followup', 'Follow-up ' . $row['action'],
                $row['details'] ?: (($row['old_status'] ?? 'new') . ' → ' . $row['new_status']),
                'Follow-up log #' . $row['id'] . ' · ' . $row['followup_no'], $base . '/patient-encounters/' . $row['encounter_id'],
                $row['performed_by'] ? 'Performed by user #' . $row['performed_by'] : null);
        }

        $sources = [
            ['patient_allergies', 'onset_date', 'allergy', 'Allergy recorded', fn ($r) => $r['allergen'] . ' · ' . ucfirst($r['status']) . (! empty($r['reaction']) ? ' · ' . $r['reaction'] : '')],
            ['patient_medical_history', 'diagnosed_date', 'medical_history', 'Medical history updated', fn ($r) => $r['condition_name'] . ' · ' . ucfirst($r['status'])],
            ['patient_medications', 'start_date', 'medication', 'Medication record', fn ($r) => $r['medication_name'] . (! empty($r['dosage']) ? ' · ' . $r['dosage'] : '') . ' · ' . ucfirst($r['status'])],
            ['patient_documents', 'document_date', 'document', 'Medical document uploaded', fn ($r) => $r['document_title'] . ' · ' . $r['original_filename']],
            ['patient_consents', 'consent_date', 'consent', 'Consent ' , fn ($r) => $r['consent_title'] . ' · ' . ucfirst($r['consent_status'])],
        ];
        foreach ($sources as [$table, $dateField, $type, $title, $description]) {
            if (! $has($table)) continue;
            foreach ($query($table)->orderBy($dateField, 'DESC')->get()->getResultArray() as $row) {
                $date = $row[$dateField] ?? $row['created_at'] ?? null;
                $url = $patientUrl . '/' . ($table === 'patient_documents' ? 'documents' : ($table === 'patient_consents' ? 'consents' : ($table === 'patient_allergies' ? 'allergies' : ($table === 'patient_medications' ? 'medications' : 'medical-history'))));
                $actorId = $row['recorded_by'] ?? $row['uploaded_by'] ?? $row['created_by'] ?? null;
                $add($events, $date, $type, $title . ($table === 'patient_consents' ? ucfirst($row['consent_status']) : ''),
                    $description($row), ucfirst(str_replace('patient_', '', str_replace('_', ' ', $table))) . ' #' . $row['id'], $url,
                    $actorId ? 'Recorded by user #' . $actorId : null);
                if (! empty($row['updated_at']) && ! empty($row['created_at']) && $row['updated_at'] !== $row['created_at']) {
                    $add($events, $row['updated_at'], $type, $title . ' updated', 'Source record updated; current details are available in the linked record.',
                        ucfirst(str_replace('patient_', '', str_replace('_', ' ', $table))) . ' #' . $row['id'], $url,
                        ! empty($row['updated_by']) ? 'Updated by user #' . $row['updated_by'] : null);
                }
                if ($table === 'patient_medications' && ($row['medication_type'] ?? '') === 'prescription') {
                    $add($events, $date, 'prescription', 'Prescription recorded', $description($row), 'Medication #' . $row['id'], $url,
                        $row['prescribing_doctor_id'] ? 'Prescribed by clinician #' . $row['prescribing_doctor_id'] : null);
                }
                if ($table === 'patient_documents' && ($row['document_type'] ?? '') === 'laboratory_result') {
                    $add($events, $date, 'laboratory', 'Laboratory result uploaded', $description($row), 'Document #' . $row['id'], $url,
                        $actorId ? 'Uploaded by user #' . $actorId : null);
                }
                if ($table === 'patient_documents' && ($row['document_type'] ?? '') === 'prescription') {
                    $add($events, $date, 'prescription', 'Prescription document uploaded', $description($row), 'Document #' . $row['id'], $url,
                        $actorId ? 'Uploaded by user #' . $actorId : null);
                }
            }
        }

        usort($events, static fn (array $a, array $b): int => strcmp($b['date'], $a['date']) ?: strcmp($a['type'], $b['type']));
        return $events;
    }
}
