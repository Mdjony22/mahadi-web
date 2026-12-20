@extends('layouts.admin')

@section('title', 'Player Free Spin Logs')
@section('page_title', 'Player Daily Free Spin Audit Logs')
@section('page_description', 'View real-time player spin outcomes, timestamps, reward crediting status, transactions, and assigned coupons.')

@section('page_actions')
    <a href="{{ route('admin.free-spin.index') }}" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Wheel & Settings</span>
    </a>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Filter & Search Bar -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <form action="{{ route('admin.free-spin.logs') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-center">
            <div class="sm:col-span-2 relative">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search player name, username, phone, or reference ID..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs rounded-xl pl-9 pr-4 py-2.5 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                <div class="absolute left-3 top-3 text-gray-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </div>
            </div>

            <div>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2.5 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
            </div>

            <div class="flex items-center gap-2">
                <select name="reward_type" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2.5 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    <option value="">All Types</option>
                    <option value="balance" {{ request('reward_type') === 'balance' ? 'selected' : '' }}>Balance Bonus</option>
                    <option value="coupon" {{ request('reward_type') === 'coupon' ? 'selected' : '' }}>Coupon Bonus</option>
                    <option value="empty" {{ request('reward_type') === 'empty' ? 'selected' : '' }}>Non-winning</option>
                </select>

                <button type="submit" class="px-4 py-2.5 bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold transition">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'date', 'reward_type']))
                    <a href="{{ route('admin.free-spin.logs') }}" class="px-3 py-2.5 bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 rounded-xl text-xs font-semibold hover:bg-gray-200 transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table of Spin Logs -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                <thead class="bg-gray-50 dark:bg-slate-900/60 text-[11px] uppercase tracking-wider font-bold text-gray-500 dark:text-slate-400 border-b border-gray-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3 px-4">Spin ID / Reference</th>
                        <th class="py-3 px-4">Player Details</th>
                        <th class="py-3 px-4">Reward Won</th>
                        <th class="py-3 px-4">Type</th>
                        <th class="py-3 px-4">Amount</th>
                        <th class="py-3 px-4">Associated Record</th>
                        <th class="py-3 px-4">Calendar Date</th>
                        <th class="py-3 px-4">Timestamp (Dhaka)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-750/30 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-mono font-bold text-gray-900 dark:text-white">#{{ $log->id }}</div>
                                <div class="text-[10.5px] text-gray-400 font-mono">{{ $log->reference_id }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($log->player)
                                    <div class="font-bold text-gray-900 dark:text-white">{{ $log->player->name ?? $log->player->username }}</div>
                                    <div class="text-[10.5px] text-gray-400">{{ $log->player->phone ?? $log->player->username }}</div>
                                @else
                                    <span class="text-rose-400">Player #{{ $log->player_id }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $log->reward?->label ?? 'Reward #' . $log->reward_id }}</div>
                                <div class="text-[10.5px] text-gray-400">{{ $log->reward?->name }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($log->reward_type === 'balance')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        Balance Bonus
                                    </span>
                                @elseif($log->reward_type === 'coupon')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-purple-500/10 text-purple-400 border border-purple-500/20">
                                        Coupon Bonus
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                        Non-winning
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-bold text-gray-900 dark:text-white">
                                @if($log->reward_amount > 0)
                                    ৳ {{ number_format($log->reward_amount, 2) }}
                                @else
                                    <span class="text-gray-400 font-normal">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($log->voucher)
                                    <div class="font-mono font-bold text-amber-500 flex items-center gap-1">
                                        <i class="fa-solid fa-ticket text-[10px]"></i>
                                        <span>{{ $log->voucher->code }}</span>
                                    </div>
                                    <div class="text-[10px] {{ $log->voucher->is_redeemed ? 'text-emerald-400' : 'text-gray-400' }}">
                                        {{ $log->voucher->is_redeemed ? 'Redeemed' : 'Unredeemed' }}
                                    </div>
                                @elseif($log->transaction)
                                    <div class="font-mono text-[11px] text-gray-400">
                                        Tx: {{ $log->transaction->reference_id }}
                                    </div>
                                @else
                                    <span class="text-gray-400 text-[11px]">None</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-mono text-gray-500">
                                {{ $log->spin_date ? \Carbon\Carbon::parse($log->spin_date)->format('d M Y') : '—' }}
                            </td>
                            <td class="py-3.5 px-4 text-gray-400 text-[11px]">
                                {{ $log->created_at ? $log->created_at->setTimezone('Asia/Dhaka')->format('d M Y, h:i:s A') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-gray-400">
                                No spin records found matching your query.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-slate-700/60">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
