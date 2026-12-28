<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CarePlus - Medicine Inventory & Stock</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/style/pharmacy/font_size.css') }}" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 flex min-h-screen">
    @php
      $pharmacist = auth('web')->user();
      $pharmacistName = trim(($pharmacist->name ?? '') !== ''
        ? $pharmacist->name
        : trim(($pharmacist->first_name ?? '') . ' ' . ($pharmacist->last_name ?? ''))
      ) ?: 'Pharmacist';
    @endphp

    <!-- Sidebar -->
    <aside class="w-64 bg-[#0B63B8] text-white flex flex-col justify-between shrink-0 select-none">
        <div>
            <!-- Brand Logo Header (Clean, no border/box around icon) -->
            <div class="px-6 pt-7 pb-6 flex items-center gap-3.5">
                <i class="fa-solid fa-heart-pulse text-3xl text-white"></i>
                <div>
                    <h1 class="font-bold text-[22px] leading-none tracking-tight text-white">CarePlus</h1>
                    <p class="text-[13px] font-medium text-blue-100 mt-1">Pharmacy Panel</p>
                </div>
            </div>

            <!-- Clean Vertical Navigation Links -->
            <nav class="mt-2 px-3 space-y-1.5">
                <a href="{{ route('main_pharmacy') }}"
                   class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] transition-colors {{ request()->routeIs('main_pharmacy') ? 'font-semibold text-white bg-white/10' : 'font-normal text-blue-100 hover:text-white hover:bg-white/5' }}">
                    <i class="fa-solid fa-house w-5 text-center text-base"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('prescription_pharmacy') }}"
                   class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-file-prescription w-5 text-center text-base"></i>
                    <span>Prescriptions</span>
                    @if(($pendingCount ?? 0) > 0)
                        <span class="ml-auto rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-slate-900">
                            {{ $pendingCount }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('inventory_pharmacy') }}"
                   class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] transition-colors {{ request()->routeIs('inventory_pharmacy') ? 'font-semibold text-white bg-white/10' : 'font-normal text-blue-100 hover:text-white hover:bg-white/5' }}">
                    <i class="fa-solid fa-boxes-stacked w-5 text-center text-base"></i>
                    <span>Inventory / Stock</span>
                </a>

                <a href="{{ route('suppliers_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-truck-medical w-5 text-center text-base"></i>
                    <span>Suppliers</span>
                </a>

                <a href="{{ route('categories_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-semibold text-white bg-white/10 transition-colors">
                    <i class="fa-solid fa-tags w-5 text-center text-base"></i>
                    <span>Categories</span>
                </a>

                <a href="{{ route('dispensing_history') }}"
                   class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-clock-rotate-left w-5 text-center text-base"></i>
                    <span>Dispensing History</span>
                </a>
            </nav>
        </div>

        <!-- Bottom Account & Logout -->
        <div class="p-4 border-t border-white/10 text-sm">
            <div class="flex items-center gap-3 px-2 mb-3">
                <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center font-bold text-xs text-white">
                    {{ strtoupper(substr($pharmacistName, 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <p class="font-semibold text-white truncate">{{ $pharmacistName }}</p>
                    <p class="text-[11px] text-blue-200">Pharmacist</p>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-blue-100 hover:bg-white/10 hover:text-white text-left text-sm transition-colors">
                    <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                    <span>Log Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Right Wrapper -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header -->
        <header class="flex h-16 w-full items-center justify-between border-b border-slate-200 bg-white px-6 shrink-0">
            <form method="GET" action="{{ route('inventory_pharmacy') }}" class="relative w-72 md:w-96">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search medicine name, generic, or batch..."
                    class="w-full rounded-lg border border-slate-200 bg-slate-50/60 py-2 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 outline-none focus:border-blue-500 focus:bg-white focus:ring-1 focus:ring-blue-500"
                />
            </form>

            <div class="flex items-center gap-2.5">
                <button type="button" aria-label="Notifications" class="relative flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50">
                    <i class="fa-solid fa-bell text-[15px]"></i>
                    @if($lowStockCount > 0)
                        <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-red-500 border border-white"></span>
                    @endif
                </button>
                <button type="button" aria-label="Notifications" class="relative flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50">
                    <i id="theme-toggle" class="fa-regular fa-moon" aria-hidden="true"></i>
                </button>

                <div class="flex items-center gap-3 pl-2.5 ml-1 border-l border-slate-200">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-600 font-semibold text-white text-[15px]">
                        {{ strtoupper(substr($pharmacistName, 0, 1)) }}
                    </div>
                    <div class="hidden sm:block text-left">
                        <h4 class="text-sm font-semibold text-slate-800 leading-tight">{{ $pharmacistName }}</h4>
                        <span class="text-[11px] text-slate-400 font-medium">Pharmacist</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-1 p-6 overflow-y-auto">
            @if (session('success'))
                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center justify-between">
                    <span><i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Page Header -->
            <div class="pharmacy-page-heading flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Medicine Inventory & Stock</h2>
                    <p class="text-sm text-slate-500">Track stock quantities, batch numbers, unit pricing, and expiration dates.</p>
                </div>

                <button
                    type="button"
                    data-open-add-modal
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition-colors"
                >
                    <i class="fa-solid fa-plus"></i>
                    <span>Add New Medicine</span>
                </button>
            </div>

            <!-- Row 1: 4 Stock KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-pills"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Total Medications</p>
                        <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $totalItems }}</p>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Healthy Stock</p>
                        <p class="text-2xl font-bold text-emerald-600 mt-0.5">{{ $inStockCount }}</p>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Low Stock Alerts</p>
                        <p class="text-2xl font-bold text-amber-600 mt-0.5">{{ $lowStockCount }}</p>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-ban"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Out of Stock</p>
                        <p class="text-2xl font-bold text-rose-600 mt-0.5">{{ $outOfStockCount }}</p>
                    </div>
                </div>
            </div>

            <!-- Row 2: Filter Bar & Stock Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                <form method="GET" action="{{ route('inventory_pharmacy') }}" class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('inventory_pharmacy') }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $stockFilter === '' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            All Items
                        </a>
                        <a href="{{ route('inventory_pharmacy', ['status' => 'low']) }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $stockFilter === 'low' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                            Low Stock ({{ $lowStockCount }})
                        </a>
                        <a href="{{ route('inventory_pharmacy', ['status' => 'out']) }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $stockFilter === 'out' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                            Out of Stock ({{ $outOfStockCount }})
                        </a>
                        <a href="{{ route('inventory_pharmacy', ['status' => 'expiring']) }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $stockFilter === 'expiring' ? 'bg-purple-600 text-white' : 'bg-purple-50 text-purple-700 hover:bg-purple-100' }}">
                            Expiring in 30d
                        </a>
                    </div>

                    <div class="flex items-center gap-2">
                        <select name="category" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 outline-none focus:border-blue-500">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="pharmacy-table w-full text-left">
                        <thead class="text-xs text-slate-400 uppercase border-b border-slate-100 bg-slate-50/60">
                            <tr>
                                <th class="py-3 px-3">Medicine & Strength</th>
                                <th class="py-3 px-3">Category</th>
                                <th class="py-3 px-3">Batch #</th>
                                <th class="py-3 px-3">Stock Qty</th>
                                <th class="py-3 px-3">Unit Price</th>
                                <th class="py-3 px-3">Expiry Date</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($medications as $med)
                                @php
                                    $qty = (int) ($med->stock_quantity ?? 0);
                                    $reorder = (int) ($med->reorder_level ?? 20);
                                    $isExpired = $med->expiry_date && $med->expiry_date->isPast();
                                    $isExpiringSoon = $med->expiry_date && !$isExpired && $med->expiry_date->lte(now()->addDays(30));
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-3">
                                        <p class="font-semibold text-slate-800">
                                            {{ $med->name }} {{ $med->strength ? "({$med->strength})" : '' }}
                                        </p>
                                        <p class="text-xs text-slate-400">
                                            {{ $med->generic_name ?: 'Generic N/A' }} &bull; {{ $med->dosage_form ?: 'Unit' }}
                                        </p>
                                    </td>
                                    <td class="py-3.5 px-3 text-slate-600">{{ $med->category ?: 'General' }}</td>
                                    <td class="py-3.5 px-3 font-mono text-xs text-slate-500">{{ $med->batch_number ?: '—' }}</td>
                                    <td class="py-3.5 px-3 font-bold text-slate-800">{{ $qty }}</td>
                                    <td class="py-3.5 px-3 text-slate-700">${{ number_format((float) ($med->unit_price ?? 0), 2) }}</td>
                                    <td class="py-3.5 px-3">
                                        @if ($med->expiry_date)
                                            <span class="text-xs font-medium {{ $isExpired ? 'text-rose-600 font-bold' : ($isExpiringSoon ? 'text-amber-600 font-semibold' : 'text-slate-600') }}">
                                                {{ $med->expiry_date->format('M d, Y') }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3">
                                        @if ($qty <= 0)
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Out of Stock</span>
                                        @elseif ($qty <= $reorder)
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">Low Stock</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">In Stock</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                data-restock-id="{{ $med->_id }}"
                                                data-restock-name="{{ $med->name }}"
                                                data-restock-url="{{ route('inventory_pharmacy.restock', $med->_id) }}"
                                                class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold transition-colors"
                                            >
                                                + Restock
                                            </button>

                                            <form action="{{ route('inventory_pharmacy.destroy', $med->_id) }}" method="POST" class="inline" onsubmit="return confirm('Delete {{ $med->name }} from inventory?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Delete medication" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                                                    <i class="fa-regular fa-trash-can text-xs"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-10 text-center text-slate-400">
                                        No medications found. Click <strong>Add New Medicine</strong> to create your first inventory item.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal 1: Add New Medicine -->
    <div id="addMedicineModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-800">Add New Medicine</h3>
                <button type="button" data-close-modals class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('inventory_pharmacy.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Brand / Medicine Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Amoxicillin" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Generic Name</label>
                        <input type="text" name="generic_name" placeholder="e.g. Amoxicillin Trihydrate" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Category *</label>
                        <select name="category" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                            <option value="">-- Select Category --</option>
                            @forelse ($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @empty
                                <option value="" disabled>No categories yet — add one in Categories</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Dosage Form *</label>
                        <select name="dosage_form" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                            <option value="Tablet">Tablet</option>
                            <option value="Capsule">Capsule</option>
                            <option value="Syrup">Syrup</option>
                            <option value="Injection">Injection</option>
                            <option value="Cream / Ointment">Cream / Ointment</option>
                            <option value="Drops">Drops</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Strength</label>
                        <input type="text" name="strength" placeholder="e.g. 500mg" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Initial Stock Qty *</label>
                        <input type="number" name="stock_quantity" min="0" value="100" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Reorder Alert Level *</label>
                        <input type="number" name="reorder_level" min="1" value="20" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Unit Price ($) *</label>
                        <input type="number" step="0.01" min="0" name="unit_price" placeholder="0.50" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Batch Number</label>
                        <input type="text" name="batch_number" placeholder="e.g. BATCH-2026-01" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Expiry Date *</label>
                        <input type="date" name="expiry_date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" data-close-modals class="rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-600 hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">Save Medicine</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Quick Restock -->
    <div id="restockModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-800">Restock: <span id="restockMedTitle" class="text-blue-600"></span></h3>
                <button type="button" data-close-modals class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="restockForm" method="POST" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Quantity to Add *</label>
                    <input type="number" name="add_quantity" min="1" value="50" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">New Batch Number (Optional)</label>
                    <input type="text" name="batch_number" placeholder="Leave blank to keep existing" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Updated Expiry Date (Optional)</label>
                    <input type="date" name="expiry_date" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" data-close-modals class="rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-600 hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700">Confirm Restock</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/script/pharmacy/inventory_pharmacy.js') }}"></script>
</body>
</html>
