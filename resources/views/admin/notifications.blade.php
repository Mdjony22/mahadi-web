@extends('layouts.admin')

@section('title', 'নোটিফিকেশন ও পপআপ ম্যানেজমেন্ট')
@section('page_title', 'Push Notifications & In-App Popups Center')
@section('page_description', 'ফায়ারবেস মোবাইল পুশ নোটিফিকেশন এবং ওয়েবসাইটের ইন-অ্যাপ নোটিশ ও এন্ট্রি পপআপ আলাদাভাবে নিয়ন্ত্রণ করুন।')

@section('content')
@php
    $currentTab = request('tab', 'firebase');
@endphp

<div class="space-y-6" x-data="{ activeTab: '{{ $currentTab }}' }">

    @if(session('success'))
    <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-2xl flex items-center gap-3 shadow-sm">
        <i class="fa-solid fa-circle-check text-xl shrink-0"></i>
        <div class="font-bold text-sm leading-relaxed">{{ session('success') }}</div>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-400 rounded-2xl flex items-center gap-3 shadow-sm">
        <i class="fa-solid fa-circle-exclamation text-xl shrink-0"></i>
        <div class="font-bold text-sm leading-relaxed">{{ session('error') }}</div>
    </div>
    @endif

    <!-- ======================================================== -->
    <!-- 1. TOP SYSTEM SWITCHER TABS (TWO CLEARLY SEPARATED SYSTEMS) -->
    <!-- ======================================================== -->
    <div class="bg-white dark:bg-slate-800 p-2 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
            <!-- TAB 1 BUTTON: FIREBASE WEB PUSH -->
            <button
                type="button"
                @click="activeTab = 'firebase'; const url = new URL(window.location); url.searchParams.set('tab', 'firebase'); window.history.replaceState({}, '', url);"
                :class="activeTab === 'firebase'
                    ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-black shadow-lg shadow-amber-500/20'
                    : 'bg-gray-50 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-700/40 font-bold'"
                class="p-4 rounded-xl transition flex items-center justify-between text-left group"
            >
                <div class="flex items-center gap-3">
                    <div
                        :class="activeTab === 'firebase' ? 'bg-slate-950/20 text-slate-950' : 'bg-amber-500/10 text-amber-500'"
                        class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl shrink-0 transition"
                    >
                        <i class="fa-solid fa-bell"></i>
                    </div>
                    <div>
                        <div class="text-sm font-black flex items-center gap-2">
                            <span>সিস্টেম ১: Firebase Web Push Notification</span>
                            @if($firebaseConfigured)
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500 text-slate-950 font-extrabold uppercase">Active</span>
                            @else
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-rose-500 text-white font-extrabold uppercase">Setup Needed</span>
                            @endif
                        </div>
                        <div class="text-xs opacity-80 mt-0.5">
                            মোবাইলের নোটিফিকেশন বার ও পিসি ব্রাউজারে সরাসরি পুশ সম্প্রচার (FCM HTTP v1)
                        </div>
                    </div>
                </div>
                <div class="text-right shrink-0 hidden sm:block">
                    <div class="text-xs font-mono font-black">{{ $totalSubscribers }} Devices</div>
                    <div class="text-[10px] opacity-75">নিবন্ধিত গ্রাহক</div>
                </div>
            </button>

            <!-- TAB 2 BUTTON: IN-APP NOTICE & ENTRY POPUP -->
            <button
                type="button"
                @click="activeTab = 'inapp'; const url = new URL(window.location); url.searchParams.set('tab', 'inapp'); window.history.replaceState({}, '', url);"
                :class="activeTab === 'inapp'
                    ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-black shadow-lg shadow-blue-500/20'
                    : 'bg-gray-50 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-700/40 font-bold'"
                class="p-4 rounded-xl transition flex items-center justify-between text-left group"
            >
                <div class="flex items-center gap-3">
                    <div
                        :class="activeTab === 'inapp' ? 'bg-white/20 text-white' : 'bg-blue-500/10 text-blue-500'"
                        class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl shrink-0 transition"
                    >
                        <i class="fa-solid fa-window-restore"></i>
                    </div>
                    <div>
                        <div class="text-sm font-black flex items-center gap-2">
                            <span>সিস্টেম ২: In-App Notice & Entry Popup</span>
                            @if(($settings['entry_popup_enabled'] ?? '0') === '1')
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-400 text-slate-950 font-extrabold uppercase">Live</span>
                            @endif
                        </div>
                        <div class="text-xs opacity-80 mt-0.5">
                            ওয়েবসাইটে প্রবেশের ব্যানার পপআপ (Once Per Visit) ও জরুরি স্ক্রিন নোটিশ
                        </div>
                    </div>
                </div>
                <div class="text-right shrink-0 hidden sm:block">
                    <div class="text-xs font-mono font-black">{{ strtoupper($settings['entry_popup_type'] ?? 'IMAGE') }}</div>
                    <div class="text-[10px] opacity-75">পপআপ মোড</div>
                </div>
            </button>
        </div>
    </div>


    <!-- ========================================================================================= -->
    <!-- SYSTEM 1 PANEL: FIREBASE CLOUD MESSAGING (WEB PUSH NOTIFICATION)                          -->
    <!-- ========================================================================================= -->
    <div x-show="activeTab === 'firebase'" class="space-y-6">

        <!-- Status & Credentials Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Firebase Project Status -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 flex items-center gap-1.5">
                        <i class="fa-solid fa-cloud text-amber-500"></i>
                        <span>Firebase Project & Engine</span>
                    </span>
                    <div class="flex items-center gap-2 mt-2">
                        @if($firebaseConfigured)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-500/15 text-emerald-500 border border-emerald-500/30">
                                <i class="fa-solid fa-circle mr-1.5 text-[8px] animate-pulse"></i> 🟢 কানেক্টেড (HTTP v1)
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-rose-500/15 text-rose-500 border border-rose-500/30">
                                <i class="fa-solid fa-triangle-exclamation mr-1.5 text-[8px]"></i> ফাইল মিসিং
                            </span>
                        @endif
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 font-mono mt-1">
                        Project ID: <strong class="text-gray-900 dark:text-white">{{ $firebaseWebConfig['projectId'] ?? 'Not Configured' }}</strong>
                    </div>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-brands fa-google"></i>
                </div>
            </div>

            <!-- VAPID Key & Security -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 flex items-center gap-1.5">
                        <i class="fa-solid fa-key text-blue-500"></i>
                        <span>Web Push Certificate (VAPID)</span>
                    </span>
                    <div class="flex items-center gap-2 mt-2">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-blue-500/15 text-blue-400 border border-blue-500/30">
                            <i class="fa-solid fa-shield-halved mr-1.5 text-[9px]"></i> ভ্যালিড সার্টিফিকেট
                        </span>
                    </div>
                    <div class="text-[11px] text-gray-400 font-mono mt-1 truncate max-w-[200px]" title="{{ $firebaseVapidKey }}">
                        {{ substr($firebaseVapidKey, 0, 16) }}...
                    </div>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-lock"></i>
                </div>
            </div>

            <!-- Registered Subscribers -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 flex items-center gap-1.5">
                        <i class="fa-solid fa-mobile-screen-button text-purple-500"></i>
                        <span>নিবন্ধিত ডিভাইস গ্রাহক সংখ্যা</span>
                    </span>
                    <div class="flex items-center gap-2 mt-2">
                        <span class="text-2xl font-black text-gray-900 dark:text-white font-mono">{{ $totalSubscribers }}</span>
                        <span class="text-xs text-gray-600 dark:text-gray-400 font-medium">টি সক্রিয় ডিভাইস</span>
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 font-medium mt-1 flex flex-wrap items-center gap-1.5">
                        <span>FCM: <strong class="text-emerald-600 dark:text-emerald-400 font-mono">{{ $fcmSubscribers }}</strong></span>
                        <span class="text-slate-400">•</span>
                        <span>Admin: <strong class="text-blue-500 font-mono">{{ $adminSubscribers ?? 0 }}</strong></span>
                        <span class="text-slate-400">•</span>
                        <span>Agent: <strong class="text-emerald-500 font-mono">{{ $agentSubscribers ?? 0 }}</strong></span>
                        <span class="text-slate-400">•</span>
                        <span>Player: <strong class="text-purple-500 font-mono">{{ $playerSubscribers ?? 0 }}</strong></span>
                    </div>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-400 flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-users-viewfinder"></i>
                </div>
            </div>
        </div>

        <!-- Admin Push Notification Master Status Banner -->
        @php
            $isAdminPushActive = \App\Services\FirebaseService::isAdminPushEnabled();
        @endphp
        <div class="p-4 rounded-2xl border flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 {{ $isAdminPushActive ? 'bg-emerald-500/10 border-emerald-500/30' : 'bg-rose-500/10 border-rose-500/30' }}">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-lg shrink-0 {{ $isAdminPushActive ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400' }}">
                    <i class="fa-solid {{ $isAdminPushActive ? 'fa-bell' : 'fa-bell-slash' }}"></i>
                </div>
                <div>
                    <h4 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span>অ্যাডমিন ডিপোজিট ও উইথড্র নোটিফিকেশন:</span>
                        <span class="px-2 py-0.5 rounded text-[11px] font-black {{ $isAdminPushActive ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400' }}">
                            {{ $isAdminPushActive ? 'চালু রয়েছে (ACTIVE)' : 'বন্ধ রয়েছে (DISABLED)' }}
                        </span>
                    </h4>
                    <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5">
                        {{ $isAdminPushActive ? 'নতুন ডিপোজিট ও উইথড্র রিকোয়েস্ট এলে সাথে সাথে অ্যাডমিনের ডিভাইসে পুশ নোটিফিকেশন পৌঁছাবে।' : 'অ্যাডমিনের পুশ নোটিফিকেশন বন্ধ রাখা হয়েছে। তবে ইউজার ও এজেন্টদের পুশ নোটিফিকেশন স্বাভাবিকভাবে কাজ করছে।' }}
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.settings') }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition shrink-0 {{ $isAdminPushActive ? 'bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300' : 'bg-rose-500/20 hover:bg-rose-500/30 text-rose-300' }}">
                কন্ট্রোল পরিবর্তন করুন &rarr;
            </a>
        </div>

        <!-- 1. SEND PUSH BROADCAST FORM -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border border-gray-100 dark:border-slate-700/60 shadow-sm space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700/60 flex-wrap gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg font-bold shadow-sm">
                        <i class="fa-solid fa-paper-plane"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">ফায়ারবেস পুশ নোটিফিকেশন সম্প্রচার করুন (Send Web Push Broadcast)</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">এই নোটিফিকেশনটি ব্যবহারকারী সাইটে না থাকলেও তার মোবাইল ও পিসির নোটিফিকেশন বারে সরাসরি সাউন্ড ও ভাইব্রেশনসহ পৌঁছাবে।</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-xs font-bold rounded-xl flex items-center gap-1.5">
                        <i class="fa-solid fa-bolt text-amber-400"></i>
                        <span>Instant FCM HTTP v1 Delivery</span>
                    </span>
                </div>
            </div>

            <form action="{{ route('admin.notifications.send-firebase-push') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Form Inputs (2 Cols) -->
                    <div class="lg:col-span-2 space-y-4" x-data="{
                        title: '{{ $settings['last_push_title'] ?? 'আজকের মেগা জ্যাকপট লাইভ!' }}',
                        message: '{{ $settings['last_push_message'] ?? 'সম্মানিত প্লেয়ার, আজকের ডিপোজিটে পান ১০০% ক্যাশব্যাক ও ফ্রি স্পিন!' }}',
                        link: '{{ $settings['last_push_link'] ?? '/promotions' }}'
                    }">
                        <!-- Title -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                                পুশ নোটিফিকেশনের শিরোনাম (Push Title) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="push_title"
                                x-model="title"
                                required
                                placeholder="আজকের মেগা জ্যাকপট লাইভ!"
                                class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400"
                            >
                        </div>

                        <!-- Message Body -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                                পুশ নোটিফিকেশনের বার্তা (Push Message) <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                name="push_message"
                                x-model="message"
                                rows="3"
                                required
                                placeholder="সম্মানিত প্লেয়ার, আজকের ডিপোজিটে পান ১০০% ক্যাশব্যাক ও ফ্রি স্পিন! এখনই অংশগ্রহণ করুন।"
                                class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400"
                            ></textarea>
                        </div>

                        <!-- Action Link & Icon -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                                    ক্লিক লিংক / গন্তব্য URL (Destination Link)
                                </label>
                                <input
                                    type="text"
                                    name="push_link"
                                    x-model="link"
                                    placeholder="/promotions অথবা https://..."
                                    class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400"
                                >
                                <span class="text-[11px] text-gray-500 mt-1 block">মোবাইলের নোটিফিকেশনে ট্যাপ করলে প্লেয়ার এই লিংকে পৌঁছে যাবে।</span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                                    নোটিফিকেশন আইকন URL (Notification Icon)
                                </label>
                                <input
                                    type="text"
                                    name="push_icon"
                                    value="{{ $settings['last_push_icon'] ?? '/images/logo.png' }}"
                                    placeholder="/images/logo.png"
                                    class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400"
                                >
                            </div>
                        </div>

                        <!-- Optional Banner Image -->
                        <div class="p-4 bg-gray-50 dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700/70 space-y-3">
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300">
                                বড় ব্যানার ছবি (Large Push Image Banner - Optional)
                            </label>
                            <input
                                type="file"
                                name="push_image_file"
                                accept="image/*"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none"
                            >
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-500 dark:text-slate-400 mb-1">অথবা ইমেজ লিংক (URL):</label>
                                <input
                                    type="text"
                                    name="push_image"
                                    value="{{ $settings['last_push_image'] ?? '' }}"
                                    placeholder="https://... অথবা /uploads/push/banner.jpg"
                                    class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 font-mono"
                                >
                            </div>
                        </div>

                        <!-- Target selection -->
                        <div class="p-4 bg-amber-50/50 dark:bg-slate-900/80 border border-amber-400/30 dark:border-slate-700 rounded-xl" x-data="{ targetType: 'all' }">
                            <label class="block text-xs font-bold text-gray-900 dark:text-slate-200 mb-2.5">
                                প্রেরণের লক্ষ্যমাত্রা (Target Audience):
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition shadow-sm" :class="targetType === 'all' ? 'border-amber-500 ring-2 ring-amber-400/30 bg-amber-50 dark:bg-slate-900' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-gray-300'">
                                    <input type="radio" name="target" value="all" x-model="targetType" class="w-4 h-4 text-amber-500 accent-amber-500 focus:ring-amber-400">
                                    <div class="space-y-1">
                                        <div class="text-xs font-bold text-gray-900 dark:text-slate-100">সকল ডিভাইস (Broadcast to All)</div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold font-mono bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-300 border border-amber-300 dark:border-amber-700">
                                                <i class="fa-solid fa-mobile-screen mr-1 text-amber-600 dark:text-amber-400"></i> {{ $totalSubscribers }} devices
                                            </span>
                                        </div>
                                    </div>
                                </label>

                                <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition shadow-sm" :class="targetType === 'admins' ? 'border-amber-500 ring-2 ring-amber-400/30 bg-amber-50 dark:bg-slate-900' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-gray-300'">
                                    <input type="radio" name="target" value="admins" x-model="targetType" class="w-4 h-4 text-amber-500 accent-amber-500 focus:ring-amber-400">
                                    <div class="space-y-1">
                                        <div class="text-xs font-bold text-gray-900 dark:text-slate-100">শুধু এডমিনবৃন্দ (Admins Only)</div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold font-mono bg-blue-100 text-blue-900 dark:bg-blue-900/40 dark:text-blue-300 border border-blue-300 dark:border-blue-700">
                                                <i class="fa-solid fa-user-shield mr-1 text-blue-600 dark:text-blue-400"></i> {{ $adminSubscribers }} admins
                                            </span>
                                        </div>
                                    </div>
                                </label>

                                <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition shadow-sm" :class="targetType === 'agents' ? 'border-amber-500 ring-2 ring-amber-400/30 bg-amber-50 dark:bg-slate-900' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-gray-300'">
                                    <input type="radio" name="target" value="agents" x-model="targetType" class="w-4 h-4 text-amber-500 accent-amber-500 focus:ring-amber-400">
                                    <div class="space-y-1">
                                        <div class="text-xs font-bold text-gray-900 dark:text-slate-100">শুধু এজেন্টবৃন্দ (Agents Only)</div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold font-mono bg-emerald-100 text-emerald-900 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                <i class="fa-solid fa-user-tie mr-1 text-emerald-600 dark:text-emerald-400"></i> {{ $agentSubscribers }} agents
                                            </span>
                                        </div>
                                    </div>
                                </label>

                                <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition shadow-sm" :class="targetType === 'players' ? 'border-amber-500 ring-2 ring-amber-400/30 bg-amber-50 dark:bg-slate-900' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-gray-300'">
                                    <input type="radio" name="target" value="players" x-model="targetType" class="w-4 h-4 text-amber-500 accent-amber-500 focus:ring-amber-400">
                                    <div class="space-y-1">
                                        <div class="text-xs font-bold text-gray-900 dark:text-slate-100">শুধু প্লেয়ারবৃন্দ (Players Only)</div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold font-mono bg-purple-100 text-purple-900 dark:bg-purple-900/40 dark:text-purple-300 border border-purple-300 dark:border-purple-700">
                                                <i class="fa-solid fa-gamepad mr-1 text-purple-600 dark:text-purple-400"></i> {{ $playerSubscribers }} players
                                            </span>
                                        </div>
                                    </div>
                                </label>

                                <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition shadow-sm" :class="targetType === 'test_token' ? 'border-amber-500 ring-2 ring-amber-400/30 bg-amber-50 dark:bg-slate-900' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-gray-300'">
                                    <input type="radio" name="target" value="test_token" x-model="targetType" class="w-4 h-4 text-amber-500 accent-amber-500 focus:ring-amber-400">
                                    <div class="space-y-1">
                                        <div class="text-xs font-bold text-gray-900 dark:text-slate-100">নির্দিষ্ট টোকেনে টেস্ট (Single Test)</div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200 border border-slate-300 dark:border-slate-700">
                                                <i class="fa-solid fa-flask mr-1 text-amber-600 dark:text-amber-400"></i> টেস্ট টোকেন
                                            </span>
                                        </div>
                                    </div>
                                </label>
                            </div>

                            <div x-show="targetType === 'test_token'" class="mt-3">
                                <input
                                    type="text"
                                    name="test_token"
                                    placeholder="FCM Registration Token পেস্ট করুন..."
                                    class="w-full bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-xs font-semibold text-gray-900 dark:text-white rounded-xl p-3 font-mono shadow-sm focus:outline-none focus:ring-2 focus:ring-amber-400"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Live Mobile Status Bar Push Preview (1 Col) -->
                    <div class="lg:col-span-1">
                        <span class="text-xs font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider block mb-2">
                            <i class="fa-solid fa-mobile-screen mr-1 text-amber-500"></i> মোবাইলের নোটিফিকেশন বার প্রিভিউ
                        </span>
                        <div class="bg-[#0b101b] border border-amber-400/30 rounded-2xl p-4 shadow-xl text-white">
                            <div class="flex items-center justify-between text-[10px] text-slate-400 pb-2 border-b border-slate-800 font-mono">
                                <span>12:45 PM</span>
                                <div class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-wifi text-[10px]"></i>
                                    <i class="fa-solid fa-battery-full text-[10px]"></i>
                                </div>
                            </div>

                            <!-- Mobile Notification Card -->
                            <div class="mt-3 bg-slate-900/95 border border-slate-700/80 rounded-xl p-3 shadow-lg flex items-start gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-amber-500 to-amber-300 text-slate-950 flex items-center justify-center font-black text-xs shrink-0 shadow">
                                    <i class="fa-solid fa-bell"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-black text-amber-400 uppercase tracking-wider">{{ strtoupper(\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }} APP</span>
                                        <span class="text-[9px] text-slate-400">এখনই</span>
                                    </div>
                                    <div class="text-xs font-bold text-white truncate mt-0.5">
                                        {{ $settings['last_push_title'] ?? 'আজকের মেগা জ্যাকপট লাইভ!' }}
                                    </div>
                                    <div class="text-[11px] text-slate-300 line-clamp-2 mt-0.5 leading-tight">
                                        {{ $settings['last_push_message'] ?? 'সম্মানিত প্লেয়ার, আজকের ডিপোজিটে পান ১০০% ক্যাশব্যাক ও ফ্রি স্পিন!' }}
                                    </div>
                                </div>
                            </div>

                            @if(!empty($settings['last_push_image']))
                            <div class="mt-2 rounded-lg overflow-hidden border border-slate-700">
                                <img src="{{ asset($settings['last_push_image']) }}" alt="Banner" class="w-full h-24 object-cover">
                            </div>
                            @endif

                            <div class="text-[10px] text-center text-slate-500 mt-3 font-medium">
                                👆 ব্যবহারকারী মোবাইলের লক স্ক্রিন বা অন্য অ্যাপে থাকলেও নোটিফিকেশন রিসিভ করবে।
                            </div>
                        </div>

                        <!-- Last Broadcast Info -->
                        @if(!empty($settings['last_push_sent_at']))
                        <div class="mt-4 p-3 bg-slate-900/60 border border-slate-800 rounded-xl text-xs space-y-1">
                            <div class="text-[11px] text-gray-400 font-bold flex items-center gap-1.5">
                                <i class="fa-solid fa-clock-rotate-left text-amber-400"></i>
                                <span>সর্বশেষ পুশ সম্প্রচার:</span>
                            </div>
                            <div class="text-white font-mono text-[11px]">
                                {{ date('d M Y, h:i:s A', (int)$settings['last_push_sent_at']) }}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                    <button
                        type="submit"
                        class="px-8 py-3.5 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 font-black text-sm rounded-xl shadow-lg transition flex items-center gap-2"
                    >
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>🚀 ফায়ারবেস পুশ নোটিফিকেশন পাঠান (Send FCM Push Now)</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 2. FIREBASE CREDENTIALS & VAPID SETTINGS (COLLAPSIBLE / ADVANCED) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border border-gray-100 dark:border-slate-700/60 shadow-sm space-y-6" x-data="{ openConfig: false }">
            <div class="flex items-center justify-between cursor-pointer" @click="openConfig = !openConfig">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-lg font-bold shadow-sm">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">ফায়ারবেস সেটআপ ও সার্টিফিকেট কনফিগারেশন (Firebase Credentials & Keys)</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">প্রজেক্ট আইডি, VAPID Key এবং Service Account JSON ফাইল ম্যানেজ করুন।</p>
                    </div>
                </div>
                <button type="button" class="px-3.5 py-1.5 bg-gray-100 dark:bg-slate-700 rounded-xl text-xs font-bold text-gray-700 dark:text-slate-200 flex items-center gap-1.5">
                    <span x-text="openConfig ? 'লুকান' : 'দেখুন / এডিট'"></span>
                    <i :class="openConfig ? 'fa-chevron-up' : 'fa-chevron-down'" class="fa-solid text-[10px]"></i>
                </button>
            </div>

            <div x-show="openConfig" x-collapse class="space-y-6 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                <form action="{{ route('admin.notifications.save-firebase-config') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <!-- Activation Switch -->
                    <div class="p-4 bg-emerald-500/5 border border-emerald-500/20 rounded-xl flex items-center justify-between">
                        <div>
                            <label class="flex items-center gap-3 text-xs font-bold text-gray-900 dark:text-white cursor-pointer">
                                <input type="checkbox" name="firebase_push_enabled" value="1" {{ ($settings['firebase_push_enabled'] ?? '1') === '1' ? 'checked' : '' }} class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-400">
                                <span class="text-emerald-500 font-extrabold text-sm">Firebase Web Push সিস্টেম সক্রিয় রাখুন</span>
                            </label>
                            <p class="text-[11px] text-gray-400 mt-1 ml-7">
                                নিষ্ক্রিয় করলে নতুন ডিভাইস সাবস্ক্রিপশন ও পুশ ব্রডকাস্ট সাময়িকভাবে স্থগিত থাকবে।
                            </p>
                        </div>
                    </div>

                    <!-- Web Push Certificate (VAPID Key) -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                            Web Push Certificate (VAPID Public Key) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="firebase_vapid_key"
                            value="{{ $firebaseVapidKey }}"
                            required
                            class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400"
                        >
                        <span class="text-[11px] text-gray-500 mt-1 block">ক্লায়েন্ট ব্রাউজারে পুশ সাবস্ক্রিপশন জেনারেট করতে এই VAPID Key ব্যবহৃত হয়।</span>
                    </div>

                    <!-- Service Account Details & File Upload -->
                    <div class="p-4 bg-gray-50 dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700/70 space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300">
                                Firebase Service Account JSON (Private Key Credentials)
                            </label>
                            @if($firebaseConfigured && $firebaseDetails)
                                <span class="text-[10px] text-emerald-400 font-bold flex items-center gap-1">
                                    <i class="fa-solid fa-circle-check"></i> ফাইলটি নিরাপদে সংরক্ষিত আছে
                                </span>
                            @endif
                        </div>

                        @if($firebaseDetails)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 bg-white dark:bg-slate-800 rounded-xl text-xs font-mono border border-slate-700">
                            <div>
                                <span class="text-gray-400 text-[10px] block">Project:</span>
                                <strong class="text-amber-400">{{ $firebaseDetails['project_id'] }}</strong>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-gray-500 dark:text-gray-400 text-[10px] block">Client Email:</span>
                                <span class="text-gray-900 dark:text-white text-[11px] truncate block">{{ $firebaseDetails['client_email'] }}</span>
                            </div>
                        </div>
                        @endif

                        <div>
                            <label class="block text-[11px] font-semibold text-gray-500 dark:text-slate-400 mb-1">নতুন Service Account JSON ফাইল আপলোড করুন (ঐচ্ছিক):</label>
                            <input
                                type="file"
                                name="service_account_file"
                                accept=".json"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none"
                            >
                        </div>
                    </div>

                    <!-- Client Web Config JSON -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                            Firebase Web JS SDK Configuration (JSON)
                        </label>
                        <textarea
                            name="firebase_web_config_json"
                            rows="7"
                            class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400"
                        >{{ json_encode($firebaseWebConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea>
                    </div>

                    <div class="flex items-center justify-end">
                        <button
                            type="submit"
                            class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-1.5"
                        >
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>কনফিগারেশন সেভ করুন (Save Firebase Config)</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 3. RECENT SUBSCRIBED DEVICES TABLE -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border border-gray-100 dark:border-slate-700/60 shadow-sm space-y-4">
            <div class="flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">নিবন্ধিত গ্রাহক ডিভাইস তালিকা (Subscribed Devices)</h3>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-700 text-amber-400 font-mono font-bold">{{ $totalSubscribers }} Total</span>
                </div>
                <form action="{{ route('admin.notifications.clear-dead-subscribers') }}" method="POST" onsubmit="return confirm('আপনি কি নিশ্চিত যে অবৈধ বা মেয়াদোত্তীর্ণ ডিভাইস রেকর্ডগুলো মুছে ফেলতে চান?');">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                        <i class="fa-solid fa-broom"></i>
                        <span>ক্লিন ইনভ্যালিড টোকেন (Clean Dead Tokens)</span>
                    </button>
                </form>
            </div>

            @if($recentSubscribers->isEmpty())
                <div class="p-8 text-center text-gray-400 text-xs font-medium bg-gray-50 dark:bg-slate-900/50 rounded-xl border border-dashed border-gray-200 dark:border-slate-700">
                    <i class="fa-solid fa-mobile-screen-button text-3xl mb-2 text-gray-500"></i>
                    <div>এখনও কোনো ডিভাইস পুশ নোটিফিকেশনে নিবন্ধিত হয়নি।</div>
                    <div class="text-[11px] text-gray-500 mt-1">প্লেয়ার বা ভিজিটররা সাইটে প্রবেশ করে 'Allow Notification' দিলেই ডিভাইস এখানে স্বয়ংক্রিয়ভাবে তালিকাভুক্ত হবে।</div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-slate-700 text-gray-400 font-bold">
                                <th class="pb-3 px-2">ডিভাইস / ব্রাউজার</th>
                                <th class="pb-3 px-2">প্লেয়ার একাউন্ট</th>
                                <th class="pb-3 px-2">টোকেন টাইপ</th>
                                <th class="pb-3 px-2">নিবন্ধন তারিখ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-slate-700/50">
                            @foreach($recentSubscribers as $sub)
                            <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/20">
                                <td class="py-3 px-2">
                                    <div class="font-bold text-gray-900 dark:text-white truncate max-w-[280px]" title="{{ $sub->user_agent }}">
                                        @if(str_contains(strtolower($sub->user_agent ?? ''), 'android'))
                                            <i class="fa-brands fa-android text-emerald-400 mr-1.5"></i> Android
                                        @elseif(str_contains(strtolower($sub->user_agent ?? ''), 'iphone') || str_contains(strtolower($sub->user_agent ?? ''), 'ipad'))
                                            <i class="fa-brands fa-apple text-slate-300 mr-1.5"></i> iOS
                                        @elseif(str_contains(strtolower($sub->user_agent ?? ''), 'windows'))
                                            <i class="fa-brands fa-windows text-blue-400 mr-1.5"></i> Windows
                                        @else
                                            <i class="fa-solid fa-globe text-gray-400 mr-1.5"></i> Web Browser
                                        @endif
                                    </div>
                                    <div class="text-[10px] text-gray-500 truncate max-w-[280px]">{{ $sub->user_agent }}</div>
                                </td>
                                <td class="py-3 px-2">
                                    @if($sub->user_type === 'admin' || $sub->admin)
                                        <div class="font-bold text-blue-400 flex items-center gap-1">
                                            <i class="fa-solid fa-user-shield text-[10px]"></i>
                                            <span>{{ $sub->admin->username ?? $sub->admin->name ?? 'Admin' }}</span>
                                        </div>
                                        <span class="text-[9px] bg-blue-500/10 text-blue-300 font-bold px-1.5 py-0.5 rounded border border-blue-500/20">ADMIN DEVICE</span>
                                    @elseif($sub->user_type === 'agent' || $sub->agent)
                                        <div class="font-bold text-emerald-400 flex items-center gap-1">
                                            <i class="fa-solid fa-user-tie text-[10px]"></i>
                                            <span>{{ $sub->agent->username ?? $sub->agent->name ?? 'Agent' }}</span>
                                        </div>
                                        <span class="text-[9px] bg-emerald-500/10 text-emerald-300 font-bold px-1.5 py-0.5 rounded border border-emerald-500/20">AGENT DEVICE</span>
                                    @elseif($sub->player)
                                        <div class="font-bold text-amber-400">{{ $sub->player->username ?? $sub->player->name }}</div>
                                        <div class="text-[10px] text-gray-400 font-mono">ID: {{ $sub->player->player_id ?? $sub->player->id }}</div>
                                    @else
                                        <span class="text-[11px] text-slate-500 italic">Guest / Visitor</span>
                                    @endif
                                </td>
                                <td class="py-3 px-2">
                                    @if(!empty($sub->fcm_token))
                                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-mono text-[10px] font-bold border border-emerald-500/20">
                                            FCM Token
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-blue-500/10 text-blue-400 font-mono text-[10px] font-bold border border-blue-500/20">
                                            WebPush
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-2 text-gray-400 font-mono text-[11px]">
                                    {{ $sub->created_at ? $sub->created_at->diffForHumans() : '-' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>


    <!-- ========================================================================================= -->
    <!-- SYSTEM 2 PANEL: WEBSITE IN-APP NOTICE & ENTRY POPUP                                       -->
    <!-- ========================================================================================= -->
    <div x-show="activeTab === 'inapp'" class="space-y-6">

        <form action="{{ route('admin.notifications.update-inapp-popup') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="inapp_popup_form_submitted" value="1">

            <!-- 1. USER PANEL ENTRY POPUP (ONCE PER VISIT) -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border border-gray-100 dark:border-slate-700/60 shadow-sm space-y-6">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700/60 flex-wrap gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-lg font-bold shadow-sm">
                            <i class="fa-solid fa-window-restore"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">১. User Panel Entry Popup System (ওয়েবসাইটে প্রবেশের ব্যানার পপআপ)</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">প্লেয়ার যখন ওয়েবসাইটে প্রবেশ করবে তখন ছবি ব্যানার বা নোটিশ স্ক্রিনে ভেসে উঠবে।</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="px-3 py-1 bg-blue-500/10 text-blue-400 border border-blue-500/20 text-xs font-bold rounded-xl flex items-center gap-1.5">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                            <span>Once Per Visit (সেশনে ১ বার)</span>
                        </span>
                    </div>
                </div>

                <!-- Activation Switch -->
                <div class="p-4 bg-blue-500/5 border border-blue-500/20 rounded-xl">
                    <label class="flex items-center gap-3 text-xs font-bold text-gray-900 dark:text-white cursor-pointer">
                        <input type="checkbox" name="entry_popup_enabled" value="1" {{ ($settings['entry_popup_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="w-4 h-4 rounded text-blue-500 focus:ring-blue-400">
                        <span class="text-blue-500 font-extrabold text-sm">ওয়েবসাইটে প্রবেশকালীন এন্ট্রি পপআপ সক্রিয় করুন (Enable Entry Popup)</span>
                    </label>
                    <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-1 ml-7">
                        <strong>Once Per Visit:</strong> প্লেয়ার প্রতিবার সাইটে ঢুকলে এটি একবার দেখতে পাবে।同一个 ব্রাউজিং সেশনে বারবার পেজ পরিবর্তন বা রিফ্রেশ করলে এটি বারবার আসবে না।
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Popup Configuration (2 Cols) -->
                    <div class="lg:col-span-2 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                                    পপআপ কন্টেন্ট টাইপ (Popup Content Type)
                                </label>
                                <select name="entry_popup_type" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-blue-400">
                                    <option value="image" {{ ($settings['entry_popup_type'] ?? 'image') === 'image' ? 'selected' : '' }}>🖼️ শুধুমাত্র ব্যানার ইমেজ (Image Only - কোনো বাড়তি বাটন নেই)</option>
                                    <option value="text" {{ ($settings['entry_popup_type'] ?? '') === 'text' ? 'selected' : '' }}>📝 শুধুমাত্র টেক্সট নোটিশ (Text Only)</option>
                                    <option value="both" {{ ($settings['entry_popup_type'] ?? '') === 'both' ? 'selected' : '' }}>✨ ইমেজ ও টেক্সট উভয়ই (Image & Text)</option>
                                </select>
                                <span class="text-[11px] text-amber-500 mt-1 block">📌 ইমেজ সিলেক্ট থাকলে ইমেজের উপর ক্লিক করলেই নির্ধারিত লিংকে চলে যাবে, কোনো বাড়তি বাটন দেখানো হবে না।</span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                                    ইমেজে ক্লিকের লিংক (Click Destination URL)
                                </label>
                                <input
                                    type="text"
                                    name="entry_popup_link"
                                    value="{{ $settings['entry_popup_link'] ?? '' }}"
                                    placeholder="/promotions অথবা https://..."
                                    class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-blue-400"
                                >
                                <span class="text-[11px] text-gray-500 mt-1 block">প্লেয়ার ছবির উপরে ক্লিক করলেই সরাসরি এই পেইজ বা অফারে চলে যাবে।</span>
                            </div>
                        </div>

                        <!-- Image Upload or Path -->
                        <div class="p-4 bg-gray-50 dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700/70 space-y-3">
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300">
                                ব্যানার ইমেজ আপলোড করুন (Upload Banner Image)
                            </label>
                            <input type="file" name="entry_popup_image_file" accept="image/*" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none">

                            <div>
                                <label class="block text-[11px] font-semibold text-gray-500 dark:text-slate-400 mb-1">অথবা সরাসরি ইমেজ লিংক (Image Path / URL):</label>
                                <input type="text" name="entry_popup_image" value="{{ $settings['entry_popup_image'] ?? '' }}" placeholder="/uploads/popups/banner.jpg" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 font-mono">
                            </div>

                            @if(!empty($settings['entry_popup_image']))
                            <div class="pt-2 flex items-center gap-3">
                                <img src="{{ asset($settings['entry_popup_image']) }}" alt="Popup Banner" class="h-16 w-32 object-cover rounded-lg border border-slate-700 shadow">
                                <div class="text-[11px] text-emerald-500 font-medium">
                                    <i class="fa-solid fa-circle-check mr-1"></i> বর্তমান ইমেজ আপলোড করা আছে
                                </div>
                            </div>
                            @endif
                        </div>

                        <!-- Text Fields (Title & Message) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                                    পপআপ শিরোনাম (Popup Title - টেক্সটের জন্য)
                                </label>
                                <input type="text" name="entry_popup_title" value="{{ $settings['entry_popup_title'] ?? 'বিশেষ বিজ্ঞপ্তি / Special Offer' }}" placeholder="বিশেষ অফার / ধামাকা বোনাস" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-blue-400">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                                    পপআপ বিস্তারিত বার্তা (Popup Message - টেক্সটের জন্য)
                                </label>
                                <textarea name="entry_popup_message" rows="3" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-blue-400" placeholder="আজকের ডিপোজিটে পান ১০০% ওয়েলকাম বোনাস এবং আনলিমিটেড ফ্রি স্পিন!">{{ $settings['entry_popup_message'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Live Preview of Entry Popup in Frontend -->
                    <div class="lg:col-span-1">
                        <span class="text-xs font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider block mb-2">
                            <i class="fa-solid fa-desktop mr-1 text-blue-500"></i> প্লেয়ার স্ক্রিন পপআপ প্রিভিউ
                        </span>
                        <div class="bg-[#0b101b] border border-blue-500/30 rounded-2xl p-4 shadow-xl text-white relative">
                            <div class="text-[10px] text-slate-400 pb-2 border-b border-slate-800 flex items-center justify-between">
                                <span>User Dashboard Simulation</span>
                                <span class="text-emerald-400 text-[9px] font-bold">LIVE PREVIEW</span>
                            </div>

                            <!-- Popup Card Simulation -->
                            <div class="mt-4 bg-[#111827] border border-slate-700 rounded-xl overflow-hidden shadow-2xl relative">
                                <div class="absolute top-2 right-2 z-10 w-6 h-6 rounded-full bg-black/70 text-white flex items-center justify-center text-xs font-bold cursor-pointer hover:bg-black">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                </div>

                                @if(!empty($settings['entry_popup_image']))
                                    <img src="{{ asset($settings['entry_popup_image']) }}" alt="Preview" class="w-full h-36 object-cover cursor-pointer">
                                @else
                                    <div class="w-full h-28 bg-gradient-to-br from-blue-900/60 to-slate-900 flex flex-col items-center justify-center text-slate-400 text-xs gap-1">
                                        <i class="fa-solid fa-image text-2xl text-blue-400"></i>
                                        <span>ব্যানার ইমেজ সেট করা হয়নি</span>
                                    </div>
                                @endif

                                <div class="p-3">
                                    <div class="text-xs font-bold text-amber-400">
                                        {{ $settings['entry_popup_title'] ?? 'বিশেষ বিজ্ঞপ্তি' }}
                                    </div>
                                    <div class="text-[11px] text-slate-300 mt-1 line-clamp-2">
                                        {{ $settings['entry_popup_message'] ?? 'আজকের বিশেষ ডিপোজিট বোনাস উপভোগ করুন!' }}
                                    </div>
                                </div>
                            </div>

                            <div class="text-[10px] text-slate-400 text-center mt-3 font-medium">
                                📌 ইমেজে ক্লিক করলে লিংকে রিডাইরেক্ট হবে, কোনো বাড়তি বাটন নেই।
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. IN-APP PAUSE / MAINTENANCE NOTICE -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border border-gray-100 dark:border-slate-700/60 shadow-sm space-y-6">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700/60 flex-wrap gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg font-bold shadow-sm">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">২. In-App Maintenance & Pause Notice (ইন-অ্যাপ ব্রডকাস্ট নোটিশ)</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">জরুরি মেইনটেন্যান্স, ব্যাংকিং সার্ভার ড্রপডাউন বা বিশেষ নোটিশ সরাসরি ওয়েবসাইটের ভেতরে ডিসপ্লে করুন।</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <label class="text-xs font-bold text-gray-700 dark:text-slate-300">স্ট্যাটাস:</label>
                        <select name="pause_notification_status" class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-2.5 focus:outline-none focus:ring-2 focus:ring-amber-400">
                            <option value="active" {{ ($settings['pause_notification_status'] ?? 'active') === 'active' ? 'selected' : '' }}>🟢 সক্রিয় (Active)</option>
                            <option value="paused" {{ ($settings['pause_notification_status'] ?? '') === 'paused' ? 'selected' : '' }}>🟡 সাময়িক স্থগিত (Paused)</option>
                            <option value="disabled" {{ ($settings['pause_notification_status'] ?? '') === 'disabled' ? 'selected' : '' }}>🔴 বন্ধ (Disabled)</option>
                        </select>
                    </div>
                </div>

                <!-- Activation Switch -->
                <div class="p-4 bg-amber-500/5 border border-amber-500/20 rounded-xl">
                    <label class="flex items-center gap-3 text-xs font-bold text-gray-900 dark:text-white cursor-pointer">
                        <input type="checkbox" name="pause_notification_enabled" value="1" {{ ($settings['pause_notification_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="w-4 h-4 rounded text-amber-500 focus:ring-amber-400">
                        <span class="text-amber-500 font-extrabold text-sm">ইন-অ্যাপ নোটিশ ব্যানার সক্রিয় করুন (Enable In-App Notice)</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                            নোটিশ শিরোনাম (Notice Title)
                        </label>
                        <input type="text" name="pause_notification_title" value="{{ $settings['pause_notification_title'] ?? 'জরুরি নোটিশ / Important Notice' }}" placeholder="জরুরি নোটিশ" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                            বাটন টেক্সট (Button Text)
                        </label>
                        <input type="text" name="pause_notification_button_text" value="{{ $settings['pause_notification_button_text'] ?? 'ঠিক আছে' }}" placeholder="ঠিক আছে" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                            নোটিশ বার্তা (Notice Message)
                        </label>
                        <textarea name="pause_notification_message" rows="3" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400" placeholder="সম্মানিত ব্যবহারকারী, সিস্টেম আপগ্রেডের কারণে সাময়িকভাবে ডিপোজিট প্রসেসিং বিলম্বিত হতে পারে।">{{ $settings['pause_notification_message'] ?? '' }}</textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                            অ্যাকশন লিংক (Action Link - Optional)
                        </label>
                        <input type="text" name="pause_notification_link" value="{{ $settings['pause_notification_link'] ?? '' }}" placeholder="https://... অথবা /promotions" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>
                </div>
            </div>

            <!-- Save In-App Popup Settings Button -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                <button
                    type="submit"
                    class="px-8 py-3.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-sm rounded-xl shadow-lg transition flex items-center gap-2"
                >
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>💾 ইন-অ্যাপ নোটিশ ও পপআপ সেভ করুন (Save In-App Notice & Popup)</span>
                </button>
            </div>
        </form>

    </div>

</div>
@endsection
