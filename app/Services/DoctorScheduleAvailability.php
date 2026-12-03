<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\DoctorSchedule;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class DoctorScheduleAvailability
{
    public function scheduleForDate($doctorId, string $date): ?DoctorSchedule
    {
        $specialSchedule = DoctorSchedule::where('doctor_id', $doctorId)
            ->where('schedule_type', 'special_date')
            ->where('work_date', $date)
            ->first();

        if ($specialSchedule) {
            if (!$specialSchedule->is_active || $specialSchedule->is_day_off) {
                return null;
            }

            return $specialSchedule;
        }

        $weekday = Carbon::createFromFormat('Y-m-d', $date)->dayOfWeekIso;
        $weeklySchedule = DoctorSchedule::where('doctor_id', $doctorId)
            ->where('schedule_type', 'weekly')
            ->where('day_of_week', $weekday)
            ->first();

        if (!$weeklySchedule || !$weeklySchedule->is_active) {
            return null;
        }

        $weeklySchedule->setAttribute('work_date', $date);
        return $weeklySchedule;
    }

    public function appointmentsForSchedule(DoctorSchedule $schedule): Collection
    {
        $timezone = config('app.timezone');
        $dayStart = Carbon::createFromFormat('Y-m-d', $schedule->work_date, $timezone)->startOfDay();
        $dayEnd = $dayStart->copy()->endOfDay();

        return Appointment::where('staff_id', $schedule->doctor_id)
            ->where(function ($query) use ($dayStart, $dayEnd, $schedule) {
                $query->whereBetween('appointment_date', [$dayStart, $dayEnd])
                    ->orWhereBetween('appointment_date', [
                        $schedule->work_date . ' 00:00:00',
                        $schedule->work_date . ' 23:59:59',
                    ]);
            })
            ->get(['appointment_date', 'status', 'booking_duration_minutes']);
    }

    public function upcomingAppointmentsForDoctor($doctorId): Collection
    {
        $now = Carbon::now(config('app.timezone'));

        return Appointment::where('staff_id', $doctorId)
            ->where(function ($query) use ($now) {
                $query->where('appointment_date', '>=', $now)
                    ->orWhere('appointment_date', '>=', $now->format('Y-m-d H:i:s'));
            })
            ->get(['appointment_date', 'status', 'booking_duration_minutes']);
    }

    public function hasAppointmentConflict(DoctorSchedule $schedule, iterable $appointments): bool
    {
        $timezone = config('app.timezone');
        $workDate = (string) $schedule->work_date;
        $isAvailable = $schedule->is_active && !$schedule->is_day_off;
        $workStart = $isAvailable
            ? Carbon::createFromFormat('Y-m-d H:i', $workDate . ' ' . $schedule->start_time, $timezone)
            : null;
        $workEnd = $isAvailable
            ? Carbon::createFromFormat('Y-m-d H:i', $workDate . ' ' . $schedule->end_time, $timezone)
            : null;
        $breakStart = $isAvailable && $schedule->break_start
            ? Carbon::createFromFormat('Y-m-d H:i', $workDate . ' ' . $schedule->break_start, $timezone)
            : null;
        $breakEnd = $isAvailable && $schedule->break_end
            ? Carbon::createFromFormat('Y-m-d H:i', $workDate . ' ' . $schedule->break_end, $timezone)
            : null;

        foreach ($appointments as $appointment) {
            if (\in_array(strtolower((string) data_get($appointment, 'status')), ['cancelled', 'canceled', 'rejected'], true)) {
                continue;
            }

            $appointmentDate = data_get($appointment, 'appointment_date');
            if (!$appointmentDate) {
                continue;
            }

            $appointmentStart = Carbon::parse($appointmentDate, $timezone)->setTimezone($timezone);
            if (
                $appointmentStart->format('Y-m-d') !== $workDate
                || $appointmentStart->lte(Carbon::now($timezone))
            ) {
                continue;
            }

            if (!$isAvailable) {
                return true;
            }

            $appointmentEnd = $appointmentStart->copy()->addMinutes(max(
                1,
                (int) (data_get($appointment, 'booking_duration_minutes') ?: $schedule->duration_minutes)
            ));

            if ($appointmentStart->lt($workStart) || $appointmentEnd->gt($workEnd)) {
                return true;
            }

            if ($breakStart && $breakEnd
                && $appointmentStart->lt($breakEnd)
                && $appointmentEnd->gt($breakStart)
            ) {
                return true;
            }
        }

        return false;
    }

    public function slotsFor(DoctorSchedule $schedule, iterable $appointments = []): array
    {
        if (!$schedule->is_active || $schedule->is_day_off) {
            return [];
        }

        $timezone = config('app.timezone');
        $workStart = Carbon::createFromFormat(
            'Y-m-d H:i',
            $schedule->work_date . ' ' . $schedule->start_time,
            $timezone
        );
        $workEnd = Carbon::createFromFormat(
            'Y-m-d H:i',
            $schedule->work_date . ' ' . $schedule->end_time,
            $timezone
        );
        $duration = (int) $schedule->duration_minutes;
        $breakStart = $schedule->break_start
            ? Carbon::createFromFormat('Y-m-d H:i', $schedule->work_date . ' ' . $schedule->break_start, $timezone)
            : null;
        $breakEnd = $schedule->break_end
            ? Carbon::createFromFormat('Y-m-d H:i', $schedule->work_date . ' ' . $schedule->break_end, $timezone)
            : null;
        $now = Carbon::now($timezone);
        $slots = [];

        for (
            $slotStart = $workStart->copy();
            $slotStart->copy()->addMinutes($duration)->lte($workEnd);
            $slotStart->addMinutes($duration)
        ) {
            $slotEnd = $slotStart->copy()->addMinutes($duration);
            $crossesBreak = $breakStart && $breakEnd
                && $slotStart->lt($breakEnd)
                && $slotEnd->gt($breakStart);

            if ($slotStart->lte($now) || $crossesBreak) {
                continue;
            }

            $isBooked = false;
            foreach ($appointments as $appointment) {
                if (\in_array(strtolower((string) data_get($appointment, 'status')), ['cancelled', 'canceled', 'rejected'], true)) {
                    continue;
                }

                $appointmentDate = data_get($appointment, 'appointment_date');
                if (!$appointmentDate) {
                    continue;
                }

                $appointmentStart = Carbon::parse($appointmentDate, $timezone)->setTimezone($timezone);
                if ($appointmentStart->format('Y-m-d') !== $schedule->work_date) {
                    continue;
                }

                $appointmentDuration = max(
                    1,
                    (int) (data_get($appointment, 'booking_duration_minutes') ?: $duration)
                );
                $appointmentEnd = $appointmentStart->copy()->addMinutes($appointmentDuration);

                if ($slotStart->lt($appointmentEnd) && $slotEnd->gt($appointmentStart)) {
                    $isBooked = true;
                    break;
                }
            }

            if (!$isBooked) {
                $slots[] = [
                    'time' => $slotStart->format('H:i'),
                    'label' => $slotStart->format('h:i A'),
                ];
            }
        }

        return $slots;
    }

    public function slotCountForSchedule(DoctorSchedule $schedule): int
    {
        $workStart = Carbon::createFromFormat('H:i', $schedule->start_time);
        $workEnd = Carbon::createFromFormat('H:i', $schedule->end_time);
        $duration = (int) $schedule->duration_minutes;
        $breakStart = $schedule->break_start
            ? Carbon::createFromFormat('H:i', $schedule->break_start)
            : null;
        $breakEnd = $schedule->break_end
            ? Carbon::createFromFormat('H:i', $schedule->break_end)
            : null;
        $count = 0;

        for (
            $slotStart = $workStart->copy();
            $slotStart->copy()->addMinutes($duration)->lte($workEnd);
            $slotStart->addMinutes($duration)
        ) {
            $slotEnd = $slotStart->copy()->addMinutes($duration);
            $crossesBreak = $breakStart && $breakEnd
                && $slotStart->lt($breakEnd)
                && $slotEnd->gt($breakStart);

            if (!$crossesBreak) {
                $count++;
            }
        }

        return $count;
    }
}
