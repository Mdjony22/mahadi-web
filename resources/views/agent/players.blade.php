@extends('layouts.agent')

@section('title', 'Referred Players')
@section('page_title', 'Referred Players Management')
@section('page_description', 'View registered player accounts, monitor wallet balances, and process agent top-ups.')

@section('content')
<div x-data="{ 
    processModal: false, 
    targetUser: '', 
    trxType: 'deposit', 
    amount: '',
    playerTopupMin: {{ (float)\App\Models\Setting::get('player_topup_min_amount', 50) }},
    playerTopupMax: {{ (float)\App\Models\Setting::get('player_topup_max_amount', 50000) }},
    getQuickPills() {
        const defaults = [100, 500, 1000, 2000, 5000, 10000, 25000, 50000];
        let pills = defaults.filter(a => a >= this.playerTopupMin && a <= this.playerTopupMax);
        if (!pills.includes(this.playerTopupMin)) pills.unshift(this.playerTopupMin);
        if (!pills.includes(this.playerTopupMax)) pills.push(this.playerTopupMax);
        return pills.sort((a, b) => a - b);
    }
}">

    <!-- KPI Summary Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-5 sm:mb-6">
        <div class="bg-slate-900 p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl">
            <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase">Total Players</div>
            <div class="text-xl sm:text-2xl font-black text-white mt-1 sm:mt-2">{{ $totalPlayers }}</div>
        </div>
        <div class="bg-slate-900 p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl">
            <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase">Active Verified Players</div>
            <div class="text-xl sm:text-2xl font-black text-emerald-400 mt-1 sm:mt-2">{{ $activePlayers }}</div>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="bg-slate-900 p-3 sm:p-4 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl mb-5 sm:mb-6">
        <form action="{{ route('agent.players') }}" method="GET" class="flex flex-col sm:flex-row items-center justify-between gap-3 sm:gap-4">
            <div class="text-xs font-bold text-slate-400">Player Search & Management</div>
            <div class="relative w-full sm:w-80">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search player by username or phone..." class="w-full bg-slate-950 border border-slate-800 text-xs text-white rounded-xl pl-9 pr-4 py-2.5 focus:outline-none focus:border-blue-500">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
        </form>
    </div>

    <!-- Players Table -->
    <div class="bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[620px]">
                <thead>
                    <tr class="bg-slate-950 text-[10px] sm:text-[11px] uppercase font-bold text-slate-400 tracking-wider">
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Player</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Contact</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Wallet Balance</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Joined Date</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Status</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-xs">
                    @forelse($players as $player)
                        <tr class="hover:bg-slate-800/40">
                            <td class="px-4 sm:px-6 py-3 sm:py-4 font-bold text-white flex items-center gap-2.5 sm:gap-3">
                                <div class="w-8 h-8 rounded-full bg-blue-500/10 text-blue-400 font-black flex items-center justify-center text-xs shrink-0">
                                    {{ strtoupper(substr($player->username, 0, 1)) }}
                                </div>
                                <div>
                                    <div>{{ $player->username }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">ID: #{{ $player->id }}</div>
                                </div>
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4 text-slate-300">
                                <div>{{ $player->phone ?? 'N/A' }}</div>
                                <div class="text-[10px] text-slate-500">{{ $player->email ?? '' }}</div>
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4 font-bold text-emerald-400">
                                ৳ {{ number_format($player->wallet->balance ?? 0, 2) }}
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4 text-slate-400 font-mono">
                                {{ $player->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4">
                                <span class="px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full text-[10px] font-bold uppercase {{ $player->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20' }}">
                                    {{ $player->status }}
                                </span>
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4 text-right">
                                <button type="button" @click="targetUser = '{{ $player->username }}'; trxType = 'deposit'; processModal = true" class="px-2.5 sm:px-3 py-1 sm:py-1.5 bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500 hover:text-slate-950 font-bold rounded-xl transition text-[11px]">
                                    + Top-Up
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-12 text-center text-slate-500 text-xs">No player accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 sm:px-6 py-4 border-t border-slate-800">
            {{ $players->links() }}
        </div>
    </div>

    <!-- Quick Top-up Modal -->
    <div x-show="processModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-3 sm:p-4">
        <div @click.away="processModal = false" class="bg-slate-900 rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 border border-slate-800 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-black text-white">Process Player Top-Up</h3>
                <button @click="processModal = false" class="text-slate-400 hover:text-white font-bold">&times;</button>
            </div>

            <form action="{{ route('agent.transaction.process') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="type" value="deposit">

                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Target Player Username</label>
                    <input type="text" name="target_user" x-model="targetUser" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white text-xs focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-400">Top-Up Amount (BDT)</label>
                        <div class="text-[10px] font-mono text-amber-400 font-bold bg-amber-500/10 border border-amber-500/20 px-2 py-0.5 rounded-full">
                            Limit: ৳<span x-text="playerTopupMin.toLocaleString()"></span> - ৳<span x-text="playerTopupMax.toLocaleString()"></span>
                        </div>
                    </div>
                    <input type="number" name="amount" x-model.number="amount" :min="playerTopupMin" :max="playerTopupMax" required placeholder="1000" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white text-base font-bold focus:outline-none focus:border-blue-500">
                    
                    <!-- Quick Amount Pills -->
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <template x-for="amt in getQuickPills()" :key="amt">
                            <button type="button" @click="amount = amt" class="px-2.5 py-1 bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 border border-blue-500/20 rounded-lg text-[11px] font-bold transition font-mono" x-text="'+৳' + amt.toLocaleString()"></button>
                        </template>
                    </div>

                    <!-- Limit Validation Alert -->
                    <div x-show="amount && (amount < playerTopupMin || amount > playerTopupMax)" x-cloak class="mt-2 text-[11px] font-bold text-rose-400 bg-rose-500/10 border border-rose-500/20 rounded-xl p-2 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>Amount must be between ৳<span x-text="playerTopupMin"></span> and ৳<span x-text="playerTopupMax"></span></span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="processModal = false" class="px-4 py-2.5 bg-slate-800 text-slate-300 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-blue-600 text-white font-bold text-xs rounded-xl shadow">Confirm & Process Top-Up</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
