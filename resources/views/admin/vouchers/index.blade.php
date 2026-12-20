@extends('layouts.admin')

@section('title', 'Promo Voucher Management')
@section('page_title', 'Promo Voucher Management')
@section('page_description', 'Create, manage, and audit promo voucher codes, set bonus amounts, maximum redemption limits, expiration dates, and monitor player claims.')

@section('page_actions')
    @php $authUser = $adminAuthUser ?? (Auth::guard('admin')->user() ?? Auth::user()); @endphp
    <div class="flex items-center gap-2">
        @if($authUser && $authUser->hasPermission('manage_vouchers'))
        <a href="{{ route('admin.vouchers.claims') }}" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs rounded-xl border border-slate-700 shadow transition flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Claims Audit History</span>
        </a>
        @endif
        <button type="button" @click="$dispatch('open-create-voucher-modal')" class="px-4 py-2.5 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 font-bold text-xs rounded-xl shadow-lg transition flex items-center gap-2">
            <i class="fa-solid fa-plus"></i>
            <span>Create Promo Voucher</span>
        </button>
    </div>
@endsection

@section('content')
<div x-data="{
    createModal: false,
    editModal: false,
    currentVoucher: {},
    generateRandomCode() {
        const prefix = 'LAK';
        const randomNum = Math.floor(1000 + Math.random() * 9000);
        return prefix + randomNum;
    },
    openEdit(voucher) {
        this.currentVoucher = voucher;
        this.editModal = true;
    }
}" @open-create-voucher-modal.window="createModal = true" class="space-y-6">

    <!-- 1. KPI Statistic Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Vouchers -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Vouchers</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total_vouchers']) }}</div>
                <div class="text-[11px] text-gray-400 mt-1">Generated campaigns</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-ticket"></i>
            </div>
        </div>

        <!-- Active Vouchers -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Active Vouchers</span>
                <div class="text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['active_vouchers']) }}</div>
                <div class="text-[11px] text-emerald-400 mt-1">Open for player claims</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <!-- Total Redemptions / Claims -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Redemptions</span>
                <div class="text-2xl font-black text-blue-500 mt-1">{{ number_format($stats['total_claims']) }}</div>
                <div class="text-[11px] text-blue-400 mt-1">Claimed by players</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <!-- Total Disbursed Bonus -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Bonus Given</span>
                <div class="text-2xl font-black text-amber-400 mt-1 font-mono">৳ {{ number_format($stats['total_disbursed'], 2) }}</div>
                <div class="text-[11px] text-amber-500/80 mt-1">Disbursed cash balance</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-400 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>
    </div>

    <!-- 2. Search & Filter Bar -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <form action="{{ route('admin.vouchers.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3 items-center justify-between">
            <div class="relative w-full sm:w-80">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3.5 text-xs text-gray-400"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by voucher code or title..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs rounded-xl pl-9 pr-4 py-2.5 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto">
                <select name="status" onchange="this.form.submit()" class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2.5 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active & Valid</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Deactivated / Disabled</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired Vouchers</option>
                </select>

                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.vouchers.index') }}" class="px-3 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300 rounded-xl text-xs font-semibold hover:bg-gray-200 dark:hover:bg-slate-600 transition flex items-center gap-1">
                        <i class="fa-solid fa-xmark"></i>
                        <span>Reset</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- 3. Vouchers Data Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600 dark:text-slate-300">
                <thead class="bg-gray-50 dark:bg-slate-900/80 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 border-b border-gray-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3.5 px-4">Promo Code</th>
                        <th class="py-3.5 px-4">Title & Details</th>
                        <th class="py-3.5 px-4">Bonus Cash</th>
                        <th class="py-3.5 px-4">Min Turnover</th>
                        <th class="py-3.5 px-4">Redemption Progress</th>
                        <th class="py-3.5 px-4">Expiry Date</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    @forelse($vouchers as $voucher)
                        @php
                            $isExpired = $voucher->expires_at && $voucher->expires_at->isPast();
                            $isMaxed = $voucher->claims_count >= $voucher->max_claims;
                            $percent = $voucher->max_claims > 0 ? min(100, round(($voucher->claims_count / $voucher->max_claims) * 100)) : 0;
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-750 transition">
                            <!-- Code -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 bg-amber-400/15 border border-amber-400/30 text-amber-500 font-mono font-black text-xs rounded-lg tracking-wider">
                                        {{ $voucher->code }}
                                    </span>
                                    <button type="button" @click="navigator.clipboard.writeText('{{ $voucher->code }}'); Swal.fire({ icon: 'success', title: 'Copied!', text: 'Voucher code {{ $voucher->code }} copied', timer: 1200, showConfirmButton: false })" class="text-gray-400 hover:text-amber-400 transition" title="Copy Code">
                                        <i class="fa-solid fa-copy text-xs"></i>
                                    </button>
                                </div>
                            </td>

                            <!-- Title -->
                            <td class="py-4 px-4">
                                <div class="font-bold text-gray-900 dark:text-white text-xs">{{ $voucher->title }}</div>
                                <div class="text-[10.5px] text-gray-400">ID: #{{ $voucher->id }} • Created: {{ $voucher->created_at->format('d M Y') }}</div>
                            </td>

                            <!-- Bonus Amount -->
                            <td class="py-4 px-4 whitespace-nowrap font-mono font-bold text-emerald-500 text-sm">
                                ৳ {{ number_format($voucher->amount, 2) }}
                            </td>

                            <!-- Min Turnover -->
                            <td class="py-4 px-4 whitespace-nowrap font-mono text-xs text-gray-700 dark:text-slate-300">
                                @if($voucher->min_turnover > 0)
                                    ৳ {{ number_format($voucher->min_turnover, 2) }}
                                @else
                                    <span class="text-gray-400">None (0x)</span>
                                @endif
                            </td>

                            <!-- Claims Progress -->
                            <td class="py-4 px-4 min-w-[160px]">
                                <div class="flex items-center justify-between text-[11px] mb-1">
                                    <span class="font-semibold text-gray-700 dark:text-slate-200">{{ $voucher->claims_count }} / {{ $voucher->max_claims }}</span>
                                    <span class="text-gray-400 font-mono">{{ $percent }}%</span>
                                </div>
                                <div class="w-full bg-gray-100 dark:bg-slate-700 h-1.5 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all {{ $isMaxed ? 'bg-rose-500' : 'bg-gradient-to-r from-amber-400 to-amber-500' }}" style="width: {{ $percent }}%"></div>
                                </div>
                            </td>

                            <!-- Expiry Date -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if($voucher->expires_at)
                                    <div class="{{ $isExpired ? 'text-rose-500 font-semibold' : 'text-gray-700 dark:text-slate-300' }}">
                                        {{ $voucher->expires_at->format('d M Y, h:i A') }}
                                    </div>
                                    @if($isExpired)
                                        <span class="inline-block px-1.5 py-0.5 text-[9px] font-bold bg-rose-500/10 text-rose-400 rounded">Expired</span>
                                    @else
                                        <span class="text-[10px] text-gray-400">{{ $voucher->expires_at->diffForHumans() }}</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">Never (Lifetime)</span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                <form action="{{ route('admin.vouchers.toggle', $voucher->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase transition {{ $voucher->is_active && !$isExpired && !$isMaxed ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $voucher->is_active && !$isExpired && !$isMaxed ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                                        <span>{{ $voucher->is_active ? ($isExpired ? 'Expired' : ($isMaxed ? 'Full' : 'Active')) : 'Disabled' }}</span>
                                    </button>
                                </form>
                            </td>

                            <!-- Actions -->
                            <td class="py-4 px-4 whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- View Claims for this voucher -->
                                    <a href="{{ route('admin.vouchers.claims', ['voucher_id' => $voucher->id]) }}" class="p-2 bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 rounded-xl transition" title="View Claims History">
                                        <i class="fa-solid fa-list-check"></i>
                                    </a>

                                    <!-- Edit Voucher Modal Trigger -->
                                    <button type="button" @click="openEdit({
                                        id: {{ $voucher->id }},
                                        code: '{{ addslashes($voucher->code) }}',
                                        title: '{{ addslashes($voucher->title) }}',
                                        amount: '{{ $voucher->amount }}',
                                        min_turnover: '{{ $voucher->min_turnover }}',
                                        max_claims: {{ $voucher->max_claims }},
                                        is_active: {{ $voucher->is_active ? 'true' : 'false' }},
                                        expires_at: '{{ $voucher->expires_at ? $voucher->expires_at->format('Y-m-d\TH:i') : '' }}'
                                    })" class="p-2 bg-amber-400/10 hover:bg-amber-400/20 text-amber-500 rounded-xl transition" title="Edit Voucher">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <!-- Delete Voucher -->
                                    <form action="{{ route('admin.vouchers.destroy', $voucher->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete voucher code \'{{ $voucher->code }}\'?');" class="inline">
                                        @csrf
                                        <button type="submit" class="p-2 bg-rose-500/10 hover:bg-rose-500/20 text-rose-500 rounded-xl transition" title="Delete Voucher">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 text-gray-400">
                                <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-400 flex items-center justify-center text-xl mx-auto mb-3">
                                    <i class="fa-solid fa-ticket"></i>
                                </div>
                                <div class="font-bold text-gray-700 dark:text-slate-300 text-sm">No promo vouchers found</div>
                                <p class="text-xs text-gray-400 mt-1">Create your first promo voucher campaign by clicking 'Create Promo Voucher' above.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($vouchers->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-slate-700">
                {{ $vouchers->links() }}
            </div>
        @endif
    </div>

    <!-- 4. CREATE VOUCHER MODAL -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div @click.away="createModal = false" class="bg-white dark:bg-slate-800 w-full max-w-lg rounded-3xl border border-gray-100 dark:border-slate-700 shadow-2xl p-6 sm:p-8 relative">
            <button @click="createModal = false" class="absolute top-5 right-5 text-gray-400 hover:text-white text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-lg font-bold">
                    <i class="fa-solid fa-ticket"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Create Promo Voucher</h3>
                    <p class="text-xs text-gray-400">Generate a new redeemable promo code for players.</p>
                </div>
            </div>

            <form action="{{ route('admin.vouchers.store') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Code Field with Generator -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300">Voucher Code *</label>
                        <button type="button" @click="$refs.createCodeInput.value = generateRandomCode()" class="text-[11px] text-amber-500 hover:underline font-bold">
                            + Generate Random
                        </button>
                    </div>
                    <input x-ref="createCodeInput" type="text" name="code" placeholder="e.g. LAK50, WELCOME100, WIN2026" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs font-mono font-bold text-amber-500 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                </div>

                <!-- Title -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Campaign Title / Description *</label>
                    <input type="text" name="title" placeholder="e.g. ৳50 Weekend Free Cash Voucher" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                </div>

                <!-- Bonus Amount & Max Claims -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Bonus Reward (৳ BDT) *</label>
                        <div class="relative">
                            <input type="number" step="0.01" min="1" max="100000" name="amount" placeholder="50.00" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 pr-8 text-xs font-mono font-bold text-emerald-500 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3 top-3 text-xs text-gray-400">৳</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Max Redemptions Limit *</label>
                        <input type="number" step="1" min="1" max="100000" name="max_claims" value="100" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    </div>
                </div>

                <!-- Min Turnover & Expiration Date -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Min Required Turnover (৳)</label>
                        <input type="number" step="0.01" min="0" name="min_turnover" value="0.00" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Expiration Date & Time</label>
                        <input type="datetime-local" name="expires_at" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    </div>
                </div>

                <!-- Status Checkbox -->
                <div class="pt-2">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 rounded text-amber-500 focus:ring-amber-400">
                        <span class="text-xs font-bold text-gray-700 dark:text-slate-300">Activate Immediately (Available for Player Claiming)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="createModal = false" class="px-5 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300 font-bold text-xs rounded-xl hover:bg-gray-200 dark:hover:bg-slate-600 transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 font-bold text-xs rounded-xl shadow-lg transition">
                        Save Voucher
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 5. EDIT VOUCHER MODAL -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div @click.away="editModal = false" class="bg-white dark:bg-slate-800 w-full max-w-lg rounded-3xl border border-gray-100 dark:border-slate-700 shadow-2xl p-6 sm:p-8 relative">
            <button @click="editModal = false" class="absolute top-5 right-5 text-gray-400 hover:text-white text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-lg font-bold">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Promo Voucher</h3>
                    <p class="text-xs text-gray-400">Update voucher details, limits, and expiration.</p>
                </div>
            </div>

            <form :action="'/admin/vouchers/' + currentVoucher.id + '/update'" method="POST" class="space-y-4">
                @csrf

                <!-- Code Field -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Voucher Code *</label>
                    <input type="text" name="code" :value="currentVoucher.code" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs font-mono font-bold text-amber-500 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                </div>

                <!-- Title -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Campaign Title *</label>
                    <input type="text" name="title" :value="currentVoucher.title" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                </div>

                <!-- Bonus Amount & Max Claims -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Bonus Reward (৳ BDT) *</label>
                        <div class="relative">
                            <input type="number" step="0.01" min="1" max="100000" name="amount" :value="currentVoucher.amount" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 pr-8 text-xs font-mono font-bold text-emerald-500 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3 top-3 text-xs text-gray-400">৳</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Max Redemptions Limit *</label>
                        <input type="number" step="1" min="1" max="100000" name="max_claims" :value="currentVoucher.max_claims" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    </div>
                </div>

                <!-- Min Turnover & Expiration Date -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Min Required Turnover (৳)</label>
                        <input type="number" step="0.01" min="0" name="min_turnover" :value="currentVoucher.min_turnover" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Expiration Date & Time</label>
                        <input type="datetime-local" name="expires_at" :value="currentVoucher.expires_at" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    </div>
                </div>

                <!-- Status Checkbox -->
                <div class="pt-2">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" :checked="currentVoucher.is_active" class="w-4 h-4 rounded text-amber-500 focus:ring-amber-400">
                        <span class="text-xs font-bold text-gray-700 dark:text-slate-300">Voucher Active Status</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="editModal = false" class="px-5 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300 font-bold text-xs rounded-xl hover:bg-gray-200 dark:hover:bg-slate-600 transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 font-bold text-xs rounded-xl shadow-lg transition">
                        Update Voucher
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
