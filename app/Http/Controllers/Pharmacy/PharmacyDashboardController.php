<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PharmacyDashboardController extends Controller
{
    public function index()
    {
        // ១. វេជ្ជបញ្ជាដែលកំពុងរង់ចាំបើកថ្នាំ (Pending Prescriptions grouped by MedicalRecord)
        $pendingRecords = MedicalRecord::with(['patient.user', 'staff', 'prescriptions'])
            ->whereHas('prescriptions', function ($q) {
                $q->where('status', '!=', 'Dispensed')
                  ->orWhereNull('status');
            })
            ->orderByDesc('created_at')
            ->get();

        // ២. វេជ្ជបញ្ជាដែលបានបើកថ្នាំរួចរាល់ (Dispensed History)
        $dispensedRecords = MedicalRecord::with(['patient.user', 'staff', 'prescriptions'])
            ->whereHas('prescriptions', function ($q) {
                $q->where('status', 'Dispensed');
            })
            ->orderByDesc('updated_at')
            ->take(8)
            ->get();

        // ៣. តាមដានស្តុកថ្នាំ (Low Stock & Expiring Soon)
        $allMedications = Medicine::orderBy('stock_quantity')->get();

        $lowStockMedicines = $allMedications->filter(function ($med) {
            return (int) ($med->stock_quantity ?? 0) <= (int) ($med->reorder_level ?? 20);
        })->values();

        $expiringSoonCount = $allMedications->filter(function ($med) {
            return $med->expiry_date && Carbon::parse($med->expiry_date)->lte(now()->addDays(30));
        })->count();

        // KPI Counts
        $pendingCount = $pendingRecords->count();
        $dispensedToday = Prescription::where('status', 'Dispensed')
            ->whereBetween('dispensed_at', [now()->startOfDay(), now()->endOfDay()])
            ->count();
        $lowStockCount = $lowStockMedicines->count();
        $totalMedications = $allMedications->count();

        // ៤. ស្ថិតិការចេញថ្នាំប្រចាំសប្តាហ៍ (Row 3 Chart)
        $weekLabels = [];
        $weekDispensed = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $weekLabels[] = $day->format('D');
            $weekDispensed[] = Prescription::where('status', 'Dispensed')
                ->whereBetween('dispensed_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
                ->count();
        }

        // ៥. ថ្នាំដែលចេញជូនអ្នកជំងឺច្រើនបំផុត (Top Dispensed Medications)
        $topMedications = Prescription::where('status', 'Dispensed')
            ->get()
            ->pluck('medication_name')
            ->filter()
            ->map(fn ($name) => trim($name))
            ->countBy()
            ->sortDesc()
            ->take(4);

        return view('dashboard.pharmacy.main_pharmacy', compact(
            'pendingRecords',
            'dispensedRecords',
            'lowStockMedicines',
            'allMedications',
            'pendingCount',
            'dispensedToday',
            'lowStockCount',
            'expiringSoonCount',
            'totalMedications',
            'weekLabels',
            'weekDispensed',
            'topMedications'
        ));
    }

    /**
     * បើកថ្នាំជូនអ្នកជំងឺ និងកាត់ស្តុកថ្នាំដោយស្វ័យប្រវត្តិ
     */
    public function dispense(Request $request, string $recordId)
    {
        $record = MedicalRecord::with('prescriptions')->findOrFail($recordId);
        $quantities = $request->input('quantities', []);

        foreach ($record->prescriptions as $rx) {
            if (($rx->status ?? '') === 'Dispensed') {
                continue;
            }

            $dispenseQty = max(1, (int) ($quantities[(string) $rx->_id] ?? 1));

            // ស្វែងរកឈ្មោះថ្នាំក្នុងឃ្លាំង medications ដើម្បីកាត់ស្តុក
            $medication = Medicine::where('name', 'regexp', '/^' . preg_quote(trim((string) $rx->medication_name), '/') . '/i')->first();

            if ($medication) {
                $currentStock = (int) ($medication->stock_quantity ?? 0);
                $medication->stock_quantity = max(0, $currentStock - $dispenseQty);
                $medication->save();
            }

            // ប្តូរស្ថានភាពវេជ្ជបញ្ជាទៅជា Dispensed
            $rx->status = 'Dispensed';
            $rx->dispensed_qty = $dispenseQty;
            $rx->dispensed_by = auth('web')->id();
            $rx->dispensed_at = now();
            $rx->save();
        }

        return redirect()
            ->route('main_pharmacy')
            ->with('success', 'Dispensed medications for patient: ' . ($record->patient->user->name ?? 'Unknown'));
    }
}
