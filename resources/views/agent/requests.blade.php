@extends('layouts.agent')

@section('title', 'Withdrawal Requests')
@section('page_title', 'Player Withdrawal Request Management')
@section('page_description', 'Review, receive, approve, or reject incoming player withdrawal requests with automated atomic refunds.')

@section('page_actions')
<a href="{{ route('agent.dashboard') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl font-bold text-xs shadow transition flex items-center gap-2">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
    </svg>
    <span>Back to Dashboard</span>
</a>
@endsection

@section('content')
<div x-data="{ 
    rejectModalOpen: false, 
    activeRequestId: null, 
    activeRequestNumber: '', 
    activeRequestAmount: 0 
}" class="space-y-4 sm:space-y-6">

    <!-- Status Tabs & Filter Bar -->
    <div class="p-3 sm:p-4 bg-[#151c2e] rounded-2xl sm:rounded-3xl border border-slate-800/80 shadow-xl flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 sm:gap-4">
        
        <!-- Filter Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-2 md:pb-0 scrollbar-none">
            @php $currentStatus = request('status', 'all'); @endphp
            
            <a href="{{ route('agent.requests', ['status' => 'all', 'search' => request('search')]) }}" 
               class="px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 sm:gap-2 whitespace-nowrap {{ $currentStatus === 'all' || !$currentStatus ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'bg-[#0e1320] text-slate-400 hover:text-white' }}">
                <span>All</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentStatus === 'all' ? 'bg-blue-800 text-white' : 'bg-slate-800 text-slate-400' }}">{{ $requests->total() }}</span>
            </a>

            <a href="{{ route('agent.requests', ['status' => 'pending', 'search' => request('search')]) }}" 
               class="px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 sm:gap-2 whitespace-nowrap {{ $currentStatus === 'pending' ? 'bg-amber-600 text-white shadow-lg shadow-amber-500/20' : 'bg-[#0e1320] text-slate-400 hover:text-white' }}">
                <span>Pending</span>
                @if(($pendingCount ?? 0) > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-amber-400 text-slate-950 font-black animate-pulse">{{ $pendingCount }}</span>
                @endif
            </a>

            <a href="{{ route('agent.requests', ['status' => 'received', 'search' => request('search')]) }}" 
               class="px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 sm:gap-2 whitespace-nowrap {{ $currentStatus === 'received' ? 'bg-blue-500 text-white shadow-lg shadow-blue-500/20' : 'bg-[#0e1320] text-slate-400 hover:text-white' }}">
                <span>Received</span>
                @if(($receivedCount ?? 0) > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-blue-700 text-white font-bold">{{ $receivedCount }}</span>
                @endif
            </a>

            <a href="{{ route('agent.requests', ['status' => 'approved', 'search' => request('search')]) }}" 
               class="px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 sm:gap-2 whitespace-nowrap {{ $currentStatus === 'approved' ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-500/20' : 'bg-[#0e1320] text-slate-400 hover:text-white' }}">
                <span>Approved</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-emerald-800 text-white font-bold">{{ $approvedCount ?? 0 }}</span>
            </a>

            <a href="{{ route('agent.requests', ['status' => 'rejected', 'search' => request('search')]) }}" 
               class="px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 sm:gap-2 whitespace-nowrap {{ $currentStatus === 'rejected' ? 'bg-rose-600 text-white shadow-lg shadow-rose-500/20' : 'bg-[#0e1320] text-slate-400 hover:text-white' }}">
                <span>Rejected</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-rose-800 text-white font-bold">{{ $rejectedCount ?? 0 }}</span>
            </a>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('agent.requests') }}" method="GET" class="flex items-center gap-2">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="relative w-full md:w-64">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search Request # or Player" 
                       class="w-full bg-[#0e1320] border border-slate-800 rounded-xl px-3.5 py-2 pl-9 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500">
                <div class="absolute left-3 top-2.5 text-slate-500 text-xs">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>
            <button type="submit" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold transition shrink-0 cursor-pointer">
                Search
            </button>
            @if(request('search'))
                <a href="{{ route('agent.requests', ['status' => request('status')]) }}" class="px-3 py-2 bg-slate-800 text-slate-400 hover:text-white rounded-xl text-xs font-bold transition shrink-0">
                    Clear
                </a>
            @endif
        </form>
    </div>

    <!-- Requests Container -->
    <div class="bg-[#151c2e] rounded-2xl sm:rounded-3xl border border-slate-800/80 shadow-xl overflow-hidden">
        
        <!-- Table Header Bar -->
        <div class="p-4 sm:p-5 border-b border-slate-800/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-white tracking-wide">Player Withdrawal Requests</h3>
                <p class="text-[11px] text-slate-400">Total of {{ $requests->total() }} request records found.</p>
            </div>
            <div class="text-xs text-slate-400 font-mono">
                Page {{ $requests->currentPage() }} of {{ $requests->lastPage() }}
            </div>
        </div>

        <!-- Desktop Table View (>= md screens) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#0e1320] text-[10px] sm:text-[11px] uppercase font-bold text-slate-400 tracking-wider border-b border-slate-800">
                        <th class="px-4 sm:px-6 py-3.5">Request No</th>
                        <th class="px-4 sm:px-6 py-3.5">Player Details</th>
                        <th class="px-4 sm:px-6 py-3.5">Payment Account</th>
                        <th class="px-4 sm:px-6 py-3.5">Amount & Commission</th>
                        <th class="px-4 sm:px-6 py-3.5">Status</th>
                        <th class="px-4 sm:px-6 py-3.5">Timeline</th>
                        <th class="px-4 sm:px-6 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 text-xs">
                    @forelse($requests as $req)
                        <tr class="hover:bg-slate-800/30 transition">
                            <!-- Request Number -->
                            <td class="px-4 sm:px-6 py-4">
                                <div class="font-mono font-black text-blue-400 text-sm">{{ $req->request_number }}</div>
                                <div class="text-[10px] text-slate-500 font-mono">ID: #{{ $req->id }}</div>
                            </td>

                            <!-- Player Details -->
                            <td class="px-4 sm:px-6 py-4">
                                <div class="font-bold text-white text-sm">{{ $req->player->name ?? ($req->player->username ?? 'Player') }}</div>
                                <div class="text-slate-400 text-[11px] flex items-center gap-2">
                                    <span>{{ $req->player->username ?? 'N/A' }}</span>
                                    <span class="bg-amber-400/10 px-1.5 py-0.5 rounded text-amber-400 font-mono font-bold">
                                        ID: {{ $req->player->player_id ?? ('Lak' . str_pad($req->player->id ?? $req->player_id, 4, '0', STR_PAD_LEFT)) }}
                                    </span>
                                    @if($req->player->phone ?? false)
                                        <span>•</span>
                                        <span>{{ $req->player->phone }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Payment Method & Account Number -->
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider
                                        @if(stripos($req->payment_method ?? '', 'bkash') !== false) bg-pink-500/20 text-pink-400 border border-pink-500/30
                                        @elseif(stripos($req->payment_method ?? '', 'nagad') !== false) bg-orange-500/20 text-orange-400 border border-orange-500/30
                                        @elseif(stripos($req->payment_method ?? '', 'rocket') !== false) bg-purple-500/20 text-purple-400 border border-purple-500/30
                                        @else bg-blue-500/20 text-blue-400 border border-blue-500/30
                                        @endif">
                                        {{ $req->payment_method ?? 'bKash' }}
                                    </span>
                                </div>
                                <div class="mt-1 font-mono font-bold text-white text-xs flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                    <span>{{ $req->account_number ?: 'N/A' }}</span>
                                </div>
                            </td>

                            <!-- Amount & Commission -->
                            <td class="px-4 sm:px-6 py-4">
                                <div class="font-black text-amber-400 font-mono text-base">৳ {{ number_format($req->amount, 2) }}</div>
                                @if($req->status === 'approved' && $req->commission_amount > 0)
                                    <div class="text-[10px] text-[#00e676] font-bold font-mono flex items-center gap-1 mt-0.5">
                                        <span>Earned: +৳{{ number_format($req->commission_amount, 2) }} ({{ $req->commission_rate }}%)</span>
                                    </div>
                                @else
                                    <div class="text-[10px] text-slate-500">Player Cashout</div>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="px-4 sm:px-6 py-4">
                                @if($req->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-amber-500/10 text-amber-400 border border-amber-500/30 flex items-center gap-1.5 w-max">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-ping"></span>
                                        <span>Pending</span>
                                    </span>
                                @elseif($req->status === 'received')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-blue-500/10 text-blue-400 border border-blue-500/30 flex items-center gap-1.5 w-max">
                                        <span>Received</span>
                                    </span>
                                @elseif($req->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 flex items-center gap-1.5 w-max">
                                        <span>Approved</span>
                                    </span>
                                @elseif($req->status === 'rejected')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-rose-500/10 text-rose-400 border border-rose-500/30 flex items-center gap-1.5 w-max">
                                        <span>Rejected</span>
                                    </span>
                                    @if($req->rejection_reason)
                                        <div class="text-[10px] text-rose-300 mt-1 italic">"{{ Str::limit($req->rejection_reason, 25) }}"</div>
                                    @endif
                                @elseif($req->status === 'cancelled')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-slate-500/10 text-slate-400 border border-slate-500/30 flex items-center gap-1.5 w-max">
                                        <span>Cancelled</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Timeline -->
                            <td class="px-4 sm:px-6 py-4 text-slate-400 font-mono text-[11px]">
                                <div>{{ $req->created_at->format('d.m.Y / H:i:s') }}</div>
                                @if($req->processed_at)
                                    <div class="text-[10px] text-slate-500 mt-0.5">Proc: {{ $req->processed_at->format('d.m.Y / H:i') }}</div>
                                @endif
                            </td>

                            <!-- Action Buttons -->
                            <td class="px-4 sm:px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    @if($req->status === 'pending')
                                        <!-- Receive Action with SweetAlert -->
                                        <form id="receive-form-{{ $req->id }}" action="{{ route('agent.requests.receive', $req->id) }}" method="POST">
                                            @csrf
                                            <button type="button" 
                                                    onclick="confirmReceiveSweetAlert('{{ $req->id }}', '{{ $req->request_number }}')"
                                                    class="px-3 py-1.5 bg-blue-600/20 hover:bg-blue-600 text-blue-300 hover:text-white border border-blue-500/30 rounded-xl font-bold text-xs transition flex items-center gap-1.5 cursor-pointer" title="Lock & Receive Request">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                                </svg>
                                                <span>Receive</span>
                                            </button>
                                        </form>
                                    @endif

                                    @if(in_array($req->status, ['pending', 'received']))
                                        <!-- Approve Action with SweetAlert -->
                                        <form id="approve-form-{{ $req->id }}" action="{{ route('agent.requests.approve', $req->id) }}" method="POST">
                                            @csrf
                                            <button type="button" 
                                                    onclick="confirmApproveSweetAlert('{{ $req->id }}', '{{ $req->request_number }}', '{{ number_format($req->amount, 2) }}')"
                                                    class="px-3 py-1.5 bg-emerald-600/20 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/30 rounded-xl font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>Approve</span>
                                            </button>
                                        </form>

                                        <!-- Reject Trigger Button -->
                                        <button type="button" 
                                                @click="rejectModalOpen = true; activeRequestId = {{ $req->id }}; activeRequestNumber = '{{ $req->request_number }}'; activeRequestAmount = {{ $req->amount }};"
                                                class="px-3 py-1.5 bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 rounded-xl font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span>Reject</span>
                                        </button>
                                    @else
                                        <span class="text-slate-500 text-[11px] font-semibold flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>Completed</span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500 text-xs">
                                <div class="w-12 h-12 rounded-2xl bg-slate-950 text-slate-600 flex items-center justify-center mx-auto mb-3 text-lg">
                                    <svg class="w-6 h-6 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                    </svg>
                                </div>
                                <p class="font-semibold text-slate-400">No withdrawal requests found matching your filter.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card List View (< md screens) -->
        <div class="md:hidden divide-y divide-slate-800/60">
            @forelse($requests as $req)
                <div class="p-4 hover:bg-slate-800/20 transition space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-sm font-black font-mono text-blue-400">{{ $req->request_number }}</div>
                            <div class="text-xs font-bold text-white flex items-center gap-1.5">
                                <span>{{ $req->player->name ?? ($req->player->username ?? 'Player') }}</span>
                                <span class="text-amber-400 font-mono text-[10px]">({{ $req->player->player_id ?? ('Lak' . str_pad($req->player->id ?? $req->player_id, 4, '0', STR_PAD_LEFT)) }})</span>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-base font-black font-mono text-amber-400">৳ {{ number_format($req->amount, 2) }}</div>
                            <div class="text-[10px] text-slate-400 font-mono">{{ $req->created_at->format('d.m.Y / H:i') }}</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs bg-[#0e1320] p-2.5 rounded-xl border border-slate-800/60">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-500/20 text-blue-400">
                                {{ $req->payment_method ?? 'bKash' }}
                            </span>
                            <span class="font-mono text-slate-300 text-xs">{{ $req->account_number ?: 'N/A' }}</span>
                        </div>
                        <div>
                            @if($req->status === 'pending')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-500/20 text-amber-400 border border-amber-500/30">Pending</span>
                            @elseif($req->status === 'received')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-blue-500/20 text-blue-400 border border-blue-500/30">Received</span>
                            @elseif($req->status === 'approved')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">Approved</span>
                            @elseif($req->status === 'rejected')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-rose-500/20 text-rose-400 border border-rose-500/30">Rejected</span>
                            @endif
                        </div>
                    </div>

                    @if(in_array($req->status, ['pending', 'received']))
                        <div class="flex items-center gap-2 pt-1">
                            @if($req->status === 'pending')
                                <form id="receive-form-m-{{ $req->id }}" action="{{ route('agent.requests.receive', $req->id) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="button" 
                                            onclick="confirmReceiveSweetAlert('{{ $req->id }}', '{{ $req->request_number }}', true)"
                                            class="w-full py-2 bg-blue-600/20 hover:bg-blue-600 text-blue-300 hover:text-white border border-blue-500/30 rounded-xl font-bold text-xs transition text-center cursor-pointer">
                                        Receive
                                    </button>
                                </form>
                            @endif

                            <form id="approve-form-m-{{ $req->id }}" action="{{ route('agent.requests.approve', $req->id) }}" method="POST" class="flex-1">
                                @csrf
                                <button type="button" 
                                        onclick="confirmApproveSweetAlert('{{ $req->id }}', '{{ $req->request_number }}', '{{ number_format($req->amount, 2) }}', true)"
                                        class="w-full py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold text-xs transition text-center shadow-lg shadow-emerald-500/20 cursor-pointer">
                                    Approve
                                </button>
                            </form>

                            <button type="button" 
                                    @click="rejectModalOpen = true; activeRequestId = {{ $req->id }}; activeRequestNumber = '{{ $req->request_number }}'; activeRequestAmount = {{ $req->amount }};"
                                    class="py-2 px-3 bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 rounded-xl font-bold text-xs transition text-center cursor-pointer">
                                Reject
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-slate-500 text-xs">
                    No withdrawal requests found matching your filter.
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($requests->hasPages())
            <div class="px-4 sm:px-6 py-4 border-t border-slate-800/80 bg-[#0e1320]/40">
                {{ $requests->links() }}
            </div>
        @endif
    </div>

    <!-- Reject Confirmation Modal -->
    <div x-show="rejectModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
        <div @click.away="rejectModalOpen = false" class="bg-[#151c2e] rounded-3xl max-w-md w-full p-5 sm:p-6 border border-rose-500/30 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-black text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>Reject Request <span class="text-rose-400 font-mono" x-text="'#' + activeRequestNumber"></span></span>
                </h3>
                <button type="button" @click="rejectModalOpen = false" class="text-slate-400 hover:text-white cursor-pointer transition p-1 hover:bg-slate-800 rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>

            <form id="reject-modal-form" :action="'{{ url('/agent/requests') }}/' + activeRequestId + '/reject'" method="POST" class="space-y-4">
                @csrf
                
                <div class="p-3.5 bg-rose-500/10 border border-rose-500/20 rounded-2xl text-xs text-rose-300">
                    Rejecting this request will automatically and atomically refund <strong class="text-white font-mono">৳ <span x-text="Number(activeRequestAmount).toFixed(2)"></span> BDT</strong> back to the player's account.
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Rejection Reason</label>
                    <textarea name="rejection_reason" id="rejection_reason_input" rows="3" required placeholder="Enter the reason for rejecting this withdrawal request..."
                              class="w-full bg-[#0e1320] border border-slate-800 rounded-xl p-3 text-white text-xs focus:outline-none focus:border-rose-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="rejectModalOpen = false" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-rose-600/20 transition cursor-pointer">
                        Confirm & Refund
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- SweetAlert2 Modal Confirmation Scripts -->
<script>
    function confirmReceiveSweetAlert(reqId, reqNumber, isMobile = false) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Receive Request #' + reqNumber + '?',
                text: 'Lock this withdrawal request into your queue so the player cannot cancel it.',
                icon: 'question',
                iconColor: '#60a5fa',
                background: '#151c2e',
                color: '#ffffff',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#334155',
                confirmButtonText: '<i class="fa-solid fa-inbox me-1"></i> Yes, Receive Request',
                cancelButtonText: 'Cancel',
                customClass: {
                    popup: 'swal2-dark-popup border border-slate-700 rounded-3xl'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const formId = isMobile ? 'receive-form-m-' + reqId : 'receive-form-' + reqId;
                    const form = document.getElementById(formId);
                    if (form) form.submit();
                }
            });
        } else {
            if (confirm('Are you sure you want to receive Request #' + reqNumber + '?')) {
                const formId = isMobile ? 'receive-form-m-' + reqId : 'receive-form-' + reqId;
                const form = document.getElementById(formId);
                if (form) form.submit();
            }
        }
    }

    function confirmApproveSweetAlert(reqId, reqNumber, amount, isMobile = false) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Approve Withdrawal #' + reqNumber + '?',
                html: '<div class="text-xs text-slate-300 space-y-2 text-left bg-[#0e1320] p-3.5 rounded-2xl border border-slate-800">' +
                      '<div>Amount to cashout: <strong class="text-amber-400 font-mono font-bold text-sm">৳' + amount + '</strong></div>' +
                      '<div class="text-emerald-400 font-semibold">✓ ৳' + amount + ' will be added to your Main Balance.</div>' +
                      '<div class="text-emerald-400 font-semibold">✓ Your commission earnings will be credited to Commission Balance.</div>' +
                      '</div>',
                icon: 'success',
                iconColor: '#34d399',
                background: '#151c2e',
                color: '#ffffff',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#334155',
                confirmButtonText: 'Yes, Approve & Credit',
                cancelButtonText: 'Cancel',
                customClass: {
                    popup: 'swal2-dark-popup border border-slate-700 rounded-3xl'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const formId = isMobile ? 'approve-form-m-' + reqId : 'approve-form-' + reqId;
                    const form = document.getElementById(formId);
                    if (form) form.submit();
                }
            });
        } else {
            if (confirm('Are you sure you want to approve Request #' + reqNumber + ' for ৳' + amount + '?')) {
                const formId = isMobile ? 'approve-form-m-' + reqId : 'approve-form-' + reqId;
                const form = document.getElementById(formId);
                if (form) form.submit();
            }
        }
    }
</script>
@endsection
