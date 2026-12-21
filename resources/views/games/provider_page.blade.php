@extends('layouts.app')

@section('title', ($category->name_en ?? 'Games') . ' - ' . (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')))

@section('content')
<div class="provider-page-wrapper" style="min-height:85vh; padding-bottom:40px; background:var(--bg-main, #080c18);">
    
    <!-- Top Category & Navigation Bar -->
    <div class="provider-page-header" style="background:var(--surface-card, #0f172a); padding:12px 14px; border-bottom:1.5px solid var(--border-subtle, rgba(255,215,0,0.25)); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
        <div style="display:flex; align-items:center; gap:10px;">
            <a href="{{ route('home') }}" class="btn-back-lobby" style="background:rgba(255,215,0,0.12); color:var(--brand-primary, #ffd700); border:1px solid var(--border-subtle, rgba(255,215,0,0.4)); border-radius:8px; padding:6px 12px; font-size:12px; font-weight:800; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ ($locale ?? 'bn') == 'bn' ? 'লবি' : 'Lobby' }}</span>
            </a>
            <h1 style="color:var(--brand-primary, #ffd700); font-size:16px; font-weight:800; margin:0; display:flex; align-items:center; gap:6px;">
                {!! \App\Support\IconSanitizer::clean($category?->icon, '<i class="fa-solid fa-gamepad"></i>') !!}
                <span>{{ ($locale ?? 'bn') == 'bn' ? ($category->name_bn ?? $category->name_en) : ($category->name_en ?? 'Games') }}</span>
            </h1>
        </div>

        <!-- Sort Dropdown (Latest, Favorite, A to Z) -->
        <div style="display:flex; align-items:center; gap:8px;">
            <label for="providerSortSelect" style="color:var(--text-muted, #94a3b8); font-size:11px; font-weight:700;">{{ ($locale ?? 'bn') == 'bn' ? 'সর্ট:' : 'Sort:' }}</label>
            <select id="providerSortSelect" onchange="handleSortChange(this.value)" class="game-filter-select" style="padding:6px 10px; font-size:11px; background:var(--surface-subcard, #1e293b); color:var(--brand-primary, #ffd700); border:1px solid var(--border-subtle, rgba(255,215,0,0.3)); border-radius:8px; outline:none; font-weight:800; cursor:pointer;">
                <option value="latest" {{ ($sort ?? 'latest') === 'latest' ? 'selected' : '' }}>{{ ($locale ?? 'bn') == 'bn' ? 'লেটেস্ট (Latest)' : 'Latest' }}</option>
                <option value="favorite" {{ ($sort ?? '') === 'favorite' ? 'selected' : '' }}>{{ ($locale ?? 'bn') == 'bn' ? 'প্রিয় গেম (Favorite)' : 'Favorite' }}</option>
                <option value="az" {{ ($sort ?? '') === 'az' ? 'selected' : '' }}>{{ ($locale ?? 'bn') == 'bn' ? 'নামানুসারে (A to Z)' : 'A to Z' }}</option>
            </select>
        </div>
    </div>

    <!-- Provider Logo Selector (Logos Only) -->
    <div class="provider-logo-selector-wrapper" style="background:var(--bg-main, #0b1329); padding:10px 12px; border-bottom:1px solid var(--border-subtle, rgba(255,255,255,0.06));">
        <div class="provider-logo-scroll-row" style="display:flex; gap:10px; overflow-x:auto; scrollbar-width:none; padding-bottom:4px; align-items:center;">
            <!-- ALL Providers Pill -->
            <a href="{{ route('games.category', ['category' => $category->key, 'sort' => $sort]) }}" 
               class="provider-logo-item {{ empty($selectedProvider) ? 'active' : '' }}" 
               style="text-decoration:none; flex-shrink:0; display:block;" 
               title="All Providers">
                <div class="provider-logo-box" style="width:72px; min-width:72px; height:48px; flex-shrink:0; background:var(--surface-card, #1e293b); border:1.5px solid {{ empty($selectedProvider) ? 'var(--brand-primary, #ffd700)' : 'var(--border-subtle, rgba(255,255,255,0.1))' }}; border-radius:10px; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:4px; box-shadow: {{ empty($selectedProvider) ? '0 0 12px rgba(255,215,0,0.5)' : 'none' }}; transition:all 0.2s;">
                    <i class="fa-solid fa-cubes text-amber-400 text-sm"></i>
                    <span style="font-size:9.5px; font-weight:800; color:var(--brand-primary, #ffd700); margin-top:2px;">ALL</span>
                </div>
            </a>

            <!-- Supported Provider Logos -->
            @foreach($providers as $prov)
                @php
                    $isSelected = $selectedProvider && ($selectedProvider->brand_id == $prov->brand_id || $selectedProvider->id == $prov->id);
                @endphp
                <a href="{{ route('games.category', ['category' => $category->key, 'vendor' => $prov->brand_id, 'sort' => $sort]) }}" 
                   class="provider-logo-item {{ $isSelected ? 'active' : '' }}" 
                   style="text-decoration:none; flex-shrink:0; display:block;" 
                   title="{{ $prov->name }}">
                    <div class="provider-logo-box" style="width:78px; min-width:78px; height:48px; flex-shrink:0; background:var(--surface-card, #1e293b); border:1.5px solid {{ $isSelected ? 'var(--brand-primary, #ffd700)' : 'var(--border-subtle, rgba(255,255,255,0.1))' }}; border-radius:10px; display:flex; align-items:center; justify-content:center; padding:4px; box-shadow: {{ $isSelected ? '0 0 12px rgba(255,215,0,0.55)' : 'none' }}; transition:all 0.2s; overflow:hidden;">
                        @if(!empty($prov->logo))
                            <img src="{{ $prov->logo }}" alt="{{ $prov->name }}" style="max-width:100%; max-height:100%; object-fit:contain; filter:drop-shadow(0 2px 4px rgba(0,0,0,0.5));">
                        @else
                            <div style="font-size:10px; font-weight:800; color:{{ $isSelected ? 'var(--brand-primary, #ffd700)' : 'var(--text-muted, #cbd5e1)' }}; text-align:center; line-height:1.1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:70px;">
                                {{ $prov->name }}
                            </div>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Active Provider Filter Info Bar -->
    <div style="padding:10px 14px 6px; display:flex; align-items:center; justify-content:space-between;">
        <div style="font-size:12px; font-weight:800; color:var(--text-main, #cbd5e1); display:flex; align-items:center; gap:6px;">
            <i class="fa-solid fa-gamepad text-amber-400"></i>
            <span>
                @if($selectedProvider)
                    {{ $selectedProvider->name }} ({{ count($games) }} {{ ($locale ?? 'bn') == 'bn' ? 'গেম' : 'Games' }})
                @else
                    {{ ($locale ?? 'bn') == 'bn' ? 'সকল গেম' : 'All Available Games' }} ({{ count($games) }})
                @endif
            </span>
        </div>
        @if($selectedProvider)
            <a href="{{ route('games.category', ['category' => $category->key, 'sort' => $sort]) }}" style="font-size:11px; color:#ef4444; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3); padding:3px 8px; border-radius:6px;">
                <i class="fa-solid fa-xmark"></i>
                <span>{{ ($locale ?? 'bn') == 'bn' ? 'ফিল্টার মুছুন' : 'Show All' }}</span>
            </a>
        @endif
    </div>

    <!-- Provider Games Grid -->
    <div style="padding:10px 12px 20px;">
        @if(count($games) > 0)
            <div class="game-grid-container" id="providerGamesGrid">
                @foreach($games as $game)
                    @php
                        $isFav = in_array($game->id, $favoriteIds ?? []);
                    @endphp
                    <div class="game-card" data-game-id="{{ $game->id }}" data-game-name="{{ strtolower($game->name) }}" data-brand-id="{{ $game->brand_id }}">
                        <div class="game-thumbnail-wrapper" onclick="launchGame({{ $game->id }}, '{{ addslashes($game->name) }}')">
                            <img src="{{ asset($game->thumbnail) }}" alt="{{ $game->name }}" loading="lazy">

                            <div class="game-hover-overlay">
                                <button class="btn-play-action">
                                    <i class="fa-solid fa-play text-[9px]"></i> PLAY
                                </button>
                            </div>
                        </div>
                        <button class="game-fav-btn {{ $isFav ? 'active' : '' }}" onclick="toggleFavoriteGame({{ $game->id }}, this)" title="Add to favorites">
                            <i class="fa-solid fa-heart" style="color: {{ $isFav ? '#ef4444' : 'rgba(255,255,255,0.6)' }};"></i>
                        </button>
                        <div class="game-info-bottom" onclick="launchGame({{ $game->id }}, '{{ addslashes($game->name) }}')">
                            <div class="game-name">{{ $game->name }}</div>
                            <div class="game-provider-tag">{{ $selectedProvider->name ?? ($game->brand_id ? 'Studio #' . $game->brand_id : (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform'))) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pagination Controls -->
            @if(isset($totalPages) && $totalPages > 1)
                <div class="pagination-wrapper" style="display:flex; flex-direction:column; align-items:center; justify-content:center; margin-top:24px; gap:10px;">
                    <div style="font-size:12px; font-weight:700; color:var(--text-muted, #94a3b8);">
                        {{ ($locale ?? 'bn') == 'bn' ? 'পৃষ্ঠা' : 'Page' }} <span style="color:var(--brand-primary, #ffd700); font-weight:800;">{{ $page }}</span> / {{ $totalPages }} 
                        ({{ ($locale ?? 'bn') == 'bn' ? 'মোট গেম:' : 'Total Games:' }} <span style="color:#00ffcc;">{{ number_format($totalGames) }}</span>)
                    </div>
                    <div style="display:flex; align-items:center; justify-content:center; gap:6px; flex-wrap:wrap;">
                        <!-- Previous Page Button -->
                        @if($page > 1)
                            <a href="{{ route('games.category', ['category' => $category->key, 'vendor' => $selectedProvider->brand_id ?? null, 'sort' => $sort, 'page' => $page - 1]) }}" 
                               style="background:var(--surface-card, #1e293b); color:var(--brand-primary, #ffd700); border:1px solid var(--border-subtle, rgba(255,215,0,0.3)); border-radius:8px; padding:6px 14px; font-size:12px; font-weight:800; text-decoration:none; display:inline-flex; align-items:center; gap:5px; transition:all 0.2s;">
                                <i class="fa-solid fa-angle-left"></i>
                                <span>{{ ($locale ?? 'bn') == 'bn' ? 'পূর্ববর্তী' : 'Prev' }}</span>
                            </a>
                        @endif

                        <!-- Page Numbers (Max 5 visible numbers around current page) -->
                        @php
                            $startPage = max(1, $page - 2);
                            $endPage   = min($totalPages, $page + 2);
                        @endphp

                        @if($startPage > 1)
                            <a href="{{ route('games.category', ['category' => $category->key, 'vendor' => $selectedProvider->brand_id ?? null, 'sort' => $sort, 'page' => 1]) }}" 
                               style="background:var(--surface-card, #1e293b); color:#fff; border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:6px 11px; font-size:12px; font-weight:800; text-decoration:none;">1</a>
                            @if($startPage > 2)
                                <span style="color:#64748b; font-size:12px;">...</span>
                            @endif
                        @endif

                        @for($p = $startPage; $p <= $endPage; $p++)
                            <a href="{{ route('games.category', ['category' => $category->key, 'vendor' => $selectedProvider->brand_id ?? null, 'sort' => $sort, 'page' => $p]) }}" 
                               style="background:{{ $p == $page ? 'linear-gradient(135deg, #ffd700, #ff9900)' : 'var(--surface-card, #1e293b)' }}; color:{{ $p == $page ? '#000' : '#fff' }}; border:1px solid {{ $p == $page ? '#ffd700' : 'rgba(255,255,255,0.1)' }}; border-radius:8px; padding:6px 11px; font-size:12px; font-weight:800; text-decoration:none; box-shadow:{{ $p == $page ? '0 0 10px rgba(255,215,0,0.4)' : 'none' }};">
                                {{ $p }}
                            </a>
                        @endfor

                        @if($endPage < $totalPages)
                            @if($endPage < $totalPages - 1)
                                <span style="color:#64748b; font-size:12px;">...</span>
                            @endif
                            <a href="{{ route('games.category', ['category' => $category->key, 'vendor' => $selectedProvider->brand_id ?? null, 'sort' => $sort, 'page' => $totalPages]) }}" 
                               style="background:var(--surface-card, #1e293b); color:#fff; border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:6px 11px; font-size:12px; font-weight:800; text-decoration:none;">{{ $totalPages }}</a>
                        @endif

                        <!-- Next Page Button -->
                        @if($hasMore)
                            <a href="{{ route('games.category', ['category' => $category->key, 'vendor' => $selectedProvider->brand_id ?? null, 'sort' => $sort, 'page' => $page + 1]) }}" 
                               style="background:linear-gradient(135deg, #ffd700, #ff9900); color:#000; border:none; border-radius:8px; padding:6px 14px; font-size:12px; font-weight:800; text-decoration:none; display:inline-flex; align-items:center; gap:5px; box-shadow:0 0 10px rgba(255,215,0,0.4); transition:all 0.2s;">
                                <span>{{ ($locale ?? 'bn') == 'bn' ? 'পরবর্তী' : 'Next' }}</span>
                                <i class="fa-solid fa-angle-right"></i>
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        @else
            <!-- Empty State -->
            <div style="text-align:center; padding:60px 20px; background:#0f172a; border-radius:14px; border:1px dashed #334155; margin:10px 0;">
                <div style="font-size:42px; margin-bottom:10px; color:#fbbf24;"><i class="fa-solid fa-gamepad"></i></div>
                <h3 style="color:#ffd700; font-size:16px; font-weight:800; margin-bottom:6px;">{{ ($locale ?? 'bn') == 'bn' ? 'কোনো গেম পাওয়া যায়নি' : 'No Games Found' }}</h3>
                <p style="color:#94a3b8; font-size:12px; margin-bottom:16px;">{{ ($locale ?? 'bn') == 'bn' ? 'এই প্রোভাইডারের জন্য বর্তমানে কোনো সক্রিয় গেম নেই।' : 'No active games found under this provider or category.' }}</p>
                <a href="{{ route('games.category', ['category' => $category->key]) }}" style="background:linear-gradient(135deg, #ff8008, #ffc837); color:#000; padding:8px 18px; border-radius:10px; font-size:12px; font-weight:800; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                    <i class="fa-solid fa-layer-group"></i>
                    <span>{{ ($locale ?? 'bn') == 'bn' ? 'সকল গেম দেখুন' : 'Browse All Games' }}</span>
                </a>
            </div>
        @endif
    </div>

</div>

<!-- In-App Game Viewport Player (Same-Domain Execution) -->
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

<!-- Launching Modal -->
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
    let currentInappGameUrl = '';

    function handleSortChange(sortMode) {
        const url = new URL(window.location.href);
        url.searchParams.set('sort', sortMode);
        window.location.href = url.toString();
    }

    function toggleFavoriteGame(gameId, btnElement) {
        event.stopPropagation();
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
                if (typeof openLoginModal === 'function') {
                    openLoginModal();
                } else {
                    window.location.href = '{{ route("login") }}';
                }
                return;
            }
            if (data.success) {
                if (data.is_favorite) {
                    btnElement.classList.add('active');
                    btnElement.querySelector('i').style.color = '#ef4444';
                } else {
                    btnElement.classList.remove('active');
                    btnElement.querySelector('i').style.color = 'rgba(255,255,255,0.6)';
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
        .catch(() => {});
    }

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

    function openInappGamePlayer(launchUrl, gameTitle, playerBalance) {
        currentInappGameUrl = launchUrl;
        const viewport = document.getElementById('inappGameViewport');
        const iframe = document.getElementById('inappGameIframe');
        const titleEl = document.getElementById('viewportActiveGameTitle');
        const loadingNameEl = document.getElementById('viewportLoadingGameName');
        const loadingScreen = document.getElementById('viewportLoadingScreen');
        const balanceAmount = document.getElementById('viewportBalanceAmount');
        const progressBar = document.getElementById('viewportProgressBar');

        if (titleEl) titleEl.innerText = gameTitle;
        if (loadingNameEl) loadingNameEl.innerText = gameTitle;
        if (balanceAmount) balanceAmount.innerText = '৳ ' + parseFloat(playerBalance).toFixed(2);
        
        if (loadingScreen) {
            loadingScreen.classList.remove('hidden');
            loadingScreen.style.opacity = '1';
        }

        if (viewportNoticeInterval) clearInterval(viewportNoticeInterval);
        viewportNoticeInterval = startCyberNotices('viewportStatusNotice', 'viewportProgressBar');

        document.body.style.overflow = 'hidden';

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

        if (viewport) viewport.classList.remove('active');
        if (iframe) iframe.src = 'about:blank';
        if (loadingScreen) loadingScreen.classList.remove('hidden');

        document.body.style.overflow = '';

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
</script>
@endpush
