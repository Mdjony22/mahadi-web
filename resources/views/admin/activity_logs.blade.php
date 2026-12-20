@extends('layouts.admin')

@section('title', 'System Activity Audit Logs')
@section('page_title', 'System Activity Audit Logs')
@section('page_description', 'Detailed system-wide action tracking for logins, requests created, received, approved, rejected & system updates.')

@section('page_actions')
    @php
        $adminAuthUser = Auth::guard('admin')->user() ?? Auth::user();
    @endphp
    <div class="flex items-center gap-2">
        @if($adminAuthUser && $adminAuthUser->hasPermission('manage_agents'))
        <a href="{{ route('admin.player-agent-requests') }}" class="px-4 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
            <i class="fa-solid fa-list-check"></i>
            Player-Agent Requests
        </a>
        @endif
        @if($adminAuthUser && $adminAuthUser->hasPermission('manage_security'))
        <a href="{{ route('admin.security.index') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs rounded-xl border border-slate-700 shadow transition flex items-center gap-2">
            <i class="fa-solid fa-shield-halved"></i>
            Security Risk Center
        </a>
        @endif
    </div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Stat Summary Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Activity Logs</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total'] ?? 0) }}</div>
                <div class="text-[11px] text-emerald-500 font-bold mt-0.5">{{ number_format($stats['today'] ?? 0) }} Recorded Today</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Admin Actions</span>
                <div class="text-2xl font-black text-amber-500 mt-1">{{ number_format($stats['admin'] ?? 0) }}</div>
                <div class="text-[11px] text-amber-400 font-semibold mt-0.5">Admin Management Events</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-user-gear"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Agent Operations</span>
                <div class="text-2xl font-black text-blue-500 mt-1">{{ number_format($stats['agent'] ?? 0) }}</div>
                <div class="text-[11px] text-blue-400 font-semibold mt-0.5">Agent Cashout / TopUp Logs</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-user-shield"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Player Activities</span>
                <div class="text-2xl font-black text-purple-500 mt-1">{{ number_format($stats['player'] ?? 0) }}</div>
                <div class="text-[11px] text-purple-400 font-semibold mt-0.5">Player Submissions & Logins</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <form action="{{ route('admin.activity-logs') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">Search Description / User / IP</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search description, user name, action or IP..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">User Type</label>
                <select name="user_type" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="">All User Types</option>
                    <option value="admin" {{ request('user_type') == 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="agent" {{ request('user_type') == 'agent' ? 'selected' : '' }}>Agent</option>
                    <option value="player" {{ request('user_type') == 'player' ? 'selected' : '' }}>Player</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">Date</label>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div class="flex items-end gap-2 lg:col-span-1">
                <button type="submit" class="flex-1 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl text-xs shadow transition">
                    Filter
                </button>
                <a href="{{ route('admin.activity-logs') }}" class="px-4 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 font-semibold rounded-xl text-xs hover:bg-gray-200 dark:hover:bg-slate-600 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-3.5">Log ID</th>
                        <th class="px-6 py-3.5">User Type</th>
                        <th class="px-6 py-3.5">User Name</th>
                        <th class="px-6 py-3.5">Action</th>
                        <th class="px-6 py-3.5">Description</th>
                        <th class="px-6 py-3.5">IP Address</th>
                        <th class="px-6 py-3.5">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-3.5 font-mono font-bold text-gray-400">
                                #{{ $log->id }}
                            </td>
                            <td class="px-6 py-3.5">
                                @if($log->user_type === 'admin')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-400/10 text-amber-500 border border-amber-400/20">Admin</span>
                                @elseif($log->user_type === 'agent')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-blue-500/10 text-blue-400 border border-blue-500/20">Agent</span>
                                @elseif($log->user_type === 'player')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-purple-500/10 text-purple-400 border border-purple-500/20">Player</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-500/10 text-slate-400 border border-slate-500/20">{{ ucfirst($log->user_type ?? 'System') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 font-bold text-gray-900 dark:text-white">
                                {{ $log->user_name ?? 'System' }}
                            </td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-1 bg-gray-100 dark:bg-slate-900 text-gray-800 dark:text-slate-200 font-semibold rounded-lg border border-gray-200 dark:border-slate-700 text-[11px]">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-gray-700 dark:text-slate-300 max-w-md break-words">
                                {{ $log->description }}
                            </td>
                            <td class="px-6 py-3.5 text-gray-400 font-mono text-[11px]">
                                {{ $log->ip_address }}
                            </td>
                            <td class="px-6 py-3.5 text-gray-400 font-mono text-[11px]">
                                {{ $log->created_at->format('d M Y, h:i:s A') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-gray-400 text-xs">
                                No activity logs found matching the filter parameters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700 bg-gray-50/50 dark:bg-slate-900/50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
