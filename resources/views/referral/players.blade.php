@extends('layouts.referral')

@section('title', 'রেফার করা প্লেয়ারদের তালিকা')

@section('content')
<div class="space-y-4 sm:space-y-5">

    <!-- Header Card -->
    <div class="glass-card rounded-3xl p-4 sm:p-5 shadow-xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-base sm:text-lg font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-users text-blue-400"></i>
                <span>রেফার করা প্লেয়ারদের তালিকা (Referred Players)</span>
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">আপনার রেফারেল কোড অথবা লিংক ব্যবহার করে নিবন্ধিত সম্মানিত প্লেয়ারবৃন্দ</p>
        </div>

        <div class="flex items-center gap-2">
            <span class="text-xs font-bold text-slate-400">সর্বমোট প্লেয়ার:</span>
            <span class="px-3 py-1 bg-blue-500/10 text-blue-400 font-mono font-black text-sm rounded-xl border border-blue-500/20">
                {{ number_format($players->total()) }} জন
            </span>
        </div>
    </div>

    <!-- Search Form -->
    <div class="glass-card rounded-2xl p-3.5 sm:p-4 shadow">
        <form method="GET" action="{{ route('referral.players') }}" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="প্লেয়ার ইউজারনেম বা আইডি..."
                class="flex-1 px-3.5 py-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white text-xs placeholder-slate-500 focus:outline-none focus:border-amber-400">
            <button type="submit" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs rounded-xl border border-slate-700 transition">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> খুঁজুন
            </button>
            @if(request('search'))
                <a href="{{ route('referral.players') }}" class="px-3 py-2 text-xs text-slate-400 hover:text-white">রিসেট</a>
            @endif
        </form>
    </div>

    <!-- Players Table -->
    <div class="glass-card rounded-3xl p-4 sm:p-6 shadow-xl space-y-4">
        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left text-xs min-w-[500px]">
                <thead>
                    <tr class="text-[10px] uppercase font-bold text-slate-400 border-b border-slate-800/80">
                        <th class="py-3 px-3">Player ID</th>
                        <th class="py-3 px-3">Username</th>
                        <th class="py-3 px-3">Registration Date</th>
                        <th class="py-3 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 font-sans">
                    @forelse($players as $p)
                        <tr class="hover:bg-slate-900/50 transition">
                            <td class="py-3.5 px-3 font-mono font-bold text-amber-400">
                                {{ $p->player_id ?: ('Lak#' . $p->id) }}
                            </td>
                            <td class="py-3.5 px-3 font-bold text-white">
                                {{ substr($p->username, 0, 3) . '***' . substr($p->username, -2) }}
                            </td>
                            <td class="py-3.5 px-3 font-mono text-slate-400 text-[11px]">
                                {{ $p->created_at->format('d M Y, h:i A') }}
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                @if($p->is_active)
                                    <span class="inline-flex items-center text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-[10px] font-bold text-slate-500 bg-slate-800 px-2 py-0.5 rounded-full">
                                        Inactive
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center text-slate-500 text-xs">
                                <i class="fa-solid fa-user-group text-2xl text-slate-600 mb-2 block"></i>
                                এখনও কোনো প্লেয়ার এই লিংকের মাধ্যমে যোগ দেয়নি।
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($players->hasPages())
            <div class="pt-4 border-t border-slate-800">
                {{ $players->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
