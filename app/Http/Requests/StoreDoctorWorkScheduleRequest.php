<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDoctorWorkScheduleRequest extends FormRequest
{
    private const SHIFTS = [
        'morning',
        'afternoon',
        'evening',
        'fullday',
        'night',
        'dayoff',
    ];

    public function authorize(): bool
    {
        return $this->user('web')?->isDoctor() ?? false;
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'period' => ['required', Rule::in(['7', '30', 'custom'])],
            'from' => ['required', 'integer', 'between:1,31'],
            'to' => ['required', 'integer', 'between:1,31'],
            'days' => ['required', 'array', 'min:1', 'max:31'],
            'days.*.day' => ['required', 'integer', 'between:1,31', 'distinct:strict'],
            'days.*.shift' => ['present', 'nullable', Rule::in(self::SHIFTS)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $from = filter_var($this->input('from'), FILTER_VALIDATE_INT);
            $to = filter_var($this->input('to'), FILTER_VALIDATE_INT);
            $period = $this->input('period');
            $days = $this->input('days');

            if (
                $from === false
                || $to === false
                || $from < 1
                || $to > 31
                || !in_array($period, ['7', '30', 'custom'], true)
                || !is_array($days)
            ) {
                return;
            }
            if ($from > $to) {
                $validator->errors()->add('to', 'To Day must be the same as or greater than From Day.');
                return;
            }

            $startDate = $this->input('start_date');
            if (
                !is_string($startDate)
                || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $startDate, $matches)
                || !checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])
            ) {
                return;
            }

            $daysInMonth = Carbon::create((int) $matches[1], (int) $matches[2], 1)
                ->daysInMonth;
            if ($to > $daysInMonth) {
                $validator->errors()->add(
                    'to',
                    'The selected day range exceeds the days in the selected month.'
                );
                return;
            }

            $maxDays = $period === 'custom' ? 31 : (int) $period;
            if ($to - $from + 1 > $maxDays) {
                $validator->errors()->add(
                    'to',
                    "The selected range exceeds the {$maxDays}-day period."
                );
            }

            $submittedDays = array_map(
                static fn ($day): int => is_array($day) ? (int) ($day['day'] ?? 0) : 0,
                $days
            );
            sort($submittedDays);
            if ($submittedDays !== range($from, $to)) {
                $validator->errors()->add(
                    'days',
                    'The generated days must include every day in the selected range exactly once.'
                );
            }
        });
    }
}
