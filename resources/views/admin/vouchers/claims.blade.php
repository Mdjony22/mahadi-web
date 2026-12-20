@extends('layouts.admin')

@section('title', 'Promo Voucher Claims Audit')
@section('page_title', 'Promo Voucher Claims Audit')
@section('page_description', 'Detailed player redemption records, claim amounts, timestamps, and IP tracking for promo voucher campaigns.')

@section('page_actions')
    @php $authUser = $adminAuthUser ?? (Auth::guard('admin')->user() ?? Auth::user()); @endphp
    <div class="flex items-center gap-2">
        @if($authUser && $authUser->hasPermission('manage_vouchers'))
        <a href="{{ route('admin.vouchers.index') }}" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Vouchers Manager</span>
        </a>
        @endif
    </div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <form action="{{ route('admin.vouchers.claims') }}" method="GET" class="flex flex-col sm:flex-row gap-3 items-center justify-between">
            <div class="relative w-full sm:w-80">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3.5 text-xs text-gray-400"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search player name, phone, or voucher code..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs rounded-xl pl-9 pr-4 py-2.5 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
            </div>

            @if(request('voucher_id'))
                <input type="hidden" name="voucher_id" value="{{ request('voucher_id') }}">
            @endif

            <div class="flex items-center gap-3 w-full sm:w-auto">
                @if(request()->hasAny(['search', 'voucher_id']))
                    <a href="{{ route('admin.vouchers.claims') }}" class="px-3 py-2.5 bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300 rounded-xl text-xs font-semibold hover:bg-gray-200 dark:hover:bg-slate-600 transition flex items-center gap-1">
                        <i class="fa-solid fa-xmark"></i>
                        <span>Clear Filter</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Claims Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600 dark:text-slate-300">
                <thead class="bg-gray-50 dark:bg-slate-900/80 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 border-b border-gray-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3.5 px-4">Claim ID</th>
                        <th class="py-3.5 px-4">Voucher Code</th>
                        <th class="py-3.5 px-4">Player Details</th>
                        <th class="py-3.5 px-4">Bonus Credited</th>
                        <th class="py-3.5 px-4">IP Address</th>
                        <th class="py-3.5 px-4">Claimed Date & Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    @forelse($claims as $claim)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-750 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-gray-400">
                                #{{ $claim->id }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 bg-amber-400/15 border border-amber-400/30 text-amber-500 font-mono font-black text-xs rounded-lg">
                                    {{ $claim->voucher->code ?? 'DELETED' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($claim->user)
                                    <div class="font-bold text-gray-900 dark:text-white">{{ $claim->user->name }}</div>
                                    <div class="text-[11px] text-gray-400">{{ $claim->user->username }} • {{ $claim->user->phone }}</div>
                                @else
                                    <span class="text-gray-400">Player #{{ $claim->player_id ?? $claim->user_id }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-emerald-500 text-sm">
                                +৳ {{ number_format($claim->amount, 2) }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-gray-400 text-xs">
                                {{ $claim->ip_address ?: 'Unknown IP' }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-gray-500 dark:text-slate-400">
                                {{ $claim->created_at->format('d M Y, h:i:s A') }}
                                <span class="text-[10px] text-gray-400 block">{{ $claim->created_at->diffForHumans() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-gray-400">
                                <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-400 flex items-center justify-center text-xl mx-auto mb-3">
                                    <i class="fa-solid fa-ticket"></i>
                                </div>
                                <div class="font-bold text-gray-700 dark:text-slate-300 text-sm">No claim records found</div>
                                <p class="text-xs text-gray-400 mt-1">Player voucher redemption logs will appear here in real-time.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($claims->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-slate-700">
                {{ $claims->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
