@extends('layouts.admin')

@section('title', '9Wicket Sportsbook Management')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900 border border-slate-800 p-6 rounded-2xl">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-amber-400/10 border border-amber-400/30 flex items-center justify-center text-amber-400 font-bold text-xl">
                    9W
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-white flex items-center gap-2">
                        9Wicket Sportsbook Center
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $stats['api_connected'] ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-400 border border-rose-500/30' }}">
                            {{ $stats['api_connected'] ? 'SoftAPI Connected' : 'API Disconnected' }}
                        </span>
                    </h1>
                    <p class="text-slate-400 text-sm mt-0.5">Manage 9Wicket live sports betting, player transactions, odds, and SoftAPI logs</p>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-3">
            @if($nineWicketGame)
                <a href="{{ route('games.launch.get', $nineWicketGame->id) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-sm transition-all shadow-lg shadow-amber-400/20 flex items-center gap-2">
                    <i class="fa-solid fa-play"></i>
                    Launch Test Game
                </a>
            @endif
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider">Live GGR Balance</span>
                <div class="w-9 h-9 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center">
                    <i class="fa-solid fa-wallet"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-emerald-400 mt-2">
                ৳ {{ number_format($stats['ggr_balance'], 2) }}
            </div>
            <div class="text-xs text-slate-500 mt-1">SoftAPI Billing Wallet</div>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider">Selected Player</span>
                <div class="w-9 h-9 rounded-lg bg-amber-400/10 text-amber-400 flex items-center justify-center">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>
            <div class="text-xl font-bold text-white mt-2 truncate">
                {{ $selectedUser ? ($selectedUser->username . ' (#' . $selectedUser->id . ')') : 'None Selected' }}
            </div>
            <div class="text-xs text-slate-400 mt-1">
                Balance: <span class="text-amber-400 font-bold">৳ {{ number_format($selectedUser ? ($selectedUser->wallet->balance ?? ($selectedUser->balance ?? 0)) : 0, 2) }}</span>
            </div>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider">Total Local 9W Bets</span>
                <div class="w-9 h-9 rounded-lg bg-blue-500/10 text-blue-400 flex items-center justify-center">
                    <i class="fa-solid fa-receipt"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white mt-2">
                {{ number_format($stats['total_local_bets']) }}
            </div>
            <div class="text-xs text-slate-500 mt-1">Settled: {{ number_format($stats['settled_local_bets']) }}</div>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-xs font-semibold uppercase tracking-wider">Provider Status</span>
                <div class="w-9 h-9 rounded-lg bg-indigo-500/10 text-indigo-400 flex items-center justify-center">
                    <i class="fa-solid fa-server"></i>
                </div>
            </div>
            <div class="text-lg font-bold text-white mt-2">
                {{ $nineWicketProvider ? $nineWicketProvider->name : '9Wicket Sports' }}
            </div>
            <div class="text-xs text-slate-400 mt-1">
                Code: <code class="text-amber-400 font-mono">9W</code> • SoftAPI v1
            </div>
        </div>
    </div>

    <!-- Filter & Player Selection Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
        <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-filter text-amber-400"></i>
            Player & Date Range Filters
        </h2>
        <form method="GET" action="{{ route('admin.9wicket.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Select Player</label>
                <select name="user_id" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2.5 text-white text-sm focus:border-amber-400 focus:outline-none">
                    <option value="">-- All / Auto Select --</option>
                    @foreach($playersList as $p)
                        <option value="{{ $p->id }}" {{ ($selectedUser && $selectedUser->id == $p->id) ? 'selected' : '' }}>
                            {{ $p->username }} (#{{ $p->id }}) - {{ $p->name ?? '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Search Username/ID</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="e.g. player123" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2.5 text-white text-sm focus:border-amber-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">From Date (UTC)</label>
                <input type="date" name="from" value="{{ $from }}" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2.5 text-white text-sm focus:border-amber-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">To Date (UTC)</label>
                <input type="date" name="to" value="{{ $to }}" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2.5 text-white text-sm focus:border-amber-400 focus:outline-none">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold py-2.5 px-4 rounded-xl text-sm transition-all shadow-md">
                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Filter
                </button>
                <a href="{{ route('admin.9wicket.index') }}" class="bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold py-2.5 px-3 rounded-xl text-sm transition-all border border-slate-700">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- SoftAPI Live 9Wicket Transactions Table -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
        <div class="p-5 border-b border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-trophy text-amber-400"></i>
                    SoftAPI Live 9Wicket Match Bets
                </h3>
                <p class="text-slate-400 text-xs mt-0.5">
                    Real-time match predictions, odds, stake, selection & settlement data from SoftAPI
                </p>
            </div>
            @if($selectedUser)
                <div class="text-xs bg-slate-800 text-slate-300 border border-slate-700 px-3 py-1.5 rounded-lg">
                    Fetching bets for: <b class="text-amber-400">{{ $selectedUser->username }} (User ID: {{ $selectedUser->id }})</b>
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-300">
                <thead class="bg-slate-950/70 text-slate-400 uppercase text-[11px] font-bold tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3.5">Bet ID / Ticket</th>
                        <th class="px-4 py-3.5">Sport / Event</th>
                        <th class="px-4 py-3.5">Market & Selection</th>
                        <th class="px-4 py-3.5 text-center">Side</th>
                        <th class="px-4 py-3.5 text-center">Odds</th>
                        <th class="px-4 py-3.5 text-right">Stake</th>
                        <th class="px-4 py-3.5 text-right">Profit / Loss</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                        <th class="px-4 py-3.5 text-right">Time (UTC)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono text-xs">
                    @forelse($apiTransactions as $bet)
                        <tr class="hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-3">
                                <span class="font-bold text-amber-400">{{ $bet['bet_id'] ?? 'N/A' }}</span>
                                <div class="text-[10px] text-slate-500 font-sans">Round: {{ Str::limit($bet['game_round'] ?? '', 16) }}</div>
                            </td>
                            <td class="px-4 py-3 font-sans">
                                <div class="font-bold text-white text-xs">{{ $bet['event'] ?? 'Match Event' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $bet['sport'] ?? 'Cricket' }} • {{ $bet['competition'] ?? 'Tournament' }}</div>
                            </td>
                            <td class="px-4 py-3 font-sans">
                                <div class="text-amber-300 font-semibold">{{ $bet['market'] ?? 'Market' }}</div>
                                <div class="text-xs text-emerald-400 font-bold">Pick: {{ $bet['selection'] ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ strtolower($bet['side'] ?? '') === 'back' ? 'bg-blue-500/20 text-blue-400 border border-blue-500/30' : 'bg-pink-500/20 text-pink-400 border border-pink-500/30' }}">
                                    {{ $bet['side'] ?? 'BACK' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center font-bold text-white">
                                {{ number_format((float)($bet['odds'] ?? 1.00), 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-white font-sans">
                                ৳ {{ number_format((float)($bet['stake'] ?? 0), 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold font-sans">
                                @php $pnl = (float)($bet['profit_loss'] ?? 0); @endphp
                                @if($pnl > 0)
                                    <span class="text-emerald-400">+৳ {{ number_format($pnl, 2) }}</span>
                                @elseif($pnl < 0)
                                    <span class="text-rose-400">-৳ {{ number_format(abs($pnl), 2) }}</span>
                                @else
                                    <span class="text-slate-400">৳ 0.00</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ strtolower($bet['status'] ?? '') === 'settled' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30' }}">
                                    {{ $bet['status'] ?? 'Open' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right text-[11px] text-slate-400 font-sans">
                                <div>{{ $bet['placed_at'] ?? '-' }}</div>
                                @if(!empty($bet['settled_at']))
                                    <div class="text-[10px] text-slate-500">Settled: {{ $bet['settled_at'] }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center text-slate-500 font-sans">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i class="fa-solid fa-inbox text-3xl text-slate-600"></i>
                                    <span>No 9Wicket transactions found for the selected player/date range.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Local Database 9Wicket Audit Logs -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
        <div class="p-5 border-b border-slate-800">
            <h3 class="text-lg font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-database text-amber-400"></i>
                Local Database Audit Bet Records
            </h3>
            <p class="text-slate-400 text-xs mt-0.5">Records saved locally in database during player sessions</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-300">
                <thead class="bg-slate-950/70 text-slate-400 uppercase text-[11px] font-bold tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3.5">ID / Ref</th>
                        <th class="px-4 py-3.5">Player</th>
                        <th class="px-4 py-3.5">Game / Event</th>
                        <th class="px-4 py-3.5 text-right">Bet Amount</th>
                        <th class="px-4 py-3.5 text-right">Win Amount</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                        <th class="px-4 py-3.5 text-right">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono text-xs">
                    @forelse($localBetRecords as $record)
                        <tr class="hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-3 font-bold text-amber-400">{{ $record->bet_id }}</td>
                            <td class="px-4 py-3 font-sans">
                                <div class="font-bold text-white">{{ $record->user->username ?? 'N/A' }}</div>
                                <div class="text-[10px] text-slate-400">ID: #{{ $record->user_id }}</div>
                            </td>
                            <td class="px-4 py-3 font-sans text-white">{{ $record->game_name }}</td>
                            <td class="px-4 py-3 text-right font-sans text-rose-400 font-bold">৳ {{ number_format($record->amount, 2) }}</td>
                            <td class="px-4 py-3 text-right font-sans text-emerald-400 font-bold">৳ {{ number_format($record->win_amount, 2) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ in_array($record->status, ['win', 'settled']) ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-700 text-slate-300' }}">
                                    {{ $record->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right text-[11px] text-slate-400 font-sans">{{ $record->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500 font-sans">
                                No local database 9Wicket bet records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-800">
            {{ $localBetRecords->links() }}
        </div>
    </div>
</div>
@endsection
