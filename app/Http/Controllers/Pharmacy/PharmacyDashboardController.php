<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use App\Models\Medicine;
use Carbon\Carbon;

class PharmacyDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        // KPI Metrics
        $pendingCount = Prescription::where('status', 'pending')->count();
        $dispensedToday = Prescription::where('status', 'dispensed')
            ->whereDate('updated_at', $today)
            ->count();
        $lowStockCount = Medicine::where('stock_quantity', '<=', 15)->count();
        $expiringSoonCount = Medicine::where('expiry_date', '<=', Carbon::now()->addDays(30))->count();

        // Incoming Prescriptions Queue
        $pendingPrescriptions = Prescription::with(['patient', 'doctor'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->take(6)
            ->get();

        // Low Stock Medicines
        $lowStockMedicines = Medicine::where('stock_quantity', '<=', 15)
            ->orderBy('stock_quantity', 'asc')
            ->take(5)
            ->get();

        return view('dashboard.pharmacy.main_pharmacy', compact(
            'pendingCount',
            'dispensedToday',
            'lowStockCount',
            'expiringSoonCount',
            'pendingPrescriptions',
            'lowStockMedicines'
        ));
    }
}
