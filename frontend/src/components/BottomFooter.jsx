import React from 'react';
import { NavLink, useLocation } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';

export default function BottomFooter() {
  const { isAuthenticated, openLoginModal } = useAuth();
  const { t } = useLang();
  const location = useLocation();

  return (
    <div className="bottom-footer">
      <NavLink
        to="/"
        className={({ isActive }) => `footer-item ${isActive && location.pathname === '/' ? 'active' : ''}`}
      >
        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
          <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z" />
        </svg>
        <span>{t('হোম', 'Home')}</span>
      </NavLink>

      <NavLink
        to="/promotions"
        className={({ isActive }) => `footer-item ${isActive ? 'active' : ''}`}
      >
        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
          <path d="M20 6h-3.17c.42-.56.67-1.25.67-2 0-1.66-1.34-3-3-3-1.42 0-2.6 1.01-2.92 2.37L11.5 3.5 10.92 1.37C10.6 1.01 9.42 0 8 0 6.34 0 5 1.34 5 3c0 .75.25 1.44.67 2H2.01v4h1.01v11c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V9h1V6zM14.5 3c.83 0 1.5.67 1.5 1.5S15.33 6 14.5 6s-1.5-.67-1.5-1.5S13.67 3 14.5 3zM8 3c.83 0 1.5.67 1.5 1.5S8.83 6 8 6s-1.5-.67-1.5-1.5S7.17 3 8 3zm11 17H5V9h14v11z" />
        </svg>
        <span>{t('প্রমোশন', 'Promotions')}</span>
      </NavLink>

      {isAuthenticated ? (
        <>
          <NavLink
            to="/deposit"
            className={({ isActive }) => `footer-item ${isActive ? 'active' : ''}`}
          >
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
              <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z" />
            </svg>
            <span>{t('আমানত', 'Deposit')}</span>
          </NavLink>

          <NavLink
            to="/withdraw"
            className={({ isActive }) => `footer-item ${isActive ? 'active' : ''}`}
          >
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 14h-2v-1c-1.66 0-3-1.34-3-3h2c0 .55.45 1 1 1h2c.55 0 1-.45 1-1s-.45-1-1-1h-2c-1.66 0-3-1.34-3-3s1.34-3 3-3v-1h2v1c1.66 0 3 1.34 3 3h-2c0-.55-.45-1-1-1h-2c-.55 0-1 .45-1 1s.45 1 1 1h2c1.66 0 3 1.34 3 3s-1.34 3-3 3v1z" />
            </svg>
            <span>{t('উইথড্র', 'Withdraw')}</span>
          </NavLink>

          <NavLink
            to="/profile"
            className={({ isActive }) => `footer-item ${isActive ? 'active' : ''}`}
          >
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" />
            </svg>
            <span>{t('প্রোফাইল', 'Profile')}</span>
          </NavLink>
        </>
      ) : (
        <>
          <button
            type="button"
            onClick={openLoginModal}
            className="footer-item footer-item-login"
          >
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
              <path d="M11 7L9.6 8.4l2.6 2.6H2v2h10.2l-2.6 2.6L11 17l5-5-5-5zm9 12H11v2h9c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-9v2h9v14z" />
            </svg>
            <span>{t('লগইন', 'Login')}</span>
          </button>

          <NavLink
            to="/register"
            className={({ isActive }) => `footer-item footer-item-register ${isActive ? 'active' : ''}`}
          >
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
              <path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" />
            </svg>
            <span>{t('রেজিস্ট্রেশন', 'Register')}</span>
          </NavLink>

          <a href="/referral" className="footer-item">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
              <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" />
            </svg>
            <span>{t('রেফার', 'Referral')}</span>
          </a>
        </>
      )}
    </div>
  );
}
