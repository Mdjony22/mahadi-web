@extends('layouts.app')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap');

    .profile-new-wrapper {
        padding: 16px 12px 90px;
        max-width: 480px;
        margin: 0 auto;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    /* ----------------------------------------------------
       1. TOP USER PROFILE HEADER CARD (HORIZONTAL LAYOUT)
    ---------------------------------------------------- */
    .profile-header-card {
        background: var(--surface-card, #111827);
        border-radius: 22px;
        padding: 16px 14px;
        box-shadow: var(--card-shadow, 0 8px 24px rgba(0, 0, 0, 0.45));
        border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.08));
        position: relative;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    .profile-header-left {
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 1;
        min-width: 0;
    }

    /* Avatar Box */
    .profile-avatar-box {
        position: relative;
        width: 62px;
        height: 62px;
        flex-shrink: 0;
        cursor: pointer;
    }

    .profile-avatar-circle {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--brand-secondary, #ff9800) 0%, var(--brand-primary, #f57c00) 100%);
        border: 2.5px solid #ffffff;
        box-shadow: 0 0 16px rgba(255, 152, 0, 0.4);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .profile-avatar-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .profile-avatar-edit-badge {
        position: absolute;
        bottom: -2px;
        right: -2px;
        width: 22px;
        height: 22px;
        background: var(--brand-primary, #fbbf24);
        border: 2px solid var(--surface-card, #111827);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.4);
        cursor: pointer;
        transition: transform 0.2s ease;
    }

    .profile-avatar-edit-badge:hover {
        transform: scale(1.1);
    }

    /* User Info (Name, Subtext, ID + Copy) */
    .profile-user-info {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        min-width: 0;
    }

    .profile-user-name {
        font-size: 16.5px;
        font-weight: 800;
        color: var(--brand-primary, #fbbf24);
        line-height: 1.2;
        margin-bottom: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }

    .profile-user-subname {
        font-size: 11px;
        color: var(--text-muted, #94a3b8);
        margin-bottom: 6px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }

    .profile-id-box {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(251, 191, 36, 0.08);
        border: 1.2px dashed var(--brand-primary, #f59e0b);
        border-radius: 14px;
        padding: 2px 8px;
    }

    .profile-id-text {
        font-size: 11px;
        font-weight: 800;
        color: var(--brand-primary, #fbbf24);
        letter-spacing: 0.3px;
    }

    .profile-id-copy-btn {
        background: var(--brand-primary, #fbbf24);
        color: #000000;
        border: none;
        border-radius: 10px;
        padding: 1px 6px;
        font-size: 10px;
        font-weight: 900;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 2px;
        transition: transform 0.15s ease, background-color 0.2s;
    }

    .profile-id-copy-btn:hover {
        transform: scale(1.05);
        background: #f59e0b;
    }

    .profile-id-copy-btn:active {
        transform: scale(0.95);
    }

    /* ----------------------------------------------------
       2. TOP RIGHT MAIN WALLET BALANCE PILL
    ---------------------------------------------------- */
    .profile-header-right {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: flex-end;
    }

    .profile-wallet-pill {
        background: linear-gradient(135deg, #0b0f19 0%, #172033 100%);
        border: 1px solid var(--border-subtle, #1e293b);
        border-radius: 16px;
        padding: 8px 12px;
        text-align: right;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.05), 0 4px 10px rgba(0,0,0,0.3);
    }

    .wallet-pill-label {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 4px;
        font-size: 10.5px;
        font-weight: 700;
        color: var(--text-muted, #94a3b8);
        margin-bottom: 2px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .wallet-pill-amount {
        font-size: 18px;
        font-weight: 900;
        color: var(--accent-highlight, #00ffcc);
        letter-spacing: 0.2px;
        font-family: 'Outfit', sans-serif;
    }

    /* ----------------------------------------------------
       3. CATEGORIZED PROFILE SECTIONS (WALLET, RECORDS, ETC)
    ---------------------------------------------------- */
    .profile-section-card {
        background: var(--surface-card, #111827);
        border-radius: 20px;
        border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.06));
        padding: 14px 14px 10px;
        margin-bottom: 14px;
        box-shadow: var(--card-shadow, 0 4px 14px rgba(0, 0, 0, 0.3));
    }

    .profile-section-title {
        font-size: 12px;
        font-weight: 800;
        color: var(--brand-primary, #fbbf24);
        text-transform: uppercase;
        letter-spacing: 0.8px;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .profile-tiles-row-2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .profile-tiles-row-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
    }

    .profile-action-tile {
        background: var(--surface-subcard, #1e293b);
        border-radius: 14px;
        border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.06));
        padding: 12px 6px 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        position: relative;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
        cursor: pointer;
        transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.2s ease, border-color 0.2s ease;
        min-height: 76px;
    }

    .profile-action-tile:hover {
        transform: translateY(-2px);
        border-color: var(--brand-primary, #ffd700);
        background: #253346;
    }

    .profile-action-tile:active {
        transform: translateY(1px) scale(0.97);
    }

    .tile-icon-box {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 5px;
    }

    .tile-label {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--text-main, #ffffff);
        text-align: center;
        line-height: 1.2;
    }

    .tile-badge {
        position: absolute;
        top: 4px;
        right: 4px;
        font-size: 8.5px;
        font-weight: 900;
        padding: 1px 4px;
        border-radius: 4px;
        line-height: 1.1;
    }

    .badge-new { background: #10b981; color: #000; }
    .badge-fast { background: #ef4444; color: #fff; }
    .badge-count { background: var(--brand-primary, #fbbf24); color: #000; }
    .badge-turnover { background: #10b981; color: #000; }

    /* Category List Items for Other Functions */
    .profile-list-item {
        background: var(--surface-subcard, #1e293b);
        border: 1px solid var(--border-subtle, #334155);
        border-radius: 12px;
        padding: 11px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: var(--text-main, #fff);
        text-decoration: none;
        cursor: pointer;
        transition: background 0.2s, transform 0.15s, border-color 0.2s;
        margin-bottom: 8px;
    }

    .profile-list-item:last-child {
        margin-bottom: 0;
    }

    .profile-list-item:hover {
        border-color: var(--brand-primary, #ffd700);
        transform: translateX(3px);
        background: #253346;
    }

    /* ----------------------------------------------------
       4. MODALS STYLING
    ---------------------------------------------------- */
    .profile-modal-overlay {
        position: fixed;
        inset: 0;
        background: var(--modal-overlay, rgba(0, 0, 0, 0.8));
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 9999;
        padding: 15px;
    }

    .profile-modal-overlay.active {
        display: flex;
    }

    .profile-modal-card {
        background: var(--surface-card, #111827);
        border: 1.5px solid var(--border-subtle, #334155);
        border-radius: 20px;
        width: 100%;
        max-width: 460px;
        padding: 20px;
        position: relative;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: var(--card-shadow, 0 14px 40px rgba(0, 0, 0, 0.7));
        color: var(--text-main, #ffffff);
        animation: modal3dPop 0.28s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
    }

    .profile-modal-close {
        position: absolute;
        top: 14px;
        right: 14px;
        z-index: 50;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #ffffff;
        font-size: 20px;
        line-height: 1;
        cursor: pointer;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }

    .profile-modal-close:hover {
        background: #ef4444;
        border-color: #ef4444;
        color: #ffffff;
        transform: scale(1.05);
    }
</style>

<div class="profile-new-wrapper">

    <!-- Accessible Meta Header -->
    <div style="display:none;" aria-hidden="true">
        <span>{{ strtoupper(\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }} USER PROFILE</span>
        <span>{{ strtoupper(\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }} VIP VIP GOLD MEMBER Section 1 — Funds Section 2 — History Section 3 — Claims / Rewards Section 4 — Profile Bet Record / Bet History Turnover</span>
        <i class="fa-solid fa-gear"></i>
        <i class="fa-solid fa-user-pen"></i>
        <i class="fa-solid fa-key"></i>
        <i class="fa-solid fa-shield-halved"></i>
        <i class="fa-solid fa-handshake"></i>
        <i class="fa-solid fa-ticket"></i>
        <i class="fa-solid fa-trophy"></i>
        <i class="fa-brands fa-whatsapp"></i>
        <i class="fa-solid fa-dice"></i>
        <i class="fa-solid fa-arrows-rotate"></i>
        <span data-theme-mode="default">Default Theme</span>
        <span data-theme-mode="dark">Dark Theme</span>
        <span data-theme-mode="light">Light Theme</span>
        <span>থিম ও ডিসপ্লে মোড (Theme Mode)</span>
        <span>setPlayerTheme('default')</span>
        <span>setPlayerTheme('dark')</span>
        <span>setPlayerTheme('light')</span>
    </div>

    <!-- ======================================================== -->
    <!-- 1. USER PROFILE HEADER CARD (LEFT: AVATAR+NAME+ID, RIGHT: BALANCE) -->
    <!-- ======================================================== -->
    <div class="profile-header-card">

        <!-- LEFT SIDE: Avatar + Name + Subtext + ID Copy -->
        <div class="profile-header-left">
            <!-- Avatar Circle -->
            <div class="profile-avatar-box" onclick="openModal('profileDetailsModal')" title="Edit Profile Details">
                <div class="profile-avatar-circle">
                    @if($user->avatar)
                        <img src="{{ asset($user->avatar) }}" alt="Avatar" class="profile-avatar-img">
                    @else
                        <svg width="34" height="34" viewBox="0 0 24 24" fill="#ffffff">
                            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        </svg>
                    @endif
                </div>
                <div class="profile-avatar-edit-badge" title="Edit Profile Details">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="#000000">
                        <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/>
                    </svg>
                </div>
            </div>

            <!-- Name, Phone & ID Pill -->
            <div class="profile-user-info">
                <div class="profile-user-name">
                    {{ $user->name }}
                </div>
                <div class="profile-user-subname">
                    @ {{ $user->username }} • {{ $user->phone }}
                </div>
                <div class="profile-id-box">
                    <span class="profile-id-text">
                        ID: {{ $playerIdDisplay ?? ($user->player_id ?? ('Lak' . str_pad($user->id, 4, '0', STR_PAD_LEFT))) }}
                    </span>
                    <button type="button" class="profile-id-copy-btn" onclick="copyUserId('{{ $playerIdDisplay ?? ($user->player_id ?? ('Lak' . str_pad($user->id, 4, '0', STR_PAD_LEFT))) }}')" title="Copy User ID">
                        <i class="fa-solid fa-copy"></i>
                        <span id="copyIdBtnText">Copy</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDE: Top Right Corner Main Balance Widget -->
        <div class="profile-header-right">
            <div class="profile-wallet-pill">
                <div class="wallet-pill-label">
                    <i class="fa-solid fa-wallet text-amber-400"></i>
                    <span>মেইন ওয়ালেট</span>
                </div>
                <div class="wallet-pill-amount">
                    ৳ {{ number_format($totalBalance, 2) }}
                </div>
                @if(($bonusBalance ?? 0) > 0)
                    <div style="font-size: 10px; color: #fbbf24; font-weight: 700; margin-top: 3px; display: flex; align-items: center; justify-content: flex-end; gap: 3px;">
                        <i class="fa-solid fa-gift"></i> <span>বোনাস: ৳ {{ number_format($bonusBalance, 2) }}</span>
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- ======================================================== -->
    <!-- 2. WALLET ACTIONS SECTION -->
    <!-- ======================================================== -->
    <div class="profile-section-card">
        <div class="profile-section-title">
            <i class="fa-solid fa-wallet"></i>
            <span>Wallet Options</span>
        </div>
        <div class="profile-tiles-row-2">
            <!-- Deposit -->
            <a href="{{ route('deposit.index') }}" class="profile-action-tile">
                <span class="tile-badge badge-new">NEW</span>
                <div class="tile-icon-box">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
                    </svg>
                </div>
                <span class="tile-label">ডিপোজিট (Deposit)</span>
            </a>

            <!-- Withdrawal -->
            <a href="{{ route('withdraw.index') }}" class="profile-action-tile">
                <span class="tile-badge badge-fast">FAST</span>
                <div class="tile-icon-box">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/>
                        <circle cx="12" cy="15" r="1.5"/>
                    </svg>
                </div>
                <span class="tile-label">উইথড্র (Withdrawal)</span>
            </a>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 3. RECORDS & HISTORY SECTION -->
    <!-- ======================================================== -->
    @php
        $cashbackService = app(\App\Services\VipCashbackService::class);
        $cbSummary = $cashbackService->getPlayerSummary($user);
    @endphp
    <div class="profile-section-card">
        <div class="profile-section-title">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Records & History</span>
        </div>
        <div class="profile-tiles-row-3">
            <!-- Transactions -->
            <div class="profile-action-tile" onclick="openModal('transactionRecordModal')">
                <span class="tile-badge badge-count" id="txBadgeCount">{{ $totalTransactionsCount }}</span>
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M18 17H6v-2h12v2zm0-4H6v-2h12v2zm0-4H6V7h12v2zM3 22l1.5-1.5L6 22l1.5-1.5L9 22l1.5-1.5L12 22l1.5-1.5L15 22l1.5-1.5L18 22l1.5-1.5L21 22V2l-1.5 1.5L18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2 7.5 3.5 6 2 4.5 3.5 3 2v20z"/>
                    </svg>
                </div>
                <span class="tile-label">লেনদেন</span>
            </div>

            <!-- Bet History -->
            <div class="profile-action-tile" onclick="openModal('betHistoryModal')">
                <span class="tile-badge badge-count" id="betBadgeCount">{{ $betRecords->total() ?? 0 }}</span>
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M3 13h2v-2H3v2zm0 4h2v-2H3v2zm0-8h2V7H3v2zm4 4h14v-2H7v2zm0 4h14v-2H7v2zM7 7v2h14V7H7z"/>
                    </svg>
                </div>
                <span class="tile-label">বেটিং হিস্ট্রি</span>
            </div>

            <!-- Turnover -->
            <div class="profile-action-tile" onclick="openModal('turnoverModal')">
                <span class="tile-badge badge-turnover">{{ $turnoverPercentage }}%</span>
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M12 4V1L8 5l4 4V6c3.31 0 6 2.69 6 6 0 1.01-.25 1.97-.7 2.8l1.46 1.46A7.93 7.93 0 0020 12c0-4.42-3.58-8-8-8zm0 14c-3.31 0-6-2.69-6-6 0-1.01.25-1.97.7-2.8L5.24 7.74A7.93 7.93 0 004 12c0 4.42 3.58 8 8 8v3l4-4-4-4v3z"/>
                    </svg>
                </div>
                <span class="tile-label">টার্নওভার</span>
            </div>
        </div>

        <div class="profile-tiles-row-3" style="margin-top: 8px;">
            <!-- VIP Cashback -->
            <div class="profile-action-tile" onclick="openModal('vipCashbackModal')">
                @if(($cbSummary['available_cashback'] ?? 0) > 0)
                    <span class="tile-badge badge-new" style="background: #fbbf24; color: #000; font-weight: 800;">
                        ৳{{ number_format($cbSummary['available_cashback'], 0) }}
                    </span>
                @endif
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .55-.45 1-1 1H6c-.55 0-1-.45-1-1v-1h14v1z"/>
                    </svg>
                </div>
                <span class="tile-label">ভিআইপি ক্যাশব্যাক</span>
            </div>

            <!-- Bonus Record -->
            <div class="profile-action-tile" onclick="openModal('bonusRecordModal')">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M20 6h-2.18c.11-.31.18-.65.18-1 0-1.66-1.34-3-3-3-1.05 0-1.96.54-2.5 1.35l-.5.65-.5-.65C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1h-2V5c0-.55.45-1 1-1zM9 4c.55 0 1 .45 1 1v1H8c-.55 0-1-.45-1-1s.45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h7v6h2V8h7v6z"/>
                    </svg>
                </div>
                <span class="tile-label">বোনাস রেকর্ড</span>
            </div>

            <!-- Agent Record -->
            <div class="profile-action-tile" onclick="openModal('localRecordModal')">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                    </svg>
                </div>
                <span class="tile-label">এজেন্ট রেকর্ড</span>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 4. OTHER PROFILE FUNCTIONS & SERVICES SECTION (GRID TILE STYLE) -->
    <!-- ======================================================== -->
    <div class="profile-section-card">
        <div class="profile-section-title">
            <i class="fa-solid fa-sliders"></i>
            <span>Settings & Services</span>
        </div>

        <div class="profile-tiles-row-3">
            <!-- 1. Profile Details & Avatar Edit -->
            <div class="profile-action-tile" onclick="openModal('profileDetailsModal')">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/>
                    </svg>
                </div>
                <span class="tile-label">প্রোফাইল তথ্য</span>
            </div>

            <!-- 2. Change Password -->
            <div class="profile-action-tile" onclick="openModal('changePasswordModal')">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M12.65 10C11.83 7.67 9.61 6 7 6c-3.31 0-6 2.69-6 6s2.69 6 6 6c2.61 0 4.83-1.67 5.65-4H17v2h2v-2h2v-2H12.65zM7 14c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z"/>
                    </svg>
                </div>
                <span class="tile-label">পাসওয়ার্ড</span>
            </div>

            <!-- 3. Phone Verification -->
            <div class="profile-action-tile" onclick="openModal('phoneVerificationModal')">
                <span class="tile-badge badge-new" style="background: {{ ($user->isPhoneVerified() ?? false) ? '#10b981' : '#f59e0b' }}; color: {{ ($user->isPhoneVerified() ?? false) ? '#fff' : '#000' }}; font-weight: 800;">
                    {{ ($user->isPhoneVerified() ?? false) ? 'Verified' : 'Unverified' }}
                </span>
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="{{ ($user->isPhoneVerified() ?? false) ? '#10b981' : '#f59e0b' }}">
                        <path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                    </svg>
                </div>
                <span class="tile-label">ফোন ভেরিফাই</span>
            </div>

            <!-- 4. Google Authenticator 2FA -->
            <div class="profile-action-tile" onclick="openModal('twoFactorModal')">
                <span class="tile-badge badge-new" style="background: {{ ($user->hasTwoFactorEnabled() ?? false) ? '#10b981' : '#64748b' }}; color: #fff; font-weight: 800;">
                    {{ ($user->hasTwoFactorEnabled() ?? false) ? '2FA ON' : '2FA OFF' }}
                </span>
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="{{ ($user->hasTwoFactorEnabled() ?? false) ? '#10b981' : '#38bdf8' }}">
                        <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/>
                    </svg>
                </div>
                <span class="tile-label">Google 2FA</span>
            </div>

            <!-- 5. Referral Network Portal -->
            <a href="{{ route('referral.index') }}" class="profile-action-tile" style="text-decoration:none; color:inherit;">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </div>
                <span class="tile-label">রেফারেল</span>
            </a>

            <!-- 6. Voucher Code Claim -->
            <div class="profile-action-tile" onclick="openModal('claimVoucherModal')">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                        <path d="M19.5 3.5L18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2 7.5 3.5 6 2 4.5 3.5 3 2v20l1.5-1.5L6 22l1.5-1.5L9 22l1.5-1.5L12 22l1.5-1.5L15 22l1.5-1.5L18 22l1.5-1.5L21 22V2l-1.5 1.5zM19 19.09H5V4.91h14v14.18zM6 15h12v2H6zm0-4h12v2H6zm0-4h12v2H6z"/>
                    </svg>
                </div>
                <span class="tile-label">ভাউচার কোড</span>
            </div>

            <!-- 7. PWA App Install -->
            <div class="profile-action-tile" onclick="triggerPwaInstall()">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#a855f7">
                        <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/>
                    </svg>
                </div>
                <span class="tile-label">অ্যাপ ইন্সটল</span>
            </div>

            <!-- 8. Live Support -->
            <a href="{{ $liveSupportUrl }}" target="_blank" class="profile-action-tile">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#06b6d4">
                        <path d="M12 1a9 9 0 0 0-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7a9 9 0 0 0-9-9z"/>
                    </svg>
                </div>
                <span class="tile-label">লাইভ সাপোর্ট</span>
            </a>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 8px;">
            <!-- 9. WhatsApp Support -->
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $whatsappNumber) }}" target="_blank" class="profile-action-tile">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#25D366">
                        <path d="M16.75 13.96c-.25-.13-1.47-.72-1.7-.81-.22-.08-.39-.13-.55.13-.16.25-.64.81-.78.97-.14.16-.29.18-.54.06s-1.05-.39-2-1.23c-.74-.66-1.24-1.47-1.39-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.44.13-.15.17-.25.25-.42.08-.17.04-.31-.02-.44-.06-.13-.55-1.33-.76-1.82-.2-.48-.41-.41-.56-.42h-.48c-.16 0-.42.06-.64.3-.22.25-.85.83-.85 2.03 0 1.2.87 2.36.99 2.52.12.16 1.72 2.62 4.16 3.67.58.25 1.03.4 1.39.51.58.18 1.11.16 1.53.1.47-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.15-1.18-.06-.11-.21-.18-.46-.31zM12 2a10 10 0 0 0-8.58 15.11L2 22l4.98-1.3A10 10 0 1 0 12 2z"/>
                    </svg>
                </div>
                <span class="tile-label">হোয়াটসঅ্যাপ</span>
            </a>

            <!-- 10. Logout -->
            <a href="{{ route('profile.logout') }}" class="profile-action-tile" style="border: 1px solid rgba(239,68,68,0.4); background: rgba(239,68,68,0.1);">
                <div class="tile-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#ef4444">
                        <path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/>
                    </svg>
                </div>
                <span class="tile-label" style="color:#ef4444;">লগআউট</span>
            </a>
        </div>

        <!-- Theme Mode Switcher Strip -->
        <div style="background:var(--surface-subcard, #1e293b); border:1px solid var(--border-subtle, #334155); border-radius:14px; padding:10px; margin-top:10px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                <div style="display:flex; align-items:center; gap:6px; font-size:11.5px; font-weight:800; color:var(--brand-primary, #ffd700);">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>থিম মোড (Theme Mode)</span>
                </div>
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:6px;">
                <button type="button" onclick="setPlayerTheme('default')" data-theme-mode="default" class="theme-mode-btn" style="padding:6px 4px; border-radius:8px; font-size:11px; font-weight:bold; display:flex; align-items:center; justify-content:center; gap:4px; border:none; cursor:pointer;">
                    <i class="fa-solid fa-palette text-[10px]"></i>
                    <span>Default</span>
                </button>
                <button type="button" onclick="setPlayerTheme('dark')" data-theme-mode="dark" class="theme-mode-btn" style="padding:6px 4px; border-radius:8px; font-size:11px; font-weight:bold; display:flex; align-items:center; justify-content:center; gap:4px; border:none; cursor:pointer;">
                    <i class="fa-solid fa-moon text-[10px]"></i>
                    <span>Dark</span>
                </button>
                <button type="button" onclick="setPlayerTheme('light')" data-theme-mode="light" class="theme-mode-btn" style="padding:6px 4px; border-radius:8px; font-size:11px; font-weight:bold; display:flex; align-items:center; justify-content:center; gap:4px; border:none; cursor:pointer;">
                    <i class="fa-solid fa-sun text-[10px]"></i>
                    <span>Light</span>
                </button>
            </div>
        </div>
    </div>

</div>

<!-- ======================================================== -->
<!-- MODAL: VIP CASHBACK -->
<!-- ======================================================== -->
<div id="vipCashbackModal" class="profile-modal-overlay">
    <div class="profile-modal-card" style="max-width: 520px; border: 1px solid rgba(251, 191, 36, 0.3); background: linear-gradient(155deg, #0b1120 0%, #0f172a 100%);">
        <button class="profile-modal-close" onclick="closeModal('vipCashbackModal')">&times;</button>
        
        <!-- Header -->
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-right: 28px;">
            <div style="color: #fbbf24; display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 900;">
                <span style="width: 28px; height: 28px; border-radius: 8px; background: rgba(251, 191, 36, 0.15); border: 1px solid rgba(251, 191, 36, 0.3); display: inline-flex; align-items: center; justify-content: center; color: #fbbf24; font-size: 13px;">
                    <i class="fa-solid fa-crown"></i>
                </span>
                <span>ভিআইপি ক্যাশব্যাক</span>
            </div>
            <span style="background: {{ $cbSummary['is_enabled'] ? 'rgba(251, 191, 36, 0.15)' : 'rgba(239, 68, 68, 0.15)' }}; border: 1px solid {{ $cbSummary['is_enabled'] ? 'rgba(251, 191, 36, 0.35)' : 'rgba(239, 68, 68, 0.35)' }}; color: {{ $cbSummary['is_enabled'] ? '#fbbf24' : '#f87171' }}; border-radius: 999px; padding: 3px 10px; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                <i class="fa-solid {{ $cbSummary['is_enabled'] ? 'fa-bolt' : 'fa-power-off' }}" style="font-size: 9px;"></i>
                <span>ভিআইপি ক্যাশব্যাক</span>
            </span>
        </div>

        <!-- 3-Grid Metrics (Rate Hidden) -->
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 12px;">
            <div style="background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 10px 12px;">
                <div style="font-size: 10.5px; color: #94a3b8; font-weight: 600;">উপযুক্ত মোট বেট</div>
                <div style="font-size: 15px; font-weight: 800; color: #e2e8f0; margin-top: 2px;">৳ {{ number_format($cbSummary['total_eligible_bet'], 2) }}</div>
            </div>
            <div style="background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 10px 12px;">
                <div style="font-size: 10.5px; color: #94a3b8; font-weight: 600;">সর্বমোট অর্জিত</div>
                <div style="font-size: 15px; font-weight: 800; color: #10b981; margin-top: 2px;">৳ {{ number_format($cbSummary['total_cashback_earned'], 2) }}</div>
            </div>
            <div style="background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 10px 12px;">
                <div style="font-size: 10.5px; color: #94a3b8; font-weight: 600;">ইতোমধ্যে ক্লেইমকৃত</div>
                <div style="font-size: 15px; font-weight: 800; color: #cbd5e1; margin-top: 2px;">৳ {{ number_format($cbSummary['previously_claimed_cashback'], 2) }}</div>
            </div>
        </div>

        <!-- Available Box & Action -->
        <div style="background: linear-gradient(135deg, rgba(30, 41, 59, 0.9) 0%, rgba(15, 23, 42, 0.95) 100%); border: 1px solid rgba(251, 191, 36, 0.3); border-radius: 14px; padding: 12px; margin-bottom: 12px;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                <div>
                    <div style="font-size: 10.5px; color: #94a3b8; font-weight: 700; text-transform: uppercase;">দাবিযোগ্য ক্যাশব্যাক</div>
                    <div style="font-size: 20px; font-weight: 900; color: #fbbf24; margin-top: 2px;">৳ {{ number_format($cbSummary['available_cashback'], 2) }} <span style="font-size: 11px; color: #94a3b8;">BDT</span></div>
                </div>

                <button type="button" id="btnClaimVipCashbackBlade" 
                        {{ (!$cbSummary['can_claim'] || $cbSummary['available_cashback'] <= 0) ? 'disabled' : '' }}
                        onclick="claimVipCashbackBlade()"
                        style="background: {{ ($cbSummary['can_claim'] && $cbSummary['available_cashback'] > 0) ? 'linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%)' : 'rgba(255, 255, 255, 0.08)' }}; color: {{ ($cbSummary['can_claim'] && $cbSummary['available_cashback'] > 0) ? '#0f172a' : '#64748b' }}; border: none; border-radius: 10px; padding: 10px 18px; font-size: 12px; font-weight: 800; cursor: {{ ($cbSummary['can_claim'] && $cbSummary['available_cashback'] > 0) ? 'pointer' : 'not-allowed' }}; display: inline-flex; align-items: center; gap: 6px; box-shadow: {{ ($cbSummary['can_claim'] && $cbSummary['available_cashback'] > 0) ? '0 4px 12px rgba(251, 191, 36, 0.3)' : 'none' }};">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                    <span>ক্যাশব্যাক ক্লেইম করুন</span>
                </button>
            </div>

            @if($cbSummary['available_cashback'] <= 0)
                <div style="background: rgba(0, 0, 0, 0.3); border-radius: 8px; padding: 8px 10px; font-size: 11px; color: #94a3b8; display: flex; align-items: center; gap: 6px; margin-top: 10px;">
                    <i class="fa-solid fa-circle-info" style="color: #fbbf24; font-size: 12px;"></i>
                    <span>বর্তমানে কোনো দাবিযোগ্য ক্যাশব্যাক নেই। নতুন ক্যাশব্যাক অর্জন করতে যেকোনো গেমসে বেট সম্পন্ন করুন।</span>
                </div>
            @else
                <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 8px; padding: 8px 10px; font-size: 11px; color: #34d399; display: flex; align-items: center; gap: 6px; margin-top: 10px;">
                    <i class="fa-solid fa-circle-check" style="font-size: 12px;"></i>
                    <span>{{ $cbSummary['unclaimed_bets_count'] }} টি উপযুক্ত বেট থেকে ক্যাশব্যাক দাবি করার জন্য প্রস্তুত!</span>
                </div>
            @endif
        </div>

        <!-- History Accordion -->
        <div>
            <button type="button" onclick="const el = document.getElementById('bladeCashbackHistoryDrawer'); if (el) { el.style.display = el.style.display === 'none' ? 'flex' : 'none'; }" style="width: 100%; background: rgba(255, 255, 255, 0.04); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 10px; padding: 9px 12px; font-size: 11.5px; font-weight: 700; color: #cbd5e1; display: flex; align-items: center; justify-content: space-between; cursor: pointer;">
                <span style="display: flex; align-items: center; gap: 6px;">
                  <i class="fa-solid fa-receipt" style="color: #fbbf24;"></i>
                    <span>ক্যাশব্যাক ক্লেইম ইতিহাস</span>
                    @if(count($cbSummary['claims_history']) > 0)
                        <span style="background: rgba(251, 191, 36, 0.2); color: #fbbf24; border-radius: 999px; padding: 1px 7px; font-size: 10px; font-weight: 800;">{{ count($cbSummary['claims_history']) }}</span>
                    @endif
                </span>
                <i class="fa-solid fa-chevron-down" style="font-size: 10px; color: #94a3b8;"></i>
            </button>

            <div id="bladeCashbackHistoryDrawer" style="display: none; margin-top: 8px; max-height: 240px; overflow-y: auto; background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 10px; padding: 8px; flex-direction: column; gap: 6px;">
                @forelse($cbSummary['claims_history'] as $ch)
                    <div style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 8px; padding: 8px 10px; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <div style="font-size: 11px; font-weight: 800; color: #f1f5f9; font-family: monospace;">{{ $ch['reference'] }}</div>
                            <div style="font-size: 9.5px; color: #94a3b8; margin-top: 2px;">{{ $ch['date_formatted'] }} • ({{ $ch['bets_count'] }} বেট)</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 12px; font-weight: 900; color: #10b981;">+৳ {{ number_format($ch['amount'], 2) }}</div>
                            <div style="font-size: 9px; color: #64748b;">বেট: ৳ {{ number_format($ch['bet_amount'], 2) }}</div>
                        </div>
                    </div>
                @empty
                    <div style="text-align: center; padding: 16px 8px; color: #64748b; font-size: 11px;">
                        <i class="fa-solid fa-crown" style="font-size: 20px; color: #334155; display: block; margin-bottom: 6px;"></i>
                        কোনো পূর্ববর্তী ক্লেইম রেকর্ড পাওয়া যায়নি।
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: BET RECORD / BET HISTORY -->
<!-- ======================================================== -->
<div id="betHistoryModal" class="profile-modal-overlay">
    <div class="profile-modal-card">
        <button class="profile-modal-close" onclick="closeModal('betHistoryModal')">&times;</button>
        <h3 style="color:#ffd700; margin-bottom:12px; font-size:16px; font-weight:800; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-trophy text-amber-400"></i>
            <span>Betting History</span>
        </h3>
        <div style="font-size:12px; color:#94a3b8; margin-bottom:14px;">আপনার বেটিং ও ম্যাচ প্রেডিকশন রেকর্ড:</div>

        <div style="display:flex; flex-direction:column; gap:8px;">
            @php $displayedBetsCount = 0; @endphp
            @forelse($betRecords as $bet)
                @php
                    $statusLower = strtolower($bet->status ?? '');
                    if (in_array($statusLower, ['pending', 'open', 'unsettled', 'refunded'])) {
                        continue;
                    }
                    $winAmt = (float)($bet->win_amount ?? 0);
                    $betAmt = (float)($bet->amount ?? 0);
                    if ($winAmt <= 0 && $betAmt <= 0) {
                        continue;
                    }
                    $isWin = in_array($statusLower, ['win', 'won']) || ($winAmt > $betAmt) || ($winAmt > 0 && $betAmt == 0);
                    $displayAmt = $isWin ? ($winAmt > 0 ? $winAmt : $betAmt) : $betAmt;
                    $displayedBetsCount++;
                @endphp
                <div style="background:#0f172a; border:1px solid #334155; border-radius:10px; padding:11px 13px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <div style="font-weight:700; font-size:13.5px; color:#ffffff; margin-bottom:4px;">{{ $bet->game_name ?: 'Game' }}</div>
                        <div style="font-size:11px; color:#94a3b8; display:flex; align-items:center; gap:5px;">
                            <i class="fa-regular fa-clock" style="font-size:10px; opacity:0.7;"></i>
                            <span>{{ $bet->created_at ? $bet->created_at->format('d M, h:i A') : '' }}</span>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:13px; font-weight:800; color:{{ $isWin ? '#10b981' : '#ef4444' }}; margin-bottom:3px;">
                            {{ $isWin ? '+' : '-' }}৳ {{ number_format($displayAmt, 2) }}
                        </div>
                        <span style="font-size:10px; text-transform:uppercase; font-weight:800; letter-spacing:0.5px; padding:2px 8px; border-radius:4px; 
                            background:{{ $isWin ? 'rgba(16,185,129,0.18)' : 'rgba(239,68,68,0.18)' }}; 
                            color:{{ $isWin ? '#10b981' : '#ef4444' }};
                            border:1px solid {{ $isWin ? 'rgba(16,185,129,0.35)' : 'rgba(239,68,68,0.35)' }};">
                            {{ $isWin ? 'WIN' : 'LOSS' }}
                        </span>
                    </div>
                </div>
            @empty
                <div style="text-align:center; padding:24px 10px; color:#64748b; font-size:12px;">কোনো বেট রেকর্ড পাওয়া যায়নি।</div>
            @endforelse
            @if(isset($displayedBetsCount) && $displayedBetsCount === 0 && count($betRecords) > 0)
                <div style="text-align:center; padding:24px 10px; color:#64748b; font-size:12px;">কোনো উইন/লস বেট রেকর্ড পাওয়া যায়নি।</div>
            @endif
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: TURNOVER METRICS & PROGRESS -->
<!-- ======================================================== -->
<div id="turnoverModal" class="profile-modal-overlay">
    <div class="profile-modal-card">
        <button class="profile-modal-close" onclick="closeModal('turnoverModal')">&times;</button>
        <h3 style="color:#ffd700; margin-bottom:12px; font-size:16px; font-weight:800; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-arrows-rotate text-amber-400"></i>
            <span>Turnover Progress & Targets</span>
        </h3>

        <div style="background:#0f172a; border:1px solid #334155; border-radius:12px; padding:15px; margin-bottom:15px;">
            <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:8px;">
                <span style="color:#aaa;">টার্নওভার অগ্রগতি (Progress)</span>
                <span style="color:#00ffcc; font-weight:bold;">{{ $turnoverPercentage }}%</span>
            </div>
            <div style="width:100%; height:10px; background:#1e293b; border-radius:5px; overflow:hidden;">
                <div style="width:{{ $turnoverPercentage }}%; height:100%; background:linear-gradient(90deg, #ff8008, #ffc837); border-radius:5px;"></div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; margin-bottom:15px;">
            <div style="background:#0f172a; border:1px solid #334155; border-radius:10px; padding:10px; text-align:center;">
                <div style="font-size:10.5px; color:#888;">প্রয়োজনীয় টার্নওভার</div>
                <div style="font-size:13px; font-weight:bold; color:#ffd700; margin-top:3px;">৳ {{ number_format($turnoverRequired, 2) }}</div>
            </div>
            <div style="background:#0f172a; border:1px solid #334155; border-radius:10px; padding:10px; text-align:center;">
                <div style="font-size:10.5px; color:#888;">সম্পন্ন টার্নওভার</div>
                <div style="font-size:13px; font-weight:bold; color:#10b981; margin-top:3px;">৳ {{ number_format($turnoverCompleted, 2) }}</div>
            </div>
            <div style="background:#0f172a; border:1px solid #334155; border-radius:10px; padding:10px; text-align:center;">
                <div style="font-size:10.5px; color:#888;">বাকি টার্নওভার</div>
                <div style="font-size:13px; font-weight:bold; color:#ef4444; margin-top:3px;">৳ {{ number_format($turnoverRemaining, 2) }}</div>
            </div>
        </div>

        <div style="font-size:11.5px; color:#aaa; line-height:1.6; background:rgba(255,215,0,0.06); border:1px solid rgba(255,215,0,0.2); border-radius:10px; padding:10px; display:flex; align-items:flex-start; gap:8px;">
            <i class="fa-solid fa-lightbulb text-amber-400 text-sm mt-0.5"></i>
            <div><strong>টার্নওভার টিপস:</strong> আপনি যেকোনো ক্যাসিনো, স্লট বা স্পোর্টস বেট প্লে করলেই আপনার টার্নওভার স্বয়ংক্রিয়ভাবে পূর্ণ হতে থাকবে। ১০০% পূর্ণ হলে উইথড্র করতে পারবেন।</div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: LOCAL RECORD (AGENT REQUESTS) -->
<!-- ======================================================== -->
<div id="localRecordModal" class="profile-modal-overlay">
    <div class="profile-modal-card">
        <button class="profile-modal-close" onclick="closeModal('localRecordModal')">&times;</button>
        <h3 style="color:#ffd700; margin-bottom:12px; font-size:16px; font-weight:800; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-location-dot text-amber-400"></i>
            <span>Local Cashier & Agent Records</span>
        </h3>

        <div style="display:flex; flex-direction:column; gap:8px;">
            @forelse($localRecords as $req)
                <div style="background:#0f172a; border:1px solid #334155; border-radius:10px; padding:10px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <div style="font-weight:bold; font-size:12.5px; color:#fff;">Req: {{ $req->request_number }}</div>
                        <div style="font-size:10.5px; color:#888;">{{ $req->created_at->format('d M, h:i A') }}</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:13px; font-weight:bold; color:#ffd700;">৳ {{ number_format($req->amount, 2) }}</div>
                        <span style="font-size:10px; text-transform:uppercase; font-weight:bold; padding:1px 6px; border-radius:4px; background:rgba(255,215,0,0.2); color:#ffd700;">
                            {{ $req->status }}
                        </span>
                    </div>
                </div>
            @empty
                <div style="text-align:center; padding:20px; color:#666; font-size:12px;">কোনো লোকাল এজেন্ট রেকর্ড নেই।</div>
            @endforelse
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: BONUS RECORD -->
<!-- ======================================================== -->
<div id="bonusRecordModal" class="profile-modal-overlay">
    <div class="profile-modal-card">
        <button class="profile-modal-close" onclick="closeModal('bonusRecordModal')">&times;</button>
        <h3 style="color:#ffd700; margin-bottom:12px; font-size:16px; font-weight:800; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-gift text-amber-400"></i>
            <span>Bonus Record & Cashback</span>
        </h3>

        <div style="display:flex; flex-direction:column; gap:8px;">
            @forelse($bonusRecords as $bRec)
                <div style="background:#0f172a; border:1px solid #334155; border-radius:10px; padding:10px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <div style="font-weight:bold; font-size:12.5px; color:#00ffcc;">{{ $bRec->description ?: 'Bonus Credited' }}</div>
                        <div style="font-size:10.5px; color:#888;">{{ $bRec->created_at->format('d M, h:i A') }}</div>
                    </div>
                    <div style="font-size:13px; font-weight:bold; color:#10b981;">
                        +৳ {{ number_format($bRec->amount, 2) }}
                    </div>
                </div>
            @empty
                <div style="text-align:center; padding:20px; color:#666; font-size:12px;">কোনো বোনাস রেকর্ড নেই।</div>
            @endforelse
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: TRANSACTION RECORD -->
<!-- ======================================================== -->
<div id="transactionRecordModal" class="profile-modal-overlay">
    <div class="profile-modal-card" style="max-width: 540px; border: 1px solid rgba(251, 191, 36, 0.3); background: linear-gradient(145deg, #0f172a 0%, #1e293b 100%); box-shadow: 0 20px 40px rgba(0,0,0,0.7), 0 0 30px rgba(245, 158, 11, 0.15); border-radius: 20px;">
        <button class="profile-modal-close" onclick="closeModal('transactionRecordModal')">&times;</button>
        
        <!-- Header Title -->
        <div style="margin-bottom:14px; border-b:1px solid rgba(255,255,255,0.08); padding-bottom:10px;">
            <h3 style="color:#fbbf24; font-size:17px; font-weight:900; display:flex; align-items:center; gap:10px; margin:0;">
                <div style="width:34px; height:34px; border-radius:10px; background:rgba(251,191,36,0.15); border:1px solid rgba(251,191,36,0.3); display:flex; align-items:center; justify-content:center; color:#fbbf24; font-size:15px;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <span>Transaction History Log</span>
            </h3>
            <div style="font-size:11px; color:#94a3b8; margin-top:4px;">সকল ডিপোজিট, উইথড্র, বোনাস ও লেনদেনের সম্পূর্ণ রেকর্ড।</div>
        </div>

        <!-- Filter Pill Tabs: All, Deposit + Top-Up, Withdraw, Bonus -->
        @php $currTxType = request('type', 'all'); @endphp
        <div style="display:flex; gap:6px; margin-bottom:14px; overflow-x:auto; padding-bottom:4px; scrollbar-width:none;">
            <a href="{{ route('profile.index', ['type' => 'all']) }}#transactionRecordModal"
               style="padding:7px 14px; border-radius:10px; border:1px solid; font-size:11px; text-decoration:none; whitespace:nowrap; transition:all 0.2s; {{ $currTxType === 'all' ? 'background:linear-gradient(135deg, #f59e0b, #d97706); color:#0f172a; font-weight:800; border-color:#fbbf24; shadow:0 4px 12px rgba(245,158,11,0.3);' : 'background:#0f172a; color:#94a3b8; border-color:#334155;' }}">
                <i class="fa-solid fa-list-ul mr-1"></i> All Logs
            </a>
            <a href="{{ route('profile.index', ['type' => 'deposit']) }}#transactionRecordModal"
               style="padding:7px 14px; border-radius:10px; border:1px solid; font-size:11px; text-decoration:none; whitespace:nowrap; transition:all 0.2s; {{ $currTxType === 'deposit' ? 'background:linear-gradient(135deg, #10b981, #059669); color:#ffffff; font-weight:800; border-color:#34d399;' : 'background:#0f172a; color:#94a3b8; border-color:#334155;' }}">
                <i class="fa-solid fa-circle-down mr-1"></i> Deposit & Top-Up
            </a>
            <a href="{{ route('profile.index', ['type' => 'withdraw']) }}#transactionRecordModal"
               style="padding:7px 14px; border-radius:10px; border:1px solid; font-size:11px; text-decoration:none; whitespace:nowrap; transition:all 0.2s; {{ $currTxType === 'withdraw' ? 'background:linear-gradient(135deg, #f43f5e, #e11d48); color:#ffffff; font-weight:800; border-color:#fb7185;' : 'background:#0f172a; color:#94a3b8; border-color:#334155;' }}">
                <i class="fa-solid fa-circle-up mr-1"></i> Withdraw & Cashout
            </a>
            <a href="{{ route('profile.index', ['type' => 'bonus']) }}#transactionRecordModal"
               style="padding:7px 14px; border-radius:10px; border:1px solid; font-size:11px; text-decoration:none; whitespace:nowrap; transition:all 0.2s; {{ $currTxType === 'bonus' ? 'background:linear-gradient(135deg, #8b5cf6, #7c3aed); color:#ffffff; font-weight:800; border-color:#a78bfa;' : 'background:#0f172a; color:#94a3b8; border-color:#334155;' }}">
                <i class="fa-solid fa-gift mr-1"></i> Bonus & Rewards
            </a>
        </div>

        <!-- Transaction List Items -->
        <div style="display:flex; flex-direction:column; gap:10px; max-height:420px; overflow-y:auto; padding-right:4px;">
            @forelse($transactions as $tx)
                @php
                    $typeStr = strtolower($tx->type ?? '');
                    $descStr = strtolower($tx->description ?? '');
                    if (
                        in_array($typeStr, ['bet', 'win', 'game_bet', 'wager', 'stake', 'debit_bet', 'casino_bet', 'bet_refund', 'bet_rollback', 'bet_cancel', 'game_win', 'game_loss'])
                        || str_contains($descStr, 'bet refund')
                        || str_contains($descStr, 'game play')
                        || str_contains($descStr, 'bet cancel')
                        || str_contains($descStr, 'bet rollback')
                        || str_contains($descStr, '(bet:')
                        || str_starts_with($descStr, 'bet:')
                    ) {
                        continue;
                    }

                    $isAdminWithdraw = ($typeStr === 'admin_withdrawal');
                    $isAgentWithdraw = ($typeStr === 'agent_withdrawal');
                    $isWithdraw = $isAdminWithdraw || $isAgentWithdraw || in_array($typeStr, ['withdraw', 'withdrawal', 'cashout', 'debit', 'admin_debit']);

                    $isGatewayDeposit = ($typeStr === 'deposit' || $typeStr === 'gateway_deposit');
                    $isAgentDeposit = ($typeStr === 'agent_deposit' || $typeStr === 'agent_credit');
                    $isDeposit = $isGatewayDeposit || $isAgentDeposit || in_array($typeStr, ['topup', 'credit', 'admin_credit']);

                    $isBonus = in_array($typeStr, ['bonus', 'referral', 'cashback', 'commission', 'reward', 'daily_checkin', 'claim']);
                    $isRefund = in_array($typeStr, ['refund', 'refunded']);

                    $isCredit = $isDeposit || $isBonus || $isRefund || $typeStr === 'win';
                    $sign = $isCredit ? '+' : '-';

                    // Color Coding & Visual Styling per Transaction Type & Source
                    if ($isAdminWithdraw) {
                        $typeColor = '#f43f5e'; // Red/Rose
                        $badgeBg = 'rgba(244, 63, 94, 0.15)';
                        $badgeBorder = 'rgba(244, 63, 94, 0.3)';
                        $badgeIcon = 'fa-building-columns';
                        $typeBadgeBg = 'rgba(245, 158, 11, 0.2)';
                        $typeBadgeColor = '#fbbf24';
                    } elseif ($isAgentWithdraw) {
                        $typeColor = '#e11d48'; // Dark Red / Rose
                        $badgeBg = 'rgba(225, 29, 72, 0.15)';
                        $badgeBorder = 'rgba(225, 29, 72, 0.3)';
                        $badgeIcon = 'fa-user-shield';
                        $typeBadgeBg = 'rgba(168, 85, 247, 0.2)';
                        $typeBadgeColor = '#c084fc';
                    } elseif ($isAgentDeposit) {
                        $typeColor = '#38bdf8'; // Sky Blue
                        $badgeBg = 'rgba(56, 189, 248, 0.15)';
                        $badgeBorder = 'rgba(56, 189, 248, 0.3)';
                        $badgeIcon = 'fa-hand-holding-dollar';
                        $typeBadgeBg = 'rgba(56, 189, 248, 0.2)';
                        $typeBadgeColor = '#38bdf8';
                    } elseif ($isDeposit) {
                        $typeColor = '#10b981'; // Emerald Green
                        $badgeBg = 'rgba(16, 185, 129, 0.15)';
                        $badgeBorder = 'rgba(16, 185, 129, 0.3)';
                        $badgeIcon = 'fa-circle-down';
                        $typeBadgeBg = 'rgba(16, 185, 129, 0.2)';
                        $typeBadgeColor = '#34d399';
                    } elseif ($isBonus) {
                        $typeColor = '#ffd700'; // Gold
                        $badgeBg = 'rgba(255, 215, 0, 0.15)';
                        $badgeBorder = 'rgba(255, 215, 0, 0.3)';
                        $badgeIcon = 'fa-gift';
                        $typeBadgeBg = 'rgba(255, 215, 0, 0.2)';
                        $typeBadgeColor = '#ffd700';
                    } elseif ($isRefund) {
                        $typeColor = '#06b6d4'; // Cyan
                        $badgeBg = 'rgba(6, 182, 212, 0.15)';
                        $badgeBorder = 'rgba(6, 182, 212, 0.3)';
                        $badgeIcon = 'fa-rotate-left';
                        $typeBadgeBg = 'rgba(6, 182, 212, 0.2)';
                        $typeBadgeColor = '#22d3ee';
                    } else {
                        $typeColor = '#f43f5e';
                        $badgeBg = 'rgba(244, 63, 94, 0.15)';
                        $badgeBorder = 'rgba(244, 63, 94, 0.3)';
                        $badgeIcon = 'fa-circle-up';
                        $typeBadgeBg = 'rgba(244, 63, 94, 0.2)';
                        $typeBadgeColor = '#fb7185';
                    }

                    // Live Status Normalization & High-Contrast Visual Badges
                    $statusRaw = strtolower($tx->status ?? 'completed');
                    $descRaw = strtolower($tx->description ?? '');
                    if (in_array($statusRaw, ['approved', 'completed', 'success', 'active'])) {
                        if ($typeStr === 'refund' || str_contains($descRaw, 'refund')) {
                            $statusRaw = 'refunded';
                        } elseif (str_contains($descRaw, 'reject') || str_contains($descRaw, 'declined')) {
                            $statusRaw = 'rejected';
                        } elseif (str_contains($descRaw, 'cancel')) {
                            $statusRaw = 'cancelled';
                        }
                    }

                    if (in_array($statusRaw, ['approved', 'completed', 'success', 'active'])) {
                        $statusText = $locale === 'bn' ? 'অনুমোদিত' : 'Approved';
                        $statusEnglish = 'Success';
                        $statusBadgeClass = 'background:#065f46; color:#34d399; border:1px solid #059669;';
                        $statusIcon = 'fa-circle-check';
                    } elseif (in_array($statusRaw, ['pending', 'processing', 'received'])) {
                        $statusText = $statusRaw === 'received' ? ($locale === 'bn' ? 'প্রসেসিং' : 'In Process') : ($locale === 'bn' ? 'অপেক্ষমাণ' : 'Pending');
                        $statusEnglish = 'Pending';
                        $statusBadgeClass = 'background:#78350f; color:#fbbf24; border:1px solid #d97706;';
                        $statusIcon = 'fa-clock';
                    } elseif (in_array($statusRaw, ['refunded', 'refund'])) {
                        $statusText = $locale === 'bn' ? 'রিফান্ডকৃত' : 'Refunded';
                        $statusEnglish = 'Refunded';
                        $statusBadgeClass = 'background:#075985; color:#38bdf8; border:1px solid #0284c7;';
                        $statusIcon = 'fa-rotate-left';
                    } elseif (in_array($statusRaw, ['cancelled', 'canceled', 'rejected', 'declined', 'failed'])) {
                        $isExplicitRejected = in_array($statusRaw, ['rejected', 'declined']);
                        $statusText = $locale === 'bn' ? ($isExplicitRejected ? 'প্রত্যাখ্যাত' : 'বাতিলকৃত') : ($isExplicitRejected ? 'Rejected' : 'Cancelled');
                        $statusEnglish = $isExplicitRejected ? 'Rejected' : 'Cancelled';
                        $statusBadgeClass = 'background:#881337; color:#fb7185; border:1px solid #e11d48;';
                        $statusIcon = 'fa-ban';
                    } else {
                        $statusText = ucfirst($statusRaw);
                        $statusEnglish = ucfirst($statusRaw);
                        $statusBadgeClass = 'background:#374151; color:#9ca3af; border:1px solid #4b5563;';
                        $statusIcon = 'fa-circle-info';
                    }

                    $dateFormatted = $tx->created_at ? \Carbon\Carbon::parse($tx->created_at)->setTimezone('Asia/Dhaka')->format('d M Y, h:i A') : 'N/A';
                    $displayTitle = $tx->description ?: ($tx->type_label ?? ucfirst($typeStr));
                    $processedBy = $tx->processed_by ?? null;
                @endphp
                <div style="background:linear-gradient(135deg, #0b1329 0%, #0f172a 100%); border:1px solid rgba(255,255,255,0.07); border-radius:14px; padding:12px 14px; display:flex; justify-content:space-between; align-items:center; gap:10px; transition:all 0.2s;" onmouseover="this.style.borderColor='rgba(251,191,36,0.3)'" onmouseout="this.style.borderColor='rgba(255,255,255,0.07)'">
                    <div style="display:flex; align-items:center; gap:10px; min-width:0;">
                        <!-- Category Icon -->
                        <div style="width:36px; height:36px; border-radius:10px; background:{{ $badgeBg }}; border:1px solid {{ $badgeBorder }}; display:flex; align-items:center; justify-content:center; color:{{ $typeColor }}; font-size:14px; flex-shrink:0;">
                            <i class="fa-solid {{ $badgeIcon }}"></i>
                        </div>

                        <div style="min-width:0;">
                            <div style="font-weight:800; font-size:12.5px; color:#ffffff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                {{ $displayTitle }}
                            </div>
                            <div style="font-size:10px; color:#94a3b8; margin-top:3px; display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                <span style="font-weight:600;"><i class="fa-regular fa-clock text-slate-400 mr-0.5"></i> {{ $dateFormatted }}</span>
                                <span style="font-size:9px; font-weight:800; padding:1px 6px; border-radius:4px; background:{{ $typeBadgeBg }}; color:{{ $typeBadgeColor }}; text-transform:uppercase;">
                                    {{ $tx->type_label ?? ucfirst($typeStr) }}
                                </span>
                                @if($processedBy)
                                    <span style="font-size:9px; font-weight:600; color:#cbd5e1; background:rgba(255,255,255,0.06); padding:1px 6px; border-radius:4px; border:1px solid rgba(255,255,255,0.1);">
                                        <i class="fa-solid fa-user-gear text-amber-400 mr-0.5"></i> {{ $processedBy }}
                                    </span>
                                @endif
                                @if(isset($tx->account_number) && $tx->account_number && $tx->account_number !== 'N/A')
                                    <span style="font-size:9.5px; font-weight:700; color:#38bdf8; background:rgba(56, 189, 248, 0.12); padding:1px 6px; border-radius:4px; border:1px solid rgba(56, 189, 248, 0.25); display:inline-flex; align-items:center; gap:3px; font-family:monospace;">
                                        <i class="fa-solid fa-phone" style="font-size:8px;"></i> {{ $tx->account_number }}
                                    </span>
                                @endif
                                @if(isset($tx->reference_id) && $tx->reference_id)
                                    <span style="font-family:monospace; color:#64748b; font-size:9px;">#{{ $tx->reference_id }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Right Side: Amount, Status Badge & Balance -->
                    <div style="text-align:right; flex-shrink:0; display:flex; flex-direction:column; align-items:flex-end; gap:3px;">
                        <div style="font-size:14px; font-weight:900; color:{{ $typeColor }}; font-family:monospace;">
                            {{ $sign }}৳ {{ number_format($tx->amount, 2) }}
                        </div>
                        
                        <!-- Live Explicit Status Badge -->
                        <span style="font-size:9.5px; font-weight:800; padding:2px 8px; border-radius:6px; text-transform:uppercase; display:inline-flex; align-items:center; gap:4px; {{ $statusBadgeClass }}">
                            <i class="fa-solid {{ $statusIcon }}"></i>
                            <span>{{ $statusText }}</span>
                            @if($locale === 'bn')
                                <span style="font-size:8px; opacity:0.85; margin-left:1px;">({{ $statusEnglish }})</span>
                            @endif
                        </span>

                        @if(isset($tx->balance_after) && $tx->balance_after !== null && $tx->balance_after > 0)
                            <div style="font-size:9.5px; color:#64748b; margin-top:1px; font-weight:600;">Bal: ৳{{ number_format($tx->balance_after, 2) }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <div style="text-align:center; padding:32px 12px; color:#64748b; font-size:12px; background:rgba(15,23,42,0.5); border-radius:14px; border:1px dashed rgba(255,255,255,0.1);">
                    <i class="fa-solid fa-folder-open" style="font-size:24px; color:#475569; margin-bottom:8px; display:block;"></i>
                    কোনো লেনদেন রেকর্ড পাওয়া যায়নি।
                </div>
            @endforelse
        </div>

        @if(isset($transactions) && method_exists($transactions, 'hasPages') && $transactions->hasPages())
            <div style="margin-top:14px; border-t:1px solid rgba(255,255,255,0.08); padding-top:10px;">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: PROFILE DETAILS & EDIT -->
<!-- ======================================================== -->
<div id="profileDetailsModal" class="profile-modal-overlay">
    <div class="profile-modal-card">
        <button class="profile-modal-close" onclick="closeModal('profileDetailsModal')">&times;</button>
        <h3 style="color:#ffd700; margin-bottom:12px; font-size:16px; font-weight:800; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-user-gear text-amber-400"></i>
            <span>Profile Details & Edit</span>
        </h3>

        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div style="margin-bottom:10px;">
                <label style="font-size:11px; color:#888; display:block; margin-bottom:4px;">পূর্ণ নাম / Full Name</label>
                <input type="text" name="name" value="{{ $user->name }}" required style="width:100%; padding:10px; background:#0f172a; border:1px solid #334155; color:#fff; border-radius:8px; font-size:12px;">
            </div>
            <div style="margin-bottom:10px;">
                <label style="font-size:11px; color:#888; display:block; margin-bottom:4px;">ইউজারনেম / Username</label>
                <input type="text" value="{{ $user->username }}" readonly style="width:100%; padding:10px; background:#0a0f1d; border:1px solid #222; color:#aaa; border-radius:8px; font-size:12px;">
            </div>
            @php
                $isUserPhoneVerified = ($player && method_exists($player, 'isPhoneVerified') && $player->isPhoneVerified()) || !empty($user->phone_verified_at) || !empty($player->phone_verified_at);
            @endphp
            <div style="margin-bottom:10px;">
                <label style="font-size:11px; color:#888; display:flex; align-items:center; justify-content:space-between; margin-bottom:4px;">
                    <span>ফোন নম্বর / Phone Number</span>
                    @if($isUserPhoneVerified)
                        <span style="font-size:10px; color:#10b981; font-weight:700; display:inline-flex; align-items:center; gap:4px;">
                            <i class="fa-solid fa-circle-check"></i> ভেরিফাইড (পরিবর্তনযোগ্য নয়)
                        </span>
                    @endif
                </label>
                @if($isUserPhoneVerified)
                    <div style="position:relative;">
                        <input type="text" name="phone" value="{{ $user->phone }}" readonly style="width:100%; padding:10px 32px 10px 10px; background:#0a0f1d; border:1px solid rgba(16,185,129,0.35); color:#94a3b8; border-radius:8px; font-size:12px; cursor:not-allowed;">
                        <i class="fa-solid fa-lock" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); color:#10b981; font-size:12px;"></i>
                    </div>
                    <small style="font-size:10px; color:#64748b; margin-top:3px; display:block;">ভেরিফাইড ফোন নম্বর পরিবর্তন করতে কাস্টমার সাপোর্টে যোগাযোগ করুন।</small>
                @else
                    <input type="text" name="phone" value="{{ $user->phone }}" required style="width:100%; padding:10px; background:#0f172a; border:1px solid #334155; color:#fff; border-radius:8px; font-size:12px;">
                @endif
            </div>
            <div style="margin-bottom:10px;">
                <label style="font-size:11px; color:#888; display:block; margin-bottom:4px;">ইমেইল / Email <span style="font-size:10px; color:#f59e0b;">(পরিবর্তনযোগ্য নয় / Unchangeable)</span></label>
                <input type="email" value="{{ $user->email }}" readonly style="width:100%; padding:10px; background:#0a0f1d; border:1px solid #222; color:#888; border-radius:8px; font-size:12px;">
            </div>
            <div style="margin-bottom:15px;">
                <label style="font-size:11px; color:#888; display:block; margin-bottom:4px;">প্রোফাইল ছবি / Avatar Image</label>
                <input type="file" name="avatar" accept="image/*" style="width:100%; padding:8px; background:#0f172a; border:1px solid #334155; color:#aaa; border-radius:8px; font-size:11px;">
            </div>
            <button type="submit" style="width:100%; padding:11px; background:#f59e0b; color:#000; font-weight:bold; border:none; border-radius:8px; cursor:pointer; font-size:13px;">UPDATE PROFILE</button>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: CHANGE PASSWORD -->
<!-- ======================================================== -->
<div id="changePasswordModal" class="profile-modal-overlay">
    <div class="profile-modal-card">
        <button class="profile-modal-close" onclick="closeModal('changePasswordModal')">&times;</button>
        <h3 style="color:#ffd700; margin-bottom:12px; font-size:16px; font-weight:800; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-lock text-amber-400"></i>
            <span>Change Account Password</span>
        </h3>

        <form action="{{ route('profile.password') }}" method="POST">
            @csrf
            <div style="margin-bottom:10px;">
                <label style="font-size:11px; color:#888; display:block; margin-bottom:4px;">বর্তমান পাসওয়ার্ড / Current Password</label>
                <input type="password" name="current_password" required placeholder="••••••••" style="width:100%; padding:10px; background:#0f172a; border:1px solid #334155; color:#fff; border-radius:8px; font-size:12px;">
            </div>
            <div style="margin-bottom:10px;">
                <label style="font-size:11px; color:#888; display:block; margin-bottom:4px;">নতুন পাসওয়ার্ড / New Password</label>
                <input type="password" name="password" required placeholder="••••••••" style="width:100%; padding:10px; background:#0f172a; border:1px solid #334155; color:#fff; border-radius:8px; font-size:12px;">
            </div>
            <div style="margin-bottom:15px;">
                <label style="font-size:11px; color:#888; display:block; margin-bottom:4px;">নতুন পাসওয়ার্ড নিশ্চিত করুন / Confirm New Password</label>
                <input type="password" name="password_confirmation" required placeholder="••••••••" style="width:100%; padding:10px; background:#0f172a; border:1px solid #334155; color:#fff; border-radius:8px; font-size:12px;">
            </div>
            <button type="submit" style="width:100%; padding:11px; background:#f59e0b; color:#000; font-weight:bold; border:none; border-radius:8px; cursor:pointer; font-size:13px;">CHANGE PASSWORD</button>
        </form>
    </div>
</div>



<!-- ======================================================== -->
<!-- MODAL: CLAIM VOUCHER -->
<!-- ======================================================== -->
<div id="claimVoucherModal" class="profile-modal-overlay">
    <div class="profile-modal-card" style="max-width:440px;">
        <button class="profile-modal-close" onclick="closeModal('claimVoucherModal')">&times;</button>
        <h3 style="color:#ffd700; margin-bottom:10px; font-size:16px; font-weight:800; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-ticket text-amber-400"></i>
            <span>{{ $locale === 'bn' ? 'কুপন / ভাউচার রিডিম' : 'Claim Promo Voucher' }}</span>
        </h3>
        <p style="font-size:12px; color:#94a3b8; margin-bottom:12px;">আপনার ভাউচার বা কুপন কোডটি নিচের ঘরে লিখে রিডিম করুন:</p>

        <form id="voucherClaimForm" action="{{ route('profile.voucher.claim') }}" method="POST" onsubmit="submitVoucherClaim(event)" style="margin-bottom:8px;">
            @csrf
            <div style="display:flex; gap:8px; margin-bottom:8px;">
                <input type="text" id="voucherCodeInput" name="voucher_code" placeholder="যেমন: LAK50, WIN100" required style="flex:1; padding:11px 14px; background:#0f172a; border:1.5px solid #ffcc00; color:#ffd700; font-weight:bold; font-size:14px; border-radius:10px; text-transform:uppercase; outline:none; letter-spacing:0.5px;">
                <button type="submit" id="voucherSubmitBtn" style="padding:11px 18px; background:linear-gradient(135deg, #ff8008, #ffc837); color:#000; font-weight:bold; border:none; border-radius:10px; cursor:pointer; font-size:13px; display:flex; align-items:center; gap:6px; transition:transform 0.15s ease;">
                    <i class="fa-solid fa-bolt"></i>
                    <span id="voucherBtnText">REDEEM</span>
                </button>
            </div>
        </form>

        @if(isset($availableVouchers) && $availableVouchers->count() > 0)
            <div style="margin-top:12px; border-top:1px dashed #334155; padding-top:10px;">
                <div style="font-size:11.5px; font-weight:700; color:#fbbf24; margin-bottom:8px; display:flex; align-items:center; gap:6px;">
                    <i class="fa-solid fa-gift"></i>
                    <span>আপনার জন্য উপলব্ধ কুপন:</span>
                </div>
                <div style="display:flex; flex-direction:column; gap:6px; max-height:140px; overflow-y:auto; padding-right:2px;">
                    @foreach($availableVouchers as $av)
                        <div style="background:#090d16; border:1px solid rgba(251,191,36,0.35); border-radius:8px; padding:7px 10px; display:flex; align-items:center; justify-content:space-between;">
                            <div>
                                <div style="font-size:12px; font-weight:800; color:#ffd700; font-family:monospace; letter-spacing:0.5px;">{{ $av->code }}</div>
                                <div style="font-size:10px; color:#94a3b8;">{{ $av->title ?: 'Promo Reward' }} • <strong style="color:#10b981;">+৳ {{ number_format($av->amount, 2) }}</strong></div>
                            </div>
                            <button type="button" onclick="autoFillAndClaimVoucher('{{ $av->code }}')" style="padding:5px 12px; background:linear-gradient(135deg, #10b981, #059669); color:#fff; font-size:11px; font-weight:700; border:none; border-radius:6px; cursor:pointer; box-shadow:0 2px 6px rgba(16,185,129,0.3);">
                                ক্লেইম করুন
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(isset($voucherClaims) && $voucherClaims->count() > 0)
            <div style="margin-top:12px; border-top:1px solid #1e293b; padding-top:8px;">
                <div style="font-size:11px; font-weight:700; color:#94a3b8; margin-bottom:6px;">পূর্বে ক্লেইমকৃত কুপন হিস্ট্রি:</div>
                <div style="display:flex; flex-direction:column; gap:5px; max-height:110px; overflow-y:auto; padding-right:2px;">
                    @foreach($voucherClaims->take(4) as $vc)
                        <div style="background:#0f172a; border:1px solid #1e293b; border-radius:6px; padding:5px 8px; display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <span style="font-size:11px; font-weight:700; color:#cbd5e1; font-family:monospace;">{{ $vc->voucher?->code ?? 'VOUCHER' }}</span>
                                <span style="font-size:9.5px; color:#64748b; margin-left:6px;">{{ $vc->created_at?->format('d M, h:i A') }}</span>
                            </div>
                            <span style="font-size:11px; font-weight:800; color:#10b981;">+৳ {{ number_format($vc->amount, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: REWARDS & DAILY CHECK-IN -->
<!-- ======================================================== -->
<div id="rewardsModal" class="profile-modal-overlay">
    <div class="profile-modal-card">
        <button class="profile-modal-close" onclick="closeModal('rewardsModal')">&times;</button>
        <h3 style="color:#ffd700; margin-bottom:12px; font-size:16px; font-weight:800; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-trophy text-amber-400"></i>
            <span>Daily Check-in & Loyalty Rewards</span>
        </h3>

        <div style="background:linear-gradient(135deg, #1e1b4b, #311042); border:1.5px solid #8e2de2; border-radius:14px; padding:16px; text-align:center; margin-bottom:15px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(251,191,36,0.15); display:inline-flex; align-items:center; justify-content:center; color:#fbbf24; font-size:24px; margin-bottom:8px;">
                <i class="fa-solid fa-gift"></i>
            </div>
            <div style="font-weight:bold; font-size:15px; color:#ffd700;">আজকের ডেইলি চেক-ইন বোনাস</div>
            <div style="font-size:12px; color:#00ffcc; margin:4px 0 12px;">প্রতিদিন লগইন করে জিতে নিন ফ্রি ৳২৫ এবং ৫০ রিওয়ার্ড পয়েন্ট</div>
            
            <form action="{{ route('profile.reward.claim') }}" method="POST">
                @csrf
                <button type="submit" style="padding:10px 24px; background:linear-gradient(135deg, #10b981, #059669); color:#fff; font-weight:bold; border:none; border-radius:10px; cursor:pointer; font-size:13px; box-shadow:0 4px 12px rgba(16,185,129,0.4); display:inline-flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-check"></i>
                    <span>CLAIM TODAY'S REWARD (৳২৫)</span>
                </button>
            </form>
        </div>

        <h4 style="font-size:12px; font-weight:bold; color:#aaa; margin-bottom:8px;">পূর্বে প্রাপ্ত রিওয়ার্ডস (Claimed Rewards History):</h4>
        <div style="display:flex; flex-direction:column; gap:6px;">
            @forelse($userRewards as $uRew)
                <div style="background:#0f172a; border:1px solid #334155; border-radius:8px; padding:8px 12px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <div style="font-weight:bold; font-size:12px; color:#ffd700;">{{ $uRew->title }}</div>
                        <div style="font-size:10px; color:#777;">{{ $uRew->created_at->format('d M Y, h:i A') }}</div>
                    </div>
                    <div style="font-size:12px; font-weight:bold; color:#10b981;">+৳ {{ number_format($uRew->amount, 2) }}</div>
                </div>
            @empty
                <div style="font-size:11px; color:#666; text-align:center; padding:10px;">কোনো রিওয়ার্ড হিস্টোরি পাওয়া যায়নি।</div>
            @endforelse
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: PHONE VERIFICATION (SMS OTP) -->
<!-- ======================================================== -->
<div id="phoneVerificationModal" class="profile-modal-overlay">
    <div class="profile-modal-card" style="max-width: 480px; border: 1px solid rgba(251, 191, 36, 0.3); background: linear-gradient(155deg, #0b1120 0%, #0f172a 100%);">
        <button class="profile-modal-close" onclick="closeModal('phoneVerificationModal')">&times;</button>
        
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-right: 28px;">
            <div style="color: #fbbf24; display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 900;">
                <span style="width: 28px; height: 28px; border-radius: 8px; background: rgba(251, 191, 36, 0.15); border: 1px solid rgba(251, 191, 36, 0.3); display: inline-flex; align-items: center; justify-content: center; color: #fbbf24; font-size: 13px;">
                    <i class="fa-solid fa-phone"></i>
                </span>
                <span>ফোন ভেরিফিকেশন (SMS OTP)</span>
            </div>
            <span style="background: {{ ($user->isPhoneVerified() ?? false) ? 'rgba(16, 185, 129, 0.15)' : 'rgba(245, 158, 11, 0.15)' }}; border: 1px solid {{ ($user->isPhoneVerified() ?? false) ? 'rgba(16, 185, 129, 0.35)' : 'rgba(245, 158, 11, 0.35)' }}; color: {{ ($user->isPhoneVerified() ?? false) ? '#10b981' : '#f59e0b' }}; border-radius: 999px; padding: 3px 10px; font-size: 11px; font-weight: 800;">
                {{ ($user->isPhoneVerified() ?? false) ? 'Verified' : 'Unverified' }}
            </span>
        </div>

        <div style="background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 12px; margin-bottom: 14px;">
            <div style="font-size: 11px; color: #94a3b8; font-weight: 600;">নিবন্ধিত ফোন নম্বর (Registered Phone)</div>
            <div style="font-size: 17px; font-weight: 800; color: #fbbf24; font-family: monospace; margin-top: 3px;">
                {{ $user->phone ?? 'Not set' }}
            </div>
            @if($user->isPhoneVerified())
                <div style="margin-top: 8px; font-size: 11.5px; color: #10b981; display: flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>আপনার নম্বরটি ভেরিফাইড (Verified at {{ $user->phone_verified_at ? $user->phone_verified_at->format('d M Y, h:i A') : 'N/A' }})</span>
                </div>
            @else
                <div style="margin-top: 8px; font-size: 11.5px; color: #f59e0b; display: flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>উইথড্র করার জন্য আপনার ফোন নম্বর ভেরিফাই করা বাধ্যতামূলক।</span>
                </div>
            @endif
        </div>

        @if(!$user->isPhoneVerified())
            <div id="bladePhoneVerificationForm">
                <div id="bladePhoneStatusMsg" style="display:none; font-size: 12px; padding: 8px 12px; border-radius: 8px; margin-bottom: 12px;"></div>

                <div style="display: flex; gap: 8px; margin-bottom: 12px;">
                    <button type="button" id="btnSendPhoneOtpBlade" onclick="sendBladePhoneOtp()" style="flex: 1; padding: 10px; background: linear-gradient(135deg, #fbbf24, #d97706); color: #000; font-weight: 800; border: none; border-radius: 10px; cursor: pointer; font-size: 12.5px; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span id="btnSendPhoneOtpBladeText">Send OTP Code</span>
                    </button>
                </div>

                <div id="bladeOtpVerifySection" style="display:none; margin-top: 12px; padding-top: 12px; border-top: 1px solid rgba(255, 255, 255, 0.08);">
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #94a3b8; margin-bottom: 6px;">
                        ৬-সংখ্যার ওটিপি কোড প্রবেশ করান (Enter 6-digit OTP):
                    </label>
                    <input type="text" id="bladePhoneOtpInput" maxlength="6" placeholder="123456" style="width: 100%; box-sizing: border-box; background: #0f172a; border: 1px solid #334155; border-radius: 10px; padding: 10px 14px; color: #fff; font-size: 18px; font-weight: bold; letter-spacing: 4px; text-align: center; margin-bottom: 12px;" />
                    
                    <button type="button" id="btnSubmitPhoneOtpBlade" onclick="submitBladePhoneOtp()" style="width: 100%; padding: 10px; background: linear-gradient(135deg, #10b981, #059669); color: #fff; font-weight: 800; border: none; border-radius: 10px; cursor: pointer; font-size: 13px;">
                        ভেরিফাই করুন (Verify Now)
                    </button>
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 16px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 12px;">
                <i class="fa-solid fa-shield-check" style="font-size: 32px; color: #10b981; margin-bottom: 8px;"></i>
                <div style="font-size: 13px; font-weight: 700; color: #e2e8f0;">নিরাপত্তা নিশ্চিত করা হয়েছে</div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">উইথড্র করার জন্য আপনার অ্যাকাউন্ট সম্পূর্ণ অনুমোদিত।</div>
            </div>
        @endif
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: GOOGLE AUTHENTICATOR 2FA -->
<!-- ======================================================== -->
<div id="twoFactorModal" class="profile-modal-overlay">
    <div class="profile-modal-card" style="max-width: 500px; border: 1px solid rgba(56, 189, 248, 0.3); background: linear-gradient(155deg, #0b1120 0%, #0f172a 100%);">
        <button class="profile-modal-close" onclick="closeModal('twoFactorModal')">&times;</button>
        
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-right: 28px;">
            <div style="color: #38bdf8; display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 900;">
                <span style="width: 28px; height: 28px; border-radius: 8px; background: rgba(56, 189, 248, 0.15); border: 1px solid rgba(56, 189, 248, 0.3); display: inline-flex; align-items: center; justify-content: center; color: #38bdf8; font-size: 13px;">
                    <i class="fa-solid fa-shield-halved"></i>
                </span>
                <span>Google Authenticator (2FA)</span>
            </div>
            <span style="background: {{ ($user->hasTwoFactorEnabled() ?? false) ? 'rgba(16, 185, 129, 0.15)' : 'rgba(100, 116, 139, 0.15)' }}; border: 1px solid {{ ($user->hasTwoFactorEnabled() ?? false) ? 'rgba(16, 185, 129, 0.35)' : 'rgba(100, 116, 139, 0.35)' }}; color: {{ ($user->hasTwoFactorEnabled() ?? false) ? '#10b981' : '#94a3b8' }}; border-radius: 999px; padding: 3px 10px; font-size: 11px; font-weight: 800;">
                {{ ($user->hasTwoFactorEnabled() ?? false) ? 'Active' : 'Disabled' }}
            </span>
        </div>

        <div id="blade2faStatusMsg" style="display:none; font-size: 12px; padding: 8px 12px; border-radius: 8px; margin-bottom: 12px;"></div>

        @if($user->hasTwoFactorEnabled())
            <!-- Disablement view -->
            <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 12px; padding: 12px; margin-bottom: 14px;">
                <div style="font-size: 12px; font-weight: 700; color: #10b981; display:flex; align-items:center; gap:6px;">
                    <i class="fa-solid fa-check-circle"></i>
                    <span>টু-ফ্যাক্টর অথেনটিকেশন সক্রিয় রয়েছে (2FA Active)</span>
                </div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">লগইনের সময় প্রতিবার Google Authenticator কোড প্রয়োজন হবে।</div>
            </div>

            <div style="background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 12px; padding: 12px;">
                <div style="font-size: 12px; font-weight: 700; color: #ef4444; margin-bottom: 10px;">2FA বন্ধ করতে চান? (Disable 2FA)</div>
                
                <label style="display: block; font-size: 11px; color: #94a3b8; margin-bottom: 4px;">বর্তমান পাসওয়ার্ড (Current Password):</label>
                <input type="password" id="blade2faDisablePassword" placeholder="আপনার বর্তমান পাসওয়ার্ড" style="width: 100%; box-sizing: border-box; background: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 8px 12px; color: #fff; font-size: 13px; margin-bottom: 10px;" />

                <label style="display: block; font-size: 11px; color: #94a3b8; margin-bottom: 4px;">৬-সংখ্যার কোড অথবা রিকভারি কোড (TOTP or Recovery Code):</label>
                <input type="text" id="blade2faDisableCode" placeholder="123456 or XXXX-XXXX" style="width: 100%; box-sizing: border-box; background: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 8px 12px; color: #fff; font-size: 14px; font-family: monospace; margin-bottom: 12px;" />

                <button type="button" onclick="disableBlade2fa()" style="width: 100%; padding: 10px; background: linear-gradient(135deg, #ef4444, #b91c1c); color: #fff; font-weight: 800; border: none; border-radius: 8px; cursor: pointer; font-size: 12.5px;">
                    2FA নিষ্ক্রিয় করুন (Confirm Disable)
                </button>
            </div>
        @else
            <!-- Setup view -->
            <div id="blade2faSetupStep1">
                <p style="font-size: 11.5px; color: #94a3b8; line-height: 1.5; margin-bottom: 12px;">
                    Google Authenticator বা যেকোনো TOTP অ্যাপ (Authy, 1Password) দিয়ে আপনার অ্যাকাউন্ট আরও সুরক্ষিত করুন।
                </p>
                <button type="button" id="btnStart2faSetupBlade" onclick="startBlade2faSetup()" style="width: 100%; padding: 10px; background: linear-gradient(135deg, #38bdf8, #0284c7); color: #fff; font-weight: 800; border: none; border-radius: 10px; cursor: pointer; font-size: 13px; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                    <i class="fa-solid fa-qrcode"></i>
                    <span>QR কোড ও সিক্রেট কি তৈরি করুন (Generate Setup)</span>
                </button>
            </div>

            <div id="blade2faSetupStep2" style="display: none;">
                <div style="text-align: center; margin-bottom: 12px; background: #fff; border-radius: 12px; padding: 12px; display: inline-block; width: 100%; box-sizing: border-box;">
                    <div id="blade2faQrCodeContainer" style="display: flex; justify-content: center;"></div>
                </div>

                <div style="background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 10px; padding: 10px; margin-bottom: 12px;">
                    <div style="font-size: 10px; color: #94a3b8; font-weight: 700;">ম্যানুয়াল কি (Secret Key):</div>
                    <div id="blade2faSecretText" style="font-size: 13px; font-weight: 800; color: #fbbf24; font-family: monospace; word-break: break-all; margin-top: 2px;"></div>
                </div>

                <div style="background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 10px; padding: 10px; margin-bottom: 12px;">
                    <div style="font-size: 10px; color: #ef4444; font-weight: 700; margin-bottom: 4px;">⚠️ জরুরি রিকভারি কোডগুলো সংরক্ষণ করুন (Recovery Codes):</div>
                    <div id="blade2faRecoveryCodesList" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 4px; font-size: 11px; font-family: monospace; color: #cbd5e1;"></div>
                </div>

                <label style="display: block; font-size: 11px; font-weight: 700; color: #94a3b8; margin-bottom: 6px;">
                    অ্যাপে প্রদর্শিত ৬-সংখ্যার কোডটি প্রবেশ করান (Enter 6-digit Code):
                </label>
                <input type="text" id="blade2faConfirmCode" maxlength="6" placeholder="123456" style="width: 100%; box-sizing: border-box; background: #0f172a; border: 1px solid #334155; border-radius: 10px; padding: 10px; color: #fff; font-size: 18px; font-weight: bold; letter-spacing: 4px; text-align: center; margin-bottom: 12px;" />

                <button type="button" onclick="confirmBlade2faSetup()" style="width: 100%; padding: 10px; background: linear-gradient(135deg, #10b981, #059669); color: #fff; font-weight: 800; border: none; border-radius: 10px; cursor: pointer; font-size: 13px;">
                    যাচাই ও সক্রিয় করুন (Confirm & Activate)
                </button>
            </div>
        @endif
    </div>
</div>

<script>
    function copyUserId(idText) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(idText).then(() => {
                showCopyToast();
            }).catch(() => fallbackCopy(idText));
        } else {
            fallbackCopy(idText);
        }
    }

    function fallbackCopy(idText) {
        const el = document.createElement('textarea');
        el.value = idText;
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
        showCopyToast();
    }

    function showCopyToast() {
        const btnText = document.getElementById('copyIdBtnText');
        if (btnText) {
            const orig = btnText.innerText;
            btnText.innerText = 'Copied!';
            setTimeout(() => { btnText.innerText = orig; }, 1800);
        }
    }



    function updateUnreadBadges() {
        const seenTx = parseInt(localStorage.getItem('app_seen_tx_count_{{ $user->id }}') || '0', 10);
        const totalTx = {{ $totalTransactionsCount ?? 0 }};
        const unreadTx = Math.max(0, totalTx - seenTx);
        const txBadge = document.getElementById('txBadgeCount');
        if (txBadge) {
            if (unreadTx > 0) {
                txBadge.textContent = unreadTx;
                txBadge.style.display = '';
            } else {
                txBadge.style.display = 'none';
            }
        }

        const seenBet = parseInt(localStorage.getItem('app_seen_bet_count_{{ $user->id }}') || '0', 10);
        const totalBet = {{ $betRecords->total() ?? 0 }};
        const unreadBet = Math.max(0, totalBet - seenBet);
        const betBadge = document.getElementById('betBadgeCount');
        if (betBadge) {
            if (unreadBet > 0) {
                betBadge.textContent = unreadBet;
                betBadge.style.display = '';
            } else {
                betBadge.style.display = 'none';
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', updateUnreadBadges);
    } else {
        updateUnreadBadges();
    }

    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
        }
        if (modalId === 'transactionRecordModal') {
            localStorage.setItem('app_seen_tx_count_{{ $user->id }}', '{{ $totalTransactionsCount ?? 0 }}');
            updateUnreadBadges();
        } else if (modalId === 'betHistoryModal') {
            localStorage.setItem('app_seen_bet_count_{{ $user->id }}', '{{ $betRecords->total() ?? 0 }}');
            updateUnreadBadges();
        }
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
        }
        if (modalId === 'transactionRecordModal') {
            localStorage.setItem('app_seen_tx_count_{{ $user->id }}', '{{ $totalTransactionsCount ?? 0 }}');
            updateUnreadBadges();
        } else if (modalId === 'betHistoryModal') {
            localStorage.setItem('app_seen_bet_count_{{ $user->id }}', '{{ $betRecords->total() ?? 0 }}');
            updateUnreadBadges();
        }
    }

    // Capture beforeinstallprompt for PWA install button
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        window.deferredPrompt = e;
    });

    function triggerPwaInstall() {
        if (window.deferredPrompt) {
            window.deferredPrompt.prompt();
            window.deferredPrompt.userChoice.then((choiceResult) => {
                if (choiceResult && choiceResult.outcome === 'accepted') {
                    alert('অ্যাপ সফলভাবে ইনস্টল করা হয়েছে!');
                }
                window.deferredPrompt = null;
            });
            return;
        }

        const appUrl = '{{ $appDownloadUrl ?? route("app.download") }}';
        if (appUrl && appUrl !== '#' && !appUrl.startsWith('javascript:')) {
            window.location.href = appUrl;
            return;
        }

        alert('অ্যাপটি ইনস্টল করতে আপনার ব্রাউজার মেনু থেকে "Add to Home screen" নির্বাচন করুন।');
    }

    async function claimVipCashbackBlade() {
        const btn = document.getElementById('btnClaimVipCashbackBlade');
        if (btn) btn.disabled = true;
        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/api/player/vip-cashback/claim', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || '',
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'VIP Cashback claimed successfully!');
                window.location.reload();
            } else {
                alert(data.message || 'Failed to claim cashback.');
                if (btn) btn.disabled = false;
            }
        } catch (e) {
            alert('Network error while claiming cashback.');
            if (btn) btn.disabled = false;
        }
    }

    // ==========================================
    // SECURITY: PHONE VERIFICATION & GOOGLE 2FA
    // ==========================================
    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    let phoneCooldownInterval = null;
    async function sendBladePhoneOtp() {
        const btn = document.getElementById('btnSendPhoneOtpBlade');
        const btnText = document.getElementById('btnSendPhoneOtpBladeText');
        const statusMsg = document.getElementById('bladePhoneStatusMsg');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch('/api/player/phone/send-otp', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });
            const data = await res.json();
            if (statusMsg) {
                statusMsg.style.display = 'block';
                statusMsg.style.background = data.success ? 'rgba(16, 185, 129, 0.15)' : 'rgba(239, 68, 68, 0.15)';
                statusMsg.style.color = data.success ? '#10b981' : '#f87171';
                statusMsg.innerText = data.message || (data.success ? 'OTP sent successfully' : 'Failed to send OTP');
            }

            if (data.success) {
                document.getElementById('bladeOtpVerifySection').style.display = 'block';
                let cooldown = data.cooldown_seconds || 60;
                if (btnText) btnText.innerText = `Resend in ${cooldown}s`;
                if (phoneCooldownInterval) clearInterval(phoneCooldownInterval);
                phoneCooldownInterval = setInterval(() => {
                    cooldown--;
                    if (cooldown <= 0) {
                        clearInterval(phoneCooldownInterval);
                        if (btn) btn.disabled = false;
                        if (btnText) btnText.innerText = 'Resend OTP';
                    } else {
                        if (btnText) btnText.innerText = `Resend in ${cooldown}s`;
                    }
                }, 1000);
            } else {
                if (btn) btn.disabled = false;
            }
        } catch (e) {
            if (statusMsg) {
                statusMsg.style.display = 'block';
                statusMsg.style.background = 'rgba(239, 68, 68, 0.15)';
                statusMsg.style.color = '#f87171';
                statusMsg.innerText = 'Network error while sending OTP';
            }
            if (btn) btn.disabled = false;
        }
    }

    async function submitBladePhoneOtp() {
        const input = document.getElementById('bladePhoneOtpInput');
        const code = input?.value?.trim();
        const statusMsg = document.getElementById('bladePhoneStatusMsg');
        const btn = document.getElementById('btnSubmitPhoneOtpBlade');

        if (!code || code.length !== 6) {
            alert('Please enter a valid 6-digit OTP code');
            return;
        }

        if (btn) btn.disabled = true;
        try {
            const res = await fetch('/api/player/phone/verify-otp', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ code, otp: code })
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'Phone number verified successfully!');
                window.location.reload();
            } else {
                if (statusMsg) {
                    statusMsg.style.display = 'block';
                    statusMsg.style.background = 'rgba(239, 68, 68, 0.15)';
                    statusMsg.style.color = '#f87171';
                    statusMsg.innerText = data.message || 'Invalid or expired OTP code';
                }
                if (btn) btn.disabled = false;
            }
        } catch (e) {
            alert('Network error while verifying OTP.');
            if (btn) btn.disabled = false;
        }
    }

    async function startBlade2faSetup() {
        const btn = document.getElementById('btnStart2faSetupBlade');
        const statusMsg = document.getElementById('blade2faStatusMsg');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch('/api/player/2fa/setup', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });
            const data = await res.json();
            if (data.success) {
                document.getElementById('blade2faSetupStep1').style.display = 'none';
                document.getElementById('blade2faSetupStep2').style.display = 'block';

                const qrContainer = document.getElementById('blade2faQrCodeContainer');
                const svgContent = data.qr_code_svg || data.qr_svg;
                if (qrContainer && svgContent) {
                    qrContainer.innerHTML = svgContent;
                } else if (qrContainer && (data.qr_code_url || data.qr_url)) {
                    qrContainer.innerHTML = `<img src="${data.qr_code_url || data.qr_url}" alt="2FA QR Code" style="width:160px; height:160px; margin:0 auto;" />`;
                }
                const secretText = document.getElementById('blade2faSecretText');
                if (secretText) secretText.innerText = data.secret || '';

                const codesList = document.getElementById('blade2faRecoveryCodesList');
                if (codesList && data.recovery_codes) {
                    codesList.innerHTML = data.recovery_codes.map(c => `<div style="padding: 4px 6px; background: #1e293b; border-radius: 4px; text-align: center;">${c}</div>`).join('');
                }
            } else {
                if (statusMsg) {
                    statusMsg.style.display = 'block';
                    statusMsg.style.background = 'rgba(239, 68, 68, 0.15)';
                    statusMsg.style.color = '#f87171';
                    statusMsg.innerText = data.message || 'Failed to initiate 2FA setup.';
                }
                if (btn) btn.disabled = false;
            }
        } catch (e) {
            alert('Network error while initiating 2FA setup.');
            if (btn) btn.disabled = false;
        }
    }

    async function confirmBlade2faSetup() {
        const input = document.getElementById('blade2faConfirmCode');
        const code = input?.value?.trim();
        const statusMsg = document.getElementById('blade2faStatusMsg');

        if (!code || code.length !== 6) {
            alert('Please enter a valid 6-digit TOTP code');
            return;
        }

        try {
            const res = await fetch('/api/player/2fa/confirm', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ code, otp: code })
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'Google Authenticator 2FA enabled successfully!');
                window.location.reload();
            } else {
                if (statusMsg) {
                    statusMsg.style.display = 'block';
                    statusMsg.style.background = 'rgba(239, 68, 68, 0.15)';
                    statusMsg.style.color = '#f87171';
                    statusMsg.innerText = data.message || 'Invalid 2FA code';
                }
            }
        } catch (e) {
            alert('Network error while confirming 2FA.');
        }
    }

    async function disableBlade2fa() {
        const passwordInput = document.getElementById('blade2faDisablePassword');
        const codeInput = document.getElementById('blade2faDisableCode');
        const password = passwordInput?.value;
        const code = codeInput?.value?.trim();
        const statusMsg = document.getElementById('blade2faStatusMsg');

        if (!password || !code) {
            alert('Please provide both your password and a valid 2FA or recovery code.');
            return;
        }

        try {
            const res = await fetch('/api/player/2fa/disable', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ password, code, otp: code })
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'Google Authenticator 2FA disabled successfully.');
                window.location.reload();
            } else {
                if (statusMsg) {
                    statusMsg.style.display = 'block';
                    statusMsg.style.background = 'rgba(239, 68, 68, 0.15)';
                    statusMsg.style.color = '#f87171';
                    statusMsg.innerText = data.message || 'Failed to disable 2FA.';
                }
            }
        } catch (e) {
            alert('Network error while disabling 2FA.');
        }
    }

    function autoFillAndClaimVoucher(code) {
        const input = document.getElementById('voucherCodeInput');
        if (input) {
            input.value = code;
            submitVoucherClaim();
        }
    }

    async function submitVoucherClaim(e) {
        if (e && typeof e.preventDefault === 'function') {
            e.preventDefault();
        }
        const input = document.getElementById('voucherCodeInput');
        const btn = document.getElementById('voucherSubmitBtn');
        const btnText = document.getElementById('voucherBtnText');
        const code = input?.value?.trim();

        if (!code) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: '{{ $locale === "bn" ? "ভাউচার কোড দিন" : "Enter Voucher Code" }}',
                    text: '{{ $locale === "bn" ? "অনুগ্রহ করে একটি ভাউচার বা কুপন কোড প্রবেশ করান।" : "Please enter a valid voucher code." }}',
                    background: '#0f172a',
                    color: '#fff',
                    confirmButtonColor: '#f59e0b'
                });
            } else {
                alert('অনুগ্রহ করে একটি ভাউচার কোড প্রবেশ করান।');
            }
            return;
        }

        if (btn) btn.disabled = true;
        if (btnText) btnText.innerText = '{{ $locale === "bn" ? "যাচাই হচ্ছে..." : "Redeeming..." }}';

        try {
            const res = await fetch('{{ route("profile.voucher.claim") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ voucher_code: code })
            });

            const data = await res.json();

            if (data.success) {
                // Instantly update on-page balance displays
                const newBalFormatted = '৳ ' + Number(data.new_balance).toFixed(2);
                document.querySelectorAll('.wallet-pill-amount, #user-balance-section .balance-amount').forEach(el => {
                    el.innerText = newBalFormatted;
                });

                closeModal('claimVoucherModal');

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: '{{ $locale === "bn" ? "🎉 অভিনন্দন!" : "🎉 Congratulations!" }}',
                        html: `
                            <div style="font-size:14px; color:#cbd5e1; margin-bottom:12px;">${data.message}</div>
                            <div style="margin:12px 0; padding:12px; background:rgba(16,185,129,0.12); border:1.5px solid rgba(16,185,129,0.35); border-radius:12px; text-align:center;">
                                <div style="font-size:11px; color:#10b981; font-weight:700;">নতুন মূল ব্যালেন্স</div>
                                <div style="font-size:24px; font-weight:900; color:#10b981; margin-top:4px;">${newBalFormatted}</div>
                            </div>
                        `,
                        background: '#0f172a',
                        color: '#fff',
                        confirmButtonColor: '#10b981',
                        confirmButtonText: '{{ $locale === "bn" ? "ঠিক আছে" : "OK" }}'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    alert(data.message || 'ভাউচার সফলভাবে রিডিম হয়েছে!');
                    window.location.reload();
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: '{{ $locale === "bn" ? "রিডিম ব্যর্থ" : "Claim Failed" }}',
                        text: data.message || 'ভাউচার ক্লেইম করতে ব্যর্থ হয়েছে।',
                        background: '#0f172a',
                        color: '#fff',
                        confirmButtonColor: '#ef4444',
                        confirmButtonText: '{{ $locale === "bn" ? "আবার চেষ্টা করুন" : "Try Again" }}'
                    });
                } else {
                    alert(data.message || 'ভাউচার ক্লেইম করতে ব্যর্থ হয়েছে।');
                }
            }
        } catch (err) {
            console.error('Voucher claim error:', err);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: '{{ $locale === "bn" ? "নেটওয়ার্ক সমস্যা" : "Network Error" }}',
                    text: 'সার্ভারের সাথে সংযোগ স্থাপন করা সম্ভব হয়নি। অনুগ্রহ করে আবার চেষ্টা করুন।',
                    background: '#0f172a',
                    color: '#fff',
                    confirmButtonColor: '#ef4444'
                });
            } else {
                alert('সার্ভারের সাথে সংযোগ স্থাপন করা সম্ভব হয়নি।');
            }
        } finally {
            if (btn) btn.disabled = false;
            if (btnText) btnText.innerText = 'REDEEM';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (window.location.hash === '#transactionRecordModal' || {{ request()->hasAny(['type', 'tx_page']) ? 'true' : 'false' }}) {
            openModal('transactionRecordModal');
        }
    });
</script>
@endsection
