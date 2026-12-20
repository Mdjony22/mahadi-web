@extends('layouts.admin')

@section('title', 'Agent Financial History & Commission Ledger')
@section('page_title', '📊 Agent Financial History & Commission Ledger')
@section('page_description', 'Detailed financial audit trail of agent player top-ups, cashouts, working capital purchases, commission conversions, and manual deductions.')

@section('content')
<div class="space-y-6">

    <!-- KPI Stat Summary Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Top-Ups -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Player Top-Ups</span>
                <div class="text-xl sm:text-2xl font-black text-emerald-500 mt-1">৳ {{ number_format($totalTopup ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-emerald-400 font-semibold mt-0.5">Today: ৳ {{ number_format($todayTopup ?? 0, 2) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-money-bill-transfer"></i>
            </div>
        </div>

        <!-- Total Agent Earnings / Commission -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Commission Earned</span>
                <div class="text-xl sm:text-2xl font-black text-amber-500 mt-1">৳ {{ number_format($totalCommission ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-amber-400 font-semibold mt-0.5">Today: ৳ {{ number_format($todayCommission ?? 0, 2) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>

        <!-- Agent Capital Purchases (Deposits) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Working Capital Purchases</span>
                <div class="text-xl sm:text-2xl font-black text-blue-500 mt-1">৳ {{ number_format($totalPurchases ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-blue-400 font-semibold mt-0.5">Today: ৳ {{ number_format($todayPurchases ?? 0, 2) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-building-columns"></i>
            </div>
        </div>

        <!-- Conversions & Deductions -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Converted vs Deducted</span>
                <div class="text-lg sm:text-xl font-black text-purple-400 mt-1">৳ {{ number_format($totalConverted ?? 0, 0) }}</div>
                <div class="text-[10px] sm:text-[11px] text-rose-400 font-semibold mt-0.5">Deducted: ৳ {{ number_format($totalDeducted ?? 0, 2) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-scale-balanced"></i>
            </div>
        </div>
    </div>

    <!-- Filters & Search Bar -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <form method="GET" action="{{ route('admin.agents.financial-history') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <!-- Search Field -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 mb-1">Search Identifier / Note</label>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Agent name, username, player, or note..." 
                       class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3.5 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <!-- Agent Selector -->
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 mb-1">Select Agent</label>
                <select name="agent_id" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="">All Agents</option>
                    @foreach($allAgents as $ag)
                        <option value="{{ $ag->id }}" {{ (string)request('agent_id') === (string)$ag->id ? 'selected' : '' }}>
                            {{ $ag->name }} ({{ $ag->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Transaction Type -->
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 mb-1">Type</label>
                <select name="type" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="all" {{ request('type') == 'all' || !request('type') ? 'selected' : '' }}>All Types</option>
                    <option value="topup" {{ request('type') == 'topup' ? 'selected' : '' }}>Player Top-Up</option>
                    <option value="withdraw" {{ request('type') == 'withdraw' ? 'selected' : '' }}>Player Cashout</option>
                    <option value="conversion" {{ request('type') == 'conversion' ? 'selected' : '' }}>Commission Convert</option>
                    <option value="adjustment" {{ request('type') == 'adjustment' ? 'selected' : '' }}>Adjustment / Minus</option>
                </select>
            </div>

            <!-- Period Filter -->
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 mb-1">Period</label>
                <select name="period" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="all" {{ request('period') == 'all' || !request('period') ? 'selected' : '' }}>All Time</option>
                    <option value="today" {{ request('period') == 'today' ? 'selected' : '' }}>Today (Asia/Dhaka)</option>
                    <option value="yesterday" {{ request('period') == 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                    <option value="7days" {{ request('period') == '7days' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="this_month" {{ request('period') == 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ request('period') == 'last_month' ? 'selected' : '' }}>Last Month</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-filter"></i>
                    <span>Filter</span>
                </button>
                <a href="{{ route('admin.agents.financial-history') }}" class="px-3.5 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300 font-bold text-xs rounded-xl hover:bg-gray-200 dark:hover:bg-slate-600 transition" title="Clear Filters">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Transactions Ledger Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <h3 class="text-sm font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-receipt text-amber-500"></i>
                <span>Agent Financial Ledger Logs</span>
            </h3>
            <span class="text-xs text-gray-400 font-medium">Total {{ $transactions->total() }} records found</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[850px]">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-5 py-3.5">ID / Date</th>
                        <th class="px-5 py-3.5">Agent Info</th>
                        <th class="px-5 py-3.5">Type</th>
                        <th class="px-5 py-3.5">Identifier / Note</th>
                        <th class="px-5 py-3.5 text-right">Amount (BDT)</th>
                        <th class="px-5 py-3.5 text-right">Commission (BDT)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($transactions as $t)
                        @php
                            $details = $t->agent_details;
                            $isTopup = $t->type === 'deposit' && !str_starts_with($t->target_user_identifier, 'Daily Commission Conversion') && !str_starts_with($t->target_user_identifier, 'Admin Balance Adjustment') && !str_starts_with($t->target_user_identifier, 'Agent Deposit') && !str_starts_with($t->target_user_identifier, 'Admin Commission Deduction');
                            $isConvert = str_starts_with($t->target_user_identifier, 'Daily Commission Conversion');
                            $isAdjustment = str_starts_with($t->target_user_identifier, 'Admin Balance Adjustment') || str_starts_with($t->target_user_identifier, 'Admin Commission Deduction') || $t->type === 'adjustment';
                            $isDeduct = str_starts_with($t->target_user_identifier, 'Admin Commission Deduction') || (float)$t->commission < 0;
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-5 py-3.5 font-mono">
                                <div class="font-bold text-gray-900 dark:text-white">#{{ $t->id }}</div>
                                <div class="text-[10px] text-gray-400">{{ $t->created_at->format('d M Y, h:i A') }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $details->name ?? 'Unknown Agent' }}</div>
                                <div class="text-[11px] text-amber-500 font-mono font-bold">{{ $details->code ?? 'N/A' }} • @ {{ $details->username ?? 'N/A' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($isTopup)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        Player Top-Up
                                    </span>
                                @elseif($t->type === 'withdraw')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-blue-500/10 text-blue-400 border border-blue-500/20">
                                        Player Cashout
                                    </span>
                                @elseif($isConvert)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-purple-500/10 text-purple-400 border border-purple-500/20">
                                        Comm Convert
                                    </span>
                                @elseif($isDeduct)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                        Comm Minus / Deduct
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                        Adjustment
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-gray-800 dark:text-slate-200 font-medium max-w-xs truncate" title="{{ $t->target_user_identifier }}">
                                    {{ $t->target_user_identifier ?? 'System Operation' }}
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono font-bold text-gray-900 dark:text-white">
                                ৳ {{ number_format($t->amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono font-bold">
                                @if((float)$t->commission < 0)
                                    <span class="text-rose-400">- ৳ {{ number_format(abs($t->commission), 2) }}</span>
                                @elseif((float)$t->commission > 0)
                                    <span class="text-emerald-400">+ ৳ {{ number_format($t->commission, 2) }}</span>
                                @else
                                    <span class="text-gray-400">৳ 0.00</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400 text-xs">No agent financial transaction records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/60">
            {{ $transactions->links() }}
        </div>
    </div>

</div>
@endsection
