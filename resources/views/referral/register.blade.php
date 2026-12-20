@extends('layouts.referral')

@section('title', 'রেফারেল একাউন্ট তৈরি করুন')

@section('content')
<div class="max-w-md mx-auto my-6 sm:my-10">
    <div class="glass-card rounded-3xl p-6 sm:p-8 shadow-2xl relative overflow-hidden">
        <!-- Ambient Background Glow -->
        <div class="absolute -top-12 -right-12 w-40 h-40 bg-amber-500/10 rounded-full blur-2xl pointer-events-none"></div>

        <div class="text-center mb-6">
            <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-gradient-to-tr from-amber-500/20 to-emerald-500/20 border border-amber-400/30 text-amber-400 flex items-center justify-center text-2xl shadow-inner">
                <i class="fa-solid fa-handshake"></i>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">রেফারেল পার্টনার রেজিস্ট্রেশন</h1>
            <p class="text-xs text-slate-400 mt-1">আপনার নিজস্ব রেফারেল লিংক তৈরি করুন এবং প্লেয়ার বেট থেকে আজীবন কমিশন আয় করুন</p>
        </div>

        <form method="POST" action="{{ route('referral.register.submit') }}" class="space-y-4">
            @csrf

            <!-- Username -->
            <div>
                <label for="username" class="block text-xs font-bold text-slate-300 mb-1.5">
                    রেফারেল ইউজারনেম (Username) <span class="text-rose-400">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-xs">
                        <i class="fa-solid fa-at"></i>
                    </span>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus
                        class="w-full pl-10 pr-3.5 py-3 bg-slate-900/90 border border-slate-700/80 rounded-xl text-white text-xs sm:text-sm placeholder-slate-500 focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400 transition"
                        placeholder="যেমন: jony_partner">
                </div>
                <span class="text-[10px] text-slate-500 mt-1 block">অনন্য ইউজারনেম যা লগইনের জন্য ব্যবহার করবেন</span>
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-bold text-slate-300 mb-1.5">
                    পাসওয়ার্ড (Password) <span class="text-rose-400">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-xs">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input type="password" id="password" name="password" required
                        class="w-full pl-10 pr-3.5 py-3 bg-slate-900/90 border border-slate-700/80 rounded-xl text-white text-xs sm:text-sm placeholder-slate-500 focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400 transition"
                        placeholder="কমপক্ষে ৬ অক্ষর">
                </div>
            </div>

            <!-- Password Confirmation -->
            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-300 mb-1.5">
                    পাসওয়ার্ড নিশ্চিত করুন <span class="text-rose-400">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-xs">
                        <i class="fa-solid fa-shield-check"></i>
                    </span>
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                        class="w-full pl-10 pr-3.5 py-3 bg-slate-900/90 border border-slate-700/80 rounded-xl text-white text-xs sm:text-sm placeholder-slate-500 focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400 transition"
                        placeholder="পুনরায় পাসওয়ার্ড দিন">
                </div>
            </div>

            <button type="submit" class="w-full py-3.5 px-4 mt-3 rounded-xl gold-gradient-bg text-slate-950 font-black text-sm uppercase tracking-wider hover:brightness-110 shadow-lg shadow-amber-500/20 active:scale-[0.99] transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-user-plus"></i>
                <span>রেফারেল একাউন্ট তৈরি করুন</span>
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-800 text-center text-xs text-slate-400 space-y-3">
            <div>
                <span>ইতিমধ্যে রেফারেল একাউন্ট রয়েছে?</span>
                <a href="{{ route('referral.login') }}" class="text-amber-400 hover:text-amber-300 font-bold ml-1 inline-flex items-center gap-1">
                    <span>লগইন করুন</span>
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
