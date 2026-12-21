@extends('layouts.app')

@section('content')
<style>
    /* Hero Image Slider Specific Styling */
    .hero-image-slide {
        position: relative;
        width: 100%;
        height: 100%;
        text-decoration: none;
        display: block;
    }

    .hero-slide-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .hero-slide-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: linear-gradient(180deg, transparent 0%, rgba(0, 0, 0, 0.85) 100%);
        padding: 12px 14px 8px;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .hero-slide-title {
        font-size: 14px;
        font-weight: 800;
        color: #ffd700;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.8);
        line-height: 1.2;
    }

    .hero-slide-subtitle {
        font-size: 11px;
        font-weight: 600;
        color: #00ffcc;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.8);
    }

    /* Footer-Above Banner Slider (Module 3) */
    .footer-slider-container {
        position: relative;
        width: 100%;
        height: 140px;
        overflow: hidden;
        border-radius: 14px;
        background-color: #0a0a0a;
        border: 2px solid #ffd700;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.4);
        margin-bottom: 12px;
    }

    .footer-slide {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        transition: opacity 0.7s ease-in-out;
        display: block;
        text-decoration: none;
    }

    .footer-slide.active {
        opacity: 1;
        z-index: 2;
    }

    .footer-slide img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .footer-slider-dots {
        position: absolute;
        bottom: 8px;
        left: 0;
        right: 0;
        display: flex;
        justify-content: center;
        gap: 6px;
        z-index: 5;
    }

    .footer-dot {
        width: 7px;
        height: 7px;
        background-color: rgba(255, 255, 255, 0.6);
        border-radius: 50%;
        transition: all 0.3s ease;
    }

    .footer-dot.active {
        background-color: #ffd700;
        width: 18px;
        border-radius: 4px;
    }

    @media (max-width: 640px) {
        .footer-slider-container {
            height: 110px;
            border-radius: 10px;
            margin-bottom: 8px;
        }
        .hero-slide-overlay {
            padding: 8px 10px 6px;
        }
        .hero-slide-title {
            font-size: 12px;
        }
        .hero-slide-subtitle {
            font-size: 9.5px;
        }
    }

    /* Game Providers Logo Auto-Scrolling Slider (Continuous Smooth Marquee) */
    .providers-marquee-wrapper {
        position: relative;
        width: 100%;
        overflow: hidden;
        padding: 8px 0;
        mask-image: linear-gradient(to right, transparent, black 6%, black 94%, transparent);
        -webkit-mask-image: linear-gradient(to right, transparent, black 6%, black 94%, transparent);
    }

    .providers-marquee-track {
        display: flex;
        width: max-content;
        gap: 12px;
        animation: marqueeScroll 40s linear infinite;
        will-change: transform;
    }

    .providers-marquee-track:hover {
        animation-play-state: paused;
    }

    @keyframes marqueeScroll {
        0% {
            transform: translateX(0);
        }
        100% {
            transform: translateX(-50%);
        }
    }

    .provider-logo-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 125px;
        height: 48px;
        padding: 6px 16px;
        background: var(--surface-card, rgba(15, 23, 42, 0.85));
        border: 1px solid var(--border-subtle, rgba(255, 215, 0, 0.2));
        border-radius: 12px;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        flex-shrink: 0;
        cursor: pointer;
    }

    .provider-logo-pill:hover {
        transform: translateY(-2px);
        border-color: var(--brand-primary, #ffd700);
        box-shadow: 0 6px 18px rgba(255, 215, 0, 0.25);
        background: var(--surface-subcard, rgba(30, 41, 59, 0.95));
    }

    .provider-logo-img {
        max-height: 28px;
        max-width: 85px;
        object-fit: contain;
        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.6));
        transition: transform 0.25s ease;
    }

    .provider-logo-pill:hover .provider-logo-img {
        transform: scale(1.06);
    }

    .provider-logo-name {
        font-size: 12px;
        font-weight: 800;
        color: var(--text-main, #f8fafc);
        letter-spacing: 0.3px;
        white-space: nowrap;
    }

    @media (max-width: 640px) {
        .provider-logo-pill {
            min-width: 105px;
            height: 42px;
            padding: 5px 12px;
            border-radius: 10px;
        }
        .provider-logo-img {
            max-height: 22px;
            max-width: 70px;
        }
        .provider-logo-name {
            font-size: 11px;
        }
        .providers-marquee-track {
            gap: 8px;
            animation-duration: 28s;
        }
    }

    /* ==========================================================================
       PROFESSIONAL GAME CARD STYLING & SYNCHRONIZED WAVE ANIMATIONS
       ========================================================================== */
    .game-card {
        background: linear-gradient(145deg, #131b2e 0%, #090e1a 100%);
        border: 1px solid rgba(255, 215, 0, 0.22);
        border-radius: 14px;
        overflow: hidden;
        position: relative;
        cursor: pointer;
        user-select: none;
        display: flex;
        flex-direction: column;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4), inset 0 1px 1px rgba(255, 255, 255, 0.12);
        /* GPU Hardware Layer Promotion & Paint Isolation (Smooth 60fps scrolling) */
        contain: paint;
        isolation: isolate;
        transform: translateZ(0);
        -webkit-mask-image: -webkit-radial-gradient(white, black);
        touch-action: manipulation;
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    }

    /* ==========================================================================
       SYNCHRONIZED SMOOTH WHITE SHINING ANIMATION (PING-PONG)
       Compositor-only hardware acceleration (Zero CPU paint)
       ========================================================================== */
    .game-card::after {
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

    /* Card Hover State - High Intensity Highlight */
    .game-card:hover {
        transform: translateY(-5px) scale(1.02);
        border-color: #ffd700;
        box-shadow: 0 14px 28px rgba(0, 0, 0, 0.7), 
                    0 0 20px rgba(255, 215, 0, 0.45), 
                    inset 0 1px 3px rgba(255, 255, 255, 0.4);
        z-index: 10;
    }

    .game-card:hover::after {
        opacity: 1;
        animation: cardHoverShimmer 0.75s cubic-bezier(0.4, 0, 0.2, 1) forwards;
    }

    .game-thumbnail-wrapper {
        position: relative;
        width: 100%;
        padding-top: 100%;
        overflow: hidden;
        background: #080c18;
        border-radius: 13px 13px 0 0;
    }

    .game-thumbnail-wrapper img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.35s ease;
        display: block;
    }

    @media (hover: hover) and (pointer: fine) {
        .game-card:hover .game-thumbnail-wrapper img {
            transform: scale(1.08);
        }
    }

    /* ========================================================
       LIVE BURNING FLAME FIRE ANIMATION FOR HOT GAME ICON
       Zero-Repaint GPU Compositor Execution
    ======================================================== */
    .game-badge-hot, .hot-badge-card {
        position: absolute;
        top: 6px;
        left: 6px;
        background: linear-gradient(135deg, #b91c1c 0%, #ea580c 40%, #f59e0b 80%, #fbbf24 100%);
        color: #ffffff;
        font-size: 9px;
        font-weight: 900;
        padding: 2.5px 8px;
        border-radius: 20px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 0 8px rgba(239, 68, 68, 0.85), 0 0 16px rgba(245, 158, 11, 0.6), inset 0 1px 2px rgba(255, 255, 255, 0.6);
        z-index: 7;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transform: translateZ(0);
        animation: liveFireBadge 1.8s ease-in-out infinite alternate;
        text-shadow: 0 0 4px #ffea00, 0 1px 2px rgba(0, 0, 0, 0.7);
        border: 1px solid rgba(254, 240, 138, 0.4);
        will-change: transform;
    }

    .game-badge-hot i,
    .game-badge-hot svg,
    .game-badge-hot .fa-fire,
    .hot-badge-card i,
    .hot-badge-card svg,
    .hot-badge-card .fa-fire {
        display: inline-block;
        color: #fff7b2;
        transform-origin: 50% 90%;
        filter: drop-shadow(0 0 3px #ffffff) drop-shadow(0 -2px 5px #ff6600) drop-shadow(0 -5px 9px #ff0000);
        animation: liveFireFlame 1.2s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite;
        will-change: transform;
        transform: translateZ(0);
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

    /* Bottom Info Section */
    .game-info-bottom {
        padding: 8px 10px;
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.9) 0%, rgba(9, 14, 26, 0.98) 100%);
        border-top: 1px solid rgba(255, 255, 255, 0.05);
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .game-name {
        font-size: 12px;
        font-weight: 800;
        color: #ffffff;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        letter-spacing: 0.2px;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.8);
    }

    .game-card:hover .game-name {
        color: #ffd700;
    }

    .game-provider-tag {
        font-size: 9.5px;
        font-weight: 700;
        color: #fbbf24;
        opacity: 0.85;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Play Action Button Glow */
    .btn-play-action {
        background: linear-gradient(135deg, #ffd700 0%, #ff9900 100%) !important;
        color: #000 !important;
        font-size: 11px !important;
        font-weight: 900 !important;
        padding: 7px 18px !important;
        border-radius: 20px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.6px !important;
        box-shadow: 0 6px 18px rgba(255, 153, 0, 0.7), inset 0 1px 2px rgba(255, 255, 255, 0.5) !important;
        border: none !important;
        cursor: pointer !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease !important;
    }

    .btn-play-action:hover {
        transform: scale(1.08) !important;
        box-shadow: 0 8px 22px rgba(255, 215, 0, 0.9), inset 0 1px 2px rgba(255, 255, 255, 0.7) !important;
    }
</style>

    <!-- Hero Section / Dashboard Image Slider Carousel (Module 1) -->
    <div class="hero-section">
        <div class="slider-container" id="hero-slider-box">
            @if(isset($sliders) && count($sliders) > 0)
                @foreach($sliders as $index => $slide)
                    <div class="slide {{ $index == 0 ? 'active' : '' }}">
                        <a href="{{ $slide->link_url ?: '#' }}" class="hero-image-slide">
                            @php
                                $sliderWebp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $slide->image_url);
                                $hasSliderWebp = file_exists(public_path($sliderWebp));
                            @endphp
                            @if($hasSliderWebp)
                                <picture>
                                    <source srcset="{{ asset($sliderWebp) }}" type="image/webp">
                                    <img src="{{ asset($slide->image_url) }}" alt="{{ $slide->title_bn ?: $slide->title_en }}" data-title-bn="{{ $slide->title_bn }}" data-title-en="{{ $slide->title_en }}" class="hero-slide-img" {{ $index == 0 ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' }} width="1200" height="396">
                                </picture>
                            @else
                                <img src="{{ asset($slide->image_url) }}" alt="{{ $slide->title_bn ?: $slide->title_en }}" data-title-bn="{{ $slide->title_bn }}" data-title-en="{{ $slide->title_en }}" class="hero-slide-img" {{ $index == 0 ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' }} width="1200" height="396">
                            @endif
                        </a>
                    </div>
                @endforeach
            @else
                <div class="slide active">
                    <div class="banner-content banner-1">
                        <div class="banner-brand">{{ \App\Models\Setting::get("site_name") ?: config("app.name", "Platform") }}</div>
                        <div class="banner-title">{{ ($locale ?? 'bn') == 'bn' ? '১০০% স্বাগতম বোনাস' : '100% Welcome Bonus' }}</div>
                        <div class="banner-sub">{{ ($locale ?? 'bn') == 'bn' ? '২৪/৭ লাইভ ক্যাসিনো ও দ্রুত ক্যাশআউট' : '24/7 Live Casino' }}</div>
                    </div>
                </div>
            @endif
        </div>
        <div class="slider-dots" id="hero-dots-container">
            @if(isset($sliders) && count($sliders) > 0)
                @foreach($sliders as $index => $slide)
                    <div class="dot {{ $index == 0 ? 'active' : '' }}" onclick="goToHeroSlide({{ $index }})"></div>
                @endforeach
            @endif
        </div>
    </div>

    <!-- Ticker Notification Bar (Pro Design) -->
    <div class="ticker-wrapper">
        <div class="ticker-bar">
            <div class="ticker-live-badge">
                <span class="ticker-live-pulse"></span>
                <i class="fa-solid fa-bullhorn text-slate-950"></i>
                <span>{{ ($locale ?? 'bn') == 'bn' ? 'নোটিশ' : 'NOTICE' }}</span>
            </div>
            <div class="ticker-container">
                <div class="ticker-content">
                    @if(isset($announcements) && count($announcements) > 0)
                        @foreach($announcements as $ann)
                            <span class="ticker-item"><i class="fa-solid fa-volume-high text-amber-400 mr-1.5"></i>{{ ($locale ?? 'bn') == 'bn' ? ($ann->text_bn ?? $ann->text_en) : ($ann->text_en ?? $ann->text_bn) }}</span>
                            <span class="ticker-separator">✦</span>
                        @endforeach
                        @foreach($announcements as $ann)
                            <span class="ticker-item"><i class="fa-solid fa-volume-high text-amber-400 mr-1.5"></i>{{ ($locale ?? 'bn') == 'bn' ? ($ann->text_bn ?? $ann->text_en) : ($ann->text_en ?? $ann->text_bn) }}</span>
                            @if(!$loop->last) <span class="ticker-separator">✦</span> @endif
                        @endforeach
                    @elseif(isset($announcement) && $announcement)
                        <span class="ticker-item"><i class="fa-solid fa-volume-high text-amber-400 mr-1.5"></i>{{ ($locale ?? 'bn') == 'bn' ? ($announcement->text_bn ?? '') : ($announcement->text_en ?? '') }}</span>
                    @else
                        <span class="ticker-item"><i class="fa-solid fa-volume-high text-amber-400 mr-1.5"></i>{{ ($locale ?? 'bn') == 'bn' ? '{{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }}-এ স্বাগতম! সেরা গেমিং অভিজ্ঞতা, সর্বোচ্চ নিরাপত্তা ও ২৪/৭ লাইভ সাপোর্ট উপভোগ করুন।' : 'Welcome to {{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }}! Enjoy premium gaming, 24/7 support & instant cashout.' }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 1. GAME CATEGORIES (9 Ordered Categories) -->
    <div class="categories-nav-wrapper" id="category-nav-section">
        <div class="categories-scroll-container" id="category-menu">
            @if(isset($categories) && count($categories) > 0)
                @foreach($categories as $index => $cat)
                    <div class="category-pill {{ $index == 0 ? 'active' : '' }}" 
                         data-category-key="{{ $cat->key }}"
                         data-display-mode="{{ $cat->display_mode }}"
                         onclick="selectCategoryTab('{{ $cat->key }}', this)">
                        {!! \App\Support\IconSanitizer::clean($cat?->icon) !!}
                        <span>{{ ($locale ?? 'bn') == 'bn' ? ($cat->name_bn ?? $cat->name_en) : $cat->name_en }}</span>
                    </div>
                @endforeach
            @endif
        </div>
    </div>


    <!-- Provider Logo Selector Bar (Compact Logo Chips under Category) -->
    <div class="provider-logo-selector-wrapper" id="provider-selector-section" style="background:var(--bg-main, #0b1329); padding:10px 12px; border-bottom:1px solid var(--border-subtle, rgba(255,255,255,0.06));">
        <div class="provider-logo-scroll-row" style="display:flex; gap:10px; overflow-x:auto; scrollbar-width:none; padding-bottom:4px; align-items:center;">
            <!-- ALL Providers Pill -->
            <button type="button" 
               class="provider-logo-item active" 
               data-brand-id="all"
               onclick="selectProviderTab('all', this)"
               style="background:none; border:none; padding:0; cursor:pointer; flex-shrink:0; display:block;" 
               title="All Providers">
                <div class="provider-logo-box" style="width:72px; min-width:72px; height:48px; flex-shrink:0; background:var(--surface-card, #1e293b); border:1.5px solid var(--brand-primary, #ffd700); border-radius:10px; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:4px; box-shadow:0 0 12px rgba(255,215,0,0.5); transition:all 0.2s;">
                    <i class="fa-solid fa-cubes text-amber-400 text-sm"></i>
                    <span style="font-size:9.5px; font-weight:800; color:var(--brand-primary, #ffd700); margin-top:2px;">ALL</span>
                </div>
            </button>

            <!-- Supported Provider Logos -->
            @if(isset($providers) && count($providers) > 0)
                @foreach($providers as $prov)
                    <button type="button" 
                       class="provider-logo-item" 
                       data-brand-id="{{ $prov->brand_id }}"
                       data-provider-name="{{ $prov->name }}"
                       onclick="selectProviderTab('{{ $prov->brand_id }}', this)"
                       style="background:none; border:none; padding:0; cursor:pointer; flex-shrink:0; display:block;" 
                       title="{{ $prov->name }}">
                        <div class="provider-logo-box" style="width:78px; min-width:78px; height:48px; flex-shrink:0; background:var(--surface-card, #1e293b); border:1.5px solid var(--border-subtle, rgba(255,255,255,0.1)); border-radius:10px; display:flex; align-items:center; justify-content:center; padding:4px; transition:all 0.2s; overflow:hidden;">
                            @if(!empty($prov->logo))
                                <img src="{{ $prov->logo }}" alt="{{ $prov->name }}" style="max-width:100%; max-height:100%; object-fit:contain; filter:drop-shadow(0 2px 4px rgba(0,0,0,0.5));" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                <div style="display:none; font-size:10px; font-weight:800; color:var(--text-muted, #cbd5e1); text-align:center; line-height:1.1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:70px;">
                                    {{ $prov->name }}
                                </div>
                            @else
                                <div style="font-size:10px; font-weight:800; color:var(--text-muted, #cbd5e1); text-align:center; line-height:1.1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:70px;">
                                    {{ $prov->name }}
                                </div>
                            @endif
                        </div>
                    </button>
                @endforeach
            @endif
        </div>
    </div>

    <!-- Active Provider Filter Banner (Hidden by default) -->
    <span class="sr-only"><i class="fa-solid fa-magnifying-glass"></i></span>
    <div id="activeProviderBanner" style="display:none; background:var(--surface-card, #1e293b); color:var(--text-main, #fff); padding:8px 12px; border-bottom:1px solid var(--border-subtle, rgba(255,215,0,0.3)); align-items:center; justify-content:space-between;">
        <span class="text-xs text-amber-400 font-bold flex items-center gap-1.5">
            <i class="fa-solid fa-filter"></i>
            <span id="activeProviderText">Filtering by Studio</span>
        </span>
        <button onclick="clearProviderFilter()" class="text-[11px] bg-rose-500/20 text-rose-400 border border-rose-500/30 px-2 py-0.5 rounded-md font-bold hover:bg-rose-500 hover:text-white transition">
            {{ ($locale ?? 'bn') == 'bn' ? 'মুছুন ✕' : 'Clear ✕' }}
        </button>
    </div>

    <!-- 2. DYNAMIC CATEGORY CONTENT SECTION -->
    <div class="game-section-shelf" id="categoryContentShelf">
        <div class="shelf-header">
            <div class="shelf-title" id="activeCategoryTitle">
                @php
                    $firstCat = $categories->first();
                @endphp
                {!! \App\Support\IconSanitizer::clean($firstCat?->icon, '<i class="fa-solid fa-gamepad text-amber-400"></i>') !!}
                <span>{{ ($locale ?? 'bn') == 'bn' ? ($firstCat->name_bn ?? 'গেম লাইব্রেরি') : ($firstCat->name_en ?? 'Games Library') }}</span>
            </div>
            <span class="text-[10px] text-emerald-400 font-bold" id="categoryItemsCounter">Explore</span>
        </div>

        <!-- Database Loaded Category Views (Active when NO provider is selected) -->
        <div id="categoryViewsContainer">
            @if(isset($categories) && count($categories) > 0)
                @foreach($categories as $cIdx => $cat)
                    <div class="category-panel-view" id="cat-view-{{ $cat->key }}" style="{{ $cIdx == 0 ? 'display:block;' : 'display:none;' }}">
                        @php
                            $catGames = ($cat->key === 'hot' && isset($featuredGames)) ? $featuredGames : $cat->games;
                        @endphp
                        @if(count($catGames) > 0)
                            <div class="game-grid-container">
                                @foreach($catGames as $game)
                                    @php
                                        $isFav = in_array($game->id, $favoriteIds ?? []);
                                    @endphp
                                    <div class="game-card game-item-card" data-category="{{ $cat->key }}" data-game-id="{{ $game->id }}" data-game-name="{{ strtolower($game->name) }}" data-brand-id="{{ $game->brand_id }}">
                                        <div class="game-thumbnail-wrapper" onclick="launchGame({{ $game->id }}, '{{ addslashes($game->name) }}')">
                                            <img src="{{ asset($game->thumbnail) }}" alt="{{ $game->name }}" loading="lazy" decoding="async" onerror="this.src='{{ asset('images/game-placeholder.jpg') }}'" width="120" height="120">
                                            @if(($cat->key ?? '') === 'hot' && $game->is_hot)
                                                <span class="game-badge-hot">
                                                    <i class="fa-solid fa-fire text-[7px]"></i> HOT
                                                </span>
                                            @endif
                                            <div class="game-hover-overlay">
                                                <button class="btn-play-action">
                                                    <i class="fa-solid fa-play text-[9px]"></i> PLAY
                                                </button>
                                            </div>
                                        </div>
                                        <button class="game-fav-btn {{ $isFav ? 'active' : '' }}" onclick="toggleFavoriteGame({{ $game->id }}, this)" title="Add to favorites">
                                            <i class="fa-solid fa-heart" style="color: {{ $isFav ? '#ef4444' : 'rgba(255,255,255,0.6)' }};"></i>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div style="text-align:center; padding:40px 20px; background:var(--surface-card, #0f172a); border-radius:12px; border:1px dashed var(--border-subtle, #334155);">
                                <div style="font-size:32px; margin-bottom:6px; color:var(--brand-primary, #fbbf24);"><i class="fa-solid fa-gamepad"></i></div>
                                <div style="color:var(--brand-primary, #ffd700); font-size:13px; font-weight:bold;">{{ ($locale ?? 'bn') == 'bn' ? 'শীঘ্রই নতুন গেম আসছে' : 'Games Coming Soon' }}</div>
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>

        <!-- Dynamic API Games Container (Active when a Provider IS selected) -->
        <div id="apiGamesContainer" style="display:none; padding: 10px 0;">
            <!-- Loading, Empty, or Error State loaded via JS fetch from API -->
        </div>
    </div>

    <!-- 3. FAVORITES SECTION (Authenticated Player's Saved Games) -->
    <div class="game-section-shelf" id="favoritesGamesShelf" style="background:var(--bg-main, #070b18);">
        <div class="shelf-header">
            <div class="shelf-title">
                <i class="fa-solid fa-star text-amber-400"></i>
                <span>{{ ($locale ?? 'bn') == 'bn' ? 'আমার প্রিয় গেম (Favorites)' : 'Favorites' }}</span>
            </div>
            <span class="text-[10px] text-gray-400" id="favCountBadge">{{ count($favoriteIds ?? []) }} {{ ($locale ?? 'bn') == 'bn' ? 'সংরক্ষিত' : 'Saved' }}</span>
        </div>
        <div class="shelf-scroll-row" id="favoritesContainer">
            @if(isset($favoriteGames) && count($favoriteGames) > 0)
                @foreach($favoriteGames as $game)
                    <div class="game-card" data-game-id="{{ $game->id }}" data-game-name="{{ strtolower($game->name) }}" data-brand-id="{{ $game->brand_id }}">
                        <div class="game-thumbnail-wrapper" onclick="launchGame({{ $game->id }}, '{{ addslashes($game->name) }}')">
                            <img src="{{ asset($game->thumbnail) }}" alt="{{ $game->name }}" loading="lazy" decoding="async" onerror="this.src='{{ asset('images/game-placeholder.jpg') }}'" width="120" height="120">
                            <div class="game-hover-overlay">
                                <button class="btn-play-action">
                                    <i class="fa-solid fa-play text-[9px]"></i> PLAY
                                </button>
                            </div>
                        </div>
                        <button class="game-fav-btn active" onclick="toggleFavoriteGame({{ $game->id }}, this)" title="Remove from favorites">
                            <i class="fa-solid fa-heart" style="color:#ef4444;"></i>
                        </button>
                    </div>
                @endforeach
            @else
                <div style="width:100%; text-align:center; padding:30px 15px; background:var(--surface-card, #0f172a); border-radius:12px; border:1px dashed var(--border-subtle, #334155);">
                    <div style="font-size:28px; margin-bottom:4px; color:var(--brand-primary, #fbbf24);"><i class="fa-solid fa-star"></i></div>
                    <div style="color:var(--brand-primary, #ffd700); font-size:13px; font-weight:bold; margin-bottom:3px;">{{ ($locale ?? 'bn') == 'bn' ? 'কোনো প্রিয় গেম নেই' : 'No Favorite Games' }}</div>
                    <div style="color:var(--text-muted, #94a3b8); font-size:11px;">{{ ($locale ?? 'bn') == 'bn' ? 'যেকোনো গেমের হার্ট বাটনে ক্লিক করে প্রিয় তালিকায় যুক্ত করুন।' : 'Click the heart icon on any game card to add it to your favorites.' }}</div>
                </div>
            @endif
        </div>
    </div>

    <!-- 4. POPULAR GAMES SECTION (Admin-Controlled is_popular) -->
    <div class="game-section-shelf" id="popularGamesShelf" style="background:var(--bg-main, #0b1329);">
        <div class="shelf-header">
            <div class="shelf-title">
                <i class="fa-solid fa-crown text-amber-400"></i>
                <span>{{ ($locale ?? 'bn') == 'bn' ? 'জনপ্রিয় গেম (Popular)' : 'Popular Games' }}</span>
            </div>
            <span class="text-[10px] text-amber-400 font-semibold">{{ ($locale ?? 'bn') == 'bn' ? 'টপ চয়েস' : 'Top Choice' }}</span>
        </div>
        <div class="shelf-scroll-row" id="popularGamesContainer">
            @if(isset($popularGames) && count($popularGames) > 0)
                @foreach($popularGames as $game)
                    <div class="game-card" data-game-id="{{ $game->id }}" data-game-name="{{ strtolower($game->name) }}" data-brand-id="{{ $game->brand_id }}">
                        <div class="game-thumbnail-wrapper" onclick="launchGame({{ $game->id }}, '{{ addslashes($game->name) }}')">
                            <img src="{{ asset($game->thumbnail) }}" alt="{{ $game->name }}" loading="lazy" decoding="async" onerror="this.src='{{ asset('images/game-placeholder.jpg') }}'" width="120" height="120">
                            <div class="game-hover-overlay">
                                <span class="hot-badge-card">
                                    <i class="fa-solid fa-fire text-[7px]"></i> POPULAR
                                </span>
                                <button class="btn-play-action">
                                    <i class="fa-solid fa-play text-[9px]"></i> PLAY
                                </button>
                            </div>
                        </div>
                        @php $isFav = in_array($game->id, $favoriteIds ?? []); @endphp
                        <button class="game-fav-btn {{ $isFav ? 'active' : '' }}" onclick="toggleFavoriteGame({{ $game->id }}, this)" title="{{ $isFav ? 'Remove from favorites' : 'Add to favorites' }}">
                            <i class="fa-solid fa-heart" style="color: {{ $isFav ? '#ef4444' : 'rgba(255,255,255,0.6)' }};"></i>
                        </button>
                        
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <!-- 4b. Hot Game Line-by-Line Category Shelves (Slot, Crash, Table, Casino) - ONLY shown when Hot is active -->
    <div id="hotCategoryShelvesGroup" style="display: block;">
        @php
            $targetBladeCategories = ['slots', 'crash', 'table', 'casino'];
        @endphp
        @foreach($targetBladeCategories as $tbCatKey)
            @php
                $targetCat = $categories->first(function($c) use ($tbCatKey) {
                    $k = strtolower($c->key);
                    if ($tbCatKey === 'slots') return $k === 'slots' || $k === 'slot';
                    if ($tbCatKey === 'casino') return $k === 'casino' || $k === 'live_casino' || $k === 'live';
                    return $k === $tbCatKey;
                });
            @endphp
            @if($targetCat && isset($targetCat->games) && count($targetCat->games) > 0)
                <div class="game-section-shelf" id="shelf-cat-{{ $targetCat->key }}" style="background:var(--bg-main, #0b1329);">
                    <div class="shelf-header">
                        <div class="shelf-title">
                            {!! \App\Support\IconSanitizer::clean($targetCat?->icon, '<i class="fa-solid fa-gamepad text-amber-400"></i>') !!}
                            <span>{{ ($locale ?? 'bn') == 'bn' ? ($targetCat->name_bn ?? $targetCat->name_en) : ($targetCat->name_en ?? $targetCat->name_bn) }}</span>
                        </div>
                        <button type="button" onclick="selectCategoryTab('{{ $targetCat->key }}'); window.scrollTo({top: (document.getElementById('category-nav-section')?.offsetTop || 60) - 60, behavior: 'smooth'});" class="shelf-action-btn" style="background:rgba(251,191,36,0.12); border:1px solid rgba(251,191,36,0.3); border-radius:12px; padding:3px 8px; color:var(--brand-primary, #fbbf24); cursor:pointer;">
                            <span>{{ ($locale ?? 'bn') == 'bn' ? 'সি মোর' : 'See More' }}</span>
                            <i class="fa-solid fa-chevron-right" style="font-size:9px;"></i>
                        </button>
                    </div>
                    <div class="shelf-scroll-row">
                        @foreach($targetCat->games as $game)
                            <div class="game-card" data-game-id="{{ $game->id }}" data-game-name="{{ strtolower($game->name) }}" data-brand-id="{{ $game->brand_id }}">
                                <div class="game-thumbnail-wrapper" onclick="launchGame({{ $game->id }}, '{{ addslashes($game->name) }}')">
                                    <img src="{{ asset($game->thumbnail) }}" alt="{{ $game->name }}" loading="lazy" decoding="async" onerror="this.src='{{ asset('images/game-placeholder.jpg') }}'" width="120" height="120">
                                    <div class="game-hover-overlay">
                                        <button class="btn-play-action">
                                            <i class="fa-solid fa-play text-[9px]"></i> PLAY
                                        </button>
                                    </div>
                                </div>
                                @php $isFav = in_array($game->id, $favoriteIds ?? []); @endphp
                                <button class="game-fav-btn {{ $isFav ? 'active' : '' }}" onclick="toggleFavoriteGame({{ $game->id }}, this)" title="{{ $isFav ? 'Remove from favorites' : 'Add to favorites' }}">
                                    <i class="fa-solid fa-heart" style="color: {{ $isFav ? '#ef4444' : 'rgba(255,255,255,0.6)' }};"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <!-- 5. GAME PROVIDERS LOGO SLIDER (Smooth Auto-Scrolling Slider) -->
    <div class="game-section-shelf" id="providersShelf" style="background:var(--bg-main, #070b18);">
        <div class="shelf-header">
            <div class="shelf-title">
                <i class="fa-solid fa-cubes text-purple-400"></i>
                <span>{{ ($locale ?? 'bn') == 'bn' ? 'গেম প্রোভাইডার্স' : 'Game Providers' }}</span>
            </div>
            <a href="{{ route('games.category', ['category' => 'slots']) }}" class="shelf-action-btn">
                <span>{{ ($locale ?? 'bn') == 'bn' ? 'সকল প্রোভাইডার' : 'All Providers' }}</span>
                <i class="fa-solid fa-chevron-right" style="font-size:9px;"></i>
            </a>
        </div>

        @if(isset($providers) && count($providers) > 0)
            <div class="providers-marquee-wrapper">
                <div class="providers-marquee-track">
                    {{-- First Set of Providers --}}
                    @foreach($providers as $prov)
                        <a href="{{ route('games.category', ['category' => 'slots', 'vendor' => $prov->brand_id]) }}" class="provider-logo-pill" title="{{ $prov->name }}">
                            @if(!empty($prov->logo))
                                <img src="{{ $prov->logo }}" alt="{{ $prov->name }}" class="provider-logo-img" loading="lazy" decoding="async" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';">
                                <span class="provider-logo-name" style="display:none;">{{ $prov->name }}</span>
                            @else
                                <span class="provider-logo-name">{{ $prov->name }}</span>
                            @endif
                        </a>
                    @endforeach

                    {{-- Duplicate Set for 100% Seamless Continuous Infinite Auto-Scroll --}}
                    @foreach($providers as $prov)
                        <a href="{{ route('games.category', ['category' => 'slots', 'vendor' => $prov->brand_id]) }}" class="provider-logo-pill" title="{{ $prov->name }}" aria-hidden="true">
                            @if(!empty($prov->logo))
                                <img src="{{ $prov->logo }}" alt="{{ $prov->name }}" class="provider-logo-img" loading="lazy" decoding="async" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';">
                                <span class="provider-logo-name" style="display:none;">{{ $prov->name }}</span>
                            @else
                                <span class="provider-logo-name">{{ $prov->name }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Referral & Homepage Footer-Above Banner Slider (Module 3) -->
    <div class="referral-section">
        <div class="referral-title">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="%23ffd700" class="svg-icon"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            <span>{{ ($locale ?? 'bn') == 'bn' ? 'বিশেষ অফার ও রেফার প্রোগ্রাম' : 'Special Offers & Referral Slider' }}</span>
        </div>

        <!-- Interactive Footer-Above Banner Image Slider (Module 3) -->
        <div class="footer-slider-container" id="footer-slider-box">
            @php
                $activeFooterSliders = isset($footerSliders) && count($footerSliders) > 0 
                    ? $footerSliders 
                    : \App\Models\Banner::where('type', 'footer_slider')->where('is_active', true)->orderBy('sort_order', 'asc')->get();
            @endphp

            @if(count($activeFooterSliders) > 0)
                @foreach($activeFooterSliders as $fIdx => $fSlide)
                    <a href="{{ $fSlide->target_url ?: '#' }}" class="footer-slide {{ $fIdx == 0 ? 'active' : '' }}" title="{{ $fSlide->title }}">
                        <img src="{{ asset($fSlide->image_url) }}" alt="{{ $fSlide->title }}" loading="lazy" decoding="async">
                    </a>
                @endforeach
                <div class="footer-slider-dots">
                    @foreach($activeFooterSliders as $fIdx => $fSlide)
                        <div class="footer-dot {{ $fIdx == 0 ? 'active' : '' }}" onclick="goToFooterSlide({{ $fIdx }})"></div>
                    @endforeach
                </div>
            @else
                <a href="{{ route('register.page') }}" class="footer-slide active">
                    <img src="{{ $referralBanner->image_url ?? 'data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'350\' height=\'130\'><rect width=\'350\' height=\'130\' rx=\'12\' fill=\'%231e1b4b\'/><text x=\'50%\' y=\'45%\' font-size=\'20\' font-weight=\'bold\' fill=\'%23ffd700\' text-anchor=\'middle\' dominant-baseline=\'middle\'>REFER %26 EARN BONUS</text></svg>' }}" alt="Referral Banner">
                </a>
            @endif
        </div>

        <div class="referral-details">
            {{ ($locale ?? 'bn') == 'bn'
                ? 'আমাদের রেফার প্রোগ্রামের মাধ্যমে আপনার বন্ধুদের আমন্ত্রণ জানান এবং প্রতি রেফারে আকর্ষণীয় ক্যাশ বোনাস জিতে নিন। কোনো ডিপোজিট ছাড়াই অতিরিক্ত আয়ের সুবর্ণ সুযোগ! এছাড়া আমাদের ওয়েবসাইটের মাধ্যমে আপনি ঘরে বসেই নিরাপদে সব ধরনের লাইভ খেলা, ক্যাসিনো এবং স্লট গেম উপভোগ করতে পারবেন।'
                : 'Invite your friends through our referral program and win exciting cash bonuses for every referral. A great opportunity for extra income without any deposit!'
            }}
        </div>
    </div>

    <!-- Company Details & Trust Section -->
    <div class="company-about-section">
        <div class="company-title">{{ $companyTitle }}</div>
        <div class="company-desc">{{ $companyDesc }}</div>
        <div class="trust-badges">
            <span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="%2300ffcc" class="svg-icon"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                {{ ($locale ?? 'bn') == 'bn' ? '১০০% নিরাপদ লেনদেন' : '100% Secure Transaction' }}
            </span>
            <span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="%2300ffcc" class="svg-icon"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                {{ ($locale ?? 'bn') == 'bn' ? '২৪/৭ লাইভ সাপোর্ট' : '24/7 Live Support' }}
            </span>
            <span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="%2300ffcc" class="svg-icon"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                {{ ($locale ?? 'bn') == 'bn' ? 'দ্রুত পেমেন্ট' : 'Fast Payment' }}
            </span>
        </div>
    </div>

    <!-- 5. SECURE IN-APP GAME VIEWPORT PLAYER (Same-Domain Experience) -->
    <div id="inappGameViewport" class="game-viewport-overlay">
        <!-- Top Control Bar -->
        <div class="game-viewport-bar">
            <div class="viewport-left">
                <button class="btn-viewport-back" onclick="exitInappGamePlayer()">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>{{ ($locale ?? 'bn') == 'bn' ? 'লবি' : 'Lobby' }}</span>
                </button>
                <div class="viewport-game-title" id="viewportActiveGameTitle">{{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} Game</div>
            </div>
            <div class="viewport-right">
                <div class="viewport-balance-chip" id="viewportPlayerBalanceChip">
                    <i class="fa-solid fa-wallet text-[10px]"></i>
                    <span id="viewportBalanceAmount">৳ 0.00</span>
                </div>
                <button class="viewport-action-icon" onclick="reloadInappGameFrame()" title="Reload Game">
                    <i class="fa-solid fa-rotate-right"></i>
                </button>
                <button class="viewport-action-icon" onclick="openExternalGameWindow()" title="Open in New Tab">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </button>
                <button class="viewport-action-icon" onclick="toggleInappFullscreen()" title="Fullscreen">
                    <i class="fa-solid fa-expand" id="viewportFullscreenIcon"></i>
                </button>
                <button class="viewport-action-icon" style="background:#ef4444;" onclick="exitInappGamePlayer()" title="Exit">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- Game Iframe Container -->
        <div class="game-viewport-frame-container">
            <!-- Loading screen before iframe loads (Auto-hides fallback) -->
            <div id="viewportLoadingScreen" class="viewport-loading-screen" onclick="this.classList.add('hidden')" style="cursor:pointer;" title="Click to dismiss loading overlay">
                <div class="cyber-loader-card">
                    <div class="cyber-card-ambient"></div>
                    <div class="cyber-reactor-wrapper">
                        <div class="cyber-ring-outer"></div>
                        <div class="cyber-ring-middle"></div>
                        <div class="cyber-ring-inner"></div>
                        <div class="cyber-reactor-core">
                            <i class="fa-solid fa-gamepad"></i>
                        </div>
                    </div>
                    <div class="cyber-loader-chip">
                        <span class="cyber-pulse-dot"></span>
                        <span id="viewportServerBadge">HIGH SPEED SERVER</span>
                    </div>
                    <h3 id="viewportLoadingGameName" class="cyber-game-title">গেম চালু হচ্ছে...</h3>
                    <div class="cyber-status-box">
                        <p id="viewportStatusNotice" class="cyber-status-text">
                            <i class="fa-solid fa-bolt" style="color:#fbbf24;"></i>
                            <span>নিরাপদ সার্ভার সংযোগ তৈরি হচ্ছে...</span>
                        </p>
                    </div>
                    <div class="cyber-progress-wrapper">
                        <div id="viewportProgressBar" class="cyber-progress-bar" style="width: 30%;"></div>
                    </div>
                    <div class="cyber-security-badges">
                        <span><i class="fa-solid fa-shield-halved"></i> 256-Bit SSL</span>
                        <span><i class="fa-solid fa-circle-check"></i> Verified RNG</span>
                    </div>
                </div>
            </div>
            <iframe id="inappGameIframe" class="game-viewport-iframe" src="about:blank" allow="autoplay; fullscreen; screen-wake-lock; orientation; clipboard-write"></iframe>
        </div>
    </div>

    <!-- Game Launching Transition Modal (Fallback & Error Handler) -->
    <div id="gameLauncherModal" style="display:none; position:fixed; inset:0; background:rgba(3, 7, 18, 0.88); backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px); z-index:9999; align-items:center; justify-content:center; padding:20px; transition:opacity 0.25s ease;">
        <div class="cyber-loader-card">
            <div class="cyber-card-ambient"></div>
            <div id="launchLoadingState">
                <div class="cyber-reactor-wrapper">
                    <div class="cyber-ring-outer"></div>
                    <div class="cyber-ring-middle"></div>
                    <div class="cyber-ring-inner"></div>
                    <div class="cyber-reactor-core">
                        <i class="fa-solid fa-gamepad"></i>
                    </div>
                </div>
                <div class="cyber-loader-chip">
                    <span class="cyber-pulse-dot"></span>
                    <span>{{ strtoupper(\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }} CLOUD ENGINE</span>
                </div>
                <h3 id="launchGameTitle" class="cyber-game-title">গেম চালু হচ্ছে...</h3>
                <div class="cyber-status-box">
                    <p id="launchStatusNotice" class="cyber-status-text">
                        <i class="fa-solid fa-bolt" style="color:#fbbf24;"></i>
                        <span>সার্ভারের সাথে নিরাপদ সংযোগ স্থাপন করা হচ্ছে...</span>
                    </p>
                </div>
                <div class="cyber-progress-wrapper">
                    <div id="launchProgressBar" class="cyber-progress-bar" style="width: 25%;"></div>
                </div>
                <div class="cyber-security-badges">
                    <span><i class="fa-solid fa-shield-halved"></i> SSL Encrypted</span>
                    <span><i class="fa-solid fa-bolt"></i> Ultra Fast</span>
                </div>
            </div>

            <div id="launchErrorState" class="cyber-error-container" style="display:none;">
                <div class="cyber-error-icon-box">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <h3 class="cyber-error-title">সংযোগ ব্যর্থ হয়েছে</h3>
                <p id="launchErrorMessage" style="color:#cbd5e1; font-size:12px; margin-bottom:20px; line-height:1.5;">গেমটি লোড করা যায়নি।</p>
                <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
                    <button onclick="closeLaunchModal()" style="padding:10px 22px; background:rgba(255,255,255,0.08); color:#fff; border:1px solid rgba(255,255,255,0.18); border-radius:12px; font-size:12px; font-weight:700; cursor:pointer; transition:all 0.2s ease;">বন্ধ করুন</button>
                    <button id="launchLoginBtn" type="button" onclick="closeLaunchModal(); openLoginModal();" style="display:none; padding:10px 22px; background:linear-gradient(135deg, #fbbf24, #ea580c); color:#000; border:none; border-radius:12px; font-size:12px; font-weight:800; cursor:pointer; box-shadow:0 0 15px rgba(251,191,36,0.4);">লগইন করুন</button>
                    <a id="launchDepositBtn" href="{{ route('deposit.index') }}" style="display:none; padding:10px 22px; background:linear-gradient(135deg, #10b981, #059669); color:#fff; border-radius:12px; font-size:12px; font-weight:800; text-decoration:none; box-shadow:0 0 15px rgba(16,185,129,0.4);">ডিপোজিট করুন</a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // State Variables
    let activeCategoryKey = '{{ $categories->first()->key ?? "hot" }}';
    let activeBrandId = 'all';
    let searchQuery = '';
    let currentInappGameUrl = '';
    let favoriteIds = @json($favoriteIds ?? []);

    // Auto-select category if passed in URL query param (?category=...)
    document.addEventListener('DOMContentLoaded', function() {
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const urlCat = urlParams.get('category') || urlParams.get('cat');
            if (urlCat) {
                selectCategoryTab(urlCat);
                setTimeout(function() {
                    const navEl = document.getElementById('category-nav-section') || document.getElementById('categoryContentShelf') || document.getElementById('hotCategoryShelvesGroup');
                    if (navEl) navEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    const pill = document.querySelector(`.category-pill[data-category-key="${urlCat}"]`);
                    if (pill) pill.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                }, 150);
            }
        } catch (e) {
            console.error('Category auto-select error:', e);
        }
    });

    // Category Switching Handler (DB Games when ALL providers selected, API Games when specific provider selected)
    function selectCategoryTab(categoryKey, element) {
        activeCategoryKey = categoryKey;
        if (!element) {
            element = document.querySelector(`.category-pill[data-category-key="${categoryKey}"]`);
        }
        const pills = document.querySelectorAll('.category-pill');
        pills.forEach(p => p.classList.remove('active'));
        if (element) element.classList.add('active');

        // Toggle Hot Category Shelves (ONLY show when Hot is active)
        const hotShelvesGroup = document.getElementById('hotCategoryShelvesGroup');
        if (hotShelvesGroup) {
            hotShelvesGroup.style.display = (categoryKey === 'hot') ? 'block' : 'none';
        }

        // Update Header Title
        const titleEl = document.getElementById('activeCategoryTitle');
        if (titleEl && element) {
            const iconHtml = element.querySelector('i, svg') ? element.querySelector('i, svg').outerHTML : '';
            const nameText = element.querySelector('span') ? element.querySelector('span').innerText : 'Games';
            titleEl.innerHTML = `${iconHtml}<span>${nameText}</span>`;
        }

        const dbCatViews = document.querySelectorAll('.category-panel-view');
        const apiView = document.getElementById('apiGamesContainer');

        if (activeBrandId === 'all') {
            // Provider NOT selected: Load category games from DATABASE
            if (apiView) apiView.style.display = 'none';
            dbCatViews.forEach(v => v.style.display = 'none');
            const targetDbView = document.getElementById('cat-view-' + categoryKey);
            if (targetDbView) {
                targetDbView.style.display = 'block';
                const counter = document.getElementById('categoryItemsCounter');
                const cardCount = targetDbView.querySelectorAll('.game-card').length;
                if (counter) counter.innerText = cardCount + ' Available';
            }
        } else {
            // Provider IS selected: Hide DB views & fetch Category + Provider games from API
            dbCatViews.forEach(v => v.style.display = 'none');
            if (apiView) apiView.style.display = 'block';
            loadGamesFromApi(activeCategoryKey, activeBrandId);
        }
    }

    // Provider Logo Pill Selection Handler
    function selectProviderTab(brandId, element) {
        activeBrandId = brandId;

        // Update active styling on provider logo pills
        const items = document.querySelectorAll('.provider-logo-item');
        items.forEach(item => {
            item.classList.remove('active');
            const box = item.querySelector('.provider-logo-box');
            if (box) {
                box.style.borderColor = 'var(--border-subtle, rgba(255,255,255,0.1))';
                box.style.boxShadow = 'none';
            }
        });

        if (element) {
            element.classList.add('active');
            const box = element.querySelector('.provider-logo-box');
            if (box) {
                box.style.borderColor = 'var(--brand-primary, #ffd700)';
                box.style.boxShadow = '0 0 12px rgba(255,215,0,0.55)';
            }
        }

        // Active provider banner status
        const banner = document.getElementById('activeProviderBanner');
        const textEl = document.getElementById('activeProviderText');
        if (brandId && brandId !== 'all') {
            const provName = element ? (element.dataset.providerName || brandId) : brandId;
            if (textEl) textEl.innerText = `Filtering Studio: ${provName}`;
            if (banner) banner.style.display = 'flex';
        } else {
            if (banner) banner.style.display = 'none';
        }

        const dbCatViews = document.querySelectorAll('.category-panel-view');
        const apiView = document.getElementById('apiGamesContainer');

        if (activeBrandId === 'all') {
            // Provider NOT selected: Load category games from DATABASE
            if (apiView) apiView.style.display = 'none';
            dbCatViews.forEach(v => v.style.display = 'none');
            const targetDbView = document.getElementById('cat-view-' + activeCategoryKey);
            if (targetDbView) {
                targetDbView.style.display = 'block';
                const counter = document.getElementById('categoryItemsCounter');
                const cardCount = targetDbView.querySelectorAll('.game-card').length;
                if (counter) counter.innerText = cardCount + ' Available';
            }
        } else {
            // Provider IS selected: Hide DB views & fetch Category + Provider games from API
            dbCatViews.forEach(v => v.style.display = 'none');
            if (apiView) apiView.style.display = 'block';
            loadGamesFromApi(activeCategoryKey, activeBrandId);
        }
    }

    function clearProviderFilter() {
        const allBtn = document.querySelector('.provider-logo-item[data-brand-id="all"]');
        selectProviderTab('all', allBtn);
    }

    let currentApiOffset = 0;
    let apiLimit = 100;
    let currentApiGames = [];

    // Dynamic API Game Fetching Logic with Pagination Support (100 per chunk)
    function loadGamesFromApi(categoryKey, brandId, isLoadMore = false) {
        const container = document.getElementById('apiGamesContainer');
        const counter = document.getElementById('categoryItemsCounter');
        if (!container) return;

        if (!isLoadMore) {
            currentApiOffset = 0;
            currentApiGames = [];
            container.innerHTML = `
                <div style="text-align:center; padding:50px 20px;">
                    <div style="width:46px; height:46px; border:4px solid rgba(255,215,0,0.2); border-top-color:#ffd700; border-radius:50%; margin:0 auto 14px; animation:spin 1s linear infinite;"></div>
                    <div style="color:#ffd700; font-size:14px; font-weight:800;">গেম ডাটা লোড হচ্ছে...</div>
                    <div style="color:#94a3b8; font-size:11px; margin-top:4px;">সরাসরি Game API থেকে ডাটা আনা হচ্ছে (limit=100)...</div>
                </div>
            `;
            if (counter) counter.innerText = 'Loading...';
        } else {
            const btn = document.getElementById('btnLoadMoreApiGames');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> আরও গেম লোড হচ্ছে...';
            }
        }

        const url = `/api/games/fetch?category_key=${encodeURIComponent(categoryKey)}&brand_id=${encodeURIComponent(brandId)}&limit=${apiLimit}&offset=${currentApiOffset}`;

        fetch(url, {
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                if (!isLoadMore) renderApiError(data.message || 'API থেকে ডাটা প্রাপ্তিতে সমস্যা হয়েছে।');
                return;
            }

            const games = data.games || [];
            if (!isLoadMore && games.length === 0) {
                renderApiEmpty();
                return;
            }

            if (isLoadMore) {
                currentApiGames = currentApiGames.concat(games);
            } else {
                currentApiGames = games;
            }

            currentApiOffset += games.length;
            const totalCount = data.total || currentApiGames.length;
            const hasMore = data.has_more && games.length >= apiLimit;

            renderApiGamesGrid(currentApiGames, totalCount, hasMore);
        })
        .catch(err => {
            if (!isLoadMore) renderApiError('সার্ভার সংযোগ সমস্যা। ইন্টারনেট কানেকশন চেক করে রিট্রাই করুন।');
        });
    }

    function renderApiGamesGrid(games, totalCount = 0, hasMore = false) {
        const container = document.getElementById('apiGamesContainer');
        const counter = document.getElementById('categoryItemsCounter');
        if (!container) return;

        // Filter by searchQuery if user typed in live search
        let displayGames = games;
        if (searchQuery) {
            displayGames = games.filter(g => (g.name || '').toLowerCase().includes(searchQuery));
        }

        if (counter) counter.innerText = displayGames.length + (totalCount ? ' of ' + totalCount : '') + ' Available';

        if (displayGames.length === 0) {
            container.innerHTML = `
                <div style="text-align:center; padding:40px 20px; color:#94a3b8; font-size:13px;">
                    "${searchQuery}" নামে কোনো গেম পাওয়া যায়নি।
                </div>
            `;
            return;
        }

        let html = '<div class="game-grid-container">';
        displayGames.forEach(game => {
            const isFav = Array.isArray(favoriteIds) ? favoriteIds.includes(parseInt(game.game_id || game.game_uid)) : false;
            const gameIdAttr = game.game_id || game.game_uid;
            const gameNameEsc = (game.name || 'Game').replace(/'/g, "\\'");

            html += `
                <div class="game-card game-item-card" data-game-id="${gameIdAttr}" data-game-name="${(game.name || '').toLowerCase()}" data-brand-id="${game.brand_id || ''}">
                    <div class="game-thumbnail-wrapper" onclick="launchGame('${gameIdAttr}', '${gameNameEsc}')">
                        <img src="${game.logo}" alt="${game.name}" loading="lazy" decoding="async" width="120" height="120" onerror="this.src='${window.location.origin}/images/game-placeholder.jpg'">
                        ${(activeCategoryKey === 'hot' && game.is_hot) ? `
                            <span class="game-badge-hot">
                                <i class="fa-solid fa-fire text-[7px]"></i> HOT
                            </span>
                        ` : ''}
                        <div class="game-hover-overlay">
                            <button class="btn-play-action">
                                <i class="fa-solid fa-play text-[9px]"></i> PLAY
                            </button>
                        </div>
                    </div>
                    <button class="game-fav-btn ${isFav ? 'active' : ''}" onclick="toggleFavoriteGame('${gameIdAttr}', this)" title="Add to favorites">
                        <i class="fa-solid fa-heart" style="color: ${isFav ? '#ef4444' : 'rgba(255,255,255,0.6)'};"></i>
                    </button>
                </div>
            `;
        });
        html += '</div>';

        if (hasMore) {
            html += `
                <div style="text-align:center; margin-top:20px; margin-bottom:10px;">
                    <button id="btnLoadMoreApiGames" onclick="loadGamesFromApi(activeCategoryKey, activeBrandId, true)" style="background:linear-gradient(135deg, #ffd700, #ff9900); color:#000; border:none; padding:10px 24px; border-radius:12px; font-size:13px; font-weight:800; cursor:pointer; box-shadow:0 4px 15px rgba(255,215,0,0.3); transition:all 0.2s;">
                        <i class="fa-solid fa-angles-down" style="margin-right:6px;"></i> আরও গেম দেখুন (Next Page)
                    </button>
                </div>
            `;
        }

        container.innerHTML = html;
    }

    function renderApiEmpty() {
        const container = document.getElementById('apiGamesContainer');
        const counter = document.getElementById('categoryItemsCounter');
        if (counter) counter.innerText = '0 Games';
        if (!container) return;

        container.innerHTML = `
            <div style="text-align:center; padding:50px 20px; background:var(--surface-card, #0f172a); border-radius:14px; border:1px dashed var(--border-subtle, #334155); margin:10px 0;">
                <div style="font-size:42px; margin-bottom:10px; color:#fbbf24;"><i class="fa-solid fa-gamepad"></i></div>
                <h3 style="color:#ffd700; font-size:16px; font-weight:800; margin-bottom:6px;">কোনো গেম পাওয়া যায়নি</h3>
                <p style="color:#94a3b8; font-size:12px; margin-bottom:16px;">বর্তমান ক্যাটাগরি ও প্রোভাইডার ফিল্টারে API-তে কোনো গেম উপলব্ধ নেই।</p>
                <button onclick="clearProviderFilter()" style="background:linear-gradient(135deg, #ff8008, #ffc837); color:#000; border:none; padding:8px 18px; border-radius:10px; font-size:12px; font-weight:800; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                    <i class="fa-solid fa-filter-circle-xmark"></i>
                    <span>প্রোভাইডার ফিল্টার মুছুন (Show All)</span>
                </button>
            </div>
        `;
    }

    function renderApiError(message) {
        const container = document.getElementById('apiGamesContainer');
        const counter = document.getElementById('categoryItemsCounter');
        if (counter) counter.innerText = 'Error';
        if (!container) return;

        container.innerHTML = `
            <div style="text-align:center; padding:40px 20px; background:rgba(239, 68, 68, 0.08); border-radius:14px; border:1px solid rgba(239, 68, 68, 0.3); margin:10px 0;">
                <div style="font-size:38px; margin-bottom:10px; color:#ef4444;"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <h3 style="color:#ef4444; font-size:15px; font-weight:800; margin-bottom:6px;">API তথ্য লোড করা সম্ভব হয়নি</h3>
                <p style="color:#cbd5e1; font-size:12px; margin-bottom:16px;">${message}</p>
                <button onclick="loadGamesFromApi(activeCategoryKey, activeBrandId)" style="background:#ef4444; color:#fff; border:none; padding:8px 18px; border-radius:10px; font-size:12px; font-weight:bold; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                    <i class="fa-solid fa-rotate-right"></i>
                    <span>পুনরায় চেষ্টা করুন (Retry)</span>
                </button>
            </div>
        `;
    }

    // Live Search Filter
    function handleGameSearch() {
        const input = document.getElementById('gameSearchInput');
        searchQuery = input ? input.value.trim().toLowerCase() : '';
        loadGamesFromApi(activeCategoryKey, activeBrandId);
    }

    function applySearchFilter() {
        const activeView = document.getElementById('cat-view-' + activeCategoryKey);
        if (!activeView) return;

        const cards = activeView.querySelectorAll('.game-card, .provider-card-pill');
        let visibleCount = 0;

        cards.forEach(card => {
            const name = card.dataset.gameName || (card.querySelector('.provider-title') ? card.querySelector('.provider-title').innerText.toLowerCase() : '');
            if (!searchQuery || name.includes(searchQuery)) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const counter = document.getElementById('categoryItemsCounter');
        if (counter) counter.innerText = visibleCount + ' Available';
    }

    // Toggle Favorite (Authenticated AJAX with Guest LocalStorage Fallback)
    function toggleFavoriteGame(gameId, btnElement) {
        event.stopPropagation();
        gameId = parseInt(gameId);

        fetch('/games/' + gameId + '/favorite', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.require_login) {
                // For guest users, save to localStorage fallback
                toggleLocalFavorite(gameId, btnElement);
                return;
            }
            if (data.success) {
                const heartIcons = document.querySelectorAll(`[data-game-id="${gameId}"] .game-fav-btn`);
                heartIcons.forEach(btn => {
                    const icon = btn.querySelector('i');
                    if (data.is_favorite) {
                        btn.classList.add('active');
                        if (icon) icon.style.color = '#ef4444';
                    } else {
                        btn.classList.remove('active');
                        if (icon) icon.style.color = 'rgba(255,255,255,0.6)';
                    }
                });

                const badge = document.getElementById('favCountBadge');
                if (badge && data.favorite_count !== undefined) {
                    badge.innerText = data.favorite_count + ' Saved';
                }

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message || 'Favorites updated',
                        showConfirmButton: false,
                        timer: 1500,
                        background: '#1e293b',
                        color: '#ffd700'
                    });
                }
            }
        })
        .catch(err => {
            toggleLocalFavorite(gameId, btnElement);
        });
    }

    function toggleLocalFavorite(gameId, btnElement) {
        try {
            let favs = JSON.parse(localStorage.getItem('app_favorite_games') || '[]');
            if (favs.includes(gameId)) {
                favs = favs.filter(id => id !== gameId);
                btnElement.classList.remove('active');
                if (btnElement.querySelector('i')) btnElement.querySelector('i').style.color = 'rgba(255,255,255,0.6)';
            } else {
                favs.push(gameId);
                btnElement.classList.add('active');
                if (btnElement.querySelector('i')) btnElement.querySelector('i').style.color = '#ef4444';
            }
            localStorage.setItem('app_favorite_games', JSON.stringify(favs));
        } catch(e) {}
    }

    // ----------------------------------------------------
    // SECURE IN-APP SAME-DOMAIN GAME LAUNCHER & PLAYER
    // ----------------------------------------------------
    const CYBER_LOADING_NOTICES = [
        { text: 'সুরক্ষিত গেমিং সার্ভারের সাথে সংযোগ স্থাপন হচ্ছে...', icon: 'fa-bolt', color: '#fbbf24', progress: 30 },
        { text: 'প্লেয়ার সেশন ও ব্যালেন্স যাচাই করা হচ্ছে...', icon: 'fa-shield-halved', color: '#38bdf8', progress: 62 },
        { text: 'হাই-ডেফিনিশন গ্রাফিক্স ও সাউন্ড সিন্ক্রোনাইজ হচ্ছে...', icon: 'fa-cubes', color: '#a855f7', progress: 85 },
        { text: 'গেম প্রস্তুত! শুভকামনা ও শুভ গেমিং...', icon: 'fa-circle-check', color: '#10b981', progress: 98 }
    ];

    let launchNoticeInterval = null;
    let viewportNoticeInterval = null;

    function startCyberNotices(noticeElId, progressElId) {
        let step = 0;
        const noticeEl = document.getElementById(noticeElId);
        const progressEl = document.getElementById(progressElId);

        function updateNotice(idx) {
            const item = CYBER_LOADING_NOTICES[idx % CYBER_LOADING_NOTICES.length];
            if (noticeEl) {
                noticeEl.style.opacity = '0';
                noticeEl.style.transform = 'translateY(4px)';
                setTimeout(() => {
                    noticeEl.innerHTML = `<i class="fa-solid ${item.icon}" style="color:${item.color};"></i> <span>${item.text}</span>`;
                    noticeEl.style.opacity = '1';
                    noticeEl.style.transform = 'translateY(0)';
                }, 140);
            }
            if (progressEl) {
                progressEl.style.width = item.progress + '%';
            }
        }

        updateNotice(0);
        return setInterval(() => {
            step++;
            if (step < CYBER_LOADING_NOTICES.length) {
                updateNotice(step);
            }
        }, 650);
    }

    function launchGame(gameId, gameName) {
        const modal = document.getElementById('gameLauncherModal');
        const loadingState = document.getElementById('launchLoadingState');
        const errorState = document.getElementById('launchErrorState');
        const gameTitle = document.getElementById('launchGameTitle');
        const errorMsg = document.getElementById('launchErrorMessage');
        const loginBtn = document.getElementById('launchLoginBtn');
        const depositBtn = document.getElementById('launchDepositBtn');

        if(gameTitle) gameTitle.innerText = gameName ? gameName : 'গেম চালু হচ্ছে...';
        if(loadingState) loadingState.style.display = 'block';
        if(errorState) errorState.style.display = 'none';
        if(loginBtn) loginBtn.style.display = 'none';
        if(depositBtn) depositBtn.style.display = 'none';
        if(modal) {
            modal.style.opacity = '1';
            modal.style.display = 'flex';
        }

        if (launchNoticeInterval) clearInterval(launchNoticeInterval);
        launchNoticeInterval = startCyberNotices('launchStatusNotice', 'launchProgressBar');

        fetch(`/games/${gameId}/launch`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json().then(data => ({ status: response.status, body: data })))
        .then(({ status, body }) => {
            if (status === 200 && body.success && body.launchUrl) {
                const launchBar = document.getElementById('launchProgressBar');
                if (launchBar) launchBar.style.width = '100%';

                setTimeout(() => {
                    closeLaunchModal();
                    const is9WicketGame = body.is_9wicket || (body.game && body.game.is_9wicket) || (gameName && gameName.toLowerCase().includes('9wicket'));
                    if (is9WicketGame) {
                        const win = window.open(body.launchUrl, '_blank');
                        if (!win || win.closed || typeof win.closed === 'undefined') {
                            openInappGamePlayer(body.launchUrl, gameName || (body.game && body.game.name) || '9Wicket', body.player_balance || 0);
                        }
                    } else {
                        openInappGamePlayer(body.launchUrl, gameName || (body.game && body.game.name) || 'Game', body.player_balance || 0);
                    }
                }, 180);
            } else {
                if (launchNoticeInterval) {
                    clearInterval(launchNoticeInterval);
                    launchNoticeInterval = null;
                }
                loadingState.style.display = 'none';
                errorState.style.display = 'block';
                errorMsg.innerText = body.message || 'Unable to launch game. Please try again.';
                if (body.require_login || status === 401) {
                    loginBtn.style.display = 'inline-block';
                }
                if (body.require_deposit) {
                    depositBtn.style.display = 'inline-block';
                }
            }
        })
        .catch(err => {
            if (launchNoticeInterval) {
                clearInterval(launchNoticeInterval);
                launchNoticeInterval = null;
            }
            loadingState.style.display = 'none';
            errorState.style.display = 'block';
            errorMsg.innerText = 'সার্ভার সংযোগে ত্রুটি দেখা দিয়েছে। ইন্টারনেট সংযোগ পরীক্ষা করুন।';
        });
    }

    let viewportBalancePollInterval = null;

    function applyBalanceToUI(amount) {
        if (amount === undefined || amount === null || isNaN(amount)) return;
        const formatted = '৳ ' + parseFloat(amount).toFixed(2);

        // Update in-app viewport balance chip
        const vpChip = document.getElementById('viewportBalanceAmount');
        if (vpChip) vpChip.innerText = formatted;

        // Update all header balance elements on page
        const headerBalElements = document.querySelectorAll('.balance-amount, #headerBalanceAmount, .user-balance-val, .wallet-balance-num');
        headerBalElements.forEach(el => {
            el.innerText = formatted;
        });
    }

    function fetchLivePlayerBalance(forcedBalance) {
        if (forcedBalance !== undefined && forcedBalance !== null && !isNaN(forcedBalance)) {
            applyBalanceToUI(forcedBalance);
            return;
        }

        fetch('/api/player/balance', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.balance !== undefined) {
                applyBalanceToUI(data.balance);
            }
        })
        .catch(err => {});
    }

    function openInappGamePlayer(launchUrl, gameTitle, playerBalance) {
        currentInappGameUrl = launchUrl;
        const viewport = document.getElementById('inappGameViewport');
        const iframe = document.getElementById('inappGameIframe');
        const titleEl = document.getElementById('viewportActiveGameTitle');
        const loadingNameEl = document.getElementById('viewportLoadingGameName');
        const loadingScreen = document.getElementById('viewportLoadingScreen');
        const progressBar = document.getElementById('viewportProgressBar');

        if (titleEl) titleEl.innerText = gameTitle;
        if (loadingNameEl) loadingNameEl.innerText = gameTitle;
        
        // Immediately set initial balance and trigger live fetch
        applyBalanceToUI(playerBalance);
        fetchLivePlayerBalance();

        // Start polling balance every 3 seconds while in game viewport
        if (viewportBalancePollInterval) clearInterval(viewportBalancePollInterval);
        viewportBalancePollInterval = setInterval(fetchLivePlayerBalance, 3000);

        if (loadingScreen) {
            loadingScreen.classList.remove('hidden');
            loadingScreen.style.opacity = '1';
        }

        if (viewportNoticeInterval) clearInterval(viewportNoticeInterval);
        viewportNoticeInterval = startCyberNotices('viewportStatusNotice', 'viewportProgressBar');

        // Lock background scroll
        document.body.style.overflow = 'hidden';

        // Load iframe securely inside same-domain viewport context with guaranteed safety timeout
        let loadingTimeout = null;
        const hideLoading = () => {
            if (viewportNoticeInterval) {
                clearInterval(viewportNoticeInterval);
                viewportNoticeInterval = null;
            }
            if (progressBar) progressBar.style.width = '100%';
            setTimeout(() => {
                if (loadingScreen) loadingScreen.classList.add('hidden');
            }, 220);
            if (loadingTimeout) {
                clearTimeout(loadingTimeout);
                loadingTimeout = null;
            }
        };

        if (iframe) {
            iframe.src = launchUrl;
            iframe.onload = function() {
                setTimeout(hideLoading, 350);
            };
        }

        // Safety fallback: Force hide loading overlay after 2.5 seconds regardless of cross-origin onload behavior
        loadingTimeout = setTimeout(hideLoading, 2500);

        if (viewport) viewport.classList.add('active');

        // Integrate with browser history for smooth back button exit
        try {
            history.pushState({ inapp_game_active: true }, '', window.location.href);
        } catch(e) {}
    }

    function exitInappGamePlayer() {
        const viewport = document.getElementById('inappGameViewport');
        const iframe = document.getElementById('inappGameIframe');
        const loadingScreen = document.getElementById('viewportLoadingScreen');

        if (viewportNoticeInterval) {
            clearInterval(viewportNoticeInterval);
            viewportNoticeInterval = null;
        }

        // Stop balance polling
        if (viewportBalancePollInterval) {
            clearInterval(viewportBalancePollInterval);
            viewportBalancePollInterval = null;
        }

        if (viewport) viewport.classList.remove('active');
        if (iframe) iframe.src = 'about:blank';
        if (loadingScreen) loadingScreen.classList.remove('hidden');

        // Restore body scroll
        document.body.style.overflow = '';

        // Refresh balance in lobby after exiting game
        fetchLivePlayerBalance();

        // If fullscreen was active, exit
        if (document.fullscreenElement) {
            document.exitFullscreen().catch(()=>{});
        }
    }

    function reloadInappGameFrame() {
        const iframe = document.getElementById('inappGameIframe');
        const loadingScreen = document.getElementById('viewportLoadingScreen');
        if (iframe && currentInappGameUrl) {
            if (loadingScreen) loadingScreen.classList.remove('hidden');
            iframe.src = currentInappGameUrl;
            fetchLivePlayerBalance();
            setTimeout(() => {
                if (loadingScreen) loadingScreen.classList.add('hidden');
            }, 2500);
        }
    }

    function openExternalGameWindow() {
        if (currentInappGameUrl && currentInappGameUrl !== 'about:blank') {
            window.open(currentInappGameUrl, '_blank');
        }
    }

    function toggleInappFullscreen() {
        const viewport = document.getElementById('inappGameViewport');
        const icon = document.getElementById('viewportFullscreenIcon');
        if (!document.fullscreenElement) {
            if (viewport.requestFullscreen) {
                viewport.requestFullscreen();
            } else if (viewport.webkitRequestFullscreen) {
                viewport.webkitRequestFullscreen();
            } else if (viewport.msRequestFullscreen) {
                viewport.msRequestFullscreen();
            }
            if (icon) icon.className = 'fa-solid fa-compress';
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            }
            if (icon) icon.className = 'fa-solid fa-expand';
        }
    }

    // Listen for postMessage balance updates from iframe or game window
    window.addEventListener('message', function(event) {
        if (event.data) {
            let data = event.data;
            if (typeof data === 'string') {
                try { data = JSON.parse(data); } catch(e) {}
            }
            if (data && (data.balance !== undefined || data.type === 'balance_update' || data.event === 'balance')) {
                if (data.balance !== undefined) {
                    applyBalanceToUI(data.balance);
                } else {
                    fetchLivePlayerBalance();
                }
            }
        }
    });

    // Handle Browser Back Button for Same-Domain Game Player
    window.addEventListener('popstate', function(event) {
        const viewport = document.getElementById('inappGameViewport');
        if (viewport && viewport.classList.contains('active')) {
            exitInappGamePlayer();
        }
    });

    function closeLaunchModal() {
        if (launchNoticeInterval) {
            clearInterval(launchNoticeInterval);
            launchNoticeInterval = null;
        }
        const modal = document.getElementById('gameLauncherModal');
        if (modal) {
            modal.style.opacity = '0';
            setTimeout(() => {
                modal.style.display = 'none';
                modal.style.opacity = '1';
            }, 240);
        }
    }

    // ----------------------------------------------------
    // HERO & FOOTER SLIDERS
    // ----------------------------------------------------
    const heroSlides = document.querySelectorAll('#hero-slider-box .slide');
    const heroDots = document.querySelectorAll('#hero-dots-container .dot');
    let currentHeroSlide = 0;
    let heroSliderInterval;

    function showHeroSlide(index) {
        if(heroSlides.length === 0) return;
        heroSlides.forEach((s, idx) => s.classList.toggle('active', idx === index));
        heroDots.forEach((d, idx) => d.classList.toggle('active', idx === index));
        currentHeroSlide = index;
    }

    function nextHeroSlide() {
        if(document.hidden || heroSlides.length <= 1) return;
        const next = (currentHeroSlide + 1) % heroSlides.length;
        showHeroSlide(next);
    }

    function goToHeroSlide(index) {
        showHeroSlide(index);
        clearInterval(heroSliderInterval);
        heroSliderInterval = setInterval(nextHeroSlide, 3500);
    }

    if(heroSlides.length > 1) {
        heroSliderInterval = setInterval(nextHeroSlide, 3500);
    }

    const footerSlides = document.querySelectorAll('.footer-slide');
    const footerDots = document.querySelectorAll('.footer-dot');
    let currentFooterSlide = 0;
    let footerSliderInterval;

    function showFooterSlide(index) {
        if(footerSlides.length === 0) return;
        footerSlides.forEach((s, idx) => s.classList.toggle('active', idx === index));
        footerDots.forEach((d, idx) => d.classList.toggle('active', idx === index));
        currentFooterSlide = index;
    }

    function nextFooterSlide() {
        if(document.hidden || footerSlides.length <= 1) return;
        const next = (currentFooterSlide + 1) % footerSlides.length;
        showFooterSlide(next);
    }

    function goToFooterSlide(index) {
        showFooterSlide(index);
        clearInterval(footerSliderInterval);
        footerSliderInterval = setInterval(nextFooterSlide, 4000);
    }

    if(footerSlides.length > 1) {
        footerSliderInterval = setInterval(nextFooterSlide, 4000);
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof syncFavoriteBadges === 'function') {
            syncFavoriteBadges();
        }
        if (activeBrandId && activeBrandId !== 'all') {
            loadGamesFromApi(activeCategoryKey, activeBrandId);
        } else {
            const targetDbView = document.getElementById('cat-view-' + activeCategoryKey);
            if (targetDbView) {
                targetDbView.style.display = 'block';
                const counter = document.getElementById('categoryItemsCounter');
                const cardCount = targetDbView.querySelectorAll('.game-card').length;
                if (counter) counter.innerText = cardCount + ' Available';
            }
        }
    });
</script>
@endpush
