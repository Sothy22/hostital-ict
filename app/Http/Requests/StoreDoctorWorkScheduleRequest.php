<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDoctorWorkScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('web') ?? $this->user();

        return $user !== null && method_exists($user, 'isDoctor') && $user->isDoctor();
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'period'     => ['required', 'string', Rule::in(['7', '30', 'custom'])],
            'from'       => ['required', 'integer', 'min:1', 'max:31'],
            'to'         => ['required', 'integer', 'min:1', 'max:31', 'gte:from'],

            'days'              => ['required', 'array', 'min:1', 'max:31'],
            'days.*.day'        => ['required', 'integer', 'min:1', 'max:31', 'distinct'],
            'days.*.shift'      => ['nullable', 'string', 'max:50'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time'   => ['nullable', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.required'       => 'Please select a valid month start date.',
            'start_date.date_format'    => 'Start date must be in YYYY-MM-DD format.',
            'days.required'             => 'Schedule days are required.',
            'days.*.day.distinct'       => 'Duplicate day entries are not allowed.',
            'days.*.start_time.date_format' => 'Start time must be in 24-hour HH:MM format.',
            'days.*.end_time.date_format'   => 'End time must be in 24-hour HH:MM format.',
        ];
    }
}
