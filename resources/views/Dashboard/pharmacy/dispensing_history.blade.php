<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CarePlus - Dispensing History</title>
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
                <a href="{{ route('main_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[15px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-house w-5 text-center text-base"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('prescription_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[15px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-file-prescription w-5 text-center text-base"></i>
                    <span>Prescriptions</span>
                    @if($pendingCount > 0)
                        <span class="ml-auto rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-slate-900">{{ $pendingCount }}</span>
                    @endif
                </a>
                <a href="{{ route('inventory_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[15px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-boxes-stacked w-5 text-center text-base"></i>
                    <span>Inventory / Stock</span>
                </a>
                <a href="{{ route('suppliers_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[15px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-truck-medical w-5 text-center text-base"></i>
                    <span>Suppliers</span>
                </a>
                <a href="{{ route('categories_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[15px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-tags w-5 text-center text-base"></i>
                    <span>Categories</span>
                </a>
                <a href="{{ route('dispensing_history') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[15px] font-semibold text-white bg-white/10 transition-colors">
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

    <!-- Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="flex h-16 w-full items-center justify-between border-b border-slate-200 bg-white px-6 shrink-0">
            <form method="GET" action="{{ route('dispensing_history') }}" class="relative w-72 md:w-96">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search patient name, Rx ID, or medicine..."
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/60 py-2 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 outline-none focus:border-blue-500 focus:bg-white focus:ring-1 focus:ring-blue-500" />
            </form>

            <div class="flex items-center gap-3 pl-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-600 font-semibold text-white text-[15px]">
                    {{ strtoupper(substr($pharmacistName, 0, 1)) }}
                </div>
                <div class="hidden sm:block text-left">
                    <h4 class="text-sm font-semibold text-slate-800 leading-tight">{{ $pharmacistName }}</h4>
                    <span class="text-[11px] text-slate-400 font-medium">Pharmacist</span>
                </div>
            </div>
        </header>

        <main class="flex-1 p-6 overflow-y-auto space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Dispensing History</h2>
                    <p class="text-sm text-slate-500">Chronological list of all medications dispensed to patients.</p>
                </div>
                @if($search !== '')
                    <a href="{{ route('dispensing_history') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:underline">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                        <span>Clear search</span>
                    </a>
                @endif
            </div>

            <!-- List Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs text-slate-400 uppercase border-b border-slate-100 bg-slate-50/60">
                            <tr>
                                <th class="py-3 px-4">Dispense Date & Time</th>
                                <th class="py-3 px-4">Prescription ID</th>
                                <th class="py-3 px-4">Patient</th>
                                <th class="py-3 px-4">Prescribed By</th>
                                <th class="py-3 px-4">Dispensed Medications</th>
                                <th class="py-3 px-4 text-center">Total Cost</th>
                                <th class="py-3 px-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($history as $rec)
                                @php
                                    $dispensedP = $rec->prescriptions->where('status', 'Dispensed');
                                    $firstDispensedAt = $dispensedP->first()?->dispensed_at ?? $rec->updated_at;
                                @endphp
                                <tr class="hover:bg-slate-50/60">
                                    <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                        {{ $firstDispensedAt ? \Carbon\Carbon::parse($firstDispensedAt)->format('M d, Y • H:i') : '—' }}
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-800">
                                        #{{ substr($rec->id, -8) }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-semibold text-slate-800">{{ $rec->patient->full_name ?? 'Unknown' }}</p>
                                        @if(!empty($rec->patient->gender) || !empty($rec->patient->phone))
                                            <p class="text-xs text-slate-400">
                                                {{ $rec->patient->gender ?? '' }}
                                                @if(!empty($rec->patient->phone))
                                                    • {{ $rec->patient->phone }}
                                                @endif
                                            </p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600">
                                        @php
                                            $docName = $rec->staff->name
                                                ?? trim(($rec->staff->first_name ?? '') . ' ' . ($rec->staff->last_name ?? ''));
                                        @endphp
                                        {{ $docName !== '' ? 'Dr. ' . $docName : 'Dr. Staff' }}
                                    </td>
                                    <td class="py-3.5 px-4 space-y-1">
                                        @foreach ($dispensedP as $p)
                                            <div class="text-xs text-slate-700">
                                                <span class="text-slate-800 font-semibold">{{ $p->medication_name ?? '—' }}</span>
                                                @if(!empty($p->dosage) || !empty($p->frequency))
                                                    <span class="block text-[11px] text-slate-400">
                                                        {{ $p->dosage ?? '' }}{{ !empty($p->frequency) ? ' • ' . $p->frequency : '' }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-semibold text-slate-800">
                                        {{ $dispensedP->sum(fn($p) => (int) ($p->dispensed_qty ?? 0)) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Dispensed
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-slate-400">
                                        <i class="fa-solid fa-clock-rotate-left text-2xl mb-2 text-slate-300 block"></i>
                                        No dispensing history found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
