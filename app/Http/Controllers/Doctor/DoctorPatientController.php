<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\EmergencyContact;
use App\Models\MedicalHistory;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\VitalSign;
use Illuminate\Http\Request;

class DoctorPatientController extends Controller
{
    public function index(Request $request)
    {
        $doctor = auth('web')->user();
        $patients = Patient::with(['user'])->get();

        // Required by patient_doctor.blade.php for the "Last Visit" column
        $appointments = $doctor->appointment()
            ->with(['patient.user', 'staff'])
            ->orderByDesc('appointment_date')
            ->get();

        // Load related collections and match by string ID (handles both MongoDB ObjectId and string IDs)
        $allRecords = MedicalRecord::with([
            'staff',
            'vitalSigns',
            'prescriptions',
            'labTests',
            'invoice.payments',
        ])
            ->orderByDesc('visit_date')
            ->get();

        $allVitals = VitalSign::orderByDesc('recorded_at')->get();
        $allEmergencyContacts = EmergencyContact::all();
        $allMedicalHistories = MedicalHistory::all();

        $patients->each(function ($patient) use (
            $allRecords,
            $allVitals,
            $allEmergencyContacts,
            $allMedicalHistories
        ) {
            $pid = (string) $patient->getKey();

            $patient->setRelation(
                'medicalRecords',
                $allRecords->filter(fn ($r) => (string) $r->patient_id === $pid)->values()
            );

            $patient->setRelation(
                'vitalSigns',
                $allVitals->filter(fn ($v) => (string) $v->patient_id === $pid)->values()
            );

            $patient->setRelation(
                'emergencyContacts',
                $allEmergencyContacts->filter(fn ($c) => (string) $c->patient_id === $pid)->values()
            );

            $patient->setRelation(
                'medicalHistory',
                $allMedicalHistories->first(fn ($h) => (string) $h->patient_id === $pid)
            );
        });

        $summary = [
            'total'  => $patients->count(),
            'male'   => $patients->filter(fn ($p) => strtolower((string) ($p->user?->gender ?: $p->gender)) === 'male')->count(),
            'female' => $patients->filter(fn ($p) => strtolower((string) ($p->user?->gender ?: $p->gender)) === 'female')->count(),
        ];

        $openPatientId = $request->query('patient_id');

        return view('dashboard.doctor.patient_doctor', compact(
            'patients',
            'appointments',
            'summary',
            'openPatientId'
        ));
    }
}
