@extends('layouts.agent')

@section('title', 'Balance Load History')
@section('page_title', 'ব্যালেন্স লোড হিস্ট্রি (Balance Load History)')
@section('page_description', 'এজেন্ট অ্যাকাউন্টে মূল ব্যালেন্স জমার সম্পূর্ণ ইতিহাস (সেলফ ডিপোজিট ও অ্যাডমিন ক্রেডিট)।')

@section('page_actions')
<a href="{{ route('agent.deposit') }}" class="px-4 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-emerald-500/20 transition flex items-center justify-center gap-2">
    <i class="fa-solid fa-plus-circle"></i>
    <span>নতুন ব্যালেন্স ডিপোজিট</span>
</a>
@endsection

@section('content')
<div class="space-y-4 sm:space-y-6">

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        <!-- 1. Total Approved Loaded -->
        <div class="bg-[#151c2e] p-5 rounded-2xl border border-slate-800 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">মোট লোডকৃত ব্যালেন্স (Approved)</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center justify-center text-base font-bold">
                    <i class="fa-solid fa-wallet"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-emerald-400 font-mono">৳ {{ number_format($totalApprovedLoaded, 2) }}</div>
            <div class="mt-2 text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>মেইন ব্যালেন্সে যুক্ত মোট টাকা</span>
                <span class="text-emerald-400 font-bold">সফল</span>
            </div>
        </div>

        <!-- 2. Pending Loads -->
        <div class="bg-[#151c2e] p-5 rounded-2xl border border-slate-800 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">অপেক্ষমান ডিপোজিট (Pending)</span>
                <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20 flex items-center justify-center text-base font-bold">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-amber-400 font-mono">৳ {{ number_format($totalPendingLoads, 2) }}</div>
            <div class="mt-2 text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>অ্যাডমিন অনুমোদনের অপেক্ষায়</span>
                <span class="text-amber-400 font-bold">পেন্ডিং</span>
            </div>
        </div>

        <!-- 3. Current Usable Balance -->
        <div class="bg-[#151c2e] p-5 rounded-2xl border border-slate-800 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">বর্তমান মেইন ব্যালেন্স</span>
                <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-400 border border-blue-500/20 flex items-center justify-center text-base font-bold">
                    <i class="fa-solid fa-coins"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-amber-300 font-mono">৳ {{ number_format($agentBalance, 2) }}</div>
            <div class="mt-2 text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>প্লেয়ার টপ-আপের জন্য প্রযোজ্য</span>
                <span class="text-blue-400 font-bold">সক্রিয়</span>
            </div>
        </div>
    </div>

    <!-- Filter Bar (Time Filter: from_date & to_date) -->
    <div class="bg-[#151c2e] p-4 rounded-2xl border border-slate-800 shadow-xl">
        <form method="GET" action="{{ route('agent.balance-loads') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                    <i class="fa-regular fa-calendar text-amber-400 mr-1"></i> শুরুর তারিখ (From Date)
                </label>
                <input type="date" name="from_date" value="{{ request('from_date', $fromDate) }}" class="w-full bg-slate-900 border border-slate-700/80 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                    <i class="fa-regular fa-calendar-check text-amber-400 mr-1"></i> শেষ তারিখ (To Date)
                </label>
                <input type="date" name="to_date" value="{{ request('to_date', $toDate) }}" class="w-full bg-slate-900 border border-slate-700/80 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-filter"></i>
                    <span>ফিল্টার করুন</span>
                </button>
                <a href="{{ route('agent.balance-loads') }}" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl transition flex items-center justify-center" title="রিসেট">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Balance Load History Table -->
    <div class="bg-[#151c2e] rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-2.5 h-2.5 rounded-full bg-emerald-400"></div>
                <h3 class="text-sm sm:text-base font-bold text-white">ব্যালেন্স লোড স্টেটমেন্ট</h3>
            </div>
            <div class="text-xs text-slate-400 font-mono">
                মোট রেকর্ড: <span class="text-white font-bold">{{ $paginatedLoads->total() }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[700px]">
                <thead>
                    <tr class="bg-slate-950/60 text-[11px] uppercase font-bold text-slate-400 tracking-wider border-b border-slate-800">
                        <th class="px-5 py-3.5">তারিখ ও সময়</th>
                        <th class="px-5 py-3.5">রেফারেন্স / ট্রানজেকশন ID</th>
                        <th class="px-5 py-3.5">লোডের মাধ্যম (Source)</th>
                        <th class="px-5 py-3.5">অ্যামাউন্ট</th>
                        <th class="px-5 py-3.5">স্ট্যাটাস</th>
                        <th class="px-5 py-3.5">বিবরণ / নোট</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 text-xs">
                    @forelse($paginatedLoads as $load)
                        <tr class="hover:bg-slate-800/30 transition">
                            <!-- Date & Time -->
                            <td class="px-5 py-4 text-slate-300 font-mono whitespace-nowrap">
                                <div>{{ $load->created_at ? \Carbon\Carbon::parse($load->created_at)->timezone('Asia/Dhaka')->format('d M Y, h:i A') : 'N/A' }}</div>
                            </td>

                            <!-- Ref / Trx ID -->
                            <td class="px-5 py-4 font-mono">
                                <div class="font-bold text-white flex items-center gap-1.5">
                                    <span class="text-blue-400">{{ $load->reference }}</span>
                                </div>
                                @if(!empty($load->trx_id) && $load->trx_id !== 'N/A')
                                    <div class="text-[10px] text-slate-400 mt-0.5">Trx: {{ $load->trx_id }}</div>
                                @endif
                            </td>

                            <!-- Source / Method -->
                            <td class="px-5 py-4">
                                @if($load->type === 'admin_adjustment')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 font-bold text-[11px]">
                                        <i class="fa-solid fa-user-shield text-indigo-400"></i>
                                        <span>অ্যাডমিন ক্রেডিট</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-300 border border-emerald-500/20 font-bold text-[11px]">
                                        <i class="fa-solid fa-building-columns text-emerald-400"></i>
                                        <span>{{ $load->source }}</span>
                                    </span>
                                @endif
                                @if(!empty($load->sender_number) && $load->sender_number !== 'N/A')
                                    <div class="text-[10px] text-slate-400 mt-0.5 font-mono">From: {{ $load->sender_number }}</div>
                                @endif
                            </td>

                            <!-- Amount -->
                            <td class="px-5 py-4">
                                <div class="font-black text-sm text-emerald-400 font-mono">
                                    +৳ {{ number_format($load->amount, 2) }}
                                </div>
                            </td>

                            <!-- Status -->
                            <td class="px-5 py-4">
                                @if($load->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase tracking-wider flex items-center gap-1 w-max">
                                        <i class="fa-solid fa-circle-check text-[9px]"></i>
                                        <span>সফল (Approved)</span>
                                    </span>
                                @elseif($load->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20 uppercase tracking-wider flex items-center gap-1 w-max">
                                        <i class="fa-solid fa-clock text-[9px] animate-pulse"></i>
                                        <span>পেন্ডিং (Pending)</span>
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20 uppercase tracking-wider flex items-center gap-1 w-max">
                                        <i class="fa-solid fa-circle-xmark text-[9px]"></i>
                                        <span>বাতিল (Rejected)</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Details / Note -->
                            <td class="px-5 py-4 text-slate-400 text-xs max-w-xs truncate">
                                <span>{{ $load->note ?: 'স্বাভাবিক ব্যালেন্স সংযোজন' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                                <i class="fa-solid fa-receipt text-3xl mb-2 text-slate-600"></i>
                                <div class="font-bold text-sm">কোনো ব্যালেন্স লোড হিস্ট্রি পাওয়া যায়নি।</div>
                                <div class="text-xs text-slate-500 mt-1">নির্বাচিত ফিল্টারের মধ্যে কোনো রেকর্ড নেই।</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($paginatedLoads->hasPages())
            <div class="p-4 border-t border-slate-800">
                {{ $paginatedLoads->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

