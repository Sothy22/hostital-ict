<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CarePlus - Medicine Inventory &amp; Stock</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/style/pharmacy/font_size.css') }}" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-screen overflow-x-hidden bg-slate-100 text-slate-800">
    @php
      $pharmacist = auth('web')->user();
      $pharmacistName = trim(($pharmacist->name ?? '') !== ''
        ? $pharmacist->name
        : trim(($pharmacist->first_name ?? '') . ' ' . ($pharmacist->last_name ?? ''))
      ) ?: 'Pharmacist';
    @endphp

    <!-- Sidebar -->
    <aside
        id="adminSidebar"
        class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col justify-between bg-[#0B63B8] text-white select-none transition-transform duration-200 ease-in-out lg:static lg:translate-x-0"
    >
        <div>
            <!-- Brand Logo -->
            <div class="flex items-center gap-3.5 px-6 pb-6 pt-7">
                <i class="fa-solid fa-heart-pulse text-3xl text-white"></i>
                <div>
                    <h1 class="text-[22px] font-bold leading-none tracking-tight text-white">CarePlus</h1>
                    <p class="mt-1 text-[13px] font-medium text-blue-100">Pharmacy Panel</p>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="mt-2 space-y-1.5 px-3">
                <a href="{{ route('main_pharmacy') }}"
                   class="flex items-center gap-4 rounded-lg px-4 py-3 text-[15px] transition-colors {{ request()->routeIs('main_pharmacy') ? 'bg-white/15 font-semibold text-white' : 'font-normal text-blue-100 hover:bg-white/10 hover:text-white' }}">
                    <i class="fa-solid fa-house w-5 text-center text-base"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('prescription_pharmacy') }}"
                   class="flex items-center gap-4 rounded-lg px-4 py-3 text-[15px] transition-colors {{ request()->routeIs('prescription_pharmacy') ? 'bg-white/15 font-semibold text-white' : 'font-normal text-blue-100 hover:bg-white/10 hover:text-white' }}">
                    <i class="fa-solid fa-file-prescription w-5 text-center text-base"></i>
                    <span>Prescriptions</span>
                    @if(($pendingCount ?? 0) > 0)
                        <span class="ml-auto rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-slate-900">
                            {{ $pendingCount }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('inventory_pharmacy') }}"
                   class="flex items-center gap-4 rounded-lg px-4 py-3 text-[15px] transition-colors {{ request()->routeIs('inventory_pharmacy') ? 'bg-white/15 font-semibold text-white' : 'font-normal text-blue-100 hover:bg-white/10 hover:text-white' }}">
                    <i class="fa-solid fa-boxes-stacked w-5 text-center text-base"></i>
                    <span>Inventory / Stock</span>
                </a>

                <a href="{{ route('suppliers_pharmacy') }}"
                   class="flex items-center gap-4 rounded-lg px-4 py-3 text-[15px] transition-colors {{ request()->routeIs('suppliers_pharmacy') ? 'bg-white/15 font-semibold text-white' : 'font-normal text-blue-100 hover:bg-white/10 hover:text-white' }}">
                    <i class="fa-solid fa-truck-medical w-5 text-center text-base"></i>
                    <span>Suppliers</span>
                </a>

                <a href="{{ route('categories_pharmacy') }}"
                   class="flex items-center gap-4 rounded-lg px-4 py-3 text-[15px] transition-colors {{ request()->routeIs('categories_pharmacy') ? 'bg-white/15 font-semibold text-white' : 'font-normal text-blue-100 hover:bg-white/10 hover:text-white' }}">
                    <i class="fa-solid fa-tags w-5 text-center text-base"></i>
                    <span>Categories</span>
                </a>

                <a href="{{ route('dispensing_history') }}"
                   class="flex items-center gap-4 rounded-lg px-4 py-3 text-[15px] transition-colors {{ request()->routeIs('dispensing_history') ? 'bg-white/15 font-semibold text-white' : 'font-normal text-blue-100 hover:bg-white/10 hover:text-white' }}">
                    <i class="fa-solid fa-clock-rotate-left w-5 text-center text-base"></i>
                    <span>Dispensing History</span>
                </a>
            </nav>
        </div>

        <!-- Bottom Account & Logout -->
        <div class="border-t border-white/10 p-4 text-sm">
            <div class="mb-3 flex items-center gap-3 px-2">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-xs font-bold text-white">
                    {{ strtoupper(substr($pharmacistName, 0, 1)) }}
                </div>
                <div class="min-w-0 overflow-hidden">
                    <p class="truncate font-semibold text-white">{{ $pharmacistName }}</p>
                    <p class="text-[11px] text-blue-200">Pharmacist</p>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-blue-100 transition-colors hover:bg-white/10 hover:text-white">
                    <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                    <span>Log Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Right Wrapper -->
    <div class="flex min-w-0 flex-1 flex-col">
        <!-- Sticky Top Header -->
        <header class="sticky top-0 z-30 flex h-16 w-full shrink-0 items-center justify-between gap-3 border-b border-slate-200/80 bg-white/95 px-4 shadow-sm shadow-slate-200/40 backdrop-blur-md transition-colors sm:px-6">
            <!-- Left: Mobile Menu Toggle + Search -->
            <div class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3.5">
                <button
                    id="menuToggle"
                    type="button"
                    aria-label="Toggle navigation menu"
                    aria-controls="adminSidebar"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/25 active:scale-95 lg:hidden"
                >
                    <i class="fa-solid fa-bars text-sm" aria-hidden="true"></i>
                </button>

                <form method="GET" action="{{ route('inventory_pharmacy') }}" class="relative w-full max-w-md min-w-0">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search medicine name, generic, or batch..."
                        aria-label="Search inventory"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50/80 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 outline-none transition hover:border-slate-300 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10"
                    />
                </form>
            </div>

            <!-- Right: Actions & Profile -->
            <div class="flex shrink-0 items-center gap-2 sm:gap-2.5">
                <button
                    type="button"
                    aria-label="Notifications"
                    class="relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/25 active:scale-95"
                >
                    <i class="fa-solid fa-bell text-[15px]" aria-hidden="true"></i>
                    @if(($lowStockCount ?? 0) > 0)
                        <span class="absolute right-2 top-2 flex h-2.5 w-2.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                            <span class="relative inline-flex h-2.5 w-2.5 rounded-full border-2 border-white bg-red-500"></span>
                        </span>
                    @endif
                </button>

                <button
                    type="button"
                    aria-label="Toggle dark mode"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/25 active:scale-95"
                >
                    <i id="theme-toggle" class="fa-regular fa-moon text-[15px]" aria-hidden="true"></i>
                </button>

                <div class="ml-1 flex items-center gap-2.5 border-l border-slate-200 pl-3 sm:gap-3 sm:pl-3.5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-blue-700 text-sm font-bold text-white shadow-sm ring-2 ring-blue-100">
                        {{ strtoupper(substr($pharmacistName, 0, 1)) }}
                    </div>
                    <div class="hidden text-left sm:block">
                        <h4 class="max-w-[140px] truncate text-sm font-semibold leading-tight text-slate-800">
                            {{ $pharmacistName }}
                        </h4>
                        <span class="text-[11px] font-medium text-slate-400">Pharmacist</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-1 space-y-6 overflow-y-auto p-4 sm:p-6">
            @if (session('success'))
                <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Page Heading -->
            <div class="pharmacy-page-heading flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Medicine Inventory &amp; Stock</h2>
                    <p class="text-sm text-slate-500">Track stock quantities, batch numbers, unit pricing, and expiration dates.</p>
                </div>

                <button
                    type="button"
                    data-open-add-modal
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.99] sm:w-auto"
                >
                    <i class="fa-solid fa-plus"></i>
                    <span>Add New Medicine</span>
                </button>
            </div>

            <!-- Row 1: 4 Stock KPI Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="flex items-center gap-4 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-lg text-blue-600">
                        <i class="fa-solid fa-pills"></i>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Total Medications</p>
                        <p class="mt-0.5 text-2xl font-bold text-slate-800">{{ $totalItems }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-lg text-emerald-600">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Healthy Stock</p>
                        <p class="mt-0.5 text-2xl font-bold text-emerald-600">{{ $inStockCount }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-lg text-amber-600">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Low Stock Alerts</p>
                        <p class="mt-0.5 text-2xl font-bold text-amber-600">{{ $lowStockCount }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-lg text-rose-600">
                        <i class="fa-solid fa-ban"></i>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Out of Stock</p>
                        <p class="mt-0.5 text-2xl font-bold text-rose-600">{{ $outOfStockCount }}</p>
                    </div>
                </div>
            </div>

            <!-- Row 2: Filter Bar & Stock Table -->
            <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm sm:p-5">
                <form method="GET" action="{{ route('inventory_pharmacy') }}" class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('inventory_pharmacy') }}"
                           class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $stockFilter === '' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            All Items
                        </a>
                        <a href="{{ route('inventory_pharmacy', ['status' => 'low']) }}"
                           class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $stockFilter === 'low' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                            Low Stock ({{ $lowStockCount }})
                        </a>
                        <a href="{{ route('inventory_pharmacy', ['status' => 'out']) }}"
                           class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $stockFilter === 'out' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                            Out of Stock ({{ $outOfStockCount }})
                        </a>
                        <a href="{{ route('inventory_pharmacy', ['status' => 'expiring']) }}"
                           class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $stockFilter === 'expiring' ? 'bg-purple-600 text-white' : 'bg-purple-50 text-purple-700 hover:bg-purple-100' }}">
                            Expiring in 30d
                        </a>
                    </div>

                    <div class="w-full sm:w-auto">
                        <select name="category" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 outline-none focus:border-blue-500 sm:w-auto">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="pharmacy-table w-full min-w-[820px] text-left">
                        <thead class="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-400">
                            <tr>
                                <th class="px-3 py-3">Medicine &amp; Strength</th>
                                <th class="px-3 py-3">Category</th>
                                <th class="px-3 py-3">Batch #</th>
                                <th class="px-3 py-3">Stock Qty</th>
                                <th class="px-3 py-3">Unit Price</th>
                                <th class="px-3 py-3">Expiry Date</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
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
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-3 py-3.5">
                                        <p class="font-semibold text-slate-800">
                                            {{ $med->name }} {{ $med->strength ? "({$med->strength})" : '' }}
                                        </p>
                                        <p class="text-xs text-slate-400">
                                            {{ $med->generic_name ?: 'Generic N/A' }} &bull; {{ $med->dosage_form ?: 'Unit' }}
                                        </p>
                                    </td>
                                    <td class="px-3 py-3.5 text-slate-600">{{ $med->category ?: 'General' }}</td>
                                    <td class="whitespace-nowrap px-3 py-3.5 font-mono text-xs text-slate-500">{{ $med->batch_number ?: '—' }}</td>
                                    <td class="px-3 py-3.5 font-bold text-slate-800">{{ $qty }}</td>
                                    <td class="px-3 py-3.5 text-slate-700">${{ number_format((float) ($med->unit_price ?? 0), 2) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        @if ($med->expiry_date)
                                            <span class="text-xs font-medium {{ $isExpired ? 'font-bold text-rose-600' : ($isExpiringSoon ? 'font-semibold text-amber-600' : 'text-slate-600') }}">
                                                {{ $med->expiry_date->format('M d, Y') }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        @if ($qty <= 0)
                                            <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700">Out of Stock</span>
                                        @elseif ($qty <= $reorder)
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">Low Stock</span>
                                        @else
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">In Stock</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                data-restock-id="{{ $med->_id }}"
                                                data-restock-name="{{ $med->name }}"
                                                data-restock-url="{{ route('inventory_pharmacy.restock', $med->_id) }}"
                                                class="rounded-lg bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 transition-colors hover:bg-blue-100"
                                            >
                                                + Restock
                                            </button>

                                            <form action="{{ route('inventory_pharmacy.destroy', $med->_id) }}" method="POST" class="inline" onsubmit="return confirm('Delete {{ $med->name }} from inventory?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Delete medication" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600">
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
        <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-5 shadow-xl sm:p-6">
            <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-lg font-bold text-slate-800">Add New Medicine</h3>
                <button type="button" data-close-modals class="text-slate-400 transition hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('inventory_pharmacy.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Brand / Medicine Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Amoxicillin" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Generic Name</label>
                        <input type="text" name="generic_name" placeholder="e.g. Amoxicillin Trihydrate" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Category *</label>
                        <select name="category" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                            <option value="">-- Select Category --</option>
                            @forelse ($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @empty
                                <option value="" disabled>No categories yet — add one in Categories</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Dosage Form *</label>
                        <select name="dosage_form" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                            <option value="Tablet">Tablet</option>
                            <option value="Capsule">Capsule</option>
                            <option value="Syrup">Syrup</option>
                            <option value="Injection">Injection</option>
                            <option value="Cream / Ointment">Cream / Ointment</option>
                            <option value="Drops">Drops</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Strength</label>
                        <input type="text" name="strength" placeholder="e.g. 500mg" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Initial Stock Qty *</label>
                        <input type="number" name="stock_quantity" min="0" value="100" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Reorder Alert Level *</label>
                        <input type="number" name="reorder_level" min="1" value="20" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Unit Price ($) *</label>
                        <input type="number" step="0.01" min="0" name="unit_price" placeholder="0.50" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Batch Number</label>
                        <input type="text" name="batch_number" placeholder="e.g. BATCH-2026-01" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Expiry Date *</label>
                        <input type="date" name="expiry_date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:justify-end">
                    <button type="button" data-close-modals class="w-full rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-600 transition hover:bg-slate-50 sm:w-auto">Cancel</button>
                    <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white transition hover:bg-blue-700 sm:w-auto">Save Medicine</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Quick Restock -->
    <div id="restockModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl sm:p-6">
            <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-lg font-bold text-slate-800">Restock: <span id="restockMedTitle" class="text-blue-600"></span></h3>
                <button type="button" data-close-modals class="text-slate-400 transition hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="restockForm" method="POST" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Quantity to Add *</label>
                    <input type="number" name="add_quantity" min="1" value="50" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                </div>
                <div>
                    <label class="mb-1 block font-medium text-slate-700">New Batch Number (Optional)</label>
                    <input type="text" name="batch_number" placeholder="Leave blank to keep existing" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                </div>
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Updated Expiry Date (Optional)</label>
                    <input type="date" name="expiry_date" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:justify-end">
                    <button type="button" data-close-modals class="w-full rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-600 transition hover:bg-slate-50 sm:w-auto">Cancel</button>
                    <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white transition hover:bg-emerald-700 sm:w-auto">Confirm Restock</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/script/pharmacy/inventory_pharmacy.js') }}"></script>
    <script src="{{ asset('assets/script/menu_dashboard.js') }}"></script>
</body>
</html>
