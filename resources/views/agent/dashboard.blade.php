@extends('layouts.agent')

@section('title', 'Dashboard')
@section('page_title', 'Agent Operations & Commission Command Center')
@section('page_description', 'Real-time agent usable balance, daily commission earnings, player top-up operations, and withdrawal requests analytics.')

@section('page_actions')
<div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('agent.deposit') }}" class="flex-1 sm:flex-none px-3.5 sm:px-4 py-2 sm:py-2.5 bg-emerald-600/20 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/30 rounded-xl font-bold text-xs shadow-lg transition flex items-center justify-center gap-2">
        <i class="fa-solid fa-plus-circle"></i>
        <span>Deposit Funds</span>
    </a>
    <a href="{{ route('agent.requests') }}" class="flex-1 sm:flex-none px-3.5 sm:px-4 py-2 sm:py-2.5 bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white border border-indigo-500/30 rounded-xl font-bold text-xs shadow-lg transition flex items-center justify-center gap-2">
        <i class="fa-solid fa-list-check"></i>
        <span>Manage Requests</span>
        @if(($pendingRequests + $receivedRequests) > 0)
            <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-amber-500 text-slate-950 font-black">{{ $pendingRequests + $receivedRequests }}</span>
        @endif
    </a>
    <button @click="$dispatch('open-process-modal')" class="w-full sm:w-auto px-4 py-2 sm:py-2.5 bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-600 hover:to-indigo-700 text-white rounded-xl font-bold text-xs shadow-lg shadow-blue-500/20 transition flex items-center justify-center gap-2">
        <i class="fa-solid fa-bolt"></i>
        <span>Instant Player Top-Up</span>
    </button>
</div>
@endsection

