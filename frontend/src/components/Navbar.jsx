import React from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';

export default function Navbar({ onToggleSidebar }) {
  const { user, isAuthenticated, openLoginModal, initData } = useAuth();
  const { t } = useLang();
  const navigate = useNavigate();

  const siteLogo = initData?.settings?.site_logo || '/images/logo.png';
  const siteName = initData?.settings?.site_name || 'Platform';

  const balance = user ? (user.balance ?? 0.00) : 0.00;
  const formattedBalance = `৳ ${Number(balance).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

  return (
    <div className="navbar">
      <button type="button" className="menu-icon" onClick={onToggleSidebar} aria-label="Toggle Menu">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
          <path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z" />
        </svg>
      </button>

      <Link to="/" className="logo">
        <img
          src={siteLogo}
          alt={siteName}
          width="130"
          height="34"
          onError={(e) => {
            e.target.onerror = null;
            e.target.src = '/images/logo.png';
          }}
        />
      </Link>

      <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
        {isAuthenticated ? (
          <div
            onClick={() => navigate('/deposit')}
            className="balance-box-3d"
            id="user-balance-section"
            title="Deposit funds"
          >
            <span className="balance-amount">{formattedBalance}</span>
            <div className="deposit-add-btn" title="Deposit" aria-label="Deposit">
              <svg width="10" height="10" viewBox="0 0 10 10" fill="none" stroke="#000000" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={{ display: 'block', margin: 'auto' }}>
                <line x1="5" y1="2" x2="5" y2="8"></line>
                <line x1="2" y1="5" x2="8" y2="5"></line>
              </svg>
            </div>
          </div>
        ) : (
          <button
            type="button"
            onClick={openLoginModal}
            className="balance-box-3d"
            style={{
              background: 'linear-gradient(135deg, #ff8008, #ffc837)',
              color: '#000',
              borderColor: '#ffd700',
              cursor: 'pointer'
            }}
          >
            <span className="balance-amount" style={{ color: '#000' }}>
              {t('লগইন / রেজিস্টার', 'LOGIN / REGISTER')}
            </span>
          </button>
        )}
      </div>
    </div>
  );
}
