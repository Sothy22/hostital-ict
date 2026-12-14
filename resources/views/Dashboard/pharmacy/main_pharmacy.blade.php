<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CarePlus - Pharmacy Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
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
    <aside class="w-64 bg-[#0B63B8] text-white flex flex-col justify-between shrink-0">
        <div>
            <div class="p-6 flex items-center gap-3 border-b border-blue-500/30">
                <div class="w-9 h-9 rounded-lg bg-white/20 flex items-center justify-center font-bold text-base">
                    <i class="fa-solid fa-capsules"></i>
                </div>
                <div>
                    <h1 class="font-bold text-lg leading-tight">CarePlus</h1>
                    <p class="text-xs text-blue-200">Pharmacy Panel</p>
                </div>
            </div>

            <nav class="mt-4 px-3 space-y-1">
                <a href="{{ route('main_pharmacy') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-white/15 font-semibold text-sm text-white">
                    <i class="fa-solid fa-house w-4 text-center"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-lg text-blue-100 hover:bg-white/10 hover:text-white text-sm transition-colors">
                    <i class="fa-solid fa-file-prescription w-4 text-center"></i>
                    <span>Prescription Queue</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-lg text-blue-100 hover:bg-white/10 hover:text-white text-sm transition-colors">
                    <i class="fa-solid fa-boxes-stacked w-4 text-center"></i>
                    <span>Medicine Inventory</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-lg text-blue-100 hover:bg-white/10 hover:text-white text-sm transition-colors">
                    <i class="fa-solid fa-triangle-exclamation w-4 text-center"></i>
                    <span>Stock Alerts & Expiry</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-lg text-blue-100 hover:bg-white/10 hover:text-white text-sm transition-colors">
                    <i class="fa-solid fa-clock-rotate-left w-4 text-center"></i>
                    <span>Dispensing History</span>
                </a>
            </nav>
        </div>

        <div class="p-4 border-t border-blue-500/30 text-sm">
            <div class="flex items-center gap-3 px-2 mb-3">
                <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold text-xs">
                    {{ strtoupper(substr($pharmacistName, 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <p class="font-semibold text-white truncate">{{ $pharmacistName }}</p>
                    <p class="text-[11px] text-blue-200">Pharmacist Account</p>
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

    <!-- Right Wrapper (Header + Main Workspace) -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header (Full-Width, Edge-to-Edge) -->
        <header class="flex h-16 w-full items-center justify-between border-b border-slate-200 bg-white px-6 shrink-0">
            <div class="relative w-72 md:w-96">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </span>
                <input
                    id="pharmacySearchInput"
                    type="search"
                    placeholder="Search prescription ID, patient, or medicine..."
                    aria-label="Search pharmacy"
                    class="w-full rounded-lg border border-slate-200 bg-slate-50/60 py-2 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 outline-none transition-all focus:border-blue-500 focus:bg-white focus:ring-1 focus:ring-blue-500"
                />
            </div>

            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    aria-label="Settings"
                    class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-700 transition-colors"
                >
                    <i class="fa-solid fa-gear text-[15px]"></i>
                </button>

                <button
                    id="theme-toggle"
                    type="button"
                    aria-label="Toggle Dark Mode"
                    class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-700 transition-colors"
                >
                    <i class="fa-regular fa-moon text-[15px]"></i>
                </button>

                <button
                    type="button"
                    aria-label="Notifications"
                    class="relative flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-700 transition-colors"
                >
                    <i class="fa-solid fa-bell text-[15px]"></i>
                    <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-red-500 border border-white"></span>
                </button>

                <div class="flex items-center gap-3 pl-2.5 ml-1 border-l border-slate-200">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-600 font-semibold text-white text-[15px] shadow-sm select-none">
                        {{ strtoupper(substr($pharmacistName, 0, 1)) }}
                    </div>
                    <div class="hidden sm:block text-left">
                        <h4 class="text-sm font-semibold text-slate-800 leading-tight">{{ $pharmacistName }}</h4>
                        <span class="text-[11px] text-slate-400 font-medium">Pharmacist</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 p-6 overflow-y-auto">
            <!-- Page Title -->
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Pharmacy Overview</h2>
                    <p class="text-sm text-slate-500">Manage incoming prescriptions, dispensing, and medicine stock.</p>
                </div>
                <span class="hidden sm:inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600">
                    <i class="fa-regular fa-calendar text-blue-600"></i>
                    {{ now()->format('l, M d, Y') }}
                </span>
            </div>

            <!-- Row 1: KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Pending Prescriptions</p>
                        <p class="text-2xl font-bold text-amber-600 mt-0.5">{{ $pendingCount ?? 0 }}</p>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Dispensed Today</p>
                        <p class="text-2xl font-bold text-emerald-600 mt-0.5">{{ $dispensedToday ?? 0 }}</p>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Low Stock Items</p>
                        <p class="text-2xl font-bold text-rose-600 mt-0.5">{{ $lowStockCount ?? 0 }}</p>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Expiring Soon (30d)</p>
                        <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $expiringSoonCount ?? 0 }}</p>
                    </div>
                </div>
            </div>

            <!-- Row 2: Incoming Prescriptions & Low Stock -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Incoming Prescriptions Queue (2 Columns) -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-slate-800">Incoming Prescriptions Queue</h3>
                        <a href="#" class="text-xs font-semibold text-blue-600 hover:underline">View All &rarr;</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="text-xs text-slate-400 uppercase border-b border-slate-100">
                                <tr>
                                    <th class="py-3">Time</th>
                                    <th class="py-3">Patient</th>
                                    <th class="py-3">Prescribed By</th>
                                    <th class="py-3">Items</th>
                                    <th class="py-3">Status</th>
                                    <th class="py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="prescriptionQueueBody" class="divide-y divide-slate-100">
                                @forelse($pendingPrescriptions ?? [] as $rx)
                                <tr data-search-row>
                                    <td class="py-3 text-slate-500">{{ $rx->created_at?->format('h:i A') ?? '—' }}</td>
                                    <td class="py-3 font-medium text-slate-800">{{ $rx->patient->name ?? 'Unknown' }}</td>
                                    <td class="py-3 text-slate-600">Dr. {{ $rx->doctor->name ?? 'Doctor' }}</td>
                                    <td class="py-3 text-slate-600">{{ count($rx->medicines ?? []) }} meds</td>
                                    <td class="py-3">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                                            Pending
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <button type="button" data-dispense-id="{{ $rx->_id }}"
                                                class="px-3 py-1.5 bg-blue-600 text-white text-xs font-medium rounded-lg hover:bg-blue-700 transition-colors">
                                            Dispense
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-slate-400">
                                        No pending prescriptions in the queue.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Low Stock Watchlist (1 Column) -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-slate-800">Low Stock Watchlist</h3>
                        <a href="#" class="text-xs font-semibold text-blue-600 hover:underline">Inventory &rarr;</a>
                    </div>

                    <div class="space-y-3">
                        @forelse($lowStockMedicines ?? [] as $med)
                        <div class="p-3 rounded-lg border border-slate-100 bg-slate-50 flex justify-between items-center">
                            <div>
                                <p class="font-semibold text-sm text-slate-800">{{ $med->name }}</p>
                                <p class="text-xs text-slate-500">Category: {{ $med->category ?? 'General' }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-rose-100 text-rose-700">
                                {{ $med->stock_quantity }} left
                            </span>
                        </div>
                        @empty
                        <p class="text-sm text-slate-400 text-center py-6">All medicine stock levels are healthy.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="{{ asset('assets/script/pharmacy/main_pharmacy.js') }}"></script>
</body>
</html>
