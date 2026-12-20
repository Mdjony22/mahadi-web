@extends('layouts.admin')

@section('title', 'Daily Free Spin System')
@section('page_title', 'Daily Free Spin Bonus System')
@section('page_description', 'Configure daily free spin availability, floating popup intervals, wheel reward segments, probability weights, and monitor real-time player claims.')

@section('page_actions')
    @php $authUser = $adminAuthUser ?? (Auth::guard('admin')->user() ?? Auth::user()); @endphp
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.free-spin.logs') }}" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs rounded-xl border border-slate-700 shadow transition flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Player Spin Logs</span>
        </a>
        <button type="button" @click="$dispatch('open-create-reward-modal')" class="px-4 py-2.5 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 font-bold text-xs rounded-xl shadow-lg transition flex items-center gap-2">
            <i class="fa-solid fa-plus"></i>
            <span>Add Wheel Reward</span>
        </button>
    </div>
@endsection

@section('content')
<div x-data="{
    createModal: false,
    editModal: false,
    currentReward: {},
    openEdit(reward) {
        this.currentReward = reward;
        this.editModal = true;
    }
}" @open-create-reward-modal.window="createModal = true" class="space-y-6">

    <!-- 1. Global System Configuration Card -->
    <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-sliders"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Feature Configuration</h3>
                    <p class="text-xs text-gray-400">স্পিন বাটনটি সার্বক্ষণিক হোমপেজে দৃশ্যমান থাকবে (Always Visible)। একবার ক্লাইম করলে পপআপে স্বয়ংক্রিয় কাউন্টডাউন প্রদর্শিত হবে।</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $enabled ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20' }}">
                <span class="w-2 h-2 rounded-full {{ $enabled ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                {{ $enabled ? 'Feature Enabled' : 'Feature Disabled' }}
            </span>
        </div>

        <form action="{{ route('admin.free-spin.settings') }}" method="POST" class="mt-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            @csrf
            <div class="flex items-center gap-6">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">System Status</label>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="free_spin_enabled" value="1" {{ $enabled ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-400"></div>
                        <span class="ml-3 text-xs font-bold text-gray-900 dark:text-white">Enable Daily Free Spin</span>
                    </label>
                </div>

                <div class="hidden sm:flex items-center gap-2 px-3 py-2 bg-amber-500/10 border border-amber-500/20 rounded-xl text-amber-500 text-xs font-medium">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>সার্বক্ষণিক দৃশ্যমান • ক্লাইম পরবর্তী লাইভ কাউন্টডাউন • রাত ১২:০০ টায় রিসেট</span>
                </div>
            </div>

            <div class="w-full md:w-auto">
                <button type="submit" class="w-full md:w-auto px-5 py-2.5 bg-slate-900 dark:bg-amber-400 hover:bg-slate-800 dark:hover:bg-amber-500 text-white dark:text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-check"></i>
                    <span>Save Settings</span>
                </button>
            </div>
        </form>
    </div>

    <!-- 2. KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Lifetime Spins</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total_spins']) }}</div>
                <div class="text-[11px] text-gray-400 mt-1">Completed by players</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-dharmachakra"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Today's Spins (Dhaka)</span>
                <div class="text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['today_spins']) }}</div>
                <div class="text-[11px] text-emerald-400 mt-1">{{ now('Asia/Dhaka')->format('d M Y') }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Balance Awarded</span>
                <div class="text-2xl font-black text-amber-500 mt-1">৳ {{ number_format($stats['total_balance_awarded'], 2) }}</div>
                <div class="text-[11px] text-gray-400 mt-1">Credited as bonus funds</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Coupons Awarded</span>
                <div class="text-2xl font-black text-purple-500 mt-1">{{ number_format($stats['total_coupons_awarded']) }}</div>
                <div class="text-[11px] text-gray-400 mt-1">Assigned player vouchers</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-ticket"></i>
            </div>
        </div>
    </div>

    <!-- 3. Wheel Reward Segments Table -->
    @php
        $totalWeight = $rewards->where('is_active', true)->sum('probability_weight');
    @endphp
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row gap-3 items-center justify-between">
            <div>
                <h4 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <span>Wheel Segments & Probability Configuration</span>
                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-amber-500/10 text-amber-400">
                        Total Weight: {{ $totalWeight }}
                    </span>
                </h4>
                <p class="text-xs text-gray-400 mt-0.5">Probabilities are calculated dynamically server-side using cryptographic weighting.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                <thead class="bg-gray-50 dark:bg-slate-900/60 text-[11px] uppercase tracking-wider font-bold text-gray-500 dark:text-slate-400 border-b border-gray-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3 px-4">Segment / Label</th>
                        <th class="py-3 px-4">Reward Type</th>
                        <th class="py-3 px-4">Value / Amount</th>
                        <th class="py-3 px-4">Weight & Probability</th>
                        <th class="py-3 px-4">Order</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    @forelse($rewards as $reward)
                        @php
                            $probPercent = ($totalWeight > 0 && $reward->is_active) ? round(($reward->probability_weight / $totalWeight) * 100, 1) : 0;
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-750/30 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-xl flex items-center justify-center font-bold text-xs shadow-sm" style="background-color: {{ $reward->bg_color ?: '#d97706' }}; color: {{ $reward->text_color ?: '#ffffff' }};">
                                        <i class="fa-solid fa-{{ $reward->icon ?: 'gift' }}"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-900 dark:text-white">{{ $reward->label }}</div>
                                        <div class="text-[10.5px] text-gray-400">{{ $reward->name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($reward->reward_type === 'balance')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        <i class="fa-solid fa-wallet text-[9px]"></i> Balance Bonus
                                    </span>
                                @elseif($reward->reward_type === 'coupon')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-purple-500/10 text-purple-400 border border-purple-500/20">
                                        <i class="fa-solid fa-ticket text-[9px]"></i> Coupon Bonus
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                        <i class="fa-solid fa-circle-xmark text-[9px]"></i> Non-winning
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-bold text-gray-900 dark:text-white">
                                @if($reward->amount > 0)
                                    ৳ {{ number_format($reward->amount, 2) }}
                                @else
                                    <span class="text-gray-400 font-normal">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-black text-amber-500">{{ $reward->probability_weight }}</span>
                                    <span class="text-[11px] text-gray-400">({{ $probPercent }}%)</span>
                                </div>
                                <div class="w-24 bg-gray-200 dark:bg-slate-700 h-1.5 rounded-full mt-1 overflow-hidden">
                                    <div class="bg-amber-400 h-full rounded-full" style="width: {{ $probPercent }}%"></div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-gray-500">
                                #{{ $reward->sort_order }}
                            </td>
                            <td class="py-3.5 px-4">
                                <form action="{{ route('admin.free-spin.rewards.toggle', $reward->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase transition {{ $reward->is_active ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $reward->is_active ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                                        <span>{{ $reward->is_active ? 'Active' : 'Disabled' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" @click="openEdit({{ json_encode($reward) }})" class="p-2 bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 rounded-xl transition" title="Edit Reward">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('admin.free-spin.rewards.destroy', $reward->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this reward segment?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 rounded-xl transition" title="Delete Reward">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-gray-400">
                                No rewards found. Click "Add Wheel Reward" above to configure your wheel segments.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. Modal: Add Wheel Reward Segment -->
    <div x-show="createModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div @click.away="createModal = false" class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-plus text-amber-400"></i> Add Wheel Reward Segment
                </h3>
                <button type="button" @click="createModal = false" class="text-gray-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>
            <form action="{{ route('admin.free-spin.rewards.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Internal Name</label>
                        <input type="text" name="name" placeholder="e.g. Balance ৳50" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Display Label on Wheel</label>
                        <input type="text" name="label" placeholder="e.g. ৳ 50 Cash" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Reward Type</label>
                        <select name="reward_type" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                            <option value="balance">Balance Bonus (Cash Wallet)</option>
                            <option value="coupon">Coupon Bonus (Unique Voucher)</option>
                            <option value="empty">Non-Winning (Try Again)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Amount (৳)</label>
                        <input type="number" step="0.01" name="amount" value="10.00" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Probability Weight</label>
                        <input type="number" name="probability_weight" value="10" min="1" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Sort Order</label>
                        <input type="number" name="sort_order" value="1" min="0" class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Wheel Color</label>
                        <input type="color" name="bg_color" value="#d97706" class="w-full h-9 rounded-xl cursor-pointer bg-transparent border-0 p-0">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Text Color</label>
                        <input type="color" name="text_color" value="#ffffff" class="w-full h-9 rounded-xl cursor-pointer bg-transparent border-0 p-0">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Icon (FA)</label>
                        <input type="text" name="icon" placeholder="coins, gift" value="gift" class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Description</label>
                    <input type="text" name="description" placeholder="Optional notes for this reward" class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                </div>

                <div class="pt-2 flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300 text-amber-500 focus:ring-amber-400">
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Active</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="createModal = false" class="px-4 py-2 bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 text-gray-700 dark:text-gray-300 rounded-xl text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl text-xs shadow-md">Create Segment</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- 5. Modal: Edit Wheel Reward Segment -->
    <div x-show="editModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div @click.away="editModal = false" class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-amber-400"></i> Edit Wheel Reward Segment
                </h3>
                <button type="button" @click="editModal = false" class="text-gray-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>
            <form :action="'{{ url('admin/free-spin/rewards') }}/' + currentReward.id + '/update'" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Internal Name</label>
                        <input type="text" name="name" x-model="currentReward.name" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Display Label</label>
                        <input type="text" name="label" x-model="currentReward.label" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Reward Type</label>
                        <select name="reward_type" x-model="currentReward.reward_type" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                            <option value="balance">Balance Bonus (Cash Wallet)</option>
                            <option value="coupon">Coupon Bonus (Unique Voucher)</option>
                            <option value="empty">Non-Winning (Try Again)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Amount (৳)</label>
                        <input type="number" step="0.01" name="amount" x-model="currentReward.amount" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Probability Weight</label>
                        <input type="number" name="probability_weight" x-model="currentReward.probability_weight" min="1" required class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Sort Order</label>
                        <input type="number" name="sort_order" x-model="currentReward.sort_order" min="0" class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Wheel Color</label>
                        <input type="color" name="bg_color" x-model="currentReward.bg_color" class="w-full h-9 rounded-xl cursor-pointer bg-transparent border-0 p-0">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Text Color</label>
                        <input type="color" name="text_color" x-model="currentReward.text_color" class="w-full h-9 rounded-xl cursor-pointer bg-transparent border-0 p-0">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Icon (FA)</label>
                        <input type="text" name="icon" x-model="currentReward.icon" class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Description</label>
                    <input type="text" name="description" x-model="currentReward.description" class="w-full bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs rounded-xl px-3 py-2 text-gray-900 dark:text-white">
                </div>

                <div class="pt-2 flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" :checked="currentReward.is_active" class="rounded border-gray-300 text-amber-500 focus:ring-amber-400">
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Active</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="editModal = false" class="px-4 py-2 bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 text-gray-700 dark:text-gray-300 rounded-xl text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl text-xs shadow-md">Update Segment</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
