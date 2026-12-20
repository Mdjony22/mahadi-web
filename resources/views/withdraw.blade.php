@extends('layouts.app')

@section('title', 'উত্তোলন | Withdraw Funds')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap');

    .withdraw-page-wrapper {
        padding: 16px 12px 90px;
        max-width: 520px;
        margin: 0 auto;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        position: relative;
    }

    /* ----------------------------------------------------
       LIGHTING ANIMATIONS & KEYFRAMES
    ---------------------------------------------------- */
    @keyframes auraGlow {
        0% { background-position: 0% 50%; opacity: 0.45; }
        50% { background-position: 100% 50%; opacity: 0.75; }
        100% { background-position: 0% 50%; opacity: 0.45; }
    }

    @keyframes lightSweep {
        0% { left: -100%; }
        25%, 100% { left: 200%; }
    }

    @keyframes tileGlow {
        0% { 
            box-shadow: 0 0 12px rgba(245, 158, 11, 0.35), inset 0 0 4px rgba(245, 158, 11, 0.1); 
        }
        100% { 
            box-shadow: 0 0 22px rgba(245, 158, 11, 0.65), inset 0 0 10px rgba(245, 158, 11, 0.25); 
        }
    }

    @keyframes goldGradient {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    /* ----------------------------------------------------
       MAIN CONTAINER CARD WITH AMBIENT LIGHTING AURA
    ---------------------------------------------------- */
    .withdraw-main-card {
        background: var(--surface-card, #0d131f);
        border-radius: 26px;
        padding: 22px 18px 20px;
        box-shadow: var(--card-shadow, 0 14px 36px rgba(0, 0, 0, 0.65));
        border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.08));
        position: relative;
        z-index: 1;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    .withdraw-main-card::before {
        content: '';
        position: absolute;
        top: -2px; left: -2px; right: -2px; bottom: -2px;
        background: linear-gradient(135deg, rgba(245,158,11,0.35), rgba(225,29,72,0.3), rgba(0,255,204,0.2), rgba(245,158,11,0.35));
        background-size: 300% 300%;
        border-radius: 28px;
        z-index: -1;
        filter: blur(14px);
        opacity: 0.55;
        animation: auraGlow 8s ease infinite alternate;
        pointer-events: none;
    }

    /* ----------------------------------------------------
       1. MODE SELECTOR TABS (LIGHTING)
    ---------------------------------------------------- */
    .mode-selector-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 18px;
    }

    .mode-tab-pill {
        border-radius: 14px;
        padding: 11px 8px;
        font-size: 13px;
        font-weight: 800;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        user-select: none;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .mode-tab-pill.active-gateway {
        background: linear-gradient(135deg, #ff9800 0%, #f59e0b 100%);
        color: #000000;
        box-shadow: 0 0 16px rgba(245, 158, 11, 0.55), inset 0 0 8px rgba(255, 255, 255, 0.3);
        transform: translateY(-1px);
    }

    .mode-tab-pill.active-gateway::after {
        content: '';
        position: absolute;
        top: 0; left: -100%; width: 60%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
        transform: skewX(-20deg);
        animation: lightSweep 3.5s infinite ease-in-out;
    }

    .mode-tab-pill.active-agent {
        background: linear-gradient(135deg, #e11d48 0%, #db2777 100%);
        color: #ffffff;
        box-shadow: 0 0 16px rgba(225, 29, 72, 0.55), inset 0 0 8px rgba(255, 255, 255, 0.2);
        transform: translateY(-1px);
    }

    .mode-tab-pill.active-agent::after {
        content: '';
        position: absolute;
        top: 0; left: -100%; width: 60%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.35), transparent);
        transform: skewX(-20deg);
        animation: lightSweep 3.5s infinite ease-in-out;
    }

    .mode-tab-pill.inactive {
        background: #131a29;
        color: #94a3b8;
        border: 1px solid #1e293b;
    }

    .mode-tab-pill.inactive:hover {
        background: #1a2336;
        color: #ffffff;
        border-color: #334155;
    }

    .mode-tab-pill:active {
        transform: scale(0.97);
    }

    /* ----------------------------------------------------
       2. BALANCE QUICK INFO BANNER
    ---------------------------------------------------- */
    .balance-info-banner {
        background: #080c14;
        border: 1.5px solid rgba(245, 158, 11, 0.35);
        border-radius: 16px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
    }

    .balance-label {
        font-size: 12px;
        font-weight: 700;
        color: #94a3b8;
    }

    .balance-value {
        font-size: 17px;
        font-weight: 900;
        color: #fbbf24;
        text-shadow: 0 0 10px rgba(251, 191, 36, 0.45);
    }

    /* ----------------------------------------------------
       3. PAYMENT METHODS GRID (3 PER ROW)
    ---------------------------------------------------- */
    .withdraw-methods-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin-bottom: 16px;
    }

    .withdraw-method-tile {
        border-radius: 12px;
        padding: 10px 4px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 5px;
        cursor: pointer;
        transition: all 0.2s ease;
        user-select: none;
        text-align: center;
    }

    .withdraw-method-tile.active {
        background: linear-gradient(145deg, #182236 0%, #0d131f 100%);
        border: 1.5px solid #f59e0b;
        box-shadow: 0 0 18px rgba(245, 158, 11, 0.45), inset 0 0 8px rgba(245, 158, 11, 0.15);
        transform: translateY(-2px);
        animation: tileGlow 3s infinite ease-in-out alternate;
    }

    .withdraw-method-tile.inactive {
        background: #111827;
        border: 1.5px solid #1e293b;
    }

    .withdraw-method-tile.inactive:hover {
        background: #162032;
        border-color: #334155;
        transform: translateY(-1px);
    }

    .withdraw-method-tile:active {
        transform: scale(0.96);
    }

    .withdraw-method-title {
        font-size: 12px;
        font-weight: 800;
        color: #ffffff;
    }

    /* ----------------------------------------------------
       4. CUSTOM INPUT CARDS & LABELS (AMBER NEON GLOW)
    ---------------------------------------------------- */
    .field-custom-label {
        font-size: 13px;
        font-weight: 700;
        color: #cbd5e1;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .custom-input-card {
        background: #080c14;
        border: 1.5px solid #f59e0b;
        border-radius: 14px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 0 12px rgba(245, 158, 11, 0.2), inset 0 0 6px rgba(245, 158, 11, 0.05);
        transition: border-color 0.25s, box-shadow 0.25s, transform 0.15s;
        margin-bottom: 14px;
    }

    .custom-input-card:focus-within {
        box-shadow: 0 0 20px rgba(245, 158, 11, 0.55), inset 0 0 10px rgba(245, 158, 11, 0.15);
        border-color: #fbbf24;
        transform: translateY(-1px);
    }

    .custom-input-field {
        background: transparent;
        border: none;
        outline: none;
        color: #ffffff;
        font-size: 14.5px;
        font-weight: 800;
        width: 100%;
        font-family: inherit;
    }

    /* ----------------------------------------------------
       5. QUICK AMOUNT PILLS GRID (TACTILE LIGHTING)
    ---------------------------------------------------- */
    .quick-amount-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        margin-top: -6px;
        margin-bottom: 8px;
    }

    .quick-amount-grid-row2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
        margin-bottom: 14px;
    }

    .quick-amount-pill {
        background: linear-gradient(145deg, #f43f5e 0%, #e11d48 100%);
        border-radius: 10px;
        padding: 9px 2px;
        font-size: 12px;
        font-weight: 800;
        color: #ffffff;
        text-align: center;
        cursor: pointer;
        user-select: none;
        box-shadow: 0 3px 8px rgba(225, 29, 72, 0.35), inset 0 1px 2px rgba(255, 255, 255, 0.3);
        transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
    }

    .quick-amount-pill:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(225, 29, 72, 0.5), inset 0 1px 3px rgba(255, 255, 255, 0.4);
        filter: brightness(1.08);
    }

    .quick-amount-pill:active {
        transform: scale(0.95);
        background: #be123c;
    }

    /* ----------------------------------------------------
       6. GOLD ACTION BUTTONS (SHIMMER LIGHTING)
    ---------------------------------------------------- */
    .withdraw-btn-gold {
        width: 100%;
        background: linear-gradient(135deg, #ff9800 0%, #ffc837 50%, #f57c00 100%);
        background-size: 200% 200%;
        animation: goldGradient 4s ease infinite;
        border: none;
        border-radius: 14px;
        padding: 14px;
        font-size: 15px;
        font-weight: 900;
        color: #000000;
        cursor: pointer;
        box-shadow: 0 6px 20px rgba(245, 158, 11, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: transform 0.15s ease, filter 0.15s ease, box-shadow 0.15s ease;
        position: relative;
        overflow: hidden;
        margin-top: 6px;
    }

    .withdraw-btn-gold::before {
        content: '';
        position: absolute;
        top: 0; left: -100%; width: 60%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
        transform: skewX(-20deg);
        animation: lightSweep 3.5s infinite ease-in-out;
    }

    .withdraw-btn-gold:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 8px 26px rgba(245, 158, 11, 0.65);
        filter: brightness(1.05);
    }

    .withdraw-btn-gold:disabled {
        opacity: 0.45;
        cursor: not-allowed;
        box-shadow: none;
    }

    /* ----------------------------------------------------
       7. BOTTOM WITHDRAW HISTORY CARD
    ---------------------------------------------------- */
    .withdraw-history-card {
        background: #0d131f;
        border-radius: 22px;
        padding: 18px 16px;
        margin-top: 18px;
        border: 1px solid rgba(255, 255, 255, 0.06);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45);
        position: relative;
    }

    .withdraw-history-title {
        font-size: 16px;
        font-weight: 900;
        color: #ffffff;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .withdraw-history-header-bar {
        background: #080c14;
        border-radius: 10px;
        padding: 10px 12px;
        display: grid;
        grid-template-columns: 1fr 1fr 1fr 1fr;
        gap: 6px;
        font-size: 11px;
        font-weight: 800;
        color: #94a3b8;
        text-align: center;
        margin-bottom: 8px;
        border: 1px solid rgba(255, 255, 255, 0.04);
    }

    .withdraw-history-row {
        padding: 10px 12px;
        display: grid;
        grid-template-columns: 1fr 1fr 1fr 1fr;
        gap: 6px;
        font-size: 11px;
        align-items: center;
        text-align: center;
        border-bottom: 1px solid #1e293b;
        transition: background 0.15s ease;
    }

    .withdraw-history-row:hover {
        background: rgba(255, 255, 255, 0.02);
    }

    .withdraw-history-row:last-child {
        border-bottom: none;
    }

    .history-status-pill {
        padding: 3px 8px;
        border-radius: 20px;
        font-size: 9.5px;
        font-weight: 800;
        text-transform: uppercase;
        display: inline-block;
    }

    .status-approved {
        background: rgba(16, 185, 129, 0.15);
        color: #34d399;
        border: 1px solid rgba(16, 185, 129, 0.3);
        box-shadow: 0 0 8px rgba(16, 185, 129, 0.2);
    }

    .status-pending {
        background: rgba(245, 158, 11, 0.15);
        color: #fbbf24;
        border: 1px solid rgba(245, 158, 11, 0.3);
        box-shadow: 0 0 8px rgba(245, 158, 11, 0.2);
    }

    .status-rejected, .status-cancelled {
        background: rgba(239, 68, 68, 0.15);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.3);
    }
