@php
    $siteFavicon = \App\Models\Setting::get('favicon') ?: \App\Models\Setting::get('site_favicon');
    $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform'));
    $seoTitle = \App\Models\Setting::get('site_title') ?: ($siteName . ' - সেরা অনলাইন গেমিং ও লাইভ ক্যাসিনো প্ল্যাটফর্ম | Official Site');
    $seoDescription = \App\Models\Setting::get('site_description') ?: '🔥 সবচেয়ে উত্তেজনাকর গেমিং অভিজ্ঞতা এখন এক ক্লিকেই! 🔥 আপনার প্রিয় গেমগুলো যেমন— Mega Wheel, Super Ace, Crazy Time, Coin Toss এবং আরও অনেক রোমাঞ্চকর গেম উপভোগ করতে আজই ভিজিট করুন';
    $seoKeywords = \App\Models\Setting::get('site_keywords') ?: 'Mega Wheel, Super Ace, Crazy Time, Coin Toss, অনলাইন গেমিং, লাইভ ক্যাসিনো, স্লট গেম, বাংলাদেশ অনলাইন ক্যাসিনো, Best Online Casino Bangladesh';
    $themePrimary = \App\Models\Setting::get('theme_primary_color', '#ffd700');
    $themeSecondary = \App\Models\Setting::get('theme_secondary_color', '#ff8008');
    $themeBg = \App\Models\Setting::get('theme_bg_color', '#070b18');
    $themeSurface = \App\Models\Setting::get('theme_surface_color', '#0f172a');
    $themeText = \App\Models\Setting::get('theme_text_color', '#f8fafc');
    $themeMuted = \App\Models\Setting::get('theme_muted_color', '#94a3b8');
    $themeBorder = \App\Models\Setting::get('theme_border_color', '#334155');
    $themeAccent = \App\Models\Setting::get('theme_accent_color', '#00ffcc');
    $defaultMode = \App\Models\Setting::get('theme_default_mode', 'dark');
    $playerMode = session('player_theme_mode') ?: (Auth::guard('player')->user()?->theme_mode ?? Auth::user()?->theme_mode ?? $defaultMode);
