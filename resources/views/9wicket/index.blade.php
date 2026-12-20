@extends('layouts.app')

@section('title', '9Wicket Sportsbook — Match Betting & Cricket Odds')

@section('content')
<div class="min-h-screen bg-slate-950 text-white pb-20">
    <!-- Hero Banner & Launch Header -->
    <div class="relative overflow-hidden bg-gradient-to-br from-amber-950/80 via-slate-900 to-slate-950 border-b border-amber-500/20 py-10 px-4 sm:px-6 lg:px-8">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-amber-500/10 via-transparent to-transparent pointer-events-none"></div>
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-8 relative z-10">
            <div class="space-y-4 text-center md:text-left">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/20 border border-amber-500/40 text-amber-300 text-xs font-bold uppercase tracking-wider">
                    <i class="fa-solid fa-trophy"></i>
                    Premier Sportsbook
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-white tracking-tight leading-tight">
                    9Wicket <span class="text-amber-400">Sportsbook</span>
                </h1>
                <p class="text-slate-300 text-sm sm:text-base max-w-xl leading-relaxed">
                    লাইভ ক্রিকেট, ফুটবল, টেনিস ও বিশ্বমানের সমস্ত খেলার রিয়েল-টাইম অডস, ইন-প্লে বেটিং এবং সর্বোচ্চ পে-আউট।
                </p>

                <!-- Player Wallet & Launch Buttons -->
                <div class="pt-2 flex flex-wrap items-center justify-center md:justify-start gap-4">
                    @auth
                        <form action="{{ route('games.launch', $game->id) }}" method="POST" class="inline-block" id="nineWicketLaunchForm">
                            @csrf
                            <button type="submit" class="px-8 py-4 rounded-xl bg-gradient-to-r from-amber-400 via-amber-500 to-amber-600 hover:from-amber-300 hover:to-amber-500 text-slate-950 font-black text-base uppercase tracking-wider transition-all transform hover:scale-105 shadow-xl shadow-amber-500/25 flex items-center gap-3">
                                <i class="fa-solid fa-gamepad text-lg"></i>
                                Play 9Wicket Now
                            </button>
                        </form>
                    @else
                        <a href="{{ route('register.page') }}" class="px-8 py-4 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-base uppercase tracking-wider transition-all transform hover:scale-105 shadow-xl shadow-amber-500/25 flex items-center gap-3">
                            <i class="fa-solid fa-user-plus text-lg"></i>
                            Register to Bet
                        </a>
                    @endauth

                    <a href="{{ route('9wicket.history') }}" class="px-6 py-4 rounded-xl bg-slate-800/80 hover:bg-slate-700 text-slate-200 font-bold text-sm border border-slate-700 transition-all flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-amber-400"></i>
                        Betting History
                    </a>
                </div>
            </div>

            <!-- Sports Feature Badge Card -->
            <div class="w-full md:w-80 bg-slate-900/90 border border-amber-500/30 rounded-2xl p-6 shadow-2xl backdrop-blur-xl relative">
                <div class="flex items-center justify-between border-b border-slate-800 pb-4 mb-4">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Your Sports Balance</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                </div>
                <div class="text-3xl font-black text-amber-400 font-mono mb-1">
                    ৳ {{ number_format($balance, 2) }}
                </div>
                <p class="text-xs text-slate-400">খেলার জন্য ওয়ালেটে পর্যাপ্ত ব্যালেন্স রাখুন</p>

                <div class="mt-6 pt-4 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-300">
                    <span>প্রোভাইডার: <strong class="text-white">9Wicket</strong></span>
                    <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-bold">LIVE API</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Sports Categories Grid -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-10">
        <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2">
            <i class="fa-solid fa-futbol text-amber-400"></i>
            জনপ্রিয় স্পোর্টস ক্যাটাগরি
        </h2>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            <div class="bg-slate-900 border border-slate-800 hover:border-amber-400/50 rounded-xl p-4 text-center transition-all cursor-pointer group">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-amber-400/10 text-amber-400 flex items-center justify-center text-2xl group-hover:scale-110 transition-transform">
                    🏏
                </div>
                <div class="font-bold text-sm text-white">Cricket</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Live Match Odds</div>
            </div>

            <div class="bg-slate-900 border border-slate-800 hover:border-amber-400/50 rounded-xl p-4 text-center transition-all cursor-pointer group">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-amber-400/10 text-amber-400 flex items-center justify-center text-2xl group-hover:scale-110 transition-transform">
                    ⚽
                </div>
                <div class="font-bold text-sm text-white">Football</div>
                <div class="text-[11px] text-slate-400 mt-0.5">EPL, UCL & International</div>
            </div>

            <div class="bg-slate-900 border border-slate-800 hover:border-amber-400/50 rounded-xl p-4 text-center transition-all cursor-pointer group">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-amber-400/10 text-amber-400 flex items-center justify-center text-2xl group-hover:scale-110 transition-transform">
                    🎾
                </div>
                <div class="font-bold text-sm text-white">Tennis</div>
                <div class="text-[11px] text-slate-400 mt-0.5">ATP & WTA Tournaments</div>
            </div>

            <div class="bg-slate-900 border border-slate-800 hover:border-amber-400/50 rounded-xl p-4 text-center transition-all cursor-pointer group">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-amber-400/10 text-amber-400 flex items-center justify-center text-2xl group-hover:scale-110 transition-transform">
                    🏀
                </div>
                <div class="font-bold text-sm text-white">Basketball</div>
                <div class="text-[11px] text-slate-400 mt-0.5">NBA & EuroLeague</div>
            </div>

            <div class="bg-slate-900 border border-slate-800 hover:border-amber-400/50 rounded-xl p-4 text-center transition-all cursor-pointer group">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-amber-400/10 text-amber-400 flex items-center justify-center text-2xl group-hover:scale-110 transition-transform">
                    🥊
                </div>
                <div class="font-bold text-sm text-white">Boxing / MMA</div>
                <div class="text-[11px] text-slate-400 mt-0.5">UFC Fight Night</div>
            </div>

            <div class="bg-slate-900 border border-slate-800 hover:border-amber-400/50 rounded-xl p-4 text-center transition-all cursor-pointer group">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-amber-400/10 text-amber-400 flex items-center justify-center text-2xl group-hover:scale-110 transition-transform">
                    🎯
                </div>
                <div class="font-bold text-sm text-white">Virtual Sports</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Instant Match Play</div>
            </div>
        </div>
    </div>

    <!-- Recent 9Wicket Bets Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-12">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-list-check text-amber-400"></i>
                আপনার সাম্প্রতিক 9Wicket বেটসমূহ
            </h2>
            <a href="{{ route('9wicket.history') }}" class="text-xs font-bold text-amber-400 hover:underline">
                View All History →
            </a>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
            <div class="divide-y divide-slate-800">
                @forelse($recentTransactions as $bet)
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 hover:bg-slate-800/50 transition-colors">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    {{ $bet['sport'] ?? 'CRICKET' }}
                                </span>
                                <span class="text-xs text-slate-400 font-mono">Ref: {{ $bet['bet_id'] ?? '' }}</span>
                            </div>
                            <div class="font-bold text-sm text-white">{{ $bet['event'] ?? 'Match Event' }}</div>
                            <div class="text-xs text-slate-300">
                                Market: <span class="text-amber-400">{{ $bet['market'] ?? '-' }}</span> | Pick: <strong class="text-emerald-400">{{ $bet['selection'] ?? '-' }}</strong> ({{ $bet['side'] ?? 'Back' }})
                            </div>
                        </div>

                        <div class="text-left sm:text-right flex sm:flex-col items-center sm:items-end justify-between w-full sm:w-auto">
                            <div>
                                <div class="text-xs text-slate-400 font-mono">Odds: <strong>{{ number_format((float)($bet['odds'] ?? 1.0), 2) }}</strong></div>
                                <div class="text-sm font-bold text-white">Stake: ৳ {{ number_format((float)($bet['stake'] ?? 0), 2) }}</div>
                            </div>
                            @php $pnl = (float)($bet['profit_loss'] ?? 0); @endphp
                            <div class="mt-1">
                                @if($pnl > 0)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                        +৳ {{ number_format($pnl, 2) }} Win
                                    </span>
                                @elseif($pnl < 0)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30">
                                        -৳ {{ number_format(abs($pnl), 2) }} Loss
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                        Open
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400 text-sm">
                        <i class="fa-solid fa-ticket-simple text-3xl text-slate-600 mb-2 block"></i>
                        এখনো কোনো বেট বা ম্যাচ হিস্ট্রি নেই। গেম প্লে শুরু করতে "Play 9Wicket Now" এ চাপুন।
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
