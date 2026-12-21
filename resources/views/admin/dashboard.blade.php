@extends('layouts.admin')

@section('title', 'Enterprise Dashboard')
@section('page_title', 'System Overview & Financial Analytics')
@section('page_description', 'Real-time financial performance, user & agent metrics, system health and game statistics.')

@php
    $adminAuthUser = Auth::guard('admin')->user() ?? Auth::user();
    $isSuper = $adminAuthUser ? $adminAuthUser->isSuperAdmin() : false;

    // Granular permissions based on assigned Staff Roles
    $canManageUsers       = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_users'));
    $canManageAgents      = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_agents'));
    $canManageGames       = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_games'));
    $canManageDeposits    = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_deposits'));
    $canManageWithdrawals = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_withdrawals'));
    $canManageAffiliates  = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_affiliates'));
    $canManageReports     = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_reports'));
    $canManageLogs        = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_logs'));
    $canManageSettings    = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_settings'));
    $canManageSecurity    = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_security'));
    $canManageStaff       = $isSuper || ($adminAuthUser && $adminAuthUser->hasPermission('manage_staff'));

    // Financial calculations & turnover metrics: restricted to Super Admin and financial managers (manage_reports)
    $canViewFinancials    = $canManageReports;

    // Transactional logs (deposits, withdrawals, agent cashouts)
    $canViewTransactions = $canManageDeposits || $canManageWithdrawals || $canManageReports;
@endphp

@section('page_actions')
    <div class="flex flex-wrap items-center gap-2">
        @if($canManageAgents)
        <a href="{{ route('admin.agents') }}" class="px-3.5 py-2 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-1.5">
            <i class="fa-solid fa-user-shield"></i>
            Manage Agents
        </a>
        <a href="{{ route('admin.player-agent-requests') }}" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-1.5">
            <i class="fa-solid fa-money-bill-transfer"></i>
            Agent Cashouts
        </a>
        @endif

        @if($canManageGames)
        <a href="{{ route('admin.games.index') }}" class="px-3.5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-1.5">
            <i class="fa-solid fa-gamepad"></i>
            Add New Game
        </a>
        @endif

        @if($canManageUsers)
        <a href="{{ route('admin.users') }}" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs rounded-xl border border-slate-700 shadow transition">
            Manage Users
        </a>
        @endif
    </div>
@endsection

