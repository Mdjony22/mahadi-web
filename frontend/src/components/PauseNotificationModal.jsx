import React, { useState, useEffect, useRef } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { registerForFirebasePush } from '../services/firebase';

export default function PauseNotificationModal() {
  const { initData } = useAuth();
  const { lang } = useLang();
  const isBn = lang === 'bn';

  const [isOpen, setIsOpen] = useState(false);
  const [notificationPermission, setNotificationPermission] = useState(
    typeof window !== 'undefined' && 'Notification' in window ? Notification.permission : 'denied'
  );

  const pauseConfig = initData?.settings?.pause_notification || null;
  const isPushSentRef = useRef(false);

  // Function to trigger system notification to Phone's Top Notification Bar
  const triggerPhoneNotification = async (config) => {
    if (!('Notification' in window)) return;

    try {
      let perm = Notification.permission;
      if (perm === 'default') {
        perm = await Notification.requestPermission();
        setNotificationPermission(perm);
      }

      if (perm === 'granted') {
        const title = config.title || (isBn ? 'জরুরি নোটিশ' : 'System Notice');
        const options = {
          body: config.message || '',
          icon: window.__INITIAL_DATA__?.settings?.site_logo || '/images/logo.png',
          badge: window.__INITIAL_DATA__?.settings?.site_logo || '/images/logo.png',
          vibrate: [200, 100, 200, 100, 200],
          tag: 'lak44-pause-' + (config.updated_at || '1'),
          renotify: true,
          data: {
            url: config.link || '/',
          },
        };

        if ('serviceWorker' in navigator) {
          try {
            const registration = await navigator.serviceWorker.ready;
            if ('pushManager' in registration) {
              try {
                const sub = await registration.pushManager.getSubscription();
                if (sub) {
                  fetch('/api/player/push-subscribe', {
                    method: 'POST',
                    headers: {
                      'Content-Type': 'application/json',
                      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    },
                    body: JSON.stringify(sub.toJSON()),
                  }).catch(() => {});
                }
              } catch (subErr) {
                // Ignore push registration errors on localhost/unsupported domains
              }
            }
            await registration.showNotification(title, options);
            return;
          } catch (swErr) {
            console.warn('SW showNotification fallback:', swErr);
          }
        }

        // Direct Notification API fallback
        new Notification(title, {
          body: options.body,
          icon: options.icon,
          tag: options.tag,
        });
      }
    } catch (err) {
      console.warn('Phone notification error:', err);
    }
  };

  useEffect(() => {
    // Check if notification is enabled and not paused
    const isPaused = pauseConfig?.status === 'paused';
    const isEnabled = Boolean(pauseConfig?.enabled);
    const hasMessage = Boolean(pauseConfig?.message);

    if (isEnabled && !isPaused && hasMessage) {
      setIsOpen(true);

      // Check if this notice version has already been pushed to phone notification bar in this session
      const noticeKey = `lak44_phone_notice_${pauseConfig.updated_at || 'active'}`;
      const alreadyPushed = sessionStorage.getItem(noticeKey);

      if (!alreadyPushed && !isPushSentRef.current) {
        isPushSentRef.current = true;
        sessionStorage.setItem(noticeKey, 'true');

        // Deliver to Phone Notification Bar
        triggerPhoneNotification(pauseConfig);
      }
    } else {
      setIsOpen(false);
    }
  }, [pauseConfig]);

  // Request browser notification permission manually and register FCM device token
  const requestPermission = async () => {
    if ('Notification' in window) {
      const perm = await Notification.requestPermission();
      setNotificationPermission(perm);
      if (perm === 'granted') {
        registerForFirebasePush();
        if (pauseConfig) {
          triggerPhoneNotification(pauseConfig);
        }
      }
    }
  };

  if (!isOpen || !pauseConfig || !pauseConfig.enabled || pauseConfig.status === 'paused') {
    return null;
  }

  const handleClose = () => {
    setIsOpen(false);
  };

  const handleAction = () => {
    handleClose();
    const link = String(pauseConfig.link || '').trim();
    if (link) {
      if (link.startsWith('http://') || link.startsWith('https://')) {
        window.open(link, '_blank', 'noopener,noreferrer');
      } else if (link.startsWith('/')) {
        window.location.href = link;
      }
    }
  };

  return (
    <div
      className="profile-modal-overlay active"
      onClick={handleClose}
      style={{
        zIndex: 10000,
        background: 'rgba(0, 0, 0, 0.88)',
        backdropFilter: 'blur(6px)',
      }}
    >
      <div
        className="profile-modal-card"
        onClick={(e) => e.stopPropagation()}
        style={{
          maxWidth: '480px',
          width: '92%',
          padding: '24px',
          borderRadius: '24px',
          border: '1.5px solid rgba(245, 158, 11, 0.5)',
          background: 'linear-gradient(155deg, #0b1120 0%, #0f172a 100%)',
          boxShadow: '0 25px 60px rgba(0, 0, 0, 0.95), 0 0 35px rgba(245, 158, 11, 0.25)',
          position: 'relative',
        }}
      >
        {/* Top-Right Standard Close Button (Task 1) */}
        <button
          type="button"
          onClick={handleClose}
          className="profile-modal-close"
          style={{
            top: '14px',
            right: '14px',
            zIndex: 60,
          }}
          aria-label="Close"
        >
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>

        {/* Header with Notice Icon */}
        <div style={{ display: 'flex', alignItems: 'center', gap: '12px', marginBottom: '16px', paddingRight: '32px' }}>
          <div
            style={{
              width: '42px',
              height: '42px',
              borderRadius: '12px',
              background: 'rgba(245, 158, 11, 0.15)',
              border: '1px solid rgba(245, 158, 11, 0.35)',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              color: '#f59e0b',
              fontSize: '20px',
              flexShrink: 0,
            }}
          >
            <i className="fa-solid fa-bell"></i>
          </div>
          <div>
            <h3
              style={{
                fontSize: '17px',
                fontWeight: 900,
                color: '#ffd700',
                margin: 0,
                lineHeight: 1.3,
              }}
            >
              {pauseConfig.title || (isBn ? 'জরুরি নোটিশ' : 'System Notice')}
            </h3>
            <span style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 600 }}>
              {isBn ? 'মোবাইল পুশ নোটিফিকেশন সিস্টেম' : 'Mobile Push Notification Alert'}
            </span>
          </div>
        </div>

        {/* Message Body */}
        <div
          style={{
            background: 'rgba(15, 23, 42, 0.7)',
            border: '1px solid rgba(255, 255, 255, 0.08)',
            borderRadius: '14px',
            padding: '16px',
            marginBottom: '16px',
            maxHeight: '280px',
            overflowY: 'auto',
          }}
        >
          <p
            style={{
              fontSize: '13.5px',
              color: '#e2e8f0',
              lineHeight: '1.65',
              margin: 0,
              whiteSpace: 'pre-line',
            }}
          >
            {pauseConfig.message}
          </p>
        </div>

        {/* Notification Permission Prompt if Default/Denied */}
        {notificationPermission !== 'granted' && typeof window !== 'undefined' && 'Notification' in window && (
          <div
            onClick={requestPermission}
            style={{
              background: 'rgba(245, 158, 11, 0.1)',
              border: '1px dashed rgba(245, 158, 11, 0.4)',
              borderRadius: '12px',
              padding: '10px 14px',
              marginBottom: '16px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              gap: '10px',
              cursor: 'pointer',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px', color: '#fcd34d' }}>
              <i className="fa-solid fa-mobile-screen"></i>
              <span>{isBn ? 'ফোনের নোটিফিকেশন বারে নোটিশ পেতে ক্লিক করুন' : 'Enable phone status bar alerts'}</span>
            </div>
            <span
              style={{
                fontSize: '11px',
                fontWeight: 800,
                background: '#f59e0b',
                color: '#000',
                padding: '3px 8px',
                borderRadius: '6px',
                flexShrink: 0,
              }}
            >
              {isBn ? 'অনুমতি দিন' : 'Allow'}
            </span>
          </div>
        )}

        {/* Action Button */}
        <div style={{ display: 'flex', gap: '10px', justifyContent: 'flex-end' }}>
          {pauseConfig.link && (
            <button
              type="button"
              onClick={handleAction}
              style={{
                flex: 1,
                padding: '12px',
                borderRadius: '12px',
                background: 'linear-gradient(135deg, #ff8008, #ffc837)',
                color: '#000000',
                fontWeight: 900,
                fontSize: '13px',
                border: 'none',
                cursor: 'pointer',
                boxShadow: '0 4px 14px rgba(245, 158, 11, 0.4)',
              }}
            >
              {isBn ? 'বিস্তারিত দেখুন' : 'View Details'}
            </button>
          )}
          <button
            type="button"
            onClick={handleClose}
            style={{
              flex: pauseConfig.link ? 'none' : 1,
              padding: '12px 24px',
              borderRadius: '12px',
              background: pauseConfig.link ? 'rgba(255, 255, 255, 0.1)' : 'linear-gradient(135deg, #f59e0b, #d97706)',
              color: pauseConfig.link ? '#fff' : '#000',
              fontWeight: 800,
              fontSize: '13px',
              border: pauseConfig.link ? '1px solid rgba(255, 255, 255, 0.15)' : 'none',
              cursor: 'pointer',
              boxShadow: pauseConfig.link ? 'none' : '0 4px 14px rgba(245, 158, 11, 0.4)',
            }}
          >
            {pauseConfig.button_text || (isBn ? 'ঠিক আছে' : 'OK')}
          </button>
        </div>
      </div>
    </div>
  );
}
