<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CarePlus - Pharmacy Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/style/pharmacy/font_size.css') }}" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-100 text-slate-800 flex min-h-screen overflow-x-hidden">
    @php
      use Illuminate\Support\Carbon;

      $pharmacist = auth('web')->user();
      $pharmacistName = trim(($pharmacist->name ?? '') !== ''
        ? $pharmacist->name
        : trim(($pharmacist->first_name ?? '') . ' ' . ($pharmacist->last_name ?? ''))
      ) ?: 'Pharmacist';

      // Map medication names to stock quantities for quick lookup
      $stockMap = $allMedications->mapWithKeys(function ($m) {
          return [strtolower(trim((string) $m->name)) => (int) ($m->stock_quantity ?? 0)];
      });
    @endphp

    <!-- Sidebar -->
    <aside
        id="adminSidebar"
        class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col justify-between bg-[#0B63B8] text-white select-none transition-transform duration-200 ease-in-out lg:static lg:translate-x-0"
    >
        <div>
            <!-- Brand Logo Header -->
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
        <!-- Top Header -->
        <header class="sticky top-0 z-30 flex h-16 w-full shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur-sm sm:px-6">
            <!-- Left: Mobile Menu Toggle + Search -->
            <div class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">
                <button
                    class="menu-toggle inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 lg:hidden"
                    id="menuToggle"
                    type="button"
                    aria-label="Toggle navigation menu"
                    aria-controls="adminSidebar"
                >
                    <i class="fa-solid fa-bars text-sm" aria-hidden="true"></i>
                </button>

                <div class="relative w-full max-w-md min-w-0">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
                    </span>
                    <input
                        id="pharmacySearchInput"
                        type="search"
                        placeholder="Search patient, doctor, or medication..."
                        aria-label="Search pharmacy"
                        class="w-full rounded-lg border border-slate-200 bg-slate-50/70 py-2 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/15"
                    />
                </div>
            </div>

            <!-- Right: Actions & Profile -->
            <div class="flex shrink-0 items-center gap-2 sm:gap-2.5">
                <button
                    type="button"
                    aria-label="Notifications"
                    class="relative inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
                    <i class="fa-solid fa-bell text-[15px]" aria-hidden="true"></i>
                    @if($pendingCount > 0 || $lowStockCount > 0)
                        <span class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full border border-white bg-red-500"></span>
                    @endif
                </button>

                <button
                    type="button"
                    aria-label="Toggle dark mode"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
                    <i id="theme-toggle" class="fa-regular fa-moon text-[15px]" aria-hidden="true"></i>
                </button>

                <div class="ml-1 flex items-center gap-2.5 border-l border-slate-200 pl-2.5 sm:gap-3 sm:pl-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-600 text-[15px] font-semibold text-white shadow-sm">
                        {{ strtoupper(substr($pharmacistName, 0, 1)) }}
                    </div>
                    <div class="hidden text-left sm:block">
                        <h4 class="text-sm font-semibold leading-tight text-slate-800">{{ $pharmacistName }}</h4>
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

            <!-- Welcome Header -->
            <div class="pharmacy-page-heading flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Welcome back, {{ $pharmacistName }}</h2>
                    <p class="text-sm text-slate-500">Pharmacy dispensing queue and real-time medicine stock overview.</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600">
                    <i class="fa-regular fa-calendar text-blue-600"></i>
                    {{ now()->format('l, M d, Y') }}
                </span>
            </div>

            <!-- ROW 1: 4 KPI Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Pending Prescriptions</p>
                        <p class="mt-1 text-2xl font-bold text-amber-600">{{ $pendingCount }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Need Dispensing</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-lg text-amber-600">
                        <i class="fa-solid fa-file-prescription"></i>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Dispensed Today</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-600">{{ $dispensedToday }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Completed</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-lg text-emerald-600">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Low Stock Items</p>
                        <p class="mt-1 text-2xl font-bold text-rose-600">{{ $lowStockCount }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Requires Reorder</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-lg text-rose-600">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Total Medications</p>
                        <p class="mt-1 text-2xl font-bold text-blue-600">{{ $totalMedications }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">In Inventory ({{ $expiringSoonCount }} Expiring)</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-lg text-blue-600">
                        <i class="fa-solid fa-capsules"></i>
                    </div>
                </div>
            </div>

            <!-- ROW 2: Incoming Prescriptions Queue (Left) & Low Stock Watchlist (Right) -->
            <div id="queueSection" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Incoming Prescriptions Queue -->
                <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm sm:p-5 lg:col-span-2">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-bold text-slate-800">Incoming Prescriptions Queue (From Doctor)</h3>
                        <span class="text-xs font-semibold text-blue-600">{{ $pendingCount }} Waiting</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="pharmacy-table w-full min-w-[640px] text-left">
                            <thead class="border-b border-slate-100 text-xs uppercase text-slate-400">
                                <tr>
                                    <th class="py-3 pr-3">Time</th>
                                    <th class="py-3 pr-3">Patient</th>
                                    <th class="py-3 pr-3">Doctor</th>
                                    <th class="py-3 pr-3">Medications Prescribed</th>
                                    <th class="py-3 pr-3">Status</th>
                                    <th class="py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="prescriptionQueueBody" class="divide-y divide-slate-100">
                                @forelse ($pendingRecords as $rec)
                                    @php
                                        $patientName = $rec->patient?->full_name ?: $rec->patient?->user?->name ?: 'Patient';
                                        $doctorName = $rec->staff?->name ?: 'Doctor';
                                        $pendingItems = $rec->prescriptions->filter(fn ($p) => ($p->status ?? '') !== 'Dispensed');

                                        $modalItems = $pendingItems->map(function ($p) use ($stockMap) {
                                            $key = strtolower(trim((string) $p->medication_name));
                                            return [
                                                'id' => (string) $p->_id,
                                                'name' => $p->medication_name,
                                                'dosage' => $p->dosage,
                                                'frequency' => $p->frequency,
                                                'duration' => $p->duration,
                                                'stock' => $stockMap[$key] ?? 0,
                                            ];
                                        })->values();
                                    @endphp
                                    <tr data-search-row class="hover:bg-slate-50/70">
                                        <td class="whitespace-nowrap py-3.5 pr-3 text-slate-500">
                                            {{ $rec->created_at ? Carbon::parse($rec->created_at)->format('h:i A') : '—' }}
                                        </td>
                                        <td class="py-3.5 pr-3 font-semibold text-slate-800">{{ $patientName }}</td>
                                        <td class="py-3.5 pr-3 text-slate-600">Dr. {{ $doctorName }}</td>
                                        <td class="py-3.5 pr-3 text-slate-700">
                                            @foreach ($pendingItems as $item)
                                                <div class="text-xs">
                                                    <span class="font-medium">{{ $item->medication_name }}</span>
                                                    <span class="text-slate-400">({{ $item->dosage }})</span>
                                                </div>
                                            @endforeach
                                        </td>
                                        <td class="py-3.5 pr-3">
                                            <span class="whitespace-nowrap rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                                Pending
                                            </span>
                                        </td>
                                        <td class="py-3.5 text-right">
                                            <button
                                                type="button"
                                                data-open-dispense
                                                data-dispense-url="{{ route('pharmacy.dispense', $rec->_id) }}"
                                                data-patient-name="{{ $patientName }}"
                                                data-doctor-name="Dr. {{ $doctorName }}"
                                                data-diagnosis="{{ $rec->diagnosis ?: 'General Consultation' }}"
                                                data-items="{{ json_encode($modalItems) }}"
                                                class="whitespace-nowrap rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-blue-700"
                                            >
                                                Dispense
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-slate-400">
                                            No pending prescriptions from doctors right now.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Low Stock Watchlist -->
                <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm sm:p-5">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-bold text-slate-800">Low Stock Watchlist</h3>
                        <a href="{{ route('inventory_pharmacy') }}" class="text-xs font-semibold text-blue-600 hover:underline">Manage Stock &rarr;</a>
                    </div>

                    <div class="space-y-3">
                        @forelse ($lowStockMedicines->take(5) as $med)
                            <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50 p-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $med->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $med->category ?? 'General' }}</p>
                                </div>
                                <span class="shrink-0 rounded-md px-2.5 py-1 text-xs font-bold {{ ($med->stock_quantity ?? 0) <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $med->stock_quantity ?? 0 }} left
                                </span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-sm text-slate-400">All medicine stock levels are healthy.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- ROW 3: Daily Dispensing Trend & Top Dispensed Medications -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm sm:p-5 lg:col-span-2">
                    <h3 class="mb-4 font-bold text-slate-800">Daily Dispensing Trend (Last 7 Days)</h3>
                    <div class="relative h-56">
                        <canvas
                            id="dailyDispensingChart"
                            data-labels="{{ json_encode($weekLabels) }}"
                            data-values="{{ json_encode($weekDispensed) }}"
                        ></canvas>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="mb-4 font-bold text-slate-800">Top Dispensed Medications</h3>
                    @php $maxTop = $topMedications->first() ?: 1; @endphp
                    <div class="space-y-4">
                        @forelse ($topMedications as $medName => $count)
                            @php $pct = round(($count / $maxTop) * 100); @endphp
                            <div>
                                <div class="mb-1 flex justify-between text-xs font-semibold">
                                    <span class="text-slate-700">{{ $medName }}</span>
                                    <span class="text-slate-500">{{ $count }} dispensed</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-blue-600" style="width: {{ $pct }}%;"></div>
                                </div>
                            </div>
                        @empty
                            <p class="py-8 text-center text-sm text-slate-400">No dispensed medications recorded yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- ROW 4: Recent Dispensing History -->
            <div id="historySection" class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-bold text-slate-800">Recent Dispensing History</h3>
                    <span class="text-xs text-slate-400">Latest completed orders</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="pharmacy-table w-full min-w-[540px] text-left">
                        <thead class="border-b border-slate-100 text-xs uppercase text-slate-400">
                            <tr>
                                <th class="py-3 pr-3">Patient</th>
                                <th class="py-3 pr-3">Prescribed By</th>
                                <th class="py-3 pr-3">Dispensed Medications</th>
                                <th class="py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($dispensedRecords as $doneRec)
                                @php
                                    $donePatient = $doneRec->patient?->full_name ?: $doneRec->patient?->user?->name ?: 'Patient';
                                    $doneDoctor = $doneRec->staff?->name ?: 'Doctor';
                                    $doneMeds = $doneRec->prescriptions->where('status', 'Dispensed')->pluck('medication_name')->join(', ');
                                @endphp
                                <tr>
                                    <td class="py-3 pr-3 font-semibold text-slate-800">{{ $donePatient }}</td>
                                    <td class="py-3 pr-3 text-slate-600">Dr. {{ $doneDoctor }}</td>
                                    <td class="py-3 pr-3 text-slate-700">{{ $doneMeds ?: '—' }}</td>
                                    <td class="py-3">
                                        <span class="whitespace-nowrap rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                            Dispensed
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-400">No dispensing history yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Dispense Confirmation & Stock Deduction Modal -->
    <div id="dispenseModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-xl rounded-2xl bg-white p-5 shadow-xl sm:p-6">
            <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-lg font-bold text-slate-800">Dispense Prescription</h3>
                    <p id="dispenseModalMeta" class="mt-0.5 text-xs text-slate-500"></p>
                </div>
                <button type="button" data-close-dispense class="text-slate-400 transition hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="dispenseModalForm" method="POST">
                @csrf
                <div id="dispenseItemsContainer" class="mb-5 max-h-80 space-y-3 overflow-y-auto pr-1"></div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dispense class="w-full rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 sm:w-auto">
                        Cancel
                    </button>
                    <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 sm:w-auto">
                        <i class="fa-solid fa-check mr-1.5"></i> Complete &amp; Deduct Stock
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/script/menu_dashboard.js') }}"></script>
    <script src="{{ asset('assets/script/pharmacy/main_pharmacy.js') }}"></script>
</body>
</html>