@section('content')

    {{-- Staff Role Banner if not Super Admin --}}
    @if(!$isSuper && $adminAuthUser)
    <div class="bg-gradient-to-r from-amber-500/10 via-slate-800/60 to-transparent p-4 rounded-2xl border border-amber-400/20 mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-400/15 text-amber-400 flex items-center justify-center font-bold">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div>
                <div class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <span>স্বাগতম, {{ $adminAuthUser->name }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-400/20 text-amber-500 border border-amber-400/30 uppercase">
                        {{ $adminAuthUser->roles->pluck('name')->implode(', ') ?: 'Staff Member' }}
                    </span>
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">
                    আপনার অর্পিত রোল ও পারমিশন অনুযায়ী ড্যাশবোর্ডের অ্যাক্সেস ফিল্টার করা হয়েছে।
                </div>
            </div>
        </div>
        <div class="text-[11px] font-mono text-gray-400 flex items-center gap-1.5">
            <i class="fa-solid fa-circle-check text-emerald-400 text-[10px]"></i>
            <span>Role-Based Access Control Active</span>
        </div>
    </div>
    @endif

    <!-- Key Metric KPI Cards Grid: Primary Strategic Metrics -->
    @if($canManageUsers || $canManageAgents || $canViewFinancials)
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">
        <!-- 1. Total Players -->
        @if($canManageUsers || $canManageReports)
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Players</div>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($totalPlayers ?? 0) }}</div>
                <div class="text-[11px] text-emerald-500 font-semibold mt-1 flex items-center gap-1">
                    <span>{{ number_format($totalPlayers ?? 0) }} Registered Players</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
        </div>
        @endif

        <!-- 2. Total Agent -->
        @if($canManageAgents || $canManageReports)
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Agent</div>
                <div class="text-2xl font-black text-purple-400 mt-1">{{ number_format($totalAgents ?? 0) }}</div>
                @if($canManageAgents)
                <div class="text-[11px] text-purple-400 font-semibold mt-1">
                    <a href="{{ route('admin.agents') }}" class="hover:underline">{{ number_format($totalAgents ?? 0) }} Active Agents →</a>
                </div>
                @else
                <div class="text-[11px] text-purple-400 font-semibold mt-1">
                    <span>{{ number_format($totalAgents ?? 0) }} Active Agents</span>
                </div>
                @endif
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-400 flex items-center justify-center">
                <i class="fa-solid fa-user-tie text-xl"></i>
            </div>
        </div>
        @endif

        <!-- 3. Net Platform Profit (Financial/Turnover) -->
        @if($canViewFinancials)
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Net Platform Profit</div>
                <div class="text-2xl font-black {{ ($netBetProfit ?? 0) >= 0 ? 'text-emerald-500' : 'text-rose-500' }} mt-1">
                    ৳ {{ number_format($netBetProfit ?? 0, 2) }}
                </div>
                <div class="text-[10px] text-gray-400 font-medium mt-1 leading-tight">
                    Loss: ৳{{ number_format($totalBetAmount ?? 0, 0) }} - Win: ৳{{ number_format($totalWinAmount ?? 0, 0) }}
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
        @endif

        <!-- 4. Player Wallet Balances -->
        @if($canViewFinancials || $canManageUsers)
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Player Wallet Balances</div>
                <div class="text-2xl font-black text-amber-500 mt-1">৳ {{ number_format($playerWalletBalanceSum ?? 0, 2) }}</div>
                <div class="text-[11px] text-gray-400 font-medium mt-1">Total active player main wallets</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center">
                <i class="fa-solid fa-wallet text-xl"></i>
            </div>
        </div>
        @endif

        <!-- 5. Agent Working Capital -->
        @if($canViewFinancials || $canManageAgents)
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Agent Working Capital</div>
                <div class="text-2xl font-black text-purple-500 mt-1">৳ {{ number_format($agentCapitalSum ?? 0, 2) }}</div>
                <div class="text-[11px] text-gray-400 font-medium mt-1">Agent main Balances</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center">
                <i class="fa-solid fa-briefcase text-xl"></i>
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- Secondary Operational Metric Cards Grid -->
    @if($canViewFinancials || $canManageDeposits || $canManageWithdrawals || $canManageAgents || $canManageGames)
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">

        <!-- Today Income (Net Cashflow) -->
        @if($canViewFinancials || ($canManageDeposits && $canManageWithdrawals))
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Today Net Cashflow</div>
                <div class="text-2xl font-black {{ ($todayNetIncome ?? 0) >= 0 ? 'text-emerald-500' : 'text-rose-500' }} mt-1">
                    ৳ {{ number_format($todayNetIncome ?? 0, 2) }}
                </div>
                <div class="text-[11px] text-gray-400 font-medium mt-1">
                    Dep: ৳{{ number_format($todayPlayerDeposits ?? 0) }} ({{ $todayPlayerDepositsCount ?? 0 }}) • Wd: ৳{{ number_format($todayPlayerWithdrawals ?? 0) }} ({{ $todayPlayerWithdrawalsCount ?? 0 }})
                </div>
                @if(($todayBetTurnover ?? 0) > 0 && $canViewFinancials)
                <div class="text-[10px] text-emerald-400 font-mono mt-0.5">
                    GGR: ৳{{ number_format($todayGGR ?? 0, 2) }} ({{ number_format($todayBetCount ?? 0) }} bets)
                </div>
                @endif
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                <i class="fa-solid fa-calendar-day text-xl"></i>
            </div>
        </div>
        @endif

        <!-- Yesterday Income (Net Cashflow) -->
        @if($canViewFinancials || ($canManageDeposits && $canManageWithdrawals))
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Yesterday Net Cashflow</div>
                <div class="text-2xl font-black {{ ($yesterdayNetIncome ?? 0) >= 0 ? 'text-cyan-500' : 'text-rose-500' }} mt-1">
                    ৳ {{ number_format($yesterdayNetIncome ?? 0, 2) }}
                </div>
                <div class="text-[11px] text-gray-400 font-medium mt-1">
                    Dep: ৳{{ number_format($yesterdayPlayerDeposits ?? 0) }} ({{ $yesterdayPlayerDepositsCount ?? 0 }}) • Wd: ৳{{ number_format($yesterdayPlayerWithdrawals ?? 0) }} ({{ $yesterdayPlayerWithdrawalsCount ?? 0 }})
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-cyan-500/10 text-cyan-500 flex items-center justify-center">
                <i class="fa-solid fa-clock-rotate-left text-xl"></i>
            </div>
        </div>
        @endif

        <!-- Pending Gateway Deposits -->
        @if($canManageDeposits)
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Pending Deposits</div>
                <div class="text-2xl font-black text-amber-500 mt-1">{{ number_format($pendingDepositsCount ?? 0) }} <span class="text-xs font-bold text-gray-400">requests</span></div>
                <div class="text-[11px] text-gray-400 font-medium mt-0.5">
                    Total: ৳{{ number_format($pendingDepositsSum ?? 0, 2) }} (Today: {{ $todayPendingDepositsCount ?? 0 }})
                </div>
                <a href="{{ route('admin.deposits') }}" class="text-[11px] text-amber-400 hover:underline font-semibold mt-1 inline-block">Review Gateway Requests →</a>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
        @endif

        <!-- Pending Gateway Withdrawals -->
        @if($canManageWithdrawals)
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Pending Withdrawals</div>
                <div class="text-2xl font-black text-rose-500 mt-1">{{ number_format($pendingWithdrawalsCount ?? 0) }} <span class="text-xs font-bold text-gray-400">requests</span></div>
                <div class="text-[11px] text-gray-400 font-medium mt-0.5">
                    Total: ৳{{ number_format($pendingWithdrawalsSum ?? 0, 2) }} (Today: {{ $todayPendingWithdrawalsCount ?? 0 }})
                </div>
                <a href="{{ route('admin.withdrawals') }}" class="text-[11px] text-rose-400 hover:underline font-semibold mt-1 inline-block">Process Gateway Payouts →</a>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
        </div>
        @endif

        <!-- Pending Player -> Agent Requests -->
        @if($canManageAgents)
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Recent Agent Cashout Requests</div>
                <div class="text-2xl font-black text-blue-400 mt-1">{{ number_format($pendingAgentRequestsCount ?? 0) }}</div>
                <a href="{{ route('admin.player-agent-requests') }}" class="text-[11px] text-blue-400 hover:underline font-semibold mt-1 inline-block">Monitor Agent Requests →</a>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-xl">
                <i class="fa-solid fa-hand-holding-dollar"></i>
            </div>
        </div>
        @endif

        <!-- Active Games Suite -->
        @if($canManageGames)
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Active Games Suite</div>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($activeGamesCount ?? 0) }}</div>
                <a href="{{ route('admin.games.index') }}" class="text-[11px] text-amber-400 hover:underline font-semibold mt-1 inline-block">Total {{ number_format($totalGamesCount ?? 0) }} Games →</a>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center">
                <i class="fa-solid fa-gamepad text-xl"></i>
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- NEW SUMMARY STATISTIC CARDS (Player, Agent, Referral) -->
    @if($canManageDeposits || $canManageWithdrawals || $canManageAgents || $canManageAffiliates || $canViewFinancials)
    <div class="space-y-6 mb-8">
        
        <!-- 1. Player Statistics Cards -->
        @if($canManageDeposits || $canManageWithdrawals || $canViewFinancials)
        <div>
            <div class="flex items-center gap-2 mb-3">
                <div class="w-2.5 h-2.5 rounded-full bg-emerald-400"></div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-400">Player & Revenue Statistics</h3>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @if($canManageDeposits || $canViewFinancials)
                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Today's Deposit</div>
                    <div class="text-xl font-black text-emerald-500 mt-1">৳ {{ number_format($todayPlayerDeposits ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Approved deposits today</div>
                </div>
                @endif

                @if($canManageWithdrawals || $canViewFinancials)
                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Today's Withdrawal</div>
                    <div class="text-xl font-black text-rose-400 mt-1">৳ {{ number_format($todayPlayerWithdrawals ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Approved withdrawals today</div>
                </div>
                @endif

                @if($canViewFinancials || ($canManageDeposits && $canManageWithdrawals))
                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Today's Net Income</div>
                    <div class="text-xl font-black {{ ($todayNetIncome ?? 0) >= 0 ? 'text-emerald-400' : 'text-rose-500' }} mt-1">
                        ৳ {{ number_format($todayNetIncome ?? 0, 2) }}
                    </div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Today Deposit - Withdrawal</div>
                </div>

                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Yesterday's Net Income</div>
                    <div class="text-xl font-black {{ ($yesterdayNetIncome ?? 0) >= 0 ? 'text-cyan-400' : 'text-rose-500' }} mt-1">
                        ৳ {{ number_format($yesterdayNetIncome ?? 0, 2) }}
                    </div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Yesterday Deposit - Withdrawal</div>
                </div>
                @endif

                @if($canManageDeposits || $canViewFinancials)
                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Total Player Deposit</div>
                    <div class="text-xl font-black text-emerald-400 mt-1">৳ {{ number_format($totalPlayerDeposits ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">All-time player deposit volume</div>
                </div>
                @endif

                @if($canManageWithdrawals || $canViewFinancials)
                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Total Player Withdrawal</div>
                    <div class="text-xl font-black text-rose-500 mt-1">৳ {{ number_format($totalPlayerWithdrawals ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">All-time player withdrawal payouts</div>
                </div>
                @endif

                @if($canManageDeposits || $canViewFinancials)
                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Yesterday's Deposit</div>
                    <div class="text-xl font-black text-slate-300 mt-1">৳ {{ number_format($yesterdayPlayerDeposits ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Approved deposits yesterday</div>
                </div>
                @endif

                @if($canManageWithdrawals || $canViewFinancials)
                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Yesterday's Withdrawal</div>
                    <div class="text-xl font-black text-rose-400 mt-1">৳ {{ number_format($yesterdayPlayerWithdrawals ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Approved withdrawals yesterday</div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- 2. Agent Statistics Cards -->
        @if($canManageAgents || $canViewFinancials)
        <div>
            <div class="flex items-center gap-2 mb-3">
                <div class="w-2.5 h-2.5 rounded-full bg-purple-400"></div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-400">Agent Statistics</h3>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Today's Agent Commission</div>
                    <div class="text-xl font-black text-purple-400 mt-1">৳ {{ number_format($todayAgentCommission ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Commissions earned today</div>
                </div>

                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Today's Agent Deposit</div>
                    <div class="text-xl font-black text-blue-400 mt-1">৳ {{ number_format($todayAgentDeposits ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Agent capital deposits today</div>
                </div>

                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Total Agent Deposit</div>
                    <div class="text-xl font-black text-blue-500 mt-1">৳ {{ number_format($totalAgentDeposits ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">All-time agent deposits</div>
                </div>

                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Today's Agent Top-Up</div>
                    <div class="text-xl font-black text-amber-400 mt-1">৳ {{ number_format($todayAgentTopup ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Direct player top-ups by agents</div>
                </div>
            </div>
        </div>
        @endif

        <!-- 4. Player Referral Program Statistics Cards -->
        @if($canManageAffiliates || $canViewFinancials)
        <div>
            <div class="flex items-center gap-2 mb-3">
                <div class="w-2.5 h-2.5 rounded-full bg-cyan-400"></div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-400">Player Referral Program Statistics</h3>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Today's Referral Commission</div>
                    <div class="text-xl font-black text-cyan-400 mt-1">৳ {{ number_format($todayReferralCommission ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">Player referral bonus paid today (Official Gateway Only)</div>
                </div>

                <div class="bg-white dark:bg-slate-800/90 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/70 shadow-sm">
                    <div class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase">Total Referral Commission</div>
                    <div class="text-xl font-black text-emerald-400 mt-1">৳ {{ number_format($totalReferralCommission ?? 0, 2) }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">All-time player referral commissions disbursed</div>
                </div>
            </div>
        </div>
        @endif

    </div>
    @endif

    <!-- 5. TOP 5 HIGHEST BALANCE PLAYERS (সর্বোচ্চ ব্যালেন্স কারী - লাইভ লিডারবোর্ড) -->
    @if($canManageUsers || $canViewFinancials)
    <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm mb-8"
         id="topBalanceLeaderboardSection"
         x-data="topBalanceLeaderboard()">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 dark:border-slate-700 pb-4 mb-5">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2 flex-wrap">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
                    <i class="fa-solid fa-trophy text-amber-400"></i>
                    <span>সর্বোচ্চ ব্যালেন্স কারী</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-500/15 text-amber-500 border border-amber-500/30">শীর্ষ ৫ জন</span>
                    <span class="text-xs font-normal text-slate-400">(Top 5 Highest Balance Players - Live Leaderboard)</span>
                </h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5 flex items-center gap-2 flex-wrap">
                    <span>যার ব্যালেন্স বেশি সে সবার উপরে থাকবে। প্রতি ৫ সেকেন্ডে স্বয়ংক্রিয়ভাবে লাইভ আপডেট হয়।</span>
                    <span class="inline-flex items-center gap-1 text-[11px] font-mono text-emerald-500 font-bold">
                        <i class="fa-solid fa-circle-check text-[9px]"></i> <span x-text="'লাইভ: ' + lastUpdated"></span>
                    </span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="fetchTopPlayers()" :disabled="loading" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-100 dark:bg-slate-700/60 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl text-xs font-bold transition">
                    <i class="fa-solid fa-rotate" :class="{ 'fa-spin': loading }"></i>
                    <span>রিফ্রেশ</span>
                </button>
                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_users'))
                <a href="{{ route('admin.users') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-400/10 hover:bg-amber-400/20 text-amber-500 rounded-xl text-xs font-bold transition">
                    <span>View All Players ({{ number_format($totalPlayers ?? 0) }})</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-100 dark:border-slate-700/60">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/70 text-[11px] uppercase font-black text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-4 py-3 text-center">Rank</th>
                        <th class="px-4 py-3">Player ID</th>
                        <th class="px-4 py-3">Player Info</th>
                        <th class="px-4 py-3">Phone</th>
                        <th class="px-4 py-3">Main Balance</th>
                        <th class="px-4 py-3">Total Bets / Turnover</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3">Joined Time</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    <template x-for="p in players" :key="p.id">
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30 transition">
                            <!-- Rank Column -->
                            <td class="px-4 py-3 text-center">
                                <template x-if="p.rank === 1">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-500/20 text-amber-400 border border-amber-500/40 shadow-sm shadow-amber-500/20">
                                        <i class="fa-solid fa-crown text-[9px] text-amber-400"></i> #1 TOP
                                    </span>
                                </template>
                                <template x-if="p.rank === 2">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-300/20 text-slate-300 border border-slate-300/40">
                                        🥈 #2
                                    </span>
                                </template>
                                <template x-if="p.rank === 3">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-700/20 text-amber-600 border border-amber-700/30">
                                        🥉 #3
                                    </span>
                                </template>
                                <template x-if="p.rank !== 1 && p.rank !== 2 && p.rank !== 3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 dark:bg-slate-800 text-gray-500 dark:text-slate-400" x-text="'#' + p.rank"></span>
                                </template>
                            </td>

                            <!-- Player ID -->
                            <td class="px-4 py-3 font-mono font-bold text-amber-400" x-text="p.player_id"></td>

                            <!-- Player Info -->
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                    <span x-text="p.username"></span>
                                    <template x-if="p.is_new">
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-black bg-emerald-500/20 text-emerald-400 uppercase">NEW</span>
                                    </template>
                                </div>
                                <div class="text-[10px] text-slate-400" x-text="p.name"></div>
                            </td>

                            <!-- Phone -->
                            <td class="px-4 py-3 text-slate-400 font-mono text-[11px]" x-text="p.phone"></td>

                            <!-- Main Balance (Highlighted) -->
                            <td class="px-4 py-3 font-mono font-black text-sm text-emerald-400">
                                <span x-text="p.formatted_balance"></span>
                            </td>

                            <!-- Total Bets / Turnover -->
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-900 dark:text-white font-mono">
                                    <span x-text="p.bets_count"></span> bets
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono">
                                    Turnover: <span x-text="p.turnover"></span>
                                </div>
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-3 text-center">
                                <template x-if="p.status === 'active' && p.is_active">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">ACTIVE</span>
                                </template>
                                <template x-if="p.status === 'banned'">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">BANNED</span>
                                </template>
                                <template x-if="p.status !== 'active' && p.status !== 'banned'">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-700 text-slate-300" x-text="p.status.toUpperCase()"></span>
                                </template>
                            </td>

                            <!-- Joined Time -->
                            <td class="px-4 py-3 text-slate-400 font-mono text-[11px]" x-text="p.joined_time"></td>

                            <!-- Action -->
                            <td class="px-4 py-3 text-right">
                                @if($adminAuthUser && $adminAuthUser->hasPermission('manage_users'))
                                <a :href="p.manage_url" class="px-2.5 py-1 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-lg text-[10px] shadow transition">
                                    Manage
                                </a>
                                @endif
                            </td>
                        </tr>
                    </template>
                    <tr x-show="players.length === 0">
                        <td colspan="9" class="px-4 py-6 text-center text-slate-400 text-xs">
                            No player records found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- FILTERABLE PLAYER DEPOSIT & WITHDRAWAL HISTORY SECTION (10 Items Per Page with Next 10) -->
    @if($canViewTransactions)
    <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm mb-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-100 dark:border-slate-700 pb-4 mb-5">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Player Deposit & Withdrawal History</span>
                </h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Filterable history log for player deposit and withdrawal transactions (10 records per page).</p>
            </div>

            <!-- Filtered Totals Badges -->
            <div class="flex items-center gap-3">
                @if($canManageDeposits || $canViewFinancials)
                <div class="px-3 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs font-bold text-emerald-400">
                    Deposits: ৳ {{ number_format($historyFilteredDepositsTotal ?? 0, 2) }}
                </div>
                @endif
                @if($canManageWithdrawals || $canViewFinancials)
                <div class="px-3 py-1.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-xs font-bold text-rose-400">
                    Withdrawals: ৳ {{ number_format($historyFilteredWithdrawalsTotal ?? 0, 2) }}
                </div>
                @endif
            </div>
        </div>

        <!-- Filter Form -->
        <form action="{{ route('admin.dashboard') }}" method="GET" class="space-y-4 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <!-- Type Filter Tabs -->
                <div class="flex items-center gap-1.5 bg-gray-100 dark:bg-slate-900 p-1 rounded-xl border border-gray-200 dark:border-slate-700/60">
                    @if(($canManageDeposits && $canManageWithdrawals) || $canViewFinancials)
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['history_type' => 'all', 'history_page' => 1])) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ ($historyType ?? 'all') === 'all' ? 'bg-amber-400 text-slate-950 shadow-sm' : 'text-slate-400 hover:text-white' }}">
                        All Types
                    </a>
                    @endif
                    @if($canManageDeposits || $canViewFinancials)
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['history_type' => 'deposit', 'history_page' => 1])) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ ($historyType ?? '') === 'deposit' ? 'bg-emerald-500 text-slate-950 shadow-sm' : 'text-slate-400 hover:text-emerald-400' }}">
                        Deposits Only
                    </a>
                    @endif
                    @if($canManageWithdrawals || $canViewFinancials)
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['history_type' => 'withdrawal', 'history_page' => 1])) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ ($historyType ?? '') === 'withdrawal' ? 'bg-rose-500 text-white shadow-sm' : 'text-slate-400 hover:text-rose-400' }}">
                        Withdrawals Only
                    </a>
                    @endif
                </div>

                <!-- Date Period Filter Buttons -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['history_period' => 'today', 'start_date' => null, 'end_date' => null, 'history_page' => 1])) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ ($historyPeriod ?? '') === 'today' ? 'bg-amber-400 text-slate-950 shadow-sm' : 'bg-gray-100 dark:bg-slate-900 text-slate-400 hover:text-white border border-gray-200 dark:border-slate-700/60' }}">
                        Today
                    </a>
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['history_period' => 'this_week', 'start_date' => null, 'end_date' => null, 'history_page' => 1])) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ ($historyPeriod ?? '') === 'this_week' ? 'bg-amber-400 text-slate-950 shadow-sm' : 'bg-gray-100 dark:bg-slate-900 text-slate-400 hover:text-white border border-gray-200 dark:border-slate-700/60' }}">
                        This Week
                    </a>
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['history_period' => 'last_week', 'start_date' => null, 'end_date' => null, 'history_page' => 1])) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ ($historyPeriod ?? '') === 'last_week' ? 'bg-amber-400 text-slate-950 shadow-sm' : 'bg-gray-100 dark:bg-slate-900 text-slate-400 hover:text-white border border-gray-200 dark:border-slate-700/60' }}">
                        Last Week
                    </a>
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['history_period' => 'last_month', 'start_date' => null, 'end_date' => null, 'history_page' => 1])) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ ($historyPeriod ?? '') === 'last_month' ? 'bg-amber-400 text-slate-950 shadow-sm' : 'bg-gray-100 dark:bg-slate-900 text-slate-400 hover:text-white border border-gray-200 dark:border-slate-700/60' }}">
                        Last Month
                    </a>
                </div>
            </div>

            <!-- Custom Date Range Form -->
            <div class="flex flex-wrap items-center gap-3 pt-2">
                <input type="hidden" name="history_type" value="{{ $historyType ?? 'all' }}">
                <input type="hidden" name="history_period" value="custom">

                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-400">Custom Range:</span>
                    <input type="date" name="start_date" value="{{ $startDate ?? '' }}" class="bg-gray-100 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-1.5 text-xs text-gray-800 dark:text-white focus:outline-none focus:border-amber-400">
                    <span class="text-xs text-slate-500">to</span>
                    <input type="date" name="end_date" value="{{ $endDate ?? '' }}" class="bg-gray-100 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-1.5 text-xs text-gray-800 dark:text-white focus:outline-none focus:border-amber-400">
                </div>

                <button type="submit" class="px-4 py-1.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition">
                    Apply Filter
                </button>

                @if(request()->has('history_period') || request()->has('history_type') || request()->has('start_date'))
                    <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 bg-gray-200 dark:bg-slate-700 text-slate-400 hover:text-white text-xs font-semibold rounded-xl transition">
                        Reset Filters
                    </a>
                @endif
            </div>
        </form>

        <!-- History Records Table -->
        <div class="overflow-x-auto rounded-xl border border-gray-100 dark:border-slate-700/60">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/70 text-[11px] uppercase font-black text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-4 py-3">Date & Time</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Player Info</th>
                        <th class="px-4 py-3">Method & Details</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    @forelse($sortedHistory as $item)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30 transition">
                            <td class="px-4 py-3 text-slate-400 font-mono text-[11px]">
                                {{ $item->created_at ? $item->created_at->format('M d, Y h:i A') : 'N/A' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($item->type === 'deposit')
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                        DEPOSIT
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-rose-500/20 text-rose-400 border border-rose-500/30">
                                        WITHDRAWAL
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $item->username }}</div>
                                <div class="text-[10px] text-amber-400 font-mono">{{ $item->player_id }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-800 dark:text-slate-200">{{ $item->method_name }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $item->account_number }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono font-bold text-sm {{ $item->type === 'deposit' ? 'text-emerald-400' : 'text-rose-400' }}">
                                ৳ {{ number_format($item->amount, 2) }}
                            </td>
                            <td class="px-4 py-3">
                                @if($item->status === 'approved')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">APPROVED</span>
                                @elseif($item->status === 'pending')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30 animate-pulse">PENDING</span>
                                @elseif($item->status === 'rejected')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">REJECTED</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-700 text-slate-300">{{ strtoupper($item->status) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400 text-xs">
                                No deposit or withdrawal records found for the selected period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls (10 items per page with Next 10) -->
        @if($sortedHistory instanceof \Illuminate\Pagination\LengthAwarePaginator && $sortedHistory->total() > 0)
        <div class="px-4 py-3 mt-3 bg-gray-50/70 dark:bg-slate-900/60 rounded-xl border border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs text-gray-500 dark:text-slate-400">
                Showing <span class="font-bold text-gray-900 dark:text-white">{{ $sortedHistory->firstItem() ?? 0 }}</span> to <span class="font-bold text-gray-900 dark:text-white">{{ $sortedHistory->lastItem() ?? 0 }}</span> of <span class="font-bold text-gray-900 dark:text-white">{{ $sortedHistory->total() }}</span> records (10 per page)
            </div>
            <div class="flex items-center gap-1.5">
                @if($sortedHistory->onFirstPage())
                    <span class="px-3 py-1.5 rounded-xl text-xs font-bold text-gray-400 dark:text-slate-600 bg-gray-100 dark:bg-slate-800 cursor-not-allowed">
                        ← Previous
                    </span>
                @else
                    <a href="{{ $sortedHistory->previousPageUrl() }}" class="px-3 py-1.5 rounded-xl text-xs font-bold text-gray-700 dark:text-slate-300 bg-gray-200 dark:bg-slate-700 hover:bg-amber-400 hover:text-slate-950 transition">
                        ← Previous
                    </a>
                @endif

                <span class="px-3 py-1.5 rounded-xl text-xs font-black bg-amber-400 text-slate-950 shadow-sm">
                    Page {{ $sortedHistory->currentPage() }} of {{ $sortedHistory->lastPage() }}
                </span>

                @if($sortedHistory->hasMorePages())
                    <a href="{{ $sortedHistory->nextPageUrl() }}" class="px-4 py-1.5 rounded-xl text-xs font-bold text-slate-950 bg-amber-400 hover:bg-amber-500 shadow transition flex items-center gap-1">
                        <span>Next 10</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @else
                    <span class="px-3 py-1.5 rounded-xl text-xs font-bold text-gray-400 dark:text-slate-600 bg-gray-100 dark:bg-slate-800 cursor-not-allowed">
                        Next →
                    </span>
                @endif
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- Charts & Server Stats Row -->
    @if($canViewFinancials || $canManageSettings || $canManageSecurity || $isSuper)
    <div class="grid grid-cols-1 {{ ($canViewFinancials && ($canManageSettings || $canManageSecurity || $isSuper)) ? 'lg:grid-cols-3' : 'lg:grid-cols-1' }} gap-6 mb-8">
        @if($canViewFinancials)
        <!-- Main Chart.js Graph Card -->
        <div class="{{ ($canManageSettings || $canManageSecurity || $isSuper) ? 'lg:col-span-2' : 'w-full' }} bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Revenue & Cashflow Analytics</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Monthly approved deposit vs withdrawal volume trend</p>
                </div>
                <div class="px-3 py-1 bg-gray-100 dark:bg-slate-700 rounded-lg text-xs font-semibold text-gray-600 dark:text-slate-300">Last 6 Months</div>
            </div>
            <div class="h-64">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        @endif

        @if($canManageSettings || $canManageSecurity || $isSuper)
        <!-- System Health & Server Status (Live Real Telemetry) -->
        <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-server text-emerald-400"></i>
                        <span>Server & Platform Health</span>
                    </h3>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ ($serverHealth['is_healthy'] ?? true) ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ ($serverHealth['is_healthy'] ?? true) ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' }}"></span>
                        {{ $serverHealth['health_status'] ?? 'Optimal' }}
                    </span>
                </div>
                <p class="text-xs text-gray-500 dark:text-slate-400 mb-5">Live telemetry, system resource usage, and core cluster health.</p>

                <div class="space-y-3.5">
                    <!-- 1. PHP Runtime -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-gray-600 dark:text-slate-300">PHP Runtime</span>
                            <span class="text-emerald-400 font-mono text-[11px]">v{{ $serverHealth['php_version'] ?? phpversion() }} ({{ $serverHealth['php_sapi'] ?? 'Active' }})</span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-slate-700/60 rounded-full h-1.5">
                            <div class="bg-emerald-500 h-1.5 rounded-full" style="width: 100%"></div>
                        </div>
                    </div>

                    <!-- 2. Database Engine -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-gray-600 dark:text-slate-300">Database Engine</span>
                            <span class="text-blue-400 font-mono text-[11px]">{{ $serverHealth['db_driver'] ?? 'SQLITE' }} ({{ $serverHealth['db_version'] ?? 'Active' }})</span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-slate-700/60 rounded-full h-1.5">
                            <div class="bg-blue-500 h-1.5 rounded-full" style="width: 100%"></div>
                        </div>
                    </div>

                    <!-- 3. App Environment -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-gray-600 dark:text-slate-300">App Environment</span>
                            <span class="text-amber-400 font-mono text-[11px] uppercase">{{ $serverHealth['app_env'] ?? app()->environment() }} [{{ !empty($serverHealth['app_debug']) ? 'Debug ON' : 'Production' }}]</span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-slate-700/60 rounded-full h-1.5">
                            <div class="bg-amber-400 h-1.5 rounded-full" style="width: 100%"></div>
                        </div>
                    </div>

                    <!-- 4. Database Connection -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-gray-600 dark:text-slate-300">Database Connection</span>
                            @if(!empty($serverHealth['db_connected']))
                                <span class="text-emerald-400 font-mono text-[11px] flex items-center gap-1">
                                    <i class="fa-solid fa-circle-check text-[10px]"></i>
                                    Connected ({{ $serverHealth['db_latency'] ?? 0 }}ms ping)
                                </span>
                            @else
                                <span class="text-rose-400 font-mono text-[11px] flex items-center gap-1">
                                    <i class="fa-solid fa-circle-xmark text-[10px]"></i>
                                    Disconnected
                                </span>
                            @endif
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-slate-700/60 rounded-full h-1.5">
                            <div class="{{ !empty($serverHealth['db_connected']) ? 'bg-emerald-500' : 'bg-rose-500' }} h-1.5 rounded-full" style="width: 100%"></div>
                        </div>
                    </div>

                    <!-- 5. Server CPU Load -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-gray-600 dark:text-slate-300">Server CPU Load</span>
                            <span class="font-mono text-[11px] {{ ($serverHealth['cpu_load'] ?? 0) > 85 ? 'text-rose-400' : (($serverHealth['cpu_load'] ?? 0) > 60 ? 'text-amber-400' : 'text-emerald-400') }}">
                                {{ $serverHealth['cpu_load'] ?? 0 }}%
                            </span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-slate-700/60 rounded-full h-1.5">
                            <div class="{{ ($serverHealth['cpu_load'] ?? 0) > 85 ? 'bg-rose-500' : (($serverHealth['cpu_load'] ?? 0) > 60 ? 'bg-amber-400' : 'bg-emerald-500') }} h-1.5 rounded-full transition-all duration-500" style="width: {{ min(100, max(5, $serverHealth['cpu_load'] ?? 0)) }}%"></div>
                        </div>
                    </div>

                    <!-- 6. Memory Usage -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-gray-600 dark:text-slate-300">Memory Usage</span>
                            <span class="text-purple-400 font-mono text-[11px]">
                                {{ $serverHealth['memory_used_mb'] ?? 0 }} MB / {{ $serverHealth['memory_limit_mb'] ?? 512 }} MB ({{ $serverHealth['memory_percent'] ?? 0 }}%)
                            </span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-slate-700/60 rounded-full h-1.5">
                            <div class="bg-purple-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ min(100, max(5, $serverHealth['memory_percent'] ?? 0)) }}%"></div>
                        </div>
                    </div>

                    <!-- 7. Disk & Storage Health -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-gray-600 dark:text-slate-300">Server Health & Disk</span>
                            <span class="text-sky-400 font-mono text-[11px]">
                                {{ $serverHealth['disk_free_gb'] ?? 0 }} GB Free ({{ $serverHealth['disk_used_percent'] ?? 0 }}% used)
                            </span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-slate-700/60 rounded-full h-1.5">
                            <div class="bg-sky-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ min(100, max(5, $serverHealth['disk_used_percent'] ?? 0)) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-5 pt-3.5 border-t border-gray-100 dark:border-slate-700/60 flex items-center justify-between text-xs text-gray-400">
                <span class="flex items-center gap-1.5">
                    <i class="fa-solid fa-shield-halved text-amber-400 text-[11px]"></i>
                    {{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} Core Framework
                </span>
                <span class="font-mono text-[11px]">v11.0-Enterprise ({{ $serverHealth['php_arch'] ?? '64-bit' }})</span>
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- Bottom Tables Row: Live Platform Transactions & Recent Logs -->
    @if($canViewTransactions || $canManageLogs || $isSuper)
    <div class="grid grid-cols-1 {{ ($canViewTransactions && ($canManageLogs || $isSuper)) ? 'lg:grid-cols-2' : 'lg:grid-cols-1' }} gap-6">
        @if($canViewTransactions)
        <!-- Live Recent Transactions -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between">
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-bolt text-amber-400"></i>
                    <span>Live Platform Transactions</span>
                </h3>
                <a href="{{ route('admin.deposits') }}" class="text-xs text-amber-500 font-bold hover:underline">View All →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                            <th class="px-4 py-3">Player</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                        @forelse($recentTransactions as $tx)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                                <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">
                                    {{ $tx->user->username ?? 'Unknown' }}
                                </td>
                                <td class="px-4 py-3 capitalize">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tx->type == 'deposit' ? 'bg-emerald-500/10 text-emerald-400' : ($tx->type == 'withdrawal' ? 'bg-rose-500/10 text-rose-400' : 'bg-blue-500/10 text-blue-400') }}">
                                        {{ $tx->type }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono font-bold {{ $tx->type == 'deposit' ? 'text-emerald-500' : ($tx->type == 'withdrawal' ? 'text-rose-500' : 'text-gray-200') }}">
                                    ৳ {{ number_format($tx->amount, 2) }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold {{ $tx->status == 'completed' ? 'bg-emerald-400/10 text-emerald-400' : 'bg-amber-400/10 text-amber-400' }}">
                                        {{ ucfirst($tx->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-gray-400 text-xs">No recent transactions recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($canManageLogs || $isSuper)
        <!-- Recent System Audit Trail -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between">
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-blue-400"></i>
                    <span>Recent System Audit Trail</span>
                </h3>
                <a href="{{ route('admin.logs.index') }}" class="text-xs text-amber-500 font-bold hover:underline">View All Logs →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                            <th class="px-4 py-3">Admin</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-4 py-3">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                        @forelse($auditLogs as $log)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                                <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">
                                    {{ $log->admin->name ?? 'System Admin' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 bg-amber-400/10 text-amber-500 font-semibold rounded-md border border-amber-400/20 text-[10px]">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-gray-400 font-mono text-[11px]">{{ $log->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-gray-400 text-xs">No recent admin logs recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
    @endif

    {{-- Fallback Welcome Panel if all financial and management sections are hidden for staff --}}
    @if(!$canManageUsers && !$canManageAgents && !$canViewFinancials && !$canManageDeposits && !$canManageWithdrawals)
    <div class="bg-white dark:bg-slate-800 p-8 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm text-center my-6">
        <div class="w-16 h-16 rounded-3xl bg-amber-400/10 text-amber-500 mx-auto flex items-center justify-center text-2xl mb-4">
            <i class="fa-solid fa-shield-cat"></i>
        </div>
        <h3 class="text-lg font-bold text-gray-900 dark:text-white">স্টাফ ড্যাশবোর্ডে স্বাগতম</h3>
        <p class="text-xs text-gray-500 dark:text-slate-400 max-w-md mx-auto mt-1 mb-6">
            আপনার অ্যাকাউন্টের রোল অনুযায়ী অনুমোদিত মডিউলগুলোতে প্রবেশ করতে নিচের শর্টকাটগুলো ব্যবহার করুন অথবা বাম পাশের সাইডবার মেনু দেখুন।
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3">
            @if($canManageGames)
            <a href="{{ route('admin.games.index') }}" class="px-4 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                <i class="fa-solid fa-gamepad"></i>
                <span>Manage Games</span>
            </a>
            @endif
            @if($adminAuthUser && $adminAuthUser->hasPermission('manage_promotions'))
            <a href="{{ route('admin.promotions.index') }}" class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                <i class="fa-solid fa-bullhorn"></i>
                <span>Promotions</span>
            </a>
            @endif
            @if($adminAuthUser && $adminAuthUser->hasPermission('manage_vouchers'))
            <a href="{{ route('admin.vouchers.index') }}" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                <i class="fa-solid fa-ticket"></i>
                <span>Vouchers</span>
            </a>
            @endif
            @if($adminAuthUser && $adminAuthUser->hasPermission('manage_media'))
            <a href="{{ route('admin.media.index') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                <i class="fa-solid fa-images"></i>
                <span>Media Manager</span>
            </a>
            @endif
        </div>
    </div>
    @endif

@endsection

@push('scripts')
<script>
    @if($canManageUsers || $canViewFinancials)
    function topBalanceLeaderboard() {
        return {
            players: @json($topBalancePlayersFormatted ?? []),
            loading: false,
            lastUpdated: '{{ now('Asia/Dhaka')->format('h:i:s A') }}',
            timer: null,
            fetchTopPlayers: function() {
                var self = this;
                self.loading = true;
                fetch('{{ route('admin.api.top-balance-players') }}', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    self.loading = false;
                    if (res && res.success && res.players) {
                        self.players = res.players;
                        self.lastUpdated = res.timestamp || new Date().toLocaleTimeString();
                    }
                })
                .catch(function(err) {
                    self.loading = false;
                    console.error('Leaderboard poll error:', err);
                });
            },
            init: function() {
                var self = this;
                self.timer = setInterval(function() {
                    self.fetchTopPlayers();
                }, 5000);
            }
        };
    }
    @endif

    document.addEventListener("DOMContentLoaded", function() {
        const chartCanvas = document.getElementById('revenueChart');
        if (chartCanvas) {
            const ctx = chartCanvas.getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($months ?? ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun']) !!},
                    datasets: [
                        {
                            label: 'Deposits (BDT)',
                            data: {!! json_encode($monthlyDeposits ?? [0, 0, 0, 0, 0, 0]) !!},
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Withdrawals (BDT)',
                            data: {!! json_encode($monthlyWithdrawals ?? [0, 0, 0, 0, 0, 0]) !!},
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            fill: true,
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: '#94a3b8' } }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } },
                        y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } }
                    }
                }
            });
        }
    });
</script>
@endpush
