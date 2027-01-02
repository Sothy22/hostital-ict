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

                <form method="GET" action="{{ route('suppliers_pharmacy') }}" class="relative w-full max-w-md min-w-0">
                    @if($categoryFilter !== '')
                        <input type="hidden" name="category" value="{{ $categoryFilter }}">
                    @endif
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search supplier name, phone, or email..."
                        aria-label="Search suppliers"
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
                        <h4 class="max-w-[140px] truncate text-sm font-semibold leading-tight text-slate-800">{{ $pharmacistName }}</h4>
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
                    <h2 class="text-xl font-bold text-slate-800">Suppliers Management</h2>
                    <p class="text-sm text-slate-500">Manage pharmacy vendors and filter inventory by supplier.</p>
                </div>
                <button
                    type="button"
                    data-open-catalog-modal="addSupplierModal"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.99] sm:w-auto"
                >
                    <i class="fa-solid fa-plus"></i>
                    <span>Add New Supplier</span>
                </button>
            </div>

            <!-- Table Card -->
            <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm sm:p-5">
                <form method="GET" action="{{ route('suppliers_pharmacy') }}" class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                    @if($search !== '')
                        <input type="hidden" name="search" value="{{ $search }}">
                    @endif
                    <p class="text-sm font-semibold text-slate-700">
                        Total Suppliers: <span class="text-blue-600">{{ $allSuppliers->count() }}</span>
                    </p>

                    <div class="flex flex-wrap items-center gap-2">
                        <select name="category" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 outline-none focus:border-blue-500 sm:w-auto">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected($categoryFilter === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                        @if($categoryFilter !== '' || $search !== '')
                            <a href="{{ route('suppliers_pharmacy') }}" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-700">
                                Clear
                            </a>
                        @endif
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="pharmacy-table w-full min-w-[680px] text-left">
                        <thead class="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-400">
                            <tr>
                                <th class="px-3 py-3">Supplier Name</th>
                                <th class="px-3 py-3">Category</th>
                                <th class="px-3 py-3">Phone</th>
                                <th class="px-3 py-3">Email</th>
                                {{-- <th class="px-3 py-3">Medicines</th> --}}
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($suppliers as $sup)
                                @php
                                    $count = $medCounts[strtolower(trim((string) $sup->name))] ?? 0;
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-3 py-3.5">
                                        <p class="font-semibold text-slate-800">{{ $sup->name }}</p>
                                        @if($sup->address)
                                            <p class="text-xs text-slate-400">{{ $sup->address }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                            {{ $sup->category }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-slate-600">{{ $sup->phone ?: '—' }}</td>
                                    <td class="px-3 py-3.5 text-slate-600">{{ $sup->email ?: '—' }}</td>
                                    {{-- <td class="whitespace-nowrap px-3 py-3.5">
                                        <a href="{{ route('inventory_pharmacy', ['supplier' => $sup->name]) }}" class="text-xs font-semibold text-blue-600 hover:underline">
                                            {{ $count }} items &rarr;
                                        </a>
                                    </td> --}}
                                    <td class="whitespace-nowrap px-3 py-3.5 text-right">
                                        <form action="{{ route('suppliers_pharmacy.destroy', $sup->_id) }}" method="POST" class="inline" onsubmit="return confirm('Delete supplier {{ $sup->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Delete supplier" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600">
                                                <i class="fa-regular fa-trash-can text-xs"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-10 text-center text-slate-400">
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
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-5 shadow-xl sm:p-6">
            <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-lg font-bold text-slate-800">Add New Supplier</h3>
                <button type="button" data-close-catalog-modal class="text-slate-400 transition hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <form action="{{ route('suppliers_pharmacy.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Supplier Name *</label>
                    <input type="text" name="name" required placeholder="e.g. MedSupply Cambodia" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                </div>
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Category *</label>
                    <select name="category" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                        <option value="">-- Select Category --</option>
                        @forelse ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @empty
                            <option value="" disabled>No categories yet — add one in Categories</option>
                        @endforelse
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Phone</label>
                        <input type="text" name="phone" placeholder="012 345 678" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Email</label>
                        <input type="email" name="email" placeholder="sales@supplier.com" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Address</label>
                    <input type="text" name="address" placeholder="Phnom Penh" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:justify-end">
                    <button type="button" data-close-catalog-modal class="w-full rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-600 transition hover:bg-slate-50 sm:w-auto">Cancel</button>
                    <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white transition hover:bg-blue-700 sm:w-auto">Save Supplier</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/script/pharmacy/catalog_pharmacy.js') }}"></script>
   <script src="{{ asset('assets/script/menu_dashboard.js') }}"></script>
</body>
</html>
