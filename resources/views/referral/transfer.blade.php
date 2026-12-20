@extends('layouts.referral')

@section('title', 'ব্যালেন্স স্থানান্তর')

@section('content')
<div class="space-y-6 max-w-4xl mx-auto" x-data="balanceTransferApp()">

    <!-- Header Card -->
    <div class="glass-card rounded-3xl p-4 sm:p-6 shadow-xl relative overflow-hidden">
        <div class="absolute -top-16 -right-16 w-48 h-48 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-base sm:text-lg font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-money-bill-transfer text-emerald-400"></i>
                    <span>ব্যালেন্স স্থানান্তর (Balance Transfer)</span>
                </h1>
                <p class="text-xs text-slate-400 mt-1">যেকোনো বিদ্যমান প্লেয়ার ইউজারকে (নিজ বা অন্য কারো) শনাক্ত করে সরাসরি ব্যালেন্স স্থানান্তর করুন</p>
            </div>

            <!-- Available Balance Tile -->
            <div class="w-full sm:w-auto bg-slate-900/90 px-4 py-3 rounded-2xl border border-slate-800 text-left sm:text-right">
                <div class="text-[10px] uppercase font-bold text-slate-400">উত্তোলনযোগ্য ব্যালেন্স</div>
                <div class="text-xl font-black text-emerald-400 font-mono">৳ {{ number_format($account->balance, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Transfer Limits Strip -->
    <div class="grid grid-cols-2 gap-3 text-xs">
        <div class="p-3 bg-slate-900/80 rounded-2xl border border-slate-800 text-center">
            <div class="text-[10px] uppercase font-bold text-slate-400">নূন্যতম ট্রান্সফার</div>
            <div class="text-sm sm:text-base font-black text-amber-400 font-mono mt-0.5">৳ {{ number_format($minTransfer, 2) }}</div>
        </div>
        <div class="p-3 bg-slate-900/80 rounded-2xl border border-slate-800 text-center">
            <div class="text-[10px] uppercase font-bold text-slate-400">সর্বোচ্চ ট্রান্সফার</div>
            <div class="text-sm sm:text-base font-black text-cyan-400 font-mono mt-0.5">৳ {{ number_format($maxTransfer, 2) }}</div>
        </div>
    </div>

    <!-- Main Transfer Flow Container -->
    <div class="glass-card rounded-3xl p-5 sm:p-6 shadow-xl space-y-6">

        <!-- Step 1: User Search Box -->
        <div>
            <div class="flex items-center justify-between mb-3 border-b border-slate-800 pb-2">
                <h2 class="text-xs sm:text-sm font-bold text-white flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 font-mono text-xs flex items-center justify-center font-bold">১</span>
                    <span>প্রাপক ইউজার অনুসন্ধান (Step 1: User Search)</span>
                </h2>
                <span class="text-[11px] text-slate-400">User ID / Username / Phone</span>
            </div>

            <div class="space-y-3">
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-xs">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input type="text"
                            x-model="searchQuery"
                            @keydown.enter.prevent="searchUser()"
                            :disabled="isSearching || recipient !== null"
                            class="w-full pl-10 pr-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white text-xs sm:text-sm placeholder-slate-500 focus:outline-none focus:border-emerald-400 focus:ring-1 focus:ring-emerald-400 disabled:opacity-60 transition"
                            placeholder="User ID (যেমন: Lak0001), Username অথবা ফোন নম্বর লিখুন...">
                    </div>

                    <template x-if="recipient === null">
                        <button type="button"
                            @click="searchUser()"
                            :disabled="isSearching || !searchQuery.trim()"
                            class="px-5 py-3 rounded-xl emerald-gradient-bg text-slate-950 font-bold text-xs uppercase tracking-wider hover:brightness-110 shadow disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center justify-center gap-2 shrink-0">
                            <span x-show="!isSearching"><i class="fa-solid fa-search"></i> ইউজার খুঁজুন</span>
                            <span x-show="isSearching" class="flex items-center gap-1.5">
                                <i class="fa-solid fa-spinner fa-spin"></i> অনুসন্ধান হচ্ছে...
                            </span>
                        </button>
                    </template>

                    <template x-if="recipient !== null">
                        <button type="button"
                            @click="resetRecipient()"
                            class="px-4 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition flex items-center justify-center gap-1.5 shrink-0">
                            <i class="fa-solid fa-rotate-left text-amber-400"></i>
                            <span>পরিবর্তন করুন</span>
                        </button>
                    </template>
                </div>

                <!-- Search Error Message -->
                <div x-show="searchError" x-cloak class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-400 shrink-0"></i>
                    <span x-text="searchError"></span>
                </div>
            </div>
        </div>

        <!-- Step 2: User Information Display -->
        <div x-show="recipient !== null" x-cloak class="space-y-3 pt-2 border-t border-slate-800">
            <div class="flex items-center justify-between">
                <h2 class="text-xs sm:text-sm font-bold text-white flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 font-mono text-xs flex items-center justify-center font-bold">২</span>
                    <span>শনাক্তকৃত ইউজার তথ্য (Step 2: User Information)</span>
                </h2>
                <span class="text-[10px] text-emerald-400 bg-emerald-500/10 px-2.5 py-0.5 rounded-full border border-emerald-500/20 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle-check"></i> ভেরিফাইড ইউজার
                </span>
            </div>

            <!-- Recipient Detail Card -->
            <div class="p-4 rounded-2xl bg-gradient-to-r from-slate-900 via-slate-900/90 to-slate-900 border border-emerald-500/30 shadow-inner">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400">User ID</div>
                        <div class="text-sm font-black text-amber-400 font-mono mt-0.5" x-text="recipient ? recipient.player_id : ''"></div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400">Username</div>
                        <div class="text-sm font-bold text-white font-mono mt-0.5" x-text="recipient ? recipient.username : ''"></div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400">নাম (Name)</div>
                        <div class="text-sm font-medium text-slate-200 mt-0.5" x-text="recipient ? recipient.name : ''"></div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400">ফোন (Phone)</div>
                        <div class="text-sm font-mono text-slate-300 mt-0.5" x-text="recipient ? recipient.masked_phone : ''"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 3: Balance Transfer Form -->
        <div x-show="recipient !== null" x-cloak class="pt-2 border-t border-slate-800">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs sm:text-sm font-bold text-white flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 font-mono text-xs flex items-center justify-center font-bold">৩</span>
                    <span>ট্রান্সফার পরিমাণ ও নিশ্চিতকরণ (Step 3: Transfer Amount)</span>
                </h2>
            </div>

            <form method="POST" action="{{ route('referral.transfer.submit') }}" class="space-y-4" @submit="isSubmitting = true">
                @csrf
                <input type="hidden" name="recipient_identifier" :value="recipient ? (recipient.player_id || recipient.username) : ''">

                <div>
                    <label for="amount" class="block text-xs font-bold text-slate-300 mb-1.5">
                        স্থানান্তরের পরিমাণ (BDT) <span class="text-rose-400">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 font-bold text-sm">৳</span>
                        <input type="number" step="0.01" min="{{ $minTransfer }}" max="{{ min($maxTransfer, (float)$account->balance) }}"
                            id="amount" name="amount" x-model="transferAmt" required
                            class="w-full pl-9 pr-24 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white font-mono text-sm focus:outline-none focus:border-emerald-400 focus:ring-1 focus:ring-emerald-400 transition"
                            placeholder="0.00">
                        <button type="button" @click="transferAmt = '{{ (float)$account->balance }}'"
                            class="absolute inset-y-1.5 right-1.5 px-3 bg-slate-800 hover:bg-slate-700 text-amber-400 text-xs font-bold rounded-lg transition">
                            MAX
                        </button>
                    </div>
                </div>

                <!-- Quick Amount Buttons -->
                <div class="flex flex-wrap gap-2 pt-1">
                    @foreach([100, 500, 1000, 5000, 10000] as $preset)
                        @if($preset >= $minTransfer && $preset <= $maxTransfer)
                            <button type="button" @click="transferAmt = '{{ $preset }}'"
                                class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 border border-slate-800 rounded-lg text-slate-300 text-xs font-mono font-bold transition">
                                ৳ {{ number_format($preset) }}
                            </button>
                        @endif
                    @endforeach
                </div>

                <div class="pt-3">
                    <button type="submit"
                        :disabled="isSubmitting || (parseFloat(transferAmt) || 0) < {{ $minTransfer }} || (parseFloat(transferAmt) || 0) > {{ min($maxTransfer, (float)$account->balance) }}"
                        class="w-full py-3.5 px-4 rounded-xl emerald-gradient-bg text-slate-950 font-black text-sm uppercase tracking-wider hover:brightness-110 shadow-lg shadow-emerald-500/20 active:scale-[0.99] transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                        <i class="fa-solid fa-paper-plane" x-show="!isSubmitting"></i>
                        <i class="fa-solid fa-spinner fa-spin" x-show="isSubmitting"></i>
                        <span x-text="isSubmitting ? 'স্থানান্তর সম্পন্ন হচ্ছে...' : 'ব্যালেন্স স্থানান্তর কনফার্ম করুন'"></span>
                    </button>

                    @if((float)$account->balance < $minTransfer)
                        <span class="text-[11px] text-rose-400 block text-center mt-2">
                            ট্রান্সফার করার জন্য আপনার অ্যাকাউন্টে নূন্যতম ৳ {{ number_format($minTransfer, 2) }} ব্যালেন্স থাকতে হবে।
                        </span>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Transfer History Table -->
    <div class="glass-card rounded-3xl p-4 sm:p-6 shadow-xl space-y-4">
        <h3 class="text-xs sm:text-sm font-bold text-white flex items-center gap-2 border-b border-slate-800 pb-3">
            <i class="fa-solid fa-clock-rotate-left text-amber-400"></i>
            <span>স্থানান্তর ইতিহাস (Transfer Audit History)</span>
        </h3>

        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left text-xs min-w-[600px]">
                <thead>
                    <tr class="text-[10px] uppercase font-bold text-slate-400 border-b border-slate-800/80">
                        <th class="py-3 px-3">Date & Time</th>
                        <th class="py-3 px-3">Transfer Reference</th>
                        <th class="py-3 px-3">Destination Player</th>
                        <th class="py-3 px-3 text-right">Amount</th>
                        <th class="py-3 px-3 text-right">Balance After</th>
                        <th class="py-3 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 font-sans">
                    @forelse($transfers as $trf)
                        <tr class="hover:bg-slate-900/50 transition">
                            <td class="py-3.5 px-3 font-mono text-slate-400 text-[11px]">
                                {{ $trf->created_at->format('d M Y, h:i A') }}
                            </td>
                            <td class="py-3.5 px-3 font-mono text-amber-400 font-bold">
                                {{ $trf->transfer_reference }}
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="font-bold text-white">{{ $trf->player->username ?? 'Player' }}</div>
                                <div class="text-[10px] text-slate-500 font-mono">{{ $trf->player->player_id ?? '' }}</div>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono font-black text-emerald-400">
                                ৳ {{ number_format($trf->amount, 2) }}
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono text-slate-400">
                                ৳ {{ number_format($trf->balance_after, 2) }}
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-flex items-center text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
                                    {{ ucfirst($trf->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-500 text-xs">
                                কোনো ট্রান্সফার রেকর্ড পাওয়া যায়নি।
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transfers->hasPages())
            <div class="pt-4 border-t border-slate-800">
                {{ $transfers->links() }}
            </div>
        @endif
    </div>
</div>

<script>
function balanceTransferApp() {
    return {
        searchQuery: '{{ old('recipient_identifier', '') }}',
        isSearching: false,
        searchError: '',
        recipient: null,
        transferAmt: '{{ old('amount', '') }}',
        isSubmitting: false,

        init() {
            @if(old('recipient_identifier'))
                this.searchUser();
            @endif
        },

        async searchUser() {
            const query = this.searchQuery.trim();
            if (!query) {
                this.searchError = 'অনুগ্রহ করে User ID, Username অথবা Phone Number লিখুন।';
                return;
            }
            this.isSearching = true;
            this.searchError = '';
            try {
                const response = await fetch('{{ route('referral.search-user') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ query: query })
                });
                const res = await response.json();
                if (res.success && res.data) {
                    this.recipient = res.data;
                } else {
                    this.searchError = res.message || 'ইউজার খুঁজে পাওয়া যায়নি।';
                    this.recipient = null;
                }
            } catch (err) {
                this.searchError = 'নেটওয়ার্ক বা সিস্টেম ত্রুটি। দয়া করে পুনরায় চেষ্টা করুন।';
                this.recipient = null;
            } finally {
                this.isSearching = false;
            }
        },

        resetRecipient() {
            this.recipient = null;
            this.searchError = '';
            this.transferAmt = '';
        }
    }
}
</script>
@endsection
