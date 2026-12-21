<?php

namespace App\Controllers;

use App\Models\DiagnosticRequestItemModel;
use App\Models\DiagnosticRequestModel;
use App\Models\DoctorProfileModel;
use Throwable;

class DiagnosticRequests extends BaseController
{
    use TenantContextTrait;

    public function newForTenant(int $tenantId, int $encounterId) { return $this->new($encounterId, $tenantId); }
    public function createForTenant(int $tenantId, int $encounterId) { return $this->create($encounterId, $tenantId); }
    public function showForTenant(int $tenantId, int $encounterId, int $id) { return $this->show($encounterId, $id, $tenantId); }
    public function editForTenant(int $tenantId, int $encounterId, int $id) { return $this->edit($encounterId, $id, $tenantId); }
    public function updateForTenant(int $tenantId, int $encounterId, int $id) { return $this->update($encounterId, $id, $tenantId); }
    public function submitForTenant(int $tenantId, int $encounterId, int $id) { return $this->submit($encounterId, $id, $tenantId); }
    public function cancelForTenant(int $tenantId, int $encounterId, int $id) { return $this->cancel($encounterId, $id, $tenantId); }
    public function progressForTenant(int $tenantId, int $encounterId, int $id) { return $this->markInProgress($encounterId, $id, $tenantId); }
    public function itemStatusForTenant(int $tenantId, int $encounterId, int $id, int $itemId) { return $this->updateItemStatus($encounterId, $id, $itemId, $tenantId); }
    public function searchForTenant(int $tenantId) { return $this->searchTests($tenantId); }

    public function new(int $encounterId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $encounter = $context ? $this->encounter($context['tenantId'], $encounterId) : null;
        if (! $encounter || ! $this->canRequest($context['tenantId'], $encounter)) return redirect()->to('/')->with('error', 'Only the assigned doctor on an in-progress encounter can request diagnostics.');
        return view('diagnostic_requests/form', $this->formData($context, $encounter, null, []));
    }

    public function create(int $encounterId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $encounter = $context ? $this->encounter($context['tenantId'], $encounterId) : null;
        if (! $encounter || ! $this->canRequest($context['tenantId'], $encounter)) return redirect()->to('/')->with('error', 'Only the assigned doctor on an in-progress encounter can request diagnostics.');
        [$data, $items, $errors] = $this->readForm();
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);

