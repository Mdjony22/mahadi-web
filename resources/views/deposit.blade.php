@extends('layouts.app')

@section('title', 'ডিপোজিট | Deposit Funds')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap');

    .deposit-page-wrapper {
        padding: 16px 12px 90px;
        max-width: 480px;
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

    @keyframes stepPulse {
        0%, 100% { 
            box-shadow: 0 0 14px rgba(245, 158, 11, 0.5), inset 0 0 4px rgba(255, 255, 255, 0.4); 
            transform: scale(1); 
        }
        50% { 
            box-shadow: 0 0 24px rgba(245, 158, 11, 0.85), inset 0 0 8px rgba(255, 255, 255, 0.8); 
            transform: scale(1.04); 
        }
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

    @keyframes neonBorderPulse {
        0% {
            border-color: #f43f5e;
            box-shadow: 0 0 14px rgba(244, 63, 94, 0.4), inset 0 0 8px rgba(244, 63, 94, 0.15);
        }
        100% {
            border-color: #ff007f;
            box-shadow: 0 0 28px rgba(255, 0, 127, 0.75), inset 0 0 16px rgba(255, 0, 127, 0.35);
        }
    }

    @keyframes digitGlow {
        0% {
            text-shadow: 0 0 10px rgba(255, 0, 127, 0.8), 0 0 20px rgba(255, 0, 127, 0.4);
        }
        100% {
            text-shadow: 0 0 14px rgba(255, 0, 127, 1), 0 0 32px rgba(255, 0, 127, 0.7), 0 0 45px rgba(255, 0, 127, 0.4);
        }
    }

    @keyframes goldGradient {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    @keyframes cardSubtleFloat {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-2px); }
    }

    /* ----------------------------------------------------
       MAIN CONTAINER CARD (WITH AMBIENT LIGHTING AURA)
    ---------------------------------------------------- */
    .deposit-main-card {
        background: var(--surface-card, #0d131f);
        border-radius: 26px;
        padding: 22px 18px 20px;
        box-shadow: var(--card-shadow, 0 14px 36px rgba(0, 0, 0, 0.65));
        border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.08));
        position: relative;
        z-index: 1;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    .deposit-main-card::before {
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
       1. STEP INDICATORS HEADER (LIGHTING)
    ---------------------------------------------------- */
    .wizard-steps-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
    }

    .step-indicator-item {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: transform 0.15s ease;
    }

    .step-indicator-item:hover {
        transform: translateY(-1px);
    }

    .step-circle {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 900;
        transition: all 0.25s ease;
    }

    .step-circle.active {
        background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
        color: #000000;
        box-shadow: 0 0 16px rgba(245, 158, 11, 0.6), inset 0 0 6px rgba(255, 255, 255, 0.6);
        animation: stepPulse 2.5s infinite ease-in-out;
    }

    .step-circle.inactive {
        background: var(--surface-subcard, #1e293b);
        color: var(--text-muted, #94a3b8);
        border: 1px solid var(--border-subtle, #334155);
    }

    .step-text {
        font-size: 13px;
        font-weight: 800;
        line-height: 1.2;
        transition: color 0.2s ease;
    }

    .step-text.active {
        color: var(--brand-primary, #fbbf24);
        text-shadow: 0 0 10px rgba(251, 191, 36, 0.4);
    }

    .step-text.inactive {
        color: var(--text-muted, #94a3b8);
    }

    .step-divider-line {
        flex: 1;
        height: 2px;
        background: linear-gradient(90deg, #334155 0%, #475569 50%, #334155 100%);
        margin: 0 10px;
        border-radius: 2px;
    }

    /* ----------------------------------------------------
       2. METHOD & ACCOUNT TYPE SELECTOR (LIGHTING)
    ---------------------------------------------------- */
    .method-selector-subcard {
        background: var(--surface-subcard, #080c14);
        border: 1.5px solid var(--border-subtle, rgba(245, 158, 11, 0.4));
        border-radius: 18px;
        padding: 10px;
        margin-bottom: 16px;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.4);
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    .account-type-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin-bottom: 10px;
    }

    .account-type-pill {
        border-radius: 12px;
        padding: 9px 4px;
        font-size: 13px;
        font-weight: 800;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        user-select: none;
        position: relative;
        overflow: hidden;
    }

    .account-type-pill.active {
        background: linear-gradient(135deg, #e11d48 0%, #db2777 100%);
        color: #ffffff;
        box-shadow: 0 0 16px rgba(225, 29, 72, 0.55), inset 0 0 8px rgba(255, 255, 255, 0.2);
        transform: translateY(-1px);
    }

    .account-type-pill.active::after {
        content: '';
        position: absolute;
        top: 0; left: -100%; width: 60%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.35), transparent);
        transform: skewX(-20deg);
        animation: lightSweep 3.5s infinite ease-in-out;
    }

    .account-type-pill.inactive {
        background: #131a29;
        color: #94a3b8;
        border: 1px solid #1e293b;
    }

    .account-type-pill.inactive:hover {
        background: #1a2336;
        color: #ffffff;
        border-color: #334155;
    }

    .account-type-pill:active {
        transform: scale(0.96);
    }

    /* Dynamic Gateway Method Items */
    .gateway-methods-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
    }

    .gateway-method-tile {
        border-radius: 12px;
        padding: 10px 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.2s ease;
        user-select: none;
    }

    .gateway-method-tile.active {
        background: linear-gradient(145deg, #182236 0%, #0d131f 100%);
        border: 1.5px solid #f59e0b;
        box-shadow: 0 0 18px rgba(245, 158, 11, 0.45), inset 0 0 8px rgba(245, 158, 11, 0.15);
        transform: translateY(-2px);
        animation: tileGlow 3s infinite ease-in-out alternate;
    }

    .gateway-method-tile.inactive {
        background: #111827;
        border: 1.5px solid #1e293b;
    }

    .gateway-method-tile.inactive:hover {
        background: #162032;
        border-color: #334155;
        transform: translateY(-1px);
    }

    .gateway-method-tile:active {
        transform: scale(0.96);
    }

    .gateway-method-title {
        font-size: 13px;
        font-weight: 800;
        color: #ffffff;
    }

    /* ----------------------------------------------------
       3. CUSTOM INPUT BOX (AMBER NEON GLOW)
    ---------------------------------------------------- */
    .field-custom-label {
        font-size: 13px;
        font-weight: 700;
        color: #cbd5e1;
        margin-bottom: 7px;
        display: block;
    }

    .custom-input-card {
        background: #080c14;
        border: 1.5px solid #f59e0b;
        border-radius: 14px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 0 12px rgba(245, 158, 11, 0.25), inset 0 0 6px rgba(245, 158, 11, 0.05);
        transition: border-color 0.25s, box-shadow 0.25s, transform 0.15s;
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
        font-size: 16px;
        font-weight: 800;
        width: 100%;
        font-family: inherit;
    }

    /* ----------------------------------------------------
       4. QUICK AMOUNT PILLS GRID (TACTILE LIGHTING)
    ---------------------------------------------------- */
    .quick-amount-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        margin-top: 12px;
    }

    .quick-amount-grid-row2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
        margin-top: 8px;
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
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.3);
    }

    /* ----------------------------------------------------
       5. BONUS & TOTAL BALANCE CALCULATION BOX
    ---------------------------------------------------- */
    .deposit-calc-subcard {
        background: #0d131f;
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 18px;
        padding: 16px 14px;
        margin-top: 16px;
        margin-bottom: 16px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5);
    }

    .bonus-badge-banner {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        border-radius: 9999px;
        padding: 9px 16px;
        font-size: 14px;
        font-weight: 800;
        color: #ffffff;
        text-align: center;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(234, 88, 12, 0.45);
    }

    .calc-data-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 4px 0;
        font-size: 13px;
    }

    .calc-label {
        color: #cbd5e1;
        font-weight: 600;
    }

    .calc-val-white {
        color: #ffffff;
        font-weight: 800;
    }

    .calc-val-cyan {
        color: #00ffcc;
        font-weight: 800;
        text-shadow: 0 0 8px rgba(0, 255, 204, 0.5);
    }

    .calc-val-gold {
        color: #fbbf24;
        font-weight: 900;
        font-size: 16px;
        text-shadow: 0 0 10px rgba(251, 191, 36, 0.5);
    }

    /* ----------------------------------------------------
       6. BUTTONS (GOLDEN SHIMMER LIGHTING)
    ---------------------------------------------------- */
    .deposit-btn-gold {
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
    }

    .deposit-btn-gold::before {
        content: '';
        position: absolute;
        top: 0; left: -100%; width: 60%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
        transform: skewX(-20deg);
        animation: lightSweep 3.5s infinite ease-in-out;
    }

    .deposit-btn-gold:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 26px rgba(245, 158, 11, 0.65);
        filter: brightness(1.05);
    }

    .deposit-btn-gold:active {
        transform: scale(0.98);
        filter: brightness(0.95);
    }

    /* ----------------------------------------------------
       7. STEP 2: COUNTDOWN TIMER & RECEIVER INFO (NEON GLOW)
    ---------------------------------------------------- */
    .timer-countdown-card {
        background: #080c14;
        border: 1.5px solid #ff007f;
        border-radius: 16px;
        padding: 14px;
        text-align: center;
        margin-bottom: 14px;
        box-shadow: 0 0 20px rgba(255, 0, 127, 0.45), inset 0 0 12px rgba(255, 0, 127, 0.2);
        animation: neonBorderPulse 2s infinite ease-in-out alternate;
    }

    .timer-neon-digits {
        font-size: 32px;
        font-weight: 900;
        color: #ff007f;
        font-family: monospace;
        letter-spacing: 2px;
        text-shadow: 0 0 10px rgba(255, 0, 127, 0.8), 0 0 25px rgba(255, 0, 127, 0.5);
        margin-top: 4px;
        animation: digitGlow 1.5s infinite ease-in-out alternate;
    }

    .receiver-info-card {
        background: #080c14;
        border: 1.5px solid #f59e0b;
        border-radius: 16px;
        padding: 16px 14px;
        margin-bottom: 14px;
        box-shadow: 0 0 18px rgba(245, 158, 11, 0.35), inset 0 0 10px rgba(245, 158, 11, 0.08);
    }

    .receiver-header-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .receiver-badge-pill {
        background: linear-gradient(135deg, #e11d48 0%, #db2777 100%);
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 12px;
        box-shadow: 0 0 10px rgba(225, 29, 72, 0.4);
    }

    .receiver-number-pill {
        background: #0f172a;
        border: 1px solid #1e293b;
        border-radius: 12px;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
        box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.4);
    }

    .copy-amber-btn {
        background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
        color: #000000;
        font-weight: 800;
        font-size: 12px;
        border: none;
        border-radius: 8px;
        padding: 6px 14px;
        display: flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(245, 158, 11, 0.4);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .copy-amber-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.6);
    }

    .copy-amber-btn:active {
        transform: scale(0.95);
    }

    .step2-actions-grid {
        display: grid;
        grid-template-columns: 1fr 2fr;
        gap: 10px;
        margin-top: 14px;
    }

    .back-nav-btn {
        background: #1e293b;
        color: #ffffff;
        border: 1px solid #334155;
        border-radius: 12px;
        padding: 13px;
        font-weight: 800;
        font-size: 13.5px;
        cursor: pointer;
        text-align: center;
        transition: background 0.2s, transform 0.15s, border-color 0.2s;
    }

    .back-nav-btn:hover {
        background: #28364f;
        border-color: #475569;
        transform: translateY(-1px);
    }

    /* ----------------------------------------------------
       8. DEPOSIT HISTORY CARD (BOTTOM)
    ---------------------------------------------------- */
    .deposit-history-card {
        background: #0d131f;
        border-radius: 22px;
        padding: 18px 16px;
        margin-top: 18px;
        border: 1px solid rgba(255, 255, 255, 0.06);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45);
        position: relative;
    }

    .deposit-history-title {
        font-size: 16px;
        font-weight: 900;
        color: #ffffff;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .deposit-history-header-bar {
        background: #080c14;
        border-radius: 10px;
        padding: 10px 12px;
        display: grid;
        grid-template-columns: 1.2fr 1fr 1fr 1.3fr 1fr;
        gap: 6px;
        font-size: 11px;
        font-weight: 800;
        color: #94a3b8;
        text-align: center;
        margin-bottom: 8px;
        border: 1px solid rgba(255, 255, 255, 0.04);
    }

    .deposit-history-row {
        padding: 10px 12px;
        display: grid;
        grid-template-columns: 1.2fr 1fr 1fr 1.3fr 1fr;
        gap: 6px;
        font-size: 11px;
        align-items: center;
        text-align: center;
        border-bottom: 1px solid #1e293b;
        transition: background 0.15s ease;
    }

    .deposit-history-row:hover {
        background: rgba(255, 255, 255, 0.02);
    }

    .deposit-history-row:last-child {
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

    .status-rejected, .status-expired {
        background: rgba(239, 68, 68, 0.15);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.3);
    }
