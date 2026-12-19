<?php

namespace App\Controllers;

use App\Models\DoctorProfileModel;
use App\Models\PrescriptionItemModel;
use App\Models\PrescriptionModel;
use App\Models\PatientMedicationModel;
use DateTimeImmutable;
use Throwable;

class Prescriptions extends BaseController
{
    use TenantContextTrait;

    public function newForTenant(int $tenantId, int $encounterId) { return $this->new($encounterId, $tenantId); }
    public function createForTenant(int $tenantId, int $encounterId) { return $this->create($encounterId, $tenantId); }
    public function showForTenant(int $tenantId, int $encounterId, int $id) { return $this->show($encounterId, $id, $tenantId); }
    public function printForTenant(int $tenantId, int $encounterId, int $id) { return $this->print($encounterId, $id, $tenantId); }
    public function editForTenant(int $tenantId, int $encounterId, int $id) { return $this->edit($encounterId, $id, $tenantId); }
    public function updateForTenant(int $tenantId, int $encounterId, int $id) { return $this->update($encounterId, $id, $tenantId); }
    public function signForTenant(int $tenantId, int $encounterId, int $id) { return $this->sign($encounterId, $id, $tenantId); }
    public function cancelForTenant(int $tenantId, int $encounterId, int $id) { return $this->cancel($encounterId, $id, $tenantId); }
    public function fulfillForTenant(int $tenantId, int $encounterId, int $id) { return $this->fulfill($encounterId, $id, $tenantId); }
    public function startMedicationForTenant(int $tenantId, int $encounterId, int $id, int $itemId) { return $this->startMedication($encounterId, $id, $itemId, $tenantId); }

    public function new(int $encounterId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $encounter = $context ? $this->encounter($context['tenantId'], $encounterId) : null;
        if (! $encounter || ! $this->canPrescribe($context['tenantId'], $encounter)) return redirect()->to('/')->with('error', 'Only the active doctor assigned to an in-progress encounter can prescribe.');
        return view('prescriptions/form', $this->formData($context, $encounter, null, []));
    }

