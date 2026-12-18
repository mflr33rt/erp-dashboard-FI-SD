<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ERP FI-SD') — PT Megah Abadi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col antialiased">
    {{-- Odoo-style Top Navigation Bar --}}
    <header class="bg-[#714B67] text-white shadow-sm sticky top-0 z-40">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 h-12 flex items-center justify-between gap-4">
            {{-- Left: App Switcher + Brand + Module Menus --}}
            <div class="flex items-center gap-1 sm:gap-2 min-w-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 pr-3 mr-1 border-r border-white/20 shrink-0 group">
                    {{-- Odoo 9-dot App Grid Icon --}}
                    <span class="grid grid-cols-3 gap-0.5 p-1 rounded bg-white/10 group-hover:bg-white/20 transition">
                        <span class="w-1 h-1 rounded-full bg-[#F5D06B]"></span>
                        <span class="w-1 h-1 rounded-full bg-white"></span>
                        <span class="w-1 h-1 rounded-full bg-white"></span>
                        <span class="w-1 h-1 rounded-full bg-white"></span>
                        <span class="w-1 h-1 rounded-full bg-[#F5D06B]"></span>
                        <span class="w-1 h-1 rounded-full bg-white"></span>
                        <span class="w-1 h-1 rounded-full bg-white"></span>
                        <span class="w-1 h-1 rounded-full bg-white"></span>
                        <span class="w-1 h-1 rounded-full bg-[#F5D06B]"></span>
                    </span>
                    <div class="leading-tight">
                        <div class="font-bold text-sm tracking-tight flex items-center gap-1.5">
                            <span>PT Megah Abadi</span>
                            <span class="hidden md:inline-block text-[10px] font-semibold uppercase px-1.5 py-0.5 rounded bg-[#F5D06B]/20 text-[#FDE68A] border border-[#F5D06B]/30">Gold &amp; Silver</span>
                        </div>
                    </div>
                </a>

                <nav class="flex items-center gap-0.5 sm:gap-1 overflow-x-auto text-sm font-medium">
                    <a href="{{ route('dashboard') }}"
                       class="px-3 py-1.5 rounded transition whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-white/20 text-white font-semibold' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('sales.index') }}"
                       class="px-3 py-1.5 rounded transition whitespace-nowrap {{ request()->routeIs('sales.*') ? 'bg-white/20 text-white font-semibold' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                        Sales (SD)
                    </a>
                    <a href="{{ route('deliveries.index') }}"
                       class="px-3 py-1.5 rounded transition whitespace-nowrap flex items-center gap-1.5 {{ request()->routeIs('deliveries.*') ? 'bg-white/20 text-white font-semibold' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-3.5 h-3.5 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h2v10H3V7zm4 0h1v10H7V7zm3 0h2v10h-2V7zm4 0h1v10h-1V7zm3 0h2v10h-2V7zm3 0h1v10h-1V7z"/>
                        </svg>
                        <span>Delivery / Barcode</span>
                    </a>
                    <a href="{{ route('accounting.index') }}"
                       class="px-3 py-1.5 rounded transition whitespace-nowrap {{ request()->routeIs('accounting.*') ? 'bg-white/20 text-white font-semibold' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                        Accounting (FI)
                    </a>
                </nav>
            </div>

            {{-- Right: Head Office / Cabang Switcher --}}
            <div class="flex items-center gap-3 shrink-0">
                <form method="POST" action="{{ route('branch.switch') }}" class="flex items-center gap-2">
                    @csrf
                    <label for="branch_switcher" class="hidden lg:inline-flex items-center gap-1 text-xs text-white/80">
                        <span class="w-2 h-2 rounded-full {{ $activeBranch ? 'bg-emerald-300' : 'bg-[#F5D06B]' }}"></span>
                        Unit:
                    </label>
                    <select id="branch_switcher"
                            name="branch_id"
                            onchange="this.form.submit()"
                            class="bg-[#5C3B54] hover:bg-[#513349] text-white text-xs sm:text-sm font-medium rounded-md border border-white/25 px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-[#F5D06B] cursor-pointer max-w-[200px] sm:max-w-[260px]">
                        <option value="all" {{ is_null($activeBranchId) ? 'selected' : '' }}>
                            Semua Cabang (Head Office View)
                        </option>
                        @foreach($erpBranches ?? [] as $branch)
                            <option value="{{ $branch->id }}" {{ (int) $activeBranchId === $branch->id ? 'selected' : '' }}>
                                {{ $branch->type === 'head_office' ? '★ ' : '• ' }}[{{ $branch->code }}] {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    </header>

    {{-- Sub-header / Odoo Control Panel --}}
    @hasSection('control_panel')
        <div class="bg-white border-b border-gray-200">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
                @yield('control_panel')
            </div>
        </div>
    @endif

    {{-- Flash Alerts --}}
    <div class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 pt-4">
        @if(session('success'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-start justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-start justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <div class="font-semibold mb-1">Periksa kembali input Anda:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    {{-- Main Workspace --}}
    <main class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 pb-10 flex-1">
        @yield('content')
    </main>

    {{-- Subtle Footer --}}
    <footer class="border-t border-gray-200 bg-white text-xs text-gray-500">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="font-semibold text-[#714B67]">PT Megah Abadi ERP</span> — Modul Sales &amp; Distribution (SD) &amp; Financial Accounting (FI)
            </div>
            <div>
                Scope Aktif:
                <span class="font-medium text-gray-700">
                    {{ $activeBranch ? "[{$activeBranch->code}] {$activeBranch->name}" : 'Konsolidasi Semua Cabang (Head Office)' }}
                </span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
