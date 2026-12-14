<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\LabTest;
use App\Models\MedicalHistory;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\VitalSign;
use Illuminate\Support\Carbon;

class DoctorDashboardController extends Controller
{
    public function index()
    {
        $doctorId = auth('web')->id();
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        // Today's appointments assigned to this doctor
        $todaysAppointments = Appointment::with(['patient.user'])
            ->where('staff_id', $doctorId)
            ->whereBetween('appointment_date', [$todayStart, $todayEnd])
            ->orderBy('appointment_date')
            ->get();

        // Row 1: KPI Counts
        $todayTotal = $todaysAppointments->count();
        $waitingCount = $todaysAppointments->where('status', 'Checked In')->count();
        $completedToday = $todaysAppointments->where('status', 'Completed')->count();
        $pendingLabsCount = LabTest::where('staff_id', $doctorId)
            ->where('status', 'Pending')
            ->count();

        // Row 2 (Right): Next Checked-In Patient + Latest Vitals & Allergies
        $nextAppointment = $todaysAppointments->firstWhere('status', 'Checked In');
        $nextPatientVitals = null;
        $nextPatientHistory = null;

        if ($nextAppointment && $nextAppointment->patient_id) {
            $nextPatientVitals = VitalSign::where('patient_id', $nextAppointment->patient_id)
                ->orderByDesc('recorded_at')
                ->first();

            $nextPatientHistory = MedicalHistory::where('patient_id', $nextAppointment->patient_id)
                ->first();
        }

        // Row 3 (Left): Weekly Consultation Trend (Last 7 Days)
        $weekLabels = [];
        $weekCounts = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $weekLabels[] = $day->format('D');
            $weekCounts[] = MedicalRecord::where('staff_id', $doctorId)
                ->whereBetween('visit_date', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
                ->count();
        }

        // Row 3 (Right): Top Diagnoses This Month
        $monthlyRecords = MedicalRecord::where('staff_id', $doctorId)
            ->whereBetween('visit_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->get();

        $topDiagnoses = $monthlyRecords->pluck('diagnosis')
            ->filter()
            ->map(fn ($d) => trim($d))
            ->countBy()
            ->sortDesc()
            ->take(4);

        // Row 4 (Left): Recent 5 Medical Records
        $recentRecords = MedicalRecord::with(['patient.user'])
            ->where('staff_id', $doctorId)
            ->orderByDesc('visit_date')
            ->take(5)
            ->get();

        // Row 4 (Right): Recent Prescriptions & Lab Updates
        $recentPrescriptions = Prescription::with(['medicalRecord.patient.user'])
            ->whereHas('medicalRecord', fn ($q) => $q->where('staff_id', $doctorId))
            ->orderByDesc('created_at')
            ->take(4)
            ->get();

        $recentLabUpdates = LabTest::with(['patient.user'])
            ->where('staff_id', $doctorId)
            ->orderByDesc('updated_at')
            ->take(3)
            ->get();

        return view('dashboard.doctor.main_doctor', compact(
            'todayTotal',
            'waitingCount',
            'completedToday',
            'pendingLabsCount',
            'todaysAppointments',
            'nextAppointment',
            'nextPatientVitals',
            'nextPatientHistory',
            'weekLabels',
            'weekCounts',
            'topDiagnoses',
            'recentRecords',
            'recentPrescriptions',
            'recentLabUpdates'
        ));
    }
}
