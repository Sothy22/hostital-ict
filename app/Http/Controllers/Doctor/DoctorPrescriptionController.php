<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\Prescription;
use Illuminate\Http\Request;

class DoctorPrescriptionController extends Controller
{
    public function index()
    {
        // ទាញយកថ្នាំទាំងអស់ ព្រមទាំងព័ត៌មានអ្នកជំងឺ (Eager Loading)
        $prescriptions = Prescription::with(['patient.user'])
            ->orderBy('created_at', 'desc')
            ->get();

        // ទាញយកអ្នកជំងឺទាំងអស់ ដើម្បីប្រើក្នុង Dropdown Modal Issue New Rx
        $patients = Patient::with(['user'])->get();

        return view('dashboard.doctor.prescription_doctor', compact('prescriptions', 'patients'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'      => 'required|string',
            'medication_name' => 'required|string|max:150',
            'dosage'          => 'required|string|max:100',
            'frequency'       => 'required|string|max:100',
            'start_date'      => 'required|date',
            'end_date'        => 'nullable|date|after_or_equal:start_date',
        ]);

        // បង្កើតទិន្នន័យថ្នាំថ្មី
        Prescription::create([
            'patient_id'      => $validated['patient_id'],
            'record_id'       => null, // Null ព្រោះជា Direct Prescription មិនមែនចេញពីទំព័រពិនិត្យជំងឺ (Encounter)
            'medication_name' => trim($validated['medication_name']),
            'dosage'          => trim($validated['dosage']),
            'frequency'       => trim($validated['frequency']),
            'start_date'      => $validated['start_date'],
            'end_date'        => $validated['end_date'] ?? null,
        ]);

        return redirect()
            ->route('prescription_doctor')
            ->with('success', 'ឱសថថ្មីត្រូវបានចេញជូនអ្នកជំងឺរួចរាល់ហើយ។');
    }
}
