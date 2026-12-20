import React, { useEffect } from 'react';
import { useAuth } from '../context/AuthContext';
import { registerForFirebasePush } from '../services/firebase';

/**
 * Lightweight, non-intrusive Web Push Notification & Session Manager
 * - Auto-registers user sessions in background without requiring button clicks
 * - Standard native browser notification permission request without heavy bloated modals
 * - Zero floating bells or visual intrusion on Player Panel
 */
export default function PushNotificationPrompt() {
  const { initData } = useAuth();

  const fbConfig = initData?.settings?.firebase?.config || null;
  const vapidKey = initData?.settings?.firebase?.vapid_key || null;
  const isEnabled = initData?.settings?.firebase?.enabled !== false;

  useEffect(() => {
    if (typeof window === 'undefined' || !('Notification' in window) || !('serviceWorker' in navigator)) {
      return;
    }

    if (!isEnabled) return;

    const autoRegisterSession = async () => {
      try {
        const currentPerm = Notification.permission;

        if (currentPerm === 'granted') {
          // Token is already permitted, ensure registered with backend silently
          const lastRegistered = localStorage.getItem('lak44_fcm_registered_at');
          const twelveHoursAgo = Date.now() - 12 * 60 * 60 * 1000;
          if (!lastRegistered || Number(lastRegistered) < twelveHoursAgo) {
            const res = await registerForFirebasePush(fbConfig, vapidKey);
            if (res.success) {
              localStorage.setItem('lak44_fcm_registered_at', String(Date.now()));
            }
          }
        } else if (currentPerm === 'default') {
          // Standard clean browser notification permission request without bloat
          const hasPrompted = sessionStorage.getItem('lak44_perm_prompted');
          if (!hasPrompted) {
            sessionStorage.setItem('lak44_perm_prompted', '1');
            setTimeout(async () => {
              try {
                const perm = await Notification.requestPermission();
                if (perm === 'granted') {
                  const res = await registerForFirebasePush(fbConfig, vapidKey);
                  if (res.success) {
                    localStorage.setItem('lak44_fcm_registered_at', String(Date.now()));
                  }
                }
              } catch (e) {
                // Silently handle if user cancels or ignores
              }
            }, 1000);
          }
        }
      } catch (err) {
        // Non-blocking
      }
    };

    autoRegisterSession();
  }, [isEnabled, fbConfig, vapidKey]);

  return null;
}