        $db = db_connect();
        $db->transBegin();
        try {
            $locked = $db->query('SELECT id, status, patient_id, branch_id, doctor_id FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $encounterId])->getRowArray();
            $doctor = $this->authorizedClinician($context['tenantId']);
            if (! $locked || $locked['status'] !== 'in_progress' || ! $doctor || (int) $locked['doctor_id'] !== (int) $doctor['id']) throw new \RuntimeException('Encounter is no longer eligible for diagnostic requests.');
            $now = date('Y-m-d H:i:s');
            $requestNo = 'DR-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $requestId = (new DiagnosticRequestModel())->insert([
                'tenant_id' => $context['tenantId'], 'branch_id' => $locked['branch_id'], 'patient_id' => $locked['patient_id'],
                'encounter_id' => $encounterId, 'doctor_id' => $locked['doctor_id'], 'request_no' => $requestNo,
                'request_date' => $now, 'priority' => $data['priority'], 'clinical_indication' => $data['clinical_indication'],
                'special_instructions' => $data['special_instructions'], 'status' => 'draft', 'created_by' => session()->get('user_id'),
            ]);
            if (! $requestId) throw new \RuntimeException('Could not create diagnostic request.');
            $this->insertItems($context['tenantId'], (int) $requestId, $items, false);
            $this->logEncounter($context['tenantId'], $encounterId, 'diagnostic_request_created', 'Draft diagnostic request ' . $requestNo . ' created.', $now);
            if (! $db->transStatus()) throw new \RuntimeException('Diagnostic request save failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Diagnostic request creation failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Diagnostic request could not be created. Review the selected tests and retry.');
        }
        return redirect()->to($context['routeBase'] . '/' . $encounterId . '/diagnostic-requests/' . $requestId)->with('success', 'Diagnostic request draft created. Review and submit it when ready.');
    }

    public function show(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $request = $context ? $this->getRequest($context['tenantId'], $encounterId, $id) : null;
        $encounter = $context ? $this->encounter($context['tenantId'], $encounterId) : null;
        if (! $context || ! $request || ! $encounter) return redirect()->to($context['routeBase'] ?? '/')->with('error', 'Diagnostic request not found.');
        $items = (new DiagnosticRequestItemModel())->where('tenant_id', $context['tenantId'])->where('diagnostic_request_id', $id)->orderBy('id')->findAll();
        $resultsByItem = [];
        foreach ($items as $item) {
            $resultsByItem[$item['id']] = db_connect()->table('diagnostic_results')->where('tenant_id', $context['tenantId'])
                ->where('diagnostic_request_item_id', $item['id'])->orderBy('version_number', 'DESC')->get()->getResultArray();
        }
        $doctor = $this->authorizedClinician($context['tenantId']);
        $canManage = ($doctor && (int) $doctor['id'] === (int) $request['doctor_id']) || session()->get('role') === 'tenant_admin' || session()->get('role') === 'superadmin' || \App\Libraries\PageAccess::can('patient_encounters', true);
        $canProcess = $canManage;
        $canViewUnverifiedResults = session()->get('role') === 'tenant_admin' || session()->get('role') === 'superadmin' || \App\Libraries\PageAccess::can('patient_encounters', true);
        if (! $canViewUnverifiedResults) {
            foreach ($resultsByItem as &$itemResults) $itemResults = array_values(array_filter($itemResults, static fn ($result) => in_array($result['status'], ['verified', 'amended'], true)));
            unset($itemResults);
        }
        return view('diagnostic_requests/show', [
            'title' => 'Diagnostic request ' . $request['request_no'], 'request' => $request, 'encounter' => $encounter,
            'items' => $items, 'routeBase' => $context['routeBase'], 'canManage' => (bool) $canManage,
            'resultsByItem' => $resultsByItem,
            'canProcess' => (bool) $canProcess, 'isPrescriber' => $doctor && (int) $doctor['id'] === (int) $request['doctor_id'],
        ]);
    }

    public function edit(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $encounter = $context ? $this->encounter($context['tenantId'], $encounterId) : null;
        $request = $context ? $this->getRequest($context['tenantId'], $encounterId, $id) : null;
        if (! $context || ! $encounter || ! $request || $request['status'] !== 'draft' || ! $this->canRequest($context['tenantId'], $encounter) || (int) $request['doctor_id'] !== (int) $this->authorizedClinician($context['tenantId'])['id']) {
            return redirect()->to($context['routeBase'] ?? '/')->with('error', 'Only the requesting doctor can edit a draft diagnostic request.');
        }
        $items = (new DiagnosticRequestItemModel())->where('tenant_id', $context['tenantId'])->where('diagnostic_request_id', $id)->orderBy('id')->findAll();
        return view('diagnostic_requests/form', $this->formData($context, $encounter, $request, $items));
    }

    public function update(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $encounter = $context ? $this->encounter($context['tenantId'], $encounterId) : null;
        $request = $context ? $this->getRequest($context['tenantId'], $encounterId, $id) : null;
        $doctor = $context ? $this->authorizedClinician($context['tenantId']) : null;
        if (! $context || ! $encounter || ! $request || ! $doctor || (int) $request['doctor_id'] !== (int) $doctor['id'] || $request['status'] !== 'draft' || ! $this->canRequest($context['tenantId'], $encounter)) return redirect()->back()->with('error', 'Only the requesting doctor can edit a draft request during an in-progress encounter.');
        [$data, $items, $errors] = $this->readForm();
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $db = db_connect();
        $db->transBegin();
        try {
            $locked = $db->query('SELECT id, status FROM diagnostic_requests WHERE tenant_id = ? AND encounter_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $encounterId, $id])->getRowArray();
            if (! $locked || $locked['status'] !== 'draft') throw new \RuntimeException('Submitted requests cannot be edited.');
            (new DiagnosticRequestModel())->update($id, $data + ['updated_by' => session()->get('user_id')]);
            $db->table('diagnostic_request_items')->where('tenant_id', $context['tenantId'])->where('diagnostic_request_id', $id)->delete();
            $this->insertItems($context['tenantId'], $id, $items, false);
            $this->logEncounter($context['tenantId'], $encounterId, 'diagnostic_request_updated', 'Draft diagnostic request ' . $request['request_no'] . ' updated.', date('Y-m-d H:i:s'));
            if (! $db->transStatus()) throw new \RuntimeException('Diagnostic request update failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Diagnostic request update failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Diagnostic request could not be updated.');
        }
        return redirect()->to($context['routeBase'] . '/' . $encounterId . '/diagnostic-requests/' . $id)->with('success', 'Diagnostic request draft updated.');
    }

    public function submit(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $doctor = $context ? $this->authorizedClinician($context['tenantId']) : null;
        if (! $context || ! $doctor) return redirect()->back()->with('error', 'An active clinician is required to submit diagnostic requests.');
        $db = db_connect();
        $db->transBegin();
        try {
            $request = $db->query('SELECT * FROM diagnostic_requests WHERE tenant_id = ? AND encounter_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $encounterId, $id])->getRowArray();
            if (! $request || $request['status'] !== 'draft' || (int) $request['doctor_id'] !== (int) $doctor['id']) throw new \RuntimeException('Only the requesting doctor can submit this draft.');
            $encounter = $db->query('SELECT id, status, doctor_id FROM patient_encounters WHERE tenant_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $encounterId])->getRowArray();
            if (! $encounter || $encounter['status'] !== 'in_progress' || (int) $encounter['doctor_id'] !== (int) $doctor['id']) throw new \RuntimeException('The assigned doctor can submit requests only during an in-progress encounter.');
            $items = $db->table('diagnostic_request_items')->where('tenant_id', $context['tenantId'])->where('diagnostic_request_id', $id)->get()->getResultArray();
            if (! $items) throw new \RuntimeException('A diagnostic request must contain at least one test.');
            $now = date('Y-m-d H:i:s');
            $db->table('diagnostic_requests')->where('tenant_id', $context['tenantId'])->where('id', $id)->update(['status' => 'requested', 'requested_at' => $now, 'updated_by' => session()->get('user_id'), 'updated_at' => $now]);
            $this->logEncounter($context['tenantId'], $encounterId, 'diagnostic_request_submitted', 'Diagnostic request ' . $request['request_no'] . ' submitted.', $now);
            if (! $db->transStatus()) throw new \RuntimeException('Request submission failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            return redirect()->back()->with('error', $exception->getMessage());
        }
        return redirect()->to($context['routeBase'] . '/' . $encounterId . '/diagnostic-requests/' . $id)->with('success', 'Diagnostic request submitted.');
    }

    public function markInProgress(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $request = $context ? $this->getRequest($context['tenantId'], $encounterId, $id) : null;
        if (! $context || ! $request || ! $this->canManageRequest($context['tenantId'], $request)) return redirect()->back()->with('error', 'You are not authorized to process this request.');
        if ($request['status'] !== 'requested') return redirect()->back()->with('error', 'Only submitted requests can be marked in progress.');
        $now = date('Y-m-d H:i:s');
        $db = db_connect();
        $db->table('diagnostic_requests')->where('tenant_id', $context['tenantId'])->where('id', $id)->where('status', 'requested')->update(['status' => 'in_progress', 'updated_by' => session()->get('user_id'), 'updated_at' => $now]);
        if ($db->affectedRows() !== 1) return redirect()->back()->with('error', 'Request status changed; reload and try again.');
        $this->logEncounter($context['tenantId'], $encounterId, 'diagnostic_request_in_progress', 'Diagnostic request ' . $request['request_no'] . ' marked in progress.', $now);
        return redirect()->to($context['routeBase'] . '/' . $encounterId . '/diagnostic-requests/' . $id)->with('success', 'Request marked in progress.');
    }

    public function updateItemStatus(int $encounterId, int $id, int $itemId, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $request = $context ? $this->getRequest($context['tenantId'], $encounterId, $id) : null;
        $status = (string) $this->request->getPost('status');
        if (! $context || ! $request || ! $this->canManageRequest($context['tenantId'], $request)) return redirect()->back()->with('error', 'You are not authorized to process this request.');
        if (! in_array($status, ['pending', 'in_progress', 'completed', 'cancelled'], true) || ! in_array($request['status'], ['requested', 'in_progress'], true)) return redirect()->back()->with('error', 'Invalid diagnostic item status transition.');
        $itemModel = new DiagnosticRequestItemModel();
        $item = $itemModel->where('tenant_id', $context['tenantId'])->where('diagnostic_request_id', $id)->find($itemId);
        if (! $item || $item['status'] === 'completed' || $item['status'] === 'cancelled') return redirect()->back()->with('error', 'Completed or cancelled test items cannot be changed.');
        $now = date('Y-m-d H:i:s');
        $itemModel->update($itemId, ['status' => $status]);
        $rows = $itemModel->where('tenant_id', $context['tenantId'])->where('diagnostic_request_id', $id)->findAll();
        $allFinal = $rows && count(array_filter($rows, static fn ($row) => in_array($row['status'], ['completed', 'cancelled'], true))) === count($rows);
        $hasStarted = count(array_filter($rows, static fn ($row) => in_array($row['status'], ['in_progress', 'completed'], true))) > 0;
        $headerStatus = $allFinal ? 'completed' : ($hasStarted ? 'in_progress' : 'requested');
        db_connect()->table('diagnostic_requests')->where('tenant_id', $context['tenantId'])->where('id', $id)->update(['status' => $headerStatus, 'updated_by' => session()->get('user_id'), 'updated_at' => $now]);
        $this->logEncounter($context['tenantId'], $encounterId, 'diagnostic_item_status', $item['test_name_snapshot'] . ' status updated to ' . $status . '.', $now);
        return redirect()->to($context['routeBase'] . '/' . $encounterId . '/diagnostic-requests/' . $id)->with('success', 'Test status updated.');
    }

    public function cancel(int $encounterId, int $id, ?int $requestedTenantId = null)
    {
        $context = $this->context($requestedTenantId);
        $request = $context ? $this->getRequest($context['tenantId'], $encounterId, $id) : null;
        if (! $context || ! $request || ! $this->canManageRequest($context['tenantId'], $request)) return redirect()->back()->with('error', 'You are not authorized to cancel this request.');
        if (in_array($request['status'], ['completed', 'cancelled'], true)) return redirect()->back()->with('error', 'Completed or cancelled requests cannot be cancelled.');
        $reason = trim((string) $this->request->getPost('cancellation_reason'));
        if ($reason === '' || strlen($reason) > 65535) return redirect()->back()->with('error', 'A cancellation reason is required.');
        $now = date('Y-m-d H:i:s');
        $db = db_connect();
        $db->transBegin();
        try {
            $locked = $db->query('SELECT id, request_no, status FROM diagnostic_requests WHERE tenant_id = ? AND encounter_id = ? AND id = ? FOR UPDATE', [$context['tenantId'], $encounterId, $id])->getRowArray();
            if (! $locked || in_array($locked['status'], ['completed', 'cancelled'], true)) throw new \RuntimeException('Request status changed; completed or cancelled requests cannot be cancelled.');
            $db->table('diagnostic_requests')->where('tenant_id', $context['tenantId'])->where('id', $id)->update([
                'status' => 'cancelled', 'cancelled_at' => $now, 'cancelled_by' => session()->get('user_id'),
                'cancellation_reason' => $reason, 'updated_by' => session()->get('user_id'), 'updated_at' => $now,
            ]);
            $db->table('diagnostic_request_items')->where('tenant_id', $context['tenantId'])->where('diagnostic_request_id', $id)->whereNotIn('status', ['completed', 'cancelled'])->update(['status' => 'cancelled', 'updated_at' => $now]);
            $this->logEncounter($context['tenantId'], $encounterId, 'diagnostic_request_cancelled', 'Diagnostic request ' . $locked['request_no'] . ' cancelled. Reason: ' . $reason, $now);
            if (! $db->transStatus()) throw new \RuntimeException('Could not cancel diagnostic request.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            return redirect()->back()->with('error', $exception->getMessage());
        }
        return redirect()->to($context['routeBase'] . '/' . $encounterId . '/diagnostic-requests/' . $id)->with('success', 'Diagnostic request cancelled.');
    }

    public function searchTests(?int $requestedTenantId = null)
    {
        if (! $this->context($requestedTenantId)) return $this->response->setStatusCode(403)->setJSON([]);
        $query = trim((string) $this->request->getGet('q'));
        if (strlen($query) < 2) return $this->response->setJSON([]);
        $rows = db_connect()->table('diagnostic_test_catalog t')
            ->select('t.id,t.test_code,t.test_name,t.description,t.test_type,t.specimen_type,t.result_type,c.category_name')
            ->join('diagnostic_categories c', 'c.id = t.category_id', 'left')
            ->where('t.status', 'active')->groupStart()->where('c.status', 'active')->orWhere('t.category_id', null)->groupEnd()
            ->groupStart()->like('t.test_name', $query)->orLike('t.test_code', $query)->orLike('t.specimen_type', $query)->orLike('c.category_name', $query)->groupEnd()
            ->orderBy('t.test_name')->limit(30)->get()->getResultArray();
        return $this->response->setJSON($rows);
    }

    private function readForm(): array
    {
        $priority = (string) $this->request->getPost('priority');
        $data = [
            'priority' => $priority,
            'clinical_indication' => trim((string) $this->request->getPost('clinical_indication')),
            'special_instructions' => trim((string) $this->request->getPost('special_instructions')) ?: null,
        ];
        $errors = [];
        if (! in_array($priority, ['routine', 'urgent', 'stat'], true)) $errors[] = 'Choose a valid request priority.';
        if ($data['clinical_indication'] === '' || strlen($data['clinical_indication']) > 65535) $errors[] = 'Clinical indication is required.';
        if (strlen((string) $data['special_instructions']) > 65535) $errors[] = 'Special instructions are too long.';
        $rawItems = $this->request->getPost('items');
        $items = [];
        $seen = [];
        foreach (is_array($rawItems) ? $rawItems : [] as $raw) {
            if (! is_array($raw)) continue;
            $testId = trim((string) ($raw['diagnostic_test_id'] ?? ''));
            if (! ctype_digit($testId) || (int) $testId <= 0) continue;
            if (isset($seen[$testId])) { $errors[] = 'Each diagnostic test can only be added once to a request.'; continue; }
            $seen[$testId] = true;
            $itemPriority = (string) ($raw['priority'] ?? 'routine');
            if (! in_array($itemPriority, ['routine', 'urgent', 'stat'], true)) $errors[] = 'Choose a valid priority for each test.';
            $specimen = trim((string) ($raw['specimen_type'] ?? ''));
            $instructions = trim((string) ($raw['collection_instructions'] ?? ''));
            $notes = trim((string) ($raw['notes'] ?? ''));
            if (strlen($specimen) > 100 || strlen($instructions) > 65535 || strlen($notes) > 65535) $errors[] = 'One or more test item details exceed their allowed length.';
            $items[] = ['diagnostic_test_id' => (int) $testId, 'specimen_type' => $specimen ?: null,
                'collection_instructions' => $instructions ?: null, 'priority' => $itemPriority, 'notes' => $notes ?: null];
        }
        if (! $items) $errors[] = 'Add at least one diagnostic test.';
        return [$data, $items, array_values(array_unique($errors))];
    }

    private function insertItems(int $tenantId, int $requestId, array $items, bool $allowInactive): void
    {
        $db = db_connect();
        foreach ($items as $item) {
            $testQuery = $db->table('diagnostic_test_catalog')->where('id', $item['diagnostic_test_id']);
            if (! $allowInactive) $testQuery->where('status', 'active');
            $test = $testQuery->get()->getRowArray();
            if (! $test) throw new \RuntimeException('A selected diagnostic test is no longer available.');
            $db->table('diagnostic_request_items')->insert([
                'tenant_id' => $tenantId, 'diagnostic_request_id' => $requestId, 'diagnostic_test_id' => $test['id'],
                'test_name_snapshot' => $test['test_name'], 'test_code_snapshot' => $test['test_code'],
                'specimen_type' => $item['specimen_type'] ?? $test['specimen_type'],
                'collection_instructions' => $item['collection_instructions'],
                'priority' => $item['priority'], 'status' => 'pending', 'notes' => $item['notes'],
            ]);
        }
    }

    private function formData(array $context, array $encounter, ?array $request, array $items): array
    {
        return ['title' => $request ? 'Edit diagnostic request' : 'New diagnostic request', 'request' => $request,
            'encounter' => $encounter, 'items' => $items, 'routeBase' => $context['routeBase'],
            'testSearchUrl' => str_starts_with($context['routeBase'], '/superadmin/')
                ? '/superadmin/tenants/' . $context['tenantId'] . '/diagnostic-tests/search'
                : '/tenant/diagnostic-tests/search'];
    }

    private function context(?int $requestedTenantId): ?array
    {
        $super = session()->get('role') === 'superadmin';
        $tenantId = $super ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $super && (! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        if (! db_connect()->table('tenants')->where('id', $tenantId)->countAllResults()) return null;
        return ['tenantId' => $tenantId, 'routeBase' => $super && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/patient-encounters" : '/tenant/patient-encounters'];
    }

    private function encounter(int $tenantId, int $encounterId): ?array
    {
        return db_connect()->table('patient_encounters e')->select('e.*,p.patient_no,p.first_name patient_first_name,p.last_name patient_last_name,d.first_name doctor_first_name,d.last_name doctor_last_name')
            ->join('patients p', 'p.id=e.patient_id AND p.tenant_id=e.tenant_id')
            ->join('doctor_profiles d', 'd.id=e.doctor_id AND d.tenant_id=e.tenant_id', 'left')
            ->where('e.tenant_id', $tenantId)->where('e.id', $encounterId)->get()->getRowArray();
    }

    private function getRequest(int $tenantId, int $encounterId, int $id): ?array
    {
        return (new DiagnosticRequestModel())->where('tenant_id', $tenantId)->where('encounter_id', $encounterId)->find($id);
    }

    private function authorizedClinician(int $tenantId): ?array
    {
        $userId = (int) session()->get('user_id');
        return $userId > 0 ? (new DoctorProfileModel())->where('tenant_id', $tenantId)->where('user_id', $userId)->where('status', 'active')->first() : null;
    }

    private function canRequest(int $tenantId, array $encounter): bool
    {
        $doctor = $this->authorizedClinician($tenantId);
        return $encounter['status'] === 'in_progress' && $doctor && (int) $doctor['id'] === (int) $encounter['doctor_id'];
    }

    private function canManageRequest(int $tenantId, array $request): bool
    {
        $doctor = $this->authorizedClinician($tenantId);
        return session()->get('role') === 'tenant_admin' || session()->get('role') === 'superadmin' || \App\Libraries\PageAccess::can('patient_encounters', true) || ($doctor && (int) $doctor['id'] === (int) $request['doctor_id']);
    }

    private function logEncounter(int $tenantId, int $encounterId, string $action, string $details, string $when): void
    {
        db_connect()->table('patient_encounter_logs')->insert(['tenant_id' => $tenantId, 'encounter_id' => $encounterId,
            'previous_status' => null, 'new_status' => $action, 'action_notes' => $details,
            'performed_by' => session()->get('user_id') ?: null, 'performed_at' => $when]);
    }
}
