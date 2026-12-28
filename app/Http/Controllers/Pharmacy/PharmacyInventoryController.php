<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Supplier;
use Illuminate\Http\Request;

class PharmacyInventoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $stockFilter = trim((string) $request->query('status', ''));
        $supplierFilter = trim((string) $request->query('supplier', ''));
        $supplierCategoryFilter = trim((string) $request->query('supplier_category', ''));

        $allmedicine = Medicine::orderBy('name')->get();
        $suppliers = Supplier::orderBy('category')->orderBy('name')->get();

        // Load categories directly from the Categories management page
        $categories = MedicineCategory::orderBy('name')
            ->pluck('name')
            ->filter()
            ->unique()
            ->values();

        // Load supplier categories from the Suppliers collection
        $supplierCategories = $suppliers
            ->pluck('category')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        // KPI Counts
        $totalItems = $allmedicine->count();
        $inStockCount = $allmedicine->filter(fn ($m) => ($m->stock_quantity ?? 0) > ($m->reorder_level ?? 20))->count();
        $lowStockCount = $allmedicine->filter(fn ($m) => ($m->stock_quantity ?? 0) > 0 && ($m->stock_quantity ?? 0) <= ($m->reorder_level ?? 20))->count();
        $outOfStockCount = $allmedicine->filter(fn ($m) => ($m->stock_quantity ?? 0) <= 0)->count();

        // Allowed supplier names when filtering by supplier category
        $allowedSupplierNames = null;
        if ($supplierCategoryFilter !== '') {
            $allowedSupplierNames = $suppliers
                ->where('category', $supplierCategoryFilter)
                ->pluck('name')
                ->map(fn ($n) => strtolower(trim((string) $n)))
                ->all();
        }

        // Apply filters
        $medications = $allmedicine->filter(function ($med) use (
            $search,
            $category,
            $stockFilter,
            $supplierFilter,
            $allowedSupplierNames
        ) {
            if ($search !== '') {
                $haystack = strtolower(
                    ($med->name ?? '') . ' ' .
                    ($med->generic_name ?? '') . ' ' .
                    ($med->batch_number ?? '') . ' ' .
                    ($med->supplier_name ?? '')
                );
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }

            if ($category !== '' && ($med->category ?? '') !== $category) {
                return false;
            }

            if ($supplierFilter !== '' && strtolower(trim((string) ($med->supplier_name ?? ''))) !== strtolower(trim($supplierFilter))) {
                return false;
            }

            if ($allowedSupplierNames !== null) {
                $medSupplier = strtolower(trim((string) ($med->supplier_name ?? '')));
                if (!in_array($medSupplier, $allowedSupplierNames, true)) {
                    return false;
                }
            }

            $qty = (int) ($med->stock_quantity ?? 0);
            $reorder = (int) ($med->reorder_level ?? 20);

            if ($stockFilter === 'low' && !($qty > 0 && $qty <= $reorder)) {
                return false;
            }
            if ($stockFilter === 'out' && $qty > 0) {
                return false;
            }
            if ($stockFilter === 'expiring') {
                if (!$med->expiry_date || $med->expiry_date->gt(now()->addDays(30))) {
                    return false;
                }
            }

            return true;
        })->values();

        return view('dashboard.pharmacy.inventory_pharmacy', compact(
            'medications',
            'categories',
            'suppliers',
            'supplierCategories',
            'totalItems',
            'inStockCount',
            'lowStockCount',
            'outOfStockCount',
            'search',
            'category',
            'stockFilter',
            'supplierFilter',
            'supplierCategoryFilter'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'generic_name' => 'nullable|string|max:150',
            'category' => 'required|string|max:80',
            'dosage_form' => 'required|string|max:60',
            'strength' => 'nullable|string|max:60',
            'batch_number' => 'nullable|string|max:60',
            'stock_quantity' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
            'expiry_date' => 'required|date',
            'supplier_name' => 'nullable|string|max:120',
        ]);

        Medicine::create($validated);

        return redirect()
            ->route('inventory_pharmacy')
            ->with('success', 'Medication added to pharmacy inventory.');
    }

    public function restock(Request $request, string $id)
    {
        $validated = $request->validate([
            'add_quantity' => 'required|integer|min:1',
            'batch_number' => 'nullable|string|max:60',
            'expiry_date' => 'nullable|date',
            'supplier_name' => 'nullable|string|max:120',
        ]);

        $medicine = Medicine::findOrFail($id);
        $medicine->stock_quantity = ((int) $medicine->stock_quantity) + ((int) $validated['add_quantity']);

        if (!empty($validated['batch_number'])) {
            $medicine->batch_number = $validated['batch_number'];
        }
        if (!empty($validated['expiry_date'])) {
            $medicine->expiry_date = $validated['expiry_date'];
        }
        if (!empty($validated['supplier_name'])) {
            $medicine->supplier_name = $validated['supplier_name'];
        }

        $medicine->save();

        return redirect()
            ->route('inventory_pharmacy')
            ->with('success', "Restocked {$medicine->name} (+{$validated['add_quantity']} units).");
    }

    public function destroy(string $id)
    {
        Medicine::where('_id', $id)->delete();

        return redirect()
            ->route('inventory_pharmacy')
            ->with('success', 'Medication removed from inventory.');
    }
}
