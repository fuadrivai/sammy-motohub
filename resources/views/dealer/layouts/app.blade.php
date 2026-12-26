@php($currentUser = auth()->user())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sammy MotoHub')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900">
    <div id="app-shell" class="min-h-screen lg:grid lg:grid-cols-[264px_1fr]">
        <button id="sidebar-backdrop" type="button" class="fixed inset-0 z-40 hidden bg-slate-950/40 lg:hidden" aria-label="Tutup menu"></button>
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full bg-white shadow-sm transition-all duration-300 lg:z-30 lg:translate-x-0">
            <div class="flex h-20 items-center justify-between border-b border-slate-100 px-4 lg:px-6">
                <a class="flex items-center gap-3 overflow-hidden" href="{{ route($currentUser->landingRouteName()) }}">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-orange-500 text-lg font-bold text-white">S</span>
                    <span class="sidebar-brand-text">
                        <span class="block text-lg font-bold leading-tight">Sammy</span>
                        <span class="block text-xs font-semibold uppercase tracking-[0.2em] text-orange-500">MotoHub</span>
                    </span>
                </a>
                <button id="sidebar-close" type="button" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Tutup menu">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
                <button id="sidebar-collapse" type="button" class="hidden h-9 w-9 shrink-0 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 lg:grid" aria-label="Persempit sidebar" aria-expanded="true">
                    <svg id="sidebar-collapse-icon" class="h-5 w-5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m15 18-6-6 6-6"/></svg>
                </button>
            </div>

            <nav class="px-4 py-6">
                <p class="px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">Menu Utama</p>
                <div class="mt-3 space-y-1">
                    @if ($currentUser->hasPermission('dashboard.view'))
                    <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif class="{{ request()->routeIs('dashboard') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                        Dashboard
                    </a>
                    @endif
                    @if ($currentUser->hasPermission('branches.manage') || $currentUser->hasPermission('locations.manage'))
                    <details class="group" @if(request()->routeIs('branches.*', 'locations.*')) open @endif>
                        <summary class="{{ request()->routeIs('branches.*', 'locations.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex cursor-pointer list-none items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium [&::-webkit-details-marker]:hidden">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 21V8l9-5 9 5v13"/><path d="M7 21v-8h10v8"/></svg>
                            <span class="grow">Cabang & Lokasi</span>
                            <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div class="mt-1 space-y-1 border-l border-slate-200 ml-[19px] pl-3">
                            @if ($currentUser->hasPermission('branches.manage'))
                            <a href="{{ route('branches.index') }}" @if(request()->routeIs('branches.*')) aria-current="page" @endif class="{{ request()->routeIs('branches.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 21V8l9-5 9 5v13"/><path d="M7 21v-8h10v8"/></svg>
                                Cabang
                            </a>
                            @endif
                            @if ($currentUser->hasPermission('locations.manage'))
                            <a href="{{ route('locations.index') }}" @if(request()->routeIs('locations.*')) aria-current="page" @endif class="{{ request()->routeIs('locations.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                Lokasi / Warehouse
                            </a>
                            @endif
                        </div>
                    </details>
                    @endif
                    @if ($currentUser->hasPermission('motorcycle-masters.view'))
                    <a href="{{ route('motorcycle-masters.index') }}" @if(request()->routeIs('motorcycle-masters.index')) aria-current="page" @endif class="{{ request()->routeIs('motorcycle-masters.index') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 4h16v16H4z"/><path d="M8 8h8v8H8z"/></svg>
                        Master Kendaraan
                    </a>
                    @endif
                    @if ($currentUser->hasPermission('inventory.manage'))
                    <a href="{{ route('motorcycles.index') }}" @if(request()->routeIs('motorcycles.*')) aria-current="page" @endif class="{{ request()->routeIs('motorcycles.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="5" cy="17" r="3"/><circle cx="19" cy="17" r="3"/><path d="M8 17h8l-4-6H8l3-4h4l3 4"/><path d="m8 17 3-6"/></svg>
                        Inventori Motor
                    </a>
                    @endif
                    @if ($currentUser->hasPermission('purchasing.manage'))
                    <a href="{{ route('purchasing.index') }}" @if(request()->routeIs('purchasing.*')) aria-current="page" @endif class="{{ request()->routeIs('purchasing.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 3h18v18H3z"/><path d="M7 8h10M7 12h10M7 16h6"/></svg>
                        Purchasing
                    </a>
                    @endif
                    @if ($currentUser->hasPermission('sales.leads.view'))
                    <a href="{{ route('sales-leads.index') }}" @if(request()->routeIs('sales-leads.*')) aria-current="page" @endif class="{{ request()->routeIs('sales-leads.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="9" cy="8" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M17 8h4M19 6v4"/></svg>
                        Leads Sales
                    </a>
                    @endif
                    @if ($currentUser->hasPermission('sales.orders.view'))
                    <a href="{{ route('sales.index') }}" @if(request()->routeIs('sales.*')) aria-current="page" @endif class="{{ request()->routeIs('sales.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 3h18v18H3z"/><path d="M7 8h10M7 12h6M7 16h8"/></svg>
                        Penjualan
                    </a>
                    @endif
                    @if ($currentUser->hasPermission('users.manage') || $currentUser->isSuperAdmin())
                        <details class="group" @if(request()->routeIs('users.*', 'roles.*')) open @endif>
                            <summary class="{{ request()->routeIs('users.*', 'roles.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex cursor-pointer list-none items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium [&::-webkit-details-marker]:hidden">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="9" cy="8" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M17 11h4M19 9v4"/></svg>
                                <span class="grow">User & Role</span>
                                <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <div class="mt-1 space-y-1 border-l border-slate-200 ml-[19px] pl-3">
                                @if ($currentUser->hasPermission('users.manage'))
                                    <a href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif class="{{ request()->routeIs('users.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="9" cy="8" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M17 11h4M19 9v4"/></svg>
                                        Manajemen User
                                    </a>
                                @endif
                                @if ($currentUser->isSuperAdmin())
                                    <a href="{{ route('roles.index') }}" @if(request()->routeIs('roles.*')) aria-current="page" @endif class="{{ request()->routeIs('roles.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.6 2.8-.2-.1a1.7 1.7 0 0 0-1.8.1l-.2.1h-3.2l-.1-.2a1.7 1.7 0 0 0-1.6-1l-.3.1-2.8-1.6.1-.3a1.7 1.7 0 0 0-.8-1.6l-.2-.1v-3.2l.2-.1a1.7 1.7 0 0 0 .8-1.7l-.1-.2 1.6-2.8.3.1a1.7 1.7 0 0 0 1.6-.8l.1-.2h3.2l.1.2a1.7 1.7 0 0 0 1.7.8l.2-.1 2.8 1.6-.1.2a1.7 1.7 0 0 0 .1 1.8l.1.2v3.2z"/></svg>
                                        Role & Permission
                                    </a>
                                @endif
                            </div>
                        </details>
                    @endif
                    @if ($currentUser->hasPermission('sales.team.view') || $currentUser->hasPermission('sales.ranking.view') || $currentUser->hasPermission('sales.performance.view'))
                        <details class="group" @if(request()->routeIs('sales-team.*', 'sales-ranking.*', 'sales-performance.*')) open @endif>
                            <summary class="{{ request()->routeIs('sales-team.*', 'sales-ranking.*', 'sales-performance.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex cursor-pointer list-none items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium [&::-webkit-details-marker]:hidden">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="9" cy="8" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M17 11h4M19 9v4"/></svg>
                                <span class="grow">Manajemen Sales</span>
                                <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <div class="mt-1 space-y-1 border-l border-slate-200 ml-[19px] pl-3">
                                @if ($currentUser->hasPermission('sales.team.view'))
                                <a href="{{ route('sales-team.index') }}" @if(request()->routeIs('sales-team.*')) aria-current="page" @endif class="{{ request()->routeIs('sales-team.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="9" cy="8" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M17 11h4M19 9v4"/></svg>
                                    Tim Sales
                                </a>
                                @endif
                                @if ($currentUser->hasPermission('sales.ranking.view'))
                                <a href="{{ route('sales-ranking.index') }}" @if(request()->routeIs('sales-ranking.*')) aria-current="page" @endif class="{{ request()->routeIs('sales-ranking.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 20h18M6 17v-6M12 17V4M18 17v-9"/></svg>
                                    Peringkat Sales
                                </a>
                                @endif
                                @if ($currentUser->hasPermission('sales.performance.view'))
                                <a href="{{ route('sales-performance.index') }}" @if(request()->routeIs('sales-performance.*')) aria-current="page" @endif class="{{ request()->routeIs('sales-performance.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 6-7"/></svg>
                                    Target & Komisi
                                </a>
                                @endif
                            </div>
                        </details>
                    @endif
                    @if ($currentUser->hasPermission('inventory.manage') || $currentUser->hasPermission('stock-transfers.manage'))
                    <details class="group" @if(request()->routeIs('motorcycle-stock-summary', 'motorcycle-fifo', 'stock-transfers.*')) open @endif>
                        <summary class="{{ request()->routeIs('motorcycle-stock-summary', 'motorcycle-fifo', 'stock-transfers.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex cursor-pointer list-none items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium [&::-webkit-details-marker]:hidden">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 3h18v18H3z"/><path d="M7 15h3v3H7zM14 11h3v7h-3z"/></svg>
                            <span class="grow">Manajemen Stok</span>
                            <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div class="mt-1 space-y-1 border-l border-slate-200 ml-[19px] pl-3">
                            @if ($currentUser->hasPermission('inventory.manage'))
                            <a href="{{ route('motorcycle-stock-summary') }}" @if(request()->routeIs('motorcycle-stock-summary')) aria-current="page" @endif class="{{ request()->routeIs('motorcycle-stock-summary') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 3h18v18H3z"/><path d="M7 15h3v3H7zM14 11h3v7h-3z"/></svg>
                                Ringkasan Stok
                            </a>
                            <a href="{{ route('motorcycle-fifo') }}" @if(request()->routeIs('motorcycle-fifo')) aria-current="page" @endif class="{{ request()->routeIs('motorcycle-fifo') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 5h16M4 12h12M4 19h8"/><path d="m17 16 3 3-3 3"/></svg>
                                FIFO / Usia Stok
                            </a>
                            @endif
                            @if ($currentUser->hasPermission('stock-transfers.manage'))
                            <a href="{{ route('stock-transfers.index') }}" @if(request()->routeIs('stock-transfers.*')) aria-current="page" @endif class="{{ request()->routeIs('stock-transfers.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-slate-50' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M7 7h11l-3-3M17 17H6l3 3"/></svg>
                                Transfer Stok
                            </a>
                            @endif
                        </div>
                    </details>
                    @endif
                </div>
            </nav>
        </aside>

        <div class="lg:col-start-2">
            <header class="sticky top-0 z-20 flex h-20 items-center justify-between border-b border-slate-100 bg-white px-4 sm:px-8">
                <div class="flex items-center gap-3">
                    <button id="sidebar-open" type="button" class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 lg:hidden" aria-label="Buka menu" aria-expanded="false">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <p class="text-xs text-slate-400">Selamat datang kembali,</p>
                        <p class="font-semibold">{{ auth()->user()->name ?? 'Administrator' }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <button class="grid h-10 w-10 place-items-center rounded-full border border-slate-200 text-slate-500" aria-label="Notifikasi">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50" type="submit">Keluar</button>
                    </form>
                </div>
            </header>

            <main class="p-4 sm:p-8">
                @if (session('success'))
                    <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