</style>

<div class="withdraw-page-wrapper" x-data="withdrawApp()">

    <!-- Accessible Meta Markers -->
    <div style="display:none;" aria-hidden="true">
        <span>Fast & Secure Withdrawal</span>
        <span>Gateway Withdraw</span>
        <span>Agent Withdraw</span>
        <span>উইথড্রয়াল ইতিহাস (Withdrawal History)</span>
    </div>

    <!-- ======================================================== -->
    <!-- MAIN WITHDRAW CONTAINER CARD (LIGHTING & ANIMATION)     -->
    <!-- ======================================================== -->
    <div class="withdraw-main-card">

        <!-- 1. Mode Selector Tabs (Gateway vs Agent) -->
        <div class="mode-selector-grid">
            <div class="mode-tab-pill active-gateway" 
                 :class="mode === 'gateway' ? 'active-gateway' : 'inactive'" 
                 @click="mode = 'gateway'">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M4 10v7h3v-7H4zm6 0v7h3v-7h-3zM2 22h19v-3H2v3zm14-12v7h3v-7h-3zm-5-9L2 6v2h19V6l-10-5z"/>
                </svg>
                <span>Gateway Withdraw</span>
            </div>

            <div class="mode-tab-pill inactive" 
                 :class="mode === 'agent' ? 'active-agent' : 'inactive'" 
                 @click="mode = 'agent'">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <circle cx="12" cy="9" r="2"></circle>
                    <path d="M8.5 15a4.5 4.5 0 0 1 7 0"></path>
                </svg>
                <span>এজেন্ট উইথড্র</span>
            </div>
        </div>

        <!-- 2. Wallet Balance Bar -->
        <div class="balance-info-banner">
            <div>
                <span class="balance-label">উত্তোলনযোগ্য ব্যালেন্স</span>
                <div class="balance-value">৳ {{ number_format(method_exists($user, 'getWithdrawableBalance') ? $user->getWithdrawableBalance() : ($user->wallet->balance ?? 0), 2) }}</div>
            </div>
            <button type="button" @click="setAmount(maxBalance)" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.35); font-size: 11px; font-weight: 800; padding: 5px 10px; border-radius: 10px; cursor: pointer;">
                Max Balance
            </button>
        </div>

        <!-- ======================================================== -->
        <!-- MODE 1: GATEWAY WITHDRAW (Official)                     -->
        <!-- ======================================================== -->
        <div x-show="mode === 'gateway'" 
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0">
            
            <form action="{{ route('withdraw.store') }}" method="POST" @submit="submitGatewayWithdraw($event)">
                @csrf
                <input type="hidden" name="payment_method" :value="gatewaySelectedMethod ? gatewaySelectedMethod.name : ''">

                <!-- Payment Methods Grid (3 Columns) -->
                <div>
                    <label class="field-custom-label">
                        <span>১. পেমেন্ট গেটওয়ে নির্বাচন করুন:</span>
                        <span style="font-size: 11px; color: #38bdf8;" x-text="gatewaySelectedMethod ? gatewaySelectedMethod.name : ''"></span>
                    </label>
                    
                    <div class="withdraw-methods-grid">
                        @foreach($methods as $method)
                            <div class="withdraw-method-tile" 
                                 :class="gatewaySelectedMethod && gatewaySelectedMethod.id === {{ $method->id }} ? 'active' : 'inactive'" 
                                 @click="selectGatewayMethod({{ json_encode($method) }})">
                                
                                @if($method->logo)
                                    <img src="{{ asset($method->logo) }}" alt="{{ $method->name }}" style="width: 24px; height: 24px; object-fit: contain;">
                                @elseif(stripos($method->name, 'bkash') !== false)
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#e2136e">
                                        <path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
                                    </svg>
                                @elseif(stripos($method->name, 'nagad') !== false)
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#f97316">
                                        <path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/>
                                        <circle cx="12" cy="16.5" r="1"/>
                                    </svg>
                                @elseif(stripos($method->name, 'rocket') !== false)
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#a855f7">
                                        <path d="M4 10v7h3v-7H4zm6 0v7h3v-7h-3zM2 22h19v-3H2v3zm14-12v7h3v-7h-3zm-5-9L2 6v2h19V6l-10-5z"/>
                                    </svg>
                                @else
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#38bdf8">
                                        <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/>
                                    </svg>
                                @endif

                                <span class="withdraw-method-title">{{ $method->name }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Recipient Account Number -->
                <div>
                    <label class="field-custom-label">
                        <span>২. আপনার <span class="text-amber-400" x-text="gatewaySelectedMethod ? gatewaySelectedMethod.name : 'অ্যাকাউন্ট'"></span> নম্বর লিখুন:</span>
                    </label>
                    <div class="custom-input-card">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="#fbbf24" style="shrink:0;">
                            <path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/>
                        </svg>
                        <input type="text" name="account_number" x-model="gatewayAccountNumber" placeholder="যেমন: 013xxxxxx26 বা ব্যাংক একাউন্ট নম্বর" required class="custom-input-field">
                    </div>
                    <!-- Live Mobile Format Validation Badge -->
                    <div x-show="gatewayAccountNumber && gatewayAccountNumber.trim().length > 0" style="margin-top: 6px; margin-bottom: 10px; font-size: 11px;">
                        <div x-show="isValidBdMobile(gatewayAccountNumber, isGatewayBank())" style="color: #34d399; font-weight: 700; display: flex; align-items: center; gap: 4px;">
                            <span>✓</span> <span>সঠিক মোবাইল নম্বর (013, 014, 015, 016, 017, 018, 019)</span>
                        </div>
                        <div x-show="!isValidBdMobile(gatewayAccountNumber, isGatewayBank())" style="color: #f87171; font-weight: 700; display: flex; align-items: center; gap: 4px;">
                            <span>⚠</span> <span>নম্বরটি অবশ্যই ১১ ডিজিট এবং 013, 014, 015, 016, 017, 018, 019 দিয়ে শুরু হতে হবে (যেমন: 013xxxxxx26)</span>
                        </div>
                    </div>
                </div>

                <!-- Withdrawal Amount -->
                <div>
                    <label class="field-custom-label">
                        <span>৩. উইথড্র পরিমাণ (BDT):</span>
                    </label>
                    <div class="custom-input-card">
                        <span style="color: #fbbf24; font-size: 18px; font-weight: 900; line-height: 1;">৳</span>
                        <input 
                            type="number" 
                            name="amount" 
                            x-model="gatewayAmount" 
                            @focus="if (!gatewayAmount || gatewayAmount == '' || parseFloat(gatewayAmount) <= 0) { gatewayAmount = getGatewayMinAmount(); } setTimeout(() => $el.select(), 10);"
                            @click="if (!gatewayAmount || gatewayAmount == '' || parseFloat(gatewayAmount) <= 0) { gatewayAmount = getGatewayMinAmount(); } setTimeout(() => $el.select(), 10);"
                            :placeholder="'যেমন: ' + getGatewayMinAmount()" 
                            min="10" 
                            :max="maxBalance" 
                            step="any" 
                            required 
                            class="custom-input-field"
                        >
                    </div>

                    <!-- Quick Amount Selector Pills (Dynamic based on min/max limit) -->
                    <div class="quick-amount-grid" style="margin-top: 8px; margin-bottom: 14px;">
                        <template x-for="amt in getGatewayQuickAmounts()" :key="amt">
                            <div class="quick-amount-pill" @click="gatewayAmount = amt" x-text="'+৳' + amt"></div>
                        </template>
                    </div>
                </div>



                <!-- Submit Button -->
                <button type="submit" :disabled="!gatewaySelectedMethod" class="withdraw-btn-gold">
                    <span>কনফার্ম গেটওয়ে উইথড্রয়াল (SUBMIT)</span>
                    <span>→</span>
                </button>
            </form>

        </div>

        <!-- ======================================================== -->
        <!-- MODE 2: AGENT WITHDRAW (P2P Fast Cashout)               -->
        <!-- ======================================================== -->
        <div x-show="mode === 'agent'" 
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            
            <form action="{{ route('agent-withdraw-request.store') }}" method="POST" @submit="submitAgentWithdraw($event)">
                @csrf
                <input type="hidden" name="agent_id" :value="verifiedAgent ? verifiedAgent.id : ''">
                <input type="hidden" name="payment_method" value="Agent Cash">
                <input type="hidden" name="account_number" value="{{ auth()->user()->phone ?? auth()->user()->username ?? 'Direct Agent' }}">

                <!-- Step 1: Agent Identifier Input + Verify Button -->
                <div>
                    <label class="field-custom-label">
                        <span>১. এজেন্ট কোড বা ইউজারনেম লিখুন:</span>
                    </label>
                    <div style="display: flex; gap: 8px; margin-bottom: 12px;">
                        <div class="custom-input-card" style="margin-bottom: 0; flex: 1;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="#fbbf24" style="shrink:0;">
                                <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                            </svg>
                            <input type="text" x-model="agentIdentifier" @input="agentChanged()" placeholder="যেমন: AGT123 বা agent1" required class="custom-input-field" style="font-family: monospace; text-transform: uppercase;">
                        </div>
                        <button type="button" @click="verifyAgent()" :disabled="verifying || !agentIdentifier.trim()" style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: #000; font-weight: 800; font-size: 12px; border: none; border-radius: 12px; padding: 0 16px; cursor: pointer; display: flex; align-items: center; gap: 6px; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35);">
                            <span x-text="verifying ? 'যাচাই হচ্ছে...' : 'Verify'"></span>
                        </button>
                    </div>

                    <!-- Verification Error Feedback -->
                    <div x-show="verifyError" x-cloak style="margin-bottom: 12px; padding: 10px 14px; background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 12px; color: #f87171; font-size: 11.5px; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-triangle-exclamation text-rose-400"></i>
                        <span x-text="verifyError"></span>
                    </div>

                    <!-- Verified Agent Badge Card -->
                    <div x-show="verifiedAgent" x-cloak style="margin-bottom: 14px; padding: 12px 14px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 14px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 0 14px rgba(16, 185, 129, 0.2);">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(16, 185, 129, 0.25); color: #34d399; display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 900;">
                                <i class="fa-solid fa-check text-emerald-400"></i>
                            </div>
                            <div>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span style="font-size: 13.5px; font-weight: 900; color: #ffffff;" x-text="verifiedAgent ? verifiedAgent.name : ''"></span>
                                    <span style="background: #10b981; color: #000; font-size: 9px; font-weight: 900; padding: 2px 6px; border-radius: 10px; text-transform: uppercase;">Verified</span>
                                </div>
                                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">
                                    Code: <strong style="color: #fbbf24; font-family: monospace;" x-text="verifiedAgent ? verifiedAgent.code : ''"></strong>
                                    <span style="margin: 0 4px;">•</span>
                                    Phone: <span style="color: #cbd5e1; font-family: monospace;" x-text="verifiedAgent ? verifiedAgent.phone : ''"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Withdrawal Amount (Options 2 & 3 removed per requirement) -->
                <div x-show="verifiedAgent" x-cloak x-transition>
                    <label class="field-custom-label">
                        <span>২. উইথড্র পরিমাণ (BDT):</span>
                    </label>
                    <div class="custom-input-card">
                        <span style="color: #fbbf24; font-size: 18px; font-weight: 900; line-height: 1;">৳</span>
                        <input 
                            type="number" 
                            name="amount" 
                            x-model="agentAmount" 
                            @focus="if (!agentAmount || agentAmount == '' || parseFloat(agentAmount) <= 0) { agentAmount = getAgentMinAmount(); } setTimeout(() => $el.select(), 10);"
                            @click="if (!agentAmount || agentAmount == '' || parseFloat(agentAmount) <= 0) { agentAmount = getAgentMinAmount(); } setTimeout(() => $el.select(), 10);"
                            :placeholder="'যেমন: ' + getAgentMinAmount()" 
                            min="10" 
                            :max="maxBalance" 
                            step="any" 
                            required 
                            class="custom-input-field"
                        >
                    </div>

                    <!-- Quick Amount Selector Pills (Dynamic based on min/max limit) -->
                    <div class="quick-amount-grid" style="margin-top: 8px; margin-bottom: 14px;">
                        <template x-for="amt in getAgentQuickAmounts()" :key="amt">
                            <div class="quick-amount-pill" @click="agentAmount = amt" x-text="'+৳' + amt"></div>
                        </template>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" :disabled="!verifiedAgent || !agentAmount || agentAmount < 10 || agentAmount > maxBalance" class="withdraw-btn-gold" style="margin-top: 16px;">
                        <span>এজেন্টের কাছে রিকোয়েস্ট পাঠান (SEND REQUEST)</span>
                        <span>→</span>
                    </button>
                </div>
            </form>

        </div>

    </div>

    <!-- ======================================================== -->
    <!-- 8. BOTTOM WITHDRAWAL HISTORY CARD                       -->
    <!-- ======================================================== -->
    <div class="withdraw-history-card">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
            <h3 class="withdraw-history-title" style="margin: 0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#fbbf24" style="filter: drop-shadow(0 0 6px rgba(251, 191, 36, 0.4));">
                    <path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/>
                </svg>
                <span>উত্তোলন ইতিহাস (Withdrawal History)</span>
            </h3>

            <div style="display: inline-flex; background: rgba(15, 23, 42, 0.9); padding: 3px; border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.1);">
                <button type="button" @click="historyTab = 'gateway'" style="padding: 6px 14px; border-radius: 8px; border: none; font-size: 11px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s ease;" :style="historyTab === 'gateway' ? 'background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: #000;' : 'background: transparent; color: #94a3b8;'">
                    <span>গেটওয়ে ইতিহাস</span>
                    <span style="padding: 1px 6px; border-radius: 10px; font-size: 10px; font-weight: 900;" :style="historyTab === 'gateway' ? 'background: #000; color: #fbbf24;' : 'background: rgba(255,255,255,0.1); color: #cbd5e1;'">{{ count($withdrawals) }}</span>
                </button>
                <button type="button" @click="historyTab = 'agent'" style="padding: 6px 14px; border-radius: 8px; border: none; font-size: 11px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s ease;" :style="historyTab === 'agent' ? 'background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: #000;' : 'background: transparent; color: #94a3b8;'">
                    <span>এজেন্ট ইতিহাস</span>
                    <span style="padding: 1px 6px; border-radius: 10px; font-size: 10px; font-weight: 900;" :style="historyTab === 'agent' ? 'background: #000; color: #fbbf24;' : 'background: rgba(255,255,255,0.1); color: #cbd5e1;'">{{ count($agentRequests) }}</span>
                </button>
            </div>
        </div>

        <!-- Agent History List -->
        <div x-show="historyTab === 'agent'">
            <div class="withdraw-history-header-bar">
                <span>তারিখ</span>
                <span>এজেন্ট / মেথড</span>
                <span>পরিমাণ</span>
                <span>স্ট্যাটাস</span>
            </div>
            <div>
                @forelse($agentRequests as $req)
                    <div class="withdraw-history-row">
                        <div style="color: #94a3b8; font-size: 10px;">{{ $req->created_at->format('d M, h:i A') }}</div>
                        <div style="font-weight: 800; color: #ffffff;">
                            <div>{{ $req->agent->name ?? 'Agent' }}</div>
                            <div style="font-size: 9.5px; color: #fbbf24;">{{ $req->payment_method ?? 'bKash' }} ({{ $req->account_number ?: 'N/A' }})</div>
                        </div>
                        <div style="color: #fbbf24; font-weight: 900;">৳ {{ number_format($req->amount, 0) }}</div>
                        <div>
                            @if($req->status === 'pending')
                                <span class="history-status-pill status-pending">অপেক্ষমাণ</span>
                                <div style="margin-top: 4px;">
                                    <button type="button" @click="confirmCancelRequest('{{ route('agent-withdraw-request.cancel', $req->id) }}')" style="background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); font-size: 9px; font-weight: 800; border-radius: 6px; padding: 2px 6px; cursor: pointer;">বাতিল</button>
                                </div>
                            @elseif($req->status === 'received' || $req->status === 'in_process')
                                <span class="history-status-pill" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">প্রসেসিং</span>
                            @elseif($req->status === 'approved')
                                <span class="history-status-pill status-approved">অনুমোদিত</span>
                            @elseif($req->status === 'cancelled')
                                <span class="history-status-pill" style="background: rgba(148, 163, 184, 0.15); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.3);">বাতিলকৃত</span>
                            @elseif($req->status === 'refunded')
                                <span class="history-status-pill" style="background: rgba(6, 182, 212, 0.15); color: #22d3ee; border: 1px solid rgba(6, 182, 212, 0.3);">রিফান্ডেড</span>
                            @else
                                <span class="history-status-pill status-rejected">প্রত্যাখ্যাত</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="padding: 24px 10px; text-align: center; color: #64748b; font-size: 12px;">
                        কোনো এজেন্ট উইথড্রয়াল রেকর্ড পাওয়া যায়নি।
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Gateway History List -->
        <div x-show="historyTab === 'gateway'">
            <div class="withdraw-history-header-bar">
                <span>তারিখ</span>
                <span>মেথড</span>
                <span>পরিমাণ</span>
                <span>স্ট্যাটাস</span>
            </div>
            <div>
                @forelse($withdrawals as $item)
                    <div class="withdraw-history-row">
                        <div style="color: #94a3b8; font-size: 10px;">{{ $item->created_at->format('d M, h:i A') }}</div>
                        <div style="font-weight: 800; color: #ffffff;">
                            <div>{{ $item->payment_method }}</div>
                            @if(!empty($item->account_number))
                                <div style="font-size: 10px; color: #38bdf8; font-family: monospace; font-weight: 700; margin-top: 2px; display: flex; align-items: center; justify-content: center; gap: 3px;">
                                    <i class="fa-solid fa-phone" style="font-size: 8px;"></i>
                                    <span>{{ $item->account_number }}</span>
                                </div>
                            @endif
                        </div>
                        <div style="color: #fbbf24; font-weight: 900;">৳ {{ number_format($item->amount, 0) }}</div>
                        <div>
                            @if($item->status == 'pending')
                                <span class="history-status-pill status-pending">অপেক্ষমাণ</span>
                            @elseif($item->status == 'received' || $item->status == 'in_process')
                                <span class="history-status-pill" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">প্রসেসিং</span>
                            @elseif($item->status == 'approved')
                                <span class="history-status-pill status-approved">অনুমোদিত</span>
                            @elseif($item->status == 'cancelled')
                                <span class="history-status-pill" style="background: rgba(148, 163, 184, 0.15); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.3);">বাতিলকৃত</span>
                            @elseif($item->status == 'refunded')
                                <span class="history-status-pill" style="background: rgba(6, 182, 212, 0.15); color: #22d3ee; border: 1px solid rgba(6, 182, 212, 0.3);">রিফান্ডেড</span>
                            @else
                                <span class="history-status-pill status-rejected">প্রত্যাখ্যাত</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="padding: 24px 10px; text-align: center; color: #64748b; font-size: 12px;">
                        কোনো গেটওয়ে উইথড্রয়াল রেকর্ড পাওয়া যায়নি।
                    </div>
                @endforelse
            </div>

            @if(method_exists($withdrawals, 'links') && $withdrawals->hasPages())
                <div style="margin-top: 12px;">
                    {{ $withdrawals->links() }}
                </div>
            @endif
        </div>

    </div>

</div>

<!-- Alpine Logic -->
<script>
function withdrawApp() {
    return {
        mode: 'gateway', // default to Gateway Withdraw
        historyTab: 'gateway',
        maxBalance: {{ (float) (method_exists($user, 'getWithdrawableBalance') ? $user->getWithdrawableBalance() : ($user->wallet->balance ?? 0)) }},
        gatewayAmount: '',
        gatewayAccountNumber: '',
        agentIdentifier: '',
        agentAmount: '',
        agentAccountNumber: '',
        agentSecurityPin: '',
        agentSelectedMethod: null,
        gatewaySelectedMethod: null,
        verifying: false,
        verifyError: '',
        verifiedAgent: null,

        init() {
            // Auto-select first method if available
            const defaultMethods = @json($methods);
            if (defaultMethods.length > 0) {
                this.agentSelectedMethod = defaultMethods[0];
                this.gatewaySelectedMethod = defaultMethods[0];
            }
        },

        isValidBdMobile(num, isBank = false) {
            if (!num) return false;
            let clean = num.toString().replace(/\D/g, '');
            if (clean.startsWith('880')) {
                clean = clean.substring(2);
            }
            if (isBank) {
                return clean.length >= 8 && clean.length <= 20;
            }
            return /^(013|014|015|016|017|018|019)\d{8}$/.test(clean);
        },

        isGatewayBank() {
            const name = this.gatewaySelectedMethod ? this.gatewaySelectedMethod.name.toLowerCase() : '';
            return name.includes('bank') && !name.includes('mobile');
        },

        isAgentBank() {
            const name = this.agentSelectedMethod ? this.agentSelectedMethod.name.toLowerCase() : '';
            return name.includes('bank') && !name.includes('mobile');
        },

        selectGatewayMethod(method) {
            this.gatewaySelectedMethod = method;
        },

        selectAgentMethod(method) {
            this.agentSelectedMethod = method;
        },

        setAmount(val) {
            if (this.mode === 'gateway') {
                this.gatewayAmount = val;
            } else {
                this.agentAmount = val;
            }
        },

        getGatewayMinAmount() {
            if (this.gatewaySelectedMethod && this.gatewaySelectedMethod.min_amount) {
                return parseFloat(this.gatewaySelectedMethod.min_amount) || 300;
            }
            return 300;
        },

        getAgentMinAmount() {
            if (this.agentSelectedMethod && this.agentSelectedMethod.min_amount) {
                return parseFloat(this.agentSelectedMethod.min_amount) || 100;
            }
            return 100;
        },

        getGatewayQuickAmounts() {
            const min = this.getGatewayMinAmount();
            const max = this.gatewaySelectedMethod && this.gatewaySelectedMethod.max_amount ? (parseFloat(this.gatewaySelectedMethod.max_amount) || 25000) : 25000;
            
            const standard = [500, 1000, 2000, 5000, 10000, 15000, 20000];
            let intermediates = standard.filter(v => v > min && v < max);
            
            if (intermediates.length < 2 && max > min) {
                const step = (max - min) / 4;
                intermediates = [
                    Math.round((min + step) / 100) * 100,
                    Math.round((min + step * 2) / 100) * 100,
                    Math.round((min + step * 3) / 100) * 100
                ].filter(v => v > min && v < max);
            }
            
            const list = [min, ...intermediates];
            if (max > min && !list.includes(max)) {
                list.push(max);
            }
            return [...new Set(list)].sort((a, b) => a - b);
        },

        getAgentQuickAmounts() {
            const min = this.getAgentMinAmount();
            const max = this.agentSelectedMethod && this.agentSelectedMethod.max_amount ? (parseFloat(this.agentSelectedMethod.max_amount) || 50000) : 50000;
            
            const standard = [500, 1000, 2000, 5000, 10000, 15000, 20000];
            let intermediates = standard.filter(v => v > min && v < max);
            
            if (intermediates.length < 2 && max > min) {
                const step = (max - min) / 4;
                intermediates = [
                    Math.round((min + step) / 100) * 100,
                    Math.round((min + step * 2) / 100) * 100,
                    Math.round((min + step * 3) / 100) * 100
                ].filter(v => v > min && v < max);
            }
            
            const list = [min, ...intermediates];
            if (max > min && !list.includes(max)) {
                list.push(max);
            }
            return [...new Set(list)].sort((a, b) => a - b);
        },
        agentChanged() {
            this.verifiedAgent = null;
            this.verifyError = '';
        },

        async verifyAgent() {
            if (!this.agentIdentifier.trim()) {
                this.verifyError = 'Please enter an Agent Code, Username, or Phone.';
                return;
            }

            this.verifying = true;
            this.verifyError = '';
            this.verifiedAgent = null;

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const res = await fetch("{{ route('agent.verify') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({
                        agent_identifier: this.agentIdentifier.trim()
                    })
                });

                const data = await res.json();

                if (res.ok && data.valid) {
                    this.verifiedAgent = data.agent;
                    this.verifyError = '';
                } else {
                    this.verifyError = data.message || 'Invalid agent identifier.';
                }
            } catch (err) {
                this.verifyError = 'Error verifying agent. Please try again.';
            } finally {
                this.verifying = false;
            }
        },

        submitGatewayWithdraw(e) {
            e.preventDefault();
            const form = e.target;

            if (!this.gatewaySelectedMethod) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'মেথড নির্বাচন করুন',
                        text: 'অনুগ্রহ করে উইথড্রয়াল গেটওয়ে মেথড নির্বাচন করুন।',
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('অনুগ্রহ করে উইথড্রয়াল গেটওয়ে মেথড নির্বাচন করুন।');
                }
                return;
            }

            if (!this.gatewayAccountNumber || !this.gatewayAccountNumber.trim()) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'অ্যাকাউন্ট নম্বর লিখুন',
                        text: 'অনুগ্রহ করে আপনার পেমেন্ট পাওয়ার নম্বর লিখুন।',
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('অনুগ্রহ করে আপনার পেমেন্ট পাওয়ার নম্বর লিখুন।');
                }
                return;
            }

            if (!this.isValidBdMobile(this.gatewayAccountNumber, this.isGatewayBank())) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'ভুল নম্বর ফরম্যাট (Invalid Number)',
                        html: `
                            <div style="text-align: left; font-size: 13px; line-height: 1.6; color: #cbd5e1;">
                                <p style="margin-bottom: 8px;">আপনার দেওয়া মোবাইল অ্যাকাউন্ট নম্বরটি সঠিক নয়।</p>
                                <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.35); padding: 10px 12px; border-radius: 10px; color: #f87171; font-weight: 700; font-family: monospace; font-size: 11.5px;">
                                    অনুমোদিত নম্বর ফরম্যাট: 017, 013, 014, 019, 015, 016, 018 (মোট ১১ ডিজিট)
                                </div>
                            </div>
                        `,
                        showConfirmButton: false,
                        timer: 3500,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('মোবাইল নম্বরটি অবশ্যই ১১ ডিজিটের হতে হবে এবং 017, 013, 014, 019, 015, 016, 018 দিয়ে শুরু হতে হবে।');
                }
                return;
            }

            if (!this.gatewayAmount || this.gatewayAmount < 10) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'পরিমাণ লিখুন',
                        text: 'অনুগ্রহ করে সঠিক পরিমাণ লিখুন (নূন্যতম ৳১০)।',
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('অনুগ্রহ করে উইথড্রয়াল পরিমাণ উল্লেখ করুন।');
                }
                return;
            }

            if (this.gatewayAmount > this.maxBalance) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'অপর্যাপ্ত ব্যালেন্স',
                        text: `আপনার মেইন ব্যালেন্স ৳${this.maxBalance.toFixed(2)}-এর চেয়ে বেশি উইথড্র করা সম্ভব নয়।`,
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('আপনার অ্যাকাউন্ট ব্যালেন্সের চেয়ে বেশি উইথড্র করা সম্ভব নয়।');
                }
                return;
            }

            let cleanNum = this.gatewayAccountNumber.replace(/\D/g, '');
            if (cleanNum.startsWith('880')) cleanNum = cleanNum.substring(2);

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'গেটওয়ে উইথড্রয়াল কনফার্মেশন',
                    html: `
                        <div style="text-align: left; background: rgba(15, 23, 42, 0.7); padding: 14px; border-radius: 14px; border: 1px solid rgba(255, 215, 0, 0.3); font-size: 13px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span style="color: #94a3b8;">পেমেন্ট মেথড:</span>
                                <strong style="color: #38bdf8;">${this.gatewaySelectedMethod ? this.gatewaySelectedMethod.name : 'Gateway'}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span style="color: #94a3b8;">প্রাপক অ্যাকাউন্ট:</span>
                                <strong style="color: #fbbf24; font-family: monospace;">${cleanNum || this.gatewayAccountNumber}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; border-top: 1px solid #334155; padding-top: 8px; margin-top: 8px;">
                                <span style="color: #94a3b8;">উইথড্র পরিমাণ:</span>
                                <strong style="color: #34d399; font-size: 16px;">৳${this.gatewayAmount}</strong>
                            </div>
                        </div>
                        <p style="margin-top: 12px; font-size: 12.5px; color: #cbd5e1;">আপনি কি এই গেটওয়ে উইথড্রয়াল আবেদনটি কনফার্ম করতে চান?</p>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'হ্যাঁ, সাবমিট করুন',
                    cancelButtonText: 'বাতিল',
                    customClass: { popup: 'swal2-dark-popup' }
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else {
                if (confirm(`আপনি কি নিশ্চিত যে ৳${this.gatewayAmount} উইথড্রয়াল করতে চান?`)) {
                    form.submit();
                }
            }
        },

        submitAgentWithdraw(e) {
            e.preventDefault();
            const form = e.target;

            if (!this.verifiedAgent) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'এজেন্ট ভেরিফাই করুন',
                        text: 'উইথড্র রিকোয়েস্ট পাঠানোর পূর্বে এজেন্ট কোড লিখে ভেরিফাই বাটন চাপুন।',
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    this.verifyError = 'Please verify the Agent before submitting.';
                }
                return;
            }
            if (!this.agentSelectedMethod) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'মেথড নির্বাচন করুন',
                        text: 'অনুগ্রহ করে পেমেন্ট মেথড নির্বাচন করুন।',
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('Please select a payment method.');
                }
                return;
            }
            if (!this.agentAccountNumber || !this.agentAccountNumber.trim()) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'অ্যাকাউন্ট নম্বর লিখুন',
                        text: 'অনুগ্রহ করে আপনার পেমেন্ট পাওয়ার মোবাইল নম্বরটি লিখুন।',
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('Please enter your recipient account number.');
                }
                return;
            }

            if (!this.isValidBdMobile(this.agentAccountNumber, this.isAgentBank())) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'ভুল নম্বর ফরম্যাট (Invalid Number)',
                        html: `
                            <div style="text-align: left; font-size: 13px; line-height: 1.6; color: #cbd5e1;">
                                <p style="margin-bottom: 8px;">আপনার দেওয়া মোবাইল পেমেন্ট নম্বরটি সঠিক নয়।</p>
                                <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.35); padding: 10px 12px; border-radius: 10px; color: #f87171; font-weight: 700; font-family: monospace; font-size: 11.5px;">
                                    অনুমোদিত নম্বর ফরম্যাট: 017, 013, 014, 019, 015, 016, 018 (মোট ১১ ডিজিট)
                                </div>
                            </div>
                        `,
                        showConfirmButton: false,
                        timer: 3500,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('মোবাইল নম্বরটি অবশ্যই ১১ ডিজিটের হতে হবে এবং 017, 013, 014, 019, 015, 016, 018 দিয়ে শুরু হতে হবে।');
                }
                return;
            }

            if (!this.agentAmount || this.agentAmount < 10) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'পরিমাণ লিখুন',
                        text: 'অনুগ্রহ করে সঠিক পরিমাণ লিখুন (নূন্যতম ৳১০)।',
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('Please enter a valid amount.');
                }
                return;
            }
            if (this.agentAmount > this.maxBalance) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'অপর্যাপ্ত ব্যালেন্স',
                        text: `আপনার একাউন্ট ব্যালেন্স ৳${this.maxBalance.toFixed(2)}-এর বেশি উইথড্র করা সম্ভব নয়।`,
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'swal2-dark-popup' }
                    });
                } else {
                    alert('Amount exceeds your available balance.');
                }
                return;
            }

            let cleanNum = this.agentAccountNumber.replace(/\D/g, '');
            if (cleanNum.startsWith('880')) cleanNum = cleanNum.substring(2);

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'এজেন্ট উইথড্রয়াল কনফার্মেশন',
                    html: `
                        <div style="text-align: left; background: rgba(15, 23, 42, 0.7); padding: 14px; border-radius: 14px; border: 1px solid rgba(245, 158, 11, 0.3); font-size: 13px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span style="color: #94a3b8;">এজেন্টের নাম:</span>
                                <strong style="color: #ffffff;">${this.verifiedAgent.name} (${this.verifiedAgent.code})</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span style="color: #94a3b8;">পেমেন্ট মেথড:</span>
                                <strong style="color: #38bdf8;">${this.agentSelectedMethod ? this.agentSelectedMethod.name : 'bKash'}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span style="color: #94a3b8;">আপনার নম্বর:</span>
                                <strong style="color: #fbbf24; font-family: monospace;">${cleanNum || this.agentAccountNumber}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; border-top: 1px solid #334155; padding-top: 8px; margin-top: 8px;">
                                <span style="color: #94a3b8;">উইথড্র পরিমাণ:</span>
                                <strong style="color: #34d399; font-size: 16px;">৳${this.agentAmount}</strong>
                            </div>
                        </div>
                        <p style="margin-top: 12px; font-size: 12.5px; color: #cbd5e1;">আপনি কি নিশ্চিত যে এই উইথড্রয়াল অনুরোধটি এজেন্ট ${this.verifiedAgent.name}-এর কাছে পাঠাতে চান?</p>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'হ্যাঁ, রিকোয়েস্ট পাঠান',
                    cancelButtonText: 'বাতিল',
                    customClass: { popup: 'swal2-dark-popup' }
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else {
                const confirmMsg = `আপনি কি নিশ্চিত যে আপনি ৳${this.agentAmount} উইথড্রয়াল অনুরোধ এজেন্ট ${this.verifiedAgent.name} (${this.verifiedAgent.code})-এর কাছে পাঠাতে চান?`;
                if (confirm(confirmMsg)) {
                    form.submit();
                }
            }
        },

        confirmCancelRequest(url) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'রিকোয়েস্ট বাতিল করবেন?',
                    text: 'আপনি কি নিশ্চিত যে এই উইথড্রয়াল রিকোয়েস্টটি বাতিল করতে চান? উইথড্র করা অর্থ আপনার মেইন ব্যালেন্সে ফেরত যোগ হবে।',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'হ্যাঁ, বাতিল করুন',
                    cancelButtonText: 'না, রাখুন',
                    customClass: { popup: 'swal2-dark-popup' }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = url;
                        const csrf = document.createElement('input');
                        csrf.type = 'hidden';
                        csrf.name = '_token';
                        csrf.value = '{{ csrf_token() }}';
                        form.appendChild(csrf);
                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            } else {
                if (confirm('উইথড্রয়াল রিকোয়েস্ট বাতিল করতে চান?')) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = url;
                    const csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = '{{ csrf_token() }}';
                    form.appendChild(csrf);
                    document.body.appendChild(form);
                    form.submit();
                }
            }
        }
    };
}
</script>
@endsection
