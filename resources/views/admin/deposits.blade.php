@extends('layouts.admin')

@section('title', 'Deposit Management & Payment Gateways')
@section('page_title', '💳 Deposit Requests & Gateways Suite')
@section('page_description', 'Approve/reject player deposit requests, inspect payment screenshots, configure mobile banking gateways & charges.')

@section('content')
<div x-data="{ methodModal: false, editModalOpen: false, editMethod: {}, screenshotModal: false, activeScreenshot: '', activeCategoryFilter: 'all', showGateways: false }" class="space-y-6">

    <!-- Stat Summary Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Deposit Requests</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total'] ?? 0) }}</div>
                <div class="text-[11px] text-emerald-500 font-bold mt-0.5">৳ {{ number_format($stats['total_approved_amount'] ?? 0, 2) }} Approved</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-money-bill-wave"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Pending Deposits</span>
                <div class="text-2xl font-black text-amber-500 mt-1">{{ number_format($stats['pending'] ?? 0) }}</div>
                <div class="text-[11px] text-amber-400 font-semibold mt-0.5">Awaiting Admin Verification</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Approved Deposits</span>
                <div class="text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['approved'] ?? 0) }}</div>
                <div class="text-[11px] text-emerald-500 font-semibold mt-0.5">Wallet Credited</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Rejected Requests</span>
                <div class="text-2xl font-black text-rose-500 mt-1">{{ number_format($stats['rejected'] ?? 0) }}</div>
                <div class="text-[11px] text-rose-400 font-semibold mt-0.5">Declined Deposits</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>
        </div>
    </div>

    <!-- Header Action Bar & Category Filter Tabs -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Active Payment Gateways & Categories</h3>
            <p class="text-xs text-gray-500">Configured player deposit methods, account categories & limits</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="showGateways = !showGateways" class="px-3.5 py-2.5 bg-gray-100 hover:bg-gray-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-gray-800 dark:text-gray-100 font-bold text-xs rounded-xl shadow-sm transition flex items-center gap-2">
                <i class="fa-solid" :class="showGateways ? 'fa-eye-slash' : 'fa-eye'"></i>
                <span x-text="showGateways ? 'Hide Gateways' : 'Show Gateways (নগদ/বিকাশ/রকেট)'"></span>
            </button>
            <button @click="methodModal = true" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Payment Gateway
            </button>
        </div>
    </div>

    <!-- Collapsible Payment Gateways Area (Auto-hidden by default for clean layout) -->
    <div x-show="showGateways" x-transition class="space-y-4">
        <!-- Category Filter Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <button type="button" @click="activeCategoryFilter = 'all'" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition" :class="activeCategoryFilter === 'all' ? 'bg-amber-400 text-slate-950 shadow' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-400'">All Categories</button>
            <button type="button" @click="activeCategoryFilter = 'personal'" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition" :class="activeCategoryFilter === 'personal' ? 'bg-amber-400 text-slate-950 shadow' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-400'">Personal</button>
            <button type="button" @click="activeCategoryFilter = 'agent'" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition" :class="activeCategoryFilter === 'agent' ? 'bg-amber-400 text-slate-950 shadow' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-400'">Agent</button>
            <button type="button" @click="activeCategoryFilter = 'payment'" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition" :class="activeCategoryFilter === 'payment' ? 'bg-amber-400 text-slate-950 shadow' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-400'">Payment</button>
        </div>

        <!-- Payment Gateways Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($methods as $method)
                <div x-show="activeCategoryFilter === 'all' || '{{ strtolower($method->type ?? 'personal') }}' === activeCategoryFilter" 
                     class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <div class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                @if($method->logo)
                                    <img src="{{ asset($method->logo) }}" class="w-6 h-6 object-contain rounded">
                                @endif
                                <span>{{ $method->name }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <span class="px-2 py-0.5 bg-rose-500/10 text-rose-500 border border-rose-500/20 font-bold text-[10px] rounded-full uppercase">
                                    {{ $method->type ?? 'Personal' }}
                                </span>
                                @if($method->badge)
                                    <span class="px-2 py-0.5 bg-amber-400/10 text-amber-500 font-bold text-[10px] rounded uppercase">
                                        {{ $method->badge }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="text-xs text-amber-500 font-mono font-bold">{{ $method->account_number }}</div>
                        @if($method->account_name)
                            <div class="text-[10px] text-gray-400">Account: {{ $method->account_name }}</div>
                        @endif
                        <div class="text-[10px] text-gray-400 mt-1">Fee: {{ $method->deposit_charge }}% • Limits: ৳{{ $method->min_amount }} - ৳{{ $method->max_amount }}</div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 dark:border-slate-700 flex items-center justify-between gap-2">
                        <form action="{{ route('admin.deposits.method.toggle', $method->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $method->is_active ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20' }}">
                                {{ $method->is_active ? 'Active' : 'Off' }}
                            </button>
                        </form>

                        <div class="flex items-center gap-1">
                            <button type="button" @click="editMethod = {{ json_encode($method) }}; editModalOpen = true" class="px-2.5 py-1 bg-amber-400/10 text-amber-500 font-bold rounded-lg text-[10px] hover:bg-amber-400 hover:text-slate-950 transition">
                                Edit
                            </button>
                            <form action="{{ route('admin.deposits.method.destroy', $method->id) }}" method="POST" onsubmit="return confirm('Delete this payment gateway?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 bg-rose-500/10 text-rose-500 font-bold rounded-lg text-[10px] hover:bg-rose-500 hover:text-white transition">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <form action="{{ route('admin.deposits') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">Search Deposit Requests</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Transaction ID, Phone, Username..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">Status Filter</label>
                <select name="status" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">শুরুর তারিখ (From Date)</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">শেষের তারিখ (To Date)</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl text-xs shadow transition">
                    Filter
                </button>
                <a href="{{ route('admin.deposits') }}" class="px-4 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 font-semibold rounded-xl text-xs hover:bg-gray-200 dark:hover:bg-slate-600 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Deposit Requests Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Player Deposit Requests</h3>
            <span class="text-xs font-semibold text-gray-400">Total: {{ $deposits->total() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-4">User</th>
                        <th class="px-6 py-4">Gateway</th>
                        <th class="px-6 py-4">Amount & Fee</th>
                        <th class="px-6 py-4">Payment & Numbers</th>
                        <th class="px-6 py-4">Proof</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Submitted At</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($deposits as $req)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900 dark:text-white">
                                    {{ $req->effective_player->username ?? ($req->player->username ?? ($req->user->username ?? 'Unknown')) }}
                                </div>
                                <div class="text-[11px] font-mono font-bold text-amber-500 flex items-center gap-1 mt-0.5">
                                    <span class="text-gray-400 font-normal">Player ID:</span>
                                    <span class="bg-amber-400/10 px-1.5 py-0.5 rounded text-amber-600 dark:text-amber-400">
                                        {{ $req->effective_player->player_id ?? ($req->player->player_id ?? ('Lak' . str_pad($req->player_id ?? $req->user_id, 4, '0', STR_PAD_LEFT))) }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-semibold text-amber-500">{{ $req->depositMethod->name ?? 'Mobile Banking' }}</td>
                            <td class="px-6 py-4 font-bold text-emerald-500">
                                ৳ {{ number_format($req->amount, 2) }}
                                @if($req->charge_amount > 0)
                                    <div class="text-[10px] text-gray-400">Fee: ৳{{ number_format($req->charge_amount, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono text-gray-500 dark:text-slate-400">
                                <div class="font-bold text-amber-500 flex items-center gap-1.5">
                                    <i class="fa-solid fa-receipt text-[10px]"></i>
                                    <span>Trx: {{ $req->transaction_id }}</span>
                                </div>
                                <div class="text-[11px] text-gray-700 dark:text-gray-300 mt-1 flex items-center gap-1 flex-wrap">
                                    <span class="text-gray-400 text-[10px]">প্রেরক (From):</span>
                                    <span class="font-bold text-sky-600 dark:text-sky-400 bg-sky-500/10 px-1.5 py-0.5 rounded border border-sky-500/20" title="User's Sender Number">
                                        <i class="fa-solid fa-phone text-[9px] mr-0.5"></i> {{ $req->sender_number ?: 'N/A' }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-gray-700 dark:text-gray-300 mt-1 flex items-center gap-1 flex-wrap">
                                    <span class="text-gray-400 text-[10px]">প্রাপক (To):</span>
                                    <span class="font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded border border-emerald-500/20" title="Admin/Company Receiving Number money was sent to">
                                        <i class="fa-solid fa-arrow-down-to-bracket text-[9px] mr-0.5"></i> {{ $req->receiver_number ?: ($req->depositMethod->account_number ?? 'N/A') }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($req->payment_screenshot)
                                    <button @click="activeScreenshot = '{{ asset($req->payment_screenshot) }}'; screenshotModal = true" class="px-2.5 py-1 bg-blue-500/10 text-blue-500 rounded-md text-[10px] font-bold hover:bg-blue-500 hover:text-white transition">
                                        View Screenshot
                                    </button>
                                @else
                                    <span class="text-[10px] text-gray-400 italic">No Image</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase 
                                    {{ $req->status === 'approved' ? 'bg-emerald-500/10 text-emerald-500' : ($req->status === 'pending' ? 'bg-amber-500/10 text-amber-500' : 'bg-rose-500/10 text-rose-500') }}">
                                    {{ $req->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-400 font-mono text-[11px]">
                                {{ $req->created_at ? $req->created_at->timezone('Asia/Dhaka')->format('M d, Y h:i A') : 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if(strtolower($req->status) === 'pending')
                                    <form action="{{ route('admin.deposits.status', $req->id) }}" method="POST" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        <select name="status" onchange="if(confirm('Change deposit status to ' + this.value.toUpperCase() + '?')) { this.form.submit(); } else { this.value=''; }" class="bg-amber-400/10 dark:bg-slate-700 text-amber-600 dark:text-amber-400 text-[11px] font-bold rounded-lg px-2.5 py-1.5 border border-amber-400/30 dark:border-slate-600 focus:outline-none focus:ring-1 focus:ring-amber-400 cursor-pointer">
                                            <option value="" disabled selected>Pending (Action)</option>
                                            <option value="approved">Approve (Complete)</option>
                                            <option value="rejected">Reject</option>
                                            <option value="cancelled">Cancel</option>
                                        </select>
                                    </form>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 dark:bg-slate-700/60 text-gray-500 dark:text-slate-400 border border-gray-200 dark:border-slate-600" title="Final status locked - cannot be modified">
                                        <i class="fa-solid fa-lock text-[9px]"></i> Locked ({{ ucfirst($req->status) }})
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-400 text-xs">No deposit requests recorded matching the criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Filtered Summary Banner at Bottom of History -->
        @if(isset($filteredSummary))
            <div class="px-6 py-4 bg-gradient-to-r from-amber-500/10 via-amber-400/5 to-transparent border-t border-amber-400/20 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse"></span>
                    <span class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">ফিল্টার করা ডিপোজিট সামারি (Filtered Summary)</span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                    <div class="bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-xl border border-gray-200 dark:border-slate-700 shadow-sm">
                        <span class="text-gray-400">মোট রিকোয়েস্ট:</span>
                        <span class="font-black text-gray-900 dark:text-white ml-1">{{ number_format($filteredSummary['total_count']) }} টি</span>
                    </div>
                    <div class="bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-xl border border-gray-200 dark:border-slate-700 shadow-sm">
                        <span class="text-gray-400">মোট অ্যামাউন্ট:</span>
                        <span class="font-black text-amber-500 ml-1">৳ {{ number_format($filteredSummary['total_amount'], 2) }}</span>
                    </div>
                    <div class="bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-xl border border-emerald-500/30 bg-emerald-500/5 shadow-sm">
                        <span class="text-gray-400">অনুমোদিত (Approved):</span>
                        <span class="font-black text-emerald-500 ml-1">৳ {{ number_format($filteredSummary['approved_amount'], 2) }}</span>
                    </div>
                    <div class="bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-xl border border-amber-500/30 bg-amber-500/5 shadow-sm">
                        <span class="text-gray-400">অপেক্ষমাণ (Pending):</span>
                        <span class="font-black text-amber-500 ml-1">৳ {{ number_format($filteredSummary['pending_amount'], 2) }}</span>
                    </div>
                </div>
            </div>
        @endif

        @if($deposits->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700">
                {{ $deposits->links() }}
            </div>
        @endif
    </div>

    <!-- Add Gateway Modal -->
    <div x-show="methodModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="methodModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl overflow-y-auto max-h-[90vh]">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-4">Add Payment Gateway</h3>
            <form action="{{ route('admin.deposits.method.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Gateway Name</label>
                        <input type="text" name="name" required placeholder="bKash Personal" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Category / Type</label>
                        <select name="type" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="Personal">Personal</option>
                            <option value="Agent">Agent</option>
                            <option value="Payment">Payment</option>
                            <option value="Bank">Bank</option>
                            <option value="Crypto">Crypto</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Number</label>
                        <input type="text" name="account_number" required placeholder="01700000000" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Name</label>
                        <input type="text" name="account_name" placeholder="Official Account Name" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Badge (Popular/Instant)</label>
                        <input type="text" name="badge" placeholder="Instant" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Fee (%)</label>
                        <input type="number" step="0.1" name="deposit_charge" value="0.00" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Min Deposit</label>
                        <input type="number" name="min_amount" value="100" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Max Deposit</label>
                        <input type="number" name="max_amount" value="25000" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Logo Upload</label>
                    <input type="file" name="logo" accept="image/*" class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-400 file:text-slate-950">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Notes / Instructions</label>
                    <textarea name="notes" rows="3" placeholder="Enter deposit instructions for players..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="methodModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Save Gateway</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Gateway Modal -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="editModalOpen = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl overflow-y-auto max-h-[90vh]">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-4">Edit Payment Gateway</h3>
            <form :action="'/admin/deposits/methods/' + editMethod.id + '/update'" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Gateway Name</label>
                        <input type="text" name="name" x-model="editMethod.name" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Category / Type</label>
                        <select name="type" x-model="editMethod.type" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="Personal">Personal</option>
                            <option value="Agent">Agent</option>
                            <option value="Payment">Payment</option>
                            <option value="Bank">Bank</option>
                            <option value="Crypto">Crypto</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Number</label>
                        <input type="text" name="account_number" x-model="editMethod.account_number" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Name</label>
                        <input type="text" name="account_name" x-model="editMethod.account_name" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Badge</label>
                        <input type="text" name="badge" x-model="editMethod.badge" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Fee (%)</label>
                        <input type="number" step="0.1" name="deposit_charge" x-model="editMethod.deposit_charge" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Min Deposit</label>
                        <input type="number" name="min_amount" x-model="editMethod.min_amount" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Max Deposit</label>
                        <input type="number" name="max_amount" x-model="editMethod.max_amount" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Change Logo (Optional)</label>
                    <input type="file" name="logo" accept="image/*" class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-400 file:text-slate-950">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Notes / Instructions</label>
                    <textarea name="notes" x-model="editMethod.notes" rows="3" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Update Gateway</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Screenshot Viewer Modal -->
    <div x-show="screenshotModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
        <div @click.away="screenshotModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-xl w-full p-4 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <div class="flex justify-between items-center mb-3">
                <h4 class="text-sm font-bold text-gray-900 dark:text-white">Uploaded Payment Proof Screenshot</h4>
                <button @click="screenshotModal = false" class="text-gray-400 hover:text-white font-bold">&times;</button>
            </div>
            <div class="bg-slate-950 p-2 rounded-xl flex items-center justify-center overflow-hidden">
                <img :src="activeScreenshot" class="max-h-[70vh] object-contain rounded-lg">
            </div>
        </div>
    </div>

</div>
@endsection
