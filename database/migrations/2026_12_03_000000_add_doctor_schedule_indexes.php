<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const INDEX_NAME = 'doctor_schedules_doctor_work_date_unique';

    public function up(): void
    {
        DB::connection('mongodb')
            ->getCollection('doctor_schedules')
            ->createIndex(
                ['doctor_id' => 1, 'work_date' => 1],
                [
                    'name' => self::INDEX_NAME,
                    'unique' => true,
                    'partialFilterExpression' => ['work_date' => ['$type' => 'string']],
                ]
            );
    }

    public function down(): void
    {
        DB::connection('mongodb')
            ->getCollection('doctor_schedules')
            ->dropIndex(self::INDEX_NAME);
    }
};
