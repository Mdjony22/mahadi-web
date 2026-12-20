@extends('layouts.agent')

@section('title', 'Commission Convert History')
@section('page_title', 'কমিশন কনভার্ট হিস্ট্রি (Commission Convert History)')
@section('page_description', 'প্রতিদিন রাত ১২:০০ টায় অর্জিত কমিশন স্বয়ংক্রিয়ভাবে মূল ব্যালেন্সে কনভার্ট হয়ে যুক্ত হওয়ার বিবরণ।')

@section('page_actions')
<div class="flex items-center gap-2">
    <a href="{{ route('agent.balance-loads') }}" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl border border-slate-700 transition flex items-center justify-center gap-1.5">
        <i class="fa-solid fa-wallet text-amber-400"></i>
        <span>ব্যালেন্স লোড হিস্ট্রি</span>
    </a>
    <a href="{{ route('agent.home') }}" class="px-3.5 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-500/20 transition flex items-center justify-center gap-1.5">
        <i class="fa-solid fa-cash-register"></i>
        <span>EPOS Home</span>
    </a>
</div>
@endsection

@section('content')
<div class="space-y-4 sm:space-y-6">

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- 1. Total Converted Commission -->
        <div class="bg-[#151c2e] p-5 rounded-2xl border border-slate-800 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">মোট কনভার্ট কমিশন</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center justify-center text-base font-bold">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-emerald-400 font-mono">৳ {{ number_format($totalConverted, 2) }}</div>
            <div class="mt-2 text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>সর্বমোট মূল ব্যালেন্সে যুক্ত</span>
                <span class="text-emerald-400 font-bold">সফল</span>
            </div>
        </div>

        <!-- 2. Today's Converted -->
        <div class="bg-[#151c2e] p-5 rounded-2xl border border-slate-800 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">আজকের কনভার্ট (Today)</span>
                <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-400 border border-blue-500/20 flex items-center justify-center text-base font-bold">
                    <i class="fa-solid fa-calendar-day"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-blue-400 font-mono">৳ {{ number_format($todayConverted, 2) }}</div>
            <div class="mt-2 text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>রাত ১২টায় কনভার্টকৃত</span>
                <span class="text-blue-400 font-bold">আজ</span>
            </div>
        </div>

        <!-- 3. This Month's Converted -->
        <div class="bg-[#151c2e] p-5 rounded-2xl border border-slate-800 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">চলতি মাস (This Month)</span>
                <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 flex items-center justify-center text-base font-bold">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-indigo-300 font-mono">৳ {{ number_format($monthConverted, 2) }}</div>
            <div class="mt-2 text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>{{ \Carbon\Carbon::now('Asia/Dhaka')->format('F Y') }}</span>
                <span class="text-indigo-400 font-bold">মাসিক</span>
            </div>
        </div>

        <!-- 4. Current Commission Balance (Pending next conversion) -->
        <div class="bg-[#151c2e] p-5 rounded-2xl border border-slate-800 shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">বর্তমান কমিশন ব্যালেন্স</span>
                <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20 flex items-center justify-center text-base font-bold">
                    <i class="fa-solid fa-coins"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-amber-300 font-mono">৳ {{ number_format($commissionBalance, 2) }}</div>
            <div class="mt-2 text-[11px] text-slate-400 border-t border-slate-800/80 pt-2 flex items-center justify-between">
                <span>আজ রাত ১২:০০ টায় কনভার্ট হবে</span>
                <span class="text-amber-400 font-bold">অটো কনভার্ট</span>
            </div>
        </div>
    </div>

    <!-- Filter Bar (from_date & to_date) -->
    <div class="bg-[#151c2e] p-4 rounded-2xl border border-slate-800 shadow-xl">
        <form method="GET" action="{{ route('agent.commission-history') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                    <i class="fa-regular fa-calendar text-emerald-400 mr-1"></i> শুরুর তারিখ (From Date)
                </label>
                <input type="date" name="from_date" value="{{ request('from_date', $fromDate) }}" class="w-full bg-slate-900 border border-slate-700/80 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                    <i class="fa-regular fa-calendar-check text-emerald-400 mr-1"></i> শেষ তারিখ (To Date)
                </label>
                <input type="date" name="to_date" value="{{ request('to_date', $toDate) }}" class="w-full bg-slate-900 border border-slate-700/80 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-filter"></i>
                    <span>ফিল্টার করুন</span>
                </button>
                <a href="{{ route('agent.commission-history') }}" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl transition flex items-center justify-center" title="রিসেট">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>

            @if($fromDate || $toDate)
                <div class="text-[11px] text-slate-400 flex items-center gap-1.5 sm:col-span-2 lg:col-span-1">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>ফিল্টারকৃত মোট: <strong class="text-emerald-400 font-mono">৳ {{ number_format($totalFilteredConverted, 2) }}</strong> ({{ $totalFilteredCount }} টি)</span>
                </div>
            @endif
        </form>
    </div>

    <!-- Commission Convert History Table -->
    <div class="bg-[#151c2e] rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-2.5 h-2.5 rounded-full bg-emerald-400"></div>
                <h3 class="text-sm sm:text-base font-bold text-white">দৈনিক কমিশন কনভার্ট স্টেটমেন্ট</h3>
            </div>
            <div class="text-xs text-slate-400 font-mono">
                মোট রেকর্ড: <span class="text-white font-bold">{{ $conversions->total() }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[700px]">
                <thead>
                    <tr class="bg-slate-950/60 text-[11px] uppercase font-bold text-slate-400 tracking-wider border-b border-slate-800">
                        <th class="px-5 py-3.5">তারিখ ও সময়</th>
                        <th class="px-5 py-3.5">রেফারেন্স / ট্রানজেকশন ID</th>
                        <th class="px-5 py-3.5">কনভার্টের বিবরণ</th>
                        <th class="px-5 py-3.5">কনভার্টকৃত কমিশন</th>
                        <th class="px-5 py-3.5">মূল ব্যালেন্সে জমা</th>
                        <th class="px-5 py-3.5">স্ট্যাটাস</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 text-xs">
                    @forelse($conversions as $item)
                        <tr class="hover:bg-slate-800/30 transition">
                            <!-- Date & Time -->
                            <td class="px-5 py-4 text-slate-300 font-mono whitespace-nowrap">
                                <div>{{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Dhaka')->format('d M Y, h:i A') : 'N/A' }}</div>
                            </td>

                            <!-- Ref / Trx ID -->
                            <td class="px-5 py-4 font-mono">
                                <div class="font-bold text-white flex items-center gap-1.5">
                                    <span class="text-blue-400">COMM-CONV-{{ $item->id }}</span>
                                </div>
                                <div class="text-[10px] text-slate-400 mt-0.5">Trx #{{ $item->id }}</div>
                            </td>

                            <!-- Conversion Note / Source -->
                            <td class="px-5 py-4">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-300 border border-emerald-500/20 font-bold text-[11px]">
                                    <i class="fa-solid fa-clock-rotate-left text-emerald-400"></i>
                                    <span>অটো কনভার্ট (রাত ১২:০০ AM)</span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-1">
                                    {{ $item->target_user_identifier }}
                                </div>
                            </td>

                            <!-- Converted Commission -->
                            <td class="px-5 py-4">
                                <div class="font-black text-sm text-emerald-400 font-mono">
                                    ৳ {{ number_format($item->commission > 0 ? $item->commission : $item->amount, 2) }}
                                </div>
                                <div class="text-[10px] text-slate-400">কমিশন থেকে স্থানান্তরিত</div>
                            </td>

                            <!-- Credited to Main Balance -->
                            <td class="px-5 py-4">
                                <div class="font-black text-sm text-amber-300 font-mono">
                                    +৳ {{ number_format($item->amount, 2) }}
                                </div>
                                <div class="text-[10px] text-slate-400">মেইন ব্যালেন্সে যুক্ত</div>
                            </td>

                            <!-- Status -->
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase tracking-wider flex items-center gap-1 w-max">
                                    <i class="fa-solid fa-circle-check text-[9px]"></i>
                                    <span>সফল (Completed)</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-slate-800 text-slate-500 flex items-center justify-center mx-auto mb-3 text-xl">
                                    <i class="fa-solid fa-clock-rotate-left"></i>
                                </div>
                                <div class="text-sm font-bold text-slate-300">কোনো কমিশন কনভার্ট হিস্ট্রি পাওয়া যায়নি</div>
                                <div class="text-xs text-slate-400 mt-1 max-w-md mx-auto">
                                    প্রতিদিন রাত ১২:০০ টায় আপনার অর্জিত কমিশন ব্যালেন্স স্বয়ংক্রিয়ভাবে মূল ব্যালেন্সে কনভার্ট হয়ে যায়। নতুন কমিশন অর্জন হলে এখানে বিস্তারিত প্রদর্শিত হবে।
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($conversions->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-800 bg-slate-950/40">
                {{ $conversions->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

