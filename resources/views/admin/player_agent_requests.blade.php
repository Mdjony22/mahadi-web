@extends('layouts.admin')

@section('title', 'Player-Agent Cashout Requests')
@section('page_title', 'Player → Agent Requests Audit')
@section('page_description', 'System-wide real-time monitoring of player cashout requests to local agents.')

@section('page_actions')
    @php
        $adminAuthUser = Auth::guard('admin')->user() ?? Auth::user();
    @endphp
    <div class="flex items-center gap-2">
        @if($adminAuthUser && $adminAuthUser->hasPermission('manage_agents'))
        <a href="{{ route('admin.agents') }}" class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
            <i class="fa-solid fa-user-shield"></i>
            Manage Agents
        </a>
        @endif
        @if($adminAuthUser && $adminAuthUser->hasPermission('manage_logs'))
        <a href="{{ route('admin.activity-logs') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs rounded-xl border border-slate-700 shadow transition flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Activity Logs
        </a>
        @endif
    </div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Stat Summary Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Requests</span>
                <div class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total'] ?? 0) }}</div>
                <div class="text-[10px] sm:text-[11px] text-amber-500 font-bold mt-0.5">৳ {{ number_format($stats['total_amount'] ?? 0, 2) }} BDT Volume</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-list-check"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Pending / Received</span>
                <div class="text-xl sm:text-2xl font-black text-blue-500 mt-1">{{ number_format(($stats['pending'] ?? 0) + ($stats['received'] ?? 0)) }}</div>
                <div class="text-[10px] sm:text-[11px] text-blue-400 font-semibold mt-0.5">{{ $stats['pending'] ?? 0 }} Pending • {{ $stats['received'] ?? 0 }} Received</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Approved Requests</span>
                <div class="text-xl sm:text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['approved'] ?? 0) }}</div>
                <div class="text-[10px] sm:text-[11px] text-emerald-500 font-semibold mt-0.5">Completed Agent Payouts</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Rejected Requests</span>
                <div class="text-xl sm:text-2xl font-black text-rose-500 mt-1">{{ number_format($stats['rejected'] ?? 0) }}</div>
                <div class="text-[10px] sm:text-[11px] text-rose-400 font-semibold mt-0.5">Cancelled / Rejected</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white dark:bg-slate-800 p-3 sm:p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <form action="{{ route('admin.player-agent-requests') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">Search Keyword</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Req ID / Player / Agent / Account" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">Status Filter</label>
                <select name="status" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="received" {{ request('status') == 'received' ? 'selected' : '' }}>Received</option>
                    <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">Date</label>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl text-xs shadow transition">
                    Filter
                </button>
                <a href="{{ route('admin.player-agent-requests') }}" class="px-4 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 font-semibold rounded-xl text-xs hover:bg-gray-200 dark:hover:bg-slate-600 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[750px]">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-3.5">Request ID</th>
                        <th class="px-6 py-3.5">Player Details</th>
                        <th class="px-6 py-3.5">Agent Details</th>
                        <th class="px-6 py-3.5">Amount BDT</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Date & Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($requests as $req)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                {{ $req->request_number }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $req->player->name ?? 'Player #' . $req->player_id }}</div>
                                <div class="text-[11px] text-gray-500 font-mono">{{ $req->player->username ?? '' }} • {{ $req->account_number }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-800 dark:text-slate-200">{{ $req->agent->name ?? 'Agent #' . $req->agent_id }}</div>
                                <div class="text-[11px] text-amber-500 font-mono">Code: {{ $req->agent->code ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4 font-black text-amber-500 text-sm">
                                ৳ {{ number_format($req->amount, 2) }}
                            </td>
                            <td class="px-6 py-4">
                                @if($req->status === 'pending')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-400/10 text-amber-500 border border-amber-400/20">Pending</span>
                                @elseif($req->status === 'received')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20">Received</span>
                                @elseif($req->status === 'approved')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">Approved</span>
                                @elseif($req->status === 'rejected')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-500/10 text-rose-500 border border-rose-500/20">Rejected</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-500/10 text-slate-400 border border-slate-500/20">{{ ucfirst($req->status) }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-gray-900 dark:text-white font-medium">{{ $req->created_at->format('d M Y') }}</div>
                                <div class="text-[11px] text-gray-400 font-mono">{{ $req->created_at->format('h:i:s A') }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-400 text-xs">
                                No player to agent requests found matching the filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700 bg-gray-50/50 dark:bg-slate-900/50">
                {{ $requests->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
