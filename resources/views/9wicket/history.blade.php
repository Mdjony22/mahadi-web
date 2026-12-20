@extends('layouts.app')

@section('title', '9Wicket Bet History — Sportsbook Predictions')

@section('content')
<div class="min-h-screen bg-slate-950 text-white pb-20 pt-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-900 border border-slate-800 p-6 rounded-2xl">
            <div class="flex items-center gap-3">
                <a href="{{ route('9wicket.index') }}" class="w-10 h-10 rounded-xl bg-slate-800 hover:bg-slate-700 flex items-center justify-center text-amber-400 transition-colors">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-white flex items-center gap-2">
                        9Wicket Sportsbook History
                    </h1>
                    <p class="text-xs text-slate-400 mt-0.5">আপনার সমস্ত লাইভ ও সেটেল্ড 9Wicket বেট ও ম্যাচ প্রেডিকশনের বিবরণ</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right">
                    <div class="text-xs text-slate-400">Available Wallet Balance</div>
                    <div class="text-xl font-black text-amber-400 font-mono">৳ {{ number_format($balance, 2) }}</div>
                </div>
            </div>
        </div>

        <!-- Filter Form -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <form method="GET" action="{{ route('9wicket.history') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Status</label>
                    <select name="status" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-white text-sm focus:border-amber-400 focus:outline-none">
                        <option value="all" {{ ($status === 'all' || empty($status)) ? 'selected' : '' }}>All Status (সকল বেট)</option>
                        <option value="settled" {{ $status === 'settled' ? 'selected' : '' }}>Settled (ফলাফল সম্পন্ন)</option>
                        <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Open (চলমান বেট)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">From Date</label>
                    <input type="date" name="from" value="{{ $from }}" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-white text-sm focus:border-amber-400 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">To Date</label>
                    <input type="date" name="to" value="{{ $to }}" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-white text-sm focus:border-amber-400 focus:outline-none">
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold py-2 px-4 rounded-xl text-sm transition-all shadow-md">
                        <i class="fa-solid fa-filter mr-1"></i> Filter
                    </button>
                    <a href="{{ route('9wicket.history') }}" class="bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold py-2 px-3 rounded-xl text-sm transition-all border border-slate-700">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- History Transactions Cards List -->
        <div class="space-y-3">
            @forelse($transactions as $bet)
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition-all shadow-lg">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        
                        <div class="space-y-1.5 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    {{ $bet['sport'] ?? 'S/G CRICKET' }}
                                </span>
                                <span class="text-xs text-slate-400 font-mono">Ticket ID: <strong class="text-amber-400">{{ $bet['bet_id'] ?? '-' }}</strong></span>
                                <span class="text-xs text-slate-500">• {{ $bet['placed_at'] ?? '' }}</span>
                            </div>

                            <div class="text-base font-bold text-white flex items-center gap-2">
                                <i class="fa-solid fa-trophy text-amber-400 text-sm"></i>
                                {{ $bet['event'] ?? 'Match Event' }}
                            </div>

                            <div class="text-xs text-slate-300 flex flex-wrap items-center gap-x-4 gap-y-1">
                                <span>Competition: <strong class="text-slate-200">{{ $bet['competition'] ?? 'Tournament' }}</strong></span>
                                <span>Market: <strong class="text-amber-300">{{ $bet['market'] ?? 'Winner' }}</strong></span>
                                <span>Pick: <strong class="text-emerald-400">{{ $bet['selection'] ?? '-' }}</strong></span>
                                <span>Side: <strong class="uppercase text-blue-400">{{ $bet['side'] ?? 'Back' }}</strong></span>
                            </div>
                        </div>

                        <div class="flex md:flex-col items-center md:items-end justify-between border-t md:border-t-0 border-slate-800 pt-3 md:pt-0">
                            <div class="text-left md:text-right">
                                <div class="text-xs text-slate-400">
                                    Odds: <span class="font-mono font-bold text-white">{{ number_format((float)($bet['odds'] ?? 1.0), 2) }}</span>
                                </div>
                                <div class="text-sm font-bold text-white">
                                    Stake: ৳ {{ number_format((float)($bet['stake'] ?? 0), 2) }}
                                </div>
                            </div>

                            @php $pnl = (float)($bet['profit_loss'] ?? 0); @endphp
                            <div class="md:mt-2">
                                @if($pnl > 0)
                                    <div class="text-right">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 inline-flex items-center gap-1">
                                            <i class="fa-solid fa-arrow-up text-[10px]"></i>
                                            +৳ {{ number_format($pnl, 2) }} WIN
                                        </span>
                                    </div>
                                @elseif($pnl < 0)
                                    <div class="text-right">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30 inline-flex items-center gap-1">
                                            <i class="fa-solid fa-arrow-down text-[10px]"></i>
                                            -৳ {{ number_format(abs($pnl), 2) }} LOSS
                                        </span>
                                    </div>
                                @else
                                    <div class="text-right">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                            OPEN / UNSETTLED
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>
            @empty
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-12 text-center text-slate-400">
                    <i class="fa-solid fa-inbox text-4xl text-slate-600 mb-3 block"></i>
                    <h3 class="text-base font-bold text-white mb-1">কোনো 9Wicket ইতিহাস পাওয়া যায়নি</h3>
                    <p class="text-xs text-slate-400">নির্দিষ্ট তারিখ বা ফিল্টারে কোনো ম্যাচ বেট পাওয়া যায়নি।</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
