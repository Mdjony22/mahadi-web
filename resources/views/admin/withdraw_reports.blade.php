@extends('layouts.admin')

@section('title', 'Gateway-wise Withdraw & Completed Payout Reports')
@section('page_title', '💳 Gateway-wise Withdraw vs Payout Reports')
@section('page_description', 'Financial reconciliation report separating raw user withdrawal requests from finalized, completed payouts across all payment channels.')

@section('content')
<div class="space-y-6">

    <!-- KPI Metric Summary Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Today Total Requested Withdrawals -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Today Requests</span>
                <div class="text-xl sm:text-2xl font-black text-blue-500 mt-1">৳ {{ number_format($todayReqSum ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-gray-400 font-semibold mt-0.5">{{ number_format($todayReqCount ?? 0) }} total requests today</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
        </div>

        <!-- Today Completed Payouts (Approved) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Today Completed Payouts</span>
                <div class="text-xl sm:text-2xl font-black text-emerald-500 mt-1">৳ {{ number_format($todayPayoutSum ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-emerald-400 font-semibold mt-0.5">{{ number_format($todayPayoutCount ?? 0) }} payouts finalized</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <!-- Today Pending Queue -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Today In-Queue</span>
                <div class="text-xl sm:text-2xl font-black text-amber-500 mt-1">৳ {{ number_format($todayPendingSum ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-amber-400 font-semibold mt-0.5">{{ number_format($todayPendingCount ?? 0) }} pending processing</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
        </div>

        <!-- YTD Completed Payouts -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">YTD Completed Payouts</span>
                <div class="text-xl sm:text-2xl font-black text-purple-400 mt-1">৳ {{ number_format($ytdPayoutSum ?? 0, 2) }}</div>
                <div class="text-[10px] sm:text-[11px] text-purple-300 font-semibold mt-0.5">{{ number_format($ytdPayoutCount ?? 0) }} completed this year</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-chart-column"></i>
            </div>
        </div>
    </div>

    <!-- Filters & Period Bar -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <form method="GET" action="{{ route('admin.withdrawals.reports') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <!-- Period Selector -->
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 mb-1">Time Period</label>
                <select name="period" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="today" {{ $period == 'today' ? 'selected' : '' }}>Today (Asia/Dhaka)</option>
                    <option value="yesterday" {{ $period == 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                    <option value="7days" {{ $period == '7days' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="this_month" {{ $period == 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ $period == 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="ytd" {{ $period == 'ytd' ? 'selected' : '' }}>YTD (Year-To-Date)</option>
                    <option value="all" {{ $period == 'all' ? 'selected' : '' }}>All Time</option>
                </select>
            </div>

            <!-- Gateway Selector -->
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 mb-1">Payment Channel / Gateway</label>
                <select name="gateway" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="all">All Gateways</option>
                    @foreach($allGateways as $gw)
                        <option value="{{ $gw }}" {{ (string)request('gateway') === (string)$gw ? 'selected' : '' }}>{{ ucfirst($gw) }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Status Selector -->
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 mb-1">Status</label>
                <select name="status" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="all" {{ request('status') == 'all' || !request('status') ? 'selected' : '' }}>All Statuses</option>
                    <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved / Paid Out</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <!-- Search Field -->
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 mb-1">Search Account / User</label>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Account number, user..." 
                       class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3.5 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <!-- Buttons -->
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-filter"></i>
                    <span>Apply Filter</span>
                </button>
                <a href="{{ route('admin.withdrawals.reports') }}" class="px-3.5 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300 font-bold text-xs rounded-xl hover:bg-gray-200 dark:hover:bg-slate-600 transition" title="Clear Filters">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Gateway-wise Breakdown Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-black text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-chart-pie text-amber-500"></i>
                    <span>Channel-wise Performance & Fulfillment (Active Period: {{ ucfirst(str_replace('_', ' ', $period)) }})</span>
                </h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Strict distinction between requested amounts and executed payouts.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[850px]">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-4">Gateway</th>
                        <th class="px-6 py-4 text-right">Requested (Total)</th>
                        <th class="px-6 py-4 text-right">Completed Payouts</th>
                        <th class="px-6 py-4 text-right">Pending In-Queue</th>
                        <th class="px-6 py-4 text-right">Rejected / Failed</th>
                        <th class="px-6 py-4 text-center">Fulfillment Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($gatewayReports as $g)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                                    <span class="capitalize">{{ $g->gateway }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right font-mono">
                                <div class="font-bold text-gray-900 dark:text-white">৳ {{ number_format($g->total_amount, 2) }}</div>
                                <div class="text-[10px] text-gray-400">{{ number_format($g->total_count) }} reqs</div>
                            </td>
                            <td class="px-6 py-4 text-right font-mono">
                                <div class="font-bold text-emerald-400">৳ {{ number_format($g->approved_amount, 2) }}</div>
                                <div class="text-[10px] text-emerald-400/80">{{ number_format($g->approved_count) }} payouts</div>
                            </td>
                            <td class="px-6 py-4 text-right font-mono">
                                <div class="font-bold text-amber-400">৳ {{ number_format($g->pending_amount, 2) }}</div>
                                <div class="text-[10px] text-amber-400/80">{{ number_format($g->pending_count) }} pending</div>
                            </td>
                            <td class="px-6 py-4 text-right font-mono">
                                <div class="font-bold text-rose-400">৳ {{ number_format($g->rejected_amount, 2) }}</div>
                                <div class="text-[10px] text-rose-400/80">{{ number_format($g->rejected_count) }} rejected</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black {{ $g->success_rate >= 80 ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : ($g->success_rate >= 50 ? 'bg-amber-500/10 text-amber-400 border border-amber-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20') }}">
                                    <span>{{ $g->success_rate }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400 text-xs">No gateway data available for selected filter period.</td>
                        </tr>
                    @endforelse
                </tbody>
                <!-- Summary Totals Footer -->
                <tfoot class="bg-gray-100/70 dark:bg-slate-900/80 font-black text-xs border-t-2 border-gray-200 dark:border-slate-700">
                    <tr>
                        <td class="px-6 py-4 text-gray-900 dark:text-white uppercase tracking-wider">
                            Total Summary
                        </td>
                        <td class="px-6 py-4 text-right font-mono text-gray-900 dark:text-white">
                            ৳ {{ number_format($periodReqSum ?? 0, 2) }}
                            <div class="text-[10px] text-gray-400 font-normal">({{ number_format($periodReqCount ?? 0) }} reqs)</div>
                        </td>
                        <td class="px-6 py-4 text-right font-mono text-emerald-400">
                            ৳ {{ number_format($periodPayoutSum ?? 0, 2) }}
                            <div class="text-[10px] text-emerald-400/80 font-normal">({{ number_format($periodPayoutCount ?? 0) }} paid)</div>
                        </td>
                        <td class="px-6 py-4 text-right font-mono text-amber-400">
                            ৳ {{ number_format($periodPendingSum ?? 0, 2) }}
                            <div class="text-[10px] text-amber-400/80 font-normal">({{ number_format($periodPendingCount ?? 0) }} queue)</div>
                        </td>
                        <td class="px-6 py-4 text-right font-mono text-rose-400">
                            ৳ {{ number_format($periodRejectedSum ?? 0, 2) }}
                            <div class="text-[10px] text-rose-400/80 font-normal">({{ number_format($periodRejectedCount ?? 0) }} rejected)</div>
                        </td>
                        <td class="px-6 py-4 text-center font-mono text-white">
                            @php
                                $totalFulfillment = ($periodReqCount ?? 0) > 0 ? round((($periodPayoutCount ?? 0) / $periodReqCount) * 100, 1) : 0;
                            @endphp
                            <span class="px-2.5 py-1 rounded-full bg-slate-800 text-[10px] border border-slate-700">
                                {{ $totalFulfillment }}%
                            </span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Filtered Records Ledger -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <h3 class="text-sm font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-list-check text-amber-500"></i>
                <span>Withdrawal & Payout Individual Records</span>
            </h3>
            <span class="text-xs text-gray-400 font-medium">Page {{ $records->currentPage() }} of {{ $records->lastPage() }} (Total {{ $records->total() }} records)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[850px]">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-5 py-3.5">ID / Date</th>
                        <th class="px-5 py-3.5">User</th>
                        <th class="px-5 py-3.5">Gateway / Channel</th>
                        <th class="px-5 py-3.5">Account Number</th>
                        <th class="px-5 py-3.5 text-right">Amount (BDT)</th>
                        <th class="px-5 py-3.5 text-right">Net Payout</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($records as $r)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-5 py-3.5 font-mono">
                                <div class="font-bold text-gray-900 dark:text-white">#{{ $r->id }}</div>
                                <div class="text-[10px] text-gray-400">{{ $r->created_at->format('d M Y, h:i A') }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $r->user->name ?? 'User #' . $r->user_id }}</div>
                                <div class="text-[10px] text-amber-400 font-mono">@ {{ $r->user->username ?? 'N/A' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-gray-100 dark:bg-slate-700 text-gray-800 dark:text-gray-200 uppercase">
                                    {{ $r->payment_method ?? 'N/A' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-gray-800 dark:text-slate-200 font-bold">
                                {{ $r->account_number ?? 'N/A' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono font-bold text-gray-900 dark:text-white">
                                ৳ {{ number_format($r->amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono font-bold text-emerald-400">
                                ৳ {{ number_format($r->net_amount ?? $r->amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($r->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        Completed Payout
                                    </span>
                                @elseif($r->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                        Pending
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                        {{ ucfirst($r->status) }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-400 text-xs">No withdrawal records matching current filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/60">
            {{ $records->links() }}
        </div>
    </div>

</div>
@endsection
