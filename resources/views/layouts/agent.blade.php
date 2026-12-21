<!DOCTYPE html>
<html lang="en" x-data="{ darkMode: localStorage.getItem('agentDarkMode') === 'true', sidebarOpen: false }" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Agent Portal') - {{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} Master Agent</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: { 50: '#eff6ff', 500: '#3b82f6', 600: '#2563eb', 900: '#1e3a8a' },
                    }
                }
            }
        }
    </script>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Font Awesome 6.5.2 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        [x-cloak] { display: none !important; }
        .swal2-popup.swal2-dark-popup {
            background: #1e293b !important;
            color: #fff !important;
            border: 2px solid #3b82f6 !important;
            border-radius: 16px !important;
        }
        .swal2-title { color: #60a5fa !important; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 font-sans antialiased min-h-screen">

    @php
        $currentAgent = Auth::guard('agent')->user();
        $currentUser = Auth::user();
        $agentName = $currentAgent->name ?? $currentUser->name ?? 'Master Agent';
        $agentCode = $currentAgent->code ?? $currentUser->agentProfile->agent_code ?? $currentUser->referral_code ?? 'AGT123';
        $agentBalance = ($currentAgent && $currentAgent->balance !== null) ? (float) $currentAgent->balance : (float) ($currentUser->wallet->agent_balance ?? 0.00);
        $commissionBalance = ($currentAgent && $currentAgent->commission_balance !== null) ? (float) $currentAgent->commission_balance : (float) ($currentUser->wallet->agent_commission_balance ?? 0.00);
        $agentCommissionRate = ($currentAgent && (float) $currentAgent->commission_rate > 0) 
            ? $currentAgent->commission_rate 
            : ($currentUser->agentProfile->commission_rate ?? 5.0);

        $agentId = $currentAgent->id ?? ($currentUser->agentProfile->id ?? 0);
        $agentPendingRequestsCount = \App\Models\PlayerAgentRequest::where(function($q) use ($agentId, $agentCode) {
            $q->where('agent_id', $agentId);
            if ($agentCode) {
                $q->orWhereHas('agent', function($aq) use ($agentCode) {
                    $aq->where('code', $agentCode);
                });
            }
        })->whereIn('status', ['pending', 'received'])->count();
    @endphp

    <div class="flex h-screen overflow-hidden">

        <!-- Mobile Sidebar Overlay -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm lg:hidden"></div>

        <!-- Sidebar Navigation -->
        <aside class="fixed lg:static inset-y-0 left-0 z-50 w-64 bg-slate-900 text-white flex flex-col transform lg:transform-none transition-transform duration-300 ease-in-out border-r border-slate-800"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">

            <!-- Sidebar Header -->
            <div class="h-16 flex items-center justify-between px-6 bg-slate-950 border-b border-slate-800">
                <a href="{{ route('agent.dashboard') }}" class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-500 to-indigo-600 flex items-center justify-center font-black text-white text-lg shadow-lg">AG</div>
                    <span class="font-extrabold text-lg tracking-wider text-blue-400">AGENT <span class="text-xs font-semibold text-gray-400 uppercase tracking-normal">PORTAL</span></span>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden text-gray-400 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Agent Profile Summary Badge -->
            <div class="p-4 bg-slate-950/60 border-b border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-400 border border-blue-500/20 font-black flex items-center justify-center">
                        {{ strtoupper(substr($agentName, 0, 1)) }}
                    </div>
                    <div>
                        <div class="text-xs font-bold text-white">{{ $agentName }}</div>
                        <div class="text-[10px] text-blue-400 font-mono font-semibold">CODE: {{ $agentCode }}</div>
                    </div>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 overflow-y-auto px-4 py-4 space-y-1">
                <a href="{{ route('agent.home') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('agent.home') ? 'bg-blue-600 text-white font-bold shadow-lg shadow-blue-500/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    Home (EPOS)
                </a>

                <a href="{{ route('agent.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('agent.dashboard') ? 'bg-blue-600 text-white font-bold shadow-lg shadow-blue-500/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    Agent Dashboard
                </a>

                <!-- Agent Deposit System Link -->
                <a href="{{ route('agent.deposit') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('agent.deposit') ? 'bg-emerald-600 text-white font-bold shadow-lg shadow-emerald-500/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Deposit Balance</span>
                </a>

                <!-- Agent Balance Load History Link -->
                <a href="{{ route('agent.balance-loads') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('agent.balance-loads') ? 'bg-blue-600 text-white font-bold shadow-lg shadow-blue-500/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>ব্যালেন্স লোড হিস্ট্রি</span>
                </a>

                <!-- Agent Commission Convert History Link -->
                <a href="{{ route('agent.commission-history') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('agent.commission-history') ? 'bg-blue-600 text-white font-bold shadow-lg shadow-blue-500/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    <span>কমিশন কনভার্ট হিস্ট্রি</span>
                </a>

                <div class="pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500 px-3">Player Operations</div>

                <!-- Player Withdrawal Requests -->
                <a href="{{ route('agent.requests') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('agent.requests') ? 'bg-blue-600 text-white font-bold shadow-lg shadow-blue-500/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span>Withdraw Requests</span>
                    </div>
                    @if($agentPendingRequestsCount > 0)
                        <span class="px-2 py-0.5 text-[10px] font-black rounded-full bg-amber-500 text-slate-950 animate-pulse">{{ $agentPendingRequestsCount }}</span>
                    @endif
                </a>

                <a href="{{ route('agent.transactions') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('agent.transactions') ? 'bg-blue-600 text-white font-bold shadow-lg shadow-blue-500/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Top-Up Operations
                </a>

                {{-- Refer Player option is temporarily hidden as requested --}}
                @if(false)
                <a href="{{ route('agent.players') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('agent.players') ? 'bg-blue-600 text-white font-bold shadow-lg shadow-blue-500/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    Referred Players
                </a>
                @endif

                <div class="pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500 px-3">System & Security</div>

                <a href="{{ route('agent.profile') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('agent.profile*') ? 'bg-blue-600 text-white font-bold shadow-lg shadow-blue-500/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    Agent Profile
                </a>
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-4 bg-slate-950 border-t border-slate-800 text-xs text-slate-400 flex items-center justify-between">
                <div>
                    <div class="font-semibold text-white">{{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} Master Agent</div>
                    <div>Rate: {{ $agentCommissionRate }}% Commission</div>
                </div>
                <a href="{{ route('home') }}" class="px-2 py-1 bg-blue-500/20 text-blue-400 hover:bg-blue-500 hover:text-white rounded transition font-bold">Main Site</a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col overflow-hidden">

            <!-- Sticky Top Header Bar -->
            <header class="h-16 bg-slate-900 border-b border-slate-800 flex items-center justify-between px-3 sm:px-4 lg:px-8 z-30">
                <div class="flex items-center gap-2 sm:gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden text-slate-400 hover:text-white p-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>

                    <!-- Breadcrumbs -->
                    <div class="hidden md:flex items-center text-xs font-medium text-slate-400 space-x-2">
                        <span>Agent Portal</span>
                        <span>/</span>
                        <span class="text-white font-bold">@yield('title', 'Dashboard')</span>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-3">
                    <!-- Agent Main Balance Summary Badge -->
                    <div class="bg-slate-950 border border-slate-800 px-2 sm:px-3.5 py-1 sm:py-1.5 rounded-lg sm:rounded-xl flex items-center gap-1.5 sm:gap-2">
                        <div class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-amber-400 animate-ping shrink-0"></div>
                        <div>
                            <div class="text-[8px] sm:text-[9px] text-slate-400 font-bold uppercase leading-none">Main</div>
                            <div class="text-[10px] sm:text-xs font-black text-amber-400 font-mono mt-0.5">৳{{ number_format($agentBalance, 2) }}</div>
                        </div>
                    </div>

                    <!-- Agent Commission Balance Summary Badge (Clickable link to Commission History) -->
                    <a href="{{ route('agent.commission-history') }}" class="bg-slate-950 hover:bg-slate-900 border border-slate-800 hover:border-emerald-500/40 px-2 sm:px-3.5 py-1 sm:py-1.5 rounded-lg sm:rounded-xl flex items-center gap-1.5 sm:gap-2 transition group" title="Daily conversion to Main Balance at 12:00 AM (ক্লিক করে কনভার্ট হিস্ট্রি দেখুন)">
                        <div class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-emerald-400 group-hover:scale-125 transition shrink-0"></div>
                        <div>
                            <div class="text-[8px] sm:text-[9px] text-slate-400 font-bold uppercase flex items-center gap-1 leading-none">
                                <span>Comm</span>
                                <span class="text-[8px] text-emerald-400 font-normal hidden lg:inline">(12 AM Auto)</span>
                            </div>
                            <div class="text-[10px] sm:text-xs font-black text-emerald-400 font-mono mt-0.5">৳{{ number_format($commissionBalance, 2) }}</div>
                        </div>
                    </a>

                    <!-- Sign Out -->
                    <a href="{{ Route::has('agent.logout') ? route('agent.logout') : (Route::has('profile.logout') ? route('profile.logout') : '#') }}" class="px-2.5 sm:px-3 py-1.5 bg-rose-500/10 text-rose-400 hover:bg-rose-500 hover:text-white text-[11px] sm:text-xs font-bold rounded-lg sm:rounded-xl transition shrink-0">
                        Sign Out
                    </a>
                </div>
            </header>

            <!-- Page Body Content -->
            <main class="flex-1 overflow-y-auto p-3 sm:p-4 lg:p-8">
                @hasSection('page_title')
                <!-- Page Title -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5 sm:mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">@yield('page_title')</h1>
                        @hasSection('page_description')
                            <p class="text-[11px] sm:text-xs text-slate-400 mt-0.5">@yield('page_description')</p>
                        @endif
                    </div>
                    <div class="w-full sm:w-auto">
                        @yield('page_actions')
                    </div>
                </div>
                @endif

                <!-- Global Flash Alert Banners -->
                @if(session('success'))
                    <div class="mb-5 p-4 bg-emerald-500/15 border border-emerald-500/40 rounded-2xl flex items-center justify-between gap-3 text-emerald-300 text-sm shadow-xl backdrop-blur-md transition-all">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-emerald-500/25 border border-emerald-500/40 text-emerald-400 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-circle-check text-xl"></i>
                            </div>
                            <div>
                                <div class="text-[11px] font-black uppercase text-emerald-400 tracking-wider">সফল (Success)</div>
                                <div class="font-bold text-white text-xs sm:text-sm mt-0.5 leading-relaxed">{{ session('success') }}</div>
                            </div>
                        </div>
                        <button type="button" onclick="this.closest('div.mb-5').remove()" class="w-8 h-8 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-xl font-bold cursor-pointer transition">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-5 p-4 bg-rose-500/15 border border-rose-500/40 rounded-2xl flex items-center justify-between gap-3 text-rose-300 text-sm shadow-xl backdrop-blur-md transition-all">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-rose-500/25 border border-rose-500/40 text-rose-400 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-triangle-exclamation text-xl"></i>
                            </div>
                            <div>
                                <div class="text-[11px] font-black uppercase text-rose-400 tracking-wider">ত্রুটি (Error)</div>
                                <div class="font-bold text-white text-xs sm:text-sm mt-0.5 leading-relaxed">{{ session('error') }}</div>
                            </div>
                        </div>
                        <button type="button" onclick="this.closest('div.mb-5').remove()" class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 flex items-center justify-center text-xl font-bold cursor-pointer transition">&times;</button>
                    </div>
                @endif

                @if(isset($errors) && $errors->any())
                    <div class="mb-5 p-4 bg-rose-500/15 border border-rose-500/40 rounded-2xl text-rose-300 text-sm shadow-xl">
                        <div class="flex items-center gap-2 font-bold mb-1 text-rose-400">
                            <i class="fa-solid fa-circle-xmark"></i>
                            <span>ত্রুটি পাওয়া গেছে:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 text-xs text-rose-200">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- SweetAlert Flash Handler -->
    <script>
        (function() {
            function showFlashAlerts() {
                @if(session('success'))
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'সফল (Success)',
                            text: {!! json_encode(session('success')) !!},
                            confirmButtonColor: '#10b981',
                            customClass: { popup: 'swal2-dark-popup' }
                        });
                    }
                @endif

                @if(session('error'))
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'ত্রুটি (Error)',
                            text: {!! json_encode(session('error')) !!},
                            confirmButtonColor: '#ef4444',
                            customClass: { popup: 'swal2-dark-popup' }
                        });
                    }
                @endif
            }

            if (document.readyState === 'loading') {
                document.addEventListener("DOMContentLoaded", showFlashAlerts);
            } else {
                showFlashAlerts();
            }
        })();
    </script>
    @include('partials.csrf_guard')
    @include('partials.fcm-client', ['userType' => 'agent', 'tokenUrl' => route('agent.push.token')])
    @stack('scripts')
</body>
</html>
