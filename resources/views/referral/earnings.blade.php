@extends('layouts.referral')

@section('title', 'রেফারেল কমিশন হিস্টোরি')

@section('content')
<div class="space-y-4 sm:space-y-5">

    <!-- Header & Filter Bar -->
    <div class="glass-card rounded-3xl p-4 sm:p-5 shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-3">
        <div>
            <h1 class="text-base sm:text-lg font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-receipt text-amber-400"></i>
                <span>কমিশন হিস্টোরি ও লেজার (Earnings Ledger)</span>
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">রেফার করা প্লেয়ারদের গৃহীত বেট থেকে উপার্জিত এবং রিভার্সাল হওয়া কমিশনের তালিকা</p>
        </div>

        <div class="flex items-center gap-3">
            <div class="text-right">
                <div class="text-[10px] uppercase font-bold text-slate-400">Total Earned</div>
                <div class="text-base sm:text-lg font-black text-emerald-400 font-mono">৳ {{ number_format($account->total_earned, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="glass-card rounded-2xl p-3.5 sm:p-4 shadow">
        <form method="GET" action="{{ route('referral.earnings') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Bet ID, Game বা Player..."
                    class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-xl text-white text-xs placeholder-slate-500 focus:outline-none focus:border-amber-400">
            </div>
            <div>
                <select name="status" class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-xl text-white text-xs focus:outline-none focus:border-amber-400">
                    <option value="all">সকল স্ট্যাটাস (All)</option>
                    <option value="credited" {{ request('status') === 'credited' ? 'selected' : '' }}>Credited (জমা হয়েছে)</option>
                    <option value="reversed" {{ request('status') === 'reversed' ? 'selected' : '' }}>Reversed (বাতিল হয়েছে)</option>
                </select>
            </div>
            <div>
                <input type="date" name="date_from" value="{{ request('date_from') }}"
                    class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-xl text-white text-xs focus:outline-none focus:border-amber-400">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs rounded-xl border border-slate-700 transition">
                    <i class="fa-solid fa-filter mr-1"></i> ফিল্টার
                </button>
                @if(request()->hasAny(['search', 'status', 'date_from', 'date_to']))
                    <a href="{{ route('referral.earnings') }}" class="px-3 py-2 text-xs text-slate-400 hover:text-white">রিসেট</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Earnings History Table (Section 4.C) -->
    <div class="glass-card rounded-3xl p-4 sm:p-6 shadow-xl space-y-4">
        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left text-xs min-w-[700px]">
                <thead>
                    <tr class="text-[10px] uppercase font-bold text-slate-400 border-b border-slate-800/80">
                        <th class="py-3 px-3">Date & Time</th>
                        <th class="py-3 px-3">Referred Player</th>
                        <th class="py-3 px-3">Game & Bet Reference</th>
                        <th class="py-3 px-3 text-right">Eligible Bet Stake</th>
                        <th class="py-3 px-3 text-center">Applied Rate</th>
                        <th class="py-3 px-3 text-right">Commission Amount</th>
                        <th class="py-3 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 font-sans">
                    @forelse($commissions as $comm)
                        <tr class="hover:bg-slate-900/50 transition">
                            <td class="py-3.5 px-3 font-mono text-slate-400 text-[11px]">
                                {{ $comm->created_at->format('d M Y, h:i A') }}
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="font-bold text-white">{{ $comm->player->username ?? 'Player' }}</div>
                                <div class="text-[10px] text-slate-500 font-mono">{{ $comm->player->player_id ?? '' }}</div>
                            </td>
                            <td class="py-3.5 px-3 font-mono">
                                <div class="font-semibold text-slate-200">{{ $comm->game_name ?: 'Live Casino' }}</div>
                                <div class="text-[10px] text-amber-400/80">{{ $comm->bet_id }}</div>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono text-slate-200">
                                ৳ {{ number_format($comm->bet_amount, 2) }}
                            </td>
                            <td class="py-3.5 px-3 text-center font-mono font-bold text-blue-400">
                                {{ number_format($comm->commission_rate, 2) }}%
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono font-bold {{ $comm->isReversed() ? 'text-rose-400 line-through' : 'text-emerald-400' }}">
                                +৳ {{ number_format($comm->commission_amount, 2) }}
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                @if($comm->isCredited())
                                    <span class="inline-flex items-center text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
                                        Credited
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-[10px] font-bold text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded-full border border-rose-500/20" title="{{ $comm->reversal_reason }}">
                                        Reversed
                                    </span>
                                    @if($comm->reversal_reason)
                                        <div class="text-[9px] text-slate-500 mt-0.5 max-w-[120px] truncate mx-auto">{{ $comm->reversal_reason }}</div>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-500 text-xs">
                                <i class="fa-solid fa-magnifying-glass text-2xl text-slate-600 mb-2 block"></i>
                                কোনো কমিশন রেকর্ড পাওয়া যায়নি।
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($commissions->hasPages())
            <div class="pt-4 border-t border-slate-800">
                {{ $commissions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
