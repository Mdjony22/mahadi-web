@extends('layouts.admin')

@section('title', 'Agent Payment Management')
@section('page_title', '💳 Agent Payment & Deposit Requests Suite')
@section('page_description', 'Review, approve, and reject agent working capital deposit requests with transaction receipt verification.')

@section('content')
<div x-data="{ 
    activeScreenshot: null, 
    approveModal: false, 
    rejectModal: false, 
    selectedDeposit: {} 
}" class="space-y-6">

    <!-- Stat Summary Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Requests</span>
                <div class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total'] ?? 0) }}</div>
                <div class="text-[10px] sm:text-[11px] text-emerald-500 font-bold mt-0.5">৳ {{ number_format($stats['total_approved_amount'] ?? 0, 2) }} Approved</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-money-bill-transfer"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Pending</span>
                <div class="text-xl sm:text-2xl font-black text-amber-500 mt-1">{{ number_format($stats['pending'] ?? 0) }}</div>
                <div class="text-[10px] sm:text-[11px] text-amber-400 font-semibold mt-0.5">Awaiting Verification</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Approved</span>
                <div class="text-xl sm:text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['approved'] ?? 0) }}</div>
                <div class="text-[10px] sm:text-[11px] text-emerald-500 font-semibold mt-0.5">Main Balance Credited</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Rejected</span>
                <div class="text-xl sm:text-2xl font-black text-rose-500 mt-1">{{ number_format($stats['rejected'] ?? 0) }}</div>
                <div class="text-[10px] sm:text-[11px] text-rose-400 font-semibold mt-0.5">No Balance Added</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>
        </div>
    </div>

    <!-- Filters & Action Bar -->
    <div class="bg-white dark:bg-slate-800 p-3 sm:p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
        <form method="GET" class="flex flex-wrap items-center gap-2 sm:gap-3 w-full md:w-auto">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search deposit #, TrxID, Agent..." class="flex-1 sm:flex-none bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3.5 py-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-400">

            <select name="status" onchange="this.form.submit()" class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white px-3 py-2.5 rounded-xl">
                <option value="all" {{ request('status') === 'all' || !request('status') ? 'selected' : '' }}>All Statuses</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>

            <button type="submit" class="px-3.5 py-2.5 bg-slate-800 dark:bg-slate-700 text-white text-xs font-bold rounded-xl hover:bg-slate-700">Filter</button>
        </form>

        @php $authUser = $adminAuthUser ?? (Auth::guard('admin')->user() ?? Auth::user()); @endphp
        @if($authUser && $authUser->hasPermission('manage_agents'))
        <a href="{{ route('admin.agent-payment-methods.index') }}" class="w-full md:w-auto px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow transition flex items-center justify-center gap-2">
            <i class="fa-solid fa-gear"></i>
            <span>Manage Payment Methods</span>
        </a>
        @endif
    </div>

    <!-- Agent Deposits Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[800px]">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-4">Deposit Ref</th>
                        <th class="px-6 py-4">Agent</th>
                        <th class="px-6 py-4">Method & Sender</th>
                        <th class="px-6 py-4">Amount</th>
                        <th class="px-6 py-4">Transaction ID</th>
                        <th class="px-6 py-4">Screenshot</th>
                        <th class="px-6 py-4">Date & Time</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($deposits as $dep)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                {{ $dep->deposit_number }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $dep->agent->name ?? 'Agent #' . $dep->agent_id }}</div>
                                <div class="text-[11px] text-amber-500 font-mono">{{ $dep->agent->code ?? 'N/A' }} • @ {{ $dep->agent->username ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-800 dark:text-slate-200">{{ $dep->payment_method_name }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-slate-400 font-mono">{{ $dep->sender_number ?? 'Sender N/A' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-black text-emerald-500 text-sm">৳ {{ number_format($dep->amount, 2) }}</div>
                            </td>
                            <td class="px-6 py-4 font-mono font-bold text-amber-500">
                                {{ $dep->transaction_id }}
                            </td>
                            <td class="px-6 py-4">
                                @if($dep->payment_screenshot)
                                    <button type="button" @click="activeScreenshot = '{{ asset($dep->payment_screenshot) }}'" class="px-2.5 py-1 bg-blue-500/10 text-blue-500 hover:bg-blue-500 hover:text-white rounded-lg font-bold text-[10px] transition flex items-center gap-1">
                                        <i class="fa-solid fa-image"></i>
                                        <span>View</span>
                                    </button>
                                @else
                                    <span class="text-gray-400 text-[10px]">No file</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-500 dark:text-slate-400 text-[11px]">
                                {{ $dep->created_at->format('d M Y, h:i A') }}
                            </td>
                            <td class="px-6 py-4">
                                @if($dep->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-500 border border-amber-500/20 uppercase">Pending</span>
                                @elseif($dep->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 uppercase">Approved</span>
                                @elseif($dep->status === 'rejected')
                                    <div>
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-500 border border-rose-500/20 uppercase">Rejected</span>
                                        @if($dep->admin_note)
                                            <div class="text-[10px] text-gray-400 mt-1 max-w-xs truncate" title="{{ $dep->admin_note }}">{{ $dep->admin_note }}</div>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-1">
                                @if($dep->status === 'pending')
                                    <button @click="selectedDeposit = {{ json_encode($dep) }}; approveModal = true" class="px-3 py-1.5 bg-emerald-500/10 text-emerald-600 hover:bg-emerald-500 hover:text-white rounded-lg font-bold text-xs transition">
                                        Approve
                                    </button>
                                    <button @click="selectedDeposit = {{ json_encode($dep) }}; rejectModal = true" class="px-3 py-1.5 bg-rose-500/10 text-rose-600 hover:bg-rose-500 hover:text-white rounded-lg font-bold text-xs transition">
                                        Reject
                                    </button>
                                @else
                                    <span class="text-gray-400 text-xs italic">Processed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-400 text-xs">No agent deposit requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700">
            {{ $deposits->links() }}
        </div>
    </div>

    <!-- Approve Modal -->
    <div x-show="approveModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="approveModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-2">Approve Agent Deposit</h3>
            <p class="text-xs text-gray-500 dark:text-slate-400 mb-4">
                This will mark the deposit as approved and immediately credit <strong class="text-emerald-500">৳ <span x-text="selectedDeposit.amount"></span></strong> to the Agent's Main Usable Balance.
            </p>

            <div class="p-3 bg-gray-50 dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700 text-xs space-y-1 mb-4">
                <div class="flex justify-between">
                    <span class="text-gray-500">Deposit Ref:</span>
                    <span class="font-mono font-bold text-gray-900 dark:text-white" x-text="selectedDeposit.deposit_number"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Transaction ID:</span>
                    <span class="font-mono font-bold text-amber-500" x-text="selectedDeposit.transaction_id"></span>
                </div>
            </div>

            <form :action="'/admin/agent-deposits/' + selectedDeposit.id + '/approve'" method="POST">
                @csrf
                <div class="flex items-center justify-end gap-3">
                    <button type="button" @click="approveModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs rounded-xl shadow">Confirm & Credit Balance</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div x-show="rejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="rejectModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-2">Reject Agent Deposit</h3>
            <p class="text-xs text-gray-500 dark:text-slate-400 mb-4">
                No balance will be added to the Agent account. Please specify a rejection reason.
            </p>

            <form :action="'/admin/agent-deposits/' + selectedDeposit.id + '/reject'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Rejection Reason / Note</label>
                    <textarea name="admin_note" rows="3" required placeholder="e.g. Invalid Transaction ID or payment not received on bank statement" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <button type="button" @click="rejectModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs rounded-xl shadow">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Screenshot Modal -->
    <div x-show="activeScreenshot" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
        <div @click.away="activeScreenshot = null" class="bg-white dark:bg-slate-900 p-4 rounded-3xl max-w-2xl w-full border border-gray-200 dark:border-slate-800 shadow-2xl">
            <div class="flex justify-between items-center mb-3 px-2">
                <span class="text-xs font-bold text-gray-900 dark:text-white">Deposit Screenshot Preview</span>
                <button @click="activeScreenshot = null" class="text-gray-400 hover:text-gray-600 dark:hover:text-white font-bold text-lg">&times;</button>
            </div>
            <div class="max-h-[75vh] overflow-auto rounded-2xl flex items-center justify-center bg-gray-100 dark:bg-slate-950 p-2">
                <img :src="activeScreenshot" class="max-h-[70vh] object-contain rounded-xl shadow-lg">
            </div>
        </div>
    </div>

</div>
@endsection
