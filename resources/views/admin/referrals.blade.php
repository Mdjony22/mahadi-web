@extends('layouts.admin')

@section('title', 'Referral Management')
@section('page_title', 'Player Referral System & Commission Management')
@section('page_description', 'Configure referral commission percentages, transfer limits, monitor referral accounts, bet commission audit trail, and money transfers.')

@section('content')
<div class="space-y-6">

    <!-- KPI Stat Cards Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Referral Accounts -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400">Referral Accounts</span>
                <div class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total_referral_accounts']) }}</div>
                <span class="text-[10px] text-indigo-400 font-bold">Dedicated Portals</span>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-users-rays"></i>
            </div>
        </div>

        <!-- Referred Players -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400">Attributed Players</span>
                <div class="text-xl sm:text-2xl font-black text-blue-500 mt-1">{{ number_format($stats['total_referred_players']) }}</div>
                <span class="text-[10px] text-blue-400 font-bold">Bound by Referral Code</span>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-user-plus"></i>
            </div>
        </div>

        <!-- Total Commission Credited -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400">Total Commissions Credited</span>
                <div class="text-xl sm:text-2xl font-black text-emerald-500 mt-1">৳ {{ number_format($stats['total_commission_credited'], 2) }}</div>
                <span class="text-[10px] text-slate-400">Reversed: ৳ {{ number_format($stats['total_commission_reversed'], 2) }}</span>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-sack-dollar"></i>
            </div>
        </div>

        <!-- Today's Commission & Active Settings -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400">Today's Commissions</span>
                <div class="text-xl sm:text-2xl font-black text-amber-500 mt-1">৳ {{ number_format($stats['today_commission_paid'], 2) }}</div>
                <span class="text-[10px] text-amber-500 font-bold">Commission Rate: {{ $stats['current_rate'] }}%</span>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-percent"></i>
            </div>
        </div>
    </div>

    <!-- Admin Referral Configuration Settings Form (Section 8) -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-4 sm:p-6" x-data="{ openConfig: false }">
        <div class="flex items-center justify-between cursor-pointer" @click="openConfig = !openConfig">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-400/10 text-amber-400 flex items-center justify-center text-base font-bold">
                    <i class="fa-solid fa-sliders"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Admin Referral System Settings</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Configure turnover commission rate, money-transfer min/max limits, and registration status.</p>
                </div>
            </div>
            <button type="button" class="px-3 py-1.5 rounded-xl bg-gray-100 dark:bg-slate-700 text-xs font-bold text-gray-700 dark:text-slate-200 flex items-center gap-1.5">
                <span x-text="openConfig ? 'Close Settings' : 'Edit Configuration'"></span>
                <i class="fa-solid" :class="openConfig ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
            </button>
        </div>

        <form x-show="openConfig" x-cloak method="POST" action="{{ route('admin.referrals.settings') }}" class="mt-5 pt-4 border-t border-gray-100 dark:border-slate-700/60 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Commission Rate -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Commission Rate (%) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" step="0.01" min="0" max="50" name="referral_commission_rate" value="{{ old('referral_commission_rate', $stats['current_rate']) }}" required
                            class="w-full px-3 py-2 bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-white text-xs font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <span class="absolute right-3 top-2 text-xs text-gray-400">%</span>
                    </div>
                    <span class="text-[10px] text-gray-400 mt-1 block">Valid bet stake × Rate ÷ 100</span>
                </div>

                <!-- Min Transfer -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Min Money Transfer (BDT) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="1" max="100000" name="referral_min_transfer" value="{{ old('referral_min_transfer', $stats['min_transfer']) }}" required
                        class="w-full px-3 py-2 bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-white text-xs font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <span class="text-[10px] text-gray-400 mt-1 block">Minimum amount per transfer</span>
                </div>

                <!-- Max Transfer -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Max Money Transfer (BDT) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="1" max="500000" name="referral_max_transfer" value="{{ old('referral_max_transfer', $stats['max_transfer']) }}" required
                        class="w-full px-3 py-2 bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-white text-xs font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <span class="text-[10px] text-gray-400 mt-1 block">Maximum amount per transfer</span>
                </div>

                <!-- Registration Enabled -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Referral Registration Availability <span class="text-rose-500">*</span>
                    </label>
                    <select name="referral_registration_enabled" class="w-full px-3 py-2 bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-white text-xs font-bold focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <option value="1" {{ (string)$stats['registration_enabled'] === '1' ? 'selected' : '' }}>Enabled (খোলা রয়েছে)</option>
                        <option value="0" {{ (string)$stats['registration_enabled'] === '0' ? 'selected' : '' }}>Disabled (বন্ধ রয়েছে)</option>
                    </select>
                    <span class="text-[10px] text-gray-400 mt-1 block">Public registration status</span>
                </div>

                <!-- Referral Custom App Download URL -->
                <div class="sm:col-span-2 lg:col-span-4">
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1 flex items-center justify-between">
                        <span>Referral Partner APP Download Link (.APK / Custom App)</span>
                        <span class="text-[10px] text-emerald-400 font-semibold flex items-center gap-1">
                            <i class="fa-brands fa-android"></i>
                            <span>রেফারেল অ্যাপের আলাদা লিংক</span>
                        </span>
                    </label>
                    <div class="relative">
                        <input type="url" name="referral_app_download_url" value="{{ old('referral_app_download_url', $stats['referral_app_download_url'] ?? '') }}"
                            placeholder="https://yourdomain.com/download/referral-app.apk"
                            class="w-full pl-9 pr-3 py-2 bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-white text-xs font-mono focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <i class="fa-solid fa-link absolute left-3 top-2.5 text-xs text-amber-400"></i>
                    </div>
                    <span class="text-[10px] text-gray-400 mt-1 block">রেফারেল পার্টনারদের জন্য কাস্টম অ্যাপ্লিকেশন লিংক (প্লেয়ার অ্যাপ থেকে সম্পূর্ণ আলাদা)। খালি রাখলে সিস্টেমের ডিফল্ট রেফারেল ডাউনলোড রুট ব্যবহৃত হবে।</span>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-5 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-black text-xs rounded-xl shadow transition flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Save Referral Settings</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Tab Navigation & Search Bar -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 bg-white dark:bg-slate-800 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm" x-data="{ activeTab: '{{ $tab }}' }">
        <div class="flex items-center gap-1.5 p-1 bg-gray-100 dark:bg-slate-900 rounded-xl w-full sm:w-auto">
            <a href="{{ route('admin.referrals', ['tab' => 'commissions']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $tab === 'commissions' ? 'bg-amber-400 text-slate-950 shadow' : 'text-gray-500 dark:text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-receipt mr-1"></i> Bet Commissions Log
            </a>
            <a href="{{ route('admin.referrals', ['tab' => 'accounts']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $tab === 'accounts' ? 'bg-amber-400 text-slate-950 shadow' : 'text-gray-500 dark:text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-users mr-1"></i> Referral Accounts
            </a>
            <a href="{{ route('admin.referrals', ['tab' => 'transfers']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $tab === 'transfers' ? 'bg-amber-400 text-slate-950 shadow' : 'text-gray-500 dark:text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-arrow-right-arrow-left mr-1"></i> Money Transfers
            </a>
        </div>

        <form method="GET" action="{{ route('admin.referrals') }}" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search username, code, player ID, phone..." class="px-3 py-2 bg-gray-50 dark:bg-slate-900 text-xs rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400 min-w-[240px]">
            <button type="submit" class="px-3 py-2 bg-slate-800 dark:bg-slate-700 text-white text-xs font-bold rounded-xl hover:bg-slate-700">Filter</button>
            @if(request('search'))
                <a href="{{ route('admin.referrals', ['tab' => $tab]) }}" class="px-2.5 py-2 text-xs text-gray-500 hover:text-gray-700 dark:text-slate-400">Clear</a>
            @endif
        </form>
    </div>

    <!-- Searched User Referral Relationship Banner -->
    @if(isset($searchedUserReferralInfo) && $searchedUserReferralInfo['player'])
        @php
            $sPlayer = $searchedUserReferralInfo['player'];
            $sRefAccount = $searchedUserReferralInfo['referrer_account'];
            $sDirectRef = $searchedUserReferralInfo['direct_referrer'];
        @endphp
        <div class="bg-gradient-to-r from-amber-500/15 via-slate-800 to-indigo-500/15 border-2 border-amber-400/40 rounded-2xl p-4 sm:p-5 shadow-lg flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center text-xl font-black shadow-md shrink-0">
                    <i class="fa-solid fa-users-viewfinder"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h4 class="text-sm font-black text-gray-900 dark:text-white">রেফারেল ইউজার অনুসন্ধান ফলাফল</h4>
                        <span class="px-2 py-0.5 rounded-lg text-xs font-mono font-bold bg-amber-400/20 text-amber-500 border border-amber-400/30">
                            {{ $sPlayer->player_id ?? ('ID: ' . $sPlayer->id) }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20">
                            Status: {{ ucfirst($sPlayer->status ?? 'active') }}
                        </span>
                    </div>
                    <div class="text-xs text-gray-600 dark:text-slate-300 mt-1 flex items-center gap-3 flex-wrap">
                        <span>ইউজারনেম: <strong class="text-gray-900 dark:text-white">{{ $sPlayer->username }}</strong></span>
                        @if($sPlayer->phone)
                            <span>ফোন: <span class="font-mono text-gray-700 dark:text-slate-300">{{ $sPlayer->phone }}</span></span>
                        @endif
                        <span>ব্যালেন্স: <strong class="text-emerald-500 font-mono">৳ {{ number_format($sPlayer->balance ?? 0, 2) }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- Referrer Details Block -->
            <div class="w-full md:w-auto bg-white dark:bg-slate-900/90 border border-amber-500/30 px-4 py-3 rounded-xl shadow-sm text-xs space-y-1">
                @if($sRefAccount)
                    <div class="text-[11px] text-gray-400 uppercase tracking-wider font-bold flex items-center gap-1.5 text-amber-500">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>রেফারকারী অ্যাকাউন্ট (Referrer):</span>
                    </div>
                    <div class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="text-sm">{{ $sRefAccount->username }}</span>
                        <span class="px-2 py-0.5 rounded bg-amber-400/20 text-amber-500 font-mono text-xs">
                            Code: {{ $sRefAccount->referral_code }}
                        </span>
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-slate-400">
                        অ্যাকাউন্ট আইডি: <span class="font-mono text-gray-400">#{{ $sRefAccount->id }}</span>
                        @if($sRefAccount->phone) • ফোন: <span class="font-mono">{{ $sRefAccount->phone }}</span> @endif
                    </div>
                @elseif($sDirectRef)
                    <div class="text-[11px] text-gray-400 uppercase tracking-wider font-bold flex items-center gap-1.5 text-blue-400">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>সরাসরি রেফারকারী ইউজার (Direct Referrer):</span>
                    </div>
                    <div class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="text-sm">{{ $sDirectRef->username }}</span>
                        <span class="px-2 py-0.5 rounded bg-blue-500/20 text-blue-400 font-mono text-xs">
                            ID: {{ $sDirectRef->player_id ?? $sDirectRef->id }}
                        </span>
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-slate-400">
                        রেফার কোড: <span class="font-mono text-amber-500">{{ $sDirectRef->referral_code ?? 'N/A' }}</span>
                    </div>
                @else
                    <div class="text-[11px] text-gray-400 uppercase tracking-wider font-bold flex items-center gap-1.5">
                        <i class="fa-solid fa-info-circle text-gray-400"></i>
                        <span>রেফারেল স্ট্যাটাস:</span>
                    </div>
                    <div class="text-xs text-amber-500 font-semibold italic">
                        এই ইউজার কোনো রেফারেল কোড ছাড়াই সরাসরি রেজিস্ট্রেশন করেছেন (Direct Registration)।
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- TAB 1: Referral Commissions Audit Ledger -->
    @if($tab === 'commissions')
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-amber-500"></i>
                    <span>Referral Turnover Commission Audit Log</span>
                </h3>
                <span class="text-xs text-gray-500 dark:text-slate-400">Calculated automatically on eligible accepted bets</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[800px]">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                            <th class="px-6 py-4">Referral Account (Earned By)</th>
                            <th class="px-6 py-4">Referred Player</th>
                            <th class="px-6 py-4">Game & Bet ID</th>
                            <th class="px-6 py-4 text-right">Bet Amount</th>
                            <th class="px-6 py-4 text-center">Rate</th>
                            <th class="px-6 py-4 text-right">Commission Amount</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                        @forelse($referralCommissions as $log)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ $log->referralAccount->username ?? 'Unknown' }}</div>
                                    <div class="text-[10px] text-amber-500 font-mono">Code: {{ $log->referralAccount->referral_code ?? 'N/A' }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ $log->player->username ?? 'Player' }}</div>
                                    <div class="text-[10px] text-blue-400 font-mono">{{ $log->player->player_id ?? '' }}</div>
                                </td>
                                <td class="px-6 py-4 font-mono text-[11px]">
                                    <div class="font-bold text-slate-200">{{ $log->game_name ?: 'Live Game' }}</div>
                                    <div class="text-[10px] text-gray-400">{{ $log->bet_id }}</div>
                                </td>
                                <td class="px-6 py-4 text-right font-mono font-bold text-white">
                                    ৳ {{ number_format($log->bet_amount, 2) }}
                                </td>
                                <td class="px-6 py-4 text-center font-bold text-blue-400 font-mono">
                                    {{ number_format($log->commission_rate, 2) }}%
                                </td>
                                <td class="px-6 py-4 text-right font-mono font-bold {{ $log->isReversed() ? 'text-rose-400 line-through' : 'text-emerald-400' }}">
                                    ৳ {{ number_format($log->commission_amount, 2) }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @if($log->isCredited())
                                        <span class="inline-flex items-center text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2.5 py-0.5 rounded-full border border-emerald-500/20">
                                            Credited
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-[10px] font-bold text-rose-400 bg-rose-500/10 px-2.5 py-0.5 rounded-full border border-rose-500/20" title="{{ $log->reversal_reason }}">
                                            Reversed
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-500 dark:text-slate-400 font-mono text-[11px]">
                                    {{ $log->created_at->format('Y-m-d H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-slate-400">
                                    No referral commission records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($referralCommissions->hasPages())
                <div class="p-4 border-t border-gray-100 dark:border-slate-700/60">
                    {{ $referralCommissions->appends(['tab' => 'commissions', 'search' => request('search')])->links() }}
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 2: Referral Accounts Directory -->
    @if($tab === 'accounts')
        <div x-data="referralAccountsManager()">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-users text-indigo-500"></i>
                        <span>Registered Referral Accounts</span>
                    </h3>
                    <span class="text-xs text-gray-500 dark:text-slate-400">Total: {{ $stats['total_referral_accounts'] }} accounts</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[850px]">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                                <th class="px-5 py-3.5">Account Username</th>
                                <th class="px-5 py-3.5">Referral Code</th>
                                <th class="px-5 py-3.5">Linked Player</th>
                                <th class="px-5 py-3.5 text-center">Referred Users</th>
                                <th class="px-5 py-3.5 text-right">Available Balance</th>
                                <th class="px-5 py-3.5 text-right">Total Earned</th>
                                <th class="px-5 py-3.5 text-right">Total Transferred</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                            @forelse($referralAccounts as $acc)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30 transition">
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-gray-900 dark:text-white">{{ $acc->username }}</div>
                                        <div class="text-[10px] text-gray-400">{{ $acc->phone ?: 'No phone' }} • Registered {{ $acc->created_at->format('M d, Y') }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono font-bold text-amber-500">
                                        <span class="px-2 py-0.5 rounded bg-amber-500/10 border border-amber-500/20 text-xs">
                                            {{ $acc->referral_code }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        @if($acc->player)
                                            <div class="font-bold text-gray-900 dark:text-white">{{ $acc->player->username }}</div>
                                            <div class="text-[10px] text-blue-400 font-mono">{{ $acc->player->player_id ?? ('Lak'.$acc->player->id) }}</div>
                                        @else
                                            <span class="text-slate-500 italic text-xs">Not Linked</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <button type="button"
                                                @click='openUsersModal(@json($acc))'
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black transition cursor-pointer shadow-sm {{ ($acc->referred_players_count ?? 0) > 0 ? 'bg-indigo-500/15 text-indigo-400 hover:bg-indigo-500/25 border border-indigo-500/30' : 'bg-gray-100 dark:bg-slate-700/50 text-gray-500 dark:text-slate-400 hover:bg-gray-200 dark:hover:bg-slate-700 border border-gray-200 dark:border-slate-600' }}"
                                                title="ক্লিক করে এই রেফারেল অ্যাকাউন্টের ইউজারদের তালিকা দেখুন">
                                            <i class="fa-solid fa-users text-[10px]"></i>
                                            <span>{{ $acc->referred_players_count ?? 0 }} জন</span>
                                        </button>
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold text-emerald-400">
                                        ৳ {{ number_format($acc->balance, 2) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-gray-600 dark:text-gray-300">
                                        ৳ {{ number_format($acc->total_earned, 2) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-cyan-400">
                                        ৳ {{ number_format($acc->total_transferred, 2) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        @if($acc->isActive())
                                            <span class="inline-flex items-center text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
                                                Active
                                            </span>
                                        @else
                                            <span class="inline-flex items-center text-[10px] font-bold text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded-full border border-rose-500/20">
                                                Suspended
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                            <!-- Show Users Button -->
                                            <button type="button"
                                                    @click='openUsersModal(@json($acc))'
                                                    class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-500/10 hover:bg-indigo-500/20 text-indigo-400 border border-indigo-500/20 transition flex items-center gap-1 shadow-sm"
                                                    title="এই অ্যাকাউন্টের অধীনস্থ ইউজার দেখুন">
                                                <i class="fa-solid fa-eye text-[10px]"></i>
                                                <span>ইউজার দেখুন</span>
                                            </button>

                                            <!-- Edit Account Button -->
                                            <button type="button"
                                                    @click='openEditModal(@json($acc))'
                                                    class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 border border-amber-500/20 transition flex items-center gap-1 shadow-sm"
                                                    title="অ্যাকাউন্ট সম্পাদনা করুন">
                                                <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                                                <span>এডিট</span>
                                            </button>

                                            <!-- Suspend / Activate Toggle -->
                                            <form method="POST" action="{{ route('admin.referrals.accounts.toggle', $acc->id) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                        onclick="return confirm('আপনি কি নিশ্চিত যে এই রেফারেল অ্যাকাউন্টের স্ট্যাটাস পরিবর্তন করতে চান?')"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-bold transition flex items-center gap-1 {{ $acc->isActive() ? 'bg-rose-500/10 text-rose-400 hover:bg-rose-500/20 border border-rose-500/20' : 'bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500/20 border border-emerald-500/20' }}"
                                                        title="{{ $acc->isActive() ? 'সাসপেন্ড করুন' : 'এক্টিভ করুন' }}">
                                                    <i class="fa-solid {{ $acc->isActive() ? 'fa-ban' : 'fa-check' }} text-[10px]"></i>
                                                    <span>{{ $acc->isActive() ? 'Suspend' : 'Activate' }}</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center text-gray-500 dark:text-slate-400">
                                        No referral accounts found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($referralAccounts->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-slate-700/60">
                        {{ $referralAccounts->appends(['tab' => 'accounts', 'search' => request('search')])->links() }}
                    </div>
                @endif
            </div>

            <!-- MODAL: SHOW REFERRED USERS (শুধুমাত্র এই রেফার অ্যাকাউন্টের আন্ডারে থাকা ইউজারগুলো) -->
            <div x-show="usersModalOpen"
                 x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
                 @keydown.escape.window="usersModalOpen = false">
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-gray-100 dark:border-slate-700 shadow-2xl max-w-4xl w-full overflow-hidden flex flex-col max-h-[90vh]"
                     @click.outside="usersModalOpen = false">
                    <!-- Modal Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-indigo-500/10 via-purple-500/10 to-transparent border-b border-gray-100 dark:border-slate-700/80 flex items-center justify-between shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-500/15 text-indigo-400 flex items-center justify-center text-lg font-bold">
                                <i class="fa-solid fa-users"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                                    <span x-text="activeAccount.username"></span>
                                    <span class="text-xs font-bold text-gray-500 dark:text-slate-400">— রেফারেল ইউজার তালিকা</span>
                                </h3>
                                <div class="text-xs text-gray-500 dark:text-slate-400 flex items-center gap-3 mt-0.5">
                                    <span>রেফার কোড: <strong class="text-amber-500 font-mono" x-text="activeAccount.referral_code"></strong></span>
                                    <span>•</span>
                                    <span>মোট নিবন্ধিত ইউজার: <strong class="text-emerald-500 font-bold" x-text="accountUsers.length"></strong> জন</span>
                                </div>
                            </div>
                        </div>
                        <button type="button" @click="usersModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-white text-lg p-2 rounded-xl transition">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 overflow-y-auto space-y-4">
                        <!-- Loading State -->
                        <div x-show="usersLoading" class="py-16 text-center space-y-3">
                            <i class="fa-solid fa-circle-notch fa-spin text-3xl text-indigo-500"></i>
                            <p class="text-xs font-bold text-gray-500 dark:text-slate-400">এই রেফারেল অ্যাকাউন্টের অধীনস্থ ইউজারদের ডাটা লোড হচ্ছে...</p>
                        </div>

                        <!-- Empty State -->
                        <div x-show="!usersLoading && accountUsers.length === 0" class="py-14 text-center space-y-2">
                            <div class="w-14 h-14 mx-auto rounded-2xl bg-gray-100 dark:bg-slate-700/40 text-gray-400 flex items-center justify-center text-2xl">
                                <i class="fa-solid fa-user-slash"></i>
                            </div>
                            <h4 class="text-sm font-bold text-gray-800 dark:text-slate-200">কোনো রেফারেল ইউজার পাওয়া যায়নি</h4>
                            <p class="text-xs text-gray-500 dark:text-slate-400 max-w-sm mx-auto">
                                এই রেফার অ্যাকাউন্টটির (<span class="font-mono text-amber-500" x-text="activeAccount.referral_code"></span>) আন্ডারে এখনও কোনো প্লেয়ার বা ইউজার নিবন্ধিত হয়নি।
                            </p>
                        </div>

                        <!-- Users Table -->
                        <div x-show="!usersLoading && accountUsers.length !== 0" class="overflow-x-auto rounded-xl border border-gray-100 dark:border-slate-700/60">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-gray-50 dark:bg-slate-900/70 text-[10px] uppercase font-black text-gray-500 dark:text-slate-400 tracking-wider">
                                        <th class="px-4 py-3">Player ID</th>
                                        <th class="px-4 py-3">Player Info</th>
                                        <th class="px-4 py-3">Phone</th>
                                        <th class="px-4 py-3 text-right">Balance</th>
                                        <th class="px-4 py-3 text-right">Deposited</th>
                                        <th class="px-4 py-3 text-right">Turnover</th>
                                        <th class="px-4 py-3 text-center">Status</th>
                                        <th class="px-4 py-3">Joined Date</th>
                                        <th class="px-4 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60">
                                    <template x-for="u in accountUsers" :key="u.id">
                                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30 transition">
                                            <td class="px-4 py-3 font-mono font-bold text-amber-500" x-text="u.player_id"></td>
                                            <td class="px-4 py-3">
                                                <div class="font-bold text-gray-900 dark:text-white" x-text="u.username"></div>
                                                <div class="text-[10px] text-gray-400" x-text="u.name"></div>
                                            </td>
                                            <td class="px-4 py-3 font-mono text-[11px] text-gray-500 dark:text-slate-400" x-text="u.phone"></td>
                                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-400">৳ <span x-text="u.balance"></span></td>
                                            <td class="px-4 py-3 text-right font-mono text-gray-600 dark:text-gray-300">৳ <span x-text="u.total_deposited"></span></td>
                                            <td class="px-4 py-3 text-right font-mono text-cyan-400">
                                                <div>৳ <span x-text="u.turnover"></span></div>
                                                <div class="text-[9px] text-gray-400"><span x-text="u.total_bets"></span> bets</div>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <template x-if="u.status === 'active' && u.is_active">
                                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">ACTIVE</span>
                                                </template>
                                                <template x-if="u.status !== 'active' || !u.is_active">
                                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20" x-text="u.status.toUpperCase()"></span>
                                                </template>
                                            </td>
                                            <td class="px-4 py-3 font-mono text-[10px] text-gray-400" x-text="u.joined_at"></td>
                                            <td class="px-4 py-3 text-right">
                                                <a :href="u.manage_url" target="_blank" class="px-2 py-1 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-lg text-[10px] inline-flex items-center gap-1 shadow transition">
                                                    <span>Manage</span>
                                                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-3 bg-gray-50 dark:bg-slate-900/60 border-t border-gray-100 dark:border-slate-700/80 flex items-center justify-between text-xs text-gray-500 shrink-0">
                        <span>* এই তালিকায় শুধুমাত্র <strong class="text-amber-500" x-text="activeAccount.username"></strong> এর রেফারেল একাউন্টের সাথে সংযুক্ত ইউজারদের ডাটা প্রদর্শিত হচ্ছে।</span>
                        <button type="button" @click="usersModalOpen = false" class="px-4 py-1.5 bg-gray-200 dark:bg-slate-700 hover:bg-gray-300 dark:hover:bg-slate-600 text-gray-800 dark:text-white rounded-xl font-bold transition">
                            বন্ধ করুন
                        </button>
                    </div>
                </div>
            </div>

            <!-- MODAL: EDIT REFERRAL ACCOUNT -->
            <div x-show="editModalOpen"
                 x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
                 @keydown.escape.window="editModalOpen = false">
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-gray-100 dark:border-slate-700 shadow-2xl max-w-lg w-full overflow-hidden flex flex-col max-h-[92vh]"
                     @click.outside="editModalOpen = false">
                    <!-- Modal Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-amber-500/10 via-amber-400/5 to-transparent border-b border-gray-100 dark:border-slate-700/80 flex items-center justify-between shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-lg font-bold">
                                <i class="fa-solid fa-user-pen"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                                    <span>রেফারেল অ্যাকাউন্ট এডিট করুন</span>
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-slate-400">অ্যাকাউন্টের তথ্য, স্ট্যাটাস, পাসওয়ার্ড এবং লিংককৃত প্লেয়ার আপডেট করুন</p>
                            </div>
                        </div>
                        <button type="button" @click="editModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-white text-lg p-2 rounded-xl transition">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <!-- Form -->
                    <form :action="'/admin/referrals/accounts/' + editForm.id + '/update'" method="POST" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        <div class="p-6 overflow-y-auto space-y-4 text-xs">
                            <!-- Username & Referral Code -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-slate-300 mb-1">
                                        ইউজারনেম (Username) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="username" x-model="editForm.username" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                </div>
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-slate-300 mb-1">
                                        রেফারেল কোড (Referral Code) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="referral_code" x-model="editForm.referral_code" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-amber-500 rounded-xl p-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400 uppercase">
                                    <span class="text-[10px] text-gray-400">কাস্টম ইউনিক রেফারেল কোড লিখুন (সিস্টেমে অনন্য হতে হবে)</span>
                                </div>
                            </div>

                            <!-- Phone & Email -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-slate-300 mb-1">
                                        ফোন নম্বর (Phone)
                                    </label>
                                    <input type="text" name="phone" x-model="editForm.phone" placeholder="017xxxxxxxx" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400 font-mono">
                                </div>
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-slate-300 mb-1">
                                        ইমেইল (Email)
                                    </label>
                                    <input type="email" name="email" x-model="editForm.email" placeholder="user@example.com" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                </div>
                            </div>

                            <!-- Linked Player Account -->
                            <div>
                                <label class="block font-bold text-gray-700 dark:text-slate-300 mb-1">
                                    লিংককৃত প্লেয়ার একাউন্ট (Linked Gaming Player)
                                </label>
                                <select name="player_id" x-model="editForm.player_id" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                    <option value="">-- কোনো প্লেয়ার লিংক করা নেই (None) --</option>
                                    @if(isset($allPlayers))
                                        @foreach($allPlayers as $pl)
                                            <option value="{{ $pl->id }}">
                                                {{ $pl->username }} ({{ $pl->player_id ?? ('Lak'.$pl->id) }}{{ $pl->phone ? ' - ' . $pl->phone : '' }})
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                                <span class="text-[10px] text-gray-500 dark:text-slate-400 mt-1 block">এই রেফার একাউন্ট থেকে কমিশন ট্রান্সফার করলে এই প্লেয়ার ওয়ালেটে ব্যালেন্স জমা হবে।</span>
                            </div>

                            <!-- Commission Balance & Status -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-slate-300 mb-1">
                                        বর্তমান ব্যালেন্স (৳ BDT)
                                    </label>
                                    <input type="number" step="0.01" min="0" name="balance" x-model="editForm.balance" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-emerald-500 rounded-xl p-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                </div>
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-slate-300 mb-1">
                                        অ্যাকাউন্ট স্ট্যাটাস (Status) <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="status" x-model="editForm.status" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                        <option value="active">Active (সক্রিয়)</option>
                                        <option value="suspended">Suspended (স্থগিত)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Password Reset -->
                            <div class="p-3 bg-amber-500/5 dark:bg-slate-900/60 rounded-xl border border-amber-500/20 space-y-1.5">
                                <label class="block font-bold text-gray-800 dark:text-slate-200">
                                    পাসওয়ার্ড পরিবর্তন (Password Reset - ঐচ্ছিক)
                                </label>
                                <input type="password" name="password" placeholder="খালি রাখলে আগের পাসওয়ার্ড বহাল থাকবে (মিনিমাম ৬ ডিজিট)" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                <span class="text-[10px] text-gray-500 block">নতুন পাসওয়ার্ড দিলে রেফারেল পোর্টালে লগইন করতে এই পাসওয়ার্ডটি ব্যবহার করতে হবে।</span>
                            </div>
                        </div>

                        <!-- Modal Actions -->
                        <div class="px-6 py-4 bg-gray-50 dark:bg-slate-900/60 border-t border-gray-100 dark:border-slate-700/80 flex items-center justify-end gap-3 shrink-0">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 hover:bg-gray-300 dark:hover:bg-slate-600 text-gray-800 dark:text-white rounded-xl font-bold transition">
                                বাতিল
                            </button>
                            <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-black rounded-xl text-xs shadow-md transition flex items-center gap-2">
                                <i class="fa-solid fa-floppy-disk"></i>
                                <span>পরিবর্তন সংরক্ষণ করুন</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB 3: Referral Money Transfers Log -->
    @if($tab === 'transfers')
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-arrow-right-arrow-left text-emerald-500"></i>
                    <span>Referral Money Transfers to Player Gaming Accounts</span>
                </h3>
                <span class="text-xs text-gray-500 dark:text-slate-400">Total Transferred: ৳ {{ number_format($stats['total_transfers_completed'], 2) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[700px]">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                            <th class="px-6 py-4">Transfer Reference</th>
                            <th class="px-6 py-4">Source Referral Account</th>
                            <th class="px-6 py-4">Destination Player</th>
                            <th class="px-6 py-4 text-right">Amount</th>
                            <th class="px-6 py-4 text-right">Ref Balance After</th>
                            <th class="px-6 py-4 text-right">Player Balance After</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                        @forelse($referralTransfers as $trf)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                                <td class="px-6 py-4 font-mono font-bold text-amber-500">
                                    {{ $trf->transfer_reference }}
                                </td>
                                <td class="px-6 py-4 font-bold text-white">
                                    {{ $trf->referralAccount->username ?? 'Account #' . $trf->referral_account_id }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-white">{{ $trf->player->username ?? 'Player' }}</div>
                                    <div class="text-[10px] text-blue-400 font-mono">{{ $trf->player->player_id ?? '' }}</div>
                                </td>
                                <td class="px-6 py-4 text-right font-mono font-black text-emerald-400">
                                    ৳ {{ number_format($trf->amount, 2) }}
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-gray-400">
                                    ৳ {{ number_format($trf->balance_after, 2) }}
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-cyan-400">
                                    ৳ {{ number_format($trf->player_balance_after, 2) }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
                                        {{ ucfirst($trf->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-mono text-gray-500 dark:text-slate-400 text-[11px]">
                                    {{ $trf->created_at->format('Y-m-d H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-slate-400">
                                    No money transfers recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($referralTransfers->hasPages())
                <div class="p-4 border-t border-gray-100 dark:border-slate-700/60">
                    {{ $referralTransfers->appends(['tab' => 'transfers', 'search' => request('search')])->links() }}
                </div>
            @endif
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    function referralAccountsManager() {
        return {
            editModalOpen: false,
            editForm: {
                id: null,
                username: '',
                phone: '',
                email: '',
                referral_code: '',
                player_id: '',
                balance: '0.00',
                status: 'active',
                password: ''
            },
            openEditModal: function(acc) {
                this.editForm = {
                    id: acc.id,
                    username: acc.username,
                    phone: acc.phone || '',
                    email: acc.email || '',
                    referral_code: acc.referral_code || '',
                    player_id: acc.player_id || '',
                    balance: parseFloat(acc.balance || 0).toFixed(2),
                    status: acc.status || 'active',
                    password: ''
                };
                this.editModalOpen = true;
            },
            usersModalOpen: false,
            usersLoading: false,
            activeAccount: {
                id: null,
                username: '',
                referral_code: '',
                phone: '',
                balance: '0.00',
                total_users: 0
            },
            accountUsers: [],
            openUsersModal: function(acc) {
                var self = this;
                self.activeAccount = {
                    id: acc.id,
                    username: acc.username,
                    referral_code: acc.referral_code,
                    phone: acc.phone || 'N/A',
                    balance: parseFloat(acc.balance || 0).toFixed(2),
                    total_users: acc.referred_players_count || 0
                };
                self.accountUsers = [];
                self.usersLoading = true;
                self.usersModalOpen = true;

                fetch('/admin/referrals/accounts/' + acc.id + '/users', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    self.usersLoading = false;
                    if (data && data.success) {
                        self.accountUsers = data.users || [];
                        if (data.account) {
                            self.activeAccount.total_users = data.account.total_users;
                        }
                    } else {
                        alert((data && data.message) ? data.message : 'ইউজার তালিকা লোড করতে সমস্যা হয়েছে।');
                    }
                })
                .catch(function(err) {
                    self.usersLoading = false;
                    console.error(err);
                    alert('সার্ভার থেকে ইউজার তালিকা লোড করা যায়নি।');
                });
            }
        };
    }
</script>
@endpush
