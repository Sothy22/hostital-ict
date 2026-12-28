<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Supplier;
use Illuminate\Http\Request;


class PharmacyCatalogController extends Controller
{
    private function getPendingCount(): int
    {
       return MedicalRecord::with('prescriptions')
            ->whereHas('prescriptions')
            ->get()
            ->filter(fn ($rec)=> $rec->prescriptions->contains(fn ($p) => ($p->status ?? '') !== 'Dispensed'))
            ->count();
    }

    public function suppliers(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $categoryFilter = trim((string) $request->query('category', ''));

        $allSuppliers = Supplier::orderBy('name')->get();
        $categories = MedicineCategory::orderBy('name')
            ->pluck('name')
            ->filter()
            ->unique()
            ->values();

        // Count linked medications per supplier name
        $medCounts = Medicine::all()
            ->pluck('supplier_name')
            ->filter()
            ->map(fn ($n) => strtolower(trim((string) $n)))
            ->countBy();

        $suppliers = $allSuppliers->filter(function ($sup) use ($search, $categoryFilter) {
            if ($categoryFilter !== '' && ($sup->category ?? '') !== $categoryFilter) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(($sup->name ?? '') . ' ' . ($sup->category ?? '') . ' ' . ($sup->phone ?? '') . ' ' . ($sup->email ?? ''));
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }
            return true;
        })->values();

        $pendingCount = $this->getPendingCount();

        return view('dashboard.pharmacy.suppliers_pharmacy', compact(
            'suppliers',
            'allSuppliers',
            'categories',
            'medCounts',
            'search',
            'categoryFilter',
            'pendingCount'
        ));
    }

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'category' => 'required|string|max:80',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:200',
        ]);

        Supplier::create($validated);

        return redirect()
            ->route('suppliers_pharmacy')
            ->with('success', "Supplier \"{$validated['name']}\" added successfully.");
    }

    public function destroySupplier(string $id)
    {
        Supplier::where('_id', $id)->delete();

        return redirect()
            ->route('suppliers_pharmacy')
            ->with('success', 'Supplier removed.');
    }

    public function categories(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $allCategories = MedicineCategory::orderBy('name')->get();

        $medCounts = Medicine::all()
            ->pluck('category')
            ->filter()
            ->map(fn ($c) => strtolower(trim((string) $c)))
            ->countBy();

        $supplierCounts = Supplier::all()
            ->pluck('category')
            ->filter()
            ->map(fn ($c) => strtolower(trim((string) $c)))
            ->countBy();

        $categories = $allCategories->filter(function ($cat) use ($search) {
            if ($search === '') {
                return true;
            }
            $haystack = strtolower(($cat->name ?? '') . ' ' . ($cat->description ?? ''));
            return str_contains($haystack, strtolower($search));
        })->values();

        $pendingCount = $this->getPendingCount();

        return view('dashboard.pharmacy.categories_pharmacy', compact(
            'categories',
            'allCategories',
            'medCounts',
            'supplierCounts',
            'search',
            'pendingCount'
        ));
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'description' => 'nullable|string|max:200',
        ]);

        MedicineCategory::create($validated);

        return redirect()
            ->route('categories_pharmacy')
            ->with('success', "Category \"{$validated['name']}\" added successfully.");
    }

    public function destroyCategory(string $id)
    {
        MedicineCategory::where('_id', $id)->delete();

        return redirect()
            ->route('categories_pharmacy')
            ->with('success', 'Category removed.');
    }

    public function dispensingHistory(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $allRecords = MedicalRecord::with(['prescriptions', 'patient', 'staff'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->filter(function ($record) {
                return $record->prescriptions && $record->prescriptions->contains(fn ($p) => ($p->status ?? '') === 'Dispensed');
            })
            ->values();

        // Filter by search
        $history = $allRecords->filter(function ($rec) use ($search) {
            if ($search === '') {
                return true;
            }

            $patientName = strtolower($rec->patient->full_name ?? '');
            $staffName = strtolower(
                ($rec->staff->name ?? '') . ' ' .
                ($rec->staff->first_name ?? '') . ' ' .
                ($rec->staff->last_name ?? '')
            );
            $rxId = strtolower($rec->id ?? '');

            $medNames = '';
            foreach ($rec->prescriptions as $p) {
                $medNames .= ' ' . strtolower($p->medicine_name ?? $p->medication_name ?? $p->name ?? '');
            }

            $haystack = "$patientName $staffName $rxId $medNames";
            return str_contains($haystack, strtolower($search));
        })->values();

        $pendingCount = $this->getPendingCount();

        return view('dashboard.pharmacy.dispensing_history', compact(
            'history',
            'search',
            'pendingCount'
        ));
    }
}
