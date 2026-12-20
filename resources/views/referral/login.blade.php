@extends('layouts.referral')

@section('title', 'রেফারেল একাউন্ট লগইন')

@section('content')
<div class="max-w-md mx-auto my-6 sm:my-10">
    <div class="glass-card rounded-3xl p-6 sm:p-8 shadow-2xl relative overflow-hidden">
        <!-- Decorative Ambient Glow -->
        <div class="absolute -top-12 -right-12 w-36 h-36 bg-amber-500/10 rounded-full blur-2xl pointer-events-none"></div>
        <div class="absolute -bottom-12 -left-12 w-36 h-36 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>

        <div class="text-center mb-6">
            <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-amber-400/10 border border-amber-400/30 text-amber-400 flex items-center justify-center text-2xl shadow-inner">
                <i class="fa-solid fa-users-rays"></i>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">রেফারেল পার্টনার লগইন</h1>
            <p class="text-xs text-slate-400 mt-1">আপনার রেফারেল ইউজারনেম ও পাসওয়ার্ড দিয়ে প্রবেশ করুন</p>
        </div>

        <form method="POST" action="{{ route('referral.login.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label for="username" class="block text-xs font-bold text-slate-300 mb-1.5">রেফারেল ইউজারনেম (Username)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-xs">
                        <i class="fa-solid fa-user"></i>
                    </span>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus
                        class="w-full pl-10 pr-3.5 py-3 bg-slate-900/90 border border-slate-700/80 rounded-xl text-white text-xs sm:text-sm placeholder-slate-500 focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400 transition"
                        placeholder="আপনার রেফারেল ইউজারনেম">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-bold text-slate-300">পাসওয়ার্ড (Password)</label>
                </div>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-xs">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input type="password" id="password" name="password" required
                        class="w-full pl-10 pr-3.5 py-3 bg-slate-900/90 border border-slate-700/80 rounded-xl text-white text-xs sm:text-sm placeholder-slate-500 focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400 transition"
                        placeholder="আপনার গোপন পাসওয়ার্ড">
                </div>
            </div>

            <div class="flex items-center justify-between text-xs pt-1">
                <label class="flex items-center gap-2 cursor-pointer text-slate-400 hover:text-slate-200">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-amber-500 focus:ring-amber-400">
                    <span>লগইন মনে রাখুন</span>
                </label>
            </div>

            <button type="submit" class="w-full py-3.5 px-4 rounded-xl gold-gradient-bg text-slate-950 font-black text-sm uppercase tracking-wider hover:brightness-110 shadow-lg shadow-amber-500/20 active:scale-[0.99] transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-right-to-bracket"></i>
                <span>ড্যাশবোর্ডে প্রবেশ করুন</span>
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-800 text-center text-xs text-slate-400 space-y-3">
            <div>
                <span>এখনও রেফারেল অ্যাকাউন্ট নেই?</span>
                <a href="{{ route('referral.register') }}" class="text-amber-400 hover:text-amber-300 font-bold ml-1 inline-flex items-center gap-1">
                    <span>নতুন একাউন্ট খুলুন</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            @php
                $referralAppDownloadUrl = \App\Models\Setting::get('referral_app_download_url') ?: route('referral.app.download');
            @endphp
            <div class="web-to-app-hidden">
                <a href="{{ $referralAppDownloadUrl }}" onclick="if(window.recordReferralAppDownload) recordReferralAppDownload()" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 border border-slate-800 hover:border-emerald-500/40 text-xs text-slate-300 hover:text-emerald-400 transition shadow-sm">
                    <i class="fa-brands fa-android text-emerald-400 text-sm"></i>
                    <span>রেফারেল অ্যাপ ডাউনলোড করুন (APK)</span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