</style>

<div class="deposit-page-wrapper" x-data="depositWizardApp()">

    <!-- Accessible Meta Markers -->
    <div style="display:none;" aria-hidden="true">
        <span>Fast & Secure Deposit</span>
        <span>Main Balance</span>
        <span>Deposit Amount (BDT)</span>
        <span>Final Payable</span>
        <span>ডিপোজিট ইতিহাস (Deposit History)</span>
    </div>

    <!-- ======================================================== -->
    <!-- MAIN DEPOSIT CARD (WITH PROFESSIONAL AMBIENT LIGHTING)  -->
    <!-- ======================================================== -->
    <div class="deposit-main-card">

        <!-- 1. Top Step Indicators Header -->
        <div class="wizard-steps-header">
            <!-- Step 1 Indicator -->
            <div class="step-indicator-item" @click="step = 1">
                <div class="step-circle" :class="step === 1 ? 'active' : 'inactive'">1</div>
                <div class="step-text" :class="step === 1 ? 'active' : 'inactive'">
                    <div>১. পরিমাণ</div>
                    <div>নির্বাচন</div>
                </div>
            </div>

            <!-- Connecting Line -->
            <div class="step-divider-line"></div>

            <!-- Step 2 Indicator -->
            <div class="step-indicator-item" @click="goToStep2()">
                <div class="step-circle" :class="step === 2 ? 'active' : 'inactive'">2</div>
                <div class="step-text" :class="step === 2 ? 'active' : 'inactive'">
                    <div>২. পেমেন্ট ও</div>
                    <div>কনফার্মেশন</div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- STEP 1: AMOUNT & METHOD SELECTION -->
        <!-- ======================================================== -->
        <div x-show="step === 1" 
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0">

            <!-- 2. Method & Account Type Selector Subcard (Dynamic from DB) -->
            <div class="method-selector-subcard">
                
                <!-- Account Type Tabs (Agent / Personal / Payment) -->
                <div class="account-type-grid">
                    <template x-for="type in availableAccountTypes" :key="type">
                        <div class="account-type-pill" 
                             :class="accountType.toLowerCase() === type.toLowerCase() ? 'active' : 'inactive'" 
                             @click="setAccountType(type)"
                             x-text="type">
                        </div>
                    </template>
                </div>

                <!-- Dynamic Gateway Method Options (Filtered by Selected Category) -->
                <div class="gateway-methods-grid">
                    <template x-for="method in filteredMethods" :key="method.id">
                        <div class="gateway-method-tile" 
                             :class="selectedMethod && selectedMethod.id === method.id ? 'active' : 'inactive'" 
                             @click="selectMethod(method)">
                            
                            <!-- Custom Logo Image or Fallback SVG Icon -->
                            <template x-if="method.logo">
                                <img :src="'/' + method.logo" :alt="method.name" style="width: 20px; height: 20px; object-fit: contain;">
                            </template>

                            <template x-if="!method.logo && method.name.toLowerCase().includes('bkash')">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="#e2136e">
                                    <path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
                                </svg>
                            </template>

                            <template x-if="!method.logo && method.name.toLowerCase().includes('nagad')">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="#f97316">
                                    <path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/>
                                    <circle cx="12" cy="16.5" r="1"/>
                                </svg>
                            </template>

                            <template x-if="!method.logo && method.name.toLowerCase().includes('rocket')">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="#a855f7">
                                    <path d="M4 10v7h3v-7H4zm6 0v7h3v-7h-3zM2 22h19v-3H2v3zm14-12v7h3v-7h-3zm-5-9L2 6v2h19V6l-10-5z"/>
                                </svg>
                            </template>

                            <template x-if="!method.logo && !method.name.toLowerCase().includes('bkash') && !method.name.toLowerCase().includes('nagad') && !method.name.toLowerCase().includes('rocket')">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="#38bdf8">
                                    <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/>
                                </svg>
                            </template>

                            <span class="gateway-method-title" x-text="method.name"></span>
                        </div>
                    </template>

                    <template x-if="filteredMethods.length === 0">
                        <div style="grid-column: 1 / -1; text-align: center; padding: 14px 10px; color: #94a3b8; font-size: 12px; background: #080c14; border-radius: 12px; border: 1px dashed #334155;">
                            এই ক্যাটাগরিতে কোনো পেমেন্ট মেথড সক্রিয় নেই।
                        </div>
                    </template>
                </div>
            </div>

            <!-- 3. Deposit Amount (BDT) Input -->
            <div>
                <label class="field-custom-label">Deposit Amount (BDT)</label>
                <div class="custom-input-card">
                    <span style="color: #fbbf24; font-size: 18px; font-weight: 900; line-height: 1; text-shadow: 0 0 8px rgba(251, 191, 36, 0.4);">৳</span>
                    <input 
                        type="number" 
                        x-model="amount" 
                        @focus="if (!amount || amount == '' || parseFloat(amount) <= 0) { amount = getMinDepositAmount(); } setTimeout(() => $el.select(), 10);"
                        @click="if (!amount || amount == '' || parseFloat(amount) <= 0) { amount = getMinDepositAmount(); } setTimeout(() => $el.select(), 10);"
                        :placeholder="'যেমন: ' + getMinDepositAmount()" 
                        min="1" 
                        step="any" 
                        class="custom-input-field"
                    >
                </div>

                <!-- Quick Amount Selector Pills (Dynamic based on min/max limit) -->
                <div class="quick-amount-grid">
                    <template x-for="amt in getQuickAmounts()" :key="amt">
                        <div class="quick-amount-pill" @click="setAmount(amt)" x-text="'+৳' + amt"></div>
                    </template>
                </div>
            </div>

            <!-- 4. Bonus & Total Balance Calculation Subcard (Dynamic % from Admin Console) -->
            <div class="deposit-calc-subcard">
                <div class="bonus-badge-banner">
                    <span><i class="fa-solid fa-gift text-amber-400 me-1"></i> প্রতি ডিপোজিটে {{ $depositBonusPercentage }}% বোনাস</span>
                </div>

                <div class="calc-data-row">
                    <span class="calc-label">ডিপোজিট পরিমাণ:</span>
                    <span class="calc-val-white">৳ <span x-text="amount ? amount : 0"></span></span>
                </div>

                <div class="calc-data-row">
                    <span class="calc-label">বোনাস ({{ $depositBonusPercentage }}% Bonus):</span>
                    <span class="calc-val-cyan">+ ৳ <span x-text="calcBonus()"></span></span>
                </div>

                <hr style="border:none; border-top:1px solid #1e293b; margin:10px 0;">

                <div class="calc-data-row">
                    <span style="color:#fbbf24; font-weight:900; font-size:14.5px;">মোট ওয়ালেট ব্যালেন্স:</span>
                    <span class="calc-val-gold">৳ <span x-text="calcTotal()"></span></span>
                </div>
            </div>

            <!-- 5. Next Step Button -->
            <button type="button" class="deposit-btn-gold" @click="goToStep2()">
                <span>পরবর্তী ধাপ (NEXT STEP)</span>
                <span>→</span>
            </button>

        </div>

        <!-- ======================================================== -->
        <!-- STEP 2: PAYMENT & TRANSACTION SUBMISSION (NEON LIGHTING) -->
        <!-- ======================================================== -->
        <div x-show="step === 2" 
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            
            <!-- 1. Countdown Timer Box (Dynamic Duration from Admin Console) -->
            <div class="timer-countdown-card">
                <div style="font-size: 13px; font-weight: 700; color: #cbd5e1;">পেমেন্ট সম্পন্ন করার অবশিষ্ট সময়</div>
                <div class="timer-neon-digits" x-text="timerDisplay">03:55</div>
            </div>

            <!-- 2. Receiver Info & Copy Box -->
            <div class="receiver-info-card">
                <div class="receiver-header-row">
                    <span style="font-size: 12.5px; font-weight: 700; color: #ffffff;">
                        নিচে দেওয়া নম্বরে <span x-text="accountType.toLowerCase() === 'agent' ? 'ক্যাশ-আউট' : 'সেন্ড মানি'"></span> করুন:
                    </span>
                    <span class="receiver-badge-pill" x-text="(selectedMethod ? selectedMethod.name : 'bKash') + ' ' + accountType">
                        bKash Personal
                    </span>
                </div>

                <!-- Number Pill + Copy Button -->
                <div class="receiver-number-pill">
                    <span style="color: #00ffcc; font-size: 19px; font-weight: 900; font-family: monospace; letter-spacing: 0.5px; text-shadow: 0 0 10px rgba(0, 255, 204, 0.6);" x-text="getReceiverNumber()">
                        01700112233
                    </span>
                    <button type="button" class="copy-amber-btn" @click="copyReceiverNumber()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="#000000">
                            <path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/>
                        </svg>
                        <span>কপি</span>
                    </button>
                </div>

                <!-- Bullet instructions -->
                <div style="font-size: 12px; color: #94a3b8; line-height: 1.6;">
                    <div>1. উপরে প্রদত্ত নম্বরে ঠিক ৳ <strong class="text-white" x-text="amount"></strong> <span x-text="accountType.toLowerCase() === 'agent' ? 'ক্যাশ-আউট' : 'সেন্ড মানি'"></span> করুন।</div>
                    <div>2. পেমেন্ট সম্পন্ন হওয়ার পর প্রাপ্ত TrxID নিচে লিখুন।</div>
                </div>
            </div>

            <!-- 3. Form Submission -->
            <form action="{{ route('deposit.store') }}" method="POST" @submit="validateSubmission($event)">
                @csrf
                
                <!-- Hidden inputs -->
                <input type="hidden" name="deposit_method_id" :value="selectedMethod ? selectedMethod.id : 1">
                <input type="hidden" name="amount" :value="amount">
                <input type="hidden" name="source" value="admin">
                <input type="hidden" name="account_type" :value="currentCategory">
                <input type="hidden" name="sender_number" :value="senderNumber || ''">

                <!-- Transaction ID (TrxID) Input Box -->
                <div>
                    <label class="field-custom-label">ট্রানজেকশন আইডি (TrxID)</label>
                    <div class="custom-input-card">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="#fbbf24" style="shrink:0; filter: drop-shadow(0 0 6px rgba(251, 191, 36, 0.4));">
                            <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/>
                        </svg>
                        <input type="text" name="transaction_id" x-model="transactionId" placeholder="যেমন: 9J87X6K2PL" required class="custom-input-field" style="text-transform: uppercase; font-family: monospace; letter-spacing: 1px;">
                    </div>
                </div>

                <!-- Action Buttons: Back & Submit -->
                <div class="step2-actions-grid">
                    <button type="button" class="back-nav-btn" @click="step = 1">
                        ← পেছনে
                    </button>
                    <button type="submit" class="deposit-btn-gold" style="margin-top:0; border-radius:12px; padding:13px; font-size:14.5px;">
                        কনফার্ম করুন (SUBMIT)
                    </button>
                </div>

            </form>

        </div>

    </div>

    <!-- ======================================================== -->
    <!-- 8. DEPOSIT HISTORY (BOTTOM CARD) -->
    <!-- ======================================================== -->
    <div class="deposit-history-card">
        <h3 class="deposit-history-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="#fbbf24" style="filter: drop-shadow(0 0 6px rgba(251, 191, 36, 0.4));">
                <path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/>
            </svg>
            <span>ডিপোজিট ইতিহাস (Deposit History)</span>
        </h3>

        <!-- Table Header Bar -->
        <div class="deposit-history-header-bar">
            <span>তারিখ</span>
            <span>মেথড</span>
            <span>পরিমাণ</span>
            <span>TRXID</span>
            <span>স্ট্যাটাস</span>
        </div>

        <!-- Table Rows -->
        <div class="deposit-history-list">
            @forelse($deposits as $dep)
                <div class="deposit-history-row">
                    <div style="color: #94a3b8; font-size: 10px;">{{ $dep->created_at->format('d M, h:i A') }}</div>
                    <div style="color: #fbbf24; font-weight: 800;">{{ $dep->depositMethod->name ?? 'Gateway' }}</div>
                    <div style="color: #ffffff; font-weight: 800;">৳{{ number_format($dep->amount, 0) }}</div>
                    <div style="color: #cbd5e1; font-family: monospace; font-size: 10px;">{{ $dep->transaction_id }}</div>
                    <div>
                        <span class="history-status-pill status-{{ strtolower($dep->status) }}">
                            {{ $dep->status === 'approved' ? 'সফল' : ($dep->status === 'pending' ? 'অপেক্ষমাণ' : $dep->status) }}
                        </span>
                    </div>
                </div>
            @empty
                <div style="padding: 24px 10px; text-align: center; color: #64748b; font-size: 12px;">
                    কোনো ডিপোজিট রেকর্ড পাওয়া যায়নি।
                </div>
            @endforelse
        </div>

        @if($deposits->hasPages())
            <div style="margin-top: 12px;">
                {{ $deposits->links() }}
            </div>
        @endif
    </div>

