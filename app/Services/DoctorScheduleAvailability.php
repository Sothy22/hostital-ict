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
        return $this->schedulesForDate($doctorId, $date)[0] ?? null;
    }

    public function schedulesForDate($doctorId, string $date): array
    {
        $date = Carbon::createFromFormat('Y-m-d', $date)->format('Y-m-d');
        $previousDate = Carbon::createFromFormat('Y-m-d', $date)
            ->subDay()
            ->format('Y-m-d');
        $schedules = [];
        $specialSchedule = $this->specialScheduleForDate($doctorId, $date);

        if ($specialSchedule && $specialSchedule->is_day_off) {
            return [];
        }

        if ($specialSchedule) {
            if ($this->isBookable($specialSchedule)) {
                $schedules[] = $this->forAvailabilityDate($specialSchedule, $date);
            }
        } else {
            $weekday = Carbon::createFromFormat('Y-m-d', $date)->dayOfWeekIso;
            $weeklySchedule = $this->weeklyScheduleForDay($doctorId, $weekday);
            if ($weeklySchedule && $this->isBookable($weeklySchedule)) {
                $weeklySchedule->setAttribute('work_date', $date);
                $schedules[] = $this->forAvailabilityDate($weeklySchedule, $date);
            }
        }

        $previousSpecialSchedule = $this->specialScheduleForDate($doctorId, $previousDate);
        if ($previousSpecialSchedule) {
            if ($this->isBookable($previousSpecialSchedule) && $this->endsNextDay($previousSpecialSchedule)) {
                $schedules[] = $this->forAvailabilityDate($previousSpecialSchedule, $date);
            }
        } else {
            $previousWeekday = Carbon::createFromFormat('Y-m-d', $previousDate)->dayOfWeekIso;
            $previousWeeklySchedule = $this->weeklyScheduleForDay($doctorId, $previousWeekday);
            if (
                $previousWeeklySchedule
                && $this->isBookable($previousWeeklySchedule)
                && $this->endsNextDay($previousWeeklySchedule)
            ) {
                $previousWeeklySchedule->setAttribute('work_date', $previousDate);
                $schedules[] = $this->forAvailabilityDate($previousWeeklySchedule, $date);
            }
        }

        return $schedules;
    }

    public function scheduleForSlot(array $schedules, string $date, string $time): ?DoctorSchedule
    {
        $timezone = config('app.timezone');
        $appointmentStart = Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $time, $timezone);

        foreach ($schedules as $schedule) {
            $workStart = Carbon::createFromFormat(
                'Y-m-d H:i',
                $schedule->work_date . ' ' . $schedule->start_time,
                $timezone
            );
            $workEndDate = Carbon::createFromFormat('Y-m-d', $schedule->work_date);
            if ($this->endsNextDay($schedule)) {
                $workEndDate->addDay();
            }
            $workEnd = Carbon::createFromFormat(
                'Y-m-d H:i',
                $workEndDate->format('Y-m-d') . ' ' . $schedule->end_time,
                $timezone
            );
            $appointmentEnd = $appointmentStart->copy()->addMinutes(max(1, (int) $schedule->duration_minutes));

            if ($appointmentStart->gte($workStart) && $appointmentEnd->lte($workEnd)) {
                return $schedule;
            }
        }

        return null;
    }

    public function slotsForSchedules(array $schedules, iterable $ignoredAppointmentIds = []): array
    {
        $ignoredIds = array_map('strval', is_array($ignoredAppointmentIds) ? $ignoredAppointmentIds : iterator_to_array($ignoredAppointmentIds));
        $slotsByTime = [];

        foreach ($schedules as $schedule) {
            $appointments = $this->appointmentsForSchedule($schedule)
                ->reject(static fn ($appointment) => in_array(
                    (string) data_get($appointment, '_id'),
                    $ignoredIds,
                    true
                ));

            foreach ($this->slotsFor($schedule, $appointments) as $slot) {
                $slotsByTime[$slot['time']] = $slot;
            }
        }

        ksort($slotsByTime);
        return array_values($slotsByTime);
    }

    private function specialScheduleForDate($doctorId, string $date): ?DoctorSchedule
    {
        return DoctorSchedule::where('doctor_id', $doctorId)
            ->where('schedule_type', 'special_date')
            ->where('work_date', $date)
            ->first();
    }

    private function weeklyScheduleForDay($doctorId, int $weekday): ?DoctorSchedule
    {
        return DoctorSchedule::where('doctor_id', $doctorId)
            ->where('schedule_type', 'weekly')
            ->where('day_of_week', $weekday)
            ->first();
    }

    private function isBookable(DoctorSchedule $schedule): bool
    {
        return (bool) $schedule->is_active
            && !(bool) $schedule->is_day_off
            && $schedule->start_time
            && $schedule->end_time;
    }

    private function endsNextDay(DoctorSchedule $schedule): bool
    {
        if ($schedule->ends_next_day) {
            return true;
        }

        return $schedule->start_time
            && $schedule->end_time
            && $schedule->end_time <= $schedule->start_time;
    }

    private function forAvailabilityDate(DoctorSchedule $schedule, string $date): DoctorSchedule
    {
        $schedule->setAttribute('availability_date', $date);
        return $schedule;
    }

    public function appointmentsForSchedule(DoctorSchedule $schedule): Collection
    {
        $timezone = config('app.timezone');
        $dayStart = Carbon::createFromFormat('Y-m-d', $schedule->work_date, $timezone)->startOfDay();
        $dayEnd = $dayStart->copy();
        if ($this->endsNextDay($schedule)) {
            $dayEnd->addDay();
        }
        $dayEnd->endOfDay();
        $dayStartValue = $dayStart->format('Y-m-d H:i:s');
        $dayEndValue = $dayEnd->format('Y-m-d H:i:s');

        return Appointment::where('staff_id', $schedule->doctor_id)
            ->where(function ($query) use ($dayStart, $dayEnd, $dayStartValue, $dayEndValue) {
                $query->whereBetween('appointment_date', [$dayStart, $dayEnd])
                    ->orWhereBetween('appointment_date', [
                        $dayStartValue,
                        $dayEndValue,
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
            ? Carbon::createFromFormat(
                'Y-m-d H:i',
                ($this->endsNextDay($schedule)
                    ? Carbon::createFromFormat('Y-m-d', $workDate)->addDay()->format('Y-m-d')
                    : $workDate) . ' ' . $schedule->end_time,
                $timezone
            )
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
            if ($appointmentStart->lte(Carbon::now($timezone))) {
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
            ($this->endsNextDay($schedule)
                ? Carbon::createFromFormat('Y-m-d', $schedule->work_date)->addDay()->format('Y-m-d')
                : $schedule->work_date) . ' ' . $schedule->end_time,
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

            if ($slotStart->format('Y-m-d') !== ($schedule->availability_date ?? $schedule->work_date)) {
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
        if ($this->endsNextDay($schedule)) {
            $workEnd->addDay();
        }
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
