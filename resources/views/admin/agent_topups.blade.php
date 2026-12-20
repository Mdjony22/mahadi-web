@extends('layouts.admin')

@section('title', 'Agent Top-Up History')
@section('page_title', '🔄 Agent Top-Up & Transaction History')
@section('page_description', 'View, filter, and monitor all agent top-up logs, player funding transactions, commissions, and balance adjustments.')

@section('content')
<div class="space-y-6">

    <!-- KPI Stat Summary Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Agent Top-Ups -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Agent Top-Ups</span>
                <div class="text-xl sm:text-2xl font-black text-emerald-500 mt-1">৳ {{ number_format($stats['total_topup'] ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-emerald-400 font-semibold mt-0.5">Cumulative Player Top-Ups</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-circle-arrow-down"></i>
            </div>
        </div>

        <!-- Total Agent Cash Outs (Withdrawals) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Cash Out (Withdraw)</span>
                <div class="text-xl sm:text-2xl font-black text-rose-500 mt-1">৳ {{ number_format($stats['total_withdraw'] ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-rose-400 font-semibold mt-0.5">Today: ৳ {{ number_format($stats['today_withdraw'] ?? 0, 2) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-circle-arrow-up"></i>
            </div>
        </div>

        <!-- Total Agent Commission -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Agent Earnings</span>
                <div class="text-xl sm:text-2xl font-black text-amber-500 mt-1">৳ {{ number_format($stats['total_commission'] ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-amber-400 font-semibold mt-0.5">Agent Commission Distributed</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-hand-holding-dollar"></i>
            </div>
        </div>

        <!-- Total Transactions Count -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Transactions</span>
                <div class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total_count'] ?? 0) }}</div>
                <div class="text-[10px] sm:text-[11px] text-gray-400 font-semibold mt-0.5">Today Top-Up: ৳ {{ number_format($stats['today_topup'] ?? 0, 2) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-list-check"></i>
            </div>
        </div>
    </div>

    <!-- Quick Filter Tabs -->
    <div class="flex items-center gap-2 p-1.5 bg-gray-100 dark:bg-slate-900 rounded-2xl w-fit flex-wrap">
        <a href="{{ route('admin.agent-topups', array_merge(request()->except(['type', 'page']), ['type' => 'all'])) }}" 
           class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 {{ (!request('type') || request('type') === 'all') ? 'bg-amber-400 text-slate-950 shadow-sm' : 'text-gray-600 dark:text-slate-400 hover:text-white' }}">
            <i class="fa-solid fa-list"></i>
            <span>All Transactions (সকল)</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ (!request('type') || request('type') === 'all') ? 'bg-slate-950/20 text-slate-950' : 'bg-slate-800 text-gray-300' }}">{{ $filteredSummary['total_count'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.agent-topups', array_merge(request()->except(['type', 'page']), ['type' => 'deposit'])) }}" 
           class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 {{ request('type') === 'deposit' ? 'bg-emerald-500 text-white shadow-sm' : 'text-gray-600 dark:text-slate-400 hover:text-emerald-400' }}">
            <i class="fa-solid fa-circle-arrow-down"></i>
            <span>Top-Up (ডিপোজিট)</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ request('type') === 'deposit' ? 'bg-white/20 text-white' : 'bg-emerald-500/10 text-emerald-400' }}">{{ $filteredSummary['topup_count'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.agent-topups', array_merge(request()->except(['type', 'page']), ['type' => 'withdraw'])) }}" 
           class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 {{ request('type') === 'withdraw' ? 'bg-rose-500 text-white shadow-sm' : 'text-gray-600 dark:text-slate-400 hover:text-rose-400' }}">
            <i class="fa-solid fa-circle-arrow-up"></i>
            <span>Cash Out (উইথড্র)</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ request('type') === 'withdraw' ? 'bg-white/20 text-white' : 'bg-rose-500/10 text-rose-400' }}">{{ $filteredSummary['withdraw_count'] ?? 0 }}</span>
        </a>
    </div>

    <!-- Filters & Search Bar -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <form method="GET" action="{{ route('admin.agent-topups') }}" class="flex flex-wrap items-center gap-3">
            <!-- Search Field -->
            <div class="flex-1 min-w-[220px]">
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search Agent Name, Code, Username, Player..." 
                       class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3.5 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <!-- Type Selector -->
            <div class="w-full sm:w-auto">
                <select name="type" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="all" {{ request('type') == 'all' || !request('type') ? 'selected' : '' }}>All Transaction Types</option>
                    <option value="deposit" {{ request('type') == 'deposit' ? 'selected' : '' }}>Top-Up (Player Deposit)</option>
                    <option value="withdraw" {{ request('type') == 'withdraw' ? 'selected' : '' }}>Cash Out (Player Withdraw)</option>
                </select>
            </div>

            <!-- Date Filter -->
            <div class="w-full sm:w-auto">
                <select name="date" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="" {{ !request('date') ? 'selected' : '' }}>All Time</option>
                    <option value="today" {{ request('date') == 'today' ? 'selected' : '' }}>Today</option>
                    <option value="week" {{ request('date') == 'week' ? 'selected' : '' }}>This Week</option>
                    <option value="month" {{ request('date') == 'month' ? 'selected' : '' }}>This Month</option>
                </select>
            </div>

            <!-- Custom Date Range -->
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400" title="Start Date">
                <span class="text-xs text-gray-400">to</span>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400" title="End Date">
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs rounded-xl shadow-sm transition flex items-center gap-1.5">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>Filter</span>
                </button>
                @if(request()->anyFilled(['search', 'type', 'date', 'start_date', 'end_date']))
                    <a href="{{ route('admin.agent-topups') }}" class="px-3 py-2.5 bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-gray-300 font-bold text-xs rounded-xl hover:bg-gray-300 dark:hover:bg-slate-600 transition">
                        Clear
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Filtered Summary Banner (ফিল্টার করা লেনদেনের সারাংশ) -->
    @if(isset($filteredSummary))
        <div class="bg-white dark:bg-slate-800 p-4 sm:p-5 rounded-2xl border border-amber-500/20 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-100 dark:border-slate-700/60 pb-3 mb-4">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse"></span>
                    <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-amber-400"></i>
                        <span>ফিল্টার করা লেনদেনের সারাংশ (Filtered Summary)</span>
                    </h4>
                </div>
                <div class="text-xs text-gray-500 dark:text-slate-400">
                    ফিল্টারে প্রাপ্ত রেকর্ড: <strong class="text-gray-900 dark:text-white">{{ number_format($filteredSummary['total_count']) }}</strong> টি
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <!-- Total Filtered Count -->
                <div class="bg-gray-50 dark:bg-slate-900/70 p-3.5 rounded-xl border border-gray-200 dark:border-slate-700 shadow-sm">
                    <span class="text-[10px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider block">মোট লেনদেন (Count)</span>
                    <div class="text-lg font-black text-gray-900 dark:text-white mt-1">
                        {{ number_format($filteredSummary['total_count']) }} <span class="text-xs font-normal text-gray-400">টি</span>
                    </div>
                </div>

                <!-- Total Filtered Top-Up (Deposit) -->
                <div class="bg-emerald-500/5 dark:bg-emerald-500/10 p-3.5 rounded-xl border border-emerald-500/25 shadow-sm">
                    <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider block">টপ-আপ (Deposit)</span>
                    <div class="text-lg font-black text-emerald-500 mt-1 font-mono">
                        ৳ {{ number_format($filteredSummary['topup_amount'], 2) }}
                    </div>
                    <span class="text-[10px] text-gray-400 mt-0.5 block">{{ number_format($filteredSummary['topup_count']) }} টি সফল টপ-আপ</span>
                </div>

                <!-- Total Filtered Cashout (Withdraw) -->
                <div class="bg-rose-500/5 dark:bg-rose-500/10 p-3.5 rounded-xl border border-rose-500/25 shadow-sm">
                    <span class="text-[10px] font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wider block">ক্যাশআউট (Cash Out)</span>
                    <div class="text-lg font-black text-rose-500 mt-1 font-mono">
                        ৳ {{ number_format($filteredSummary['withdraw_amount'], 2) }}
                    </div>
                    <span class="text-[10px] text-gray-400 mt-0.5 block">{{ number_format($filteredSummary['withdraw_count']) }} টি ক্যাশআউট</span>
                </div>

                <!-- Total Filtered Commission -->
                <div class="bg-amber-500/5 dark:bg-amber-500/10 p-3.5 rounded-xl border border-amber-500/25 shadow-sm">
                    <span class="text-[10px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider block">এজেন্ট কমিশন (Commission)</span>
                    <div class="text-lg font-black text-amber-500 mt-1 font-mono">
                        ৳ {{ number_format($filteredSummary['total_commission'], 2) }}
                    </div>
                    <span class="text-[10px] text-gray-400 mt-0.5 block">কমিশন বিতরণ</span>
                </div>

                <!-- Net Volume (Flow) -->
                <div class="bg-blue-500/5 dark:bg-blue-500/10 p-3.5 rounded-xl border border-blue-500/25 shadow-sm col-span-2 sm:col-span-1">
                    <span class="text-[10px] font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider block">নেট ভলিউম (Net Volume)</span>
                    <div class="text-lg font-black font-mono mt-1 {{ $filteredSummary['net_volume'] >= 0 ? 'text-blue-500' : 'text-rose-500' }}">
                        ৳ {{ number_format($filteredSummary['net_volume'], 2) }}
                    </div>
                    <span class="text-[10px] text-gray-400 mt-0.5 block">টপ-আপ — ক্যাশআউট</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Agent Top-Up History Table Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <h3 class="font-bold text-gray-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                <i class="fa-solid fa-list-ul text-amber-400"></i>
                <span>Agent Top-Up & Transaction Logs</span>
            </h3>
            <span class="text-xs text-gray-500 dark:text-slate-400 font-medium">Showing {{ $transactions->firstItem() ?? 0 }} - {{ $transactions->lastItem() ?? 0 }} of {{ $transactions->total() }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[750px]">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-5 py-3.5">#ID / Date</th>
                        <th class="px-5 py-3.5">Agent Info</th>
                        <th class="px-5 py-3.5">Type</th>
                        <th class="px-5 py-3.5">Target Player / Note</th>
                        <th class="px-5 py-3.5">Amount (পরিমাণ)</th>
                        <th class="px-5 py-3.5">Commission</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($transactions as $txn)
                        @php
                            $agentInfo = $txn->agent_details;
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30 transition">
                            <!-- #ID & Date -->
                            <td class="px-5 py-3.5">
                                <div class="font-mono font-bold text-gray-900 dark:text-white text-xs">#{{ $txn->id }}</div>
                                <div class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5">
                                    {{ $txn->created_at->format('d M Y, h:i A') }}
                                </div>
                            </td>

                            <!-- Agent Info -->
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-amber-400/10 text-amber-500 flex items-center justify-center font-bold text-xs shrink-0">
                                        <i class="fa-solid fa-user-gear"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                            <span>{{ $agentInfo->name }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-400/20 text-amber-400">
                                                {{ $agentInfo->code }}
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-gray-400 dark:text-slate-400 flex items-center gap-2 mt-0.5">
                                            <span>{{ $agentInfo->username }}</span>
                                            @if($agentInfo->phone !== 'N/A')
                                                <span>• {{ $agentInfo->phone }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Type -->
                            <td class="px-5 py-3.5">
                                @if($txn->type === 'deposit')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                                        <i class="fa-solid fa-arrow-down-long"></i> Top-Up (Deposit)
                                    </span>
                                @elseif($txn->type === 'withdraw')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                        <i class="fa-solid fa-arrow-up-long"></i> Cashout (Withdraw)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20">
                                        <i class="fa-solid fa-repeat"></i> {{ ucfirst($txn->type) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Target Player / Identifier -->
                            <td class="px-5 py-3.5">
                                @php
                                    $targetPlayer = !str_contains(strtolower($txn->target_user_identifier), 'admin') 
                                        ? \App\Models\Player::where('username', $txn->target_user_identifier)->first() 
                                        : null;
                                @endphp
                                <div class="font-medium text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                                    @if(str_contains(strtolower($txn->target_user_identifier), 'admin'))
                                        <i class="fa-solid fa-shield-halved text-blue-400 text-xs"></i>
                                        <span>{{ $txn->target_user_identifier }}</span>
                                    @else
                                        <i class="fa-solid fa-user text-gray-400 text-xs"></i>
                                        <span>{{ $targetPlayer ? ($targetPlayer->name ?: $targetPlayer->username) : ($txn->target_user_identifier ?? 'System') }}</span>
                                    @endif
                                </div>
                                @if($targetPlayer)
                                    <div class="text-[11px] font-mono font-bold text-amber-500 flex items-center gap-1 mt-0.5">
                                        <span class="text-gray-400 font-normal">Player ID:</span>
                                        <span class="bg-amber-400/10 px-1.5 py-0.5 rounded text-amber-600 dark:text-amber-400">
                                            {{ $targetPlayer->player_id ?: ('Lak' . str_pad($targetPlayer->id, 4, '0', STR_PAD_LEFT)) }}
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <!-- Amount -->
                            <td class="px-5 py-3.5">
                                @if($txn->type === 'deposit')
                                    <span class="font-black text-emerald-500 text-sm font-mono">
                                        +৳ {{ number_format($txn->amount, 2) }}
                                    </span>
                                @elseif($txn->type === 'withdraw')
                                    <span class="font-black text-rose-500 text-sm font-mono">
                                        -৳ {{ number_format($txn->amount, 2) }}
                                    </span>
                                @else
                                    <span class="font-black text-gray-900 dark:text-white text-sm font-mono">
                                        ৳ {{ number_format($txn->amount, 2) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Commission -->
                            <td class="px-5 py-3.5">
                                @if($txn->commission > 0)
                                    <span class="font-bold text-amber-500 text-xs">
                                        +৳ {{ number_format($txn->commission, 2) }}
                                    </span>
                                @else
                                    <span class="text-gray-400 text-xs">৳ 0.00</span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    <i class="fa-solid fa-circle-check text-[9px]"></i> Success
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-400 dark:text-slate-500">
                                <div class="w-12 h-12 rounded-full bg-gray-100 dark:bg-slate-700/50 flex items-center justify-center mx-auto mb-3 text-lg">
                                    <i class="fa-solid fa-inbox"></i>
                                </div>
                                <p class="font-semibold text-sm">No Agent Top-Up transactions found.</p>
                                <p class="text-xs mt-1">Transactions will appear here when agents top up player balances.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Bottom Filtered Summary Strip -->
        @if(isset($filteredSummary))
            <div class="px-6 py-3.5 bg-gray-50/80 dark:bg-slate-900/60 border-t border-gray-100 dark:border-slate-700/60 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    <span class="font-bold text-gray-700 dark:text-slate-300">Filtered Totals:</span>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-4 font-mono font-bold text-xs">
                    <span class="text-gray-500 dark:text-slate-400">Records: <strong class="text-gray-900 dark:text-white">{{ number_format($filteredSummary['total_count']) }}</strong></span>
                    <span class="text-emerald-500">Top-Up: <strong>৳ {{ number_format($filteredSummary['topup_amount'], 2) }}</strong></span>
                    <span class="text-rose-400">Cash Out: <strong>৳ {{ number_format($filteredSummary['withdraw_amount'], 2) }}</strong></span>
                    <span class="text-amber-500">Commission: <strong>৳ {{ number_format($filteredSummary['total_commission'], 2) }}</strong></span>
                    <span class="{{ $filteredSummary['net_volume'] >= 0 ? 'text-blue-400' : 'text-rose-400' }}">Net: <strong>৳ {{ number_format($filteredSummary['net_volume'], 2) }}</strong></span>
                </div>
            </div>
        @endif

        <!-- Pagination -->
        @if($transactions->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-slate-700/60 bg-gray-50/50 dark:bg-slate-900/30">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
