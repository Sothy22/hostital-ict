<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CarePlus - Suppliers</title>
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
                <a href="{{ route('main_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-house w-5 text-center text-base"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('prescription_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-file-prescription w-5 text-center text-base"></i>
                    <span>Prescriptions</span>
                    @if($pendingCount > 0)
                        <span class="ml-auto rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-slate-900">{{ $pendingCount }}</span>
                    @endif
                </a>
                <a href="{{ route('inventory_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-boxes-stacked w-5 text-center text-base"></i>
                    <span>Inventory / Stock</span>
                </a>
                <a href="{{ route('suppliers_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[16px] font-semibold text-white bg-white/10 transition-colors">
                    <i class="fa-solid fa-truck-medical w-5 text-center text-base"></i>
                    <span>Suppliers</span>
                </a>
                <a href="{{ route('categories_pharmacy') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[15px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
                    <i class="fa-solid fa-tags w-5 text-center text-base"></i>
                    <span>Categories</span>
                </a>
                <a href="{{ route('dispensing_history') }}" class="flex items-center gap-4 px-4 py-3 rounded-lg text-[15px] font-normal text-blue-100 hover:text-white hover:bg-white/5 transition-colors">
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

    <div class="flex-1 flex flex-col min-w-0">
        <header class="flex h-16 w-full items-center justify-between border-b border-slate-200 bg-white px-6 shrink-0">
            <form method="GET" action="{{ route('suppliers_pharmacy') }}" class="relative w-72 md:w-96">
                @if($categoryFilter !== '')
                    <input type="hidden" name="category" value="{{ $categoryFilter }}">
                @endif
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search supplier name, phone, or email..."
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
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <div class="pharmacy-page-heading flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Suppliers Management</h2>
                    <p class="text-sm text-slate-500">Manage pharmacy vendors and filter inventory by supplier.</p>
                </div>
                <button type="button" data-open-catalog-modal="addSupplierModal"
                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition-colors">
                    <i class="fa-solid fa-plus"></i>
                    <span>Add New Supplier</span>
                </button>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                <form method="GET" action="{{ route('suppliers_pharmacy') }}" class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
                    @if($search !== '')
                        <input type="hidden" name="search" value="{{ $search }}">
                    @endif
                    <p class="text-sm font-semibold text-slate-700">Total Suppliers: {{ $allSuppliers->count() }}</p>

                    <div class="flex items-center gap-2">
                        <select name="category" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 outline-none focus:border-blue-500">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected($categoryFilter === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                        @if($categoryFilter !== '' || $search !== '')
                            <a href="{{ route('suppliers_pharmacy') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-slate-500 hover:bg-slate-100">Clear</a>
                        @endif
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="pharmacy-table w-full text-left">
                        <thead class="text-xs text-slate-400 uppercase border-b border-slate-100 bg-slate-50/60">
                            <tr>
                                <th class="py-3 px-3">Supplier Name</th>
                                <th class="py-3 px-3">Category</th>
                                <th class="py-3 px-3">Phone</th>
                                <th class="py-3 px-3">Email</th>
                                {{-- <th class="py-3 px-3">Medicines</th> --}}
                                <th class="py-3 px-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($suppliers as $sup)
                                @php
                                    $count = $medCounts[strtolower(trim((string) $sup->name))] ?? 0;
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-3">
                                        <p class="font-semibold text-slate-800">{{ $sup->name }}</p>
                                        @if($sup->address)
                                            <p class="text-xs text-slate-400">{{ $sup->address }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                            {{ $sup->category }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-3 text-slate-600">{{ $sup->phone ?: '—' }}</td>
                                    <td class="py-3.5 px-3 text-slate-600">{{ $sup->email ?: '—' }}</td>
                                    {{-- <td class="py-3.5 px-3">
                                        <a href="{{ route('inventory_pharmacy', ['supplier' => $sup->name]) }}" class="text-xs font-semibold text-blue-600 hover:underline">
                                            {{ $count }} items &rarr;
                                        </a>
                                    </td> --}}
                                    <td class="py-3.5 px-3 text-right">
                                        <form action="{{ route('suppliers_pharmacy.destroy', $sup->_id) }}" method="POST" class="inline" onsubmit="return confirm('Delete supplier {{ $sup->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Delete supplier" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                                                <i class="fa-regular fa-trash-can text-xs"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-slate-400">
                                        No suppliers found. Click <strong>Add New Supplier</strong> to create one.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Supplier Modal -->
    <div id="addSupplierModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-800">Add New Supplier</h3>
                <button type="button" data-close-catalog-modal class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <form action="{{ route('suppliers_pharmacy.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Supplier Name *</label>
                    <input type="text" name="name" required placeholder="e.g. MedSupply Cambodia" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Category *</label>
                    <select name="category" required class="w-full rounded-lg border border-slate-200 px-3 py-2 bg-white outline-none focus:border-blue-500">
                        <option value="">-- Select Category --</option>
                        @forelse ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @empty
                            <option value="" disabled>No categories yet — add one in Categories</option>
                        @endforelse
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Phone</label>
                        <input type="text" name="phone" placeholder="012 345 678" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" placeholder="sales@supplier.com" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                    </div>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Address</label>
                    <input type="text" name="address" placeholder="Phnom Penh" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500">
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" data-close-catalog-modal class="rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-600 hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">Save Supplier</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/script/pharmacy/catalog_pharmacy.js') }}"></script>
</body>
</html>
