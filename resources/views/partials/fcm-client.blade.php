@php
    $fbConfig = \App\Services\FirebaseService::getWebConfig();
    $fbVapidKey = \App\Services\FirebaseService::getVapidKey();
    $userType = $userType ?? 'admin';
    $tokenUrl = $tokenUrl ?? ($userType === 'agent' ? route('agent.push.token') : route('admin.push.token'));
    $isAdminDisabled = ($userType === 'admin' && !\App\Services\FirebaseService::isAdminPushEnabled());
@endphp

@if(!$isAdminDisabled)
<!-- Real-Time FCM Push Notification Manager for {{ ucfirst($userType) }} -->
<div id="lak44-fcm-prompt-container" style="display: none;" class="fixed bottom-4 right-4 z-50 max-w-md w-full px-3 transition-all duration-300">
    <div class="bg-slate-900 border-2 border-amber-400/80 rounded-2xl p-4 shadow-2xl backdrop-blur-md text-white relative overflow-hidden">
        <div class="absolute -top-10 -right-10 w-28 h-28 bg-amber-400/10 rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex items-start gap-3.5 relative z-10">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500 to-amber-300 text-slate-950 flex items-center justify-center text-lg font-black shadow-lg shadow-amber-400/20 shrink-0 mt-0.5 animate-pulse">
                <i class="fa-solid fa-bell"></i>
            </div>
            <div class="flex-1">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-black text-amber-400 flex items-center gap-1.5">
                        <span>পুশ নোটিফিকেশন চালু করুন</span>
                    </h4>
                    <button type="button" id="lak44-fcm-dismiss-btn" class="text-slate-400 hover:text-white text-base leading-none p-1">
                        &times;
                    </button>
                </div>
                <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                    @if($userType === 'agent')
                        ইউজারদের নতুন উইথড্র রিকোয়েস্টের তাৎক্ষণিক অ্যালার্ট আপনার ডিভাইসে পেতে পুশ নোটিফিকেশন সক্রিয় করুন।
                    @else
                        নতুন ডিপোজিট ও উইথড্র রিকোয়েস্টের তাৎক্ষণিক অ্যালার্ট আপনার ডিভাইসে পেতে পুশ নোটিফিকেশন সক্রিয় করুন।
                    @endif
                </p>
                <div class="flex items-center gap-2.5 mt-3">
                    <button type="button" id="lak44-fcm-enable-btn" class="px-4 py-1.5 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-slate-950 font-black text-xs uppercase tracking-wider shadow-md hover:scale-105 active:scale-95 transition flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i>
                        <span>এখনই চালু করুন</span>
                    </button>
                    <button type="button" id="lak44-fcm-later-btn" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                        <span>পরে</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    'use strict';

    const USER_TYPE = @json($userType);
    const TOKEN_URL = @json($tokenUrl);
    const FB_CONFIG = @json($fbConfig);
    const VAPID_KEY = @json($fbVapidKey);

    const STORAGE_KEY_TOKEN = 'lak44_fcm_token_' + USER_TYPE;
    const STORAGE_KEY_SYNCED = 'lak44_fcm_synced_' + USER_TYPE;
    const SESSION_KEY_DISMISSED = 'lak44_fcm_prompt_dismissed_' + USER_TYPE;

    // Check browser compatibility
    if (typeof window === 'undefined' || !('Notification' in window) || !('serviceWorker' in navigator)) {
        return;
    }

    // Play native synthesized bell chime via Web Audio API (zero audio file dependency)
    function playChime() {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            const ctx = new AudioContext();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();

            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
            osc.frequency.setValueAtTime(880, ctx.currentTime + 0.1); // A5

            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.6);

            osc.connect(gain);
            gain.connect(ctx.destination);

            osc.start();
            osc.stop(ctx.currentTime + 0.6);
        } catch (e) {
            // Audio context blocked by autoplay policy
        }
    }

    // Load Firebase Compat SDK dynamically
    let firebaseLoadPromise = null;
    function loadFirebaseScripts() {
        if (firebaseLoadPromise) return firebaseLoadPromise;

        firebaseLoadPromise = new Promise(function(resolve, reject) {
            if (window.firebase && window.firebase.messaging) {
                return resolve();
            }

            const appScript = document.createElement('script');
            appScript.src = 'https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js';
            appScript.async = true;
            appScript.onload = function() {
                const msgScript = document.createElement('script');
                msgScript.src = 'https://www.gstatic.com/firebasejs/9.23.0/firebase-messaging-compat.js';
                msgScript.async = true;
                msgScript.onload = function() { resolve(); };
                msgScript.onerror = function(err) { reject(err); };
                document.head.appendChild(msgScript);
            };
            appScript.onerror = function(err) { reject(err); };
            document.head.appendChild(appScript);
        });

        return firebaseLoadPromise;
    }

    // Send token to backend
    async function sendTokenToServer(token) {
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch(TOKEN_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify({
                    fcm_token: token,
                    token: token,
                    user_type: USER_TYPE
                })
            });

            const data = await res.json().catch(function() { return {}; });
            if (data.success) {
                localStorage.setItem(STORAGE_KEY_TOKEN, token);
                localStorage.setItem(STORAGE_KEY_SYNCED, String(Date.now()));
                console.log('[FCM] Device token registered successfully for ' + USER_TYPE);
            }
            return data;
        } catch (err) {
            console.warn('[FCM] Failed to send token to server:', err);
            return null;
        }
    }

    // Initialize Messaging and Register Token
    async function initAndRegisterToken(isInteractive) {
        try {
            await loadFirebaseScripts();

            // 1. Register service worker with runtime config
            let swReg = null;
            try {
                const swUrl = '/firebase-messaging-sw.js?config=' + encodeURIComponent(JSON.stringify(FB_CONFIG));
                swReg = await navigator.serviceWorker.register(swUrl, { scope: '/' });
                await navigator.serviceWorker.ready;
            } catch (swErr) {
                console.warn('[FCM] Service worker warning:', swErr);
            }

            // 2. Initialize App
            const app = (window.firebase.apps && window.firebase.apps.length)
                ? window.firebase.app()
                : window.firebase.initializeApp(FB_CONFIG);

            const messaging = window.firebase.messaging();

            // 3. Obtain Token
            const token = await messaging.getToken({
                vapidKey: VAPID_KEY,
                serviceWorkerRegistration: swReg
            });

            if (token) {
                const storedToken = localStorage.getItem(STORAGE_KEY_TOKEN);
                const lastSynced = Number(localStorage.getItem(STORAGE_KEY_SYNCED) || 0);
                const sixHoursAgo = Date.now() - (6 * 60 * 60 * 1000);

                // If token changed, or never synced, or 6 hours elapsed, sync with server
                if (token !== storedToken || lastSynced < sixHoursAgo || isInteractive) {
                    await sendTokenToServer(token);
                }
            }

            // 4. Foreground Message Listener
            messaging.onMessage(function(payload) {
                console.log('[FCM Foreground Alert]', payload);
                playChime();

                const title = payload.notification?.title || payload.data?.title || 'নতুন রিকোয়েস্ট অ্যালার্ট';
                const body = payload.notification?.body || payload.data?.body || '';
                const link = payload.webpush?.fcm_options?.link || payload.data?.click_action || payload.data?.link;
                const icon = payload.notification?.icon || payload.data?.icon || '/images/logo.png';

                // 4.1 Native OS/Browser Desktop Notification (Always display when tab is backgrounded or hidden)
                if (Notification.permission === 'granted') {
                    try {
                        const notif = new Notification(title, {
                            body: body,
                            icon: icon,
                            badge: '/images/logo.png',
                            vibrate: [300, 100, 300],
                            requireInteraction: true,
                            tag: 'lak44-alert-' + Date.now(),
                            data: { url: link || '/' }
                        });
                        notif.onclick = function(e) {
                            e.preventDefault();
                            window.focus();
                            if (link) window.location.href = link;
                            notif.close();
                        };
                    } catch (notifErr) {
                        if (swReg && swReg.showNotification) {
                            swReg.showNotification(title, {
                                body: body,
                                icon: icon,
                                data: { url: link || '/' }
                            });
                        }
                    }
                }

                // 4.2 In-Page SweetAlert2 Toast Banner
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'info',
                        title: title,
                        text: body,
                        showConfirmButton: !!link,
                        confirmButtonText: 'দেখুন',
                        confirmButtonColor: '#f59e0b',
                        showCancelButton: true,
                        cancelButtonText: 'বন্ধ করুন',
                        timer: 15000,
                        timerProgressBar: true,
                        customClass: { popup: 'swal2-dark-popup' }
                    }).then(function(result) {
                        if (result.isConfirmed && link) {
                            window.location.href = link;
                        }
                    });
                }
            });

            return true;
        } catch (err) {
            console.warn('[FCM] Initialization error:', err);
            return false;
        }
    }

    // Check permission state and handle prompt UI
    document.addEventListener('DOMContentLoaded', function() {
        const promptContainer = document.getElementById('lak44-fcm-prompt-container');
        const enableBtn = document.getElementById('lak44-fcm-enable-btn');
        const laterBtn = document.getElementById('lak44-fcm-later-btn');
        const dismissBtn = document.getElementById('lak44-fcm-dismiss-btn');

        function dismissPrompt() {
            sessionStorage.setItem(SESSION_KEY_DISMISSED, 'true');
            if (promptContainer) promptContainer.style.display = 'none';
        }

        if (laterBtn) laterBtn.addEventListener('click', dismissPrompt);
        if (dismissBtn) dismissBtn.addEventListener('click', dismissPrompt);

        if (enableBtn) {
            enableBtn.addEventListener('click', async function() {
                try {
                    enableBtn.disabled = true;
                    enableBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সক্রিয় হচ্ছে...';

                    const permission = await Notification.requestPermission();
                    if (permission === 'granted') {
                        const success = await initAndRegisterToken(true);
                        dismissPrompt();
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'নোটিফিকেশন সক্রিয় হয়েছে!',
                                text: 'আপনার ডিভাইসে এখন থেকে নতুন রিকোয়েস্টের তাৎক্ষণিক অ্যালার্ট পৌঁছাবে।',
                                timer: 3000,
                                showConfirmButton: false,
                                customClass: { popup: 'swal2-dark-popup' }
                            });
                        }
                    } else {
                        dismissPrompt();
                    }
                } catch (e) {
                    console.error('[FCM Request Error]', e);
                    dismissPrompt();
                }
            });
        }

        // Evaluate Permission Status
        if (Notification.permission === 'granted') {
            // Already granted: Silent registration in background, NO popups
            initAndRegisterToken(false);
        } else if (Notification.permission === 'default') {
            // Not yet decided: If not dismissed in this session, show prompt after 1.5s
            const isDismissed = sessionStorage.getItem(SESSION_KEY_DISMISSED) === 'true';
            if (!isDismissed && promptContainer) {
                setTimeout(function() {
                    promptContainer.style.display = 'block';
                }, 1500);
            }
        }
        // If 'denied', stay silent and do not bother the user.
    });
})();
</script>
@endif

