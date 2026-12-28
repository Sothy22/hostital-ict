<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PharmacyPrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = trim((string) $request->query('status', 'all')); // all | pending | dispensed
        $search = trim((string) $request->query('search', ''));
        $dateFilter = trim((string) $request->query('date', ''));

        // Fetch all medical records that contain at least one prescription
        $allRecords = MedicalRecord::with(['patient.user', 'staff', 'prescriptions'])
            ->whereHas('prescriptions')
            ->orderByDesc('created_at')
            ->get();

        // Build stock lookup map matching name, generic_name, and strength
        $allMedications = Medicine::all();
        $stockMap = [];

        foreach ($allMedications as $med) {
            $info = [
                'stock' => (int) ($med->stock_quantity ?? 0),
                'reorder' => (int) ($med->reorder_level ?? 20),
            ];

            $nameKey = strtolower(trim((string) $med->name));
            $genericKey = strtolower(trim((string) $med->generic_name));
            $strength = strtolower(trim((string) $med->strength));

            if ($nameKey !== '') {
                $stockMap[$nameKey] = $info;
                if ($strength !== '') {
                    $stockMap["{$nameKey} {$strength}"] = $info;
                }
            }

            if ($genericKey !== '') {
                $stockMap[$genericKey] = $info;
                $firstWord = explode(' ', $genericKey)[0];
                if ($firstWord !== '') {
                    $stockMap[$firstWord] = $info;
                }
                if ($strength !== '') {
                    $stockMap["{$genericKey} {$strength}"] = $info;
                }
            }
        }

        // KPI Counts
        $allCount = $allRecords->count();

        $pendingCount = $allRecords->filter(function ($rec) {
            return $rec->prescriptions->contains(fn ($p) => ($p->status ?? '') !== 'Dispensed');
        })->count();

        $dispensedTodayCount = $allRecords->filter(function ($rec) {
            return $rec->prescriptions->contains(function ($p) {
                return ($p->status ?? '') === 'Dispensed'
                    && $p->dispensed_at
                    && Carbon::parse($p->dispensed_at)->isToday();
            });
        })->count();

        $dispensedTotalCount = $allRecords->filter(function ($rec) {
            return $rec->prescriptions->isNotEmpty()
                && $rec->prescriptions->every(fn ($p) => ($p->status ?? '') === 'Dispensed');
        })->count();

        // Filter records for the table
        $records = $allRecords->filter(function ($rec) use ($statusFilter, $search, $dateFilter) {
            $hasPending = $rec->prescriptions->contains(fn ($p) => ($p->status ?? '') !== 'Dispensed');

            if ($statusFilter === 'pending' && !$hasPending) {
                return false;
            }
            if ($statusFilter === 'dispensed' && $hasPending) {
                return false;
            }

            if ($dateFilter !== '' && $rec->created_at) {
                if (Carbon::parse($rec->created_at)->format('Y-m-d') !== $dateFilter) {
                    return false;
                }
            }

            if ($search !== '') {
                $patientName = $rec->patient?->full_name ?: $rec->patient?->user?->name ?: '';
                $doctorName = $rec->staff?->name ?: '';
                $medNames = $rec->prescriptions->pluck('medication_name')->join(' ');
                $haystack = strtolower("{$rec->_id} {$patientName} {$doctorName} {$medNames}");

                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }

            return true;
        })->values();

        return view('dashboard.pharmacy.prescription_pharmacy', compact(
            'records',
            'stockMap',
            'allCount',
            'pendingCount',
            'dispensedTodayCount',
            'dispensedTotalCount',
            'statusFilter',
            'search',
            'dateFilter'
        ));
    }
}
