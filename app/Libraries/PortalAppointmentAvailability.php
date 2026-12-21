<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;

class PortalAppointmentAvailability
{
    private const BLOCKING_STATUSES = ['pending', 'confirmed', 'checked_in', 'in_progress'];

    public function slots(int $tenantId, int $patientId, int $branchId, int $doctorId, string $date, int $durationMinutes, ?int $exceptAppointmentId = null): array
    {
        $db = db_connect();
        $tenant = $db->table('tenants')->where('id', $tenantId)->where('status', 'active')->get()->getRowArray();
        $branch = $db->table('clinic_branches')->where('tenant_id', $tenantId)->where('id', $branchId)->where('status', 'active')->get()->getRowArray();
        $doctor = $db->table('doctor_profiles')->where('tenant_id', $tenantId)->where('id', $doctorId)->where('status', 'active')->get()->getRowArray();
        if (! $tenant || ! $branch || ! $doctor || ! $db->table('doctor_branch')->where('tenant_id', $tenantId)->where('branch_id', $branchId)->where('doctor_id', $doctorId)->where('status', 'active')->countAllResults()) {
            return ['error' => 'That clinic, branch, or doctor is not available.', 'slots' => []];
        }
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (! $parsedDate || $parsedDate->format('Y-m-d') !== $date) return ['error' => 'Choose a valid appointment date.', 'slots' => []];
        $timezoneName = $branch['timezone'] ?: 'Asia/Manila';
        try { $timezone = new DateTimeZone($timezoneName); } catch (\Throwable) { $timezone = new DateTimeZone('Asia/Manila'); }
        $now = new DateTimeImmutable('now', $timezone);
        if ($parsedDate->format('Y-m-d') < $now->format('Y-m-d')) return ['error' => 'Appointments cannot be booked in the past.', 'slots' => []];

        $weekday = (int) $parsedDate->format('w');
        $schedule = $db->table('clinic_schedules')->where('tenant_id', $tenantId)->where('branch_id', $branchId)->where('day_of_week', $weekday)->get()->getRowArray();
        $opening = null;
        $closing = null;

        $monthDay = substr($date, 5);
        $holidays = $db->table('clinic_holidays')->where('tenant_id', $tenantId)->where('status', 'active')
            ->groupStart()->where('branch_id', null)->orWhere('branch_id', $branchId)->groupEnd()->get()->getResultArray();
        $specialHours = [];
        foreach ($holidays as $holiday) {
            $matches = (int) $holiday['is_recurring'] === 1
                ? substr($holiday['holiday_date'], 5) === $monthDay
                : $holiday['holiday_date'] === $date;
            if (! $matches) continue;
            $type = $holiday['holiday_type'] ?? 'regular';
            if (in_array($type, ['regular', 'special_non_working'], true)) return ['error' => 'The clinic is closed for a holiday on this date.', 'slots' => []];
            if ($type === 'doctor_leave' && ($holiday['doctor_id'] === null || (int) $holiday['doctor_id'] === $doctorId)) {
                return ['error' => 'The selected doctor is unavailable on this date.', 'slots' => []];
            }
            if ($type === 'half_day') {
                $blockedStart = $this->minutes($holiday['restricted_start_time'] ?? null);
                $blockedEnd = $this->minutes($holiday['restricted_end_time'] ?? null);
                if ($blockedStart === null || $blockedEnd === null) return ['error' => 'The clinic is closed for part of this holiday.', 'slots' => []];
            }
            if ($type === 'special_hours') $specialHours[] = $holiday;
        }
        if ($specialHours) {
            usort($specialHours, static fn (array $a, array $b): int => (int) ($b['branch_id'] !== null) <=> (int) ($a['branch_id'] !== null));
            $opening = $this->minutes($specialHours[0]['opening_time'] ?? null);
            $closing = $this->minutes($specialHours[0]['closing_time'] ?? null);
            if ($opening === null || $closing === null || $closing <= $opening) return ['error' => 'Special clinic hours are not configured correctly.', 'slots' => []];
        } else {
            if (! $schedule || (int) $schedule['is_closed'] === 1) return ['error' => 'The clinic is closed on this date.', 'slots' => []];
            $opening = $this->minutes($schedule['opening_time']);
            $closing = $this->minutes($schedule['closing_time']);
            if ($opening === null || $closing === null || $closing <= $opening) return ['error' => 'Clinic hours are not configured for this date.', 'slots' => []];
        }

        $slots = [];
        for ($start = $opening; $start + $durationMinutes <= $closing; $start += 30) {
            $end = $start + $durationMinutes;
            if ($date === $now->format('Y-m-d') && $start <= ((int) $now->format('G') * 60 + (int) $now->format('i'))) continue;
            if ($this->overlapsHalfDay($holidays, $date, $start, $end)) continue;
            $startTime = $this->time($start);
            $endTime = $this->time($end);
            $doctorConflict = $db->table('appointments')->where('tenant_id', $tenantId)->where('doctor_id', $doctorId)
                ->where('appointment_date', $date)->whereIn('status', self::BLOCKING_STATUSES)
                ->where('start_time <', $endTime)->where('end_time >', $startTime)->where('deleted_at', null);
            if ($exceptAppointmentId !== null) $doctorConflict->where('id !=', $exceptAppointmentId);
            if ($doctorConflict->countAllResults() > 0) continue;
            $patientConflict = $db->table('appointments')->where('tenant_id', $tenantId)->where('patient_id', $patientId)
                ->where('appointment_date', $date)->whereIn('status', self::BLOCKING_STATUSES)
                ->where('start_time <', $endTime)->where('end_time >', $startTime)->where('deleted_at', null);
            if ($exceptAppointmentId !== null) $patientConflict->where('id !=', $exceptAppointmentId);
            if ($patientConflict->countAllResults() > 0) continue;
            $slots[] = ['start_time' => $startTime, 'end_time' => $endTime];
        }
        return ['error' => null, 'slots' => $slots];
    }

    private function overlapsHalfDay(array $holidays, string $date, int $start, int $end): bool
    {
        foreach ($holidays as $holiday) {
            if (($holiday['holiday_type'] ?? '') !== 'half_day') continue;
            $matches = (int) $holiday['is_recurring'] === 1
                ? substr($holiday['holiday_date'], 5) === substr($date, 5)
                : $holiday['holiday_date'] === $date;
            if (! $matches) continue;
            $blockedStart = $this->minutes($holiday['restricted_start_time'] ?? null);
            $blockedEnd = $this->minutes($holiday['restricted_end_time'] ?? null);
            if ($blockedStart === null || $blockedEnd === null || ($start < $blockedEnd && $end > $blockedStart)) return true;
        }
        return false;
    }

    private function minutes(?string $time): ?int
    {
        if ($time === null || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d/', $time)) return null;
        [$hours, $minutes] = array_map('intval', explode(':', substr($time, 0, 5)));
        return $hours * 60 + $minutes;
    }

    private function time(int $minutes): string
    {
        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }
}
