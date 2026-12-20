/**
 * Firebase Web Push Messaging Client Service
 * Uses official Firebase v9 compat scripts dynamically with zero bundle weight
 */

/**
 * Firebase Web Push Messaging Client Service
 * Uses official Firebase v9 compat scripts dynamically with zero bundle weight.
 * Configuration is injected at runtime from backend settings / .env.
 */

let firebaseInitPromise = null;

/**
 * Dynamically load Firebase SDK from official Google CDN and initialize
 */
export const initFirebaseMessaging = async (customConfig = null) => {
  if (typeof window === 'undefined' || !('Notification' in window) || !('serviceWorker' in navigator)) {
    return null;
  }

  const config = customConfig || window.__INITIAL_DATA__?.firebase?.config || null;
  if (!config || !config.apiKey || !config.projectId) {
    return null;
  }

  if (!firebaseInitPromise) {
    firebaseInitPromise = (async () => {
      try {
        // 1. Ensure service worker is registered with runtime config
        const swUrl = `/firebase-messaging-sw.js?config=${encodeURIComponent(JSON.stringify(config))}`;
        await navigator.serviceWorker.register(swUrl, { scope: '/' });
      } catch (swErr) {
        console.warn('[FCM] Service worker registration warning:', swErr);
      }

      // 2. Load Firebase App & Messaging SDKs from CDN if not already loaded
      if (!window.firebase || !window.firebase.messaging) {
        await new Promise((resolve, reject) => {
          const appScript = document.createElement('script');
          appScript.src = 'https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js';
          appScript.async = true;
          appScript.onload = () => {
            const msgScript = document.createElement('script');
            msgScript.src = 'https://www.gstatic.com/firebasejs/9.23.0/firebase-messaging-compat.js';
            msgScript.async = true;
            msgScript.onload = resolve;
            msgScript.onerror = reject;
            document.head.appendChild(msgScript);
          };
          appScript.onerror = reject;
          document.head.appendChild(appScript);
        });
      }

      // 3. Initialize Firebase app
      const app = window.firebase.apps && window.firebase.apps.length 
        ? window.firebase.app() 
        : window.firebase.initializeApp(config);

      const messaging = window.firebase.messaging();

      // Handle foreground notifications
      messaging.onMessage((payload) => {
        console.log('[FCM] Received foreground message:', payload);
        const dynSiteName = window.__INITIAL_DATA__?.settings?.site_name || 'Notice';
        const dynSiteLogo = window.__INITIAL_DATA__?.settings?.site_logo || '/images/logo.png';
        const title = payload.notification?.title || payload.data?.title || `${dynSiteName} Notice`;
        const options = {
          body: payload.notification?.body || payload.data?.body || '',
          icon: payload.notification?.icon || payload.data?.icon || dynSiteLogo,
          badge: dynSiteLogo,
          data: {
            url: payload.webpush?.fcm_options?.link || payload.data?.click_action || payload.data?.link || '/'
          }
        };

        if (Notification.permission === 'granted') {
          new Notification(title, options);
        }
      });

      return messaging;
    })();
  }

  return firebaseInitPromise;
};

/**
 * Request notification permission and register FCM device token with backend
 */
export const registerForFirebasePush = async (customConfig = null, customVapidKey = null) => {
  if (typeof window === 'undefined' || !('Notification' in window) || !('serviceWorker' in navigator)) {
    return { success: false, reason: 'unsupported' };
  }

  try {
    const perm = await Notification.requestPermission();
    if (perm !== 'granted') {
      return { success: false, reason: 'permission_denied' };
    }

    const vapidKey = customVapidKey || window.__INITIAL_DATA__?.firebase?.vapid_key || '';
    if (!vapidKey) {
      return { success: false, reason: 'firebase_not_configured' };
    }
    const messaging = await initFirebaseMessaging(customConfig);
    if (!messaging) {
      return { success: false, reason: 'messaging_init_failed' };
    }

    const swReg = await navigator.serviceWorker.ready;
    const token = await messaging.getToken({
      vapidKey: vapidKey,
      serviceWorkerRegistration: swReg,
    });

    if (token) {
      // Send token to Laravel backend
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const res = await fetch('/api/player/push-subscribe', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json',
        },
        body: JSON.stringify({ fcm_token: token }),
      });

      const data = await res.json().catch(() => ({}));
      console.log('[FCM] Successfully registered device with token:', token.substring(0, 20) + '...');
      return { success: true, token, response: data };
    }

    return { success: false, reason: 'no_token_generated' };
  } catch (err) {
    console.warn('[FCM] Failed to register for push notification:', err);
    return { success: false, reason: err.message || 'error' };
  }
};

