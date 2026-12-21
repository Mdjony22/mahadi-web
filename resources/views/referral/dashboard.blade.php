@extends('layouts.referral')

@section('title', 'রেফারেল ড্যাশবোর্ড')

@section('content')
<div class="space-y-5 sm:space-y-6">

    <!-- 1. Top Welcome & Quick Balance Header Card -->
    <div class="glass-card rounded-3xl p-4 sm:p-6 shadow-xl relative overflow-hidden">
        <div class="absolute -top-16 -right-16 w-48 h-48 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-16 -left-16 w-48 h-48 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gradient-to-tr from-amber-500 to-amber-300 text-slate-950 flex items-center justify-center text-xl sm:text-2xl font-black shadow-lg shadow-amber-500/20 shrink-0">
                    <i class="fa-solid fa-crown"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base sm:text-lg font-black text-white">{{ $account->username }}</h1>
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
                            <i class="fa-solid fa-circle-dot text-[8px] animate-pulse"></i>
                            <span>Active Partner</span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 mt-0.5">
                       Welcome to {{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} Referral Program.
                    </p>
                </div>
            </div>

            <!-- Available Balance & Quick Transfer Button -->
            <div class="w-full sm:w-auto bg-slate-900/80 p-3 sm:p-4 rounded-2xl border border-slate-800 flex items-center justify-between sm:justify-end gap-4">
                <div>
                    <div class="text-[10px] uppercase font-bold text-slate-400">Available Balance</div>
                    <div class="text-lg sm:text-xl font-black text-emerald-400 font-mono">
                        ৳ {{ number_format($availableBalance, 2) }}
                    </div>
                </div>
                <a href="{{ route('referral.transfer') }}" class="px-4 py-2.5 rounded-xl gold-gradient-bg text-slate-950 font-bold text-xs uppercase tracking-wider hover:brightness-110 shadow transition flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-arrow-right-arrow-left"></i>
                    <span>টাকা ট্রান্সফার</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 2. Referral Link & Code Management Box (Section 4.B) -->
    <div class="glass-card rounded-3xl p-4 sm:p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <h2 class="text-xs sm:text-sm font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-share-nodes text-amber-400"></i>
                <span>রেফারেল লিংক ও কোড শেয়ারিং</span>
            </h2>
            <span class="text-[11px] text-slate-400">আজীবন কমিশন</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
            <!-- Referral Code Box -->
            <div class="bg-slate-900/90 p-3.5 sm:p-4 rounded-2xl border border-slate-800">
                <label class="block text-[11px] font-bold text-slate-400 mb-1.5">আপনার রেফারেল কোড (Referral Code):</label>
                <div class="flex items-center gap-2">
                    <input type="text" readonly value="{{ $account->referral_code }}"
                        class="flex-1 px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-amber-400 font-mono font-black text-sm text-center tracking-wider select-all">
                    <button type="button" onclick="copyToClipboard('{{ $account->referral_code }}', 'রেফারেল কোড কপি হয়েছে!')"
                        class="px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1 shrink-0" title="কপি করুন">
                        <i class="fa-regular fa-copy"></i>
                        <span>কপি</span>
                    </button>
                </div>
            </div>

            <!-- Referral Link Box -->
            <div class="bg-slate-900/90 p-3.5 sm:p-4 rounded-2xl border border-slate-800">
                <label class="block text-[11px] font-bold text-slate-400 mb-1.5">সরাসরি রেফারেল লিংক (Direct Referral Link):</label>
                <div class="flex items-center gap-2">
                    <input type="text" readonly value="{{ $account->referral_link }}"
                        class="flex-1 px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-cyan-400 font-mono text-xs select-all truncate">
                    <button type="button" onclick="copyToClipboard('{{ $account->referral_link }}', 'রেফারেল লিংক কপি হয়েছে!')"
                        class="px-3 py-2.5 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition shrink-0" title="কপি করুন">
                        <i class="fa-regular fa-copy"></i>
                    </button>
                    <button type="button" onclick="shareReferralLink('{{ $account->referral_link }}')"
                        class="px-3 py-2.5 gold-gradient-bg text-slate-950 rounded-xl text-xs font-bold transition shrink-0 hover:brightness-110" title="শেয়ার করুন">
                        <i class="fa-solid fa-share"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="p-3 bg-amber-400/5 rounded-2xl border border-amber-400/10 text-slate-300 text-[11px] flex items-center gap-2.5">
            <i class="fa-solid fa-circle-info text-amber-400 text-sm"></i>
            <span>আপনার শেয়ার করা লিংকের মাধ্যমে যেকেউ একাউন্ট খুলে গেমসে বেট ধরলেই স্বয়ংক্রিয়ভাবে কমিশন আপনার রেফারেল একাউন্টে যুক্ত হবে।</span>
        </div>
    </div>

    <!-- Referral App Download Feature Card -->
    @php
        $referralAppDownloadUrl = \App\Models\Setting::get('referral_app_download_url') ?: route('referral.app.download');
    @endphp
    <div class="glass-card rounded-3xl p-4 sm:p-6 shadow-xl relative overflow-hidden border border-emerald-500/20 bg-gradient-to-r from-slate-900/95 via-slate-900/80 to-emerald-950/30 web-to-app-hidden">
        <div class="absolute -top-12 -right-12 w-40 h-40 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 relative z-10">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-400 text-slate-950 flex items-center justify-center text-2xl font-black shadow-lg shadow-emerald-500/20 shrink-0">
                    <i class="fa-brands fa-android"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm sm:text-base font-black text-white">{{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} রেফারেল পার্টনার কাস্টম অ্যাপ</h3>
                        <span class="text-[10px] bg-emerald-500/15 text-emerald-300 font-bold px-2 py-0.5 rounded-full border border-emerald-500/30 flex items-center gap-1">
                            <i class="fa-solid fa-check text-[9px]"></i>
                            <span>Dedicated APK</span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-300 mt-0.5">
                        সহজ ও দ্রুত রেফারেল একাউন্ট পরিচালনা, লাইভ প্লেয়ার টার্নওভার ট্র্যাকিং এবং ইনস্ট্যান্ট নোটিফিকেশন পেতে কাস্টম অ্যান্ড্রয়েড অ্যাপ ডাউনলোড করুন।
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 w-full md:w-auto">
                <a href="{{ $referralAppDownloadUrl }}"
                   onclick="if(window.recordReferralAppDownload) recordReferralAppDownload()"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full md:w-auto px-5 py-3 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-400 hover:from-emerald-400 hover:to-teal-300 text-slate-950 font-black text-xs uppercase tracking-wider shadow-lg shadow-emerald-500/20 hover:scale-[1.02] active:scale-95 transition flex items-center justify-center gap-2 shrink-0">
                    <i class="fa-solid fa-download text-sm"></i>
                    <span>রেফারেল অ্যাপ ডাউনলোড করুন (APK)</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 3. Dashboard Key Metric Cards (Section 4.A) -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Referred Players -->
        <div class="glass-card rounded-2xl p-4 sm:p-5 flex flex-col justify-between glass-card-hover transition">
            <div class="flex items-center justify-between">
                <span class="text-[11px] uppercase font-bold text-slate-400">Total Players</span>
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
            </div>
            <div class="mt-3">
                <div class="text-xl sm:text-2xl font-black text-white font-mono">{{ number_format($totalReferredPlayers) }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">নিবন্ধিত প্লেয়ার</div>
            </div>
        </div>

        <!-- Total Valid Bets -->
        <div class="glass-card rounded-2xl p-4 sm:p-5 flex flex-col justify-between glass-card-hover transition">
            <div class="flex items-center justify-between">
                <span class="text-[11px] uppercase font-bold text-slate-400">Valid Bets</span>
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-dice"></i>
                </div>
            </div>
            <div class="mt-3">
                <div class="text-xl sm:text-2xl font-black text-white font-mono">{{ number_format($totalValidBets) }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">কমিশনপ্রাপ্ত মোট বেট</div>
            </div>
        </div>

        <!-- Total Referral Earnings -->
        <div class="glass-card rounded-2xl p-4 sm:p-5 flex flex-col justify-between glass-card-hover transition">
            <div class="flex items-center justify-between">
                <span class="text-[11px] uppercase font-bold text-slate-400">Total Earnings</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
            <div class="mt-3">
                <div class="text-xl sm:text-2xl font-black text-emerald-400 font-mono">৳ {{ number_format($totalEarnings, 2) }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">সর্বমোট কমিশন আয়</div>
            </div>
        </div>

        <!-- Available Balance -->
        <div class="glass-card rounded-2xl p-4 sm:p-5 flex flex-col justify-between glass-card-hover transition">
            <div class="flex items-center justify-between">
                <span class="text-[11px] uppercase font-bold text-slate-400">Available Balance</span>
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-wallet"></i>
                </div>
            </div>
            <div class="mt-3">
                <div class="text-xl sm:text-2xl font-black text-amber-400 font-mono">৳ {{ number_format($availableBalance, 2) }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">উত্তোলনযোগ্য ব্যালেন্স</div>
            </div>
        </div>
    </div>

    <!-- 4. Period Earnings Matrix (Today, This Week, This Month, Last Month) -->
    <div class="glass-card rounded-3xl p-4 sm:p-6 shadow-xl space-y-4">
        <h3 class="text-xs sm:text-sm font-bold text-white flex items-center gap-2">
            <i class="fa-solid fa-calendar-days text-amber-400"></i>
            <span>আয়ের সময়ভিত্তিক পরিসংখ্যান (Time-Based Earnings)</span>
        </h3>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="bg-slate-900/80 p-3.5 rounded-2xl border border-slate-800 text-center">
                <div class="text-[10px] uppercase font-bold text-slate-400">Today's Earnings</div>
                <div class="text-base sm:text-lg font-black text-emerald-400 font-mono mt-1">৳ {{ number_format($todayEarnings, 2) }}</div>
                <div class="text-[9px] text-slate-500 mt-0.5">আজকের আয়</div>
            </div>

            <div class="bg-slate-900/80 p-3.5 rounded-2xl border border-slate-800 text-center">
                <div class="text-[10px] uppercase font-bold text-slate-400">This Week</div>
                <div class="text-base sm:text-lg font-black text-cyan-400 font-mono mt-1">৳ {{ number_format($thisWeekEarnings, 2) }}</div>
                <div class="text-[9px] text-slate-500 mt-0.5">চলতি সপ্তাহ</div>
            </div>

            <div class="bg-slate-900/80 p-3.5 rounded-2xl border border-slate-800 text-center">
                <div class="text-[10px] uppercase font-bold text-slate-400">This Month</div>
                <div class="text-base sm:text-lg font-black text-amber-400 font-mono mt-1">৳ {{ number_format($thisMonthEarnings, 2) }}</div>
                <div class="text-[9px] text-slate-500 mt-0.5">চলতি মাস</div>
            </div>

            <div class="bg-slate-900/80 p-3.5 rounded-2xl border border-slate-800 text-center">
                <div class="text-[10px] uppercase font-bold text-slate-400">Last Month</div>
                <div class="text-base sm:text-lg font-black text-slate-300 font-mono mt-1">৳ {{ number_format($lastMonthEarnings, 2) }}</div>
                <div class="text-[9px] text-slate-500 mt-0.5">গত মাস</div>
            </div>
        </div>
    </div>

    <!-- 5. Recent Activity Ledger Preview -->
    <div class="glass-card rounded-3xl p-4 sm:p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <h3 class="text-xs sm:text-sm font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-bolt text-amber-400"></i>
                <span>সাম্প্রতিক রেফারেল কমিশন অ্যাক্টিভিটি</span>
            </h3>
            <a href="{{ route('referral.earnings') }}" class="text-xs text-amber-400 hover:text-amber-300 font-bold flex items-center gap-1">
                <span>সব দেখুন</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left text-xs min-w-[550px]">
                <thead>
                    <tr class="text-[10px] uppercase font-bold text-slate-400 border-b border-slate-800/80">
                        <th class="py-2.5 px-3">Date & Time</th>
                        <th class="py-2.5 px-3">Player</th>
                        <th class="py-2.5 px-3">Game & Bet ID</th>
                        <th class="py-2.5 px-3 text-right">Bet Stake</th>
                        <th class="py-2.5 px-3 text-right">Commission</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 font-sans">
                    @forelse($recentCommissions as $comm)
                        <tr class="hover:bg-slate-900/50">
                            <td class="py-3 px-3 text-slate-400 font-mono text-[11px]">
                                {{ $comm->created_at->format('d M, h:i A') }}
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-bold text-white">{{ $comm->player->username ?? 'Player' }}</div>
                                <div class="text-[10px] text-slate-500 font-mono">{{ $comm->player->player_id ?? '' }}</div>
                            </td>
                            <td class="py-3 px-3 font-mono text-[11px]">
                                <div class="text-slate-200">{{ $comm->game_name ?: 'Live Casino' }}</div>
                                <div class="text-[9px] text-slate-500">{{ $comm->bet_id }}</div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-300">
                                ৳ {{ number_format($comm->bet_amount, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-bold {{ $comm->isReversed() ? 'text-rose-400 line-through' : 'text-emerald-400' }}">
                                +৳ {{ number_format($comm->commission_amount, 2) }}
                                <div class="text-[9px] text-slate-500 font-normal">({{ $comm->commission_rate }}%)</div>
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($comm->isCredited())
                                    <span class="inline-flex items-center text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
                                        Credited
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-[10px] font-bold text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded-full border border-rose-500/20" title="{{ $comm->reversal_reason }}">
                                        Reversed
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500 text-xs">
                                <div class="w-10 h-10 mx-auto mb-2 rounded-xl bg-slate-900 text-slate-600 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-receipt"></i>
                                </div>
                                এখনও কোনো রেফারেল কমিশন রেকর্ড হয়নি। আপনার রেফারেল লিংক শেয়ার করে বন্ধুদের আমন্ত্রণ জানান!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
