<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CarePlus - Prescriptions Queue</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/style/pharmacy/font_size.css') }}" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-screen overflow-x-hidden bg-slate-100 text-slate-800">
    @php
      use Illuminate\Support\Carbon;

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
                    <p class="text-[11px] text-blue-200">Pharmacist Account</p>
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

    <!-- Right Workspace -->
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

                <form method="GET" action="{{ route('prescription_pharmacy') }}" class="relative w-full max-w-md min-w-0">
                    <input type="hidden" name="status" value="{{ $statusFilter }}" />
                    @if($dateFilter !== '')
                        <input type="hidden" name="date" value="{{ $dateFilter }}" />
                    @endif
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search by patient name, Rx ID, or doctor..."
                        aria-label="Search prescriptions"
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
                    @if(($pendingCount ?? 0) > 0)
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

        <!-- Main Content -->
        <main class="flex-1 space-y-6 overflow-y-auto p-4 sm:p-6">
            @if (session('success'))
                <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Page Title & Date Badge -->
            <div class="pharmacy-page-heading flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Prescriptions Queue</h2>
                    <p class="text-sm text-slate-500">Review doctor prescriptions, verify stock availability, and dispense medications</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600">
                    <i class="fa-regular fa-calendar text-blue-600"></i>
                    {{ now()->format('l, M d, Y') }}
                </span>
            </div>

            <!-- Row 1: 3 Summary KPI Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3">
                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div>
                        <p class="text-xs font-medium text-slate-500">All Prescriptions</p>
                        <p class="mt-1 text-2xl font-bold text-slate-800">{{ $allCount }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Total prescriptions received</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-lg text-slate-600">
                        <i class="fa-regular fa-clipboard"></i>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Pending Dispensing</p>
                        <p class="mt-1 text-2xl font-bold text-amber-600">{{ $pendingCount }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Awaiting dispensing</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-lg text-amber-600">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-white p-5 shadow-sm sm:col-span-2 md:col-span-1">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Dispensed Today</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-600">{{ $dispensedTodayCount }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Completed</p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-lg text-emerald-600">
                        <i class="fa-regular fa-circle-check"></i>
                    </div>
                </div>
            </div>

            <!-- Row 2: Filter Tabs & Prescriptions Table -->
            <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm sm:p-5">
                <!-- Filter Tabs & Date Picker -->
                <div class="mb-4 flex flex-col gap-4 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-6 overflow-x-auto text-sm">
                        <a href="{{ route('prescription_pharmacy', array_filter(['status' => 'all', 'search' => $search, 'date' => $dateFilter])) }}"
                           class="whitespace-nowrap border-b-2 pb-2 -mb-[17px] transition-colors {{ $statusFilter === 'all' ? 'border-blue-600 font-bold text-blue-600' : 'border-transparent font-medium text-slate-500 hover:text-slate-800' }}">
                            All ({{ $allCount }})
                        </a>

                        <a href="{{ route('prescription_pharmacy', array_filter(['status' => 'pending', 'search' => $search, 'date' => $dateFilter])) }}"
                           class="whitespace-nowrap border-b-2 pb-2 -mb-[17px] transition-colors {{ $statusFilter === 'pending' ? 'border-blue-600 font-bold text-blue-600' : 'border-transparent font-medium text-slate-500 hover:text-slate-800' }}">
                            Pending ({{ $pendingCount }})
                        </a>

                        <a href="{{ route('prescription_pharmacy', array_filter(['status' => 'dispensed', 'search' => $search, 'date' => $dateFilter])) }}"
                           class="whitespace-nowrap border-b-2 pb-2 -mb-[17px] transition-colors {{ $statusFilter === 'dispensed' ? 'border-blue-600 font-bold text-blue-600' : 'border-transparent font-medium text-slate-500 hover:text-slate-800' }}">
                            Dispensed ({{ $dispensedTotalCount }})
                        </a>
                    </div>

                    <form method="GET" action="{{ route('prescription_pharmacy') }}" id="rxDateFilterForm" class="flex items-center gap-2">
                        <input type="hidden" name="status" value="{{ $statusFilter }}" />
                        @if($search !== '')
                            <input type="hidden" name="search" value="{{ $search }}" />
                        @endif
                        <input
                            type="date"
                            name="date"
                            value="{{ $dateFilter }}"
                            data-rx-date-input
                            class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 outline-none focus:border-blue-500 sm:w-auto"
                        />
                        @if($dateFilter !== '')
                            <a href="{{ route('prescription_pharmacy', ['status' => $statusFilter, 'search' => $search]) }}"
                               class="whitespace-nowrap text-xs text-slate-400 hover:text-slate-600">
                                Clear
                            </a>
                        @endif
                    </form>
                </div>

                <!-- Prescriptions Table -->
                <div class="overflow-x-auto">
                    <table class="pharmacy-table w-full min-w-[820px] text-left">
                        <thead class="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-400">
                            <tr>
                                <th class="whitespace-nowrap px-3 py-3">Time &amp; Date</th>
                                <th class="px-3 py-3">Patient Name</th>
                                <th class="px-3 py-3">Prescribed By</th>
                                <th class="px-3 py-3">Medications &amp; Dosage</th>
                                <th class="whitespace-nowrap px-3 py-3">Stock Check</th>
                                <th class="whitespace-nowrap px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($records as $rec)
                                @php
                                    $patientName = $rec->patient?->full_name ?: $rec->patient?->user?->name ?: 'Patient';
                                    $doctorName = $rec->staff?->name ?: 'Doctor';
                                    $isPending = $rec->prescriptions->contains(fn ($p) => ($p->status ?? '') !== 'Dispensed');

                                    $minStock = null;
                                    $hasLowStock = false;
                                    $hasOutOfStock = false;

                                    $modalItems = $rec->prescriptions->map(function ($p) use ($stockMap, &$minStock, &$hasLowStock, &$hasOutOfStock) {
                                        $rawName = strtolower(trim((string) $p->medication_name));
                                        $cleanName = trim(preg_replace('/\b\d+\s*(mg|ml|g|mcg|tab|cap|tablet|capsule)\b/i', '', $rawName));
                                        $firstWord = explode(' ', $cleanName)[0] ?? '';

                                        $info = $stockMap[$rawName]
                                            ?? $stockMap[$cleanName]
                                            ?? $stockMap[$firstWord]
                                            ?? ['stock' => 0, 'reorder' => 20];

                                        $qty = $info['stock'];

                                        if ($qty <= 0) {
                                            $hasOutOfStock = true;
                                        } elseif ($qty <= $info['reorder']) {
                                            $hasLowStock = true;
                                        }
                                        $minStock = is_null($minStock) ? $qty : min($minStock, $qty);

                                        return [
                                            'id' => (string) $p->_id,
                                            'name' => $p->medication_name,
                                            'dosage' => $p->dosage,
                                            'frequency' => $p->frequency,
                                            'duration' => $p->duration,
                                            'status' => $p->status ?? 'Pending',
                                            'stock' => $qty,
                                        ];
                                    })->values();
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-3 py-3.5 text-slate-600">
                                        @if ($rec->created_at)
                                            @php $dt = Carbon::parse($rec->created_at); @endphp
                                            <span class="font-medium text-slate-800">{{ $dt->format('h:i A') }}</span>
                                            <span class="block text-xs text-slate-400">{{ $dt->isToday() ? 'Today' : $dt->format('M d, Y') }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td class="px-3 py-3.5 font-semibold text-slate-800">{{ $patientName }}</td>

                                    <td class="whitespace-nowrap px-3 py-3.5 text-slate-600">Dr. {{ $doctorName }}</td>

                                    <td class="px-3 py-3.5 text-slate-700">
                                        @foreach ($rec->prescriptions as $item)
                                            <div class="text-xs leading-relaxed">
                                                <span class="font-semibold text-slate-800">{{ $item->medication_name }}</span>
                                                @if($item->dosage)
                                                    <span class="text-slate-500">({{ $item->dosage }})</span>
                                                @endif
                                                @if($item->frequency)
                                                    <span class="text-slate-400">&bull; {{ $item->frequency }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        @if ($hasOutOfStock)
                                            <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700">
                                                Out of Stock
                                            </span>
                                        @elseif ($hasLowStock)
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                                Low Stock ({{ $minStock }} left)
                                            </span>
                                        @else
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                                In Stock
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        @if ($isPending)
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                                Pending
                                            </span>
                                        @else
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                                Dispensed
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3.5 text-right">
                                        @if ($isPending)
                                            <button
                                                type="button"
                                                data-rx-modal-trigger
                                                data-mode="dispense"
                                                data-dispense-url="{{ route('pharmacy.dispense', $rec->_id) }}"
                                                data-patient-name="{{ $patientName }}"
                                                data-doctor-name="Dr. {{ $doctorName }}"
                                                data-diagnosis="{{ $rec->diagnosis ?: 'General Consultation' }}"
                                                data-items="{{ json_encode($modalItems) }}"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-blue-700"
                                            >
                                                <i class="fa-solid fa-pills"></i>
                                                <span>Dispense</span>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                data-rx-modal-trigger
                                                data-mode="view"
                                                data-patient-name="{{ $patientName }}"
                                                data-doctor-name="Dr. {{ $doctorName }}"
                                                data-diagnosis="{{ $rec->diagnosis ?: 'General Consultation' }}"
                                                data-items="{{ json_encode($modalItems) }}"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                                            >
                                                <span>View Details</span>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-10 text-center text-slate-400">
                                        No prescriptions found matching your filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Dispense / View Details Modal -->
    <div id="rxActionModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-5 shadow-xl sm:p-6">
            <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 id="rxModalTitle" class="text-lg font-bold text-slate-800">Dispense Prescription</h3>
                    <p id="rxModalMeta" class="mt-0.5 text-xs text-slate-500"></p>
                </div>
                <button type="button" data-close-rx-modal class="text-slate-400 transition hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="rxModalForm" method="POST">
                @csrf
                <div id="rxModalItemsList" class="mb-5 max-h-80 space-y-3 overflow-y-auto pr-1"></div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:justify-end">
                    <button type="button" data-close-rx-modal class="w-full rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 sm:w-auto">
                        Close
                    </button>
                    <button id="rxModalSubmitBtn" type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 sm:w-auto">
                        <i class="fa-solid fa-check mr-1.5"></i> Complete &amp; Deduct Stock
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/script/pharmacy/prescription_pharmacy.js') }}"></script>
    <script src="{{ asset('assets/script/menu_dashboard.js') }}"></script>
</body>
</html>
