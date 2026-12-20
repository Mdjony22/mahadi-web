@extends('layouts.agent')

@section('title', 'Deposit Balance')
@section('page_title', 'Agent Main Balance Deposit')
@section('page_description', 'Request a deposit to replenish your Agent Main Balance using admin-configured corporate payment methods.')

@section('page_actions')
<a href="{{ route('agent.dashboard') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
    </svg>
    <span>Back to Dashboard</span>
</a>
@endsection

@section('content')
<div x-data="{ 
    selectedMethodId: {{ $paymentMethods->first()->id ?? 'null' }},
    methods: {{ json_encode($paymentMethods) }},
    amount: null,
    senderNumber: '',
    trxId: '',
    screenshotPreview: null,
    activeScreenshotModal: null,
    copiedText: false,

    get selectedMethod() {
        return this.methods.find(m => m.id == this.selectedMethodId) || {};
    },

    copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            this.copiedText = true;
            setTimeout(() => this.copiedText = false, 2000);
        });
    },

    handleFileSelect(event) {
        const file = event.target.files[0];
        if (file) {
            this.screenshotPreview = URL.createObjectURL(file);
        }
    }
}" class="space-y-4 sm:space-y-6 lg:space-y-8">

    <!-- Deposit Flow Step Container -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 lg:gap-8">

        <!-- Left: Payment Method Selection & Instructions (5 Cols) -->
        <div class="lg:col-span-5 space-y-4 sm:space-y-6">
            <div class="bg-slate-900 p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl">
                <h3 class="text-sm font-black text-white uppercase tracking-wider mb-4 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs">1</span>
                    <span>Select Payment Method</span>
                </h3>

                <!-- Methods Grid -->
                <div class="space-y-3">
                    @forelse($paymentMethods as $pm)
                        <div @click="selectedMethodId = {{ $pm->id }}"
                             class="p-4 rounded-2xl border cursor-pointer transition-all flex items-center justify-between"
                             :class="selectedMethodId == {{ $pm->id }} ? 'bg-blue-600/15 border-blue-500 shadow-lg shadow-blue-500/10' : 'bg-slate-950 border-slate-800 hover:border-slate-700'">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-center text-lg font-bold text-blue-400">
                                    <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-sm font-black text-white">{{ $pm->name }}</div>
                                    <div class="text-xs text-slate-400 font-mono">{{ $pm->type }} • Limits: ৳{{ number_format($pm->min_amount) }} - ৳{{ number_format($pm->max_amount) }}</div>
                                </div>
                            </div>
                            <div>
                                <span x-show="selectedMethodId == {{ $pm->id }}" class="text-blue-400 text-lg">
                                    <svg class="w-6 h-6 text-blue-400 inline" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                </span>
                                <span x-show="selectedMethodId != {{ $pm->id }}" class="text-slate-700 text-lg">
                                    <svg class="w-6 h-6 text-slate-700 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="9" stroke-width="2"/>
                                    </svg>
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400 text-xs bg-slate-950 rounded-2xl border border-slate-800">
                            No active deposit payment methods available. Please contact Admin.
                        </div>
                    @endforelse
                </div>

                <!-- Selected Method Payment Details Box -->
                <div x-show="selectedMethod.id" class="mt-6 p-5 rounded-2xl bg-slate-950 border border-blue-500/30 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-400 uppercase">Payment Account Number</span>
                        <button type="button" @click="copyToClipboard(selectedMethod.account_number)" class="text-xs font-bold px-2.5 py-1 rounded-lg bg-blue-500/20 text-blue-400 hover:bg-blue-500 hover:text-white transition flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                            <span x-text="copiedText ? 'Copied!' : 'Copy'"></span>
                        </button>
                    </div>
                    <div class="text-xl font-black text-amber-400 font-mono tracking-wider" x-text="selectedMethod.account_number"></div>
                    
                    <div x-show="selectedMethod.account_name" class="text-xs text-slate-300">
                        Account Name: <strong class="text-white" x-text="selectedMethod.account_name"></strong>
                    </div>

                    <!-- Instructions -->
                    <div class="pt-3 border-t border-slate-800 text-xs text-slate-400 space-y-1">
                        <div class="font-bold text-slate-300">Deposit Instructions:</div>
                        <p class="text-slate-300 leading-relaxed" x-text="selectedMethod.instructions_bn || selectedMethod.instructions_en || 'Make the payment to the above account, then enter Transaction ID & Screenshot below.'"></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Deposit Submission Form (7 Cols) -->
        <div class="lg:col-span-7">
            <div class="bg-slate-900 p-4 sm:p-6 lg:p-8 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl">
                <h3 class="text-sm font-black text-white uppercase tracking-wider mb-5 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-emerald-500 text-slate-950 flex items-center justify-center text-xs font-black">2</span>
                        <span>Submit Deposit Details</span>
                    </span>
                    <span class="text-xs text-amber-400 font-mono" x-text="selectedMethod.name"></span>
                </h3>

                <form action="{{ route('agent.deposit.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 sm:space-y-5">
                    @csrf
                    <input type="hidden" name="agent_payment_method_id" :value="selectedMethodId">

                    <!-- Deposit Amount -->
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Deposit Amount (BDT) *</label>
                        <div class="relative">
                            <span class="absolute left-4 top-3.5 text-slate-400 font-bold text-base">৳</span>
                            <input type="number" step="1" name="amount" x-model.number="amount" required placeholder="5000" class="w-full bg-slate-950 border border-slate-800 rounded-xl sm:rounded-2xl py-3 sm:py-3.5 pl-10 pr-4 text-white text-base sm:text-lg font-black focus:outline-none focus:border-emerald-500 transition">
                        </div>
                        <div class="flex justify-between text-[10px] sm:text-[11px] text-slate-500 mt-1.5 px-1">
                            <span>Min: ৳<span x-text="selectedMethod.min_amount || 100"></span></span>
                            <span>Max: ৳<span x-text="selectedMethod.max_amount || 500000"></span></span>
                        </div>
                    </div>

                    <!-- Sender Number / Account -->
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Sender Mobile / Bank Account (Optional)</label>
                        <input type="text" name="sender_number" x-model="senderNumber" placeholder="e.g. 017XXXXXXXX" class="w-full bg-slate-950 border border-slate-800 rounded-xl sm:rounded-2xl p-3 sm:p-3.5 text-white text-xs font-mono focus:outline-none focus:border-emerald-500 transition">
                    </div>

                    <!-- Transaction ID (TrxID) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Transaction ID (TrxID / Reference) *</label>
                        <input type="text" name="transaction_id" x-model="trxId" required placeholder="Enter receipt Transaction ID (e.g. 9J87KLA09)" class="w-full bg-slate-950 border border-slate-800 rounded-xl sm:rounded-2xl p-3 sm:p-3.5 text-white text-xs sm:text-sm font-mono font-bold focus:outline-none focus:border-emerald-500 uppercase transition">
                    </div>

                    <!-- Payment Screenshot Upload -->
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Payment Screenshot / Receipt (Optional)</label>
                        <div class="p-3 sm:p-4 bg-slate-950 border border-dashed border-slate-800 rounded-xl sm:rounded-2xl text-center cursor-pointer hover:border-slate-700 transition relative">
                            <input type="file" name="screenshot" @change="handleFileSelect" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <template x-if="!screenshotPreview">
                                <div class="space-y-1">
                                    <i class="fa-solid fa-cloud-arrow-up text-xl sm:text-2xl text-slate-500"></i>
                                    <div class="text-xs font-bold text-slate-300">Click to upload screenshot</div>
                                    <div class="text-[10px] text-slate-500">PNG, JPG, JPEG up to 5MB</div>
                                </div>
                            </template>
                            <template x-if="screenshotPreview">
                                <div class="flex items-center justify-center gap-3">
                                    <img :src="screenshotPreview" class="w-14 h-14 sm:w-16 sm:h-16 object-cover rounded-xl border border-slate-700">
                                    <div class="text-left text-xs">
                                        <span class="text-emerald-400 font-bold block">Screenshot Selected</span>
                                        <span class="text-[10px] text-slate-400">Click to change image</span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full py-3.5 sm:py-4 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-slate-950 font-black text-xs sm:text-sm rounded-xl sm:rounded-2xl shadow-xl shadow-emerald-500/20 transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>Submit Deposit Request</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Agent Deposit History -->
    <div class="bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-slate-800 flex items-center justify-between">
            <div>
                <h3 class="text-sm sm:text-base font-black text-white">Your Deposit Requests History</h3>
                <p class="text-[11px] sm:text-xs text-slate-400 mt-0.5">Track verification status of your agent balance deposits.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[650px]">
                <thead>
                    <tr class="bg-slate-950 text-[10px] sm:text-[11px] uppercase font-bold text-slate-400 tracking-wider">
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Deposit #</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Date & Time</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Method</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Amount</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Transaction ID</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Receipt</th>
                        <th class="px-4 sm:px-6 py-3 sm:py-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 text-xs">
                    @forelse($deposits as $dep)
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="px-6 py-4 font-mono font-bold text-white">
                                {{ $dep->deposit_number }}
                            </td>
                            <td class="px-6 py-4 text-slate-400">
                                {{ $dep->created_at->format('d M Y, h:i A') }}
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-200">
                                {{ $dep->payment_method_name }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-black text-emerald-400 text-sm">৳ {{ number_format($dep->amount, 2) }}</div>
                            </td>
                            <td class="px-6 py-4 font-mono font-bold text-amber-400">
                                {{ $dep->transaction_id }}
                            </td>
                            <td class="px-6 py-4">
                                @if($dep->payment_screenshot)
                                    <button type="button" @click="activeScreenshotModal = '{{ asset($dep->payment_screenshot) }}'" class="px-2.5 py-1 bg-blue-500/10 text-blue-400 hover:bg-blue-500 hover:text-white rounded-lg font-bold text-[10px] transition flex items-center gap-1">
                                        <i class="fa-solid fa-image"></i>
                                        <span>View</span>
                                    </button>
                                @else
                                    <span class="text-slate-600">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($dep->status === 'pending')
                                    <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20 uppercase tracking-wider flex items-center gap-1 w-fit">
                                        <i class="fa-solid fa-clock"></i>
                                        <span>Pending Review</span>
                                    </span>
                                @elseif($dep->status === 'approved')
                                    <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase tracking-wider flex items-center gap-1 w-fit">
                                        <i class="fa-solid fa-circle-check"></i>
                                        <span>Approved (+Balance)</span>
                                    </span>
                                @elseif($dep->status === 'rejected')
                                    <div>
                                        <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20 uppercase tracking-wider flex items-center gap-1 w-fit">
                                            <i class="fa-solid fa-circle-xmark"></i>
                                            <span>Rejected</span>
                                        </span>
                                        @if($dep->admin_note)
                                            <div class="text-[10px] text-slate-400 mt-1 max-w-xs">{{ $dep->admin_note }}</div>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500 text-xs">No deposit requests submitted yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($deposits->hasPages())
            <div class="px-6 py-4 border-t border-slate-800">
                {{ $deposits->links() }}
            </div>
        @endif
    </div>

    <!-- Screenshot Modal Viewer -->
    <div x-show="activeScreenshotModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
        <div @click.away="activeScreenshotModal = null" class="bg-slate-900 p-4 rounded-3xl max-w-2xl w-full border border-slate-800 shadow-2xl">
            <div class="flex justify-between items-center mb-3 px-2">
                <span class="text-xs font-bold text-white">Payment Receipt Preview</span>
                <button @click="activeScreenshotModal = null" class="text-slate-400 hover:text-white font-bold text-lg">&times;</button>
            </div>
            <div class="max-h-[75vh] overflow-auto rounded-2xl flex items-center justify-center bg-slate-950 p-2">
                <img :src="activeScreenshotModal" class="max-h-[70vh] object-contain rounded-xl shadow-lg">
            </div>
        </div>
    </div>

</div>
@endsection