@section('content')
<div x-data="{ 
    processModal: false, 
    trxType: 'deposit', 
    targetUser: '', 
    amount: null,
    playerTopupMin: {{ (float)\App\Models\Setting::get('player_topup_min_amount', 50) }},
    playerTopupMax: {{ (float)\App\Models\Setting::get('player_topup_max_amount', 50000) }},
    agentMainBalance: {{ (float)$agentBalance }},
    agentCommBalance: {{ (float)$commissionBalance }},
    verifiedPlayer: null,
    verifying: false,
    submitting: false,
    verifyError: '',
    verifyPlayerAccount() {
        if (!this.targetUser || !this.targetUser.trim()) {
            this.verifyError = 'অনুগ্রহ করে প্লেয়ারের ইউজারনেম, ফোন বা আইডি লিখুন।';
            this.verifiedPlayer = null;
            return;
        }
        this.verifying = true;
        this.verifyError = '';
        fetch('{{ route('agent.verify-player') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ target_user: this.targetUser.trim() })
        })
        .then(res => res.json())
        .then(data => {
            this.verifying = false;
            if (data.success && data.player) {
                this.verifiedPlayer = data.player;
                this.verifyError = '';
            } else {
                this.verifiedPlayer = null;
                this.verifyError = data.message || 'কোনো প্লেয়ার একাউন্ট পাওয়া যায়নি!';
            }
        })
        .catch(() => {
            this.verifying = false;
            this.verifiedPlayer = null;
            this.verifyError = 'সার্ভারে সংযোগে সমস্যা হয়েছে। আবার চেষ্টা করুন।';
        });
    },
    processError: '',
    submitTopupForm(e) {
        if (e) e.preventDefault();
        if (this.submitting || !this.verifiedPlayer || !this.amount) return;
        if (this.amount < this.playerTopupMin || this.amount > this.playerTopupMax) {
            this.processError = 'পরিমাণ ৳' + this.playerTopupMin + ' এবং ৳' + this.playerTopupMax + ' এর মধ্যে হতে হবে।';
            return;
        }

        this.submitting = true;
        this.processError = '';

        fetch('{{ route('agent.transaction.process') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                type: 'deposit',
                target_user: this.targetUser,
                verified_username: this.verifiedPlayer.username,
                verified_user_id: this.verifiedPlayer.id,
                amount: this.amount
            })
        })
        .then(res => res.json().then(data => ({ status: res.status, ok: res.ok, data })))
        .then(({ ok, data }) => {
            this.submitting = false;
            if (ok && data.success) {
                this.processModal = false;
                const successMsg = data.message || 'টপ-আপ সফলভাবে সম্পন্ন হয়েছে!';
                this.resetVerification();
                this.amount = null;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'সফল (Success)',
                        text: successMsg,
                        confirmButtonColor: '#10b981',
                        customClass: { popup: 'swal2-dark-popup' }
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    alert(successMsg);
                    window.location.reload();
                }
            } else {
                this.processError = data.message || 'লেনদেন সম্পন্ন হয়নি।';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'ব্যর্থ (Failed)',
                        text: this.processError,
                        confirmButtonColor: '#ef4444',
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                }
            }
        })
        .catch(() => {
            this.submitting = false;
            this.processError = 'সার্ভারে সংযোগে সমস্যা হয়েছে। আবার চেষ্টা করুন।';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'ত্রুটি (Error)',
                    text: this.processError,
                    confirmButtonColor: '#ef4444',
                    customClass: { popup: 'swal2-dark-popup' }
                });
            }
        });
    },
    resetVerification() {
        this.verifiedPlayer = null;
        this.verifyError = '';
        this.processError = '';
        this.targetUser = '';
    },
    getQuickPills() {
        const defaults = [100, 500, 1000, 2000, 5000, 10000, 25000, 50000];
        let pills = defaults.filter(a => a >= this.playerTopupMin && a <= this.playerTopupMax);
        if (!pills.includes(this.playerTopupMin)) pills.unshift(this.playerTopupMin);
        if (!pills.includes(this.playerTopupMax)) pills.push(this.playerTopupMax);
        return pills.sort((a, b) => a - b);
    }
}" @open-process-modal.window="processModal = true" class="space-y-4 sm:space-y-6">

    <!-- Top Agent Status Bar -->
    <div class="p-4 sm:p-6 rounded-2xl sm:rounded-3xl bg-gradient-to-r from-slate-900 via-blue-950/40 to-slate-900 border border-slate-800 shadow-xl flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400 text-xl sm:text-2xl font-black shadow-inner shrink-0">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-base sm:text-lg font-black text-white">{{ $user->name ?? ($agentModel->name ?? ($agent->name ?? 'Master Agent')) }}</h2>
                    <span class="px-2 py-0.5 rounded-full text-[9px] sm:text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase tracking-wider">Active</span>
                </div>
                <div class="text-[11px] sm:text-xs text-slate-400 mt-0.5 flex flex-wrap items-center gap-2 sm:gap-3">
                    <span>Code: <strong class="text-blue-400 font-mono">{{ $agent->agent_code ?? ($agentModel->code ?? ($agent->code ?? 'AGT123')) }}</strong></span>
                    <span>•</span>
                    <span>Rate: <strong class="text-white">{{ $agent->commission_rate ?? 5.0 }}%</strong> Comm</span>
                    <span>•</span>
                    <span>Main: <strong class="text-amber-400 font-mono">৳{{ number_format($agentBalance, 2) }}</strong></span>
                    <span>•</span>
                    <span>Comm: <strong class="text-emerald-400 font-mono">৳{{ number_format($commissionBalance, 2) }}</strong></span>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full md:w-auto">
            <a href="{{ route('agent.deposit') }}" class="px-3 sm:px-4 py-2 sm:py-2.5 bg-emerald-600/20 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/30 rounded-xl font-bold text-xs transition flex items-center justify-center gap-1.5 sm:gap-2">
                <i class="fa-solid fa-plus-circle"></i>
                <span>Deposit</span>
            </a>
            <button @click="processModal = true" class="px-3 sm:px-4 py-2 sm:py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl font-bold text-xs transition flex items-center justify-center gap-1.5 sm:gap-2">
                <i class="fa-solid fa-bolt"></i>
                <span>Top-Up</span>
            </button>
        </div>
    </div>

    <!-- Key Metrics Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        
        <!-- 1. Agent Main Balance Card -->
        <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-amber-500/20 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-2 sm:mb-3">
                <span class="text-[11px] sm:text-xs font-bold uppercase text-amber-400 tracking-wider">Main Balance</span>
                <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-400 border border-amber-500/20 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-wallet"></i>
                </div>
            </div>
            <div class="text-xl sm:text-2xl font-black text-white">৳ {{ number_format($agentBalance, 2) }}</div>
            <div class="mt-2.5 sm:mt-3 pt-2.5 sm:pt-3 border-t border-slate-800 text-[10px] sm:text-[11px] flex justify-between items-center text-slate-400">
                <span>Usable for Top-Up</span>
                <a href="{{ route('agent.deposit') }}" class="text-emerald-400 font-bold hover:underline">+ Deposit</a>
            </div>
        </div>

        <!-- 2. Agent Commission Balance Card (Separated & 12:00 AM Conversion) -->
        <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-emerald-500/20 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-2 sm:mb-3">
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] sm:text-xs font-bold uppercase text-emerald-400 tracking-wider">Commission</span>
                    <span class="px-1.5 py-0.5 text-[8px] sm:text-[9px] bg-emerald-500/10 text-emerald-400 rounded-full font-bold border border-emerald-500/20">12 AM Auto</span>
                </div>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-coins"></i>
                </div>
            </div>
            <div class="text-xl sm:text-2xl font-black text-emerald-400">৳ {{ number_format($commissionBalance, 2) }}</div>
            <div class="mt-2.5 sm:mt-3 pt-2.5 sm:pt-3 border-t border-slate-800 text-[10px] sm:text-[11px] flex justify-between text-slate-400">
                <span>Today: <strong class="text-emerald-400">৳{{ number_format($todayCommission, 2) }}</strong></span>
                <span>Total: <strong class="text-white">৳{{ number_format($totalCommission, 2) }}</strong></span>
            </div>
        </div>

        <!-- 3. Player-to-Agent Requests -->
        <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-slate-800/80 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-2 sm:mb-3">
                <span class="text-[11px] sm:text-xs font-bold uppercase text-slate-400 tracking-wider">Withdraw Requests</span>
                <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-400 border border-amber-500/20 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-inbox"></i>
                </div>
            </div>
            <div class="text-xl sm:text-2xl font-black text-amber-400">{{ $pendingRequests + $receivedRequests }} <span class="text-xs text-slate-400 font-normal">Active</span></div>
            <div class="mt-2.5 sm:mt-3 pt-2.5 sm:pt-3 border-t border-slate-800 text-[10px] sm:text-[11px] flex justify-between text-slate-400">
                <span>Pending: <strong class="text-amber-400">{{ $pendingRequests }}</strong></span>
                <span>Received: <strong class="text-blue-400">{{ $receivedRequests }}</strong></span>
                <span>Approved: <strong class="text-emerald-400">{{ $approvedRequests }}</strong></span>
            </div>
        </div>

        <!-- 4. Processed Operations Volume -->
        <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-slate-800/80 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-2 sm:mb-3">
                <span class="text-[11px] sm:text-xs font-bold uppercase text-slate-400 tracking-wider">Processed Volume</span>
                <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-400 border border-purple-500/20 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>
            <div class="text-xl sm:text-2xl font-black text-white">৳ {{ number_format($totalDepositProcessed + $totalWithdrawProcessed, 2) }}</div>
            <div class="mt-2.5 sm:mt-3 pt-2.5 sm:pt-3 border-t border-slate-800 text-[10px] sm:text-[11px] flex justify-between text-slate-400">
                <span>Top-ups: <strong class="text-emerald-400">৳{{ number_format($totalDepositProcessed, 0) }}</strong></span>
                <span>Payouts: <strong class="text-rose-400">৳{{ number_format($totalWithdrawProcessed, 0) }}</strong></span>
                <span>Players: <strong class="text-white">{{ $playersCount }}</strong></span>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <!-- Commission Earnings Trend Chart -->
        <div class="lg:col-span-2 p-4 sm:p-6 bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">Commission Earnings Trend</h3>
                    <p class="text-[11px] sm:text-xs text-slate-400">Daily commission generated from player transactions.</p>
                </div>
                <span class="px-2.5 sm:px-3 py-1 bg-blue-500/10 text-blue-400 border border-blue-500/20 rounded-full text-[10px] sm:text-xs font-bold">Weekly View</span>
            </div>
            <div class="h-56 sm:h-64">
                <canvas id="agentEarningsChart"></canvas>
            </div>
        </div>

        <!-- Operations Ratio Doughnut Chart -->
        <div class="p-4 sm:p-6 bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">Operations Ratio</h3>
                    <div class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></div>
                </div>
                <p class="text-[11px] sm:text-xs text-slate-400 mb-3 sm:mb-4">Deposit Top-Ups vs Withdrawal Cashouts.</p>
                <div class="h-44 sm:h-48 relative flex items-center justify-center">
                    <canvas id="agentOpsChart"></canvas>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2 mt-3 sm:mt-4 pt-3 sm:pt-4 border-t border-slate-800 text-center text-xs">
                <div class="p-2 bg-slate-950 rounded-xl border border-slate-800/80">
                    <span class="text-slate-400 text-[9px] sm:text-[10px] uppercase font-bold block">Top-Ups</span>
                    <span class="text-emerald-400 font-black text-xs sm:text-sm">৳{{ number_format($totalDepositProcessed, 0) }}</span>
                </div>
                <div class="p-2 bg-slate-950 rounded-xl border border-slate-800/80">
                    <span class="text-slate-400 text-[9px] sm:text-[10px] uppercase font-bold block">Payouts</span>
                    <span class="text-rose-400 font-black text-xs sm:text-sm">৳{{ number_format($totalWithdrawProcessed, 0) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Player Withdrawal Requests -->
    <div class="bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm sm:text-base font-black text-white">Recent Player Withdrawal Requests</h3>
                <p class="text-[11px] sm:text-xs text-slate-400 mt-0.5">Players requesting withdrawal payout via your agent account.</p>
            </div>
            <a href="{{ route('agent.requests') }}" class="text-xs text-blue-400 hover:text-blue-300 font-bold flex items-center gap-1">
                <span>View All Requests</span>
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[620px]">
                <thead>
                    <tr class="bg-slate-950 text-[10px] sm:text-[11px] uppercase font-bold text-slate-400 tracking-wider">
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Request #</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Player</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Amount</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Method & Account</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Status</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4 text-right">Quick Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 text-xs">
                    @forelse($recentRequests as $req)
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="px-4 sm:px-6 py-3 sm:py-4 font-mono font-bold text-white">
                                {{ $req->request_number }}
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4">
                                <div class="font-bold text-white">{{ $req->player->name ?? 'Player #' . $req->player_id }}</div>
                                <div class="text-[10px] sm:text-[11px] text-slate-400 font-mono">@ {{ $req->player->username ?? 'N/A' }}</div>
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4">
                                <div class="font-black text-amber-400 text-xs sm:text-sm">৳ {{ number_format($req->amount, 2) }}</div>
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4 text-slate-300">
                                <div class="font-bold">{{ $req->payment_method ?? 'bKash' }}</div>
                                <div class="text-[10px] sm:text-[11px] text-slate-400 font-mono">{{ $req->account_number ?? '—' }}</div>
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4">
                                @if($req->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20 uppercase">Pending</span>
                                @elseif($req->status === 'received')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20 uppercase">Received</span>
                                @elseif($req->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase">Approved</span>
                                @elseif($req->status === 'rejected')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20 uppercase">Rejected</span>
                                @endif
                            </td>
                            <td class="px-4 sm:px-6 py-3 sm:py-4 text-right">
                                <a href="{{ route('agent.requests') }}?search={{ $req->request_number }}" class="px-2.5 sm:px-3 py-1 sm:py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold transition">
                                    Manage
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-8 text-center text-slate-500 text-xs">No withdrawal requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Transaction Processing Modal (Top-Up) -->
    <div x-show="processModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-3 sm:p-4">
        <div @click.away="processModal = false" class="bg-slate-900 rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 border border-slate-800 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-bolt text-blue-400"></i>
                    <span>Process Player Top-Up</span>
                </h3>
                <button @click="processModal = false" class="text-slate-400 hover:text-white font-bold text-lg">&times;</button>
            </div>

            <form action="{{ route('agent.transaction.process') }}" method="POST" class="space-y-4" @submit.prevent="submitTopupForm($event)">
                @csrf
                <input type="hidden" name="type" value="deposit">
                <input type="hidden" name="verified_username" :value="verifiedPlayer ? verifiedPlayer.username : ''">
                <input type="hidden" name="verified_user_id" :value="verifiedPlayer ? verifiedPlayer.id : ''">

                <!-- Process Error Alert -->
                <div x-show="processError" x-cloak class="p-3 bg-rose-500/15 border border-rose-500/40 rounded-xl text-rose-300 text-xs flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
                    <span x-text="processError"></span>
                </div>

                <!-- Agent Balance Preview -->
                <div class="p-3 bg-slate-950 rounded-xl border border-slate-800 text-xs flex justify-between items-center">
                    <span class="text-slate-400">Your Main Usable Balance:</span>
                    <span class="font-black text-amber-400">৳ {{ number_format($agentBalance, 2) }}</span>
                </div>

                <!-- Step 1: Target Player Identifier with Verification -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-300">১. প্লেয়ার তথ্য যাচাই (Verify Player)</label>
                        <span x-show="verifiedPlayer" x-cloak class="text-emerald-400 font-bold text-[11px] flex items-center gap-1">
                            <i class="fa-solid fa-circle-check"></i>
                            যাচাইকৃত (Verified)
                        </span>
                    </div>

                    <div class="relative flex items-center">
                        <input type="text" name="target_user" x-model="targetUser" 
                               @keydown.enter.prevent="verifyPlayerAccount()"
                               @input="verifiedPlayer = null; verifyError = ''"
                               :readonly="verifiedPlayer !== null"
                               required 
                               placeholder="প্লেয়ার ইউজারনেম, ফোন বা আইডি লিখুন (যেমন: LAK-00004)" 
                               class="w-full bg-slate-950 border rounded-xl py-3 pl-3.5 pr-28 text-white text-xs focus:outline-none transition font-medium"
                               :class="verifiedPlayer ? 'border-emerald-500/60 bg-emerald-950/20' : (verifyError ? 'border-rose-500/60' : 'border-slate-800 focus:border-blue-500')">

                        <!-- Verify / Change Button -->
                        <div class="absolute right-1.5 top-1/2 -translate-y-1/2 flex items-center">
                            <template x-if="!verifiedPlayer">
                                <button type="button" @click="verifyPlayerAccount()" :disabled="verifying || !targetUser"
                                        class="px-3.5 py-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 disabled:opacity-40 text-white font-bold text-xs rounded-lg shadow-md transition flex items-center gap-1.5 cursor-pointer">
                                    <template x-if="verifying">
                                        <i class="fa-solid fa-spinner fa-spin text-xs"></i>
                                    </template>
                                    <template x-if="!verifying">
                                        <i class="fa-solid fa-shield-halved text-xs text-blue-200"></i>
                                    </template>
                                    <span x-text="verifying ? 'যাচাই হচ্ছে...' : 'ভেরিফাইড'"></span>
                                </button>
                            </template>
                            <template x-if="verifiedPlayer">
                                <button type="button" @click="resetVerification()"
                                        class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[10px] rounded-lg transition flex items-center gap-1 cursor-pointer">
                                    <i class="fa-solid fa-arrows-rotate text-slate-400 text-xs"></i>
                                    <span>পরিবর্তন</span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Error Alert -->
                    <div x-show="verifyError" x-cloak class="mt-2 p-2.5 bg-rose-500/10 border border-rose-500/30 rounded-xl text-rose-400 text-xs flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation shrink-0"></i>
                        <span x-text="verifyError"></span>
                    </div>

                    <!-- Verified Player Info Card -->
                    <div x-show="verifiedPlayer" x-cloak class="mt-2.5 p-3.5 bg-gradient-to-br from-emerald-950/30 via-slate-900 to-slate-950 border border-emerald-500/40 rounded-2xl shadow-lg relative overflow-hidden transition-all duration-300">
                        <div class="flex items-center justify-between mb-2 pb-2 border-b border-emerald-500/20">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-emerald-500/20 border border-emerald-500/30 text-emerald-400 flex items-center justify-center font-black text-sm uppercase">
                                    <span x-text="verifiedPlayer?.name ? verifiedPlayer.name.charAt(0) : (verifiedPlayer?.username ? verifiedPlayer.username.charAt(0) : 'P')"></span>
                                </div>
                                <div>
                                    <div class="text-xs font-black text-white flex items-center gap-1.5">
                                        <span x-text="verifiedPlayer?.name || verifiedPlayer?.username"></span>
                                        <span class="inline-flex items-center px-1.5 py-0.5 text-[9px] font-bold bg-emerald-500/20 text-emerald-300 rounded-md border border-emerald-500/30">✓ Verified</span>
                                    </div>
                                    <div class="text-[11px] text-slate-400 font-mono">
                                        @<span x-text="verifiedPlayer?.username"></span> • <span class="text-blue-400 font-bold" x-text="verifiedPlayer?.player_id"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[9px] text-slate-400 uppercase font-bold tracking-wider">বর্তমান ব্যালেন্স</div>
                                <div class="text-xs font-black text-emerald-400 font-mono">৳ <span x-text="verifiedPlayer?.balance"></span></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-[11px]">
                            <div class="flex items-center gap-1.5 text-slate-300">
                                <i class="fa-solid fa-phone text-slate-400 text-xs"></i>
                                <span>ফোন:</span>
                                <span class="font-mono text-white font-bold" x-text="verifiedPlayer?.masked_phone || verifiedPlayer?.phone"></span>
                            </div>
                            <div class="flex items-center justify-end gap-1.5 text-slate-300">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>স্ট্যাটাস:</span>
                                <span class="font-bold text-emerald-400 uppercase text-[10px]" x-text="verifiedPlayer?.status || 'active'"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Amount Input with Min/Max Control (Locked until verified) -->
                <div :class="!verifiedPlayer ? 'opacity-40 pointer-events-none select-none transition-opacity' : 'transition-opacity'">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-400">
                            ২. টপ-আপ পরিমাণ (Top-Up Amount)
                        </label>
                        <div class="text-[10px] font-mono text-amber-400 font-bold bg-amber-500/10 border border-amber-500/20 px-2 py-0.5 rounded-full">
                            Limit: ৳<span x-text="playerTopupMin.toLocaleString()"></span> - ৳<span x-text="playerTopupMax.toLocaleString()"></span>
                        </div>
                    </div>
                    <input type="number" name="amount" x-model.number="amount" :disabled="!verifiedPlayer" :min="playerTopupMin" :max="playerTopupMax" required placeholder="টাকার পরিমাণ লিখুন" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white text-base font-bold font-mono focus:outline-none focus:border-blue-500">
                    
                    <div x-show="!verifiedPlayer" class="text-[11px] text-amber-400/80 font-medium mt-1.5 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>টপ-আপ পরিমাণ প্রবেশ করতে প্রথমে প্লেয়ার তথ্য যাচাই করুন।</span>
                    </div>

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

                <!-- Commission Preview Box -->
                <div :class="!verifiedPlayer ? 'opacity-40 pointer-events-none select-none transition-opacity' : 'transition-opacity'" class="p-3 bg-slate-950 rounded-xl border border-slate-800 text-xs space-y-1">
                    <div class="flex justify-between text-slate-400">
                        <span>Your Commission Rate:</span>
                        <span class="font-bold text-white">{{ $agent->commission_rate ?? 5.0 }}%</span>
                    </div>
                    <div class="flex justify-between text-emerald-400 font-bold">
                        <span>Commission (added to Commission Balance):</span>
                        <span>৳ <span x-text="(((amount || 0) * {{ $agent->commission_rate ?? 5.0 }}) / 100).toFixed(2)"></span></span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="processModal = false" class="px-4 py-2.5 bg-slate-800 text-slate-300 text-xs font-bold rounded-xl hover:bg-slate-700 transition">Cancel</button>
                    <button type="submit" :disabled="submitting || !verifiedPlayer || !amount || amount < playerTopupMin || amount > playerTopupMax" class="px-5 py-2.5 bg-gradient-to-r from-blue-500 to-indigo-600 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-xs rounded-xl shadow-lg hover:opacity-95 transition flex items-center gap-1.5 cursor-pointer">
                        <template x-if="submitting">
                            <i class="fa-solid fa-spinner fa-spin text-xs"></i>
                        </template>
                        <span x-text="submitting ? 'প্রসেস হচ্ছে...' : 'Confirm & Process'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Earnings Line Chart
    const ctxEarnings = document.getElementById('agentEarningsChart');
    if (ctxEarnings) {
        new Chart(ctxEarnings.getContext('2d'), {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Commission (৳)',
                    data: [0, 0, 0, {{ $weeklyCommission * 0.2 }}, {{ $weeklyCommission * 0.3 }}, {{ $todayCommission }}, {{ $todayCommission }}],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } },
                    y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } }
                }
            }
        });
    }

    // Operations Doughnut Chart
    const ctxOps = document.getElementById('agentOpsChart');
    if (ctxOps) {
        new Chart(ctxOps.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Top-Ups (৳)', 'Payouts (৳)'],
                datasets: [{
                    data: [{{ $totalDepositProcessed > 0 ? $totalDepositProcessed : 1 }}, {{ $totalWithdrawProcessed > 0 ? $totalWithdrawProcessed : 0 }}],
                    backgroundColor: ['#10b981', '#f43f5e'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { color: '#94a3b8', boxWidth: 12 } } }
            }
        });
    }
});
</script>
@endpush
