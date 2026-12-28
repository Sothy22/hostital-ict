<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDoctorWorkScheduleRequest;
use App\Models\DoctorSchedule;
use App\Models\User;
use App\Services\DoctorScheduleAvailability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Carbon;

class DoctorScheduleController extends Controller
{
    private const SHIFT_TIMES = [
        'morning' => ['08:00', '12:00', false],
        'afternoon' => ['13:00', '17:00', false],
        'evening' => ['17:00', '22:00', false],
        'fullday' => ['07:00', '17:00', false],
        'night' => ['19:00', '05:00', true],
        'dayoff' => [null, null, false],
    ];

    public function index(Request $request): View
    {
        $doctor = $request->user('web');
        $validated = $request->validate([
            'start_date' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $startDate = isset($validated['start_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['start_date'])->startOfMonth()->format('Y-m-d')
            : now()->startOfMonth()->format('Y-m-d');

        return view('Dashboard.Doctor.work_schedule', [
            'doctor' => $doctor,
            'startDate' => $startDate,
            'initialSchedule' => $this->scheduleStateFor($doctor->getKey(), $startDate),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $startDate = Carbon::createFromFormat('Y-m-d', $validated['start_date'])
            ->startOfMonth()
            ->format('Y-m-d');

        $doctor = $this->authenticatedDoctor($request);

        return response()->json([
            'schedule' => $this->scheduleStateFor(
                $doctor->getKey(),
                $startDate
            ),
        ]);
    }

    public function store(StoreDoctorWorkScheduleRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $doctorId = $this->authenticatedDoctor($request)->getKey();
        $startDate = Carbon::createFromFormat('Y-m-d', $validated['start_date'])
            ->startOfMonth();
        $periodStartDate = $startDate->format('Y-m-d');
        $planUpdatedAt = now();
        $workDates = [];

        foreach ($validated['days'] as $dayData) {
            $dayNumber = (int) $dayData['day'];
            $workDate = $startDate->copy()->addDays($dayNumber - 1);
            $workDateValue = $workDate->format('Y-m-d');
            $shift = $dayData['shift'];

            if ($shift === null || $shift === 'dayoff') {
                $startTime = null;
                $endTime = null;
                $endsNextDay = false;
            } elseif (!empty($dayData['start_time']) && !empty($dayData['end_time'])) {
                $startTime = $dayData['start_time'];
                $endTime = $dayData['end_time'];
                $endsNextDay = $endTime <= $startTime;
            } elseif (isset(self::SHIFT_TIMES[$shift])) {
                [$startTime, $endTime, $endsNextDay] = self::SHIFT_TIMES[$shift];
            } else {
                $startTime = null;
                $endTime = null;
                $endsNextDay = false;
            }

            $workDates[] = $workDateValue;
            DoctorSchedule::updateOrCreate(
                [
                    'doctor_id' => $doctorId,
                    'work_date' => $workDateValue,
                ],
                [
                    'schedule_type' => 'special_date',
                    'day_of_week' => $workDate->dayOfWeekIso,
                    'period_start_date' => $periodStartDate,
                    'schedule_period' => $validated['period'],
                    'from_day' => (int) $validated['from'],
                    'to_day' => (int) $validated['to'],
                    'day_number' => $dayNumber,
                    'shift_type' => $shift,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'ends_next_day' => $endsNextDay,
                    'break_start' => null,
                    'break_end' => null,
                    'duration_minutes' => $shift && $shift !== 'dayoff' ? 30 : null,
                    'is_day_off' => $shift === 'dayoff',
                    'is_active' => $shift !== null,
                    'plan_updated_at' => $planUpdatedAt,
                ]
            );
        }

        DoctorSchedule::where('doctor_id', $doctorId)
            ->where('schedule_type', 'special_date')
            ->where('period_start_date', $periodStartDate)
            ->whereNotIn('work_date', $workDates)
            ->delete();

        return response()->json([
            'message' => 'Schedule saved to the database.',
            'schedule' => $this->scheduleStateFor($doctorId, $periodStartDate),
        ]);
    }

    public function availability(Request $request, DoctorScheduleAvailability $availability): JsonResponse
    {
        $validated = $request->validate([
            'doctor_id' => ['required', 'string'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $doctor = User::where('role', 'doctor')->find($validated['doctor_id']);
        if (!$doctor) {
            return response()->json(['message' => 'Doctor not found.'], 404);
        }

        $schedules = $availability->schedulesForDate(
            $doctor->getKey(),
            $validated['date']
        );

        return response()->json([
            'slots' => $availability->slotsForSchedules($schedules),
        ]);
    }

    private function scheduleStateFor($doctorId, string $startDate): array
    {
        $rangeStart = Carbon::createFromFormat('Y-m-d', $startDate)->startOfMonth();
        $periodStartDate = $rangeStart->format('Y-m-d');

        $records = DoctorSchedule::where('doctor_id', $doctorId)
            ->where('schedule_type', 'special_date')
            ->where('period_start_date', $periodStartDate)
            ->orderBy('day_number')
            ->get();

        if ($records->isEmpty()) {
            return [
                'start_date' => $periodStartDate,
                'period' => 'custom',
                'from' => 1,
                'to' => (int) $rangeStart->daysInMonth,
                'days' => [],
            ];
        }

        $first = $records->first();
        return [
            'start_date' => $periodStartDate,
            'period' => in_array($first->schedule_period, ['7', '30', 'custom'], true)
                ? $first->schedule_period
                : 'custom',
            'from' => (int) ($first->from_day ?? 1),
            'to' => (int) ($first->to_day ?? $rangeStart->daysInMonth),
            'days' => $records->map(static fn (DoctorSchedule $schedule): array => [
                'day' => (int) $schedule->day_number,
                'shift' => $schedule->shift_type ?: null,
                'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : null,
                'end_time' => $schedule->end_time ? substr($schedule->end_time, 0, 5) : null,
            ])->values()->all(),
        ];
    }

    private function authenticatedDoctor(Request $request): User
    {
        $doctor = $request->user('web') ?? $request->user();

        if (!$doctor instanceof User || !$doctor->isDoctor()) {
            abort(403, 'You do not have permission to manage doctor schedules.');
        }

        return $doctor;
    }
}
