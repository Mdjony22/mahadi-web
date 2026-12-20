@extends('layouts.admin')

@section('title', 'VIP Cashback System')
@section('page_title', 'VIP Cashback Configuration & Claims')
@section('page_description', 'Configure VIP cashback percentage, manage system availability, and review real-time player cashback accruals and claim history.')

@section('content')
<div class="space-y-6">

    <!-- 1. Key Performance Indicators -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-hand-holding-dollar"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Cashback Paid</p>
                <h3 class="text-xl font-black text-gray-900 dark:text-white mt-0.5">{{ number_format($stats['total_cashback_distributed'], 2) }} <span class="text-xs font-normal text-amber-500">BDT</span></h3>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-receipt"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Claims Processed</p>
                <h3 class="text-xl font-black text-gray-900 dark:text-white mt-0.5">{{ number_format($stats['total_claims_count']) }}</h3>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-dice"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Claimed Eligible Turnover</p>
                <h3 class="text-xl font-black text-gray-900 dark:text-white mt-0.5">{{ number_format($stats['total_bets_settled'], 2) }} <span class="text-xs font-normal text-purple-400">BDT</span></h3>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Unique Players Rewarded</p>
                <h3 class="text-xl font-black text-gray-900 dark:text-white mt-0.5">{{ number_format($stats['unique_players']) }}</h3>
            </div>
        </div>
    </div>

    <!-- 2. System Settings Card -->
    <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-crown"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">VIP Cashback Configuration</h3>
                    <p class="text-xs text-gray-400">Manage global status, cashback percentage rates, and claim boundaries.</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $settings['enabled'] ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20' }}">
                <span class="w-2 h-2 rounded-full {{ $settings['enabled'] ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                {{ $settings['enabled'] ? 'System Active' : 'System Disabled' }}
            </span>
        </div>

        <form action="{{ route('admin.vip-cashback.settings') }}" method="POST" class="mt-5 grid grid-cols-1 md:grid-cols-4 gap-5 items-end">
            @csrf

            <!-- Enable/Disable Switch -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">System Status</label>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="vip_cashback_enabled" value="1" {{ $settings['enabled'] ? 'checked' : '' }} class="sr-only peer">
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-400"></div>
                    <span class="ml-3 text-xs font-bold text-gray-900 dark:text-white">Enable VIP Cashback</span>
                </label>
            </div>

            <!-- Cashback Rate -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                    Cashback Rate (%) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="number" step="0.01" min="0" max="50" name="vip_cashback_percentage" 
                           value="{{ old('vip_cashback_percentage', $settings['percentage']) }}" required
                           class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400 pr-9">
                    <span class="absolute right-3 top-2.5 text-sm font-bold text-gray-400">%</span>
                </div>
                <p class="text-[11px] text-gray-400 mt-1">E.g., 1.00% gives 10 BDT on 1,000 BDT bet.</p>
            </div>

            <!-- Minimum Claim Amount -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                    Minimum Claim (BDT)
                </label>
                <div class="relative">
                    <input type="number" step="0.01" min="0.01" name="vip_cashback_min_claim" 
                           value="{{ old('vip_cashback_min_claim', $settings['min_claim']) }}"
                           class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400 pr-12">
                    <span class="absolute right-3 top-2.5 text-xs font-bold text-gray-400">BDT</span>
                </div>
                <p class="text-[11px] text-gray-400 mt-1">Player can only claim once balance reaches this.</p>
            </div>

            <!-- Save Button -->
            <div>
                <button type="submit" class="w-full py-2.5 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 font-bold text-sm rounded-xl shadow-md transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Save Configuration</span>
                </button>
            </div>
        </form>
    </div>

    <!-- 3. Claims & Accrual Records Section -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-slate-700 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Cashback Claim Ledger</h3>
                <p class="text-xs text-gray-400">Complete audit trail of all settled bets claimed as VIP cashback.</p>
            </div>

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.vip-cashback.index') }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search player or ref..." 
                           class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400 w-44">
                </div>
                <input type="date" name="date_from" value="{{ request('date_from') }}" 
                       class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                <input type="date" name="date_to" value="{{ request('date_to') }}" 
                       class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                <button type="submit" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-filter"></i>
                    <span>Filter</span>
                </button>
                @if(request()->hasAny(['search', 'date_from', 'date_to']))
                    <a href="{{ route('admin.vip-cashback.index') }}" class="px-2.5 py-2 text-xs text-gray-400 hover:text-white">Clear</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-500 dark:text-gray-400">
                <thead class="text-[11px] uppercase bg-gray-50 dark:bg-slate-900/50 text-gray-700 dark:text-gray-300 font-bold border-b border-gray-100 dark:border-slate-700">
                    <tr>
                        <th class="px-4 py-3">Reference</th>
                        <th class="px-4 py-3">Player</th>
                        <th class="px-4 py-3">Cashback Amount</th>
                        <th class="px-4 py-3">Rate</th>
                        <th class="px-4 py-3">Eligible Bets</th>
                        <th class="px-4 py-3">Bets Count</th>
                        <th class="px-4 py-3">Claim Date</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700">
                    @forelse($claims as $claim)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30 transition">
                        <td class="px-4 py-3 font-mono font-bold text-gray-900 dark:text-gray-100">
                            {{ $claim->claim_reference }}
                        </td>
                        <td class="px-4 py-3">
                            @if($claim->player)
                                <div class="font-bold text-gray-900 dark:text-white">{{ $claim->player->name ?? $claim->player->username }}</div>
                                <div class="text-[11px] text-gray-400 font-mono">@<span>{{ $claim->player->username }}</span></div>
                            @else
                                <span class="text-gray-400">Player #{{ $claim->player_id }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-bold text-emerald-500">
                            +{{ number_format($claim->claim_amount, 2) }} BDT
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded bg-amber-500/10 text-amber-400 font-bold text-[11px]">
                                {{ number_format($claim->cashback_rate, 2) }}%
                            </span>
                        </td>
                        <td class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">
                            {{ number_format($claim->total_bet_amount, 2) }} BDT
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded bg-slate-700 text-gray-200 text-[11px]">
                                {{ $claim->bets_count }} bets
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-400">
                            {{ $claim->created_at ? $claim->created_at->format('d M Y, h:i A') : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @if($claim->status === 'completed')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    Completed
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                    {{ ucfirst($claim->status) }}
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-gray-400">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <i class="fa-solid fa-crown text-3xl text-gray-600"></i>
                                <p class="text-sm font-semibold">No VIP Cashback claims found.</p>
                                <p class="text-xs text-gray-500">Claims made by players will appear here in real time.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($claims->hasPages())
        <div class="p-4 border-t border-gray-100 dark:border-slate-700">
            {{ $claims->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
