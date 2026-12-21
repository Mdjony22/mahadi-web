<!DOCTYPE html>
<html lang="en" x-data="{ darkMode: localStorage.getItem('darkMode') === 'true', sidebarOpen: false }" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $adminAuthUser = Auth::guard('admin')->user() ?? Auth::user();
        $adminFavicon = \App\Models\Setting::get('favicon') ?: \App\Models\Setting::get('site_favicon');
        $adminSiteName = \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform');
    @endphp
    <title>@yield('title', 'Admin Panel') - {{ $adminSiteName }} Enterprise Dashboard</title>
    @if(!empty($adminFavicon))
        <link rel="icon" type="image/x-icon" href="{{ asset($adminFavicon) }}">
        <link rel="shortcut icon" href="{{ asset($adminFavicon) }}">
    @endif
    <!-- Font Awesome 6.5.2 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: { 50: '#fffbe6', 100: '#fff3b3', 400: '#ffd700', 500: '#e6c200', 600: '#ccad00', 900: '#1a1700' },
                        darkbg: '#0f172a',
                        darkcard: '#1e293b',
                        darkborder: '#334155'
                    }
                }
            }
        }
    </script>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        [x-cloak] { display: none !important; }
        .swal2-popup.swal2-dark-popup {
            background: #1e293b !important;
            color: #fff !important;
            border: 2px solid #ffd700 !important;
            border-radius: 16px !important;
        }
        .swal2-title { color: #ffd700 !important; }
    </style>
</head>
<body class="bg-gray-100 dark:bg-slate-900 text-gray-800 dark:text-slate-100 font-sans antialiased min-h-screen transition-colors duration-200">

    <div class="flex h-screen overflow-hidden">

        <!-- Mobile Sidebar Overlay -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden"></div>

        <!-- Sidebar -->
        <aside class="fixed lg:static inset-y-0 left-0 z-50 w-64 bg-slate-900 text-white flex flex-col transform lg:transform-none transition-transform duration-300 ease-in-out border-r border-slate-800"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">

            <!-- Sidebar Header -->
            <div class="h-16 flex items-center justify-between px-6 bg-slate-950 border-b border-slate-800">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                    @php 
                        $adminLogo = \App\Models\Setting::get('admin_logo') ?: \App\Models\Setting::get('site_logo');
                    @endphp
                    @if(!empty($adminLogo))
                        <img src="{{ asset(ltrim($adminLogo, '/')) }}" alt="Logo" class="max-h-9 max-w-[140px] object-contain">
                    @else
                        <img src="{{ asset('images/logo.png') }}" alt="Logo" class="max-h-9 max-w-[140px] object-contain">
                    @endif
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden text-gray-400 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Navigation Links -->
            @php
                $adminAuthUser = Auth::guard('admin')->user() ?? Auth::user();
            @endphp
            <nav class="flex-1 overflow-y-auto px-4 py-4 space-y-1">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    Dashboard
                </a>

                @if($adminAuthUser && ($adminAuthUser->hasPermission('manage_categories') || $adminAuthUser->hasPermission('manage_providers') || $adminAuthUser->hasPermission('manage_games') || $adminAuthUser->hasPermission('manage_media') || $adminAuthUser->hasPermission('manage_promotions') || $adminAuthUser->hasPermission('manage_vouchers')))
                    <div class="pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-500 px-3">Content Management</div>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_categories'))
                <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.categories.*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    Categories
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_providers'))
                <a href="{{ route('admin.providers.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.providers.*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    Providers
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_games'))
                <a href="{{ route('admin.games.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.games.*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Games Suite
                </a>

                <a href="{{ route('admin.9wicket.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.9wicket*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-trophy w-5 text-center text-amber-400"></i>
                    <span>9Wicket Sports</span>
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_media'))
                <a href="{{ route('admin.media.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.media.*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Media Manager
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_promotions'))
                <a href="{{ route('admin.sliders') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.sliders*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
                    Sliders & Banners
                </a>

                <a href="{{ route('admin.announcements.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.announcements*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-bullhorn w-5 text-center text-amber-400"></i>
                    <span>Notice / Ticker Bar</span>
                </a>

                <a href="{{ route('admin.notifications.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.notifications*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-bell w-5 text-center text-amber-400"></i>
                    <span>Push Notice & Popups</span>
                </a>

                <a href="{{ route('admin.promotions.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.promotions*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                    Promotions
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_vouchers'))
                <a href="{{ route('admin.vouchers.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.vouchers*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-ticket w-5 text-center"></i>
                    <span>Promo Vouchers</span>
                </a>
                @endif

                @if($adminAuthUser && ($adminAuthUser->hasPermission('manage_promotions') || $adminAuthUser->hasPermission('manage_vouchers') || $adminAuthUser->isSuperAdmin()))
                <a href="{{ route('admin.free-spin.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.free-spin*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-dharmachakra w-5 text-center text-amber-400"></i>
                    <span>Daily Free Spin</span>
                </a>

                <a href="{{ route('admin.vip-cashback.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.vip-cashback*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-crown w-5 text-center text-amber-400"></i>
                    <span>VIP Cashback</span>
                </a>
                @endif

                @if($adminAuthUser && ($adminAuthUser->hasPermission('manage_users') || $adminAuthUser->hasPermission('manage_agents') || $adminAuthUser->hasPermission('manage_deposits') || $adminAuthUser->hasPermission('manage_withdrawals')))
                    <div class="pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-500 px-3">Finance & Users</div>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_users'))
                <a href="{{ route('admin.users') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.users*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    Users & KYC
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_agents'))
                <a href="{{ route('admin.agents') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.agents*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    Agent Management
                </a>

                <!-- Agent Deposits Suite -->
                @php
                    $pendingAgentDepositsCount = \App\Models\AgentDeposit::where('status', 'pending')->count();
                @endphp
                <a href="{{ route('admin.agent-deposits') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.agent-deposits*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <span>Agent Deposits</span>
                    </div>
                    @if($pendingAgentDepositsCount > 0)
                        <span class="px-2 py-0.5 text-[10px] font-black rounded-full bg-amber-500 text-slate-950">{{ $pendingAgentDepositsCount }}</span>
                    @endif
                </a>

                <!-- Agent Payment Methods -->
                <a href="{{ route('admin.agent-payment-methods.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.agent-payment-methods*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Agent Methods</span>
                </a>

                <!-- Agent Top-Up History -->
                <a href="{{ route('admin.agent-topups') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.agent-topups*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-clock-rotate-left w-5 text-center text-amber-400"></i>
                    <span>Agent Top-Up History</span>
                </a>

                <!-- Agent Financial History -->
                <a href="{{ route('admin.agents.financial-history') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.agents.financial-history*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-chart-line w-5 text-center text-amber-400"></i>
                    <span>Agent Financial Ledger</span>
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_deposits'))
                @php
                    $pendingDepositsCount = \App\Models\DepositRequest::where('status', 'pending')->count();
                @endphp
                <a href="{{ route('admin.deposits') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.deposits*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Deposits</span>
                    </div>
                    @if($pendingDepositsCount > 0)
                        <span class="px-2 py-0.5 text-[10px] font-black rounded-full {{ request()->routeIs('admin.deposits*') ? 'bg-slate-950 text-amber-400' : 'bg-amber-500 text-slate-950' }}">{{ $pendingDepositsCount }}</span>
                    @endif
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_withdrawals'))
                @php
                    $pendingWithdrawalsCount = \App\Models\WithdrawalRequest::where('status', 'pending')->count();
                @endphp
                <a href="{{ route('admin.withdrawals') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.withdrawals') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Withdrawals</span>
                    </div>
                    @if($pendingWithdrawalsCount > 0)
                        <span class="px-2 py-0.5 text-[10px] font-black rounded-full {{ request()->routeIs('admin.withdrawals') ? 'bg-slate-950 text-amber-400' : 'bg-amber-500 text-slate-950' }}">{{ $pendingWithdrawalsCount }}</span>
                    @endif
                </a>

                <a href="{{ route('admin.withdrawals.reports') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.withdrawals.reports') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-chart-pie w-5 text-center text-amber-400"></i>
                    <span>Withdrawal Reports</span>
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_settings'))
                <a href="{{ route('admin.payment-gateway') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.payment-gateway*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-building-columns w-5 text-center text-amber-400"></i>
                    <span>Payment Gateway</span>
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_users'))
                <a href="{{ route('admin.referrals') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.referrals*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-users-rays w-5 text-center text-amber-400"></i>
                    <span>Referral System</span>
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_agents'))
                <a href="{{ route('admin.player-agent-requests') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.player-agent-requests*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    Player-Agent Requests
                </a>
                @endif

                @if($adminAuthUser && ($adminAuthUser->hasPermission('manage_security') || $adminAuthUser->hasPermission('manage_logs') || $adminAuthUser->hasPermission('manage_roles') || $adminAuthUser->hasPermission('manage_staff') || $adminAuthUser->hasPermission('manage_settings')))
                    <div class="pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-500 px-3">Security & Anti-Abuse</div>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_security'))
                <a href="{{ route('admin.security.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.security*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    Agent Security & Risk
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_logs'))
                <a href="{{ route('admin.activity-logs') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.activity-logs*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Activity Logs
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_roles'))
                <a href="{{ route('admin.roles.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.roles.*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    RBAC Roles
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_staff'))
                <a href="{{ route('admin.staff.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.staff.*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-user-shield w-5 text-center text-amber-400"></i>
                    <span>Staff Management</span>
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_logs'))
                <a href="{{ route('admin.logs.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.logs.*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    System Audit Trail
                </a>
                @endif

                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_settings'))
                <a href="{{ route('admin.settings') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.settings*') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Site Settings
                </a>
                @endif
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-4 bg-slate-950 border-t border-slate-800 text-xs text-gray-400 flex items-center justify-between">
                <div>
                    <div class="font-semibold text-white">{{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} v2.5 Pro</div>
                    <div>Laravel 12 • PHP 8.3</div>
                </div>
                <a href="{{ route('home') }}" target="_blank" class="px-2 py-1 bg-amber-400/20 text-amber-400 hover:bg-amber-400 hover:text-black rounded transition font-bold">Front</a>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <div class="flex-1 flex flex-col overflow-hidden">

            <!-- Sticky Top Header Navigation -->
            <header class="h-16 bg-white dark:bg-slate-800 border-b border-gray-200 dark:border-slate-700 flex items-center justify-between px-3 sm:px-4 lg:px-8 z-30 transition-colors">
                <div class="flex items-center gap-2 sm:gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden text-gray-500 hover:text-gray-700 dark:text-gray-300 p-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>

                    <!-- Breadcrumbs -->
                    <nav class="hidden sm:flex items-center text-sm font-medium text-gray-500 dark:text-slate-400 space-x-2">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-amber-500">Admin</a>
                        <span>/</span>
                        <span class="text-gray-900 dark:text-white font-semibold">@yield('title', 'Dashboard')</span>
                    </nav>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Global Quick Search -->
                    <div class="relative hidden md:block">
                        <input type="text" placeholder="Search users, games, orders..." class="w-64 bg-gray-100 dark:bg-slate-700 text-xs text-gray-900 dark:text-white pl-9 pr-4 py-2 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>

                    <!-- Dark Mode Toggle -->
                    <button @click="darkMode = !darkMode; localStorage.setItem('darkMode', darkMode)" class="p-2 text-gray-500 dark:text-amber-400 hover:bg-gray-100 dark:hover:bg-slate-700 rounded-xl transition">
                        <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        <svg x-show="darkMode" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </button>

                    <!-- Profile Dropdown -->
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="flex items-center gap-2 focus:outline-none">
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-amber-400 text-slate-950 font-bold flex items-center justify-center border-2 border-amber-500 shadow text-xs sm:text-sm">
                                {{ strtoupper(substr($adminAuthUser->name ?? 'A', 0, 1)) }}
                            </div>
                            <div class="hidden sm:block text-left">
                                <div class="text-xs font-bold leading-tight text-gray-900 dark:text-white">{{ $adminAuthUser->name ?? 'Admin' }}</div>
                                <div class="text-[10px] text-amber-500 font-semibold uppercase">
                                    {{ ($adminAuthUser && method_exists($adminAuthUser, 'isSuperAdmin') && $adminAuthUser->isSuperAdmin()) ? 'Super Administrator' : ($adminAuthUser?->roles?->first()?->name ?? 'Staff User') }}
                                </div>
                            </div>
                        </button>

                        <div x-show="open" x-cloak @click.away="open = false" class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-800 rounded-xl shadow-2xl border border-gray-100 dark:border-slate-700 py-2 z-50">
                            <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-slate-700 flex items-center gap-2">
                                <i class="fa-solid fa-gauge-high text-amber-500 w-4 text-center"></i>
                                <span>Dashboard</span>
                            </a>
                            @if($adminAuthUser && $adminAuthUser->hasPermission('manage_settings'))
                            <a href="{{ route('admin.settings') }}" class="block px-4 py-2 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-slate-700 flex items-center gap-2">
                                <i class="fa-solid fa-sliders text-amber-500 w-4 text-center"></i>
                                <span>System Settings</span>
                            </a>
                            @endif
                            <hr class="my-1 border-gray-200 dark:border-slate-700">
                            <form id="admin-logout-form" action="{{ route('admin.logout') }}" method="POST" class="hidden">
                                @csrf
                            </form>
                            <a href="{{ route('admin.logout') }}"
                               onclick="event.preventDefault(); document.getElementById('admin-logout-form').submit();"
                               class="block px-4 py-2 text-xs font-bold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 flex items-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                                <span>Sign Out</span>
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Page Content Body -->
            <main class="flex-1 overflow-y-auto p-3 sm:p-4 lg:p-8">

                <!-- Dynamic Page Title & Action Bar -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5 sm:mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">@yield('page_title', 'Dashboard')</h1>
                        <p class="text-[11px] sm:text-xs text-gray-500 dark:text-slate-400 mt-0.5">@yield('page_description', 'Manage enterprise system operations, data and settings.')</p>
                    </div>
                    <div class="w-full sm:w-auto">
                        @yield('page_actions')
                    </div>
                </div>

                <!-- Page View Content -->
                @yield('content')
            </main>
        </div>
    </div>

    <!-- SweetAlert Flash Handler -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            @if(session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: @json(session('success')),
                    customClass: { popup: 'swal2-dark-popup' }
                });
            @endif

            @if(session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: @json(session('error')),
                    customClass: { popup: 'swal2-dark-popup' }
                });
            @endif

            @if(isset($errors) && $errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    html: @json(implode('<br>', array_map('e', $errors->all()))),
                    customClass: { popup: 'swal2-dark-popup' }
                });
            @endif
        });
    </script>
    @include('partials.csrf_guard')
    @include('partials.fcm-client', ['userType' => 'admin', 'tokenUrl' => route('admin.push.token')])
    @stack('scripts')
</body>
</html>
