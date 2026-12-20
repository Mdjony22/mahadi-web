@extends('layouts.agent')

@section('title', 'Player Top-Ups')
@section('page_title', 'Player Top-Up Operations')
@section('page_description', 'View, filter, and process player wallet top-up deposits.')

@section('page_actions')
<button type="button" @click="processModal = true" class="w-full sm:w-auto px-4 sm:px-5 py-2.5 sm:py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs rounded-xl sm:rounded-2xl shadow-lg shadow-blue-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
    <svg class="w-4 h-4 text-yellow-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
    </svg>
    <span>Instant Player Top-Up</span>
</button>
@endsection

@section('content')
<div x-data="{ 
    processModal: false, 
    trxType: 'deposit', 
    targetUser: '', 
    amount: null,
    playerTopupMin: {{ (float)\App\Models\Setting::get('player_topup_min_amount', 50) }},
    playerTopupMax: {{ (float)\App\Models\Setting::get('player_topup_max_amount', 50000) }},
    agentMainBalance: {{ (float)($agentBalance ?? 0) }},
    commissionRate: {{ (float)($commissionRate ?? 5.0) }},
    getQuickPills() {
        const defaults = [100, 500, 1000, 2000, 5000, 10000, 25000, 50000];
        let pills = defaults.filter(a => a >= this.playerTopupMin && a <= this.playerTopupMax);
        if (!pills.includes(this.playerTopupMin)) pills.unshift(this.playerTopupMin);
        if (!pills.includes(this.playerTopupMax)) pills.push(this.playerTopupMax);
        return pills.sort((a, b) => a - b);
    }
}" @open-process-modal.window="processModal = true" class="space-y-4 sm:space-y-6">

    <!-- KPI Summary Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        
        <!-- 1. Total Deposits Credited -->
        <div class="bg-[#151c2e] p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-800/80 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Total Deposits Credited</div>
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center justify-center text-sm font-bold">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 5L5 19m0 0h10M5 19V9"/>
                    </svg>
                </div>
            </div>
            <div class="text-xl sm:text-2xl font-black text-emerald-400 font-mono">৳ {{ number_format($totalDeposits, 2) }}</div>
            <div class="mt-2 text-[10px] sm:text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>Player Wallet Credits</span>
                <span class="text-emerald-400 font-bold">Top-Ups</span>
            </div>
        </div>

        <!-- 2. Total Cashouts Processed -->
        <div class="bg-[#151c2e] p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-800/80 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Total Cashouts Processed</div>
                <div class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/20 flex items-center justify-center text-sm font-bold">
                    <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 19L19 5m0 0H9m10 0v10"/>
                    </svg>
                </div>
            </div>
            <div class="text-xl sm:text-2xl font-black text-rose-400 font-mono">৳ {{ number_format($totalWithdraws, 2) }}</div>
            <div class="mt-2 text-[10px] sm:text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>Player Withdrawals</span>
                <span class="text-rose-400 font-bold">Payouts</span>
            </div>
        </div>

        <!-- 3. Total Agent Commission -->
        <div class="bg-[#151c2e] p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-800/80 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Total Agent Commission</div>
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20 flex items-center justify-center text-sm font-bold">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="text-xl sm:text-2xl font-black text-amber-400 font-mono">৳ {{ number_format($totalCommission, 2) }}</div>
            <div class="mt-2 text-[10px] sm:text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>Today: <strong class="text-emerald-400 font-mono">৳{{ number_format($todayCommission ?? 0, 2) }}</strong></span>
                <span class="text-amber-400 font-bold">{{ $commissionRate }}% Rate</span>
            </div>
        </div>

        <!-- 4. Agent Usable Balance -->
        <div class="bg-[#151c2e] p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-800/80 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Main Usable Balance</div>
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-400 border border-blue-500/20 flex items-center justify-center text-sm font-bold">
                    <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
            </div>
            <div class="text-xl sm:text-2xl font-black text-white font-mono">৳ {{ number_format($agentBalance ?? 0, 2) }}</div>
            <div class="mt-2 text-[10px] sm:text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>Working Limit</span>
                <a href="{{ route('agent.deposit') }}" class="text-blue-400 font-bold hover:underline">+ Deposit</a>
            </div>
        </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="bg-[#151c2e] p-3 sm:p-4 rounded-2xl sm:rounded-3xl border border-slate-800/80 shadow-xl">
        <form action="{{ route('agent.transactions') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            
            <!-- Type Filter -->
            <div class="sm:col-span-3">
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Transaction Type</label>
                <select name="type" onchange="this.form.submit()" class="w-full bg-[#0e1320] border border-slate-800 text-xs text-white rounded-xl px-3 py-2.5 focus:outline-none focus:border-blue-500">
                    <option value="">All Operations</option>
                    <option value="deposit" {{ request('type') === 'deposit' ? 'selected' : '' }}>Deposit Top-Up</option>
                    <option value="withdraw" {{ request('type') === 'withdraw' ? 'selected' : '' }}>Withdraw Cashout</option>
                    <option value="admin_adjustment" {{ request('type') === 'admin_adjustment' ? 'selected' : '' }}>Admin Adjustment</option>
                </select>
            </div>

            <!-- Date Filter -->
            <div class="sm:col-span-3">
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Time Period</label>
                <select name="date" onchange="this.form.submit()" class="w-full bg-[#0e1320] border border-slate-800 text-xs text-white rounded-xl px-3 py-2.5 focus:outline-none focus:border-blue-500">
                    <option value="">All Time</option>
                    <option value="today" {{ request('date') === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="week" {{ request('date') === 'week' ? 'selected' : '' }}>This Week</option>
                    <option value="month" {{ request('date') === 'month' ? 'selected' : '' }}>This Month</option>
                </select>
            </div>

            <!-- Search Input -->
            <div class="sm:col-span-4">
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Search Player</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Player username or ID..." class="w-full bg-[#0e1320] border border-slate-800 text-xs text-white rounded-xl pl-9 pr-4 py-2.5 focus:outline-none focus:border-blue-500">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="sm:col-span-2 flex items-end gap-2 pt-1 sm:pt-4">
                <button type="submit" class="flex-1 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold transition">
                    Filter
                </button>
                @if(request()->hasAny(['type', 'date', 'search', 'start_date', 'end_date']))
                    <a href="{{ route('agent.transactions') }}" class="px-3 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold transition flex items-center justify-center" title="Reset Filters">
                        <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Filtered Summary Banner (ফিল্টার করা লেনদেনের সারাংশ) -->
    @if(isset($filteredSummary))
        <div class="bg-[#151c2e] p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-blue-500/20 shadow-xl">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-800/80 pb-3 mb-4">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-400 animate-pulse"></span>
                    <h4 class="text-xs sm:text-sm font-black text-white uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-blue-400"></i>
                        <span>ফিল্টার করা লেনদেনের সারাংশ (Filtered Summary)</span>
                    </h4>
                </div>
                <div class="text-xs text-slate-400 font-mono">
                    ফিল্টারে প্রাপ্ত রেকর্ড: <strong class="text-white">{{ number_format($filteredSummary['total_count']) }}</strong> টি
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <!-- Total Filtered Count -->
                <div class="bg-[#0e1320] p-3.5 rounded-xl border border-slate-800 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">মোট লেনদেন (Count)</span>
                    <div class="text-lg font-black text-white mt-1 font-mono">
                        {{ number_format($filteredSummary['total_count']) }} <span class="text-xs font-normal text-slate-500">টি</span>
                    </div>
                </div>

                <!-- Total Filtered Top-Up (Deposit) -->
                <div class="bg-emerald-500/10 p-3.5 rounded-xl border border-emerald-500/20 shadow-sm">
                    <span class="text-[10px] font-bold text-emerald-400 uppercase tracking-wider block">টপ-আপ (Deposit)</span>
                    <div class="text-lg font-black text-emerald-400 mt-1 font-mono">
                        ৳ {{ number_format($filteredSummary['topup_amount'], 2) }}
                    </div>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ number_format($filteredSummary['topup_count']) }} টি সফল ডিপোজিট</span>
                </div>

                <!-- Total Filtered Cashout (Withdraw) -->
                <div class="bg-rose-500/10 p-3.5 rounded-xl border border-rose-500/20 shadow-sm">
                    <span class="text-[10px] font-bold text-rose-400 uppercase tracking-wider block">ক্যাশআউট (Cash Out)</span>
                    <div class="text-lg font-black text-rose-400 mt-1 font-mono">
                        ৳ {{ number_format($filteredSummary['withdraw_amount'], 2) }}
                    </div>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ number_format($filteredSummary['withdraw_count']) }} টি ক্যাশআউট</span>
                </div>

                <!-- Filtered Commission Earned -->
                <div class="bg-amber-500/10 p-3.5 rounded-xl border border-amber-500/20 shadow-sm">
                    <span class="text-[10px] font-bold text-amber-400 uppercase tracking-wider block">অর্জিত কমিশন (Earned)</span>
                    <div class="text-lg font-black text-amber-400 mt-1 font-mono">
                        ৳ {{ number_format($filteredSummary['total_commission'], 2) }}
                    </div>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">ফিল্টার ভলিউম কমিশন</span>
                </div>

                <!-- Net Volume Flow -->
                <div class="col-span-2 sm:col-span-1 bg-blue-500/10 p-3.5 rounded-xl border border-blue-500/20 shadow-sm">
                    <span class="text-[10px] font-bold text-blue-400 uppercase tracking-wider block">নেট ভলিউম (Net Flow)</span>
                    <div class="text-lg font-black {{ $filteredSummary['net_volume'] >= 0 ? 'text-blue-400' : 'text-rose-400' }} mt-1 font-mono">
                        ৳ {{ number_format($filteredSummary['net_volume'], 2) }}
                    </div>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">টপ-আপ — ক্যাশআউট</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Desktop Table & Mobile Cards -->
    <div class="bg-[#151c2e] rounded-2xl sm:rounded-3xl border border-slate-800/80 shadow-xl overflow-hidden">
        
        <!-- Table Header Bar -->
        <div class="p-4 sm:p-5 border-b border-slate-800/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-white tracking-wide">Operation Records</h3>
                <p class="text-[11px] text-slate-400">Total of {{ $transactions->total() }} transaction records found.</p>
            </div>
            <div class="text-xs text-slate-400 font-mono">
                Page {{ $transactions->currentPage() }} of {{ $transactions->lastPage() }}
            </div>
        </div>

        <!-- Table View for Desktop / Large Screens -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#0e1320] text-[10px] sm:text-[11px] uppercase font-bold text-slate-400 tracking-wider border-b border-slate-800">
                        <th class="px-4 sm:px-6 py-3.5">Ref ID</th>
                        <th class="px-4 sm:px-6 py-3.5">Player / Account</th>
                        <th class="px-4 sm:px-6 py-3.5">Type</th>
                        <th class="px-4 sm:px-6 py-3.5">Amount</th>
                        <th class="px-4 sm:px-6 py-3.5">Commission</th>
                        <th class="px-4 sm:px-6 py-3.5">Date & Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 text-xs">
                    @forelse($transactions as $trx)
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="px-4 sm:px-6 py-3.5 font-mono text-slate-400 text-[11px]">
                                <span class="px-2 py-1 bg-slate-900 rounded-lg border border-slate-800 font-bold text-slate-300">
                                    AGTRX-{{ $trx->id }}
                                </span>
                            </td>
                            <td class="px-4 sm:px-6 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg {{ $trx->isSystemAdjustment() ? 'bg-purple-500/10 text-purple-400 border border-purple-500/20' : ($trx->isCommissionConversion() ? 'bg-amber-500/10 text-amber-400 border border-amber-500/20' : 'bg-blue-500/10 text-blue-400 border border-blue-500/20') }} font-black text-xs flex items-center justify-center">
                                        @if($trx->isSystemAdjustment())
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                        @elseif($trx->isCommissionConversion())
                                            %
                                        @else
                                            {{ strtoupper(substr($trx->target_user_identifier ?? 'P', 0, 1)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-bold text-white">{{ $trx->isSystemAdjustment() ? 'Admin Balance Adjustment' : ($trx->resolved_player ? ($trx->resolved_player->name ?? $trx->resolved_player->username) : ($trx->target_user_identifier ?? 'Player')) }}</div>
                                        @if($trx->isSystemAdjustment())
                                            <div class="text-[10px] text-purple-400 font-mono font-bold">Reason: {{ $trx->system_adjustment_reason }}</div>
                                        @elseif($trx->isCommissionConversion())
                                            <div class="text-[10px] text-amber-400 font-mono font-bold">Commission Balance</div>
                                        @elseif($trx->resolved_player_id)
                                            <div class="text-[10px] text-blue-400 font-mono font-bold">Player ID: {{ $trx->resolved_player_id }}</div>
                                        @else
                                            <div class="text-[10px] text-slate-400 font-mono">{{ $trx->target_user_identifier }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 sm:px-6 py-3.5">
                                @if($trx->isSystemAdjustment())
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-purple-500/10 text-purple-400 border border-purple-500/20">
                                        <svg class="w-3 h-3 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                        <span>Admin Adjustment</span>
                                    </span>
                                @elseif($trx->isCommissionConversion())
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                        <span>Commission</span>
                                    </span>
                                @elseif($trx->type === 'deposit')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        <svg class="w-3 h-3 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 5L5 19m0 0h10M5 19V9"/>
                                        </svg>
                                        <span>Top-Up</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                        <svg class="w-3 h-3 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 19L19 5m0 0H9m10 0v10"/>
                                        </svg>
                                        <span>Cashout</span>
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 sm:px-6 py-3.5 font-mono font-bold {{ $trx->type === 'deposit' ? 'text-emerald-400' : 'text-rose-400' }}">
                                {{ $trx->type === 'deposit' ? '+' : '-' }}৳ {{ number_format($trx->amount, 2) }}
                            </td>
                            <td class="px-4 sm:px-6 py-3.5 font-mono font-bold text-[#00e676]">
                                @if($trx->isSystemAdjustment())<span class="text-slate-500 font-mono text-[11px]">—</span>@else+৳ {{ number_format($trx->commission, 2) }}@endif
                            </td>
                            <td class="px-4 sm:px-6 py-3.5 text-slate-400 font-mono text-[11px]">
                                {{ $trx->created_at ? $trx->created_at->format('d.m.Y / H:i:s') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-12 text-center text-slate-500 text-xs">
                                <div class="w-12 h-12 rounded-2xl bg-slate-950 flex items-center justify-center mx-auto mb-2 text-slate-600 text-xl">
                                    <svg class="w-6 h-6 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                </div>
                                <span>No transaction records found. Click "Instant Player Top-Up" to perform your first operation.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card List View (< md screens) -->
        <div class="md:hidden divide-y divide-slate-800/60">
            @forelse($transactions as $trx)
                <div class="p-4 hover:bg-slate-800/20 transition space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-xl {{ $trx->isSystemAdjustment() ? 'bg-purple-500/10 text-purple-400' : ($trx->isCommissionConversion() ? 'bg-amber-500/10 text-amber-400' : ($trx->type === 'deposit' ? 'bg-[#0d2a26] text-[#00e676]' : 'bg-[#2e1823] text-[#ff4b55]')) }} flex items-center justify-center text-xs font-bold">
                                @if($trx->isSystemAdjustment())
                                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                @elseif($trx->isCommissionConversion())
                                    %
                                @elseif($trx->type === 'deposit')
                                    <svg class="w-4 h-4 text-[#00e676]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 5L5 19m0 0h10M5 19V9"/>
                                    </svg>
                                @else
                                    <svg class="w-4 h-4 text-[#ff4b55]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 19L19 5m0 0H9m10 0v10"/>
                                    </svg>
                                @endif
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white font-mono">{{ $trx->isSystemAdjustment() ? 'Admin Balance Adjustment' : ($trx->resolved_player ? ($trx->resolved_player->name ?? $trx->resolved_player->username) : ($trx->target_user_identifier ?? 'Player')) }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">
                                    @if($trx->isSystemAdjustment())
                                        <span class="text-purple-400 font-bold">Admin Adjustment ({{ $trx->system_adjustment_reason }})</span>
                                    @elseif($trx->isCommissionConversion())
                                        <span class="text-amber-400 font-bold">Commission Balance</span>
                                    @elseif($trx->resolved_player_id)
                                        <span class="text-blue-400 font-bold">ID: {{ $trx->resolved_player_id }}</span>
                                    @else
                                        <span>{{ $trx->target_user_identifier }}</span>
                                    @endif
                                    • AGTRX-{{ $trx->id }}
                                </div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold font-mono {{ $trx->type === 'deposit' ? 'text-emerald-400' : 'text-rose-400' }}">
                                {{ $trx->type === 'deposit' ? '+' : '-' }}৳ {{ number_format($trx->amount, 2) }}
                            </div>
                            @if($trx->isSystemAdjustment())
                                <div class="text-[10px] text-slate-500 font-mono">Admin Action</div>
                            @else
                                <div class="text-[10px] text-[#00e676] font-mono font-bold">
                                    Comm: +৳{{ number_format($trx->commission, 2) }}
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono pt-1 border-t border-slate-800/40">
                        <span class="uppercase font-bold {{ $trx->isSystemAdjustment() ? 'text-purple-400' : ($trx->isCommissionConversion() ? 'text-amber-400' : ($trx->type === 'deposit' ? 'text-emerald-400' : 'text-rose-400')) }}">
                            {{ $trx->resolved_badge_label }}
                        </span>
                        <span>{{ $trx->created_at ? $trx->created_at->format('d.m.Y / H:i:s') : '—' }}</span>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-500 text-xs">
                    No transactions found. Click "Instant Player Top-Up" to start.
                </div>
            @endforelse
        </div>

        <!-- Bottom Filtered Summary Strip -->
        @if(isset($filteredSummary))
            <div class="px-4 sm:px-6 py-3.5 bg-[#0e1320] border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-blue-400 animate-pulse"></span>
                    <span class="font-bold text-slate-300">Filtered Totals:</span>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-4 font-mono font-bold text-xs">
                    <span class="text-slate-400">Records: <strong class="text-white">{{ number_format($filteredSummary['total_count']) }}</strong></span>
                    <span class="text-emerald-400">Top-Up: <strong>৳ {{ number_format($filteredSummary['topup_amount'], 2) }}</strong></span>
                    <span class="text-rose-400">Cash Out: <strong>৳ {{ number_format($filteredSummary['withdraw_amount'], 2) }}</strong></span>
                    <span class="text-amber-400">Commission: <strong>৳ {{ number_format($filteredSummary['total_commission'], 2) }}</strong></span>
                    <span class="{{ $filteredSummary['net_volume'] >= 0 ? 'text-blue-400' : 'text-rose-400' }}">Net: <strong>৳ {{ number_format($filteredSummary['net_volume'], 2) }}</strong></span>
                </div>
            </div>
        @endif

        <!-- Pagination -->
        @if($transactions->hasPages())
            <div class="px-4 sm:px-6 py-4 border-t border-slate-800/80 bg-[#0e1320]/40">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

    <!-- Quick Top-Up Modal -->
    <div x-show="processModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-3 sm:p-4">
        <div @click.away="processModal = false" class="bg-[#151c2e] rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 border border-slate-800 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-black text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-yellow-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span>Process Player Top-Up</span>
                </h3>
                <button type="button" @click="processModal = false" class="text-slate-400 hover:text-white cursor-pointer transition p-1 hover:bg-slate-800 rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>

            <form action="{{ route('agent.transaction.process') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="type" value="deposit">

                <!-- Agent Main Balance Status -->
                <div class="p-3.5 bg-[#0e1320] rounded-xl border border-slate-800 text-xs flex justify-between items-center">
                    <span class="text-slate-400">Your Main Usable Balance:</span>
                    <span class="font-black text-amber-400 font-mono">৳ {{ number_format($agentBalance ?? 0, 2) }}</span>
                </div>

                <!-- Target Player Identifier -->
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Target Player (Username, Phone, Email, or Player ID)</label>
                    <input type="text" name="target_user" x-model="targetUser" required placeholder="Enter player username, phone, or Player ID (e.g. LAK-000001)" class="w-full bg-[#0e1320] border border-slate-800 rounded-xl p-3 text-white text-xs focus:outline-none focus:border-blue-500">
                </div>

                <!-- Amount Input with Min/Max Control -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-400">Top-Up Amount (BDT)</label>
                        <div class="text-[10px] font-mono text-amber-400 font-bold bg-amber-500/10 border border-amber-500/20 px-2 py-0.5 rounded-full">
                            Limit: ৳<span x-text="playerTopupMin.toLocaleString()"></span> - ৳<span x-text="playerTopupMax.toLocaleString()"></span>
                        </div>
                    </div>
                    <input type="number" name="amount" x-model.number="amount" :min="playerTopupMin" :max="playerTopupMax" required placeholder="1000" class="w-full bg-[#0e1320] border border-slate-800 rounded-xl p-3 text-white text-base font-bold font-mono focus:outline-none focus:border-blue-500">
                    
                    <!-- Quick Amount Pills -->
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <template x-for="amt in getQuickPills()" :key="amt">
                            <button type="button" @click="amount = amt" class="px-2.5 py-1 bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 border border-blue-500/20 rounded-lg text-[11px] font-bold transition font-mono" x-text="'+৳' + amt.toLocaleString()"></button>
                        </template>
                    </div>

                    <!-- Limit Validation Alert -->
                    <div x-show="amount && (amount < playerTopupMin || amount > playerTopupMax)" x-cloak class="mt-2 text-[11px] font-bold text-rose-400 bg-rose-500/10 border border-rose-500/20 rounded-xl p-2 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>Amount must be between ৳<span x-text="playerTopupMin"></span> and ৳<span x-text="playerTopupMax"></span></span>
                    </div>
                </div>

                <!-- Commission Preview Box -->
                <div class="p-3.5 bg-[#0e1320] rounded-xl border border-slate-800 text-xs space-y-1.5">
                    <div class="flex justify-between text-slate-400">
                        <span>Commission Rate:</span>
                        <span class="font-bold text-white font-mono">{{ $commissionRate }}%</span>
                    </div>
                    <div class="flex justify-between text-emerald-400 font-bold">
                        <span>Commission Earned (Added to Comm Balance):</span>
                        <span class="font-mono">৳ <span x-text="(((amount || 0) * commissionRate) / 100).toFixed(2)"></span></span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="processModal = false" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-500/20 transition cursor-pointer">
                        Confirm & Process Top-Up
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
