<?php

namespace App\Controllers;

use App\Libraries\PageAccess;
use App\Models\DiagnosticRequestItemModel;
use App\Models\DiagnosticRequestModel;
use App\Models\DiagnosticResultAttachmentModel;
use App\Models\DiagnosticResultLogModel;
use App\Models\DiagnosticResultModel;
use App\Models\DoctorProfileModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

class DiagnosticResults extends BaseController
{
    use TenantContextTrait;

    public function newForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId) { return $this->new($encounterId, $requestId, $itemId, $tenantId); }
    public function createForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId) { return $this->create($encounterId, $requestId, $itemId, $tenantId); }
    public function showForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->show($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function editForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->edit($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function updateForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->update($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function submitForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->submitForReview($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function verifyForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->verify($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function patientReleaseForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->patientRelease($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function rejectForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->reject($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function amendForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->beginAmendment($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function reviewForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->markClinicianReviewed($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function acknowledgeAlertForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->acknowledgeCriticalAlert($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function resolveAlertForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->resolveCriticalAlert($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function escalateAlertForTenant(int $tenantId, int $encounterId, int $requestId, int $itemId, int $resultId) { return $this->escalateCriticalAlert($encounterId, $requestId, $itemId, $resultId, $tenantId); }
    public function downloadForTenant(int $tenantId, int $resultId, int $attachmentId) { return $this->download($resultId, $attachmentId, $tenantId); }

    public function new(int $encounterId, int $requestId, int $itemId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        if (! $ctx || ! $item || ! $this->canRecord() || ! in_array($item['request_status'], ['requested', 'in_progress', 'completed'], true) || $item['item_status'] === 'cancelled') return redirect()->to('/')->with('error', 'You are not authorized to record this diagnostic result.');
        $latest = $this->latestResult($ctx['tenantId'], $itemId);
        if ($latest) {
            $target = in_array($latest['status'], ['draft', 'rejected'], true) ? $this->resultUrl($ctx, $encounterId, $requestId, $itemId, (int) $latest['id']) . '/edit' : $this->resultUrl($ctx, $encounterId, $requestId, $itemId, (int) $latest['id']);
            return redirect()->to($target)->with('error', $latest['status'] === 'verified' ? 'Use an amendment to change a verified result.' : 'A result already exists for this test.');
        }
        return view('diagnostic_results/form', $this->formData($ctx, $item, null));
    }

    public function create(int $encounterId, int $requestId, int $itemId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        if (! $ctx || ! $item || ! $this->canRecord()) return redirect()->back()->with('error', 'You are not authorized to record this diagnostic result.');
        if (! in_array($item['request_status'], ['requested', 'in_progress', 'completed'], true) || $item['item_status'] === 'cancelled') return redirect()->back()->with('error', 'Results can only be recorded for an active submitted request.');
        if ($this->latestResult($ctx['tenantId'], $itemId)) return redirect()->back()->with('error', 'A result already exists for this test.');
        [$data, $errors] = $this->readResult($item['catalog_result_type']);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $db = db_connect();
        $db->transBegin();
        try {
            $resultId = (new DiagnosticResultModel())->insert($data + [
                'tenant_id' => $ctx['tenantId'], 'diagnostic_request_id' => $requestId,
                'diagnostic_request_item_id' => $itemId, 'patient_id' => $item['patient_id'], 'encounter_id' => $encounterId,
                'version_number' => 1, 'recorded_by' => session()->get('user_id'), 'status' => 'draft',
            ]);
            if (! $resultId) throw new \RuntimeException('Could not save result.');
            $this->storeAttachments($ctx['tenantId'], (int) $resultId);
            $this->writeLog($ctx['tenantId'], (int) $resultId, 'created', null, $data, null);
            if (! $db->transStatus()) throw new \RuntimeException('Result save failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Diagnostic result creation failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Could not save the result. Check each attachment and try again.');
        }
        return redirect()->to($this->itemUrl($ctx, $encounterId, $requestId, $itemId) . '/results/' . $resultId)->with('success', 'Result saved as a draft.');
    }

    public function show(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        $result = $ctx ? $this->result($ctx['tenantId'], $requestId, $itemId, $resultId) : null;
        if (! $ctx || ! $item || ! $result) return redirect()->to('/')->with('error', 'Diagnostic result not found.');
        if (in_array($result['status'], ['draft', 'pending_review', 'rejected'], true) && ! $this->canRecord()) return redirect()->to($ctx['routeBase'] . '/' . $encounterId)->with('error', 'Unverified diagnostic results are restricted to authorized result personnel.');
        $attachments = (new DiagnosticResultAttachmentModel())->where('tenant_id', $ctx['tenantId'])->where('diagnostic_result_id', $resultId)->orderBy('uploaded_at')->findAll();
        $logs = (new DiagnosticResultLogModel())->where('tenant_id', $ctx['tenantId'])->where('diagnostic_result_id', $resultId)->orderBy('occurred_at')->findAll();
        $doctor = $this->authorizedDoctor($ctx['tenantId']);
        $canReviewClinically = $doctor && (int) $doctor['id'] === (int) $item['doctor_id'];
        $criticalAlert = db_connect()->table('diagnostic_critical_alerts')->where('tenant_id', $ctx['tenantId'])->where('diagnostic_result_id', $resultId)->get()->getRowArray();
        $alertLogs = $criticalAlert ? db_connect()->table('diagnostic_alert_logs')->where('tenant_id', $ctx['tenantId'])->where('diagnostic_critical_alert_id', $criticalAlert['id'])->orderBy('occurred_at')->get()->getResultArray() : [];
        return view('diagnostic_results/show', [
            'title' => $item['test_name_snapshot'] . ' result', 'result' => $result, 'item' => $item,
            'attachments' => $attachments, 'logs' => $logs, 'routeBase' => $ctx['routeBase'],
            'resultBase' => $this->resultUrl($ctx, $encounterId, $requestId, $itemId, $resultId),
            'canRecord' => $this->canRecord(), 'canVerify' => $this->canVerify($ctx['tenantId']),
            'canReviewClinically' => (bool) $canReviewClinically, 'criticalAlert' => $criticalAlert, 'alertLogs' => $alertLogs,
            'canManageAlert' => $this->canManageCriticalAlert($ctx['tenantId'], (int) $item['doctor_id']),
            'downloadBase' => $ctx['super'] ? '/superadmin/tenants/' . $ctx['tenantId'] . '/diagnostic-results/' . $resultId : '/tenant/diagnostic-results/' . $resultId,
        ]);
    }

    public function edit(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        $result = $ctx ? $this->result($ctx['tenantId'], $requestId, $itemId, $resultId) : null;
        if (! $ctx || ! $item || ! $result || ! $this->canRecord() || $item['request_status'] === 'cancelled' || ! in_array($result['status'], ['draft', 'rejected'], true)) return redirect()->back()->with('error', 'Only draft or rejected results on an active request can be edited.');
        return view('diagnostic_results/form', $this->formData($ctx, $item, $result));
    }

    public function update(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        $result = $ctx ? $this->result($ctx['tenantId'], $requestId, $itemId, $resultId) : null;
        if (! $ctx || ! $item || ! $result || ! $this->canRecord() || $item['request_status'] === 'cancelled' || ! in_array($result['status'], ['draft', 'rejected'], true)) return redirect()->back()->with('error', 'Only draft or rejected results on an active request can be edited.');
        $hasExistingAttachments = (new DiagnosticResultAttachmentModel())->where('tenant_id', $ctx['tenantId'])->where('diagnostic_result_id', $resultId)->countAllResults() > 0;
        [$data, $errors] = $this->readResult($item['catalog_result_type'], $hasExistingAttachments);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $db = db_connect();
        $db->transBegin();
        try {
            $locked = $db->query('SELECT * FROM diagnostic_results WHERE tenant_id = ? AND id = ? FOR UPDATE', [$ctx['tenantId'], $resultId])->getRowArray();
            if (! $locked || ! in_array($locked['status'], ['draft', 'rejected'], true)) throw new \RuntimeException('This result is no longer editable.');
            $before = $this->resultSnapshot($locked);
            $data['status'] = 'draft';
            $data['reviewed_by'] = null;
            $data['rejection_reason'] = null;
            (new DiagnosticResultModel())->update($resultId, $data);
            $this->storeAttachments($ctx['tenantId'], $resultId);
            $this->writeLog($ctx['tenantId'], $resultId, 'updated', $before, $data, $locked['rejection_reason']);
            if (! $db->transStatus()) throw new \RuntimeException('Result update failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Diagnostic result update failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Could not update the result. Check attachments and try again.');
        }
        return redirect()->to($this->resultUrl($ctx, $encounterId, $requestId, $itemId, $resultId))->with('success', 'Result draft updated.');
    }

    public function submitForReview(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        $result = $ctx ? $this->result($ctx['tenantId'], $requestId, $itemId, $resultId) : null;
        if (! $ctx || ! $item || ! $result || ! $this->canRecord() || $item['request_status'] === 'cancelled' || $item['item_status'] === 'cancelled' || ! in_array($result['status'], ['draft', 'rejected'], true)) return redirect()->back()->with('error', 'This result cannot be submitted for review.');
        $now = date('Y-m-d H:i:s');
        $db = db_connect();
        $db->transBegin();
        $db->table('diagnostic_results')->where('tenant_id', $ctx['tenantId'])->where('id', $resultId)->whereIn('status', ['draft', 'rejected'])->update([
            'status' => 'pending_review', 'rejection_reason' => null, 'updated_at' => $now,
        ]);
        if ($db->affectedRows() !== 1) { $db->transRollback(); return redirect()->back()->with('error', 'Result status changed; reload and try again.'); }
        $this->writeLog($ctx['tenantId'], $resultId, 'submitted_for_review', $this->resultSnapshot($result), ['status' => 'pending_review'], null);
        if ($result['abnormal_flag'] === 'critical') {
            $this->createCriticalAlert($ctx['tenantId'], $result, $item, $now);
            $this->logEncounter($ctx['tenantId'], $encounterId, 'critical_diagnostic_result', 'Critical diagnostic result requires immediate clinician attention: ' . $item['test_name_snapshot'] . ' (' . $item['test_code_snapshot'] . ').', $now);
        }
        if (! $db->transStatus()) { $db->transRollback(); return redirect()->back()->with('error', 'Could not submit result for review.'); }
        $db->transCommit();
        return redirect()->to($this->resultUrl($ctx, $encounterId, $requestId, $itemId, $resultId))->with('success', 'Result submitted for review.');
    }

    public function verify(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        $result = $ctx ? $this->result($ctx['tenantId'], $requestId, $itemId, $resultId) : null;
        $userId = (int) session()->get('user_id');
        if (! $ctx || ! $item || ! $result || ! $this->canVerify($ctx['tenantId']) || $result['status'] !== 'pending_review' || in_array($item['request_status'], ['cancelled'], true) || $item['item_status'] === 'cancelled') return redirect()->back()->with('error', 'This result is not available for verification.');
        if ((int) $result['recorded_by'] === $userId) return redirect()->back()->with('error', 'A verifier cannot verify their own result entry.');
        $now = date('Y-m-d H:i:s');
        $db = db_connect();
        $db->transBegin();
        $db->table('diagnostic_results')->where('tenant_id', $ctx['tenantId'])->where('id', $resultId)->where('status', 'pending_review')->update([
            'status' => 'verified', 'reviewed_by' => $userId, 'verified_by' => $userId, 'verified_at' => $now, 'rejection_reason' => null, 'updated_at' => $now,
        ]);
        if ($db->affectedRows() !== 1) { $db->transRollback(); return redirect()->back()->with('error', 'Result status changed; reload and try again.'); }
        $this->writeLog($ctx['tenantId'], $resultId, 'verified', ['status' => 'pending_review'], ['status' => 'verified', 'verified_by' => $userId], null);
        $this->writeLog($ctx['tenantId'], $resultId, 'released', null, ['released_to_clinician' => true, 'released_at' => $now], null);
        $this->completeRequestItemIfReady($ctx['tenantId'], $requestId, $itemId, $now);
        if (! $db->transStatus()) { $db->transRollback(); return redirect()->back()->with('error', 'Could not verify result.'); }
        $db->transCommit();
        return redirect()->to($this->resultUrl($ctx, $encounterId, $requestId, $itemId, $resultId))->with('success', 'Result verified and released to the clinician.');
    }

    public function reject(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $result = $ctx ? $this->result($ctx['tenantId'], $requestId, $itemId, $resultId) : null;
        $reason = trim((string) $this->request->getPost('reason'));
        $userId = (int) session()->get('user_id');
        if (! $ctx || ! $result || ! $this->canVerify($ctx['tenantId']) || $result['status'] !== 'pending_review') return redirect()->back()->with('error', 'This result is not available for review.');
        if ((int) $result['recorded_by'] === $userId) return redirect()->back()->with('error', 'The result author cannot reject their own result.');
        if ($reason === '' || strlen($reason) > 65535) return redirect()->back()->with('error', 'A rejection reason is required.');
        $now = date('Y-m-d H:i:s');
        $db = db_connect();
        $db->transBegin();
        $db->table('diagnostic_results')->where('tenant_id', $ctx['tenantId'])->where('id', $resultId)->where('status', 'pending_review')->update(['status' => 'rejected', 'reviewed_by' => $userId, 'rejection_reason' => $reason, 'updated_at' => $now]);
        if ($db->affectedRows() !== 1) { $db->transRollback(); return redirect()->back()->with('error', 'Result status changed; reload and try again.'); }
        $this->writeLog($ctx['tenantId'], $resultId, 'rejected', ['status' => 'pending_review'], ['status' => 'rejected'], $reason);
        if (! $db->transStatus()) { $db->transRollback(); return redirect()->back()->with('error', 'Could not record result rejection.'); }
        $db->transCommit();
        return redirect()->to($this->resultUrl($ctx, $encounterId, $requestId, $itemId, $resultId))->with('success', 'Result returned for correction.');
    }

    public function patientRelease(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        $result = $ctx ? $this->result($ctx['tenantId'], $requestId, $itemId, $resultId) : null;
        if (! $ctx || ! $item || ! $result || ! $this->canVerify($ctx['tenantId'])) return redirect()->back()->with('error', 'You are not authorized to change patient result release.');
        if ($result['status'] !== 'verified') return redirect()->back()->with('error', 'Only a verified result can be released to the patient portal.');
        $release = (string) $this->request->getPost('release_to_patient') === '1';
        if ($release === (bool) ($result['patient_portal_released_at'] ?? null)) return redirect()->back()->with('success', $release
            ? 'Diagnostic result is already released to the patient portal.'
            : 'Diagnostic result is already unavailable in the patient portal.');
        $now = date('Y-m-d H:i:s');
        $db = db_connect();
        $db->transBegin();
        $db->table('diagnostic_results')->where('tenant_id', $ctx['tenantId'])->where('id', $resultId)->where('status', 'verified')->update([
            'patient_portal_released_at' => $release ? ($result['patient_portal_released_at'] ?: $now) : null,
            'patient_portal_released_by' => $release ? (int) session()->get('user_id') : null,
            'updated_at' => $now,
        ]);
        if ($db->transStatus() === false || $db->affectedRows() !== 1) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Could not update patient portal release status.');
        }
        $this->writeLog($ctx['tenantId'], $resultId, $release ? 'released_to_patient_portal' : 'patient_portal_release_revoked',
            ['patient_portal_released_at' => $result['patient_portal_released_at'] ?? null],
            ['patient_portal_released_at' => $release ? ($result['patient_portal_released_at'] ?: $now) : null], null);
        if (! $db->transStatus()) { $db->transRollback(); return redirect()->back()->with('error', 'Could not record the patient portal release change.'); }
        $db->transCommit();
        return redirect()->to($this->resultUrl($ctx, $encounterId, $requestId, $itemId, $resultId))->with('success', $release
            ? 'Diagnostic result released to the patient portal.'
            : 'Diagnostic result removed from the patient portal.');
    }

    public function beginAmendment(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        $result = $ctx ? $this->result($ctx['tenantId'], $requestId, $itemId, $resultId) : null;
        $reason = trim((string) $this->request->getPost('reason'));
        if (! $ctx || ! $item || ! $result || ! $this->canRecord() || $result['status'] !== 'verified') return redirect()->back()->with('error', 'Only a verified result can be amended.');
        if ($reason === '' || strlen($reason) > 65535) return redirect()->back()->with('error', 'An amendment reason is required.');
        $latest = $this->latestResult($ctx['tenantId'], $itemId);
        if (! $latest || (int) $latest['id'] !== $resultId) return redirect()->back()->with('error', 'Only the latest verified result can be amended.');
        $db = db_connect();
        $db->transBegin();
        try {
            $locked = $db->query('SELECT * FROM diagnostic_results WHERE tenant_id = ? AND id = ? FOR UPDATE', [$ctx['tenantId'], $resultId])->getRowArray();
            if (! $locked || $locked['status'] !== 'verified') throw new \RuntimeException('Result status changed; reload and try again.');
            $version = (int) $db->table('diagnostic_results')->where('tenant_id', $ctx['tenantId'])->where('diagnostic_request_item_id', $itemId)->countAllResults() + 1;
            $db->table('diagnostic_results')->where('tenant_id', $ctx['tenantId'])->where('id', $resultId)->update(['status' => 'amended', 'updated_at' => date('Y-m-d H:i:s')]);
            $newId = (new DiagnosticResultModel())->insert([
                'tenant_id' => $ctx['tenantId'], 'diagnostic_request_id' => $requestId, 'diagnostic_request_item_id' => $itemId,
                'patient_id' => $locked['patient_id'], 'encounter_id' => $encounterId, 'version_number' => $version,
                'amends_result_id' => $resultId, 'amendment_reason' => $reason, 'result_type' => $locked['result_type'],
                'result_value' => $locked['result_value'], 'numeric_value' => $locked['numeric_value'], 'result_unit' => $locked['result_unit'],
                'reference_range' => $locked['reference_range'], 'abnormal_flag' => $locked['abnormal_flag'],
                'interpretation' => $locked['interpretation'], 'performed_at' => $locked['performed_at'],
                'recorded_by' => session()->get('user_id'), 'status' => 'draft',
            ]);
            if (! $newId) throw new \RuntimeException('Could not create amendment draft.');
            $this->writeLog($ctx['tenantId'], $resultId, 'amendment_started', ['status' => 'verified'], ['status' => 'amended', 'replacement_result_id' => $newId], $reason);
            $this->writeLog($ctx['tenantId'], (int) $newId, 'amendment_created', null, ['version_number' => $version, 'amends_result_id' => $resultId], $reason);
            if (! $db->transStatus()) throw new \RuntimeException('Amendment creation failed.');
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            return redirect()->back()->with('error', $exception->getMessage());
        }
        return redirect()->to($this->resultUrl($ctx, $encounterId, $requestId, $itemId, (int) $newId) . '/edit')->with('success', 'Amendment draft created. The verified version is preserved in history.');
    }

    public function markClinicianReviewed(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        $result = $ctx ? $this->result($ctx['tenantId'], $requestId, $itemId, $resultId) : null;
        $doctor = $ctx ? $this->authorizedDoctor($ctx['tenantId']) : null;
        if (! $ctx || ! $item || ! $result || ! $doctor || (int) $doctor['id'] !== (int) $item['doctor_id'] || $result['status'] !== 'verified') return redirect()->back()->with('error', 'Only the assigned clinician can review a verified result.');
        $now = date('Y-m-d H:i:s');
        $db = db_connect();
        $db->table('diagnostic_results')->where('tenant_id', $ctx['tenantId'])->where('id', $resultId)->where('status', 'verified')->where('clinician_reviewed_at', null)->update(['clinician_reviewed_by' => session()->get('user_id'), 'clinician_reviewed_at' => $now, 'updated_at' => $now]);
        if ($db->affectedRows() !== 1) return redirect()->back()->with('error', 'The result was already reviewed or its status changed.');
        $this->writeLog($ctx['tenantId'], $resultId, 'clinician_reviewed', ['clinician_reviewed_at' => $result['clinician_reviewed_at']], ['clinician_reviewed_by' => session()->get('user_id'), 'clinician_reviewed_at' => $now], null);
        return redirect()->to($this->resultUrl($ctx, $encounterId, $requestId, $itemId, $resultId))->with('success', 'Result review recorded.');
    }

    public function acknowledgeCriticalAlert(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        return $this->transitionCriticalAlert($encounterId, $requestId, $itemId, $resultId, $requestedTenantId, 'acknowledged');
    }

    public function resolveCriticalAlert(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        return $this->transitionCriticalAlert($encounterId, $requestId, $itemId, $resultId, $requestedTenantId, 'resolved');
    }

    public function escalateCriticalAlert(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId = null)
    {
        return $this->transitionCriticalAlert($encounterId, $requestId, $itemId, $resultId, $requestedTenantId, 'escalated');
    }

    private function transitionCriticalAlert(int $encounterId, int $requestId, int $itemId, int $resultId, ?int $requestedTenantId, string $nextStatus)
    {
        $ctx = $this->context($requestedTenantId);
        $item = $ctx ? $this->requestItem($ctx['tenantId'], $encounterId, $requestId, $itemId) : null;
        if (! $ctx || ! $item || ! $this->canManageCriticalAlert($ctx['tenantId'], (int) $item['doctor_id'])) return redirect()->back()->with('error', 'You are not authorized to manage this critical result alert.');
        $db = db_connect();
        $alert = $db->table('diagnostic_critical_alerts')->where('tenant_id', $ctx['tenantId'])->where('diagnostic_result_id', $resultId)->get()->getRowArray();
        if (! $alert) return redirect()->back()->with('error', 'No critical result alert exists.');
        $userId = (int) session()->get('user_id');
        $now = date('Y-m-d H:i:s');
        if ($nextStatus === 'acknowledged') {
            if (! in_array($alert['status'], ['pending', 'escalated'], true)) return redirect()->back()->with('error', 'This alert has already been acknowledged or resolved.');
            $changes = ['status' => 'acknowledged', 'acknowledged_by' => $userId, 'acknowledged_at' => $now, 'updated_at' => $now];
        } elseif ($nextStatus === 'escalated') {
            $reason = trim((string) $this->request->getPost('reason'));
            if ($reason === '' || strlen($reason) > 65535) return redirect()->back()->with('error', 'Document why this alert is being escalated.');
            if (! in_array($alert['status'], ['pending', 'acknowledged'], true)) return redirect()->back()->with('error', 'This alert cannot be escalated in its current status.');
            $changes = ['status' => 'escalated', 'updated_at' => $now];
        } else {
            $notes = trim((string) $this->request->getPost('resolution_notes'));
            if ($notes === '' || strlen($notes) > 65535) return redirect()->back()->with('error', 'Document the clinical response before resolving the alert.');
            if (! in_array($alert['status'], ['acknowledged', 'escalated'], true)) return redirect()->back()->with('error', 'Acknowledge the alert before resolving it.');
            $changes = ['status' => 'resolved', 'resolved_by' => $userId, 'resolved_at' => $now, 'resolution_notes' => $notes, 'updated_at' => $now];
        }
        $db->transBegin();
        $db->table('diagnostic_critical_alerts')->where('tenant_id', $ctx['tenantId'])->where('id', $alert['id'])->where('status', $alert['status'])->update($changes);
        if ($db->affectedRows() !== 1) { $db->transRollback(); return redirect()->back()->with('error', 'Alert status changed; reload and try again.'); }
        $reason = $changes['resolution_notes'] ?? (trim((string) $this->request->getPost('reason')) ?: null);
        $db->table('diagnostic_alert_logs')->insert(['tenant_id' => $ctx['tenantId'], 'diagnostic_critical_alert_id' => $alert['id'], 'action' => $nextStatus, 'previous_value' => json_encode(['status' => $alert['status']]), 'new_value' => json_encode($changes), 'reason' => $reason, 'actor_id' => $userId, 'occurred_at' => $now]);
        if (! $db->transStatus()) { $db->transRollback(); return redirect()->back()->with('error', 'Could not update the critical alert.'); }
        $db->transCommit();
        $message = ['resolved' => 'Alert resolved; the result remains in the clinical record.', 'escalated' => 'Alert escalation recorded.', 'acknowledged' => 'Critical alert acknowledged. Document clinical action separately before resolving it.'][$nextStatus];
        return redirect()->to($this->resultUrl($ctx, $encounterId, $requestId, $itemId, $resultId))->with('success', $message);
    }

    public function download(int $resultId, int $attachmentId, ?int $requestedTenantId = null)
    {
        $ctx = $this->context($requestedTenantId);
        $attachment = $ctx ? (new DiagnosticResultAttachmentModel())->where('tenant_id', $ctx['tenantId'])->where('diagnostic_result_id', $resultId)->find($attachmentId) : null;
        if (! $ctx || ! $attachment) return $this->response->setStatusCode(404);
        $result = (new DiagnosticResultModel())->where('tenant_id', $ctx['tenantId'])->find($resultId);
        if (! $result || (in_array($result['status'], ['draft', 'pending_review', 'rejected'], true) && ! $this->canRecord())) return $this->response->setStatusCode(403);
        $base = realpath(WRITEPATH . 'uploads/diagnostic-results');
        $path = realpath(WRITEPATH . $attachment['file_path']);
        if (! $base || ! $path || ! str_starts_with($path, $base . DIRECTORY_SEPARATOR) || ! is_file($path)) return $this->response->setStatusCode(404);
        return $this->response->download($path, null)->setFileName($attachment['file_name']);
    }

    private function readResult(string $expectedType, bool $hasExistingAttachments = false): array
    {
        $resultType = (string) $this->request->getPost('result_type');
        if ($resultType !== $expectedType) return [[], ['The result type must match the diagnostic catalog.']];
        $raw = trim((string) $this->request->getPost('result_value'));
        $numericRaw = trim((string) $this->request->getPost('numeric_value'));
        $numeric = null;
        $errors = [];
        if ($resultType === 'numeric') {
            $numericRaw = $numericRaw !== '' ? $numericRaw : $raw;
            if ($numericRaw === '' || ! is_numeric($numericRaw) || abs((float) $numericRaw) > 9999999999.99999) $errors[] = 'Enter a valid numeric result.';
            else { $numeric = round((float) $numericRaw, 5); if ($raw === '') $raw = (string) $numeric; }
        }
        if (strlen($raw) > 16777215) $errors[] = 'Result value is too long.';
        if (! in_array($resultType, ['numeric', 'report'], true) && $raw === '') $errors[] = 'Enter a result value.';
        if ($resultType === 'report' && $raw === '' && ! $this->hasUpload() && ! $hasExistingAttachments) $errors[] = 'Enter a report summary or attach a report.';
        $flag = (string) $this->request->getPost('abnormal_flag');
        if (! in_array($flag, ['normal', 'low', 'high', 'critical', 'not_applicable'], true)) $errors[] = 'Choose a valid abnormal flag.';
        $unit = trim((string) $this->request->getPost('result_unit'));
        $range = trim((string) $this->request->getPost('reference_range'));
        $interpretation = trim((string) $this->request->getPost('interpretation'));
        if (strlen($unit) > 50 || strlen($range) > 255 || strlen($interpretation) > 65535) $errors[] = 'One or more result details exceed their allowed length.';
        $performed = trim((string) $this->request->getPost('performed_at'));
        $performedAt = null;
        if ($performed !== '') {
            $timestamp = strtotime($performed);
            if ($timestamp === false) $errors[] = 'Enter a valid performed date and time.';
            else $performedAt = date('Y-m-d H:i:s', $timestamp);
        }
        $errors = array_merge($errors, $this->validateUploads());
        return [[
            'result_type' => $resultType, 'result_value' => $raw ?: null, 'numeric_value' => $numeric,
            'result_unit' => $unit ?: null, 'reference_range' => $range ?: null, 'abnormal_flag' => $flag,
            'interpretation' => $interpretation ?: null, 'performed_at' => $performedAt,
        ], array_values(array_unique($errors))];
    }

    private function storeAttachments(int $tenantId, int $resultId): void
    {
        $files = $this->files();
        if (! $files) return;
        $directory = WRITEPATH . 'uploads/diagnostic-results/' . $tenantId . '/' . $resultId;
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) throw new \RuntimeException('Could not create private attachment storage.');
        $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        $stored = [];
        try {
            foreach ($files as $file) {
                if (! $file->isValid() || $file->hasMoved()) throw new \RuntimeException('An attachment upload is invalid.');
                $mime = $file->getMimeType();
                if (! isset($allowed[$mime]) || $file->getSize() > 10 * 1024 * 1024) throw new \RuntimeException('Only PDF, JPEG, and PNG attachments up to 10 MB are allowed.');
                $storedName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                $file->move($directory, $storedName, false);
                $relativePath = 'uploads/diagnostic-results/' . $tenantId . '/' . $resultId . '/' . $storedName;
                (new DiagnosticResultAttachmentModel())->insert([
                    'tenant_id' => $tenantId, 'diagnostic_result_id' => $resultId,
                    'file_name' => mb_substr(basename($file->getClientName()), 0, 255), 'stored_file_name' => $storedName,
                    'file_path' => $relativePath, 'mime_type' => $mime, 'file_size' => $file->getSize(),
                    'uploaded_by' => session()->get('user_id'), 'uploaded_at' => date('Y-m-d H:i:s'),
                ]);
                $this->writeLog($tenantId, $resultId, 'attachment_uploaded', null, ['file_name' => basename($file->getClientName()), 'mime_type' => $mime, 'file_size' => $file->getSize()], null);
                $stored[] = WRITEPATH . $relativePath;
            }
        } catch (Throwable $exception) {
            foreach ($stored as $path) if (is_file($path)) unlink($path);
            throw $exception;
        }
    }

    private function files(): array
    {
        $files = $this->request->getFileMultiple('attachments');
        if (! is_array($files)) return [];
        return array_values(array_filter($files, static fn ($file) => $file instanceof UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE));
    }

    private function validateUploads(): array
    {
        $errors = [];
        foreach ($this->files() as $file) {
            if (! $file->isValid()) { $errors[] = 'One or more attachments could not be uploaded.'; continue; }
            if (! in_array($file->getMimeType(), ['application/pdf', 'image/jpeg', 'image/png'], true)) $errors[] = 'Attachments must be PDF, JPEG, or PNG files.';
            if ($file->getSize() > 10 * 1024 * 1024) $errors[] = 'Each attachment must be 10 MB or smaller.';
        }
        return array_values(array_unique($errors));
    }

    private function hasUpload(): bool { return count($this->files()) > 0; }

    private function formData(array $ctx, array $item, ?array $result): array
    {
        return ['title' => $result ? 'Edit diagnostic result' : 'Record diagnostic result', 'item' => $item, 'result' => $result, 'routeBase' => $ctx['routeBase'],
            'resultBase' => $result ? $this->resultUrl($ctx, (int) $item['encounter_id'], (int) $item['diagnostic_request_id'], (int) $item['id'], (int) $result['id']) : null,
            'allowedResultType' => $item['catalog_result_type']];
    }

    private function context(?int $requestedTenantId): ?array
    {
        $super = session()->get('role') === 'superadmin';
        $tenantId = $super ? (int) ($requestedTenantId ?? $this->currentTenantId()) : (int) session()->get('tenant_id');
        if ($tenantId <= 0 || (! $super && (! in_array(session()->get('role'), ['tenant_admin', 'tenant_user'], true) || $requestedTenantId !== null))) return null;
        if (! db_connect()->table('tenants')->where('id', $tenantId)->countAllResults()) return null;
        $routeBase = $super && $requestedTenantId !== null ? "/superadmin/tenants/{$tenantId}/patient-encounters" : '/tenant/patient-encounters';
        return ['tenantId' => $tenantId, 'routeBase' => $routeBase, 'super' => $super];
    }

    private function requestItem(int $tenantId, int $encounterId, int $requestId, int $itemId): ?array
    {
        return db_connect()->table('diagnostic_request_items i')
            ->select('i.*,i.status item_status,r.patient_id,r.encounter_id,r.doctor_id,r.request_no,r.status request_status,t.result_type catalog_result_type,t.result_unit,t.reference_range')
            ->join('diagnostic_requests r', 'r.id=i.diagnostic_request_id AND r.tenant_id=i.tenant_id')
            ->join('diagnostic_test_catalog t', 't.id=i.diagnostic_test_id')
            ->where('i.tenant_id', $tenantId)->where('r.encounter_id', $encounterId)->where('r.id', $requestId)->where('i.id', $itemId)
            ->get()->getRowArray();
    }

    private function result(int $tenantId, int $requestId, int $itemId, int $resultId): ?array
    {
        return (new DiagnosticResultModel())->where('tenant_id', $tenantId)->where('diagnostic_request_id', $requestId)
            ->where('diagnostic_request_item_id', $itemId)->find($resultId);
    }

    private function latestResult(int $tenantId, int $itemId): ?array
    {
        return (new DiagnosticResultModel())->where('tenant_id', $tenantId)->where('diagnostic_request_item_id', $itemId)->orderBy('version_number', 'DESC')->first();
    }

    private function authorizedDoctor(int $tenantId): ?array
    {
        $userId = (int) session()->get('user_id');
        return $userId > 0 ? (new DoctorProfileModel())->where('tenant_id', $tenantId)->where('user_id', $userId)->where('status', 'active')->first() : null;
    }

    private function canRecord(): bool
    {
        return in_array(session()->get('role'), ['tenant_admin', 'superadmin'], true) || PageAccess::can('diagnostic_results', true) || PageAccess::can('patient_encounters', true);
    }

    private function canVerify(int $tenantId): bool
    {
        return in_array(session()->get('role'), ['tenant_admin', 'superadmin'], true) || PageAccess::can('diagnostic_result_verification', true);
    }

    private function canManageCriticalAlert(int $tenantId, int $assignedDoctorId): bool
    {
        if (in_array(session()->get('role'), ['tenant_admin', 'superadmin'], true) || PageAccess::can('diagnostic_result_verification', true)) return true;
        $doctor = $this->authorizedDoctor($tenantId);
        return $doctor !== null && (int) $doctor['id'] === $assignedDoctorId;
    }

    private function createCriticalAlert(int $tenantId, array $result, array $item, string $now): void
    {
        $db = db_connect();
        if ($db->table('diagnostic_critical_alerts')->where('tenant_id', $tenantId)->where('diagnostic_result_id', $result['id'])->countAllResults() > 0) return;
        $doctorUserId = (new DoctorProfileModel())->select('user_id')->where('tenant_id', $tenantId)->where('id', $item['doctor_id'])->first()['user_id'] ?? null;
        $alertId = $db->table('diagnostic_critical_alerts')->insert([
            'tenant_id' => $tenantId, 'diagnostic_result_id' => $result['id'], 'patient_id' => $result['patient_id'],
            'encounter_id' => $result['encounter_id'], 'alert_type' => 'critical_finding', 'severity' => 'critical',
            'alert_message' => 'Critical diagnostic finding: ' . $item['test_name_snapshot'] . ' (' . $item['test_code_snapshot'] . ').',
            'status' => 'pending', 'assigned_to' => $doctorUserId, 'created_at' => $now,
        ]);
        if ($alertId) $db->table('diagnostic_alert_logs')->insert([
            'tenant_id' => $tenantId, 'diagnostic_critical_alert_id' => $alertId, 'action' => 'created',
            'new_value' => json_encode(['status' => 'pending', 'assigned_to' => $doctorUserId]), 'actor_id' => (int) session()->get('user_id'), 'occurred_at' => $now,
        ]);
    }

    private function itemUrl(array $ctx, int $encounterId, int $requestId, int $itemId): string
    {
        return $ctx['routeBase'] . '/' . $encounterId . '/diagnostic-requests/' . $requestId . '/items/' . $itemId;
    }

    private function resultUrl(array $ctx, int $encounterId, int $requestId, int $itemId, int $resultId): string
    {
        return $this->itemUrl($ctx, $encounterId, $requestId, $itemId) . '/results/' . $resultId;
    }

    private function completeRequestItemIfReady(int $tenantId, int $requestId, int $itemId, string $now): void
    {
        $db = db_connect();
        $db->table('diagnostic_request_items')->where('tenant_id', $tenantId)->where('diagnostic_request_id', $requestId)->where('id', $itemId)->update(['status' => 'completed', 'updated_at' => $now]);
        $items = $db->table('diagnostic_request_items')->where('tenant_id', $tenantId)->where('diagnostic_request_id', $requestId)->get()->getResultArray();
        $allFinal = $items && count(array_filter($items, static fn ($item) => in_array($item['status'], ['completed', 'cancelled'], true))) === count($items);
        $hasStarted = count(array_filter($items, static fn ($item) => in_array($item['status'], ['in_progress', 'completed'], true))) > 0;
        $status = $allFinal ? 'completed' : ($hasStarted ? 'in_progress' : 'requested');
        $db->table('diagnostic_requests')->where('tenant_id', $tenantId)->where('id', $requestId)->update(['status' => $status, 'updated_at' => $now]);
    }

    private function resultSnapshot(array $result): array
    {
        return array_intersect_key($result, array_flip(['result_type', 'result_value', 'numeric_value', 'result_unit', 'reference_range', 'abnormal_flag', 'interpretation', 'performed_at', 'status']));
    }

    private function writeLog(int $tenantId, int $resultId, string $action, mixed $before, mixed $after, ?string $reason): void
    {
        (new DiagnosticResultLogModel())->insert([
            'tenant_id' => $tenantId, 'diagnostic_result_id' => $resultId, 'action' => $action,
            'previous_value' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'new_value' => $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'reason' => $reason, 'actor_id' => session()->get('user_id'), 'occurred_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function logEncounter(int $tenantId, int $encounterId, string $action, string $details, string $when): void
    {
        db_connect()->table('patient_encounter_logs')->insert(['tenant_id' => $tenantId, 'encounter_id' => $encounterId,
            'previous_status' => null, 'new_status' => $action, 'action_notes' => $details,
            'performed_by' => session()->get('user_id') ?: null, 'performed_at' => $when]);
    }
}