    public function create(int $encounterId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $encounter = $context ? $this->encounter($context['tenantId'], $encounterId) : null;
        if (! $encounter || ! $this->canPrescribe($context['tenantId'], $encounter)) return redirect()->to('/')->with('error', 'Only the active doctor assigned to an in-progress encounter can prescribe.');
        [$header, $items, $errors] = $this->readForm();
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $db = db_connect(); $db->transBegin();
        try {
            $locked = $db->query('SELECT id, status, patient_id, branch_id, doctor_id FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $encounterId])->getRowArray();
            $clinician = $this->authorizedClinician($context['tenantId']);
            if (! $locked || $locked['status'] !== 'in_progress' || ! $clinician || (int) $locked['doctor_id'] !== (int) $clinician['id']) throw new \RuntimeException('Encounter is no longer eligible for prescribing.');
            $now = date('Y-m-d H:i:s');
            $number = 'RX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $prescriptionId = (new PrescriptionModel())->insert([
                'tenant_id' => $context['tenantId'], 'branch_id' => $locked['branch_id'], 'patient_id' => $locked['patient_id'],
                'encounter_id' => $encounterId, 'doctor_id' => $locked['doctor_id'], 'prescription_no' => $number,
                'prescription_date' => $now, 'valid_until' => $header['valid_until'], 'status' => 'draft',
                'clinical_notes' => $header['clinical_notes'], 'pharmacy_notes' => $header['pharmacy_notes'],
                'created_by' => session()->get('user_id'),
            ]);
            if (! $prescriptionId) throw new \RuntimeException('Could not save prescription.');
            $this->insertItems($context['tenantId'], (int) $prescriptionId, $items);
            $this->logEncounter($context['tenantId'], $encounterId, 'rx_created', 'Draft prescription ' . $number . ' created.', $now);
            if (! $db->transStatus()) throw new \RuntimeException('Prescription save failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Prescription creation failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Prescription could not be created. Please review the medication details and retry.');
        }
        return redirect()->to($context['encounterBase'] . '/' . $encounterId . '/prescriptions/' . $prescriptionId)->with('success', 'Draft prescription created.');
    }

    public function show(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to prescriptions.');
        $encounter = $this->encounter($context['tenantId'], $encounterId);
        $prescription = (new PrescriptionModel())->where('tenant_id', $context['tenantId'])->where('encounter_id', $encounterId)->find($id);
        if (! $encounter || ! $prescription) return redirect()->to($context['encounterBase'] . '/' . $encounterId)->with('error', 'Prescription not found.');
        $items = (new PrescriptionItemModel())->where('tenant_id', $context['tenantId'])->where('prescription_id', $id)->orderBy('id')->findAll();
        foreach ($items as &$item) {
            $linkedMedication = db_connect()->table('patient_medications')->select('id')->where('tenant_id', $context['tenantId'])
                ->where('prescription_item_id', $item['id'])->where('deleted_at', null)->get()->getRowArray();
            $item['patient_medication_id'] = $linkedMedication['id'] ?? null;
        }
        unset($item);
        $allergies = db_connect()->table('patient_allergies')->where('tenant_id', $context['tenantId'])->where('patient_id', $prescription['patient_id'])
            ->whereIn('status', ['active', 'unconfirmed'])->where('deleted_at', null)->orderBy('severity', 'DESC')->get()->getResultArray();
        $clinician = $this->authorizedClinician($context['tenantId']);
        $isPrescriber = $clinician && (int) $clinician['id'] === (int) $prescription['doctor_id'];
        $canManage = $isPrescriber || session()->get('role') === 'tenant_admin';
        $displayStatus = in_array($prescription['status'], ['signed', 'partially_fulfilled'], true)
            && $prescription['valid_until'] && $prescription['valid_until'] < date('Y-m-d') ? 'expired' : $prescription['status'];
        if ($displayStatus === 'expired') {
            db_connect()->table('prescriptions')->where('tenant_id', $context['tenantId'])->where('id', $id)
                ->whereIn('status', ['signed', 'partially_fulfilled'])->update(['status' => 'expired', 'updated_at' => date('Y-m-d H:i:s')]);
            $prescription['status'] = 'expired';
            if (db_connect()->affectedRows() > 0) $this->logEncounter($context['tenantId'], $encounterId, 'rx_expired', 'Prescription ' . $prescription['prescription_no'] . ' expired on ' . $prescription['valid_until'] . '.', date('Y-m-d H:i:s'));
        }
        $this->logEncounter($context['tenantId'], $encounterId, 'rx_accessed', 'Prescription ' . $prescription['prescription_no'] . ' viewed by user #' . session()->get('user_id') . '.', date('Y-m-d H:i:s'));
        return view('prescriptions/show', ['title' => 'Prescription ' . $prescription['prescription_no'], 'encounter' => $encounter,
            'prescription' => $prescription, 'items' => $items, 'allergies' => $allergies, 'routeBase' => $context['encounterBase'],
            'canManage' => $canManage, 'isPrescriber' => (bool) $isPrescriber, 'displayStatus' => $displayStatus]);
    }

    public function print(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        if (! $context) return redirect()->to('/')->with('error', 'You do not have access to prescriptions.');
        $encounter = $this->encounter($context['tenantId'], $encounterId);
        $prescription = $this->getPrescription($context['tenantId'], $encounterId, $id);
        if (! $encounter || ! $prescription) return redirect()->to($context['encounterBase'] . '/' . $encounterId)->with('error', 'Prescription not found.');
        if ($prescription['status'] === 'draft') return redirect()->to($context['encounterBase'] . '/' . $encounterId . '/prescriptions/' . $id)->with('error', 'Only signed prescriptions can be printed.');
        $items = (new PrescriptionItemModel())->where('tenant_id', $context['tenantId'])->where('prescription_id', $id)->orderBy('id')->findAll();
        $branch = db_connect()->table('clinic_branches')->select('branch_name')->where('tenant_id', $context['tenantId'])->where('id', $encounter['branch_id'])->get()->getRowArray();
        $clinic = db_connect()->table('clinic_profiles')->select('clinic_name')->where('tenant_id', $context['tenantId'])->get()->getRowArray();
        $displayStatus = in_array($prescription['status'], ['signed', 'partially_fulfilled'], true)
            && $prescription['valid_until'] && $prescription['valid_until'] < date('Y-m-d') ? 'expired' : $prescription['status'];
        $this->logEncounter($context['tenantId'], $encounterId, 'rx_printed', 'Prescription ' . $prescription['prescription_no'] . ' print view opened by user #' . session()->get('user_id') . '.', date('Y-m-d H:i:s'));
        return view('prescriptions/print', ['prescription' => $prescription, 'encounter' => $encounter, 'items' => $items,
            'branch' => $branch, 'clinic' => $clinic, 'displayStatus' => $displayStatus]);
    }

    public function edit(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $encounter = $context ? $this->encounter($context['tenantId'], $encounterId) : null;
        $prescription = $context ? (new PrescriptionModel())->where('tenant_id', $context['tenantId'])->where('encounter_id', $encounterId)->find($id) : null;
        if (! $encounter || ! $prescription || $prescription['status'] !== 'draft' || ! $this->canPrescribe($context['tenantId'], $encounter) || (int) $prescription['doctor_id'] !== (int) $this->authorizedClinician($context['tenantId'])['id']) {
            return redirect()->to($context['encounterBase'] ?? '/')->with('error', 'Only the assigned prescriber can edit a draft prescription.');
        }
        $items = (new PrescriptionItemModel())->where('tenant_id', $context['tenantId'])->where('prescription_id', $id)->orderBy('id')->findAll();
        return view('prescriptions/form', $this->formData($context, $encounter, $prescription, $items));
    }

    public function update(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $encounter = $context ? $this->encounter($context['tenantId'], $encounterId) : null;
        $clinician = $context ? $this->authorizedClinician($context['tenantId']) : null;
        $model = new PrescriptionModel();
        $prescription = $context ? $model->where('tenant_id', $context['tenantId'])->where('encounter_id', $encounterId)->find($id) : null;
        if (! $encounter || ! $prescription || ! $clinician || (int) $clinician['id'] !== (int) $prescription['doctor_id'] || $prescription['status'] !== 'draft') return redirect()->back()->with('error', 'Only the original prescriber can edit a draft prescription.');
        [$header, $items, $errors] = $this->readForm();
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $db = db_connect(); $db->transBegin();
        try {
            $locked = $db->query('SELECT id, status FROM prescriptions WHERE tenant_id = ? AND encounter_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $encounterId, $id])->getRowArray();
            if (! $locked || $locked['status'] !== 'draft') throw new \RuntimeException('Prescription is no longer editable.');
            $model->update($id, $header + ['updated_by' => session()->get('user_id')]);
            $db->table('prescription_items')->where('tenant_id', $context['tenantId'])->where('prescription_id', $id)->delete();
            $this->insertItems($context['tenantId'], $id, $items);
            $this->logEncounter($context['tenantId'], $encounterId, 'rx_updated', 'Draft prescription ' . $prescription['prescription_no'] . ' updated.', date('Y-m-d H:i:s'));
            if (! $db->transStatus()) throw new \RuntimeException('Prescription update failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Prescription update failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Draft prescription could not be updated.');
        }
        return redirect()->to($context['encounterBase'] . '/' . $encounterId . '/prescriptions/' . $id)->with('success', 'Draft prescription updated.');
    }

    public function sign(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId); $clinician = $context ? $this->authorizedClinician($context['tenantId']) : null;
        if (! $context || ! $clinician || ! $this->request->getPost('allergies_reviewed')) return redirect()->back()->with('error', 'The assigned prescriber must review the patient allergy list before signing.');
        $db = db_connect(); $db->transBegin();
        try {
            $prescription = $db->query('SELECT * FROM prescriptions WHERE tenant_id = ? AND encounter_id = ? AND id = ? AND deleted_at IS NULL FOR UPDATE', [$context['tenantId'], $encounterId, $id])->getRowArray();
            if (! $prescription || $prescription['status'] !== 'draft' || (int) $prescription['doctor_id'] !== (int) $clinician['id']) throw new \RuntimeException('Prescription is unavailable or not assigned to this prescriber.');
            if ($prescription['valid_until'] && $prescription['valid_until'] < date('Y-m-d')) throw new \RuntimeException('An expired draft cannot be signed. Update its validity date first.');
            $items = $db->query('SELECT * FROM prescription_items WHERE tenant_id = ? AND prescription_id = ? AND deleted_at IS NULL FOR UPDATE', [$context['tenantId'], $id])->getResultArray();
            if (! $items) throw new \RuntimeException('Add at least one medication item before signing.');
            foreach ($items as $itemIndex => $item) {
                if (! $this->validStoredItem($item)) throw new \RuntimeException('Every medication item must have complete prescribing details.');
                if (!empty($item['formulation_id'])) {
                    $selection=$this->catalogSelection((int)$item['formulation_id'], $item['brand_formulation_id'] ? (int)$item['brand_formulation_id'] : null);
                    if (!$selection || (int)$selection['medication_id'] !== (int)$item['medication_id']) throw new \RuntimeException('A selected catalog item became inactive or invalid. Update this draft to an active formulation before signing.');
                    $item['ingredient_snapshot']=json_encode($selection['ingredients'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                    $items[$itemIndex]=$item;
                    $db->table('prescription_items')->where('tenant_id',$context['tenantId'])->where('id',$item['id'])->update(['ingredient_snapshot'=>$item['ingredient_snapshot'],'updated_by'=>session()->get('user_id'),'updated_at'=>date('Y-m-d H:i:s')]);
                }
            }
            $allergies = $db->query("SELECT * FROM patient_allergies WHERE tenant_id = ? AND patient_id = ? AND status IN ('active', 'unconfirmed') AND deleted_at IS NULL FOR UPDATE", [$context['tenantId'], $prescription['patient_id']])->getResultArray();
            $matches = $this->allergyNameMatches($allergies, $items);
            if ($matches) throw new \RuntimeException('Potential medication and allergy name match: ' . implode(', ', $matches) . '. Resolve the potential conflict before signing.');
            $now = date('Y-m-d H:i:s');
            $db->table('prescriptions')->where('tenant_id', $context['tenantId'])->where('id', $id)->update([
                'status' => 'signed', 'signed_at' => $now, 'signed_by' => session()->get('user_id'),
                'allergy_reviewed_at' => $now, 'allergy_reviewed_by' => session()->get('user_id'),
                'updated_by' => session()->get('user_id'), 'updated_at' => $now,
            ]);
            $this->logEncounter($context['tenantId'], $encounterId, 'rx_signed', 'Prescription ' . $prescription['prescription_no'] . ' signed after allergy review.', $now);
            if (! $db->transStatus()) throw new \RuntimeException('Prescription signing failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Prescription signing failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', $exception->getMessage());
        }
        return redirect()->to($context['encounterBase'] . '/' . $encounterId . '/prescriptions/' . $id)->with('success', 'Prescription signed and locked.');
    }

    public function cancel(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId); $prescription = $context ? $this->getPrescription($context['tenantId'], $encounterId, $id) : null;
        if (! $context || ! $prescription || ! $this->canCancelOrFulfill($context['tenantId'], $prescription)) return redirect()->back()->with('error', 'You are not authorized to cancel this prescription.');
        $reason = trim((string) $this->request->getPost('cancellation_reason'));
        if ($reason === '' || strlen($reason) > 65535) return redirect()->back()->with('error', 'A cancellation reason is required.');
        $db = db_connect(); $db->transBegin();
        try {
            $locked = $db->query('SELECT id, status, valid_until FROM prescriptions WHERE tenant_id = ? AND encounter_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $encounterId, $id])->getRowArray();
            if (! $locked || ! in_array($locked['status'], ['draft', 'signed', 'partially_fulfilled'], true)
                || (in_array($locked['status'], ['signed', 'partially_fulfilled'], true) && $locked['valid_until'] && $locked['valid_until'] < date('Y-m-d'))) throw new \RuntimeException('This prescription cannot be cancelled.');
            $now = date('Y-m-d H:i:s');
            db_connect()->table('prescriptions')->where('tenant_id', $context['tenantId'])->where('id', $id)->update([
                'status' => 'cancelled', 'cancelled_at' => $now, 'cancelled_by' => session()->get('user_id'),
                'cancellation_reason' => $reason, 'updated_by' => session()->get('user_id'), 'updated_at' => $now,
            ]);
            $this->logEncounter($context['tenantId'], $encounterId, 'rx_cancelled', 'Prescription ' . $prescription['prescription_no'] . ' cancelled: ' . $reason, $now);
            if (! $db->transStatus()) throw new \RuntimeException('Prescription cancellation failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Prescription cancellation failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Prescription could not be cancelled.');
        }
        return redirect()->to($context['encounterBase'] . '/' . $encounterId . '/prescriptions/' . $id)->with('success', 'Prescription cancelled.');
    }

    public function fulfill(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId); $prescription = $context ? $this->getPrescription($context['tenantId'], $encounterId, $id) : null;
        if (! $context || ! $prescription || ! $this->canCancelOrFulfill($context['tenantId'], $prescription)) return redirect()->back()->with('error', 'You are not authorized to record dispensing for this prescription.');
        $itemId = (int) $this->request->getPost('item_id'); $amount = trim((string) $this->request->getPost('dispense_quantity'));
        if (! is_numeric($amount) || (float) $amount <= 0) return redirect()->back()->with('error', 'Enter a positive dispensed quantity.');
        $db = db_connect(); $db->transBegin();
        try {
            $header = $db->query('SELECT id, status, valid_until FROM prescriptions WHERE tenant_id = ? AND encounter_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $encounterId, $id])->getRowArray();
            $item = $db->query('SELECT * FROM prescription_items WHERE tenant_id = ? AND prescription_id = ? AND id = ? AND deleted_at IS NULL FOR UPDATE', [$context['tenantId'], $id, $itemId])->getRowArray();
            if (! $header || ! in_array($header['status'], ['signed', 'partially_fulfilled'], true) || ($header['valid_until'] && $header['valid_until'] < date('Y-m-d')) || ! $item || $item['status'] !== 'active') throw new \RuntimeException('Only active items on a valid signed prescription can be dispensed.');
            $newQuantity = round((float) $item['dispensed_quantity'] + (float) $amount, 2);
            if ($newQuantity > (float) $item['quantity']) throw new \RuntimeException('Dispensed quantity cannot exceed the prescribed quantity for this item.');
            $now = date('Y-m-d H:i:s');
            $db->table('prescription_items')->where('tenant_id', $context['tenantId'])->where('id', $itemId)->update([
                'dispensed_quantity' => $newQuantity, 'dispensed_at' => $now, 'dispensed_by' => session()->get('user_id'),
                'updated_by' => session()->get('user_id'), 'updated_at' => $now,
            ]);
            $remaining = $db->table('prescription_items')->where('tenant_id', $context['tenantId'])->where('prescription_id', $id)->where('status', 'active')->where('deleted_at', null)->get()->getResultArray();
            $complete = count($remaining) > 0;
            foreach ($remaining as $line) if ((float) $line['dispensed_quantity'] < (float) $line['quantity']) $complete = false;
            $status = $complete ? 'fulfilled' : 'partially_fulfilled';
            $db->table('prescriptions')->where('tenant_id', $context['tenantId'])->where('id', $id)->update([
                'status' => $status, 'fulfilled_at' => $complete ? $now : null, 'fulfilled_by' => $complete ? session()->get('user_id') : null,
                'updated_by' => session()->get('user_id'), 'updated_at' => $now,
            ]);
            $this->logEncounter($context['tenantId'], $encounterId, $complete ? 'rx_fulfilled' : 'rx_partially_fulfilled',
                'Dispensed ' . $amount . ' ' . ($item['quantity_unit'] ?: 'units') . ' of ' . $item['generic_name'] . ' (' . $newQuantity . '/' . $item['quantity'] . ').', $now);
            if (! $db->transStatus()) throw new \RuntimeException('Dispensing update failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Prescription dispensing update failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', $exception->getMessage());
        }
        return redirect()->to($context['encounterBase'] . '/' . $encounterId . '/prescriptions/' . $id)->with('success', 'Dispensing recorded.');
    }

    public function startMedication(int $encounterId, int $id, int $itemId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId); $prescription = $context ? $this->getPrescription($context['tenantId'], $encounterId, $id) : null;
        $clinician = $context ? $this->authorizedClinician($context['tenantId']) : null;
        if (! $context || ! $prescription || ! $clinician || (int) $clinician['id'] !== (int) $prescription['doctor_id']
            || ! in_array($prescription['status'], ['signed', 'partially_fulfilled', 'fulfilled'], true)
            || ($prescription['valid_until'] && $prescription['valid_until'] < date('Y-m-d'))
            || ! $this->request->getPost('patient_started')) return redirect()->back()->with('error', 'Confirm that the patient has started this prescribed medication before adding it to the medication list.');
        $db = db_connect(); $db->transBegin();
        try {
            $item = $db->query('SELECT * FROM prescription_items WHERE tenant_id = ? AND prescription_id = ? AND id = ? AND deleted_at IS NULL FOR UPDATE', [$context['tenantId'], $id, $itemId])->getRowArray();
            if (! $item || $item['status'] !== 'active') throw new \RuntimeException('Prescription item is unavailable.');
            $existing = $db->table('patient_medications')->where('tenant_id', $context['tenantId'])->where('prescription_item_id', $itemId)->get()->getRowArray();
            if ($existing) throw new \RuntimeException('This prescription item is already linked to the patient medication list.');
            $medName = trim($item['brand_name'] ?: $item['generic_name']);
            $dosage = trim($item['dose'] . ($item['dose_unit'] ? ' ' . $item['dose_unit'] : ''));
            if (strlen($medName) > 200 || strlen($item['generic_name']) > 200 || strlen($dosage) > 100) throw new \RuntimeException('Medication details exceed the patient medication list field limits.');
            $validRoutes = ['oral', 'topical', 'injection', 'inhalation', 'ophthalmic', 'otic', 'rectal', 'other'];
            $route = in_array(strtolower($item['route']), $validRoutes, true) ? strtolower($item['route']) : 'other';
            $instructions = trim(($item['patient_instructions'] ?? '') . ($item['is_prn'] ? ' As needed: ' . $item['prn_reason'] : ''));
            $db->table('patient_medications')->insert([
                'tenant_id' => $context['tenantId'], 'patient_id' => $prescription['patient_id'], 'prescription_item_id' => $itemId,
                'medication_name' => $medName, 'generic_name' => $item['generic_name'], 'medication_type' => 'prescription',
                'dosage' => $dosage, 'route' => $route, 'frequency' => $item['frequency'], 'instructions' => $instructions ?: null,
                'start_date' => $item['start_date'] ?: date('Y-m-d'), 'end_date' => $item['end_date'], 'status' => 'active',
                'prescribing_doctor_id' => $prescription['doctor_id'], 'prescribed_by' => null, 'pharmacy' => null,
                'notes' => 'Patient confirmed medication started from prescription ' . $prescription['prescription_no'] . '.',
                'recorded_by' => session()->get('user_id'), 'created_by' => session()->get('user_id'),
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->logEncounter($context['tenantId'], $encounterId, 'medication_started', 'Patient confirmed starting ' . $item['generic_name'] . '; linked to medication history.', date('Y-m-d H:i:s'));
            if (! $db->transStatus()) throw new \RuntimeException('Medication synchronization failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback(); log_message('error', 'Prescription medication synchronization failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', $exception->getMessage());
        }
        return redirect()->to($context['encounterBase'] . '/' . $encounterId . '/prescriptions/' . $id)->with('success', 'Medication added to the patient medication list as currently taking.');
    }

    private function readForm(): array
    {
        $header = []; $errors = [];
        foreach (['clinical_notes', 'pharmacy_notes'] as $field) {
            $value = trim((string) $this->request->getPost($field));
            if (strlen($value) > 65535) $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is too long.';
            $header[$field] = $value ?: null;
        }
        $date = trim((string) $this->request->getPost('valid_until'));
        if ($date !== '' && ! $this->validDate($date)) $errors[] = 'Enter a valid prescription expiry date.';
        $header['valid_until'] = $date ?: null;
        $rawItems = $this->request->getPost('items');
        $items = [];
        if (! is_array($rawItems)) $rawItems = [];
        foreach ($rawItems as $index => $raw) {
            if (! is_array($raw)) continue;
            $item = [];
            foreach (['generic_name', 'brand_name', 'dosage_form', 'strength', 'dose', 'dose_unit', 'route', 'frequency', 'frequency_instructions', 'duration_unit', 'quantity_unit', 'prn_reason', 'start_date', 'end_date', 'patient_instructions'] as $field) {
                $value = trim((string) ($raw[$field] ?? '')); $item[$field] = $value === '' ? null : $value;
            }
            foreach (['medication_id','formulation_id','brand_formulation_id'] as $field) { $value=trim((string)($raw[$field]??'')); $item[$field]=$value!==''&&ctype_digit($value)?(int)$value:null; }
            $item['generic_name'] = $item['generic_name'] ?? '';
            $item['dose'] = $item['dose'] ?? ''; $item['route'] = $item['route'] ?? ''; $item['frequency'] = $item['frequency'] ?? '';
            $qty = trim((string) ($raw['quantity'] ?? '')); $refills = trim((string) ($raw['refills'] ?? '0'));
            $duration = trim((string) ($raw['duration_value'] ?? ''));
            $item['quantity'] = is_numeric($qty) ? (float) $qty : 0;
            $item['refills'] = ctype_digit($refills) ? (int) $refills : -1;
            $item['duration_value'] = $duration === '' ? null : (ctype_digit($duration) ? (int) $duration : -1);
            $item['is_prn'] = isset($raw['is_prn']) && (string) $raw['is_prn'] === '1' ? 1 : 0;
            $item['substitution_allowed'] = (string) ($raw['substitution_allowed'] ?? '0') === '1' ? 1 : 0;
            $empty = $item['generic_name'] === '' && $item['dose'] === '' && $item['route'] === '' && $item['frequency'] === '' && $qty === '';
            if ($empty) continue;
            foreach (['generic_name' => 255, 'brand_name' => 255, 'dosage_form' => 100, 'strength' => 100, 'dose' => 100, 'dose_unit' => 50, 'route' => 100, 'frequency' => 100, 'frequency_instructions' => 255, 'quantity_unit' => 50, 'prn_reason' => 255] as $field => $max) {
                if (strlen((string) ($item[$field] ?? '')) > $max) $errors[] = 'Medication item ' . ((int) $index + 1) . ': ' . str_replace('_', ' ', $field) . " must be {$max} characters or fewer.";
            }
            foreach (['patient_instructions'] as $field) if (strlen((string) ($item[$field] ?? '')) > 65535) $errors[] = 'Patient instructions are too long.';
            foreach (['start_date', 'end_date'] as $field) if ($item[$field] !== null && ! $this->validDate($item[$field])) $errors[] = 'Medication item ' . ((int) $index + 1) . ': enter a valid ' . str_replace('_', ' ', $field) . '.';
            if ($item['generic_name'] === '' || $item['dose'] === '' || $item['route'] === '' || $item['frequency'] === '' || $item['quantity'] <= 0 || $item['quantity'] > 9999999999.99 || $item['refills'] < 0 || $item['duration_value'] === -1 || ($item['duration_value'] !== null && $item['duration_value'] < 1)) $errors[] = 'Medication item ' . ((int) $index + 1) . ': generic name, dose, route, frequency, positive quantity, and valid refill/duration values are required.';
            if ($item['duration_unit'] !== null && ! in_array($item['duration_unit'], ['day', 'week', 'month', 'ongoing'], true)) $errors[] = 'Choose a valid duration unit.';
            if (($item['duration_value'] !== null && $item['duration_unit'] === null) || ($item['duration_unit'] !== null && $item['duration_unit'] !== 'ongoing' && $item['duration_value'] === null)) $errors[] = 'Enter both a duration amount and unit, or choose ongoing.';
            if ($item['duration_unit'] === 'ongoing') $item['duration_value'] = null;
            if ($item['is_prn'] && empty($item['prn_reason'])) $errors[] = 'Enter the reason for as-needed medication.';
            if ($item['start_date'] && $item['end_date'] && $item['end_date'] < $item['start_date']) $errors[] = 'Medication end date cannot be before its start date.';
            $items[] = $item;
        }
        if (! $items) $errors[] = 'Add at least one medication item.';
        return [$header, $items, array_values(array_unique($errors))];
    }

    private function insertItems(int $tenantId, int $prescriptionId, array $items): void
    {
        $model = new PrescriptionItemModel(); $userId = session()->get('user_id');
        foreach ($items as $item) {
            if (!empty($item['formulation_id'])) {
                $selection=$this->catalogSelection((int)$item['formulation_id'], $item['brand_formulation_id'] ? (int)$item['brand_formulation_id'] : null);
                if (!$selection || ($item['medication_id'] && (int)$item['medication_id'] !== (int)$selection['medication_id'])) throw new \RuntimeException('A selected catalog formulation or brand is no longer valid.');
                $item['medication_id']=$selection['medication_id']; $item['brand_formulation_id']=$selection['brand_formulation_id'];
                $item['generic_name']=$selection['generic_name']; $item['brand_name']=$selection['brand_name'];
                $item['dosage_form']=$selection['dosage_form']; $item['strength']=$selection['strength']; $item['route']=$selection['route'];
                $item['ingredient_snapshot']=json_encode($selection['ingredients'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            } else { $item['medication_id']=null; $item['formulation_id']=null; $item['brand_formulation_id']=null; $item['ingredient_snapshot']=null; }
            $item += ['medication_id' => null, 'dispensed_quantity' => 0, 'dispensed_at' => null, 'dispensed_by' => null, 'status' => 'active', 'cancellation_reason' => null];
            $item['tenant_id'] = $tenantId; $item['prescription_id'] = $prescriptionId; $item['created_by'] = $userId;
            if (! $model->insert($item)) throw new \RuntimeException('Could not save every medication item.');
        }
    }

    private function validStoredItem(array $item): bool
    {
        return trim((string) $item['generic_name']) !== '' && trim((string) $item['dose']) !== '' && trim((string) $item['route']) !== ''
            && trim((string) $item['frequency']) !== '' && (float) $item['quantity'] > 0 && (int) $item['refills'] >= 0;
    }

    private function allergyNameMatches(array $allergies, array $items): array
    {
        $matches = [];
        foreach ($allergies as $allergy) {
            $name = trim((string) $allergy['allergen']);
            if ($name === '') continue;
            $pattern = '/(?<![\pL\pN])' . preg_quote($name, '/') . '(?![\pL\pN])/iu';
            foreach ($items as $item) {
                $text=$item['generic_name'].' '.($item['brand_name']??'');
                $snapshot=json_decode((string)($item['ingredient_snapshot']??''),true);
                foreach((array)$snapshot as $ingredient) $text.=' '.($ingredient['ingredient_name']??'').' '.($ingredient['standardized_name']??'');
                if(preg_match($pattern,$text)){ $matches[]=$name; break; }
            }
        }
        return array_values(array_unique($matches));
    }

    private function formData(array $context, array $encounter, ?array $prescription, array $items): array
    {
        $allergies = db_connect()->table('patient_allergies')->where('tenant_id', $context['tenantId'])->where('patient_id', $encounter['patient_id'])
            ->whereIn('status', ['active', 'unconfirmed'])->where('deleted_at', null)->orderBy('severity', 'DESC')->get()->getResultArray();
        $clinician = $this->authorizedClinician($context['tenantId']);
        return ['title' => $prescription ? 'Edit draft prescription' : 'New prescription', 'encounter' => $encounter,
            'prescription' => $prescription, 'items' => $items, 'allergies' => $allergies,
            'routeBase' => $context['encounterBase'], 'catalogSearchUrl' => (str_starts_with($context['encounterBase'], '/tenant/') ? 'tenant/medication-catalog/search' : 'superadmin/medication-catalog/search'), 'canPrescribe' => $clinician && (int) $clinician['id'] === (int) $encounter['doctor_id']];
    }

    private function catalogSelection(int $formulationId, ?int $brandFormulationId): ?array
    {
        $db=db_connect();
        $row=$db->table('medication_formulations f')->select('f.id formulation_id,f.medication_id,f.dosage_form,f.strength,f.route,m.generic_name')->join('medication_catalog m','m.id=f.medication_id')->where('f.id',$formulationId)->where('f.status','active')->where('m.catalog_status','active')->get()->getRowArray();
        if(!$row) return null;
        $row['brand_formulation_id']=null; $row['brand_name']=null;
        if($brandFormulationId){$brand=$db->table('medication_brand_formulations bf')->select('bf.id,b.brand_name')->join('medication_brands b','b.id=bf.brand_id')->where('bf.id',$brandFormulationId)->where('bf.formulation_id',$formulationId)->where('bf.status','active')->where('b.status','active')->get()->getRowArray();if(!$brand)return null;$row['brand_formulation_id']=$brand['id'];$row['brand_name']=$brand['brand_name'];}
        $row['ingredients']=$db->table('medication_formulation_ingredients fi')->select('i.id ingredient_id,i.ingredient_name,i.standardized_name,i.ingredient_code,fi.ingredient_amount,fi.amount_unit')->join('medication_active_ingredients i','i.id=fi.ingredient_id')->where('fi.formulation_id',$formulationId)->where('i.status','active')->get()->getResultArray();
        return $row;
    }

    private function context(?int $requestedTenantId): ?array
    {
        $super = session()->get('role') === 'superadmin';
        $tenantId = $super ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $super && (! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        if (! db_connect()->table('tenants')->where('id', $tenantId)->countAllResults()) return null;
        $base = $super && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}" : '/tenant';
        return ['tenantId' => $tenantId, 'encounterBase' => $base . '/patient-encounters'];
    }

    private function encounter(int $tenantId, int $encounterId): ?array
    {
        return db_connect()->table('patient_encounters e')
            ->select('e.*, p.patient_no, p.first_name AS patient_first_name, p.last_name AS patient_last_name, d.first_name AS doctor_first_name, d.last_name AS doctor_last_name')
            ->join('patients p', 'p.id = e.patient_id AND p.tenant_id = e.tenant_id')
            ->join('doctor_profiles d', 'd.id = e.doctor_id AND d.tenant_id = e.tenant_id', 'left')
            ->where('e.tenant_id', $tenantId)->where('e.id', $encounterId)->get()->getRowArray();
    }

    private function getPrescription(int $tenantId, int $encounterId, int $id): ?array
    {
        return (new PrescriptionModel())->where('tenant_id', $tenantId)->where('encounter_id', $encounterId)->find($id);
    }

    private function authorizedClinician(int $tenantId): ?array
    {
        $userId = (int) session()->get('user_id');
        return $userId > 0 ? (new DoctorProfileModel())->where('tenant_id', $tenantId)->where('user_id', $userId)->where('status', 'active')->first() : null;
    }

    private function canPrescribe(int $tenantId, array $encounter): bool
    {
        $clinician = $this->authorizedClinician($tenantId);
        return $encounter['status'] === 'in_progress' && $clinician && (int) $clinician['id'] === (int) $encounter['doctor_id'];
    }

    private function canCancelOrFulfill(int $tenantId, array $prescription): bool
    {
        $clinician = $this->authorizedClinician($tenantId);
        return (session()->get('role') === 'tenant_admin') || ($clinician && (int) $clinician['id'] === (int) $prescription['doctor_id']);
    }

    private function logEncounter(int $tenantId, int $encounterId, string $action, string $details, string $when): void
    {
        db_connect()->table('patient_encounter_logs')->insert(['tenant_id' => $tenantId, 'encounter_id' => $encounterId,
            'previous_status' => null, 'new_status' => $action, 'action_notes' => $details,
            'performed_by' => session()->get('user_id') ?: null, 'performed_at' => $when]);
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
