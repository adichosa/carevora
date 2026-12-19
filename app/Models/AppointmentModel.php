<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class AppointmentModel extends Model
{
    protected $table = 'appointments';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'tenant_id', 'branch_id', 'patient_id', 'doctor_id', 'appointment_type_id', 'service_id',
        'appointment_no', 'appointment_date', 'start_time', 'end_time', 'reason', 'notes', 'status',
        'booking_source', 'cancellation_reason', 'cancelled_at', 'checked_in_at', 'started_at', 'completed_at',
        'created_by', 'updated_by', 'deleted_at',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;

    /**
     * Reserve a unique daily appointment number. Call inside the appointment insert transaction
     * when number allocation and appointment creation should commit or roll back together.
     */
    public static function nextAppointmentNumber(int $tenantId, string $appointmentDate): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $appointmentDate);
        if ($tenantId <= 0 || ! $date || $date->format('Y-m-d') !== $appointmentDate) {
            throw new InvalidArgumentException('A tenant and valid appointment date are required.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $db->query(
                'INSERT IGNORE INTO appointment_sequences (tenant_id, appointment_date, current_number) VALUES (?, ?, 0)',
                [$tenantId, $appointmentDate]
            );
            $sequence = $db->query(
                'SELECT current_number FROM appointment_sequences WHERE tenant_id = ? AND appointment_date = ? FOR UPDATE',
                [$tenantId, $appointmentDate]
            )->getRowArray();
            if (! $sequence) throw new RuntimeException('Could not reserve an appointment number.');

            $nextNumber = (int) $sequence['current_number'] + 1;
            $db->table('appointment_sequences')->where('tenant_id', $tenantId)
                ->where('appointment_date', $appointmentDate)->update(['current_number' => $nextNumber]);
            if (! $db->transStatus()) throw new RuntimeException('Could not update the appointment number sequence.');
            $db->transCommit();

            return 'APT-' . $date->format('Ymd') . '-' . str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }
}
