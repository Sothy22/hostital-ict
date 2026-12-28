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
<body class="bg-slate-100 text-slate-800 flex min-h-screen">
    @php
      use Illuminate\Support\Carbon;

      $pharmacist = auth('web')->user();
      $pharmacistName = trim(($pharmacist->name ?? '') !== ''
        ? $pharmacist->name
        : trim(($pharmacist->first_name ?? '') . ' ' . ($pharmacist->last_name ?? ''))
      ) ?: 'Pharmacist';

      // រៀបចំទិន្នន័យស្តុកថ្នាំជា Map ងាយស្រួលឆែកក្នុងតារាង និង Modal
      $stockMap = $allMedications->mapWithKeys(function ($m) {
          return [strtolower(trim((string) $m->name)) => (int) ($m->stock_quantity ?? 0)];
      });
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
                </>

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
            <div class="relative w-72 md:w-96">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </span>
                <input
                    id="pharmacySearchInput"
                    type="search"
                    placeholder="Search patient, doctor, or medication..."
                    aria-label="Search pharmacy"
                    class="w-full rounded-lg border border-slate-200 bg-slate-50/60 py-2 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 outline-none focus:border-blue-500 focus:bg-white focus:ring-1 focus:ring-blue-500"
                />
            </div>

            <div class="flex items-center gap-2.5">
                <button type="button" aria-label="Notifications" class="relative flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50">
                    <i class="fa-solid fa-bell text-[15px]"></i>
                    @if($pendingCount > 0 || $lowStockCount > 0)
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
        <main class="flex-1 p-6 overflow-y-auto space-y-6">
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Welcome Header -->
            <div class="pharmacy-page-heading flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Welcome back, {{ $pharmacistName }}</h2>
                    <p class="text-sm text-slate-500">Pharmacy dispensing queue and real-time medicine stock overview.</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600">
                    <i class="fa-regular fa-calendar text-blue-600"></i>
                    {{ now()->format('l, M d, Y') }}
                </span>
            </div>

            <!-- ROW 1: 4 KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Pending Prescriptions</p>
                        <p class="text-2xl font-bold text-amber-600 mt-1">{{ $pendingCount }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Need Dispensing</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-file-prescription"></i>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Dispensed Today</p>
                        <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $dispensedToday }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Completed</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Low Stock Items</p>
                        <p class="text-2xl font-bold text-rose-600 mt-1">{{ $lowStockCount }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Requires Reorder</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Total Medications</p>
                        <p class="text-2xl font-bold text-blue-600 mt-1">{{ $totalMedications }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">In Inventory ({{ $expiringSoonCount }} Expiring)</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-capsules"></i>
                    </div>
                </div>
            </div>

            <!-- ROW 2: Incoming Prescriptions Queue (Left) & Low Stock Watchlist (Right) -->
            <div id="queueSection" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Incoming Prescriptions Queue -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-slate-800">Incoming Prescriptions Queue (From Doctor)</h3>
                        <span class="text-xs font-semibold text-blue-600">{{ $pendingCount }} Waiting</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="pharmacy-table w-full text-left">
                            <thead class="text-xs text-slate-400 uppercase border-b border-slate-100">
                                <tr>
                                    <th class="py-3">Time</th>
                                    <th class="py-3">Patient</th>
                                    <th class="py-3">Doctor</th>
                                    <th class="py-3">Medications Prescribed</th>
                                    <th class="py-3">Status</th>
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
                                        <td class="py-3.5 text-slate-500 whitespace-nowrap">
                                            {{ $rec->created_at ? Carbon::parse($rec->created_at)->format('h:i A') : '—' }}
                                        </td>
                                        <td class="py-3.5 font-semibold text-slate-800">{{ $patientName }}</td>
                                        <td class="py-3.5 text-slate-600">Dr. {{ $doctorName }}</td>
                                        <td class="py-3.5 text-slate-700">
                                            @foreach ($pendingItems as $item)
                                                <div class="text-xs">
                                                    <span class="font-medium">{{ $item->medication_name }}</span>
                                                    <span class="text-slate-400">({{ $item->dosage }})</span>
                                                </div>
                                            @endforeach
                                        </td>
                                        <td class="py-3.5">
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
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
                                                class="px-3.5 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded-lg hover:bg-blue-700 transition-colors"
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
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-slate-800">Low Stock Watchlist</h3>
                        <a href="#queueSection" class="text-xs font-semibold text-blue-600 hover:underline">Manage Stock &rarr;</a>
                    </div>

                    <div class="space-y-3">
                        @forelse ($lowStockMedicines->take(5) as $med)
                            <div class="p-3 rounded-lg border border-slate-100 bg-slate-50 flex justify-between items-center">
                                <div>
                                    <p class="font-semibold text-sm text-slate-800">{{ $med->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $med->category ?? 'General' }}</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ ($med->stock_quantity ?? 0) <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $med->stock_quantity ?? 0 }} left
                                </span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400 text-center py-6">All medicine stock levels are healthy.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- ROW 3: Daily Dispensing Trend & Top Dispensed Medications -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                    <h3 class="font-bold text-slate-800 mb-4">Daily Dispensing Trend (Last 7 Days)</h3>
                    <div class="h-52 relative">
                        <canvas
                            id="dailyDispensingChart"
                            data-labels="{{ json_encode($weekLabels) }}"
                            data-values="{{ json_encode($weekDispensed) }}"
                        ></canvas>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                    <h3 class="font-bold text-slate-800 mb-4">Top Dispensed Medications</h3>
                    @php $maxTop = $topMedications->first() ?: 1; @endphp
                    <div class="space-y-4">
                        @forelse ($topMedications as $medName => $count)
                            @php $pct = round(($count / $maxTop) * 100); @endphp
                            <div>
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-slate-700">{{ $medName }}</span>
                                    <span class="text-slate-500">{{ $count }} dispensed</span>
                                </div>
                                <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-blue-600 rounded-full" style="width: {{ $pct }}%;"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400 text-center py-8">No dispensed medications recorded yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- ROW 4: Recent Dispensing History -->
            <div id="historySection" class="bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-bold text-slate-800">Recent Dispensing History</h3>
                    <span class="text-xs text-slate-400">Latest completed orders</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="pharmacy-table w-full text-left">
                        <thead class="text-xs text-slate-400 uppercase border-b border-slate-100">
                            <tr>
                                <th class="py-3">Patient</th>
                                <th class="py-3">Prescribed By</th>
                                <th class="py-3">Dispensed Medications</th>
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
                                    <td class="py-3 font-semibold text-slate-800">{{ $donePatient }}</td>
                                    <td class="py-3 text-slate-600">Dr. {{ $doneDoctor }}</td>
                                    <td class="py-3 text-slate-700">{{ $doneMeds ?: '—' }}</td>
                                    <td class="py-3">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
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
        <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-lg font-bold text-slate-800">Dispense Prescription</h3>
                    <p id="dispenseModalMeta" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" data-close-dispense class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="dispenseModalForm" method="POST">
                @csrf
                <div id="dispenseItemsContainer" class="space-y-3 max-h-80 overflow-y-auto pr-1 mb-5"></div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" data-close-dispense class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                        <i class="fa-solid fa-check mr-1.5"></i> Complete & Deduct Stock
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/script/pharmacy/main_pharmacy.js') }}"></script>
</body>
</html>
