@extends('layouts.admin')

@section('title', 'Withdrawal Requests & Payout Gateways')
@section('page_title', 'Withdrawal Requests & Payout Gateways')
@section('page_description', 'Review player cashout requests, approve or reject payout processing, and configure payout gateway parameters & logos.')

@section('content')
<div x-data="{ addMethodModal: false, editMethodModal: false, approveModal: false, rejectModal: false, selectedMethod: {}, selectedReq: {}, showGateways: false }">

    <!-- Stat Cards Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Total Requests</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-money-bill-transfer"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Pending Payouts</span>
                <div class="text-2xl font-black text-amber-500 mt-1">{{ number_format($stats['pending'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Approved Payouts</span>
                <div class="text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['approved'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Total Payout Volume</span>
                <div class="text-2xl font-black text-rose-500 mt-1">৳ {{ number_format($stats['total_approved_amount'] ?? 0, 2) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-hand-holding-dollar"></i>
            </div>
        </div>
    </div>

    <!-- Payout Gateways Header -->
    <div class="flex items-center justify-between gap-4 mb-4">
        <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Active Payout Gateways</h3>
            <p class="text-xs text-gray-500">Configured player withdrawal gateways, logos, and limits</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="showGateways = !showGateways" class="px-3.5 py-2.5 bg-gray-100 hover:bg-gray-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-gray-800 dark:text-gray-100 font-bold text-xs rounded-xl shadow-sm transition flex items-center gap-2">
                <i class="fa-solid" :class="showGateways ? 'fa-eye-slash' : 'fa-eye'"></i>
                <span x-text="showGateways ? 'Hide Gateways' : 'Show Gateways (নগদ/বিকাশ/রকেট)'"></span>
            </button>
            <a href="{{ route('admin.withdrawals.reports') }}" class="px-4 py-2.5 bg-indigo-500/10 hover:bg-indigo-500 text-indigo-400 hover:text-white border border-indigo-500/30 text-xs font-bold rounded-xl shadow transition flex items-center gap-1.5" title="View Gateway-wise Withdrawal & Payout Performance Reports">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Gateway Reports</span>
            </a>
            <button @click="addMethodModal = true" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Payout Gateway
            </button>
        </div>
    </div>

    <!-- Payout Gateways Grid (Auto-hidden by default for clean layout) -->
    <div x-show="showGateways" x-transition class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        @forelse($methods as $method)
            <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm relative group">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2.5">
                        @if($method->logo)
                            <img src="{{ asset($method->logo) }}" alt="{{ $method->name }}" class="w-9 h-9 rounded-xl object-contain bg-slate-900/60 p-1 border border-slate-700/60 shadow-sm">
                        @else
                            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-amber-400 to-amber-600 flex items-center justify-center font-black text-slate-950 text-sm shadow">
                                {{ strtoupper(substr($method->name, 0, 1)) }}
                            </div>
                        @endif
                        <span class="font-black text-sm text-gray-900 dark:text-white">{{ $method->name }}</span>
                    </div>

                    <form action="{{ route('admin.withdrawals.method.toggle', $method->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $method->is_active ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20' }}">
                            {{ $method->is_active ? 'Active' : 'Disabled' }}
                        </button>
                    </form>
                </div>
                
                <div class="space-y-1.5 text-xs text-gray-500 dark:text-slate-400">
                    <div class="flex justify-between">
                        <span>Min Payout:</span>
                        <span class="font-bold text-amber-500 font-mono">৳{{ number_format($method->min_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Max Payout:</span>
                        <span class="font-bold text-slate-300 font-mono">৳{{ number_format($method->max_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-[11px]">
                        <span>Gateway Fee:</span>
                        <span class="font-semibold text-rose-400">{{ $method->charge_percentage }}% + ৳{{ $method->charge_fixed }}</span>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 dark:border-slate-700/60 flex items-center justify-between gap-2">
                    <button @click="selectedMethod = {{ json_encode($method) }}; editMethodModal = true" class="px-3 py-1.5 bg-blue-500/10 text-blue-500 text-xs font-bold rounded-lg hover:bg-blue-500 hover:text-white transition w-full text-center">
                        Edit Settings & Logo
                    </button>
                    <form action="{{ route('admin.withdrawals.method.destroy', $method->id) }}" method="POST" onsubmit="return confirm('Delete this payout method?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="p-1.5 bg-rose-500/10 text-rose-500 rounded-lg hover:bg-rose-500 hover:text-white transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white dark:bg-slate-800 p-6 rounded-2xl text-center text-gray-400 text-xs">
                No payout gateways configured yet.
            </div>
        @endforelse
    </div>

    <!-- Filter & Search Controls for Cashout Requests -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm mb-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">Search Cashout Requests</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search username, phone, account..." class="w-full bg-gray-50 dark:bg-slate-900 text-xs p-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">Status Filter</label>
                <select name="status" class="w-full bg-gray-50 dark:bg-slate-900 text-xs p-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">শুরুর তারিখ (From Date)</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="w-full bg-gray-50 dark:bg-slate-900 text-xs p-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider mb-1">শেষের তারিখ (To Date)</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="w-full bg-gray-50 dark:bg-slate-900 text-xs p-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-bold rounded-xl shadow transition">Filter</button>
                <a href="{{ route('admin.withdrawals') }}" class="px-4 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 font-semibold rounded-xl text-xs hover:bg-gray-200 dark:hover:bg-slate-600 transition">Reset</a>
            </div>
        </form>
    </div>

    <!-- Withdrawal Requests Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-4">User</th>
                        <th class="px-6 py-4">Method</th>
                        <th class="px-6 py-4">Account Number</th>
                        <th class="px-6 py-4">Amount</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Submitted At</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($withdrawals as $req)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $req->user->name ?? ($req->user->username ?? 'User #' . $req->user_id) }}</div>
                                <div class="text-[11px] text-amber-500 font-mono flex items-center gap-1.5 mt-0.5">
                                    <span class="text-gray-400">@ {{ $req->user->username ?? 'unknown' }}</span>
                                    <span class="bg-amber-400/10 px-1.5 py-0.5 rounded text-amber-600 dark:text-amber-400 font-bold">
                                        ID: {{ $req->user->player_id ?? ($req->player->player_id ?? ('Lak' . str_pad($req->user_id, 4, '0', STR_PAD_LEFT))) }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-bold">
                                <span class="px-2.5 py-1 bg-amber-400/10 text-amber-400 rounded-lg text-xs border border-amber-400/20 font-mono">
                                    {{ $req->payment_method ?? $req->method_name ?? 'Gateway' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                {{ $req->account_number }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-rose-500 text-sm">৳ {{ number_format($req->amount, 2) }}</div>
                                @if($req->charge > 0)
                                    <div class="text-[10px] text-gray-400">Net: ৳{{ number_format($req->net_amount ?? ($req->amount - $req->charge), 2) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $req->status === 'approved' ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : ($req->status === 'pending' ? 'bg-amber-500/10 text-amber-500 border border-amber-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20') }}">
                                    {{ $req->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-400 font-mono text-[11px]">
                                {{ $req->created_at ? $req->created_at->timezone('Asia/Dhaka')->format('M d, Y h:i A') : 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if(strtolower($req->status) === 'pending')
                                    <div class="inline-flex items-center gap-1.5">
                                        <button @click="selectedReq = {{ json_encode($req) }}; approveModal = true" class="px-2.5 py-1 bg-emerald-500/10 text-emerald-500 font-bold rounded-lg text-[11px] border border-emerald-500/20 hover:bg-emerald-500 hover:text-white transition">
                                            Approve
                                        </button>
                                        <button @click="selectedReq = {{ json_encode($req) }}; rejectModal = true" class="px-2.5 py-1 bg-rose-500/10 text-rose-500 font-bold rounded-lg text-[11px] border border-rose-500/20 hover:bg-rose-500 hover:text-white transition">
                                            Reject
                                        </button>
                                        <form action="{{ route('admin.withdrawals.status', $req->id) }}" method="POST" class="inline" onsubmit="return confirm('Cancel this withdrawal request?')">
                                            @csrf
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="px-2 py-1 bg-gray-500/10 text-gray-400 font-bold rounded-lg text-[11px] border border-gray-500/20 hover:bg-gray-500 hover:text-white transition">
                                                Cancel
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 dark:bg-slate-700/60 text-gray-500 dark:text-slate-400 border border-gray-200 dark:border-slate-600" title="Final status locked - cannot be modified">
                                        <i class="fa-solid fa-lock text-[9px]"></i> Locked ({{ ucfirst($req->status) }})
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-400 text-xs">No withdrawal requests found matching filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Filtered Summary Banner at Bottom of Withdraw History -->
        @if(isset($filteredSummary))
            <div class="px-6 py-4 bg-gradient-to-r from-amber-500/10 via-amber-400/5 to-transparent border-t border-amber-400/20 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse"></span>
                    <span class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">ফিল্টার করা উইথড্র সামারি (Filtered Summary)</span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                    <div class="bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-xl border border-gray-200 dark:border-slate-700 shadow-sm">
                        <span class="text-gray-400">মোট রিকোয়েস্ট:</span>
                        <span class="font-black text-gray-900 dark:text-white ml-1">{{ number_format($filteredSummary['total_count']) }} টি</span>
                    </div>
                    <div class="bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-xl border border-gray-200 dark:border-slate-700 shadow-sm">
                        <span class="text-gray-400">মোট অ্যামাউন্ট:</span>
                        <span class="font-black text-rose-500 ml-1">৳ {{ number_format($filteredSummary['total_amount'], 2) }}</span>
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

        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700">
            {{ $withdrawals->links() }}
        </div>
    </div>

    <!-- Approve Modal -->
    <div x-show="approveModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="approveModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-emerald-500 mb-2">Approve Payout Request</h3>
            <p class="text-xs text-gray-400 mb-4" x-text="'Confirm payout of ৳' + selectedReq.amount + ' to ' + selectedReq.account_number + ' (' + (selectedReq.payment_method || 'Gateway') + ')'"></p>
            
            <form :action="'/admin/withdrawals/' + selectedReq.id + '/approve'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Admin Note / Transaction ID (Optional)</label>
                    <input type="text" name="admin_note" placeholder="e.g. Sent via bKash TrxID: 9X8776655" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="approveModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs rounded-xl shadow">Confirm Approval</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div x-show="rejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="rejectModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-rose-500 mb-2">Reject & Refund Withdrawal</h3>
            <p class="text-xs text-gray-400 mb-4" x-text="'Reject request of ৳' + selectedReq.amount + '. Funds will be instantly refunded to player main wallet.'"></p>
            
            <form :action="'/admin/withdrawals/' + selectedReq.id + '/reject'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Rejection Reason</label>
                    <input type="text" name="admin_note" required placeholder="e.g. Invalid account number or network unreachable" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="rejectModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs rounded-xl shadow">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Payout Method Modal -->
    <div x-show="addMethodModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="addMethodModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-4">Add Payout Method</h3>
            <form action="{{ route('admin.withdrawals.method.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Method Name</label>
                    <input type="text" name="name" required placeholder="bKash Cashout" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Gateway Logo Image (Optional)</label>
                    <input type="file" name="logo" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Min Cashout (BDT)</label>
                        <input type="number" step="1" name="min_amount" value="500" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Max Cashout (BDT)</label>
                        <input type="number" step="1" name="max_amount" value="50000" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Charge (%)</label>
                        <input type="number" step="0.01" name="charge_percentage" value="0.00" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Fixed Charge (BDT)</label>
                        <input type="number" step="0.01" name="charge_fixed" value="0.00" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="addMethodModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Save Method</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Payout Method Modal -->
    <div x-show="editMethodModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="editMethodModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-4">Edit Payout Gateway</h3>
            <form :action="'/admin/withdrawals/methods/' + selectedMethod.id + '/update'" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Method Name</label>
                    <input type="text" name="name" :value="selectedMethod.name" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Gateway Logo Image (Optional)</label>
                    <div class="flex items-center gap-3">
                        <template x-if="selectedMethod.logo">
                            <img :src="'/' + selectedMethod.logo" class="w-10 h-10 rounded-xl object-contain bg-slate-900 p-1 border border-slate-700">
                        </template>
                        <input type="file" name="logo" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Min Cashout (BDT)</label>
                        <input type="number" step="1" name="min_amount" :value="selectedMethod.min_amount" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Max Cashout (BDT)</label>
                        <input type="number" step="1" name="max_amount" :value="selectedMethod.max_amount" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Charge (%)</label>
                        <input type="number" step="0.01" name="charge_percentage" :value="selectedMethod.charge_percentage" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Fixed Charge (BDT)</label>
                        <input type="number" step="0.01" name="charge_fixed" :value="selectedMethod.charge_fixed" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="editMethodModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow">Update Gateway</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
