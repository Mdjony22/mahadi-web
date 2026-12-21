@extends('layouts.admin')

@section('title', 'Agent Payment Method Management')
@section('page_title', '🏦 Agent Deposit Payment Methods Suite')
@section('page_description', 'Configure and manage dedicated corporate deposit payment methods available to Agents for working capital replenishment.')

@section('content')
<div x-data="{ createModal: false, editModal: false, selectedMethod: {} }" class="space-y-6">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Configured Agent Deposit Methods</h3>
            <p class="text-xs text-gray-500">Only active methods are visible to Agents in their Deposit portal.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            @php $authUser = $adminAuthUser ?? (Auth::guard('admin')->user() ?? Auth::user()); @endphp
            @if($authUser && $authUser->hasPermission('manage_agents'))
            <a href="{{ route('admin.agent-deposits') }}" class="px-3.5 sm:px-4 py-2 sm:py-2.5 bg-slate-800 dark:bg-slate-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2">
                <i class="fa-solid fa-money-bill-transfer"></i>
                <span>View Deposits</span>
            </a>
            @endif
            <button @click="createModal = true" class="px-3.5 sm:px-4 py-2 sm:py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add Method</span>
            </button>
        </div>
    </div>

    <!-- Payment Methods Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
        @forelse($methods as $method)
            <div class="bg-white dark:bg-slate-800 rounded-2xl sm:rounded-3xl p-4 sm:p-6 border border-gray-100 dark:border-slate-700/60 shadow-sm flex flex-col justify-between space-y-4">
                <div>
                    <!-- Card Top Header -->
                    <div class="flex items-center justify-between mb-3">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $method->is_active ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20' }}">
                            {{ $method->is_active ? 'Active' : 'Disabled' }}
                        </span>
                        @if($method->badge)
                            <span class="px-2 py-0.5 bg-blue-500/10 text-blue-500 font-black text-[10px] rounded uppercase">
                                {{ $method->badge }}
                            </span>
                        @endif
                    </div>

                    <!-- Method Title & Number -->
                    <div class="space-y-1">
                        <h4 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-building-columns text-blue-500"></i>
                            <span>{{ $method->name }}</span>
                        </h4>
                        <div class="text-xs font-bold text-amber-500 font-mono tracking-wider">
                            {{ $method->account_number }}
                        </div>
                        @if($method->account_name)
                            <div class="text-[11px] text-gray-500 dark:text-slate-400">
                                Account: <strong class="text-gray-700 dark:text-slate-200">{{ $method->account_name }}</strong>
                            </div>
                        @endif
                    </div>

                    <!-- Meta Details -->
                    <div class="mt-4 pt-3 border-t border-gray-100 dark:border-slate-700/80 grid grid-cols-2 gap-2 text-[11px] text-gray-500 dark:text-slate-400">
                        <div>Type: <strong class="text-gray-800 dark:text-slate-200">{{ $method->type }}</strong></div>
                        <div>Fee: <strong class="text-emerald-500">{{ $method->deposit_charge }}%</strong></div>
                        <div class="col-span-2">Limits: <strong class="text-gray-800 dark:text-slate-200">৳{{ number_format($method->min_amount) }} - ৳{{ number_format($method->max_amount) }}</strong></div>
                    </div>

                    @if($method->instructions_bn || $method->instructions_en)
                        <div class="mt-3 p-3 bg-gray-50 dark:bg-slate-900 rounded-xl text-[10px] text-gray-600 dark:text-slate-400">
                            {{ $method->instructions_bn ?? $method->instructions_en }}
                        </div>
                    @endif
                </div>

                <!-- Bottom Action Controls -->
                <div class="pt-3 border-t border-gray-100 dark:border-slate-700/80 flex items-center justify-between gap-2">
                    <form action="{{ route('admin.agent-payment-methods.toggle', $method->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $method->is_active ? 'bg-amber-400/10 text-amber-500 hover:bg-amber-400 hover:text-slate-950' : 'bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500 hover:text-white' }}">
                            {{ $method->is_active ? 'Disable' : 'Enable' }}
                        </button>
                    </form>

                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="selectedMethod = {{ json_encode($method) }}; editModal = true" class="px-3 py-1.5 bg-blue-500/10 text-blue-500 hover:bg-blue-500 hover:text-white rounded-xl text-xs font-bold transition">
                            Edit
                        </button>
                        <form action="{{ route('admin.agent-payment-methods.destroy', $method->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this payment method?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 bg-rose-500/10 text-rose-500 hover:bg-rose-500 hover:text-white rounded-xl text-xs font-bold transition">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white dark:bg-slate-800 p-12 rounded-3xl text-center text-gray-400 text-xs border border-gray-100 dark:border-slate-700">
                No Agent Payment Methods configured yet. Click "Add Payment Method" to create one.
            </div>
        @endforelse
    </div>

    <!-- Create Payment Method Modal -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="createModal = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl overflow-y-auto max-h-[90vh]">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-4">Add Agent Payment Method</h3>
            
            <form action="{{ route('admin.agent-payment-methods.store') }}" method="POST" class="space-y-4">
                @csrf
                
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Method Name *</label>
                    <input type="text" name="name" required placeholder="e.g. bKash Agent (Corporate)" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Type *</label>
                        <select name="type" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="Mobile Banking">Mobile Banking</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Crypto">Crypto Currency</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Badge (Optional)</label>
                        <input type="text" name="badge" placeholder="Instant / Recommended" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Number *</label>
                        <input type="text" name="account_number" required placeholder="017XXXXXXXX / Bank A/C" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Name (Optional)</label>
                        <input type="text" name="account_name" placeholder="e.g. Official Ops" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Min Deposit</label>
                        <input type="number" step="1" min="0" name="min_amount" value="500" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Max Deposit</label>
                        <input type="number" step="1" min="0" name="max_amount" value="100000" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Fee (%)</label>
                        <input type="number" step="0.1" min="0" name="deposit_charge" value="0.0" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Instructions (Bengali)</label>
                    <textarea name="instructions_bn" rows="2" placeholder="নগদ বা বিকাশ ক্যাশ-আউট করুন এবং ট্রানজেকশন আইডি দিন।" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Instructions (English)</label>
                    <textarea name="instructions_en" rows="2" placeholder="Cash-out / Transfer money and submit TrxID & Screenshot." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="createModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Save Payment Method</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Payment Method Modal -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="editModal = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl overflow-y-auto max-h-[90vh]">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-4">Edit Agent Payment Method</h3>
            
            <form :action="'/admin/agent-payment-methods/' + selectedMethod.id + '/update'" method="POST" class="space-y-4">
                @csrf
                
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Method Name *</label>
                    <input type="text" name="name" :value="selectedMethod.name" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Type *</label>
                        <select name="type" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="Mobile Banking" :selected="selectedMethod.type === 'Mobile Banking'">Mobile Banking</option>
                            <option value="Bank Transfer" :selected="selectedMethod.type === 'Bank Transfer'">Bank Transfer</option>
                            <option value="Crypto" :selected="selectedMethod.type === 'Crypto'">Crypto Currency</option>
                            <option value="Other" :selected="selectedMethod.type === 'Other'">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Badge (Optional)</label>
                        <input type="text" name="badge" :value="selectedMethod.badge" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Number *</label>
                        <input type="text" name="account_number" :value="selectedMethod.account_number" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Name (Optional)</label>
                        <input type="text" name="account_name" :value="selectedMethod.account_name" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Min Deposit</label>
                        <input type="number" step="1" min="0" name="min_amount" :value="selectedMethod.min_amount" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Max Deposit</label>
                        <input type="number" step="1" min="0" name="max_amount" :value="selectedMethod.max_amount" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Fee (%)</label>
                        <input type="number" step="0.1" min="0" name="deposit_charge" :value="selectedMethod.deposit_charge" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Instructions (Bengali)</label>
                    <textarea name="instructions_bn" rows="2" :value="selectedMethod.instructions_bn" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Instructions (English)</label>
                    <textarea name="instructions_en" rows="2" :value="selectedMethod.instructions_en" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow">Update Payment Method</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
