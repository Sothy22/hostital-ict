<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class DoctorSchedule extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'doctor_schedules';

    protected $fillable = [
        'doctor_id',
        'schedule_type',
        'day_of_week',
        'work_date',
        'period_start_date',
        'schedule_period',
        'from_day',
        'to_day',
        'day_number',
        'shift_type',
        'start_time',
        'end_time',
        'ends_next_day',
        'break_start',
        'break_end',
        'duration_minutes',
        'is_day_off',
        'is_active',
        'plan_updated_at',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'from_day' => 'integer',
        'to_day' => 'integer',
        'day_number' => 'integer',
        'duration_minutes' => 'integer',
        'ends_next_day' => 'boolean',
        'is_day_off' => 'boolean',
        'is_active' => 'boolean',
    ];
}
