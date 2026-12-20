@extends('layouts.agent')

@section('title', 'Home')

@section('content')
<div x-data="{ 
    hideBalance: false,
    processModal: false, 
    trxType: 'deposit', 
    targetUser: '', 
    amount: null,
    playerTopupMin: {{ (float)\App\Models\Setting::get('player_topup_min_amount', 50) }},
    playerTopupMax: {{ (float)\App\Models\Setting::get('player_topup_max_amount', 50000) }},
    agentMainBalance: {{ (float)$agentBalance }},
    agentCommBalance: {{ (float)$commissionBalance }},
    pendingWithdrawCount: {{ (int)$pendingWithdrawCount }},
    todayCommission: {{ (float)($todayCommission ?? 0) }},
    totalBalance: {{ (float)$totalBalance }},
    transactions: {{ json_encode($recentTransactionsList) }},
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
                this.fetchLiveTransactions();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'সফল (Success)',
                        text: successMsg,
                        confirmButtonColor: '#10b981',
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert(successMsg);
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
    },
    fetchLiveTransactions() {
        fetch('{{ route('agent.recent-transactions-live') }}')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.transactions = data.recent_transactions;
                    this.agentMainBalance = data.agent_balance;
                    this.agentCommBalance = data.commission_balance;
                    this.pendingWithdrawCount = data.pending_withdraw_count;
                    if (data.today_commission !== undefined) {
                        this.todayCommission = data.today_commission;
                    }
                    if (data.total_balance !== undefined) {
                        this.totalBalance = data.total_balance;
                    }
                }
            })
            .catch(() => {});
    },
    init() {
        setInterval(() => {
            this.fetchLiveTransactions();
        }, 3000);
    }
}" @open-process-modal.window="processModal = true" class="max-w-md mx-auto space-y-4 pt-1 sm:pt-2">

    <!-- ======================================================== -->
    <!-- 1. MAIN EPOS / BALANCE CARD (Exact Match to Screenshot)  -->
    <!-- ======================================================== -->
    <div class="bg-[#151c2e] border border-slate-800/80 rounded-3xl p-5 sm:p-6 shadow-2xl relative overflow-hidden">
        
        <!-- Top Row: Eye Icon (Left) & Daily Commission Pill (Right) -->
        <div class="flex items-start justify-between">
            <!-- Eye Toggle Button -->
            <button type="button" @click="hideBalance = !hideBalance" class="w-10 h-10 rounded-xl bg-[#1d273e] text-slate-300 hover:text-white flex items-center justify-center transition border border-slate-700/30 shadow-inner cursor-pointer" title="Toggle balance visibility">
                <!-- Eye Open -->
                <svg x-show="!hideBalance" class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <!-- Eye Closed (Slash) -->
                <svg x-show="hideBalance" x-cloak class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                </svg>
            </button>
            <div class="text-[11px] text-blue-400 font-mono font-semibold pt-1">Agent ID: {{ $agentCode }}</div>
            <!-- Daily Commission Badge Pill -->
            <div class="bg-[#0b2622] border border-emerald-500/20 rounded-xl px-3.5 py-1.5 text-right shadow-inner">
                <div class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">DAILY COMMISSION</div>
                <div class="text-sm font-bold text-[#00e676] font-mono mt-0.5 flex items-center justify-end gap-1">
                    <span>+</span>
                    <span x-text="hideBalance ? '••••' : Number(todayCommission).toFixed(2)"></span>
                    <span>৳</span>
                </div>
            </div>
        </div>

        <!-- Middle: EPOS limit, Big Balance, Sub-balance -->
        <div class="mt-4">
            <div class="text-xs text-slate-400 font-medium tracking-wide">EPOS limit</div>
            <div class="text-3xl sm:text-4xl font-extrabold text-white font-mono mt-1 tracking-tight flex items-baseline gap-1.5">
                <span x-text="hideBalance ? '••••••' : Number(agentMainBalance).toFixed(2)"></span>
                <span class="text-xl sm:text-2xl font-normal text-slate-200">৳</span>
            </div>
            <div class="text-xs text-slate-400 font-mono mt-1 flex items-center gap-1">
                <span>Balance:</span>
                <span x-text="hideBalance ? '••••••••' : Number(totalBalance).toFixed(2)"></span>
                <span>৳</span>
            </div>
        </div>

        <!-- Bottom: Progress Bar -->
        <div class="w-full bg-[#1b253b] h-1.5 rounded-full mt-5 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-blue-600 to-indigo-500" style="width: 78%;"></div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 2. ACTION BUTTONS ROW (Player Top-Up & Withdraw)        -->
    <!-- ======================================================== -->
    <div class="grid grid-cols-2 gap-3">
        <!-- Player Top-Up Button -->
        <button type="button" @click="processModal = true" class="bg-[#151c2e] hover:bg-[#1a233a] border border-slate-800/80 rounded-2xl py-3.5 px-4 flex items-center justify-center gap-2.5 transition shadow-lg group cursor-pointer">
            <div class="w-7 h-7 rounded-lg bg-[#0d2a26] text-[#00e676] flex items-center justify-center font-bold text-sm group-hover:scale-110 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 5L5 19m0 0h10M5 19V9"/>
                </svg>
            </div>
            <span class="text-sm sm:text-base font-bold text-[#00e676]">Player Top-Up</span>
        </button>

        <!-- Withdraw Button -->
        <a href="{{ route('agent.requests') }}" class="bg-[#151c2e] hover:bg-[#1a233a] border border-slate-800/80 rounded-2xl py-3.5 px-4 flex items-center justify-center gap-2.5 transition shadow-lg relative group">
            <!-- Top Right Pending Requests Notification Badge -->
            <span x-show="pendingWithdrawCount > 0" x-text="pendingWithdrawCount" class="w-5 h-5 rounded-full bg-[#3b82f6] text-white text-[10px] font-black flex items-center justify-center absolute -top-1.5 -right-1.5 shadow-md"></span>
            <div class="w-7 h-7 rounded-lg bg-[#2e1823] text-[#ff4b55] flex items-center justify-center font-bold text-sm group-hover:scale-110 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 19L19 5m0 0H9m10 0v10"/>
                </svg>
            </div>
            <span class="text-sm sm:text-base font-bold text-[#ff4b55]">Withdraw</span>
        </a>
    </div>

    <!-- ======================================================== -->
    <!-- 3. RECENT TRANSACTIONS SECTION (Live Auto-Updating)       -->
    <!-- ======================================================== -->
    <div class="pt-2">
        <div class="flex items-center justify-between mb-3 px-1">
            <div class="flex items-center gap-2">
                <h3 class="text-base font-bold text-white tracking-wide">Recent transactions</h3>
                <div class="flex items-center gap-1 bg-emerald-500/10 border border-emerald-500/20 px-2 py-0.5 rounded-full">
                    <span class="relative flex h-2 w-2">
                      <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                      <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span class="text-[9px] font-bold text-emerald-400 font-mono uppercase tracking-wider">LIVE</span>
                </div>
            </div>
            <a href="{{ route('agent.transactions') }}" class="text-xs font-semibold text-blue-400 hover:text-blue-300">View all</a>
        </div>

        <div class="space-y-2.5 max-h-[580px] overflow-y-auto pr-1">
            <template x-for="(req, index) in transactions" :key="req.id">
                <div class="space-y-2">
                    <!-- Date Group Header when date changes -->
                    <template x-if="index === 0 || transactions[index - 1].date_group !== req.date_group">
                        <div class="sticky top-0 z-10 py-1 px-3 my-2 bg-[#0c111e]/95 backdrop-blur-md border border-slate-800/90 rounded-xl flex items-center justify-between text-xs shadow-md">
                            <span class="font-bold text-slate-300 flex items-center gap-1.5 text-[11px]">
                                <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span x-text="req.date_group"></span>
                            </span>
                            <span class="text-[10px] text-emerald-400 font-mono font-bold" x-text="req.daily_summary || ''"></span>
                        </div>
                    </template>

                    <!-- Transaction Row -->
                    <div class="bg-[#151c2e] border border-slate-800/60 rounded-2xl p-3.5 sm:p-4 flex items-center justify-between transition hover:border-slate-700">
                        <div class="flex items-center gap-3">
                            <!-- Dynamic Icon based on type -->
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 relative"
                                 :class="{
                                     'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20': req.type === 'deposit',
                                     'bg-purple-500/10 text-purple-400 border border-purple-500/20': req.type === 'admin_adjustment',
                                     'bg-amber-500/10 text-amber-400 border border-amber-500/20': req.is_pending || req.type === 'withdraw_request' || req.type === 'commission',
                                     'bg-rose-500/10 text-rose-400 border border-rose-500/20': req.type === 'withdraw' && !req.is_pending
                                 }">
                                <template x-if="req.type === 'deposit'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                                    </svg>
                                </template>
                                <template x-if="req.type === 'admin_adjustment'">
                                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                </template>
                                <template x-if="req.type === 'commission'">
                                    <span class="text-xs font-black text-amber-400">%</span>
                                </template>
                                <template x-if="req.is_pending || req.type === 'withdraw_request'">
                                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </template>
                                <template x-if="req.type === 'withdraw' && !req.is_pending">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                                    </svg>
                                </template>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-white font-mono" x-text="req.number"></span>
                                    <template x-if="req.badge_label">
                                        <span class="text-[9px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider"
                                              :class="{
                                                  'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30': req.type === 'deposit',
                                                  'bg-purple-500/15 text-purple-400 border border-purple-500/40': req.type === 'admin_adjustment',
                                                  'bg-amber-500/15 text-amber-400 border border-amber-500/40 animate-pulse': req.is_pending,
                                                  'bg-amber-500/15 text-amber-400 border border-amber-500/40': !req.is_pending && req.type === 'commission',
                                                  'bg-rose-500/10 text-rose-400 border border-rose-500/30': req.type === 'withdraw' && !req.is_pending,
                                                  'bg-slate-800 text-slate-400': !req.is_pending && !['deposit', 'admin_adjustment', 'commission', 'withdraw'].includes(req.type)
                                              }"
                                              x-text="req.badge_label">
                                        </span>
                                    </template>
                                </div>
                                <div class="text-[11px] text-slate-400 font-mono mt-0.5" x-text="req.player_id"></div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold font-mono"
                                 :class="{
                                     'text-emerald-400': req.type === 'deposit' || req.type === 'admin_adjustment',
                                     'text-amber-400': req.is_pending || req.type === 'commission',
                                     'text-rose-400': !req.is_pending && (req.type === 'withdraw' || req.type === 'withdraw_request')
                                 }"
                                 x-text="req.amount">
                            </div>
                            <div class="text-[10px] sm:text-[11px] text-slate-400 font-mono mt-0.5" x-text="req.formatted_date"></div>
                        </div>
                    </div>
                </div>
            </template>

            <template x-if="!transactions || transactions.length === 0">
                <div class="bg-[#151c2e] border border-slate-800/60 rounded-2xl p-6 text-center text-slate-400 text-xs font-mono">
                    No recent transactions found.
                </div>
            </template>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 4. QUICK TOP-UP MODAL (Working Instant Top-Up)          -->
    <!-- ======================================================== -->
    <div x-show="processModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-3 sm:p-4">
        <div @click.away="processModal = false" class="bg-[#151c2e] rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 border border-slate-800 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-black text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-yellow-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span>Process Player Top-Up</span>
                </h3>
                <button type="button" @click="processModal = false" class="text-slate-400 hover:text-white cursor-pointer transition p-1 hover:bg-slate-800 rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>

            <form action="{{ route('agent.transaction.process') }}" method="POST" class="space-y-4" @submit.prevent="submitTopupForm($event)">
                @csrf
                <input type="hidden" name="type" value="deposit">
                <input type="hidden" name="verified_username" :value="verifiedPlayer ? verifiedPlayer.username : ''">
                <input type="hidden" name="verified_user_id" :value="verifiedPlayer ? verifiedPlayer.id : ''">

                <!-- Process Error Alert -->
                <div x-show="processError" x-cloak class="p-3 bg-rose-500/15 border border-rose-500/40 rounded-xl text-rose-300 text-xs flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span x-text="processError"></span>
                </div>

                <!-- Agent Balance Preview -->
                <div class="p-3.5 bg-[#0e1320] rounded-xl border border-slate-800 text-xs flex justify-between items-center">
                    <span class="text-slate-400">Your Main Usable Balance:</span>
                    <span class="font-black text-amber-400 font-mono">৳ {{ number_format($agentBalance, 2) }}</span>
                </div>

                <!-- 1. Target Player Identifier with Live Verification -->
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5 flex items-center justify-between">
                        <span>১. প্লেয়ার তথ্য যাচাই (Verify Player)</span>
                        <span x-show="verifiedPlayer" x-cloak class="text-emerald-400 font-bold text-[11px] flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            যাচাইকৃত (Verified)
                        </span>
                    </label>

                    <div class="relative flex items-center">
                        <input type="text" name="target_user" x-model="targetUser" 
                               @keydown.enter.prevent="verifyPlayerAccount()"
                               @input="verifiedPlayer = null; verifyError = ''"
                               :readonly="verifiedPlayer !== null"
                               required 
                               placeholder="ইউজারনেম, ফোন বা আইডি লিখুন (যেমন: LAK-00004)" 
                               class="w-full bg-[#0e1320] border rounded-xl py-3 pl-3.5 pr-28 text-white text-xs focus:outline-none transition font-medium"
                               :class="verifiedPlayer ? 'border-emerald-500/60 bg-emerald-950/15' : (verifyError ? 'border-rose-500/60' : 'border-slate-800 focus:border-blue-500')">

                        <!-- Verify / Change Button Inside Input -->
                        <div class="absolute right-1.5 top-1/2 -translate-y-1/2 flex items-center">
                            <template x-if="!verifiedPlayer">
                                <button type="button" @click="verifyPlayerAccount()" :disabled="verifying || !targetUser"
                                        class="px-3.5 py-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 disabled:opacity-40 text-white font-bold text-xs rounded-lg shadow-md transition flex items-center gap-1.5 cursor-pointer">
                                    <template x-if="verifying">
                                        <svg class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    </template>
                                    <template x-if="!verifying">
                                        <svg class="w-3.5 h-3.5 text-blue-200" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    </template>
                                    <span x-text="verifying ? 'যাচাই হচ্ছে...' : 'ভেরিফাইড'"></span>
                                </button>
                            </template>
                            <template x-if="verifiedPlayer">
                                <button type="button" @click="resetVerification()"
                                        class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[10px] rounded-lg transition flex items-center gap-1 cursor-pointer">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>পরিবর্তন</span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Error Alert -->
                    <div x-show="verifyError" x-cloak class="mt-2 p-2.5 bg-rose-500/10 border border-rose-500/30 rounded-xl text-rose-400 text-xs flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-text="verifyError"></span>
                    </div>

                    <!-- Verified Player Info Card (Modern Glassmorphic Look) -->
                    <div x-show="verifiedPlayer" x-cloak class="mt-2.5 p-3.5 bg-gradient-to-br from-[#0c231e] to-[#0f1b29] border border-emerald-500/40 rounded-2xl shadow-lg relative overflow-hidden transition-all duration-300">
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
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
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

                <!-- 2. Amount Input with Min/Max Control (Unlocked after verification) -->
                <div :class="!verifiedPlayer ? 'opacity-40 pointer-events-none' : ''" class="transition-all duration-300">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-400">
                            <span>২. টপ-আপ পরিমাণ (Top-Up Amount)</span>
                            <span x-show="!verifiedPlayer" class="text-[10px] text-amber-400/80 font-normal ml-1">(আগে প্লেয়ার যাচাই করুন)</span>
                        </label>
                        <div class="text-[10px] font-mono text-amber-400 font-bold bg-amber-500/10 border border-amber-500/20 px-2 py-0.5 rounded-full">
                            Limit: ৳<span x-text="playerTopupMin.toLocaleString()"></span> - ৳<span x-text="playerTopupMax.toLocaleString()"></span>
                        </div>
                    </div>
                    <input type="number" name="amount" x-model.number="amount" :disabled="!verifiedPlayer" :min="playerTopupMin" :max="playerTopupMax" required placeholder="1000" class="w-full bg-[#0e1320] border border-slate-800 rounded-xl p-3 text-white text-base font-bold font-mono focus:outline-none focus:border-blue-500">
                    
                    <!-- Quick Amount Pills -->
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <template x-for="amt in getQuickPills()" :key="amt">
                            <button type="button" @click="amount = amt" :disabled="!verifiedPlayer" class="px-2.5 py-1 bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 border border-blue-500/20 rounded-lg text-[11px] font-bold transition font-mono cursor-pointer" x-text="'+৳' + amt.toLocaleString()"></button>
                        </template>
                    </div>

                    <!-- Limit Validation Alert -->
                    <div x-show="amount && (amount < playerTopupMin || amount > playerTopupMax)" x-cloak class="mt-2 text-[11px] font-bold text-rose-400 bg-rose-500/10 border border-rose-500/20 rounded-xl p-2 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>Amount must be between ৳<span x-text="playerTopupMin"></span> and ৳<span x-text="playerTopupMax"></span></span>
                    </div>
                </div>

                <!-- 3. Commission Preview Box -->
                <div x-show="verifiedPlayer" x-cloak class="p-3.5 bg-[#0e1320] rounded-xl border border-slate-800 text-xs space-y-1.5">
                    <div class="flex justify-between text-slate-400">
                        <span>Your Commission Rate:</span>
                        <span class="font-bold text-white font-mono">{{ $agent->commission_rate ?? 5.0 }}%</span>
                    </div>
                    <div class="flex justify-between text-emerald-400 font-bold">
                        <span>Commission (added to Commission Balance):</span>
                        <span class="font-mono">৳ <span x-text="(((amount || 0) * {{ $agent->commission_rate ?? 5.0 }}) / 100).toFixed(2)"></span></span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="processModal = false" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="submitting || !verifiedPlayer || !amount || amount < playerTopupMin || amount > playerTopupMax"
                            class="px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-500/20 transition cursor-pointer flex items-center gap-1.5">
                        <template x-if="submitting">
                            <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        </template>
                        <template x-if="!submitting">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </template>
                        <span x-text="submitting ? 'প্রসেস হচ্ছে...' : 'Confirm & Process'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