@endphp
<!DOCTYPE html>
<html lang="{{ session('locale', 'bn') }}" data-theme="{{ $playerMode ?? 'dark' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="application-name" content="{{ $siteName }}">

    <!-- Primary SEO Meta Tags -->
    <title>@hasSection('title')@yield('title') - {{ $siteName }}@else{{ $seoTitle }}@endif</title>
    <meta name="title" content="{{ $seoTitle }}">
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="keywords" content="{{ $seoKeywords }}">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <meta name="googlebot" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">

    <!-- Open Graph / Facebook / WhatsApp -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:image" content="{{ asset('images/pwa-icon-512.png') }}">
    <meta property="og:image:secure_url" content="{{ asset('images/pwa-icon-512.png') }}">
    <meta property="og:image:width" content="512">
    <meta property="og:image:height" content="512">
    <meta property="og:image:alt" content="{{ $siteName }} Gaming Platform">
    <meta property="og:locale" content="bn_BD">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ url()->current() }}">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ asset('images/pwa-icon-512.png') }}">

    <!-- Progressive Web App (PWA) Meta & Manifest Tags -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $siteName }}">

    <!-- Google Search & Universal Favicon Links -->
    <link rel="shortcut icon" href="{{ !empty($siteFavicon) ? asset($siteFavicon) : asset('favicon.ico') }}">
    <link rel="icon" type="image/x-icon" href="{{ !empty($siteFavicon) ? asset($siteFavicon) : asset('favicon.ico') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('images/pwa-icon-192.png') }}">
    <link rel="apple-touch-icon" sizes="512x512" href="{{ asset('images/pwa-icon-512.png') }}">

    <!-- Structured Data (JSON-LD) for Search Engines -->
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@type": "WebSite",
      "name": "{{ $siteName }}",
      "alternateName": "{{ $siteName }} Gaming Platform",
      "url": "{{ url('/') }}/",
      "description": "{{ $seoDescription }}",
      "potentialAction": {
        "@type": "SearchAction",
        "target": "{{ url('/') }}/all-games?search={search_term_string}",
        "query-input": "required name=search_term_string"
      }
    }
    </script>
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@type": "Organization",
      "name": "{{ $siteName }}",
      "url": "{{ url('/') }}/",
      "logo": "{{ asset('images/pwa-icon-512.png') }}"
    }
    </script>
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
    <script>
        (function() {
            try {
                var initialMode = localStorage.getItem('app_theme_mode') || '{{ $playerMode ?? 'dark' }}';
                document.documentElement.setAttribute('data-theme', initialMode);
            } catch(e) {}
        })();

        window.setPlayerTheme = function(mode, persist) {
            if (!['default', 'dark', 'light'].includes(mode)) mode = 'default';
            document.documentElement.setAttribute('data-theme', mode);
            if (document.body) {
                document.body.setAttribute('data-theme', mode);
            }
            try {
                localStorage.setItem('app_theme_mode', mode);
            } catch(e) {}

            document.querySelectorAll('[data-theme-mode]').forEach(function(btn) {
                if (btn.getAttribute('data-theme-mode') === mode) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });

            if (persist) {
                try {
                    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
                    var token = tokenMeta ? tokenMeta.getAttribute('content') : '{{ csrf_token() }}';
                    fetch('{{ route('profile.theme') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: JSON.stringify({ theme_mode: mode })
                    }).catch(function() {});
                } catch(err) {}
            }
        };

        document.addEventListener('DOMContentLoaded', function() {
            try {
                var currentMode = localStorage.getItem('app_theme_mode') || '{{ $playerMode ?? 'dark' }}';
                window.setPlayerTheme(currentMode, false);
            } catch(e) {}
        });
    </script>
    <!-- Preconnect to external CDN origins -->
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">

    <!-- Font Awesome 6.5.2 (Non-Render-Blocking) -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'" crossorigin="anonymous" referrerpolicy="no-referrer">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></noscript>

    <!-- Tailwind CSS CDN (Deferred to prevent blocking main thread) -->
    <script defer src="https://cdn.tailwindcss.com"></script>
    <script>
        window.addEventListener('DOMContentLoaded', function() {
            if (window.tailwind) {
                tailwind.config = {
                    corePlugins: {
                        preflight: false,
                    }
                };
            }
        });
    </script>
    <!-- Alpine.js CDN (Cloudflare + JSDelivr Fallback) -->
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.13.5/cdn.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.Alpine === 'undefined') {
                var script = document.createElement('script');
                script.src = "https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js";
                script.defer = true;
                document.head.appendChild(script);
            }
        });
    </script>
    <!-- SweetAlert2 CDN (Cloudflare + JSDelivr Fallback) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.1/sweetalert2.all.min.js"></script>
    <script>if (typeof Swal === 'undefined') document.write('<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"><\/script>');</script>
    <style>
        [x-cloak] { display: none !important; }

        /* ========================================================
           GLOBAL DYNAMIC THEME SYSTEM (DEFAULT / DARK / LIGHT)
        ======================================================== */
        :root, [data-theme="default"], html[data-theme="default"], body[data-theme="default"] {
            --brand-primary: {{ $themePrimary }};
            --brand-secondary: {{ $themeSecondary }};
            --bg-main: {{ $themeBg }};
            --surface-card: {{ $themeSurface }};
            --surface-subcard: #0b0f19;
            --text-main: {{ $themeText }};
            --text-muted: {{ $themeMuted }};
            --border-subtle: {{ $themeBorder }};
            --accent-highlight: {{ $themeAccent }};
            --navbar-bg: {{ $themePrimary }};
            --navbar-text: #000000;
            --input-bg: #0f172a;
            --input-border: {{ $themeBorder }};
            --input-text: #ffffff;
            --modal-overlay: rgba(3, 7, 18, 0.85);
            --modal-card: {{ $themeSurface }};
            --card-shadow: 0 10px 28px rgba(0, 0, 0, 0.45);
        }

        [data-theme="dark"], html[data-theme="dark"], body[data-theme="dark"] {
            --brand-primary: {{ $themePrimary }};
            --brand-secondary: {{ $themeSecondary }};
            --bg-main: #070b18;
            --surface-card: #0f172a;
            --surface-subcard: #0b0f19;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-subtle: rgba(255, 255, 255, 0.12);
            --accent-highlight: {{ $themeAccent }};
            --navbar-bg: #0f172a;
            --navbar-text: #f8fafc;
            --input-bg: #0b0f19;
            --input-border: #334155;
            --input-text: #ffffff;
            --modal-overlay: rgba(0, 0, 0, 0.9);
            --modal-card: #0f172a;
            --card-shadow: 0 12px 32px rgba(0, 0, 0, 0.6);
        }

        [data-theme="light"], html[data-theme="light"], body[data-theme="light"] {
            --brand-primary: {{ $themePrimary !== '#ffd700' ? $themePrimary : '#d97706' }};
            --brand-secondary: {{ $themeSecondary !== '#ff8008' ? $themeSecondary : '#f59e0b' }};
            --bg-main: #f1f5f9;
            --surface-card: #ffffff;
            --surface-subcard: #f8fafc;
            --text-main: #0f172a;
            --text-muted: #475569;
            --border-subtle: rgba(0, 0, 0, 0.15);
            --accent-highlight: #0284c7;
            --navbar-bg: #ffffff;
            --navbar-text: #0f172a;
            --input-bg: #ffffff;
            --input-border: #cbd5e1;
            --input-text: #0f172a;
            --modal-overlay: rgba(15, 23, 42, 0.7);
            --modal-card: #ffffff;
            --card-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        /* Zoom, Orientation & Cross-Device Layout Stability */
        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            -webkit-text-size-adjust: 100%;
            -moz-text-size-adjust: 100%;
            text-size-adjust: 100%;
            scroll-behavior: smooth;
            overflow-x: hidden;
            width: 100%;
        }

        body {
            background-color: var(--bg-main, #070b18);
            color: var(--text-main, #fff);
            padding-bottom: 70px;
            transition: background-color 0.25s ease, color 0.25s ease;
            width: 100%;
            max-width: 100vw;
            overflow-x: hidden;
            min-height: 100vh;
            min-height: 100dvh;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            padding-top: env(safe-area-inset-top, 0px);
            padding-right: env(safe-area-inset-right, 0px);
            padding-left: env(safe-area-inset-left, 0px);
        }

        img, video, svg, iframe, canvas {
            max-width: 100%;
            height: auto;
        }

        .responsive-table-wrapper, .table-responsive, [class*="overflow-x-auto"] {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        button, a, input, select, textarea {
            touch-action: manipulation;
        }

        .theme-mode-btn {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #94a3b8;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .theme-mode-btn:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #ffffff;
        }
        .theme-mode-btn.active {
            background: linear-gradient(135deg, var(--brand-primary, #ffd700), var(--brand-secondary, #ff8008));
            color: #000000;
            border-color: var(--brand-primary, #ffd700);
            box-shadow: 0 2px 8px rgba(255, 215, 0, 0.3);
            font-weight: 800;
        }

        /* SVG Icon Utilities */
        .svg-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            vertical-align: middle;
        }

        /* Flash Message Alert */
        .alert-box {
            padding: 12px 16px;
            margin: 10px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 1000;
            position: relative;
        }

        .alert-success {
            background-color: #10b981;
            border: 1px solid #059669;
            color: #fff;
        }

        .alert-error {
            background-color: #ef4444;
            border: 1px solid #dc2626;
            color: #fff;
        }

        /* Top App Download Banner */
        .top-banner {
            background-color: #e60073;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            font-size: 14px;
        }

        .top-banner-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .top-banner-left img, .top-banner-left .banner-app-icon {
            width: 35px;
            height: 35px;
            border-radius: 6px;
            background: #fff;
            padding: 4px;
        }

        .close-btn {
            background: none;
            border: none;
            color: #fff;
            font-size: 18px;
            cursor: pointer;
        }

        .download-btn-top {
            background-color: #ffd700;
            color: #000;
            border: none;
            padding: 6px 12px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
        }

        /* Header Navigation */
        .navbar {
            background-color: var(--navbar-bg, #ffd700);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 15px;
            position: relative;
            box-shadow: none;
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        .menu-icon {
            font-size: 24px;
            color: var(--navbar-text, #000);
            cursor: pointer;
            z-index: 2;
            background: none !important;
            box-shadow: none !important;
            text-shadow: none !important;
            display: flex;
            align-items: center;
            transition: color 0.25s ease;
        }

        .logo {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
            text-decoration: none;
            transition: all 0.25s ease;
        }

        .logo img {
            max-height: 40px;
            max-width: 150px;
            width: auto;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.4));
        }

        .logo-text-badge {
            font-weight: 800;
            font-size: 20px;
            color: #111;
            background: #fff;
            padding: 2px 10px;
            border-radius: 4px;
            border: 2px solid #000;
            transition: all 0.25s ease;
        }

        [data-theme="dark"] .logo-text-badge {
            color: var(--brand-primary, #ffd700);
            background: var(--surface-card, #0f172a);
            border: 1.5px solid var(--border-subtle, #334155);
        }

        /* 3D Balance Box Style */
        .balance-box-3d {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--surface-card, #1f1f1f);
            border: 1.5px solid var(--brand-primary, #ffcc00);
            border-radius: 9999px;
            padding: 2px 3px 2px 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4), inset 0 1px 2px rgba(255, 255, 255, 0.25);
            gap: 7px;
            z-index: 2;
            text-decoration: none;
            line-height: 1;
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease;
            cursor: pointer;
            vertical-align: middle;
        }

        .balance-box-3d:hover {
            transform: translateY(-2px) scale(1.03);
            box-shadow: 0 6px 16px rgba(255, 215, 0, 0.4), inset 0 1px 3px rgba(255, 255, 255, 0.35);
        }

        .balance-box-3d:active {
            transform: translateY(1px) scale(0.97);
        }

        .balance-amount {
            font-size: 11px;
            font-weight: bold;
            color: var(--accent-highlight, #00ffcc);
            letter-spacing: 0.3px;
            display: inline-flex;
            align-items: center;
            line-height: 1;
            font-feature-settings: "tnum";
            font-variant-numeric: tabular-nums;
        }

        .deposit-add-btn {
            background: linear-gradient(135deg, var(--brand-secondary, #ff8008) 0%, var(--brand-primary, #ffc837) 100%);
            color: #000;
            border: none;
            width: 18px;
            height: 18px;
            min-width: 18px;
            min-height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.3);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            padding: 0;
            margin: 0;
            line-height: 0;
            flex-shrink: 0;
        }

        .deposit-add-btn svg {
            display: block;
            margin: auto;
            pointer-events: none;
        }

        .deposit-add-btn:hover {
            transform: scale(1.18) rotate(90deg);
            box-shadow: 0 3px 8px rgba(255,215,0,0.6);
        }

        /* Sidebar Overlay & Menu */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--modal-overlay, rgba(0, 0, 0, 0.75));
            backdrop-filter: blur(4px);
            z-index: 999;
            display: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: -280px;
            width: 280px;
            height: 100%;
            background: var(--surface-card, #181818);
            box-shadow: none !important;
            filter: none !important;
            z-index: 1000;
            transition: left 0.3s ease, background-color 0.25s ease;
            display: flex;
            flex-direction: column;
            border-right: 2px solid var(--border-subtle, #ffcc00);
        }

        .sidebar.active {
            left: 0;
        }

        .sidebar-header {
            background: var(--navbar-bg, #ffd700);
            padding: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: var(--navbar-text, #000);
            font-weight: bold;
            font-size: 18px;
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        .sidebar-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--navbar-text, #000);
            font-weight: bold;
        }

        .sidebar-menu-list {
            padding: 15px 10px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            overflow-y: auto;
            flex-grow: 1;
        }

        .sidebar-item-affiliate {
            background: linear-gradient(135deg, #ff8008 0%, #ffc837 100%);
            border: 2px solid #ffd700;
            padding: 14px 15px;
            border-radius: 14px;
            color: #000;
            font-size: 15px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 6px 15px rgba(255, 128, 8, 0.4);
            transition: transform 0.2s ease;
        }

        .sidebar-item-affiliate:hover {
            transform: scale(1.02);
        }

        .sidebar-admin-images {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 5px;
        }

        .sidebar-banner-slot {
            width: 100%;
            height: 65px;
            background: #222;
            border: 1.5px dashed #ff007f;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .sidebar-banner-slot img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Sidebar Game Categories Section */
        .sidebar-categories-section {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .sidebar-categories-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 4px;
        }

        .sidebar-categories-title {
            font-size: 12px;
            font-weight: 700;
            color: #94a3b8;
            display: flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .sidebar-categories-badge {
            font-size: 10px;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 9999px;
            background: rgba(255, 215, 0, 0.12);
            color: #ffd700;
            border: 1px solid rgba(255, 215, 0, 0.25);
            line-height: 1.2;
        }

        .sidebar-categories-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 7px;
        }

        .sidebar-cat-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 8px 9px;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            text-decoration: none;
            color: #ffffff;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            user-select: none;
        }

        [data-theme="light"] .sidebar-cat-card {
            background: #ffffff;
            border-color: rgba(0, 0, 0, 0.1);
            color: #0f172a;
        }

        .sidebar-cat-card:hover {
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.15) 0%, rgba(255, 128, 8, 0.08) 100%);
            border-color: #ffd700;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 215, 0, 0.15);
            color: #ffd700;
        }

        .sidebar-cat-card:active {
            transform: scale(0.97);
        }

        .sidebar-cat-icon {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: rgba(255, 255, 255, 0.06);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
            transition: transform 0.2s ease;
        }

        [data-theme="light"] .sidebar-cat-icon {
            background: rgba(0, 0, 0, 0.05);
        }

        .sidebar-cat-card:hover .sidebar-cat-icon {
            transform: scale(1.12);
        }

        .sidebar-cat-name-box {
            flex: 1;
            min-width: 0;
        }

        .sidebar-cat-name {
            font-size: 12px;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: block;
        }

        .lang-switch-box {
            margin-top: auto;
            padding: 12px 10px;
            background: #111;
            border-top: 1px solid #333;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .lang-switch-title {
            font-size: 11px;
            color: #aaa;
            text-align: center;
        }

        .lang-btn-group {
            display: flex;
            gap: 8px;
        }

        .lang-btn {
            flex: 1;
            background: #252525;
            border: 1px solid #444;
            color: #fff;
            padding: 6px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 12px;
            text-align: center;
            transition: 0.2s;
            text-decoration: none;
        }

        .lang-btn.active {
            background: #ff8008;
            color: #000;
            border-color: #ffcc00;
        }

        /* Hero Section / Banner */
        .hero-section {
            padding: 12px 10px;
            background-color: var(--bg-main, #070b18);
            transition: background-color 0.25s ease;
        }

        [data-theme="dark"] .hero-section {
            background-color: var(--bg-main, #070b18);
        }

        [data-theme="light"] .hero-section {
            background-color: var(--bg-main, #f1f5f9);
        }

        .slider-container {
            position: relative;
            width: 100%;
            height: 145px;
            overflow: hidden;
            border-radius: 12px;
            background-color: #0b1329;
            border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.12));
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        }

        .slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 0.8s ease-in-out;
        }

        .slide.active {
            opacity: 1;
        }

        .banner-content {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 15px;
            color: #fff;
        }

        .banner-1 {
            background: linear-gradient(135deg, #1f4068, #162447);
        }

        .banner-2 {
            background: linear-gradient(135deg, #e43a15, #e65245);
        }

        .banner-3 {
            background: linear-gradient(135deg, #134e5e, #71b280);
        }

        .banner-brand {
            font-size: 22px;
            font-weight: 900;
            color: #ffd700;
            letter-spacing: 1px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.6);
            margin-bottom: 4px;
        }

        .banner-title {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 6px;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
        }

        .banner-sub {
            font-size: 11px;
            background: rgba(0, 0, 0, 0.4);
            padding: 4px 10px;
            border-radius: 20px;
            color: #00ffcc;
            font-weight: 600;
            border: 1px solid rgba(0, 255, 204, 0.3);
        }

        .slider-dots {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 8px;
        }

        .dot {
            width: 8px;
            height: 8px;
            background-color: #fff;
            border-radius: 50%;
            opacity: 0.5;
        }

        .dot.active {
            background-color: #7928ca;
            opacity: 1;
            width: 20px;
            border-radius: 4px;
        }

        /* Pro Design Ticker Notification Bar */
        .ticker-wrapper {
            padding: 6px 12px;
            background-color: var(--navbar-bg, #ffd700);
            transition: background-color 0.25s ease;
            width: 100%;
            box-sizing: border-box;
        }

        [data-theme="dark"] .ticker-wrapper {
            background-color: var(--bg-main, #070b18);
        }

        [data-theme="light"] .ticker-wrapper {
            background-color: var(--bg-main, #f1f5f9);
        }

        .ticker-bar {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.95) 0%, rgba(11, 19, 41, 0.98) 100%);
            border: 1px solid rgba(251, 191, 36, 0.28);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            color: #ffffff;
            padding: 6px 14px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-radius: 9999px;
            overflow: hidden;
            width: 100%;
            box-sizing: border-box;
            backdrop-filter: blur(12px);
            position: relative;
            transition: all 0.3s ease;
        }

        .ticker-bar:hover {
            border-color: rgba(251, 191, 36, 0.55);
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.15);
        }

        .ticker-live-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #0f172a;
            font-weight: 900;
            font-size: 11px;
            padding: 3px 10px;
            border-radius: 9999px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(245, 158, 11, 0.4);
            z-index: 2;
            position: relative;
        }

        .ticker-live-pulse {
            width: 7px;
            height: 7px;
            background-color: #ef4444;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 8px #ef4444;
            animation: tickerPulse 1.5s infinite;
        }

        @keyframes tickerPulse {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
            }
            70% {
                transform: scale(1.15);
                box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
            }
            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
            }
        }

        .ticker-container {
            overflow: hidden;
            width: 100%;
            white-space: nowrap;
            position: relative;
            mask-image: linear-gradient(to right, transparent, black 12px, black calc(100% - 12px), transparent);
            -webkit-mask-image: linear-gradient(to right, transparent, black 12px, black calc(100% - 12px), transparent);
        }

        .ticker-content {
            display: inline-block;
            padding-left: 100%;
            animation: marquee 55s linear infinite;
            will-change: transform;
        }

        .ticker-bar:hover .ticker-content {
            animation-play-state: paused;
        }

        .ticker-item {
            font-weight: 600;
            color: #f8fafc;
            font-size: 12.5px;
            letter-spacing: 0.2px;
        }

        .ticker-separator {
            margin: 0 16px;
            color: #fbbf24;
            font-weight: 800;
            font-size: 11px;
            opacity: 0.85;
        }

        @keyframes marquee {
            0% {
                transform: translate3d(0, 0, 0);
            }
            100% {
                transform: translate3d(-100%, 0, 0);
            }
        }

        /* ----------------------------------------------------
           GAME SECTION & COMPONENT MODERN STYLES
        ---------------------------------------------------- */
        /* Category Menu Bar */
        .categories-nav-wrapper {
            background-color: var(--navbar-bg, #ffd700);
            padding: 8px 10px 6px;
            position: sticky;
            top: 0;
            z-index: 40;
            transition: background-color 0.25s ease;
        }

        [data-theme="dark"] .categories-nav-wrapper {
            background-color: var(--bg-main, #070b18);
        }

        .categories-scroll-container {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding-bottom: 4px;
        }
        .categories-scroll-container::-webkit-scrollbar { display: none; }

        .category-pill {
            background: var(--surface-card, #1f1f1f);
            border: 1.5px solid var(--border-subtle, rgba(255, 215, 0, 0.3));
            border-radius: 14px;
            min-width: 76px;
            padding: 8px 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-muted, #cbd5e1);
            font-size: 11px;
            font-weight: 700;
            transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
            white-space: nowrap;
            user-select: none;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.35), inset 0 1px 1px rgba(255, 255, 255, 0.15);
            position: relative;
            flex-shrink: 0;
            transform-style: preserve-3d;
        }

        .category-pill:hover {
            transform: translateY(-3px) scale(1.03);
            border-color: var(--brand-primary, #ffd700);
            color: var(--brand-primary, #ffd700);
            box-shadow: 0 8px 18px rgba(255, 215, 0, 0.3), inset 0 1px 2px rgba(255, 255, 255, 0.25);
        }

        .category-pill.active {
            background: linear-gradient(135deg, var(--brand-primary, #ffd700) 0%, var(--brand-secondary, #f59e0b) 100%);
            color: #000000;
            border-color: #ffffff;
            font-weight: 800;
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 22px rgba(245, 158, 11, 0.55), inset 0 1px 3px rgba(255, 255, 255, 0.6);
        }

        .category-pill:active {
            transform: translateY(1px) scale(0.96);
        }

        .category-pill svg,
        .category-pill i {
            font-size: 19px;
            margin-bottom: 3px;
            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.2s ease;
            display: inline-block;
            filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.45));
        }

        .category-pill:active svg,
        .category-pill:active i {
            transform: scale(1.18);
        }

        /* Category Pill Icon Database Glow & Default Colors */
        .category-pill i.text-rose-500,
        .category-pill .fa-fire {
            color: #f43f5e !important;
            filter: drop-shadow(0 0 7px rgba(244, 63, 94, 0.6));
        }

        .category-pill i.text-emerald-400,
        .category-pill .fa-futbol {
            color: #34d399 !important;
            filter: drop-shadow(0 0 7px rgba(52, 211, 153, 0.6));
        }

        .category-pill i.text-purple-400,
        .category-pill .fa-dice {
            color: #c084fc !important;
            filter: drop-shadow(0 0 7px rgba(192, 132, 252, 0.6));
        }

        .category-pill i.text-amber-400,
        .category-pill .fa-gem {
            color: #fbbf24 !important;
            filter: drop-shadow(0 0 7px rgba(251, 191, 36, 0.6));
        }

        .category-pill i.text-cyan-400,
        .category-pill .fa-rocket {
            color: #22d3ee !important;
            filter: drop-shadow(0 0 7px rgba(34, 211, 238, 0.6));
        }

        .category-pill i.text-yellow-400,
        .category-pill .fa-trophy {
            color: #facc15 !important;
            filter: drop-shadow(0 0 7px rgba(250, 204, 21, 0.6));
        }

        .category-pill i.text-sky-400,
        .category-pill .fa-fish {
            color: #38bdf8 !important;
            filter: drop-shadow(0 0 7px rgba(56, 189, 248, 0.6));
        }

        .category-pill i.text-pink-400,
        .category-pill .fa-gamepad {
            color: #f472b6 !important;
            filter: drop-shadow(0 0 7px rgba(244, 114, 182, 0.6));
        }

        .category-pill i.text-orange-400,
        .category-pill .fa-ticket {
            color: #fb923c !important;
            filter: drop-shadow(0 0 7px rgba(251, 146, 60, 0.6));
        }

        .category-pill.active i,
        .category-pill.active svg {
            filter: drop-shadow(0 1px 3px rgba(0, 0, 0, 0.45));
        }

        /* Utility color classes for database and custom icons */
        .text-rose-500 { color: #f43f5e !important; }
        .text-rose-400 { color: #fb7185 !important; }
        .text-red-500 { color: #ef4444 !important; }
        .text-red-400 { color: #f87171 !important; }
        .text-orange-500 { color: #f97316 !important; }
        .text-orange-400 { color: #fb923c !important; }
        .text-amber-500 { color: #f59e0b !important; }
        .text-amber-400 { color: #fbbf24 !important; }
        .text-yellow-500 { color: #eab308 !important; }
        .text-yellow-400 { color: #facc15 !important; }
        .text-green-500 { color: #22c55e !important; }
        .text-green-400 { color: #4ade80 !important; }
        .text-emerald-500 { color: #10b981 !important; }
        .text-emerald-400 { color: #34d399 !important; }
        .text-teal-500 { color: #14b8a6 !important; }
        .text-teal-400 { color: #2dd4bf !important; }
        .text-cyan-500 { color: #06b6d4 !important; }
        .text-cyan-400 { color: #22d3ee !important; }
        .text-sky-500 { color: #0ea5e9 !important; }
        .text-sky-400 { color: #38bdf8 !important; }
        .text-blue-500 { color: #3b82f6 !important; }
        .text-blue-400 { color: #60a5fa !important; }
        .text-indigo-500 { color: #6366f1 !important; }
        .text-indigo-400 { color: #818cf8 !important; }
        .text-violet-500 { color: #8b5cf6 !important; }
        .text-violet-400 { color: #a78bfa !important; }
        .text-purple-500 { color: #a855f7 !important; }
        .text-purple-400 { color: #c084fc !important; }
        .text-pink-500 { color: #ec4899 !important; }
        .text-pink-400 { color: #f472b6 !important; }

        /* Search & Filter Toolbar */
        .game-toolbar {
            background: var(--surface-card, #0f172a);
            padding: 10px 12px;
            display: flex;
            gap: 10px;
            align-items: center;
            border-top: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.08));
            border-bottom: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.08));
        }

        .game-search-box {
            position: relative;
            flex: 1;
        }

        .game-search-input {
            width: 100%;
            background: var(--surface-subcard, #1e293b);
            border: 1px solid var(--border-subtle, rgba(255, 215, 0, 0.25));
            color: var(--text-main, #fff);
            padding: 8px 12px 8px 34px;
            border-radius: 10px;
            font-size: 12px;
            outline: none;
            transition: border-color 0.2s;
        }

        .game-search-input:focus {
            border-color: var(--brand-primary, #ffd700);
            box-shadow: 0 0 10px rgba(255, 215, 0, 0.25);
        }

        .game-search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted, #94a3b8);
            font-size: 13px;
        }

        .game-filter-select {
            background: var(--surface-subcard, #1e293b);
            border: 1px solid var(--border-subtle, rgba(255, 215, 0, 0.25));
            color: var(--brand-primary, #ffd700);
            font-size: 11px;
            font-weight: 700;
            padding: 8px 10px;
            border-radius: 10px;
            outline: none;
            cursor: pointer;
        }

        /* Game Section Shelf */
        .game-section-shelf {
            background-color: var(--bg-main, #0b1329);
            padding: 14px 10px 16px;
            border-bottom: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.05));
        }

        .shelf-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
            padding: 0 2px;
        }

        .shelf-title {
            font-size: 14px;
            font-weight: 800;
            color: var(--brand-primary, #ffd700);
            display: flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.3px;
        }

        .shelf-action-btn {
            font-size: 11px;
            font-weight: 700;
            color: var(--accent-highlight, #00ffcc);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            transition: color 0.2s;
        }

        .shelf-action-btn:hover {
            color: var(--brand-primary, #ffd700);
            text-decoration: underline;
        }

        /* Horizontal Shelf Scroll (Featured & Hot) */
        .shelf-scroll-row {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            scrollbar-width: none;
            padding-bottom: 6px;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior-x: contain;
            touch-action: pan-x pan-y;
        }
        .shelf-scroll-row::-webkit-scrollbar { display: none; }

        .shelf-scroll-row .game-card {
            min-width: 105px;
            max-width: 120px;
            flex-shrink: 0;
        }

        /* Responsive Grid Container */
        .game-grid-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        @media (min-width: 640px) {
            .game-grid-container {
                grid-template-columns: repeat(4, 1fr);
                gap: 10px;
            }
        }

        @media (min-width: 768px) {
            .game-grid-container {
                grid-template-columns: repeat(6, 1fr);
                gap: 12px;
            }
        }

        /* ========================================================
           PROFESSIONAL 3D GAME CARD DESIGN & ANIMATION
        ======================================================== */
        .game-card {
            background: var(--surface-card, #0f172a);
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.08));
            position: relative;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            user-select: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
            contain: paint;
            transform: translateZ(0);
            touch-action: manipulation;
        }

        @media (hover: hover) and (pointer: fine) {
            .game-card {
                transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.22s ease, border-color 0.2s ease, background-color 0.2s ease;
                transform-style: preserve-3d;
                perspective: 800px;
                will-change: transform;
            }

            .game-card.is-tilting, .provider-card-pill.is-tilting {
                transition: transform 0.08s ease-out, box-shadow 0.15s ease-out;
            }

            .game-card.is-resetting, .provider-card-pill.is-resetting {
                transition: transform 0.45s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.45s ease-out;
            }

            .game-card::after, .provider-card-pill::after {
                content: '';
                position: absolute;
                top: -50%;
                left: -160%;
                width: 75%;
                height: 200%;
                background: linear-gradient(
                    115deg,
                    rgba(255, 255, 255, 0) 0%,
                    rgba(255, 255, 255, 0.05) 20%,
                    rgba(255, 255, 255, 0.40) 50%,
                    rgba(255, 255, 255, 0.05) 80%,
                    rgba(255, 255, 255, 0) 100%
                );
                transform: translate3d(0, 0, 0) rotate(25deg);
                pointer-events: none;
                z-index: 6;
                animation: synchronizedShinePingPong 5.5s cubic-bezier(0.4, 0, 0.2, 1) infinite;
                will-change: transform, opacity;
            }
        }

        @media (max-width: 768px), (hover: none) {
            .game-card:active {
                opacity: 0.9;
                transform: scale(0.98);
            }
            .game-card::after {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 60%;
                height: 100%;
                background: linear-gradient(
                    90deg,
                    rgba(255, 255, 255, 0) 0%,
                    rgba(255, 255, 255, 0.04) 20%,
                    rgba(255, 255, 255, 0.35) 50%,
                    rgba(255, 255, 255, 0.04) 80%,
                    rgba(255, 255, 255, 0) 100%
                );
                transform: translateX(-140%) skewX(-20deg);
                pointer-events: none;
                z-index: 6;
                animation: mobileCardShineSweep 5.5s cubic-bezier(0.4, 0, 0.2, 1) infinite;
            }
            .provider-card-pill::after {
                display: none !important;
                animation: none !important;
            }
        }

        @keyframes mobileCardShineSweep {
            /* 1. Left to Right Sweep */
            0% {
                transform: translateX(-140%) skewX(-20deg);
                opacity: 0;
            }
            4% {
                opacity: 0.85;
            }
            28% {
                opacity: 0.85;
            }
            36% {
                transform: translateX(340%) skewX(-20deg);
                opacity: 0;
            }
            /* Rest idle offscreen to eliminate mobile GPU overhead */
            100% {
                transform: translateX(340%) skewX(-20deg);
                opacity: 0;
            }
        }

        @keyframes synchronizedShinePingPong {
            /* 1. Left to Right Sweep */
            0% {
                transform: translate3d(0, 0, 0) rotate(25deg);
                opacity: 0;
            }
            6% {
                opacity: 0.95;
            }
            30% {
                opacity: 0.95;
            }
            38% {
                transform: translate3d(450%, 0, 0) rotate(25deg);
                opacity: 0;
            }
            /* Pause at the right edge */
            48% {
                transform: translate3d(450%, 0, 0) rotate(25deg);
                opacity: 0;
            }
            /* 2. Right to Left Return Sweep */
            54% {
                opacity: 0.95;
            }
            78% {
                opacity: 0.95;
            }
            86% {
                transform: translate3d(0, 0, 0) rotate(25deg);
                opacity: 0;
            }
            /* Pause at the left edge before repeating */
            100% {
                transform: translate3d(0, 0, 0) rotate(25deg);
                opacity: 0;
            }
        }

        /* 3D Dynamic Specular Light Glare Sweep */
        .card-3d-glare {
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: radial-gradient(circle at var(--glare-x, 50%) var(--glare-y, 50%), rgba(255, 255, 255, 0.25) 0%, rgba(255, 255, 255, 0) 65%);
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.25s ease;
            z-index: 7;
            mix-blend-mode: overlay;
        }

        .game-card:hover .card-3d-glare, .provider-card-pill:hover .card-3d-glare {
            opacity: 1;
        }

        @keyframes cardEntrance {
            0% {
                opacity: 0;
                transform: translateY(8px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .game-card:hover {
            transform: perspective(800px) translateY(-4px) scale(1.015) rotateX(1deg);
            border-color: var(--brand-primary, #ffd700);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.5), 0 0 14px rgba(255, 215, 0, 0.22);
        }

        .game-card:active {
            transform: perspective(800px) translateY(-1px) scale(0.98);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.35);
        }

        .game-thumbnail-wrapper {
            position: relative;
            width: 100%;
            padding-top: 100%; /* Strict 1:1 Gaming Aspect Ratio */
            overflow: hidden;
            background: var(--surface-subcard, #090d16);
            border-radius: 13px 13px 0 0;
            transform-style: preserve-3d;
        }

        .game-thumbnail-wrapper img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            display: block;
            transform: translateZ(10px);
        }

        .game-card:hover .game-thumbnail-wrapper img {
            transform: translateZ(18px) scale(1.05);
        }

        /* Card Hover Overlay Actions - Desktop Only */
        @media (hover: hover) and (pointer: fine) {
            .game-hover-overlay {
                position: absolute;
                inset: 0;
                background: rgba(0, 0, 0, 0.6);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 6px;
                opacity: 0;
                transition: opacity 0.2s ease;
                z-index: 5;
                pointer-events: none;
            }

            .game-card:hover .game-hover-overlay {
                opacity: 1;
            }

            .btn-play-action {
                background: linear-gradient(135deg, var(--brand-primary, #ffd700) 0%, var(--brand-secondary, #ff9900) 100%);
                color: #000;
                font-size: 11px;
                font-weight: 900;
                padding: 6px 16px;
                border-radius: 20px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                box-shadow: 0 6px 16px rgba(255, 153, 0, 0.6), inset 0 1px 2px rgba(255, 255, 255, 0.4);
                border: none;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                gap: 5px;
                transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease;
            }

            .btn-play-action:hover {
                transform: scale(1.08) translateY(-2px);
                box-shadow: 0 8px 20px rgba(255, 215, 0, 0.75), inset 0 1px 3px rgba(255, 255, 255, 0.6);
            }

            .btn-play-action:active {
                transform: scale(0.95) translateY(1px);
            }
        }

        /* Mobile: Permanently remove PLAY button and hover overlay (Favorite icon is preserved) */
        @media (max-width: 768px), (hover: none) {
            .game-hover-overlay,
            .btn-play-action {
                display: none !important;
                opacity: 0 !important;
                visibility: hidden !important;
                pointer-events: none !important;
            }

            .game-fav-btn {
                width: 24px;
                height: 24px;
                font-size: 11px;
                top: 5px;
                right: 5px;
                touch-action: manipulation;
                -webkit-tap-highlight-color: transparent;
            }
        }

        /* ========================================================
           HOT GAME ICON BADGE
        ======================================================== */
        .game-badge-hot {
            position: absolute;
            top: 6px;
            left: 6px;
            background: linear-gradient(135deg, #b91c1c 0%, #ea580c 40%, #f59e0b 80%, #fbbf24 100%);
            color: #ffffff;
            font-size: 8.5px;
            font-weight: 900;
            padding: 2.5px 8px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.6);
            z-index: 7;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.7);
            border: 1px solid rgba(254, 240, 138, 0.4);
        }

        .game-badge-hot i,
        .game-badge-hot svg,
        .game-badge-hot .fa-fire {
            display: inline-block;
            color: #fff7b2;
        }

        /* Desktop-only burning flame animation and glow */
        @media (hover: hover) and (pointer: fine) {
            .game-badge-hot {
                animation: liveFireBadge 1.8s ease-in-out infinite alternate;
                box-shadow: 0 0 8px rgba(239, 68, 68, 0.85), 0 0 16px rgba(245, 158, 11, 0.6), inset 0 1px 2px rgba(255, 255, 255, 0.6);
                will-change: transform;
            }

            .game-badge-hot i,
            .game-badge-hot svg,
            .game-badge-hot .fa-fire {
                transform-origin: 50% 90%;
                filter: drop-shadow(0 0 3px #ffffff) drop-shadow(0 -2px 5px #ff6600) drop-shadow(0 -5px 9px #ff0000);
                animation: liveFireFlame 1.2s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite;
                will-change: transform;
            }
        }

        @keyframes liveFireFlame {
            0% {
                transform: translate3d(0, 0, 0) scale(1) rotate(0deg);
                color: #ffffff;
            }
            15% {
                transform: translate3d(0, 0, 0) scaleY(1.28) scaleX(0.85) rotate(-5deg);
                color: #fff7b2;
            }
            32% {
                transform: translate3d(0, 0, 0) scaleY(0.92) scaleX(1.1) rotate(4deg);
                color: #ffe600;
            }
            50% {
                transform: translate3d(0, 0, 0) scaleY(1.35) scaleX(0.82) rotate(-4deg);
                color: #ffffff;
            }
            68% {
                transform: translate3d(0, 0, 0) scaleY(1.02) scaleX(0.98) rotate(5deg);
                color: #ffd000;
            }
            85% {
                transform: translate3d(0, 0, 0) scaleY(1.24) scaleX(0.88) rotate(-3deg);
                color: #fff7b2;
            }
            100% {
                transform: translate3d(0, 0, 0) scale(1) rotate(0deg);
                color: #ffffff;
            }
        }

        @keyframes liveFireBadge {
            0% {
                transform: translate3d(0, 0, 0) scale(1);
            }
            50% {
                transform: translate3d(0, 0, 0) scale(1.06);
            }
            100% {
                transform: translate3d(0, 0, 0) scale(1);
            }
        }

        /* Professional Favorite Button */
        .game-fav-btn {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 26px;
            height: 26px;
            background: rgba(0, 0, 0, 0.55);
            backdrop-filter: blur(4px);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 12px;
            cursor: pointer;
            z-index: 8;
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.2s ease, color 0.2s ease, border-color 0.2s ease;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .game-fav-btn:hover {
            color: #ef4444;
            background: rgba(0, 0, 0, 0.85);
            transform: scale(1.15);
            border-color: rgba(239, 68, 68, 0.4);
        }

        .game-fav-btn:active {
            transform: scale(1.28);
        }

        .game-fav-btn.active {
            color: #ef4444;
            background: rgba(0, 0, 0, 0.8);
            border-color: rgba(239, 68, 68, 0.5);
        }

        .game-fav-btn i {
            transition: transform 0.2s ease;
        }

        .game-fav-btn:active i {
            transform: scale(1.2);
        }

        /* Bottom Info Box with Clean Typography & Strict Line Clamp */
        .game-info-bottom {
            padding: 8px 6px 8px;
            text-align: center;
            background: var(--surface-subcard, #0b101d);
            border-top: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.05));
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 42px;
            transition: background-color 0.2s ease;
        }

        .game-name {
            font-size: 11px;
            font-weight: 800;
            color: var(--text-main, #f8fafc);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
            margin-bottom: 2px;
            letter-spacing: 0.1px;
        }

        .game-provider-tag {
            font-size: 9px;
            color: var(--text-muted, #94a3b8);
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.1;
        }

        /* ========================================================
           PROFESSIONAL 3D PROVIDER CARD DESIGN & ANIMATION
        ======================================================== */
        .providers-showcase-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            width: 100%;
        }

        @media (min-width: 640px) {
            .providers-showcase-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 10px;
            }
        }

        @media (min-width: 768px) {
            .providers-showcase-grid {
                grid-template-columns: repeat(6, minmax(0, 1fr));
                gap: 12px;
            }
        }

        .provider-card-pill {
            background: var(--surface-card, #0f172a);
            border: 1px solid var(--border-subtle, rgba(255, 215, 0, 0.2));
            border-radius: 14px;
            padding: 10px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.22s ease, border-color 0.2s ease, background-color 0.2s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35), inset 0 1px 1px rgba(255, 255, 255, 0.08);
            text-align: center;
            transform-style: preserve-3d;
            perspective: 800px;
            text-decoration: none;
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
            overflow: hidden;
            animation: cardEntrance 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
        }

        .provider-card-pill:hover, .provider-card-pill.active {
            border-color: var(--brand-primary, #ffd700);
            transform: perspective(800px) translateY(-4px) scale(1.02);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.5), 0 0 14px rgba(255, 215, 0, 0.22);
            background: var(--surface-subcard, #1e293b);
        }

        .provider-card-pill:active {
            transform: perspective(800px) translateY(-1px) scale(0.98);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.35);
        }

        .provider-card-pill .provider-logo-container {
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 6px;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }

        .provider-card-pill img {
            max-height: 38px;
            max-width: 90%;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.4));
            transition: transform 0.25s ease;
            display: block;
        }

        .provider-card-pill:hover img {
            transform: scale(1.05);
        }

        .provider-title {
            font-size: 12px;
            font-weight: 800;
            color: var(--text-main, #f8fafc);
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            width: 100%;
            max-width: 100%;
            padding: 0 2px;
        }

        .provider-count {
            font-size: 10px;
            font-weight: 600;
            color: var(--text-muted, #94a3b8);
            margin-top: 2px;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            width: 100%;
        }

        /* Skeleton Loading Cards */
        .game-card-skeleton {
            background: var(--surface-card, #0f172a);
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.05));
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }

        .skeleton-img {
            width: 100%;
            padding-top: 100%;
            background: linear-gradient(90deg, var(--surface-subcard, #090d16) 0%, var(--surface-card, #1e293b) 50%, var(--surface-subcard, #090d16) 100%);
            background-size: 200% 100%;
            animation: skeletonShimmer 1.5s infinite;
        }

        .skeleton-info {
            padding: 8px;
        }

        .skeleton-line {
            height: 10px;
            border-radius: 4px;
            background: linear-gradient(90deg, var(--surface-subcard, #090d16) 0%, var(--surface-card, #1e293b) 50%, var(--surface-subcard, #090d16) 100%);
            background-size: 200% 100%;
            animation: skeletonShimmer 1.5s infinite;
            margin-bottom: 4px;
        }

        @keyframes skeletonShimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Accessibility & Reduced Motion */
        @media (prefers-reduced-motion: reduce) {
            .game-card, .provider-card-pill, .btn-play-action, .game-fav-btn, .game-thumbnail-wrapper img, .game-card::after, .provider-card-pill::after {
                transition: none !important;
                transform: none !important;
                animation: none !important;
            }
            .game-card::after, .provider-card-pill::after {
                display: none !important;
            }
        }

        /* Provider Logo Slider Carousel */
        .provider-slider-container-box {
            width: 100%;
            overflow: hidden;
            position: relative;
            padding: 6px 0;
        }

        .provider-slider-track {
            display: flex;
            gap: 12px;
            width: max-content;
            animation: scroll-providers 30s linear infinite;
        }

        .provider-slider-track:hover {
            animation-play-state: paused;
        }

        @keyframes scroll-providers {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        .provider-slide-item {
            text-decoration: none;
            flex-shrink: 0;
            display: block;
        }

        .provider-slide-inner {
            width: 96px;
            height: 54px;
            background: linear-gradient(145deg, #1e293b, #0f172a);
            border: 1.5px solid rgba(255, 215, 0, 0.25);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px 8px;
            transition: all 0.25s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.4);
            overflow: hidden;
        }

        .provider-slide-inner:hover {
            border-color: #ffd700;
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 20px rgba(255, 215, 0, 0.35);
        }

        .provider-slide-inner img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.5));
        }

        .provider-slide-text {
            font-size: 11px;
            font-weight: 800;
            color: #ffd700;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 82px;
        }

        /* ----------------------------------------------------
           SECURE IN-APP GAME VIEWPORT PLAYER
        ---------------------------------------------------- */
        .game-viewport-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: #000000;
            display: none;
            flex-direction: column;
            overflow: hidden;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
        }

        .game-viewport-overlay.active {
            display: flex;
        }

        .game-viewport-bar {
            height: 48px;
            background: #0f172a;
            border-bottom: 1.5px solid #ffd700;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 12px;
            z-index: 10;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.6);
            flex-shrink: 0;
        }

        .viewport-left {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-viewport-back {
            background: rgba(255, 215, 0, 0.12);
            color: #ffd700;
            border: 1px solid rgba(255, 215, 0, 0.4);
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }

        .btn-viewport-back:hover {
            background: #ffd700;
            color: #0f172a;
        }

        .viewport-game-title {
            font-size: 13px;
            font-weight: 800;
            color: #fff;
            max-width: 160px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .viewport-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .viewport-balance-chip {
            background: rgba(0, 255, 204, 0.1);
            border: 1px solid rgba(0, 255, 204, 0.3);
            border-radius: 12px;
            padding: 3px 8px;
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            font-weight: 800;
            color: #00ffcc;
        }

        .viewport-action-icon {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .viewport-action-icon:hover {
            background: #ffd700;
            color: #000;
        }

        .game-viewport-frame-container {
            flex: 1;
            position: relative;
            width: 100%;
            height: calc(100% - 48px);
            background: #000;
        }

        .game-viewport-iframe {
            width: 100%;
            height: 100%;
            border: none;
            background: #000;
            display: block;
        }

        .viewport-loading-screen {
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 50% 50%, rgba(15, 23, 42, 0.92) 0%, rgba(3, 7, 18, 0.98) 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 50;
            padding: 16px;
            transition: opacity 0.45s cubic-bezier(0.4, 0, 0.2, 1), transform 0.45s ease;
        }

        .viewport-loading-screen.hidden {
            opacity: 0;
            transform: scale(0.96);
            pointer-events: none;
        }

        /* Cyber Gaming Loader Modal & Popup Component Styles */
        .cyber-loader-card {
            background: linear-gradient(160deg, rgba(15, 23, 42, 0.96) 0%, rgba(8, 12, 22, 0.98) 100%);
            border: 1.5px solid rgba(251, 191, 36, 0.45);
            border-radius: 26px;
            width: 100%;
            max-width: 420px;
            padding: 30px 22px 26px;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: 0 25px 65px rgba(0, 0, 0, 0.85),
                        0 0 35px rgba(245, 158, 11, 0.22),
                        inset 0 1px 1px rgba(255, 255, 255, 0.2);
            animation: cyberCardPop 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }

        @keyframes cyberCardPop {
            0% { opacity: 0; transform: scale(0.9) translateY(16px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }

        .cyber-loader-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, transparent, #fbbf24 25%, #38bdf8 50%, #ec4899 75%, transparent);
            animation: cyberScanline 3s linear infinite;
        }

        @keyframes cyberScanline {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .cyber-card-ambient {
            position: absolute;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 190px;
            height: 190px;
            background: radial-gradient(circle, rgba(251, 191, 36, 0.25) 0%, rgba(56, 189, 248, 0.12) 50%, transparent 70%);
            border-radius: 50%;
            filter: blur(28px);
            pointer-events: none;
            z-index: 0;
            animation: ambientPulse 4s ease-in-out infinite alternate;
        }

        @keyframes ambientPulse {
            0% { transform: translateX(-50%) scale(0.9); opacity: 0.6; }
            100% { transform: translateX(-50%) scale(1.2); opacity: 1; }
        }

        /* Modern Concentric Orbital Reactor */
        .cyber-reactor-wrapper {
            position: relative;
            width: 92px;
            height: 92px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
        }

        .cyber-ring-outer {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2px dashed rgba(251, 191, 36, 0.5);
            animation: spinClockwise 6s linear infinite;
        }

        .cyber-ring-middle {
            position: absolute;
            inset: 9px;
            border-radius: 50%;
            border: 2.5px solid transparent;
            border-top-color: #38bdf8;
            border-right-color: #a855f7;
            animation: spinCounterClockwise 1.6s cubic-bezier(0.5, 0, 0.5, 1) infinite;
            filter: drop-shadow(0 0 6px rgba(56, 189, 248, 0.7));
        }

        .cyber-ring-inner {
            position: absolute;
            inset: 18px;
            border-radius: 50%;
            border: 2px solid transparent;
            border-bottom-color: #ffd700;
            border-left-color: #f97316;
            animation: spinClockwise 1.2s linear infinite;
        }

        .cyber-reactor-core {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fbbf24 0%, #ea580c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #000;
            font-size: 20px;
            box-shadow: 0 0 22px rgba(251, 191, 36, 0.85), inset 0 2px 4px rgba(255, 255, 255, 0.6);
            animation: coreBreathe 1.8s ease-in-out infinite alternate;
            z-index: 2;
        }

        @keyframes spinClockwise { to { transform: rotate(360deg); } }
        @keyframes spinCounterClockwise { to { transform: rotate(-360deg); } }
        @keyframes coreBreathe {
            0% { transform: scale(0.92); box-shadow: 0 0 12px rgba(251, 191, 36, 0.6); }
            100% { transform: scale(1.08); box-shadow: 0 0 26px rgba(251, 191, 36, 0.95); }
        }

        .cyber-loader-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(56, 189, 248, 0.12);
            border: 1px solid rgba(56, 189, 248, 0.35);
            padding: 3px 12px;
            border-radius: 20px;
            color: #38bdf8;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 8px;
            z-index: 1;
            position: relative;
        }

        .cyber-pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background-color: #38bdf8;
            box-shadow: 0 0 8px #38bdf8;
            animation: pulseDot 1.4s infinite ease-in-out alternate;
        }

        @keyframes pulseDot {
            0% { transform: scale(0.8); opacity: 0.5; }
            100% { transform: scale(1.3); opacity: 1; }
        }

        .cyber-game-title {
            font-size: 19px;
            font-weight: 900;
            line-height: 1.3;
            margin-bottom: 6px;
            background: linear-gradient(135deg, #ffffff 10%, #fde047 60%, #f59e0b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 6px rgba(245, 158, 11, 0.35));
            word-break: break-word;
            z-index: 1;
            position: relative;
        }

        .cyber-status-box {
            min-height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 6px 0 16px;
            padding: 0 10px;
            z-index: 1;
            position: relative;
        }

        .cyber-status-text {
            color: #cbd5e1;
            font-size: 12.5px;
            line-height: 1.5;
            display: flex;
            align-items: center;
            gap: 7px;
            justify-content: center;
            animation: statusSlideIn 0.35s ease-out forwards;
        }

        @keyframes statusSlideIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .cyber-progress-wrapper {
            background: rgba(15, 23, 42, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 999px;
            height: 6px;
            width: 100%;
            overflow: hidden;
            position: relative;
            margin-bottom: 14px;
            z-index: 1;
        }

        .cyber-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #f59e0b 0%, #fbbf24 50%, #38bdf8 100%);
            border-radius: 999px;
            width: 35%;
            box-shadow: 0 0 12px rgba(251, 191, 36, 0.7);
            transition: width 0.35s ease-out;
            position: relative;
        }

        .cyber-progress-bar::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.7), transparent);
            animation: cyberBarShimmer 1.5s infinite;
        }

        @keyframes cyberBarShimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .cyber-security-badges {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            font-size: 11px;
            color: #64748b;
            font-weight: 600;
            z-index: 1;
            position: relative;
        }

        .cyber-security-badges span {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .cyber-security-badges i { color: #10b981; }

        .cyber-error-container {
            padding-top: 10px;
            z-index: 1;
            position: relative;
        }

        .cyber-error-icon-box {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: rgba(239, 68, 68, 0.15);
            border: 1.5px solid rgba(239, 68, 68, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: #ef4444;
            margin: 0 auto 16px;
            box-shadow: 0 0 20px rgba(239, 68, 68, 0.35);
        }

        .cyber-error-title {
            color: #f87171;
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 6px;
        }

        .cyber-error-msg {
            color: #cbd5e1;
            font-size: 12px;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .cyber-error-buttons-row {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .cyber-btn-secondary {
            padding: 10px 20px;
            background: #1e293b;
            color: #fff;
            border: 1px solid #475569;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.2s;
        }

        .cyber-btn-secondary:hover { background: #334155; }

        .cyber-btn-primary {
            padding: 10px 20px;
            background: linear-gradient(135deg, #ff8008, #ffc837);
            color: #000;
            border: none;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(255, 128, 8, 0.4);
            transition: transform 0.2s;
        }

        .cyber-btn-primary:hover { transform: scale(1.04); }

        .cyber-btn-deposit {
            padding: 10px 20px;
            background: linear-gradient(135deg, #10b981, #34d399);
            color: #000;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 800;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
            transition: transform 0.2s;
        }

        .cyber-btn-deposit:hover { transform: scale(1.04); }

        /* Referral Section */
        .referral-section {
            background-color: #121212;
            padding: 15px 12px;
            border-top: 2px solid #333;
            text-align: center;
        }

        .referral-title {
            font-size: 16px;
            font-weight: bold;
            color: #ffcc00;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .referral-banner-box {
            width: 100%;
            height: 130px;
            background: #222;
            border: 2px dashed #ff007f;
            border-radius: 10px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            cursor: pointer;
        }

        .referral-banner-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .referral-details {
            font-size: 11px;
            color: #ddd;
            line-height: 1.6;
            text-align: justify;
        }

        /* Company Details & Trust Section */
        .company-about-section {
            background-color: #111111;
            padding: 15px 12px;
            border-top: 2px solid #ffcc00;
            text-align: center;
        }

        .company-title {
            font-size: 15px;
            font-weight: bold;
            color: #ffd700;
            margin-bottom: 6px;
        }

        .company-desc {
            font-size: 11px;
            color: #ccc;
            line-height: 1.5;
            margin-bottom: 10px;
        }

        .trust-badges {
            display: flex;
            justify-content: center;
            gap: 15px;
            font-size: 12px;
            color: #00ffcc;
            font-weight: bold;
            align-items: center;
        }

        /* Modal Overlay */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(5px);
            z-index: 2000;
            justify-content: center; align-items: center;
        }

        @keyframes modal3dPop {
            0% {
                opacity: 0;
                transform: perspective(800px) rotateX(10deg) scale(0.92) translateY(20px);
            }
            100% {
                opacity: 1;
                transform: perspective(800px) rotateX(0deg) scale(1) translateY(0);
            }
        }

        .modal-content-card {
            background: var(--surface-card, #1e293b);
            border: 2px solid var(--border-subtle, #ffd700);
            border-radius: 18px;
            padding: 25px;
            width: 90%;
            max-width: 400px;
            box-shadow: var(--card-shadow, 0 14px 40px rgba(0, 0, 0, 0.7));
            position: relative;
            color: var(--text-main, #fff);
            animation: modal3dPop 0.28s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }

        .modal-close-btn {
            position: absolute;
            top: 12px;
            right: 15px;
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 24px;
            cursor: pointer;
            transition: transform 0.2s ease, color 0.2s ease;
        }

        .modal-close-btn:hover {
            transform: rotate(90deg) scale(1.1);
            color: #ef4444;
        }

        /* Floating Support Button */
        .floating-support-btn {
            position: fixed;
            bottom: 85px;
            right: 15px;
            background: linear-gradient(135deg, #ff007f 0%, #7928ca 100%);
            color: #fff;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(255, 0, 127, 0.4), inset 0 1px 2px rgba(255, 255, 255, 0.4);
            cursor: pointer;
            z-index: 101;
            border: 2px solid #ffd700;
            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease;
            text-decoration: none;
        }

        .floating-support-btn:hover {
            transform: scale(1.12) translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 0, 127, 0.65), inset 0 2px 4px rgba(255, 255, 255, 0.6);
        }

        /* Bottom Fixed 3D Premium Footer */
        .bottom-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: var(--surface-card, #1a1a1a);
            border-top: 1.5px solid var(--border-subtle, #333);
            display: flex;
            align-items: center;
            justify-content: space-around;
            padding: 8px 6px;
            z-index: 100;
            box-shadow: var(--card-shadow, 0 -4px 14px rgba(0, 0, 0, 0.4));
            transition: background-color 0.25s ease, border-color 0.25s ease;
        }

        .footer-item {
            background: var(--surface-subcard, #2b2b2b);
            border: 1px solid var(--border-subtle, #444);
            color: var(--text-muted, #ccc);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex: 1;
            margin: 0 4px;
            padding: 6px 0;
            border-radius: 12px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 0 2px 6px rgba(0,0,0,0.3);
        }

        .footer-item:hover {
            transform: translateY(-2px);
            color: var(--brand-primary, #ffd700);
            box-shadow: 0 4px 10px rgba(0,0,0,0.4);
        }

        .footer-item svg {
            margin-bottom: 2px;
            transition: transform 0.2s ease;
        }

        .footer-item:hover svg {
            transform: scale(1.1);
        }

        .footer-item.active {
            background: linear-gradient(135deg, var(--brand-secondary, #ff8008) 0%, var(--brand-primary, #ffc837) 100%);
            color: #000;
            border-color: #fff;
            transform: translateY(-5px) scale(1.06);
            box-shadow: 0 6px 18px rgba(255, 200, 55, 0.5), inset 0 1px 2px rgba(255, 255, 255, 0.5);
        }

        .footer-item:active {
            transform: translateY(0px) scale(0.95);
        }

        .footer-item-login {
            background: linear-gradient(135deg, #ff8008 0%, #ffc837 100%);
            color: #000;
            border-color: #ffd700;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(255, 128, 8, 0.4);
        }

        .footer-item-register {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #fff;
            border-color: #34d399;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.4);
        }

        /* Custom SweetAlert2 Dark & Gold Styling */
        .swal2-popup.swal2-dark-popup {
            background: #1e293b !important;
            color: #fff !important;
            border: 2px solid #ffd700 !important;
            border-radius: 16px !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.8) !important;
        }
        .swal2-title {
            color: #ffd700 !important;
            font-size: 20px !important;
        }
        .swal2-html-container {
            color: #e2e8f0 !important;
            font-size: 14px !important;
        }
        .swal2-confirm.swal2-styled {
            background: linear-gradient(135deg, #ff8008, #ffc837) !important;
            color: #000 !important;
            font-weight: bold !important;
            border-radius: 8px !important;
            box-shadow: 0 4px 10px rgba(255, 215, 0, 0.3) !important;
        }

        /* ----------------------------------------------------
           Mobile & Small Screen Responsiveness Enhancements
        ---------------------------------------------------- */
        @media (max-width: 640px) {
            body {
                padding-bottom: 74px;
            }

            .top-banner {
                padding: 6px 10px;
                font-size: 12px;
                gap: 6px;
            }

            .top-banner-left {
                gap: 6px;
                overflow: hidden;
            }

            .top-banner-left span {
                font-size: 11px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 170px;
            }

            .download-btn-top {
                padding: 4px 8px;
                font-size: 10.5px;
                flex-shrink: 0;
            }

            .navbar {
                padding: 8px 10px;
                min-height: 52px;
            }

            .logo {
                font-size: 17px;
                padding: 2px 7px;
                max-width: 130px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .balance-box-3d {
                padding: 2px 3px 2px 7px;
                border-radius: 9999px;
                gap: 5px;
                max-width: 135px;
            }

            .balance-amount {
                font-size: 10px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .deposit-add-btn {
                width: 16px;
                height: 16px;
                min-width: 16px;
                min-height: 16px;
                font-size: 10px;
                flex-shrink: 0;
            }

            .hero-section {
                padding: 8px 8px;
            }

            .slider-container {
                height: 135px;
                border-radius: 12px;
            }

            .categories {
                padding: 8px 6px;
                gap: 6px;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
            }

            .categories::-webkit-scrollbar {
                display: none;
            }

            .category-item {
                min-width: 62px;
                height: 54px;
                font-size: 10px;
                border-radius: 8px;
            }

            .game-section {
                padding: 10px 8px;
            }

            .game-grid-container {
                grid-template-columns: repeat(4, 1fr);
                gap: 6px;
            }

            .game-card {
                border-radius: 10px;
            }

            .game-name {
                font-size: 10px;
                line-height: 1.2;
            }

            /* Mobile Provider Showcase Grid */
            .providers-showcase-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 6px;
            }

            .provider-card-pill {
                padding: 8px 4px;
                border-radius: 10px;
            }

            .provider-card-pill .provider-logo-container {
                height: 36px;
                margin-bottom: 4px;
            }

            .provider-card-pill img {
                max-height: 30px;
                max-width: 85%;
            }

            .provider-title {
                font-size: 10.5px;
                line-height: 1.15;
            }

            .provider-count {
                font-size: 9px;
                margin-top: 2px;
            }

            .modal-content-card {
                padding: 18px 14px;
                width: 94%;
                border-radius: 14px;
            }

            .floating-support-btn {
                bottom: 78px;
                right: 10px;
                width: 44px;
                height: 44px;
            }

            .floating-support-btn svg {
                width: 22px;
                height: 22px;
            }

            .bottom-footer {
                padding: 6px 3px;
                padding-bottom: max(6px, env(safe-area-inset-bottom));
            }

            .footer-item {
                margin: 0 2px;
                padding: 5px 0;
                font-size: 9.5px;
                border-radius: 9px;
            }

            .footer-item svg {
                width: 19px;
                height: 19px;
            }
        }

        @media (max-width: 375px) {
            .logo {
                font-size: 15px;
                padding: 1px 5px;
                max-width: 105px;
            }

            .top-banner-left span {
                max-width: 120px;
            }

            .balance-box-3d {
                padding: 2px 2.5px 2px 6px;
                border-radius: 9999px;
                gap: 4px;
                max-width: 115px;
            }

            .balance-amount {
                font-size: 9px;
            }

            .providers-showcase-grid {
                gap: 5px;
            }

            .provider-card-pill {
                padding: 6px 3px;
            }

            .provider-card-pill .provider-logo-container {
                height: 32px;
            }

            .provider-card-pill img {
                max-height: 26px;
            }

            .provider-title {
                font-size: 9.5px;
            }

            .provider-count {
                font-size: 8.5px;
            }

            .footer-item span {
                font-size: 8.5px;
            }
        }

        /* PWA Floating Banner & Modal Styles */
        .pwa-floating-banner {
            position: fixed;
            bottom: 74px;
            left: 50%;
            transform: translateX(-50%);
            width: calc(100% - 20px);
            max-width: 450px;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.96), rgba(7, 11, 25, 0.98));
            border: 1.5px solid #ffd700;
            border-radius: 16px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.8), 0 0 15px rgba(255, 215, 0, 0.25);
            backdrop-filter: blur(10px);
            z-index: 10000;
            animation: pwaSlideUp 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes pwaSlideUp {
            from { opacity: 0; transform: translate(-50%, 30px); }
            to { opacity: 1; transform: translate(-50%, 0); }
        }

        .pwa-banner-content {
            display: flex;
            align-items: center;
            gap: 10px;
            overflow: hidden;
        }

        .pwa-banner-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1.5px solid #ffd700;
            box-shadow: 0 2px 8px rgba(0,0,0,0.5);
            flex-shrink: 0;
        }

        .pwa-banner-title {
            font-size: 13px;
            font-weight: 800;
            color: #ffd700;
            line-height: 1.2;
        }

        .pwa-banner-sub {
            font-size: 10.5px;
            color: #94a3b8;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pwa-banner-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .pwa-install-btn {
            background: linear-gradient(135deg, #ff8008 0%, #ffc837 100%);
            color: #000;
            border: none;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(255, 200, 55, 0.4);
            transition: transform 0.2s;
        }

        .pwa-install-btn:hover {
            transform: scale(1.05);
        }

        .pwa-close-btn {
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 20px;
            cursor: pointer;
            padding: 0 4px;
        }

        .pwa-modal-card {
            max-width: 440px !important;
        }

        .pwa-modal-logo-wrap {
            width: 64px;
            height: 64px;
            margin: 0 auto;
            border-radius: 16px;
            background: linear-gradient(135deg, #1e293b, #0f172a);
            border: 2px solid #ffd700;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(255, 215, 0, 0.3);
        }

        .pwa-modal-logo {
            width: 52px;
            height: 52px;
            border-radius: 12px;
        }

        .pwa-features-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 14px;
        }

        .pwa-feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 10px;
            border-radius: 12px;
        }

        .pwa-feature-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .pwa-feature-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #f8fafc;
        }

        .pwa-feature-desc {
            font-size: 11px;
            color: #94a3b8;
        }

        .pwa-modal-install-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #ff8008 0%, #ffc837 100%);
            color: #000;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(255, 200, 55, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .pwa-modal-install-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 200, 55, 0.6);
        }
    </style>
</head>

<body>

    <!-- SweetAlert2 Automatic Pop-up Alerts -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            @if(session('success'))
                Swal.fire({
                    icon: 'success',
                    title: '{{ session("locale", "bn") == "bn" ? "সফল!" : "Success!" }}',
                    text: @json(session('success')),
                    timer: 2500,
                    showConfirmButton: false,
                    customClass: {
                        popup: 'swal2-dark-popup'
                    }
                });
            @endif

            @if(session('error'))
                Swal.fire({
                    icon: 'error',
                    title: '{{ session("locale", "bn") == "bn" ? "ত্রুটি!" : "Error!" }}',
                    text: @json(session('error')),
                    timer: 3000,
                    showConfirmButton: false,
                    customClass: {
                        popup: 'swal2-dark-popup'
                    }
                });
            @endif

            @if(session('warning'))
                Swal.fire({
                    icon: 'warning',
                    title: '{{ session("locale", "bn") == "bn" ? "সতর্কতা!" : "Warning!" }}',
                    text: @json(session('warning')),
                    timer: 3000,
                    showConfirmButton: false,
                    customClass: {
                        popup: 'swal2-dark-popup'
                    }
                });
            @endif

            @if($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: '{{ session("locale", "bn") == "bn" ? "ভুল তথ্য প্রদান করা হয়েছে!" : "Validation Error!" }}',
                    html: @json(implode('<br>', array_map('e', $errors->all()))),
                    timer: 3500,
                    showConfirmButton: false,
                    customClass: {
                        popup: 'swal2-dark-popup'
                    }
                });
            @endif
        });
    </script>

    <!-- Top App Download Banner -->
    @php
        $topBannerClosedInSession = session('top_app_banner_closed', false);
    @endphp
    <div class="top-banner" id="top-download-banner" @if($topBannerClosedInSession) style="display: none !important;" @endif>
        <div class="top-banner-left">
            <button class="close-btn" onclick="closeBanner()" aria-label="Close"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            <div class="banner-app-icon">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="%23e60073"><path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/></svg>
            </div>
            <span>Download our APP Version now!</span>
        </div>
        <a href="javascript:void(0)" onclick="triggerPwaInstall()" class="download-btn-top">INSTALL APP</a>
    </div>

    <script>
        (function() {
            var isAppInterior = (function() {
                if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) return true;
                if (window.navigator && window.navigator.standalone === true) return true;
                if (/wv|MobileApp|CustomApp|ReactNativeWebView/i.test(navigator.userAgent)) return true;
                if (document.referrer && document.referrer.includes('android-app://')) return true;
                if (new URLSearchParams(window.location.search).get('app') === '1' || sessionStorage.getItem('app_is_app') === 'true') return true;
                return false;
            })();
            var serverClosed = @json((bool)$topBannerClosedInSession);
            if (isAppInterior || serverClosed || sessionStorage.getItem('app_top_banner_closed') === 'true') {
                var b = document.getElementById('top-download-banner');
                if (b) { b.style.display = 'none'; }
            } else {
                sessionStorage.removeItem('app_top_banner_closed');
            }
        })();
    </script>


    <!-- Navbar -->
    <div class="navbar">
        <div class="menu-icon" onclick="toggleSidebar()">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
        </div>
        <a href="{{ route('home') }}" class="logo">
            @php $siteLogo = \App\Models\Setting::get('site_logo'); @endphp
            @if(!empty($siteLogo))
                <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }}" width="130" height="34" fetchpriority="high">
            @else
                <picture>
                    <source srcset="{{ asset('images/logo.webp') }}" type="image/webp">
                    <img src="{{ asset('images/logo.png') }}" alt="{{ (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }}" width="130" height="34" fetchpriority="high">
                </picture>
            @endif
        </a>
        
        @php
            $headerAuthUser = Auth::guard('player')->user() ?? Auth::user();
            $headerAuthWallet = $headerAuthUser ? (method_exists($headerAuthUser, 'wallet') ? $headerAuthUser->wallet : null) : null;
            $headerUserBalance = 0.00;
            if ($headerAuthUser) {
                $headerUserBalance = (float) ($headerAuthWallet->balance ?? ($headerAuthUser->balance ?? 0.00));
                if ($headerUserBalance == 0.00 && isset($headerAuthUser->username)) {
                    $playerRec = \App\Models\Player::where('username', $headerAuthUser->username)->first();
                    if ($playerRec && (float)$playerRec->balance > 0) {
                        $headerUserBalance = (float)$playerRec->balance;
                    }
                }
            }
        @endphp

        @if($headerAuthUser)
            <a href="{{ route('deposit.index') }}" class="balance-box-3d" id="user-balance-section">
                <span class="balance-amount">৳ {{ number_format($headerUserBalance, 2) }}</span>
                <div class="deposit-add-btn" title="Deposit" aria-label="Deposit">
                    <svg width="10" height="10" viewBox="0 0 10 10" fill="none" stroke="#000000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;margin:auto;">
                        <line x1="5" y1="2" x2="5" y2="8"></line>
                        <line x1="2" y1="5" x2="8" y2="5"></line>
                    </svg>
                </div>
            </a>
        @else
            <button onclick="openLoginModal()" class="balance-box-3d" style="background: linear-gradient(135deg, #ff8008, #ffc837); color: #000; border-color: #ffd700; cursor:pointer;">
                <span class="balance-amount" style="color:#000;">LOGIN / REGISTER</span>
            </button>
        @endif
    </div>

    <!-- Slide-out Sidebar Overlay & Menu -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    <div class="sidebar" id="sidebarMenu">
        <div class="sidebar-header">
            <span>{{ $siteName }} Menu</span>
            <button class="sidebar-close" onclick="toggleSidebar()" aria-label="Close"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="sidebar-menu-list">
            <a href="{{ route('referral.index') }}" class="sidebar-item-affiliate">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                <span>{{ session('locale', 'bn') == 'bn' ? 'রেফার' : 'Referral' }}</span>
            </a>

            @if($headerAuthUser)
                @if((method_exists($headerAuthUser, 'isAgent') && $headerAuthUser->isAgent()) || (method_exists($headerAuthUser, 'isAdmin') && $headerAuthUser->isAdmin()))
                    <a href="{{ route('agent.dashboard') }}" class="sidebar-item-affiliate" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: #fff; border-color: #60a5fa; margin-top: 5px;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>
                        <span>{{ session('locale', 'bn') == 'bn' ? 'এজেন্ট পোর্টালে যান' : 'Agent Portal' }}</span>
                    </a>
                @endif

                @if(method_exists($headerAuthUser, 'isAdmin') && $headerAuthUser->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="sidebar-item-affiliate" style="background: linear-gradient(135deg, #ec4899 0%, #831843 100%); color: #fff; border-color: #f472b6; margin-top: 5px;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58c.18-.14.23-.41.12-.61l-1.92-3.32c-.12-.22-.37-.29-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54c-.04-.24-.24-.41-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96c-.22-.08-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.07.62-.07.94s.02.64.07.94l-2.03 1.58c-.18.14-.23.41-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.5c-1.93 0-3.5-1.57-3.5-3.5s1.57-3.5 3.5-3.5 3.5 1.57 3.5 3.5-1.57 3.5-3.5 3.5z"/></svg>
                        <span>{{ session('locale', 'bn') == 'bn' ? 'এডমিন সিএমএস' : 'Admin CMS' }}</span>
                    </a>
                @endif
            @else
                <a href="{{ route('register.page') }}" class="sidebar-item-affiliate" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%); color: #fff; border-color: #34d399; margin-top: 5px;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                    <span>{{ session('locale', 'bn') == 'bn' ? 'নতুন একাউন্ট খুলুন' : 'Register Account' }}</span>
                </a>
            @endif

            <!-- Dynamic Sidebar Promotional Banners (Module 2) -->
            <div class="sidebar-admin-images">
                @php
                    $activeSidebarBanners = isset($sidebarBanners) && count($sidebarBanners) > 0 
                        ? $sidebarBanners 
                        : \App\Models\Banner::where('type', 'sidebar')->where('is_active', true)->orderBy('sort_order', 'asc')->take(3)->get();
                @endphp

                @forelse($activeSidebarBanners as $sBanner)
                    <a href="{{ $sBanner->target_url ?: '#' }}" class="sidebar-banner-slot" title="{{ $sBanner->title }}">
                        <img src="{{ asset($sBanner->image_url) }}" alt="{{ $sBanner->title }}">
                    </a>
                @empty
                    <div class="sidebar-banner-slot"><img src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='260' height='65'><rect width='260' height='65' fill='%231e293b'/><text x='50%' y='55%' font-size='14' font-weight='bold' fill='%23ffd700' text-anchor='middle' dominant-baseline='middle'>PROMO BANNER 1</text></svg>" alt="Banner 1"></div>
                    <div class="sidebar-banner-slot"><img src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='260' height='65'><rect width='260' height='65' fill='%230f172a'/><text x='50%' y='55%' font-size='14' font-weight='bold' fill='%2300ffcc' text-anchor='middle' dominant-baseline='middle'>PROMO BANNER 2</text></svg>" alt="Banner 2"></div>
                    <div class="sidebar-banner-slot"><img src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='260' height='65'><rect width='260' height='65' fill='%23334155'/><text x='50%' y='55%' font-size='14' font-weight='bold' fill='%23ff007f' text-anchor='middle' dominant-baseline='middle'>PROMO BANNER 3</text></svg>" alt="Banner 3"></div>
                @endforelse
            </div>

            <!-- Game Categories Section -->
            @php
                $sidebarCategories = \App\Models\GameCategory::where('is_active', true)->orderBy('sort_order', 'asc')->get();
            @endphp
            @if($sidebarCategories->count() > 0)
                <div class="sidebar-categories-section">
                    <div class="sidebar-categories-header">
                        <div class="sidebar-categories-title">
                            <i class="fa-solid fa-shapes text-amber-400"></i>
                            <span>{{ session('locale', 'bn') == 'bn' ? 'গেম ক্যাটাগরি' : 'Game Categories' }}</span>
                        </div>
                        <span class="sidebar-categories-badge">{{ $sidebarCategories->count() }}</span>
                    </div>

                    <div class="sidebar-categories-grid">
                        @foreach($sidebarCategories as $cat)
                            <a href="{{ url('/?category=' . $cat->key) }}" class="sidebar-cat-card" onclick="handleSidebarCategorySelect(event, '{{ $cat->key }}')" title="{{ session('locale', 'bn') == 'bn' ? $cat->name_bn : $cat->name_en }}">
                                <div class="sidebar-cat-icon">
                                    {!! \App\Support\IconSanitizer::clean($cat?->icon, '<i class="fa-solid fa-gamepad text-amber-400"></i>') !!}
                                </div>
                                <div class="sidebar-cat-name-box">
                                    <span class="sidebar-cat-name">{{ session('locale', 'bn') == 'bn' ? $cat->name_bn : $cat->name_en }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Theme Mode Switcher in Sidebar -->
        <div class="theme-switch-box" style="padding: 10px; background: rgba(0, 0, 0, 0.4); border-top: 1px solid rgba(255, 255, 255, 0.1);">
            <div style="font-size: 11px; color: #94a3b8; text-align: center; margin-bottom: 6px; font-weight: bold; display: flex; align-items: center; justify-content: center; gap: 4px;">
                <i class="fa-solid fa-wand-magic-sparkles text-amber-400"></i>
                <span>থিম মোড / Theme Mode</span>
            </div>
            <div style="display: flex; gap: 4px;">
                <button type="button" onclick="setPlayerTheme('default')" data-theme-mode="default" class="theme-mode-btn flex-1 py-1.5 px-1 rounded-lg text-[11px] font-bold transition flex items-center justify-center gap-1">
                    <i class="fa-solid fa-palette text-[9px]"></i>
                    <span>Default</span>
                </button>
                <button type="button" onclick="setPlayerTheme('dark')" data-theme-mode="dark" class="theme-mode-btn flex-1 py-1.5 px-1 rounded-lg text-[11px] font-bold transition flex items-center justify-center gap-1">
                    <i class="fa-solid fa-moon text-[9px]"></i>
                    <span>Dark</span>
                </button>
                <button type="button" onclick="setPlayerTheme('light')" data-theme-mode="light" class="theme-mode-btn flex-1 py-1.5 px-1 rounded-lg text-[11px] font-bold transition flex items-center justify-center gap-1">
                    <i class="fa-solid fa-sun text-[9px]"></i>
                    <span>Light</span>
                </button>
            </div>
        </div>

        <!-- Language Switcher -->
        <div class="lang-switch-box">
            <div class="lang-switch-title">ভাষা পরিবর্তন / Change Language</div>
            <div class="lang-btn-group">
                <a href="{{ route('lang.switch', 'bn') }}" class="lang-btn {{ session('locale', 'bn') == 'bn' ? 'active' : '' }}">বাংলা</a>
                <a href="{{ route('lang.switch', 'en') }}" class="lang-btn {{ session('locale', 'bn') == 'en' ? 'active' : '' }}">English</a>
            </div>
        </div>
    </div>

    <!-- Main Content Body -->
    @yield('content')

    <!-- Global Reusable Login Modal -->
    <div id="globalLoginModal" class="modal-overlay">
        <div class="modal-content-card">
            <button class="modal-close-btn" onclick="closeLoginModal()" aria-label="Close"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            <h3 style="color:#ffd700; text-align:center; margin-bottom:15px; font-size:20px;">লগইন করুন / Login</h3>
            <form action="{{ route('profile.login') }}" method="POST">
                @csrf
                <div style="margin-bottom:12px;">
                    <label style="font-size:12px; color:#94a3b8; display:block; margin-bottom:4px;">ইউজারনেম / নম্বর / Username</label>
                    <input type="text" name="username" placeholder="Username / Phone" required style="width:100%; padding:11px; background:#0f172a; border:1px solid #334155; color:#fff; border-radius:8px;">
                </div>
                <div style="margin-bottom:15px;">
                    <label style="font-size:12px; color:#94a3b8; display:block; margin-bottom:4px;">পাসওয়ার্ড / Password</label>
                    <div style="position:relative;">
                        <input type="password" id="globalLoginPasswordInput" name="password" placeholder="••••••••" required style="width:100%; padding:11px 40px 11px 11px; background:#0f172a; border:1px solid #334155; color:#fff; border-radius:8px; outline:none; font-size:14px;">
                        <button type="button" onclick="togglePasswordVisibility('globalLoginPasswordInput', this)" title="Show/Hide Password" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px; display:flex; align-items:center; justify-content:center;">
                            <svg class="eye-open" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="eye-closed" style="display:none;" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" style="width:100%; padding:12px; background:linear-gradient(135deg, #ff8008, #ffc837); color:#000; border:none; border-radius:8px; font-weight:bold; font-size:15px; cursor:pointer;">প্রবেশ করুন</button>
            </form>
            <div style="text-align:center; margin-top:15px; font-size:13px; color:#94a3b8;">
                একাউন্ট নেই? <a href="{{ route('register.page') }}" style="color:#ffd700; font-weight:bold; text-decoration:none;">রেজিস্ট্রেশন করুন</a>
            </div>
        </div>
    </div>

    <!-- Floating Customer Support Button (SVG Vector Headset) -->
    <a href="{{ \App\Models\Setting::get('live_support_url', 'https://t.me/your_live_support_link') }}" target="_blank" class="floating-support-btn" title="Live Support">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="#ffffff"><path d="M12 1c-4.97 0-9 4.03-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7c0-4.97-4.03-9-9-9z"/></svg>
    </a>

    <!-- Bottom Fixed 3D Navigation Bar with Vector SVG Icons -->
    <div class="bottom-footer">
        <a href="{{ route('home') }}" class="footer-item {{ request()->routeIs('home') ? 'active' : '' }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
            <span>{{ session('locale', 'bn') == 'bn' ? 'হোম' : 'Home' }}</span>
        </a>
        <a href="{{ route('promotions.index') }}" class="footer-item {{ request()->routeIs('promotions.index') ? 'active' : '' }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M20 6h-3.17c.42-.56.67-1.25.67-2 0-1.66-1.34-3-3-3-1.42 0-2.6 1.01-2.92 2.37L11.5 3.5 10.92 1.37C10.6 1.01 9.42 0 8 0 6.34 0 5 1.34 5 3c0 .75.25 1.44.67 2H2.01v4h1.01v11c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V9h1V6zM14.5 3c.83 0 1.5.67 1.5 1.5S15.33 6 14.5 6s-1.5-.67-1.5-1.5S13.67 3 14.5 3zM8 3c.83 0 1.5.67 1.5 1.5S8.83 6 8 6s-1.5-.67-1.5-1.5S7.17 3 8 3zm11 17H5V9h14v11z"/></svg>
            <span>{{ session('locale', 'bn') == 'bn' ? 'প্রমোশন' : 'Promotions' }}</span>
        </a>
        @auth
            <a href="{{ route('deposit.index') }}" class="footer-item {{ request()->routeIs('deposit.index') ? 'active' : '' }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
                <span>{{ session('locale', 'bn') == 'bn' ? 'আমানত' : 'Deposit' }}</span>
            </a>
            <a href="{{ route('withdraw.index') }}" class="footer-item {{ request()->routeIs('withdraw.index') ? 'active' : '' }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 14h-2v-1c-1.66 0-3-1.34-3-3h2c0 .55.45 1 1 1h2c.55 0 1-.45 1-1s-.45-1-1-1h-2c-1.66 0-3-1.34-3-3s1.34-3 3-3v-1h2v1c1.66 0 3 1.34 3 3h-2c0-.55-.45-1-1-1h-2c-.55 0-1 .45-1 1s.45 1 1 1h2c1.66 0 3 1.34 3 3s-1.34 3-3 3v1z"/></svg>
                <span>{{ session('locale', 'bn') == 'bn' ? 'উইথড্র' : 'Withdraw' }}</span>
            </a>
            <a href="{{ route('profile.index') }}" class="footer-item {{ request()->routeIs('profile.index') ? 'active' : '' }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                <span>{{ session('locale', 'bn') == 'bn' ? 'প্রোফাইল' : 'Profile' }}</span>
            </a>
        @else
            <a href="javascript:void(0)" onclick="openLoginModal()" class="footer-item footer-item-login">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M11 7L9.6 8.4l2.6 2.6H2v2h10.2l-2.6 2.6L11 17l5-5-5-5zm9 12H11v2h9c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-9v2h9v14z"/></svg>
                <span>{{ session('locale', 'bn') == 'bn' ? 'লগইন' : 'Login' }}</span>
            </a>
            <a href="{{ route('register.page') }}" class="footer-item footer-item-register {{ request()->routeIs('register.page') ? 'active' : '' }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                <span>{{ session('locale', 'bn') == 'bn' ? 'রেজিস্ট্রেশন' : 'Register' }}</span>
            </a>
            <a href="{{ route('referral.index') }}" class="footer-item">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                <span>{{ session('locale', 'bn') == 'bn' ? 'রেফার' : 'Referral' }}</span>
            </a>
        @endauth
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        function handleSidebarCategorySelect(event, catKey) {
            toggleSidebar();
            if (window.location.pathname === '/' || window.location.pathname === '/home') {
                if (typeof selectCategoryTab === 'function') {
                    if (event) event.preventDefault();
                    selectCategoryTab(catKey);
                    setTimeout(function() {
                        const navEl = document.getElementById('category-nav-section') || document.getElementById('categoryContentShelf') || document.getElementById('hotCategoryShelvesGroup');
                        if (navEl) navEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        const pill = document.querySelector(`.category-pill[data-category-key="${catKey}"]`);
                        if (pill) pill.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                    }, 100);
                    if (window.history && window.history.pushState) {
                        window.history.pushState(null, '', '/?category=' + encodeURIComponent(catKey));
                    }
                }
            }
        }

        function closeBanner() {
            const banner = document.getElementById('top-download-banner');
            if (banner) {
                banner.style.display = 'none';
            }
            sessionStorage.setItem('app_top_banner_closed', 'true');
            fetch('{{ route("banner.close") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            }).catch(function(err) {});
        }


        function openLoginModal() {
            document.getElementById('globalLoginModal').style.display = 'flex';
        }

        function closeLoginModal() {
            document.getElementById('globalLoginModal').style.display = 'none';
        }

        // ----------------------------------------------------
        // DYNAMIC PLAYER THEME SWITCHER (DEFAULT / DARK / LIGHT)
        // ----------------------------------------------------
        function setPlayerTheme(mode) {
            if (typeof window.setPlayerTheme === 'function') {
                window.setPlayerTheme(mode, true);
            }
        }

        // ----------------------------------------------------
        // HIGH PERFORMANCE 3D PARALLAX & TILT ENGINE (EVENT DELEGATION)
        // ----------------------------------------------------
        (function init3DCardTiltEngine() {
            var isHoverDevice = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
            var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!isHoverDevice || prefersReducedMotion) return;

            var MAX_TILT_DEG = 9;
            var PERSPECTIVE_PX = 800;
            var currentActiveCard = null;
            var bounds = null;
            var rafId = null;

            function resetActiveCard(card) {
                if (!card) return;
                card.classList.remove('is-tilting');
                card.classList.add('is-resetting');
                card.style.transform = 'perspective(' + PERSPECTIVE_PX + 'px) rotateX(0deg) rotateY(0deg) translateY(0px) scale3d(1, 1, 1)';
                setTimeout(function() {
                    card.classList.remove('is-resetting');
                    card.style.transform = '';
                }, 400);
            }

            document.addEventListener('mousemove', function(e) {
                var card = e.target.closest ? e.target.closest('.game-card, .provider-card-pill') : null;

                if (currentActiveCard && currentActiveCard !== card) {
                    resetActiveCard(currentActiveCard);
                    currentActiveCard = null;
                    bounds = null;
                    if (rafId) cancelAnimationFrame(rafId);
                }

                if (!card) return;

                if (currentActiveCard !== card) {
                    currentActiveCard = card;
                    bounds = card.getBoundingClientRect();
                    card.classList.remove('is-resetting');
                    card.classList.add('is-tilting');

                    if (!card.querySelector('.card-3d-glare')) {
                        var glare = document.createElement('div');
                        glare.className = 'card-3d-glare';
                        card.appendChild(glare);
                    }
                }

                if (!bounds) bounds = card.getBoundingClientRect();
                var mouseX = e.clientX - bounds.left;
                var mouseY = e.clientY - bounds.top;

                var percentX = Math.max(0, Math.min(1, mouseX / bounds.width));
                var percentY = Math.max(0, Math.min(1, mouseY / bounds.height));

                var tiltY = (percentX - 0.5) * (MAX_TILT_DEG * 2);
                var tiltX = (0.5 - percentY) * (MAX_TILT_DEG * 2);

                card.style.setProperty('--glare-x', (percentX * 100).toFixed(1) + '%');
                card.style.setProperty('--glare-y', (percentY * 100).toFixed(1) + '%');

                if (rafId) cancelAnimationFrame(rafId);
                rafId = requestAnimationFrame(function() {
                    card.style.transform = 'perspective(' + PERSPECTIVE_PX + 'px) rotateX(' + tiltX.toFixed(2) + 'deg) rotateY(' + tiltY.toFixed(2) + 'deg) translateY(-4px) scale3d(1.02, 1.02, 1.02)';
                });
            }, { passive: true });

            document.addEventListener('mouseleave', function() {
                if (currentActiveCard) {
                    resetActiveCard(currentActiveCard);
                    currentActiveCard = null;
                    bounds = null;
                    if (rafId) cancelAnimationFrame(rafId);
                }
            }, { passive: true });

            function adjustTickerSpeed() {
                var tickers = document.querySelectorAll('.ticker-content');
                tickers.forEach(function(ticker) {
                    var totalDistance = ticker.scrollWidth;
                    if (totalDistance > 0) {
                        var pixelsPerSecond = 22;
                        var calculatedDuration = Math.max(30, Math.round(totalDistance / pixelsPerSecond));
                        ticker.style.animationDuration = calculatedDuration + 's';
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', adjustTickerSpeed);
            } else {
                adjustTickerSpeed();
            }

            window.addEventListener('resize', adjustTickerSpeed, { passive: true });
            window.addEventListener('load', adjustTickerSpeed, { passive: true });
        })();
    </script>

    <!-- Progressive Web App (PWA) Floating Quick Banner -->
    <div id="pwaFloatingBanner" class="pwa-floating-banner" style="display: none;">
        <div class="pwa-banner-content">
            <img src="{{ asset('images/pwa-icon-192.png') }}" alt="{{ \App\Models\Setting::get("site_name") ?: config("app.name", "Platform") }} App" class="pwa-banner-icon">
            <div class="pwa-banner-text">
                <div class="pwa-banner-title">{{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} Official App</div>
                <div class="pwa-banner-sub">{{ session('locale', 'bn') == 'bn' ? 'ইনস্ট্যান্ট প্লে ও হাই-স্পিড গেমিং' : 'Instant Play & High-Speed Gaming' }}</div>
            </div>
        </div>
        <div class="pwa-banner-actions">
            <button onclick="triggerPwaInstall()" class="pwa-install-btn">
                <i class="fa-solid fa-download"></i> {{ session('locale', 'bn') == 'bn' ? 'ইন্সটল' : 'Install' }}
            </button>
            <button onclick="dismissPwaBanner()" class="pwa-close-btn">&times;</button>
        </div>
    </div>

    <!-- Progressive Web App (PWA) Interactive Install Modal -->
    <div id="pwaInstallModal" class="modal-overlay" style="display: none;">
        <div class="modal-content-card pwa-modal-card">
            <button class="modal-close-btn" onclick="closePwaModal()">&times;</button>
            <div style="text-align: center; margin-bottom: 12px;">
                <div class="pwa-modal-logo-wrap">
                    <img src="{{ asset('images/pwa-icon-192.png') }}" alt="{{ \App\Models\Setting::get("site_name") ?: config("app.name", "Platform") }} App" class="pwa-modal-logo">
                </div>
                <h3 style="color:#ffd700; margin-top: 10px; font-size: 20px; font-weight: 800;">{{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} Web App (PWA)</h3>
                <p style="color:#94a3b8; font-size: 12.5px; margin-top: 4px;">{{ session('locale', 'bn') == 'bn' ? 'ব্রাউজার ছাড়াই অফিশিয়াল ওয়েব অ্যাপ ইন্সটল করুন' : 'Install official web app directly to your device home screen' }}</p>
            </div>

            <div class="pwa-features-list">
                <div class="pwa-feature-item">
                    <div class="pwa-feature-icon" style="background: rgba(255,215,0,0.15); color: #ffd700;">
                        <i class="fa-solid fa-bolt"></i>
                    </div>
                    <div>
                        <div class="pwa-feature-title">{{ session('locale', 'bn') == 'bn' ? 'অতি দ্রুত লোডিং ও ক্যাশিং' : 'Ultra Fast Speed' }}</div>
                        <div class="pwa-feature-desc">{{ session('locale', 'bn') == 'bn' ? 'ল্যাগ ছাড়াই ২৫০০+ ক্যাসিনো ও স্পোর্টস গেম খেলুন' : '60FPS gaming & smooth performance without browser delays' }}</div>
                    </div>
                </div>
                <div class="pwa-feature-item">
                    <div class="pwa-feature-icon" style="background: rgba(16,185,129,0.15); color: #10b981;">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div>
                        <div class="pwa-feature-title">{{ session('locale', 'bn') == 'bn' ? '১০০% নিরাপদ ও এনক্রিপ্টেড' : '100% Secure & Encrypted' }}</div>
                        <div class="pwa-feature-desc">{{ session('locale', 'bn') == 'bn' ? 'ডিপোজিট ও ক্যাশআউট সর্বোচ্চ প্রটেক্টেড' : 'End-to-end encrypted financial transactions' }}</div>
                    </div>
                </div>
                <div class="pwa-feature-item">
                    <div class="pwa-feature-icon" style="background: rgba(0,255,204,0.15); color: #00ffcc;">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                    </div>
                    <div>
                        <div class="pwa-feature-title">{{ session('locale', 'bn') == 'bn' ? 'হোম স্ক্রিন শর্টকাট' : 'One-Tap Access' }}</div>
                        <div class="pwa-feature-desc">{{ session('locale', 'bn') == 'bn' ? 'এক ক্লিকেই অ্যাপে ইনস্ট্যান্ট প্রবেশ করুন' : 'Launch directly from your mobile/desktop home screen' }}</div>
                    </div>
                </div>
            </div>

            <!-- iOS Instructions Block -->
            <div id="pwaIosGuide" style="display: none; background: rgba(255, 215, 0, 0.08); border: 1.5px dashed #ffd700; border-radius: 12px; padding: 12px; margin-top: 14px;">
                <div style="font-weight: bold; color: #ffd700; font-size: 13px; margin-bottom: 6px; text-align: center;">
                    <i class="fa-brands fa-apple"></i> iOS / iPhone-এ ইন্সটল করার নিয়ম:
                </div>
                <ol style="font-size: 12px; color: #e2e8f0; padding-left: 18px; line-height: 1.6;">
                    <li>সাফারি ব্রাউজারের নিচে <strong>শেয়ার (Share)</strong> আইকনে <i class="fa-solid fa-arrow-up-from-bracket" style="color:#60a5fa;"></i> ট্যাপ করুন।</li>
                    <li>নিচে স্ক্রোল করে <strong>"Add to Home Screen"</strong> (হোম স্ক্রিনে যোগ করুন) <i class="fa-solid fa-square-plus" style="color:#34d399;"></i> সিলেক্ট করুন।</li>
                    <li>উপরে ডানে <strong>Add</strong> বাটনে প্রেস করুন।</li>
                </ol>
            </div>

            <!-- Install Action Button -->
            <div style="margin-top: 16px;">
                <button id="pwaInstallActionButton" onclick="executePwaInstall()" class="pwa-modal-install-btn">
                    <i class="fa-solid fa-download"></i> {{ session('locale', 'bn') == 'bn' ? 'এখনই ইন্সটল করুন (Install App)' : 'Install App Now' }}
                </button>
            </div>
        </div>
    </div>

    <!-- PWA Service Worker & Prompt Logic -->
    <script>
        let deferredPwaPrompt = null;

        // Register Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('{{ asset('sw.js') }}')
                    .then(function(registration) {
                        console.log('PWA Service Worker registered successfully with scope:', registration.scope);
                    })
                    .catch(function(error) {
                        console.warn('PWA Service Worker registration warning:', error);
                    });
            });
        }

        // Online & Offline Network State Change Listener
        function handleNetworkStatusChange(isOnline) {
            if (typeof Swal !== 'undefined') {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                    customClass: { popup: 'swal2-dark-popup' }
                });
                if (isOnline) {
                    Toast.fire({
                        icon: 'success',
                        title: '{{ session("locale", "bn") == "bn" ? "ইন্টারনেট পুনঃসংযুক্ত হয়েছে" : "Internet Reconnected" }}'
                    });
                } else {
                    Toast.fire({
                        icon: 'warning',
                        title: '{{ session("locale", "bn") == "bn" ? "আপনার ইন্টারনেট সংযোগ বিচ্ছিন্ন" : "You are currently offline" }}'
                    });
                }
            }
        }
        window.addEventListener('online', function() { handleNetworkStatusChange(true); });
        window.addEventListener('offline', function() { handleNetworkStatusChange(false); });

        // Capture beforeinstallprompt event
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPwaPrompt = e;
            
            // Show floating PWA banner if not dismissed by user
            if (!localStorage.getItem('app_pwa_banner_dismissed') && !isPwaStandalone()) {
                setTimeout(function() {
                    const banner = document.getElementById('pwaFloatingBanner');
                    if (banner) {
                        banner.style.display = 'flex';
                    }
                }, 1500);
            }
        });

        // Check standalone display mode
        function isPwaStandalone() {
            return (window.matchMedia('(display-mode: standalone)').matches) || (window.navigator.standalone === true);
        }

        // Global trigger callable from any button
        window.triggerPwaInstall = function() {
            if (isPwaStandalone()) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: '{{ session("locale", "bn") == "bn" ? "অ্যাপ সক্রিয় রয়েছে" : "App Installed" }}',
                        text: @json(session("locale", "bn") == "bn" ? ("আপনি ইতিমধ্যেই " . $siteName . " অফিশিয়াল অ্যাপ ব্যবহার করছেন!") : ("You are already using the official " . $siteName . " Web App!")),
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('App is already installed!');
                }
                return;
            }

            const modal = document.getElementById('pwaInstallModal');
            if (modal) {
                modal.style.display = 'flex';
            }

            // Check iOS device
            const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
            const iosGuide = document.getElementById('pwaIosGuide');
            const installBtn = document.getElementById('pwaInstallActionButton');

            if (isIos) {
                if (iosGuide) iosGuide.style.display = 'block';
                if (installBtn) installBtn.style.display = 'none';
            } else {
                if (iosGuide) iosGuide.style.display = 'none';
                if (installBtn) installBtn.style.display = 'flex';
            }
        };

        window.executePwaInstall = function() {
            if (deferredPwaPrompt) {
                deferredPwaPrompt.prompt();
                deferredPwaPrompt.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        console.log('User accepted PWA installation');
                        closePwaModal();
                        dismissPwaBanner();
                    }
                    deferredPwaPrompt = null;
                });
            } else {
                // Fallback for direct app download or manual browser prompt
                const downloadUrl = "{{ \App\Models\Setting::get('app_download_url', '') }}";
                if (downloadUrl && downloadUrl !== '#' && downloadUrl !== '') {
                    window.location.href = downloadUrl;
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'info',
                            title: '{{ session("locale", "bn") == "bn" ? "ইন্সটল ইন্সট্রাকশন" : "Install Instructions" }}',
                            text: '{{ session("locale", "bn") == "bn" ? "ব্রাউজার মেনু (⋮) থেকে \"Add to Home screen\" বা \"Install App\" বাটনে ক্লিক করুন।" : "Open browser menu (⋮) and select \"Add to Home screen\" or \"Install App\"." }}',
                            customClass: { popup: 'swal2-dark-popup' }
                        });
                    } else {
                        alert('Open browser menu (⋮) and select "Add to Home Screen"');
                    }
                }
            }
        };

        window.closePwaModal = function() {
            const modal = document.getElementById('pwaInstallModal');
            if (modal) {
                modal.style.display = 'none';
            }
        };

        window.dismissPwaBanner = function() {
            const banner = document.getElementById('pwaFloatingBanner');
            if (banner) {
                banner.style.display = 'none';
            }
            localStorage.setItem('app_pwa_banner_dismissed', 'true');
        };

        window.togglePasswordVisibility = function(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            const eyeOpen = btn.querySelector('.eye-open');
            const eyeClosed = btn.querySelector('.eye-closed');
            if (eyeOpen && eyeClosed) {
                eyeOpen.style.display = isPassword ? 'none' : 'block';
                eyeClosed.style.display = isPassword ? 'block' : 'none';
                btn.style.color = isPassword ? '#38bdf8' : '#94a3b8';
            }
        };

        window.addEventListener('appinstalled', () => {
            deferredPwaPrompt = null;
            dismissPwaBanner();
            closePwaModal();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: '{{ session("locale", "bn") == "bn" ? "অভিনন্দন!" : "Congratulations!" }}',
                    text: @json(session("locale", "bn") == "bn" ? ($siteName . " অ্যাপ সফলভাবে আপনার ডিভাইসে ইন্সটল হয়েছে!") : ($siteName . " App has been successfully installed on your device!")),
                    customClass: { popup: 'swal2-dark-popup' }
                });
            }
        });
    </script>
    @include('partials.daily_free_spin')
    @include('partials.csrf_guard')
    @stack('scripts')
</body>
</html>
