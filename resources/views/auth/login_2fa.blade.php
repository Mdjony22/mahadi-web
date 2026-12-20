@extends('layouts.app')

@section('title', 'Two-Factor Authentication - 2FA Verification')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl">
        <div class="text-center mb-6">
            <div class="w-16 h-16 mx-auto mb-4 bg-emerald-500/10 border border-emerald-500/20 text-emerald-500 rounded-2xl flex items-center justify-center text-2xl">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Two-Factor Authentication</h2>
            <p class="text-xs text-gray-500 mt-1">আপনার Google Authenticator অ্যাপ থেকে ৬ ডিজিটের কোডটি লিখুন</p>
        </div>

        @if(session('error'))
            <div class="mb-4 p-3 bg-red-500/10 border border-red-500/20 text-red-500 text-xs rounded-xl">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('api.player.login.2fa') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="challenge_token" value="{{ $token }}">

            <div>
                <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">
                    Authenticator বা Recovery Code
                </label>
                <input type="text" name="code" required autofocus maxlength="10" placeholder="123456"
                    class="w-full text-center text-2xl tracking-[0.3em] font-mono font-bold bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-emerald-500 text-gray-900 dark:text-white">
                <span class="text-[11px] text-gray-400 mt-1 block text-center">জরুরি ক্ষেত্রে ৮ ডিজিটের ব্যাকআপ রিকভারি কোডও ব্যবহার করা যাবে।</span>
            </div>

            <button type="submit" class="w-full py-3.5 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-sm rounded-xl transition duration-200 shadow-lg shadow-emerald-500/25">
                যাচাই করুন ও প্রবেশ করুন
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="{{ route('home') }}" class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> হোমে ফিরে যান
            </a>
        </div>
    </div>
</div>
@endsection
