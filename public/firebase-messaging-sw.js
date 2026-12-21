// Firebase Cloud Messaging Web Service Worker (v9 compat)
importScripts('https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/9.23.0/firebase-messaging-compat.js');

// Initialize Firebase App in service worker using runtime config query parameter
let swFirebaseConfig = null;
try {
  const rawConfig = new URL(self.location.href).searchParams.get('config');
  if (rawConfig) {
    swFirebaseConfig = JSON.parse(rawConfig);
  }
} catch (e) {
  console.warn('[firebase-messaging-sw.js] Failed to parse runtime config:', e);
}

if (swFirebaseConfig && swFirebaseConfig.apiKey && swFirebaseConfig.projectId) {
  firebase.initializeApp(swFirebaseConfig);
  const messaging = firebase.messaging();

  // Handle background notifications
  messaging.onBackgroundMessage((payload) => {
    console.log('[firebase-messaging-sw.js] Received background push message: ', payload);

    const notificationTitle = payload.notification?.title || payload.data?.title || 'Platform Notice';
    const notificationBody = payload.notification?.body || payload.data?.body || '';
    const clickUrl = payload.webpush?.fcm_options?.link || payload.data?.click_action || payload.data?.link || '/';

    const notificationOptions = {
      body: notificationBody,
      icon: payload.notification?.icon || payload.data?.icon || '/images/logo.png',
      badge: '/images/logo.png',
      image: payload.notification?.image || payload.data?.image || undefined,
      vibrate: [300, 100, 300],
      requireInteraction: true,
      tag: payload.data?.tag || ('app-push-' + (payload.data?.time || Date.now())),
      data: {
        url: clickUrl
      }
    };

    return self.registration.showNotification(notificationTitle, notificationOptions);
  });
}

// Handle notification click -> open or focus window
self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = event.notification.data?.url || '/';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
      for (let client of windowClients) {
        if ('focus' in client) {
          if (client.url && client.url.includes(self.location.origin)) {
            client.navigate(targetUrl);
            return client.focus();
          }
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }
    })
  );
});