</div>

<script>
function depositWizardApp() {
    return {
        step: 1,
        accountType: 'Agent',
        availableAccountTypes: @json($depositCategories),
        methodsList: @json($methods),
        selectedMethod: null,
        amount: '',
        bonusPercentage: {{ (float) $depositBonusPercentage }},
        senderNumber: '{{ $user->phone ?? "" }}',
        transactionId: '',
        timerTotalSeconds: {{ (int) $depositTimerSeconds }}, // Dynamic from Admin Console Setting
        timerSeconds: {{ (int) $depositTimerSeconds }},
        timerDisplay: '03:55',
        timerInterval: null,

        get filteredMethods() {
            if (!this.methodsList || this.methodsList.length === 0) return [];
            return this.methodsList.filter(m => 
                m.type && m.type.trim().toLowerCase() === this.accountType.trim().toLowerCase()
            );
        },

        init() {
            // Prioritize 'Agent' as default payment method
            if (this.methodsList && this.methodsList.length > 0) {
                const hasAgent = this.methodsList.some(m => m.type && m.type.trim().toLowerCase() === 'agent');
                if (hasAgent) {
                    this.accountType = 'Agent';
                } else if (this.availableAccountTypes && this.availableAccountTypes.length > 0) {
                    this.accountType = this.availableAccountTypes[0];
                } else if (this.methodsList[0].type) {
                    this.accountType = this.methodsList[0].type;
                }

                // Initial matching method for current category
                const matching = this.filteredMethods;
                if (matching.length > 0) {
                    this.selectedMethod = matching[0];
                } else {
                    this.selectedMethod = this.methodsList[0];
                    if (this.selectedMethod.type) {
                        this.accountType = this.selectedMethod.type;
                    }
                }
            }

            // Calculate initial timer display
            const initialM = Math.floor(this.timerSeconds / 60);
            const initialS = this.timerSeconds % 60;
            this.timerDisplay = `${initialM < 10 ? '0' : ''}${initialM}:${initialS < 10 ? '0' : ''}${initialS}`;
        },

        setAccountType(type) {
            this.accountType = type;
            const matching = this.methodsList.filter(m => 
                m.type && m.type.trim().toLowerCase() === type.trim().toLowerCase()
            );
            if (matching.length > 0) {
                this.selectedMethod = matching[0];
            } else {
                this.selectedMethod = null;
            }
        },

        selectMethod(method) {
            this.selectedMethod = method;
            if (method.type) {
                this.accountType = method.type.charAt(0).toUpperCase() + method.type.slice(1).toLowerCase();
            }
        },

        setAmount(val) {
            this.amount = val;
        },

        getMinDepositAmount() {
            if (this.selectedMethod && this.selectedMethod.min_amount) {
                return parseFloat(this.selectedMethod.min_amount) || 100;
            }
            return 100;
        },

        getMaxDepositAmount() {
            if (this.selectedMethod && this.selectedMethod.max_amount) {
                return parseFloat(this.selectedMethod.max_amount) || 50000;
            }
            return 50000;
        },

        getQuickAmounts() {
            const min = Math.round(this.getMinDepositAmount());
            const max = Math.round(this.getMaxDepositAmount());
            if (min >= max) return [min];

            const baseCandidates = [500, 1000, 2000, 3000, 5000, 10000, 15000, 20000, 25000, 30000, 40000];
            const filtered = baseCandidates.filter(v => v > min && v < max);

            let intermediates = [];
            if (filtered.length <= 6) {
                intermediates = filtered;
            } else {
                const step = (filtered.length - 1) / 5;
                for (let i = 0; i < 6; i++) {
                    intermediates.push(filtered[Math.round(i * step)]);
                }
                intermediates = [...new Set(intermediates)];
            }

            if (intermediates.length < 3 && max - min >= 1000) {
                const stepSize = (max - min) / 7;
                intermediates = [];
                for (let i = 1; i <= 6; i++) {
                    const raw = min + stepSize * i;
                    const rounded = Math.round(raw / 100) * 100;
                    if (rounded > min && rounded < max && !intermediates.includes(rounded)) {
                        intermediates.push(rounded);
                    }
                }
            }

            return [min, ...intermediates, max];
        },
        calcBonus() {
            const amt = parseFloat(this.amount) || 0;
            return ((amt * this.bonusPercentage) / 100).toFixed(2);
        },

        calcTotal() {
            const amt = parseFloat(this.amount) || 0;
            const bonus = (amt * this.bonusPercentage) / 100;
            return (amt + bonus).toFixed(2);
        },

        getReceiverNumber() {
            if (this.selectedMethod && this.selectedMethod.account_number) {
                return this.selectedMethod.account_number;
            }
            return '01700112233';
        },

        goToStep2() {
            if (!this.amount || parseFloat(this.amount) <= 0) {
                alert('অনুগ্রহ করে সঠিক ডিপোজিট পরিমাণ লিখুন।');
                return;
            }
            if (!this.selectedMethod) {
                alert('অনুগ্রহ করে এই ক্যাটাগরি থেকে একটি পেমেন্ট মেথড নির্বাচন করুন।');
                return;
            }
            if (this.selectedMethod.min_amount && this.amount < parseFloat(this.selectedMethod.min_amount)) {
                alert(`সর্বনিম্ন ডিপোজিট পরিমাণ ৳${this.selectedMethod.min_amount}`);
                return;
            }
            if (this.selectedMethod.max_amount && this.amount > parseFloat(this.selectedMethod.max_amount)) {
                alert(`সর্বোচ্চ ডিপোজিট পরিমাণ ৳${this.selectedMethod.max_amount}`);
                return;
            }
            this.step = 2;
            this.startTimer();
        },

        startTimer() {
            if (this.timerInterval) clearInterval(this.timerInterval);
            this.timerSeconds = this.timerTotalSeconds > 0 ? this.timerTotalSeconds : 300;
            this.updateTimerDisplay();

            this.timerInterval = setInterval(() => {
                if (this.timerSeconds <= 0) {
                    clearInterval(this.timerInterval);
                    this.timerDisplay = '00:00';
                } else {
                    this.timerSeconds--;
                    this.updateTimerDisplay();
                }
            }, 1000);
        },

        updateTimerDisplay() {
            const m = Math.floor(this.timerSeconds / 60);
            const s = this.timerSeconds % 60;
            this.timerDisplay = `${m < 10 ? '0' : ''}${m}:${s < 10 ? '0' : ''}${s}`;
        },

        copyReceiverNumber() {
            const num = this.getReceiverNumber();
            navigator.clipboard.writeText(num);
            if (window.Swal) {
                Swal.fire({
                    icon: 'success',
                    title: 'নম্বর কপি হয়েছে!',
                    text: num,
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                alert('নম্বর কপি হয়েছে: ' + num);
            }
        },

        validateSubmission(e) {
            if (!this.transactionId || this.transactionId.trim().length === 0) {
                e.preventDefault();
                alert('অনুগ্রহ করে সঠিক ট্রানজেকশন আইডি (TrxID) লিখুন।');
                return;
            }
        }
    };
}
</script>
@endsection
