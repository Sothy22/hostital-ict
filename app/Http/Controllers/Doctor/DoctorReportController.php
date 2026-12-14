<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\LabTest;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DoctorReportController extends Controller
{
    public function index(Request $request)
    {
        $doctorId = auth('web')->id();

        // Filter by selected month (defaults to current month, e.g. "2026-12")
        $selectedMonth =$request->query('month', now()->format('Y-m'));
        $monthDate = Carbon::createFromFormat('Y-m',$selectedMonth);
        $startDate =$monthDate->copy()->startOfMonth();
        $endDate =$monthDate->copy()->endOfMonth();

        // Build last 6 months list for the dropdown filter
        $monthOptions = [];
        for ($i = 0; $i < 6; $i++) {$m = now()->subMonths($i);$monthOptions[$m->format('Y-m')] =$m->format('F Y');
        }

        // 1. KPI Summary Cards
        $recordsInMonth = MedicalRecord::where('staff_id',$doctorId)
            ->whereBetween('visit_date', [$startDate,$endDate])
            ->get();

        $totalConsultations =$recordsInMonth->count();

        $prescriptionsCount = Prescription::whereIn('record_id',$recordsInMonth->pluck('_id'))
            ->count();

        $labOrders = LabTest::where('staff_id',$doctorId)
            ->whereBetween('created_at', [$startDate,$endDate])
            ->get();

        $labOrdersTotal =$labOrders->count();
        $labCompleted =$labOrders->where('status', 'Completed')->count();
        $labPending =$labOrders->where('status', 'Pending')->count();

        // 2. Top Diagnoses (Horizontal Bars)
        $topDiagnoses =$recordsInMonth->pluck('diagnosis')
            ->filter()
            ->map(fn ($d) => trim($d))
            ->countBy()
            ->sortDesc()
            ->take(5);

        // 3. Recent Consultations Table
        $recentConsultations = MedicalRecord::with(['patient.user', 'prescriptions', 'labTests'])
            ->where('staff_id', $doctorId)
            ->whereBetween('visit_date', [$startDate,$endDate])
            ->orderByDesc('visit_date')
            ->take(10)
            ->get();

        return view('dashboard.doctor.reports_doctor', compact(
            'selectedMonth',
            'monthOptions',
            'totalConsultations',
            'prescriptionsCount',
            'labOrdersTotal',
            'labCompleted',
            'labPending',
            'topDiagnoses',
            'recentConsultations'
        ));
    }
}
