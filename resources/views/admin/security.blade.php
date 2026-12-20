@extends('layouts.admin')

@section('title', 'Agent Security & Risk Center')
@section('page_title', 'Agent Security & Risk Center (Module 5)')
@section('page_description', 'Multi-signal anti-abuse engine: IP monitoring, device fingerprint collisions, duplicate account abuse, and fake turnover detection.')

@section('content')
<div class="space-y-6">

    <!-- 4 Metric KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Signals -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Risk Signals</div>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($totalSignalsCount) }}</div>
                <div class="text-[11px] text-amber-500 font-semibold mt-1">Multi-signal logs</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center font-bold text-xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>

        <!-- Critical Signals -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Critical Alerts</div>
                <div class="text-2xl font-black text-rose-500 mt-1">{{ number_format($criticalSignalsCount) }}</div>
                <div class="text-[11px] text-rose-400 font-semibold mt-1">Direct collisions</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center font-bold text-xl">
                <i class="fa-solid fa-bell"></i>
            </div>
        </div>

        <!-- Flagged Agents -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Flagged Agents</div>
                <div class="text-2xl font-black text-amber-400 mt-1">{{ number_format($flaggedAgentsCount) }}</div>
                <div class="text-[11px] text-amber-400 font-semibold mt-1">Under audit</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center font-bold text-xl">
                <i class="fa-solid fa-user-secret"></i>
            </div>
        </div>

        <!-- Flagged Players -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Suspicious Players</div>
                <div class="text-2xl font-black text-emerald-500 mt-1">{{ number_format($flaggedPlayersCount) }}</div>
                <div class="text-[11px] text-gray-400 font-semibold mt-1">Duplicate/Linked</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center font-bold text-xl">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
    </div>

    <!-- Flagged Entities Quick Audit Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Flagged Agents Card -->
        <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-secret text-amber-400"></i>
                    <span>Flagged Agents (Risk Score &ge; 20)</span>
                </h3>
                <span class="text-xs text-gray-400 font-medium">{{ count($flaggedAgents) }} listed</span>
            </div>

            <div class="space-y-3">
                @forelse($flaggedAgents as $fAgent)
                    <div class="border border-gray-200 dark:border-slate-700 rounded-xl p-3 bg-gray-50 dark:bg-slate-900 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-2">
                                <span>{{ $fAgent->name }} ({{ $fAgent->username }})</span>
                                <span class="px-2 py-0.5 text-[10px] font-bold bg-amber-400/20 text-amber-500 rounded">{{ $fAgent->code }}</span>
                            </div>
                            <div class="text-[11px] text-gray-500 mt-0.5">IP: {{ $fAgent->last_login_ip ?: 'No login yet' }} • Bal: ৳{{ number_format($fAgent->balance, 2) }}</div>
                            <div class="flex items-center gap-2 mt-1.5">
                                <span class="text-[10px] font-bold text-rose-400">Risk Score: {{ $fAgent->risk_score }}/100</span>
                                <div class="w-24 bg-gray-200 dark:bg-slate-700 h-1.5 rounded-full overflow-hidden">
                                    <div class="bg-rose-500 h-full rounded-full" style="width: {{ min(100, $fAgent->risk_score) }}%"></div>
                                </div>
                            </div>
                        </div>

                        <form action="{{ route('admin.security.agent-flag', $fAgent->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $fAgent->is_flagged ? 'bg-rose-500/10 text-rose-500 hover:bg-rose-500/20' : 'bg-gray-500/10 text-gray-400' }}">
                                {{ $fAgent->is_flagged ? 'Flagged (Unflag)' : 'Flag Agent' }}
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="py-6 text-center text-gray-400 text-xs">No agents flagged currently. All systems secure.</div>
                @endforelse
            </div>
        </div>

        <!-- Flagged Players Card -->
        <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-users text-emerald-400"></i>
                    <span>High-Risk / Linked Player Accounts</span>
                </h3>
                <span class="text-xs text-gray-400 font-medium">{{ count($flaggedPlayers) }} listed</span>
            </div>

            <div class="space-y-3">
                @forelse($flaggedPlayers as $fPlayer)
                    <div class="border border-gray-200 dark:border-slate-700 rounded-xl p-3 bg-gray-50 dark:bg-slate-900 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-xs text-gray-900 dark:text-white">
                                {{ $fPlayer->name }} ({{ $fPlayer->username }})
                            </div>
                            <div class="text-[11px] text-gray-500 mt-0.5">Phone: {{ $fPlayer->phone }} • IP: {{ $fPlayer->last_login_ip ?: 'None' }}</div>
                            <div class="flex items-center gap-2 mt-1.5">
                                <span class="text-[10px] font-bold text-amber-400">Risk Score: {{ $fPlayer->risk_score }}/100</span>
                                <div class="w-24 bg-gray-200 dark:bg-slate-700 h-1.5 rounded-full overflow-hidden">
                                    <div class="bg-amber-400 h-full rounded-full" style="width: {{ min(100, $fPlayer->risk_score) }}%"></div>
                                </div>
                            </div>
                        </div>

                        <form action="{{ route('admin.security.player-flag', $fPlayer->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $fPlayer->is_flagged ? 'bg-amber-400/10 text-amber-500 hover:bg-amber-400/20' : 'bg-gray-500/10 text-gray-400' }}">
                                {{ $fPlayer->is_flagged ? 'Flagged (Clear)' : 'Flag Player' }}
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="py-6 text-center text-gray-400 text-xs">No high-risk players detected.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Security Activity Signals Trail Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 dark:border-slate-700 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Live Multi-Signal Security Incident Stream</h3>
                <p class="text-xs text-gray-500 dark:text-slate-400">Automated signals triggered by IP overlap, device fingerprinting, and fake turnover detection.</p>
            </div>

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.security.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search IP, Agent, Player..." class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-1.5 text-xs text-gray-700 dark:text-slate-300 focus:ring-2 focus:ring-amber-400">

                <select name="signal_type" onchange="this.form.submit()" class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-1.5 text-xs text-gray-700 dark:text-slate-300">
                    <option value="">All Signal Types</option>
                    <option value="ip_overlap" {{ request('signal_type') == 'ip_overlap' ? 'selected' : '' }}>IP Overlap</option>
                    <option value="device_collision" {{ request('signal_type') == 'device_collision' ? 'selected' : '' }}>Device Collision</option>
                    <option value="circular_transfer" {{ request('signal_type') == 'circular_transfer' ? 'selected' : '' }}>Circular Transfer</option>
                    <option value="multi_account" {{ request('signal_type') == 'multi_account' ? 'selected' : '' }}>Multi-Account Velocity</option>
                    <option value="rapid_turnover" {{ request('signal_type') == 'rapid_turnover' ? 'selected' : '' }}>Rapid Turnover Churn</option>
                </select>

                <select name="status" onchange="this.form.submit()" class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-1.5 text-xs text-gray-700 dark:text-slate-300">
                    <option value="">All Statuses</option>
                    <option value="flagged" {{ request('status') == 'flagged' ? 'selected' : '' }}>Flagged</option>
                    <option value="investigating" {{ request('status') == 'investigating' ? 'selected' : '' }}>Investigating</option>
                    <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved</option>
                    <option value="whitelisted" {{ request('status') == 'whitelisted' ? 'selected' : '' }}>Whitelisted</option>
                </select>

                <button type="submit" class="px-3 py-1.5 bg-amber-400 text-slate-950 font-bold text-xs rounded-xl shadow">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-3">Signal Type & Severity</th>
                        <th class="px-6 py-3">Associated Entities</th>
                        <th class="px-6 py-3">Signal Details</th>
                        <th class="px-6 py-3">IP & Fingerprint</th>
                        <th class="px-6 py-3">Status & Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($signals as $signal)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900 dark:text-white uppercase text-[11px]">{{ str_replace('_', ' ', $signal->signal_type) }}</div>
                                <div class="mt-1 flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $signal->severity === 'critical' ? 'bg-rose-500/20 text-rose-500 border border-rose-500/30' : ($signal->severity === 'high' ? 'bg-amber-400/20 text-amber-500' : 'bg-blue-500/20 text-blue-400') }}">
                                        {{ strtoupper($signal->severity) }} (+{{ $signal->risk_score }} pts)
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800 dark:text-slate-200">
                                    @if($signal->agent)
                                        <span class="text-amber-500">Agent:</span> {{ $signal->agent->username }} ({{ $signal->agent->code }})
                                    @endif
                                </div>
                                <div class="text-[11px] text-gray-500">
                                    @if($signal->player)
                                        <span class="text-emerald-400">Player:</span> {{ $signal->player->username }} (ID: #{{ $signal->player->id }})
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 max-w-xs text-gray-700 dark:text-slate-300">
                                {{ $signal->details }}
                            </td>
                            <td class="px-6 py-4 text-gray-500 dark:text-slate-400 font-mono text-[11px]">
                                <div>{{ $signal->ip_address ?: 'Unknown IP' }}</div>
                                <div class="text-[10px] text-gray-600 truncate max-w-[120px]">{{ $signal->device_fingerprint }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <form action="{{ route('admin.security.signal-status', $signal->id) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    <select name="status" onchange="this.form.submit()" class="bg-gray-100 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-lg px-2 py-1 text-xs font-semibold {{ $signal->status === 'whitelisted' ? 'text-emerald-500' : ($signal->status === 'resolved' ? 'text-blue-400' : 'text-amber-400') }}">
                                        <option value="flagged" {{ $signal->status === 'flagged' ? 'selected' : '' }}>Flagged</option>
                                        <option value="investigating" {{ $signal->status === 'investigating' ? 'selected' : '' }}>Investigating</option>
                                        <option value="resolved" {{ $signal->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                                        <option value="whitelisted" {{ $signal->status === 'whitelisted' ? 'selected' : '' }}>Whitelist</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-400 text-xs">No security signals detected yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($signals->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700">
                {{ $signals->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
