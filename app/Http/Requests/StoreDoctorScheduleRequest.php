<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDoctorScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedule_type' => ['required', Rule::in(['weekly', 'special_date'])],
            'weekdays' => ['exclude_unless:schedule_type,weekly', 'nullable', 'array'],
            'weekdays.*' => ['required', 'integer', Rule::in(range(1, 7))],
            'work_date' => [
                'exclude_unless:schedule_type,special_date',
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],
            'is_day_off' => [
                'exclude_unless:schedule_type,special_date',
                'sometimes',
                'boolean',
            ],
            'start_time' => ['exclude_if:is_day_off,1', 'required', 'date_format:H:i'],
            'end_time' => [
                'exclude_if:is_day_off,1',
                'required',
                'date_format:H:i',
                'after:start_time',
            ],
            'break_start' => [
                'exclude_if:is_day_off,1',
                'nullable',
                'required_with:break_end',
                'date_format:H:i',
                'after:start_time',
                'before:end_time',
            ],
            'break_end' => [
                'exclude_if:is_day_off,1',
                'nullable',
                'required_with:break_start',
                'date_format:H:i',
                'after:break_start',
                'before:end_time',
            ],
            'duration_minutes' => [
                'exclude_if:is_day_off,1',
                'required',
                'integer',
                Rule::in([15, 20, 30, 45, 60]),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $start = $this->input('start_time');
            $end = $this->input('end_time');
            $duration = (int) $this->input('duration_minutes');

            if (
                !$this->boolean('is_day_off')
                && $start
                && $end
                && $duration > 0
                && !$validator->errors()->has('start_time')
                && !$validator->errors()->has('end_time')
                && !$validator->errors()->has('break_start')
                && !$validator->errors()->has('break_end')
                && !$validator->errors()->has('duration_minutes')
            ) {
                $startAt = Carbon::createFromFormat('H:i', $start);
                $endAt = Carbon::createFromFormat('H:i', $end);
                $breakStart = $this->input('break_start')
                    ? Carbon::createFromFormat('H:i', $this->input('break_start'))
                    : null;
                $breakEnd = $this->input('break_end')
                    ? Carbon::createFromFormat('H:i', $this->input('break_end'))
                    : null;
                $hasAvailableSlot = false;

                for ($slotStart = $startAt->copy(); $slotStart->copy()->addMinutes($duration)->lte($endAt); $slotStart->addMinutes($duration)) {
                    $slotEnd = $slotStart->copy()->addMinutes($duration);
                    $crossesBreak = $breakStart && $breakEnd
                        && $slotStart->lt($breakEnd)
                        && $slotEnd->gt($breakStart);

                    if (!$crossesBreak) {
                        $hasAvailableSlot = true;
                        break;
                    }
                }

                if (!$hasAvailableSlot) {
                    $validator->errors()->add(
                        'duration_minutes',
                        'The working hours outside the break must fit at least one full appointment.'
                    );
                }
            }
        });
    }
}
