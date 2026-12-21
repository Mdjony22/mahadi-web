<!DOCTYPE html>
<html lang="bn" x-data="{ mobileMenu: false }" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'রেফারেল পার্টনার পোর্টাল') - {{ (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'Hind Siliguri', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            gold: '#ffd700',
                            goldLight: '#ffe57f',
                            goldDark: '#b29600',
                            neonGreen: '#00e676',
                            cyan: '#00ffcc',
                            darkBg: '#070b18',
                            surface: '#0f172a',
                            surfaceCard: '#131d36',
                            border: '#1e293b',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        [x-cloak] { display: none !important; }
        body {
            background-color: #070b18;
            color: #f8fafc;
            font-family: 'Outfit', 'Hind Siliguri', sans-serif;
            -webkit-tap-highlight-color: transparent;
        }
        .gold-gradient-text {
            background: linear-gradient(135deg, #ffd700 0%, #ff8008 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .gold-gradient-bg {
            background: linear-gradient(135deg, #ffd700 0%, #ff8008 100%);
        }
        .emerald-gradient-bg {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .glass-card {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(51, 65, 85, 0.45);
        }
        .glass-card-hover:hover {
            border-color: rgba(255, 215, 0, 0.4);
            box-shadow: 0 10px 25px -5px rgba(255, 215, 0, 0.1);
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
            height: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }
        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .animate-modal-pop {
            animation: fadeInScale 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col justify-between selection:bg-amber-400 selection:text-slate-950 pb-20 md:pb-0">

    @php
        $referralAppDownloadUrl = \App\Models\Setting::get('referral_app_download_url');
        if (empty($referralAppDownloadUrl) || $referralAppDownloadUrl === '#') {
            $referralAppDownloadUrl = route('referral.app.download');
        }

        // Server-side Web-to-App / WebView detection
        $isWebToApp = false;
        $ua = request()->userAgent() ?? '';
        $xReq = request()->header('X-Requested-With') ?? '';
        if (
            request()->query('app') === '1' ||
            request()->query('is_app') === '1' ||
            request()->query('source') === 'app' ||
            request()->query('mode') === 'app' ||
            request()->header('X-App-Platform') ||
            session('is_web_to_app', false) ||
            (!empty($xReq) && !str_contains(strtolower($xReq), 'browser')) ||
            preg_match('/(wv|WebView|Version\/[\d.]+\s+Chrome\/[\d.]+\s+Mobile|MobileApp|CustomApp|ReactNativeWebView)/i', $ua)
        ) {
            $isWebToApp = true;
        }
    @endphp

    @if(!$isWebToApp)
    <!-- Top Referral App Download Banner (Browser Only) -->
    <div id="app_ref_top_banner"
         x-data="{ showAppBanner: sessionStorage.getItem('app_ref_top_banner_closed') !== 'true' }"
         x-show="showAppBanner"
         x-cloak
         class="web-to-app-hidden bg-[#e60073] text-white flex items-center justify-between px-3 sm:px-6 py-2 text-xs sm:text-sm relative z-50 shadow-md">
        <div class="flex items-center gap-2 sm:gap-3">
            <button type="button"
                    @click="showAppBanner = false; sessionStorage.setItem('app_ref_top_banner_closed', 'true');"
                    class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center text-xs transition"
                    title="বন্ধ করুন"
                    aria-label="Close banner">
                <i class="fa-solid fa-xmark text-[11px]"></i>
            </button>
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-white flex items-center justify-center p-1 shadow-sm shrink-0">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="#e60073">
                    <path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z" />
                </svg>
            </div>
            <span class="font-bold text-xs sm:text-sm tracking-tight">রেফারেল পার্টনার অ্যান্ড্রয়েড অ্যাপ ডাউনলোড করুন!</span>
        </div>
        <a href="{{ $referralAppDownloadUrl }}"
           onclick="if(window.recordReferralAppDownload) recordReferralAppDownload()"
           target="_blank"
           rel="noopener noreferrer"
           class="bg-[#ffd700] hover:bg-amber-300 text-slate-950 px-3 sm:px-4 py-1.5 rounded font-black text-[11px] sm:text-xs uppercase tracking-wider hover:scale-105 active:scale-95 transition shadow-sm shrink-0 flex items-center gap-1.5">
            <i class="fa-solid fa-download text-[11px]"></i>
            <span>INSTALL APP</span>
        </a>
    </div>
    @endif

    <!-- Top App Bar / Navigation Header -->
    <header class="sticky top-0 z-40 glass-card border-b border-slate-800/80 bg-slate-950/90">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <!-- Brand & Portal Name -->
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="flex items-center gap-2 group" title="Return to Main Lobby">
                    <img src="{{ \App\Models\Setting::get('site_logo') ?: '/images/logo.png' }}" alt="Logo" class="h-8 sm:h-9 object-contain" onerror="this.onerror=null;this.src='/images/logo.png';">
                </a>
                <span class="hidden sm:inline-block text-slate-600">|</span>
                <a href="{{ route('referral.dashboard') }}" class="flex items-center gap-1.5">
                    <span class="text-xs sm:text-sm font-black uppercase tracking-wider text-amber-400 flex items-center gap-1.5">
                        <i class="fa-solid fa-gem text-amber-400"></i>
                        <span>Referral Hub</span>
                    </span>
                    <span class="text-[10px] bg-amber-400/10 text-amber-300 font-bold px-1.5 py-0.5 rounded border border-amber-400/20">PARTNER</span>
                </a>
            </div>

            <!-- Header Right Menu -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- App Download Nav Button (Browser Only) -->
                <a href="{{ $referralAppDownloadUrl }}"
                   onclick="if(window.recordReferralAppDownload) recordReferralAppDownload()"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="web-to-app-hidden flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 hover:border-emerald-500/50 text-slate-300 hover:text-white transition group shadow-sm"
                   title="রেফারেল কাস্টম অ্যাপ ডাউনলোড করুন">
                    <div class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs font-bold group-hover:scale-110 transition">
                        <i class="fa-brands fa-android text-sm"></i>
                    </div>
                    <span class="text-xs font-bold hidden sm:inline text-emerald-400">অ্যাপ ডাউনলোড</span>
                </a>

                @if(Auth::guard('referral')->check())
                    @php
                        $authRef = Auth::guard('referral')->user();
                    @endphp
                    <!-- Available Balance Chip -->
                    <a href="{{ route('referral.transfer') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 hover:border-amber-400/50 transition">
                        <div class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs font-bold">
                            ৳
                        </div>
                        <div class="text-left">
                            <div class="text-[9px] uppercase font-bold text-slate-400 leading-none">Available</div>
                            <div class="text-xs sm:text-sm font-black text-emerald-400 font-mono leading-tight">৳ {{ number_format($authRef->balance, 2) }}</div>
                        </div>
                    </a>

                    <!-- User Pill (Desktop) -->
                    <div class="hidden md:flex items-center gap-2.5 pl-2 border-l border-slate-800">
                        <div class="w-8 h-8 rounded-xl bg-amber-400/10 text-amber-400 font-bold flex items-center justify-center text-xs border border-amber-400/20">
                            <i class="fa-solid fa-user-astronaut"></i>
                        </div>
                        <div class="text-left text-xs">
                            <div class="font-bold text-white">{{ $authRef->username }}</div>
                            <div class="text-[10px] text-amber-400/80 font-mono">Code: {{ $authRef->referral_code }}</div>
                        </div>
                    </div>

                    <!-- Logout Button -->
                    <form method="POST" action="{{ route('referral.logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="p-2 sm:px-3 sm:py-1.5 rounded-xl bg-slate-900 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 border border-slate-800 hover:border-rose-500/30 text-xs font-bold transition flex items-center gap-1.5" title="লগআউট">
                            <i class="fa-solid fa-right-from-bracket"></i>
                            <span class="hidden sm:inline">লগআউট</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('referral.login') }}" class="text-xs font-bold px-3 py-1.5 text-slate-300 hover:text-white">লগইন</a>
                    <a href="{{ route('referral.register') }}" class="text-xs font-bold px-3.5 py-1.5 rounded-xl gold-gradient-bg text-slate-950 hover:brightness-110 shadow-sm transition">রেজিস্টার</a>
                @endif
            </div>
        </div>
    </header>

    <!-- Main Viewport Content -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-6">
        <!-- Flash Alert Messages -->
        @if(session('success'))
            <div class="mb-4 p-3.5 sm:p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-lg">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-400 text-base"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-emerald-200 text-base font-bold">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 p-3.5 sm:p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-lg">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-circle-exclamation text-rose-400 text-base"></i>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 hover:text-rose-200 text-base font-bold">&times;</button>
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="mb-4 p-3.5 sm:p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs sm:text-sm font-semibold">
                <div class="font-bold flex items-center gap-2 mb-1">
                    <i class="fa-solid fa-triangle-exclamation text-rose-400"></i>
                    <span>অনুগ্রহ করে নিচের ত্রুটিগুলো সংশোধন করুন:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-rose-200/90 text-xs pl-2">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Desktop Minimal Footer -->
    <footer class="hidden md:block py-6 border-t border-slate-900 bg-slate-950 text-center text-xs text-slate-500">
        <div class="max-w-6xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>&copy; {{ date('Y') }} {{ (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }} Referral Partnership. All rights reserved.</div>
            <div class="flex items-center gap-4 text-slate-400">
                <a href="{{ route('home') }}" class="hover:text-amber-400 transition">Main Lobby</a>
                <a href="{{ route('profile.index') }}" class="hover:text-amber-400 transition">Player Profile</a>
                <a href="{{ route('referral.dashboard') }}" class="hover:text-amber-400 transition">Referral Dashboard</a>
                <a href="{{ $referralAppDownloadUrl }}" onclick="if(window.recordReferralAppDownload) recordReferralAppDownload()" target="_blank" rel="noopener noreferrer" class="hover:text-emerald-400 transition flex items-center gap-1 font-semibold text-emerald-400/90 web-to-app-hidden">
                    <i class="fa-brands fa-android"></i>
                    <span>Download App</span>
                </a>
            </div>
        </div>
    </footer>

    <!-- Mobile Bottom App Bar (Sticky Native App Experience) -->
    @if(Auth::guard('referral')->check())
        <nav class="md:hidden fixed bottom-0 left-0 right-0 z-50 glass-card border-t border-slate-800/90 bg-slate-950/95 py-2 px-3">
            <div class="grid grid-cols-5 gap-1 text-center">
                <a href="{{ route('referral.dashboard') }}" class="flex flex-col items-center gap-1 py-1 rounded-xl transition {{ request()->routeIs('referral.dashboard') ? 'text-amber-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                    <i class="fa-solid fa-chart-pie text-base"></i>
                    <span class="text-[10px]">Overview</span>
                </a>
                <a href="{{ route('referral.earnings') }}" class="flex flex-col items-center gap-1 py-1 rounded-xl transition {{ request()->routeIs('referral.earnings') ? 'text-amber-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                    <i class="fa-solid fa-receipt text-base"></i>
                    <span class="text-[10px]">Earnings</span>
                </a>
                <a href="{{ route('referral.transfer') }}" class="flex flex-col items-center gap-1 py-1 rounded-xl transition {{ request()->routeIs('referral.transfer') ? 'text-amber-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                    <i class="fa-solid fa-money-bill-transfer text-base"></i>
                    <span class="text-[10px]">Transfer</span>
                </a>
                <a href="{{ route('referral.players') }}" class="flex flex-col items-center gap-1 py-1 rounded-xl transition {{ request()->routeIs('referral.players') ? 'text-amber-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                    <i class="fa-solid fa-users text-base"></i>
                    <span class="text-[10px]">Players</span>
                </a>
                <a href="{{ $referralAppDownloadUrl }}" onclick="if(window.recordReferralAppDownload) recordReferralAppDownload()" target="_blank" rel="noopener noreferrer" class="web-to-app-hidden flex flex-col items-center gap-1 py-1 rounded-xl transition text-emerald-400 hover:text-emerald-300 font-bold">
                    <i class="fa-brands fa-android text-base"></i>
                    <span class="text-[10px]">App</span>
                </a>
            </div>
        </nav>
    @endif

    <!-- Referral Partner App Download Notice Modal (Pure Custom Android Application) -->
    <div id="referralAppNoticeModal"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm transition-opacity duration-300"
         style="display: none;"
         aria-modal="true"
         role="dialog">
        <div class="relative w-full max-w-md bg-gradient-to-b from-slate-900 to-slate-950 border border-amber-400/30 rounded-3xl p-5 sm:p-6 shadow-2xl text-white overflow-hidden animate-modal-pop">
            <!-- Glow background decorative aura -->
            <div class="absolute -top-16 -right-16 w-36 h-36 bg-emerald-500/15 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-16 -left-16 w-36 h-36 bg-amber-400/10 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Close (Dismiss for Session) Button -->
            <button type="button"
                    onclick="dismissReferralAppNoticeModal()"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full bg-slate-800/80 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center text-sm transition"
                    title="পরে করব">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <!-- Header Badge & Icon -->
            <div class="flex items-center gap-3.5 mb-4">
                <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-400 text-slate-950 flex items-center justify-center text-2xl font-black shadow-lg shadow-emerald-500/20 shrink-0">
                    <i class="fa-brands fa-android"></i>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider bg-amber-400/10 text-amber-300 px-2 py-0.5 rounded-full border border-amber-400/20">
                        অফিসিয়াল পার্টনার অ্যাপ
                    </span>
                    <h3 class="text-base sm:text-lg font-black text-white mt-1">রেফারেল অ্যাপ ডাউনলোড করুন</h3>
                </div>
            </div>

            <!-- Description -->
            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed mb-4">
                সহজ ও নিরবচ্ছিন্ন পার্টনার অভিজ্ঞতা, তাৎক্ষণিক টার্নওভার কমিশন নোটিফিকেশন এবং দ্রুত ব্যালেন্স ট্রান্সফারের জন্য আমাদের <strong>কাস্টম অ্যান্ড্রয়েড অ্যাপ্লিকেশন (.APK)</strong> ইনস্টল করুন।
            </p>

            <!-- Feature Bullet Points -->
            <div class="space-y-2 mb-5 bg-slate-900/80 rounded-2xl p-3 border border-slate-800 text-xs">
                <div class="flex items-center gap-2.5 text-slate-200">
                    <div class="w-5 h-5 rounded-lg bg-emerald-500/15 text-emerald-400 flex items-center justify-center text-[10px] shrink-0 font-bold">✓</div>
                    <span>লাইভ প্লেয়ার টার্নওভার ও কমিশন ট্র্যাকিং</span>
                </div>
                <div class="flex items-center gap-2.5 text-slate-200">
                    <div class="w-5 h-5 rounded-lg bg-emerald-500/15 text-emerald-400 flex items-center justify-center text-[10px] shrink-0 font-bold">✓</div>
                    <span>কোনো ব্রাউজার ল্যাগ ছাড়া সুপারফাস্ট স্পিড</span>
                </div>
                <div class="flex items-center gap-2.5 text-slate-200">
                    <div class="w-5 h-5 rounded-lg bg-emerald-500/15 text-emerald-400 flex items-center justify-center text-[10px] shrink-0 font-bold">✓</div>
                    <span>সম্পূর্ণ নিরাপদ কাস্টম অ্যাপ্লিকেশন</span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row items-center gap-2.5">
                <a href="{{ $referralAppDownloadUrl }}"
                   onclick="downloadAndCloseReferralAppModal()"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-400 hover:from-emerald-400 hover:to-teal-300 text-slate-950 font-black text-xs uppercase tracking-wider text-center shadow-lg shadow-emerald-500/20 active:scale-95 transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-download text-sm"></i>
                    <span>এখনই ডাউনলোড করুন (APK)</span>
                </a>
                <button type="button"
                        onclick="dismissReferralAppNoticeModal()"
                        class="w-full sm:w-auto py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs text-center transition">
                    পরে করব
                </button>
            </div>
        </div>
    </div>
@php
    $tawkWidgetUrl = \App\Models\Setting::get('tawk_widget_url', config('services.tawk.widget_url', ''));
@endphp
@if(!empty($tawkWidgetUrl))
<!--Start of Tawk.to Script-->
<script type="text/javascript">
var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
(function(){
var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
s1.async=true;
s1.src=@json($tawkWidgetUrl);
s1.charset='UTF-8';
s1.setAttribute('crossorigin','*');
s0.parentNode.insertBefore(s1,s0);
})();
</script>
<!--End of Tawk.to Script-->
@endif
    <!-- Global Helpers: Copy to Clipboard & Share -->
    <script>
        function copyToClipboard(text, successMsg = 'সফলভাবে কপি হয়েছে!') {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(() => {
                    Swal.fire({
                        icon: 'success',
                        title: 'কপি সফল!',
                        text: successMsg,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2000,
                        background: '#0f172a',
                        color: '#f8fafc',
                        customClass: { popup: 'border border-amber-400/30' }
                    });
                }).catch(() => fallbackCopy(text, successMsg));
            } else {
                fallbackCopy(text, successMsg);
            }
        }

        function fallbackCopy(text, successMsg) {
            const tempInput = document.createElement('input');
            tempInput.value = text;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand('copy');
            document.body.removeChild(tempInput);
            Swal.fire({
                icon: 'success',
                title: 'কপি সফল!',
                text: successMsg,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000,
                background: '#0f172a',
                color: '#f8fafc'
            });
        }

        function shareReferralLink(url, title = 'Join {{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} using my referral code!') {
            if (navigator.share) {
                navigator.share({
                    title: title,
                    text: 'Join {{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} Online Gaming Platform and earn exciting bonuses!',
                    url: url
                }).catch(err => {
                    if (err.name !== 'AbortError') {
                        copyToClipboard(url, 'রেফারেল লিংক ক্লিপবোর্ডে কপি হয়েছে!');
                    }
                });
            } else {
                copyToClipboard(url, 'রেফারেল লিংক ক্লিপবোর্ডে কপি হয়েছে! বন্ধুদের সাথে শেয়ার করুন।');
            }
        }

        // -----------------------------------------------------------------
        // Web-to-App Detection, App Download Modal & Session Logic
        // -----------------------------------------------------------------
        function isWebToApp() {
            if (@json((bool)$isWebToApp)) return true;
            if (sessionStorage.getItem('app_is_web_to_app') === 'true') return true;

            // Standalone or Fullscreen display-mode (Installed Web-to-App wrapper)
            if (window.matchMedia && (window.matchMedia('(display-mode: standalone)').matches || window.matchMedia('(display-mode: fullscreen)').matches)) {
                sessionStorage.setItem('app_is_web_to_app', 'true');
                return true;
            }
            if (window.navigator && window.navigator.standalone === true) {
                sessionStorage.setItem('app_is_web_to_app', 'true');
                return true;
            }

            // Injected Native App Bridges
            if (window.Android || window.AndroidBridge || window.ReactNativeWebView || window.flutter_inappwebview || window.isNativeApp || window.NativeApp) {
                sessionStorage.setItem('app_is_web_to_app', 'true');
                return true;
            }

            // User Agent signatures of WebView / Web-to-App wrappers
            var ua = navigator.userAgent || '';
            if (/\bwv\b|WebView|Version\/[\d.]+\s+Chrome\/[\d.]+\s+Mobile|MobileApp|CustomApp|ReactNativeWebView|Android.*;\s*wv/i.test(ua)) {
                sessionStorage.setItem('app_is_web_to_app', 'true');
                return true;
            }

            // Document Referrer from Android Package Intent
            if (document.referrer && document.referrer.indexOf('android-app://') !== -1) {
                sessionStorage.setItem('app_is_web_to_app', 'true');
                return true;
            }

            // URL parameter passed by app wrapper
            var urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('app') === '1' || urlParams.get('is_app') === '1' || urlParams.get('source') === 'app' || urlParams.get('mode') === 'app') {
                sessionStorage.setItem('app_is_web_to_app', 'true');
                return true;
            }

            return false;
        }

        function applyWebToAppRestrictions() {
            if (isWebToApp()) {
                var topBanner = document.getElementById('app_ref_top_banner');
                if (topBanner) topBanner.style.setProperty('display', 'none', 'important');

                var modal = document.getElementById('referralAppNoticeModal');
                if (modal) modal.style.setProperty('display', 'none', 'important');

                document.querySelectorAll('.web-to-app-hidden').forEach(function(el) {
                    el.style.setProperty('display', 'none', 'important');
                });
                return true;
            }
            return false;
        }

        window.recordReferralAppDownload = function() {
            try {
                localStorage.setItem('app_referral_app_downloaded', 'true');
                sessionStorage.setItem('app_ref_session_notice_seen', 'true');
            } catch (e) {}
        };

        window.dismissReferralAppNoticeModal = function() {
            try {
                sessionStorage.setItem('app_ref_session_notice_seen', 'true');
            } catch (e) {}
            var modal = document.getElementById('referralAppNoticeModal');
            if (modal) {
                modal.style.display = 'none';
            }
        };

        window.downloadAndCloseReferralAppModal = function() {
            window.recordReferralAppDownload();
            var modal = document.getElementById('referralAppNoticeModal');
            if (modal) {
                modal.style.display = 'none';
            }
        };

        document.addEventListener('DOMContentLoaded', function() {
            // If in Web-to-App, strictly suppress all install/download prompts
            if (applyWebToAppRestrictions()) {
                return;
            }

            // Check if user has already downloaded the app
            var hasDownloaded = false;
            try {
                hasDownloaded = (localStorage.getItem('app_referral_app_downloaded') === 'true');
            } catch(e) {}

            // If NOT downloaded yet, trigger notice on first visit or new session
            if (!hasDownloaded) {
                var sessionSeen = false;
                try {
                    sessionSeen = (sessionStorage.getItem('app_ref_session_notice_seen') === 'true');
                } catch(e) {}

                if (!sessionSeen) {
                    setTimeout(function() {
                        if (!isWebToApp()) {
                            var modal = document.getElementById('referralAppNoticeModal');
                            if (modal) {
                                modal.style.display = 'flex';
                            }
                        }
                    }, 500);
                }
            }
        });

        if (isWebToApp()) {
            applyWebToAppRestrictions();
        }
    </script>
    @stack('scripts')
</body>
</html>
