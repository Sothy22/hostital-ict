<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\LabTest;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\VitalSign;
use Illuminate\Http\Request;

class DoctorAppointmentController extends Controller
{
    public function storeMedicalRecord(Request $request, Appointment $appointment)
    {
        abort_unless(
            (string) $appointment->staff_id === (string) auth('web')->id(),
            403
        );

        $validated = $request->validate([
            'diagnosis'                  => 'required|string',
            'treatment_notes'            => 'required|string',
            'follow_up_date'             => 'nullable|date',

            // Vital Signs
            'blood_pressure'             => 'nullable|string|max:20',
            'temperature'                => 'nullable|numeric|between:30,45',
            'heart_rate'                 => 'nullable|integer|between:20,250',
            'weight_kg'                  => 'nullable|numeric|between:0.5,500',

            // Prescriptions (Array)
            'prescriptions'              => 'nullable|array',
            'prescriptions.*.medication_name' => 'nullable|string|max:100',
            'prescriptions.*.dosage'     => 'nullable|string|max:50',
            'prescriptions.*.frequency'  => 'nullable|string|max:50',
            'prescriptions.*.start_date' => 'nullable|date',
            'prescriptions.*.end_date'   => 'nullable|date',

            // Lab Tests (Array)
            'lab_tests'                  => 'nullable|array',
            'lab_tests.*.test_name'      => 'nullable|string|max:100',
            'lab_tests.*.test_date'      => 'nullable|date',
        ]);

        $staffId = $appointment->staff_id ?: auth('web')->id();

        // 1. Create Central Medical Record
        $record = MedicalRecord::create([
            'patient_id'      => $appointment->patient_id,
            'staff_id'        => $staffId,
            'appointment_id'  => $appointment->getKey(),
            'visit_date'      => now(),
            'diagnosis'       => $validated['diagnosis'],
            'treatment_notes' => $validated['treatment_notes'],
            'follow_up_date'  => $validated['follow_up_date'] ?? null,
        ]);

        // 2. Save Vital Signs (if any field was filled)
        if (
            !empty($validated['blood_pressure']) ||
            !empty($validated['temperature']) ||
            !empty($validated['heart_rate']) ||
            !empty($validated['weight_kg'])
        ) {
            VitalSign::create([
                'record_id'      => $record->getKey(),
                'patient_id'     => $appointment->patient_id,
                'staff_id'       => $staffId,
                'blood_pressure' => $validated['blood_pressure'] ?? null,
                'temperature'    => $validated['temperature'] ?? null,
                'heart_rate'     => $validated['heart_rate'] ?? null,
                'weight'         => $validated['weight_kg'] ?? null,
                'recorded_at'    => now(),
            ]);
        }

        // 3. Save Prescriptions
        foreach ($validated['prescriptions'] ?? [] as $item) {
            if (!empty(trim($item['medication_name'] ?? ''))) {
                Prescription::create([
                    'record_id'       => $record->getKey(),
                    'patient_id'      => $appointment->patient_id,
                    'medication_name' => trim($item['medication_name']),
                    'dosage'          => trim($item['dosage'] ?? ''),
                    'frequency'       => trim($item['frequency'] ?? ''),
                    'start_date'      => $item['start_date'] ?? now()->toDateString(),
                    'end_date'        => $item['end_date'] ?? null,
                ]);
            }
        }

        // 4. Save Lab Tests
        foreach ($validated['lab_tests'] ?? [] as $test) {
            if (!empty(trim($test['test_name'] ?? ''))) {
                LabTest::create([
                    'staff_id'   => $staffId,
                    'record_id'  => $record->getKey(),
                    'patient_id' => $appointment->patient_id,
                    'test_name'  => trim($test['test_name']),
                    'test_date'  => $test['test_date'] ?? now()->toDateString(),
                    'result'     => null,
                    'status'     => 'Pending',
                ]);
            }
        }

        // 5. Complete the Appointment
        $appointment->update([
            'status' => 'Completed',
        ]);

        return redirect()
            ->route('appointment_doctor')
            ->with('success', 'Medical record saved and appointment completed.');
    }
}
