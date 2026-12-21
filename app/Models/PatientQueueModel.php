<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PatientQueueModel extends Model
{
    protected $table = 'patient_queues';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'branch_id', 'patient_id', 'appointment_id', 'doctor_id', 'queue_date',
        'queue_number', 'queue_code', 'queue_type', 'priority_level', 'status', 'checked_in_at',
        'called_at', 'started_at', 'completed_at', 'consultation_room', 'notes', 'created_by', 'updated_by',
        'deleted_at',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;

    /**
     * Allocate the next number for one tenant, branch, and day.
     * Call this inside the transaction that creates the queue entry.
     *
     * @return array{queue_number:int, queue_code:string}
     */
    public static function nextQueueNumber(int $tenantId, int $branchId, string $queueDate): array
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $queueDate);
        if ($tenantId <= 0 || $branchId <= 0 || ! $date || $date->format('Y-m-d') !== $queueDate) {
            throw new InvalidArgumentException('A tenant, branch, and valid queue date are required.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $db->query(
                'INSERT IGNORE INTO patient_queue_sequences (tenant_id, branch_id, queue_date, current_number) VALUES (?, ?, ?, 0)',
                [$tenantId, $branchId, $queueDate]
            );
            $sequence = $db->query(
                'SELECT current_number FROM patient_queue_sequences WHERE tenant_id = ? AND branch_id = ? AND queue_date = ? FOR UPDATE',
                [$tenantId, $branchId, $queueDate]
            )->getRowArray();
            if (! $sequence) throw new RuntimeException('Could not reserve a queue number.');

            $nextNumber = (int) $sequence['current_number'] + 1;
            $db->table('patient_queue_sequences')->where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)->where('queue_date', $queueDate)
                ->update(['current_number' => $nextNumber]);
            if (! $db->transStatus()) throw new RuntimeException('Could not update the queue number sequence.');
            $db->transCommit();

            return ['queue_number' => $nextNumber, 'queue_code' => 'Q-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT)];
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    /** Update the queue state and append its audit entry as one transaction. */
    public function transitionStatus(int $tenantId, int $queueId, string $newStatus, ?int $performedBy = null, ?string $notes = null): bool
    {
        $statuses = ['waiting', 'called', 'in_progress', 'completed', 'skipped', 'cancelled'];
        if (! in_array($newStatus, $statuses, true)) throw new InvalidArgumentException('Invalid queue status.');

        $db = db_connect();
        $db->transBegin();
        try {
            $queue = $db->query(
                'SELECT id, status, tenant_id, branch_id, patient_id, appointment_id, doctor_id, queue_date, called_at, started_at, completed_at FROM patient_queues WHERE tenant_id = ? AND id = ? AND deleted_at IS NULL FOR UPDATE',
                [$tenantId, $queueId]
            )->getRowArray();
            if (! $queue) throw new RuntimeException('Queue entry not found.');
            if ($queue['status'] === $newStatus) {
                $db->transCommit();
                return false;
            }

            $transitions = [
                'waiting' => ['called', 'skipped', 'cancelled'],
                'called' => ['in_progress', 'skipped', 'cancelled'],
                'in_progress' => ['completed', 'cancelled'],
                'completed' => [], 'skipped' => [], 'cancelled' => [],
            ];
            if (! in_array($newStatus, $transitions[$queue['status']] ?? [], true)) {
                throw new InvalidArgumentException('That queue status transition is not allowed.');
            }
            if ($newStatus === 'completed' && $db->table('patient_encounters')->where('tenant_id', $tenantId)
                ->where('queue_id', $queueId)->where('status', 'in_progress')->countAllResults() > 0) {
                throw new InvalidArgumentException('Complete this consultation from its patient encounter record.');
            }

            $branch = $db->table('clinic_branches')->select('timezone')->where('tenant_id', $tenantId)
                ->where('id', $queue['branch_id'])->get()->getRowArray();
            try {
                $now = (new DateTimeImmutable('now', new DateTimeZone($branch['timezone'] ?? date_default_timezone_get())))->format('Y-m-d H:i:s');
            } catch (Throwable) {
                $now = date('Y-m-d H:i:s');
            }
            $updates = ['status' => $newStatus, 'updated_by' => $performedBy, 'updated_at' => $now];
            if ($newStatus === 'called' && $queue['called_at'] === null) $updates['called_at'] = $now;
            if ($newStatus === 'in_progress' && $queue['started_at'] === null) $updates['started_at'] = $now;
            if ($newStatus === 'completed' && $queue['completed_at'] === null) $updates['completed_at'] = $now;
            $db->table('patient_queues')->where('tenant_id', $tenantId)->where('id', $queueId)->update($updates);

            if ($newStatus === 'in_progress') {
                $encounter = $db->table('patient_encounters')->where('tenant_id', $tenantId)
                    ->where('queue_id', $queueId)->get()->getRowArray();
                if (! $encounter) {
                    $placeholder = 'ENC-' . str_replace('-', '', $queue['queue_date']) . '-' . strtoupper(bin2hex(random_bytes(5)));
                    $db->table('patient_encounters')->insert([
                        'tenant_id' => $tenantId, 'queue_id' => $queueId, 'branch_id' => $queue['branch_id'],
                        'patient_id' => $queue['patient_id'], 'appointment_id' => $queue['appointment_id'],
                        'doctor_id' => $queue['doctor_id'], 'encounter_date' => $queue['queue_date'],
                        'encounter_no' => $placeholder, 'encounter_type' => 'consultation',
                        'status' => 'in_progress', 'started_at' => $now, 'created_by' => $performedBy,
                    ]);
                    $encounterId = (int) $db->insertID();
                    if ($encounterId <= 0) throw new RuntimeException('Could not create the patient encounter.');
                    $db->table('patient_encounters')->where('tenant_id', $tenantId)->where('id', $encounterId)
                        ->update(['encounter_no' => 'ENC-' . str_replace('-', '', $queue['queue_date']) . '-' . str_pad((string) $encounterId, 6, '0', STR_PAD_LEFT)]);
                    $db->table('patient_encounter_logs')->insert([
                        'tenant_id' => $tenantId, 'encounter_id' => $encounterId, 'previous_status' => null,
                        'new_status' => 'in_progress', 'action_notes' => 'Encounter started from patient queue.',
                        'performed_by' => $performedBy, 'performed_at' => $now,
                    ]);
                }
            } elseif (in_array($newStatus, ['completed', 'cancelled'], true)) {
                $encounterStatus = $newStatus === 'completed' ? 'completed' : 'cancelled';
                $encounterUpdate = ['status' => $encounterStatus, 'updated_by' => $performedBy, 'updated_at' => $now];
                if ($newStatus === 'completed') $encounterUpdate['completed_at'] = $now;
                if ($notes !== null && $newStatus === 'completed') $encounterUpdate['notes'] = $notes;
                $encounter = $db->table('patient_encounters')->where('tenant_id', $tenantId)->where('queue_id', $queueId)
                    ->where('status', 'in_progress')->get()->getRowArray();
                $db->table('patient_encounters')->where('tenant_id', $tenantId)->where('queue_id', $queueId)
                    ->where('status', 'in_progress')->update($encounterUpdate);
                if ($encounter) $db->table('patient_encounter_logs')->insert([
                    'tenant_id' => $tenantId, 'encounter_id' => $encounter['id'], 'previous_status' => 'in_progress',
                    'new_status' => $encounterStatus, 'action_notes' => $notes ?: 'Encounter status updated from patient queue.',
                    'performed_by' => $performedBy, 'performed_at' => $now,
                ]);
            }

            if ($queue['appointment_id'] !== null) {
                $appointmentStatus = match ($newStatus) {
                    'in_progress' => 'in_progress', 'completed' => 'completed',
                    'cancelled' => 'cancelled', 'skipped' => 'no_show', default => null,
                };
                if ($appointmentStatus !== null) {
                    $appointmentUpdates = ['status' => $appointmentStatus, 'updated_by' => $performedBy, 'updated_at' => $now];
                    if ($newStatus === 'in_progress') $appointmentUpdates['started_at'] = $now;
                    if ($newStatus === 'completed') $appointmentUpdates['completed_at'] = $now;
                    if ($newStatus === 'cancelled') $appointmentUpdates['cancelled_at'] = $now;
                    $appointment = $db->table('appointments')->select('status')->where('tenant_id', $tenantId)->where('id', $queue['appointment_id'])
                        ->whereIn('status', ['checked_in', 'in_progress'])->get()->getRowArray();
                    $db->table('appointments')->where('tenant_id', $tenantId)->where('id', $queue['appointment_id'])
                        ->whereIn('status', ['checked_in', 'in_progress'])->update($appointmentUpdates);
                    if ($appointment && $db->affectedRows() > 0) {
                        $db->table('appointment_status_logs')->insert(['tenant_id' => $tenantId, 'appointment_id' => $queue['appointment_id'],
                            'action' => $appointmentStatus === 'cancelled' ? 'cancelled' : ($appointmentStatus === 'completed' ? 'completed' : 'status_changed'),
                            'old_status' => $appointment['status'], 'new_status' => $appointmentStatus,
                            'actor_type' => 'staff', 'actor_id' => (int) ($performedBy ?? 0), 'details' => 'Updated from patient queue.', 'occurred_at' => $now]);
                    }
                }
            }
            $db->table('patient_queue_logs')->insert([
                'tenant_id' => $tenantId, 'queue_id' => $queueId,
                'previous_status' => $queue['status'], 'new_status' => $newStatus,
                'action_notes' => $notes, 'performed_by' => $performedBy, 'performed_at' => $now,
            ]);
            if (! $db->transStatus()) throw new RuntimeException('Could not record the queue status transition.');
            $db->transCommit();
            return true;
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }
}
