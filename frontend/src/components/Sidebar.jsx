import React from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useTheme } from '../context/ThemeContext';
import { useLang } from '../context/LangContext';

export default function Sidebar({ isOpen, onClose }) {
  const { user, isAuthenticated, initData } = useAuth();
  const { themeMode, setThemeMode } = useTheme();
  const { lang, setLang, t } = useLang();
  const navigate = useNavigate();

  const sidebarBanners = initData?.sidebar_banners || [];

  const handleNav = (path) => {
    onClose();
    navigate(path);
  };

  const handleSelectCategory = (catKey) => {
    onClose();
    window.dispatchEvent(new CustomEvent('app_select_category', { detail: catKey }));
    navigate(`/?category=${encodeURIComponent(catKey)}`);
  };

  const fallbackCategories = [
    { key: 'hot', name_bn: 'হট গেম', name_en: 'Hot', icon: '<i class="fa-solid fa-fire text-rose-500"></i>' },
    { key: 'sports', name_bn: 'স্পোর্টস', name_en: 'Sports', icon: '<i class="fa-solid fa-futbol text-emerald-400"></i>' },
    { key: 'casino', name_bn: 'ক্যাসিনো', name_en: 'Casino', icon: '<i class="fa-solid fa-dice text-purple-400"></i>' },
    { key: 'slots', name_bn: 'স্লট', name_en: 'Slots', icon: '<i class="fa-solid fa-gem text-amber-400"></i>' },
    { key: 'crash', name_bn: 'ক্র্যাশ', name_en: 'Crash', icon: '<i class="fa-solid fa-rocket text-cyan-400"></i>' },
    { key: 'table', name_bn: 'টেবিল গেম', name_en: 'Table', icon: '<i class="fa-solid fa-trophy text-yellow-400"></i>' },
  ];
  const categories = (initData?.categories && initData.categories.length > 0)
    ? initData.categories
    : fallbackCategories;

  return (
    <>
      <div
        className={`sidebar-overlay ${isOpen ? 'active' : ''}`}
        id="sidebarOverlay"
        onClick={onClose}
      />
      <div className={`sidebar ${isOpen ? 'active' : ''}`} id="sidebarMenu">
        <div className="sidebar-header">
          <span>{initData?.settings?.site_name || 'Platform'} Menu</span>
          <button type="button" className="sidebar-close" onClick={onClose} aria-label="Close Sidebar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>

        <div className="sidebar-menu-list">
          {/* Referral Portal link */}
          <a
            href="/referral"
            className="sidebar-item-affiliate"
          >
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
              <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" />
            </svg>
            <span>{t('রেফার', 'Referral')}</span>
          </a>

          {/* Role-specific portal links or Register */}
          {isAuthenticated ? (
            <>
              {user.user_type === 'agent' && (
                <a
                  href="/agent/dashboard"
                  className="sidebar-item-affiliate"
                  style={{
                    background: 'linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%)',
                    color: '#fff',
                    borderColor: '#60a5fa',
                  }}
                >
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z" />
                  </svg>
                  <span>{t('এজেন্ট পোর্টালে যান', 'Agent Portal')}</span>
                </a>
              )}
            </>
          ) : (
            <div
              onClick={() => handleNav('/register')}
              className="sidebar-item-affiliate"
              style={{
                background: 'linear-gradient(135deg, #10b981 0%, #047857 100%)',
                color: '#fff',
                borderColor: '#34d399',
              }}
            >
              <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
                <path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" />
              </svg>
              <span>{t('নতুন একাউন্ট খুলুন', 'Register Account')}</span>
            </div>
          )}

          {/* Sidebar Promotional Banners */}
          <div className="sidebar-admin-images">
            {sidebarBanners.length > 0 ? (
              sidebarBanners.map((banner, idx) => (
                <a
                  key={banner.id || idx}
                  href={banner.target_url || '#'}
                  className="sidebar-banner-slot"
                  title={banner.title}
                >
                  <img src={banner.image_url} alt={banner.title} />
                </a>
              ))
            ) : (
              <>
                <div className="sidebar-banner-slot">
                  <div style={{ color: '#ffd700', fontSize: '13px', fontWeight: 'bold' }}>PROMO BANNER 1</div>
                </div>
                <div className="sidebar-banner-slot">
                  <div style={{ color: '#00ffcc', fontSize: '13px', fontWeight: 'bold' }}>PROMO BANNER 2</div>
                </div>
                <div className="sidebar-banner-slot">
                  <div style={{ color: '#ff007f', fontSize: '13px', fontWeight: 'bold' }}>PROMO BANNER 3</div>
                </div>
              </>
            )}
          </div>

          {/* Game Categories Section */}
          <div className="sidebar-categories-section">
            <div className="sidebar-categories-header">
              <div className="sidebar-categories-title">
                <i className="fa-solid fa-shapes text-amber-400" />
                <span>{t('গেম ক্যাটাগরি', 'Game Categories')}</span>
              </div>
              <span className="sidebar-categories-badge">{categories.length}</span>
            </div>

            <div className="sidebar-categories-grid">
              {categories.map((cat) => (
                <div
                  key={cat.key}
                  className="sidebar-cat-card"
                  onClick={() => handleSelectCategory(cat.key)}
                  role="button"
                  tabIndex={0}
                  title={t(cat.name_bn, cat.name_en)}
                >
                  <div
                    className="sidebar-cat-icon"
                    dangerouslySetInnerHTML={{
                      __html: cat.icon || '<i class="fa-solid fa-gamepad text-amber-400"></i>',
                    }}
                  />
                  <div className="sidebar-cat-name-box">
                    <span className="sidebar-cat-name">{t(cat.name_bn, cat.name_en)}</span>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* Theme Mode Switcher */}
        <div className="theme-switch-box">
          <div
            style={{
              fontSize: '11px',
              color: '#94a3b8',
              textAlign: 'center',
              marginBottom: '6px',
              fontWeight: 'bold',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              gap: '4px',
            }}
          >
            <i className="fa-solid fa-wand-magic-sparkles" style={{ color: '#fbbf24' }}></i>
            <span>{t('থিম মোড', 'Theme Mode')}</span>
          </div>
          <div style={{ display: 'flex', gap: '4px' }}>
            <button
              type="button"
              onClick={() => setThemeMode('default')}
              className={`theme-mode-btn ${themeMode === 'default' ? 'active' : ''}`}
            >
              <i className="fa-solid fa-palette" style={{ fontSize: '9px' }}></i>
              <span>{t('ডিফল্ট', 'Default')}</span>
            </button>
            <button
              type="button"
              onClick={() => setThemeMode('dark')}
              className={`theme-mode-btn ${themeMode === 'dark' ? 'active' : ''}`}
            >
              <i className="fa-solid fa-moon" style={{ fontSize: '9px' }}></i>
              <span>{t('ডার্ক', 'Dark')}</span>
            </button>
            <button
              type="button"
              onClick={() => setThemeMode('light')}
              className={`theme-mode-btn ${themeMode === 'light' ? 'active' : ''}`}
            >
              <i className="fa-solid fa-sun" style={{ fontSize: '9px' }}></i>
              <span>{t('লাইট', 'Light')}</span>
            </button>
          </div>
        </div>

        {/* Language Switcher */}
        <div className="lang-switch-box">
          <div className="lang-switch-title">
            {t('ভাষা পরিবর্তন', 'Change Language')}
          </div>
          <div className="lang-btn-group">
            <button
              type="button"
              onClick={() => setLang('bn')}
              className={`lang-btn ${lang === 'bn' ? 'active' : ''}`}
            >
              বাংলা
            </button>
            <button
              type="button"
              onClick={() => setLang('en')}
              className={`lang-btn ${lang === 'en' ? 'active' : ''}`}
            >
              English
            </button>
          </div>
        </div>
      </div>
    </>
  );
}
