import React, { useState } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';

export default function TopBanner() {
  const { initData } = useAuth();
  const { t } = useLang();
  const [closed, setClosed] = useState(() => {
    return sessionStorage.getItem('lak44_top_banner_closed') === 'true';
  });

  // Check if running in App Interior / Standalone / WebView mode
  const isAppInterior = (() => {
    if (typeof window === 'undefined') return false;
    if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) return true;
    if (window.navigator && window.navigator.standalone === true) return true;
    if (/wv|MobileApp|lak44App|ReactNativeWebView/i.test(navigator.userAgent)) return true;
    if (document.referrer && document.referrer.includes('android-app://')) return true;
    if (new URLSearchParams(window.location.search).get('app') === '1' || sessionStorage.getItem('lak44_is_app') === 'true') return true;
    return false;
  })();

  if (isAppInterior || closed) return null;

  const handleClose = () => {
    setClosed(true);
    sessionStorage.setItem('lak44_top_banner_closed', 'true');
    api.closeBanner().catch(() => {});
  };

  const downloadUrl = initData?.settings?.app_download_url || '#';

  return (
    <div className="top-banner" id="top-download-banner">
      <div className="top-banner-left">
        <button type="button" className="close-btn" onClick={handleClose} aria-label="Close banner">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
        <div className="banner-app-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="#e60073">
            <path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z" />
          </svg>
        </div>
        <span>{t('এখনই আমাদের অ্যাপ ডাউনলোড করুন!', 'Download our APP Version now!')}</span>
      </div>
      <a
        href={downloadUrl}
        target="_blank"
        rel="noopener noreferrer"
        className="download-btn-top"
      >
        INSTALL APP
      </a>
    </div>
  );
}
