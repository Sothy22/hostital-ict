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
<body class="bg-slate-100 text-slate-800 flex min-h-screen">
    @php
      use Illuminate\Support\Carbon;

      $pharmacist = auth('web')->user();
      $pharmacistName = trim(($pharmacist->name ?? '') !== ''
        ? $pharmacist->name
        : trim(($pharmacist->first_name ?? '') . ' ' . ($pharmacist->last_name ?? ''))
      ) ?: 'Pharmacist';
    @endphp

    <!-- Clean Aside Sidebar -->
    <aside class="w-64 bg-[#0B63B8] text-white flex flex-col justify-between shrink-0 select-none">
        <div>
            <div class="px-6 pt-7 pb-6 flex items-center gap-3.5">
                <i class="fa-solid fa-heart-pulse text-3xl text-white"></i>
                <div>
                    <h1 class="font-bold text-[22px] leading-none tracking-tight text-white">CarePlus</h1>
                    <p class="text-[13px] font-medium text-blue-100 mt-1">Pharmacy Panel</p>
                </div>
            </div>

            <nav class="mt-2 px-3 space-y-1.5">
                <a href="{{ route('main_pharmacy') }}"
                   class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-house w-5 text-center text-base"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('prescription_pharmacy') }}"
                   class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-semibold text-white bg-white/10 transition-colors">
                    <i class="fa-solid fa-file-prescription w-5 text-center text-base"></i>
                    <span>Prescriptions</span>
                    @if($pendingCount > 0)
                        <span class="ml-auto rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-slate-900">
                            {{ $pendingCount }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('inventory_pharmacy') }}"
                   class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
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

        <div class="p-4 border-t border-white/10 text-sm">
            <div class="flex items-center gap-3 px-2 mb-3">
                <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center font-bold text-xs text-white">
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

    <!-- Right Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header -->
        <header class="flex h-16 w-full items-center justify-between border-b border-slate-200 bg-white px-6 shrink-0">
            <form method="GET" action="{{ route('prescription_pharmacy') }}" class="relative w-72 md:w-96">
                <input type="hidden" name="status" value="{{ $statusFilter }}" />
                @if($dateFilter !== '')
                    <input type="hidden" name="date" value="{{ $dateFilter }}" />
                @endif
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search by patient name, prescription ID, or doctor..."
                    class="w-full rounded-lg border border-slate-200 bg-slate-50/60 py-2 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 outline-none focus:border-blue-500 focus:bg-white focus:ring-1 focus:ring-blue-500"
                />
            </form>

            <div class="flex items-center gap-2.5">
                <button type="button" aria-label="Settings" class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50">
                    <i class="fa-solid fa-gear text-[15px]"></i>
                </button>

                <button type="button" aria-label="Notifications" class="relative flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50">
                    <i class="fa-solid fa-bell text-[15px]"></i>
                    @if($pendingCount > 0)
                        <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-red-500 border border-white"></span>
                    @endif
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

        <!-- Main Content -->
        <main class="flex-1 p-6 overflow-y-auto space-y-6">
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Page Title & Date Badge -->
            <div class="pharmacy-page-heading flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Prescriptions Queue</h2>
                    <p class="text-sm text-slate-500">Review doctor prescriptions, verify stock availability, and dispense medications</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600">
                    <i class="fa-regular fa-calendar text-blue-600"></i>
                    {{ now()->format('l, M d, Y') }}
                </span>
            </div>

            <!-- Row 1: 3 Summary KPI Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs text-slate-500 font-medium">All Prescriptions</p>
                        <p class="text-2xl font-bold text-slate-800 mt-1">{{ $allCount }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Total prescriptions received</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center text-lg">
                        <i class="fa-regular fa-clipboard"></i>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Pending Dispensing</p>
                        <p class="text-2xl font-bold text-amber-600 mt-1">{{ $pendingCount }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Awaiting dispensing</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs text-slate-500 font-medium">Dispensed Today</p>
                        <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $dispensedTodayCount }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Completed</p>
                    </div>
                    <div class="w-11 h-11 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                        <i class="fa-regular fa-circle-check"></i>
                    </div>
                </div>
            </div>

            <!-- Row 2: Filter Tabs & Prescriptions Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                <!-- Filter Tabs & Date Picker -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-4 mb-4">
                    <div class="flex items-center gap-6 text-sm">
                        <a href="{{ route('prescription_pharmacy', array_filter(['status' => 'all', 'search' => $search, 'date' => $dateFilter])) }}"
                           class="pb-2 -mb-[17px] border-b-2 transition-colors {{ $statusFilter === 'all' ? 'border-blue-600 font-bold text-blue-600' : 'border-transparent font-medium text-slate-500 hover:text-slate-800' }}">
                            All ({{ $allCount }})
                        </a>

                        <a href="{{ route('prescription_pharmacy', array_filter(['status' => 'pending', 'search' => $search, 'date' => $dateFilter])) }}"
                           class="pb-2 -mb-[17px] border-b-2 transition-colors {{ $statusFilter === 'pending' ? 'border-blue-600 font-bold text-blue-600' : 'border-transparent font-medium text-slate-500 hover:text-slate-800' }}">
                            Pending ({{ $pendingCount }})
                        </a>

                        <a href="{{ route('prescription_pharmacy', array_filter(['status' => 'dispensed', 'search' => $search, 'date' => $dateFilter])) }}"
                           class="pb-2 -mb-[17px] border-b-2 transition-colors {{ $statusFilter === 'dispensed' ? 'border-blue-600 font-bold text-blue-600' : 'border-transparent font-medium text-slate-500 hover:text-slate-800' }}">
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
                            class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 outline-none focus:border-blue-500"
                        />
                        @if($dateFilter !== '')
                            <a href="{{ route('prescription_pharmacy', ['status' => $statusFilter, 'search' => $search]) }}"
                               class="text-xs text-slate-400 hover:text-slate-600">
                                Clear
                            </a>
                        @endif
                    </form>
                </div>

                <!-- Prescriptions Table -->
                <div class="overflow-x-auto">
                    <table class="pharmacy-table w-full text-left">
                        <thead class="text-xs text-slate-400 uppercase border-b border-slate-100 bg-slate-50/60">
                            <tr>
                                <th class="py-3 px-3">Time &amp; Date</th>
                                <th class="py-3 px-3">Patient Name</th>
                                <th class="py-3 px-3">Prescribed By</th>
                                <th class="py-3 px-3">Medications &amp; Dosage</th>
                                <th class="py-3 px-3">Stock Check</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($records as $rec)
                                @php
                                    $patientName = $rec->patient?->full_name ?: $rec->patient?->user?->name ?: 'Patient';
                                    $doctorName = $rec->staff?->name ?: 'Doctor';
                                    $isPending = $rec->prescriptions->contains(fn ($p) => ($p->status ?? '') !== 'Dispensed');

                                    // Check stock across all prescribed items in this record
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
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-3 text-slate-600 whitespace-nowrap">
                                        @if ($rec->created_at)
                                            @php $dt = Carbon::parse($rec->created_at); @endphp
                                            <span class="font-medium text-slate-800">{{ $dt->format('h:i A') }}</span>
                                            <span class="text-xs text-slate-400 block">{{ $dt->isToday() ? 'Today' : $dt->format('M d, Y') }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-3 font-semibold text-slate-800">{{ $patientName }}</td>

                                    <td class="py-3.5 px-3 text-slate-600">Dr. {{ $doctorName }}</td>

                                    <td class="py-3.5 px-3 text-slate-700">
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

                                    <td class="py-3.5 px-3">
                                        @if ($hasOutOfStock)
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">
                                                Out of Stock
                                            </span>
                                        @elseif ($hasLowStock)
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                                                Low Stock ({{ $minStock }} left)
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                                In Stock
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-3">
                                        @if ($isPending)
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                                                Pending
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                                Dispensed
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-3 text-right whitespace-nowrap">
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
                                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded-lg hover:bg-blue-700 transition-colors"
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
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-slate-200 bg-white text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-50 transition-colors"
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
        <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <div>
                    <h3 id="rxModalTitle" class="text-lg font-bold text-slate-800">Dispense Prescription</h3>
                    <p id="rxModalMeta" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" data-close-rx-modal class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="rxModalForm" method="POST">
                @csrf
                <div id="rxModalItemsList" class="space-y-3 max-h-80 overflow-y-auto pr-1 mb-5"></div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" data-close-rx-modal class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                        Close
                    </button>
                    <button id="rxModalSubmitBtn" type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        <i class="fa-solid fa-check mr-1.5"></i> Complete &amp; Deduct Stock
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/script/pharmacy/prescription_pharmacy.js') }}"></script>
</body>
</html>
