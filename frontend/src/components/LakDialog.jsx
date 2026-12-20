import React, { useEffect, useState } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { useNavigate } from 'react-router-dom';

export default function LakDialog() {
  const { dialog, closeDialog, openLoginModal } = useAuth();
  const { t } = useLang();
  const navigate = useNavigate();

  const isLoginAction = dialog?.action === 'login';
  const isDepositAction = dialog?.action === 'deposit';
  const hasCustomConfirm = typeof dialog?.onConfirm === 'function';
  const hasExplicitButtons = Boolean(dialog?.showButtons || dialog?.requireAction);

  const isGameLaunch = Boolean(
    dialog?.isGameLaunch ||
    dialog?.type === 'game_launch' ||
    (typeof dialog?.message === 'string' && (dialog?.message.includes('চালু হচ্ছে') || dialog?.message.includes('Launching'))) ||
    (typeof dialog?.title === 'string' && (dialog?.title.includes('চালু হচ্ছে') || dialog?.title.includes('Launching')))
  );

  const [cyberNoticeIdx, setCyberNoticeIdx] = useState(0);
  const [cyberProgress, setCyberProgress] = useState(28);

  const cyberNotices = [
    { text: t('সুরক্ষিত গেমিং সার্ভারের সাথে সংযোগ স্থাপন হচ্ছে...', 'Connecting to secure gaming server...'), icon: 'fa-bolt', color: '#fbbf24', progress: 32 },
    { text: t('প্লেয়ার সেশন ও ব্যালেন্স যাচাই করা হচ্ছে...', 'Verifying player session & wallet balance...'), icon: 'fa-shield-halved', color: '#38bdf8', progress: 62 },
    { text: t('হাই-ডেফিনিশন গ্রাফিক্স ও সাউন্ড সিন্ক্রোনাইজ হচ্ছে...', 'Synchronizing HD textures & audio...'), icon: 'fa-cubes', color: '#a855f7', progress: 85 },
    { text: t('গেম প্রস্তুত! শুভকামনা ও শুভ গেমিং...', 'Game ready! Best of luck...'), icon: 'fa-circle-check', color: '#10b981', progress: 98 }
  ];

  useEffect(() => {
    if (!isGameLaunch) return;

    setCyberNoticeIdx(0);
    setCyberProgress(28);

    const interval = setInterval(() => {
      setCyberNoticeIdx((prev) => {
        const next = (prev + 1) % cyberNotices.length;
        setCyberProgress(cyberNotices[next].progress);
        return next;
      });
    }, 650);

    return () => clearInterval(interval);
  }, [isGameLaunch]);

  // Buttons are only shown if explicit interaction / confirmation is required
  const showActionButtons = isLoginAction || isDepositAction || hasCustomConfirm || hasExplicitButtons;

  // Escape key listener to close dialog
  useEffect(() => {
    const handleKeyDown = (e) => {
      if (e.key === 'Escape' && dialog) {
        closeDialog();
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [dialog, closeDialog]);

  // Auto-close timer for general success, error, warning, and notification popups
  useEffect(() => {
    if (!dialog || showActionButtons) return;

    // Default duration: 2200ms for success, 15000ms for game launch, 3000ms for others
    const defaultDuration = isGameLaunch ? 15000 : (dialog.type === 'success' ? 2200 : 3000);
    const duration = dialog.duration || defaultDuration;

    const timer = setTimeout(() => {
      closeDialog();
    }, duration);

    return () => clearTimeout(timer);
  }, [dialog, showActionButtons, isGameLaunch, closeDialog]);

  if (!dialog) return null;

  const {
    type = 'error',
    title,
    message = '',
    confirmText,
    cancelText = t('বন্ধ করুন', 'Close'),
    onConfirm,
    onCancel,
    showCancel = true,
  } = dialog;

  // If this is a Game Launching dialog, render the Cyber Gaming UI
  if (isGameLaunch) {
    const rawGameName =
      dialog.gameName ||
      (dialog.title && dialog.title !== 'বিজ্ঞপ্তি' && dialog.title !== 'Notice' ? dialog.title : null) ||
      (typeof dialog.message === 'string' && dialog.message.includes('চালু হচ্ছে')
        ? dialog.message.replace('চালু হচ্ছে...', '').trim()
        : null);

    const displayGameName = rawGameName && rawGameName.length > 0 ? rawGameName : t('গেম চালু হচ্ছে...', 'Launching Game...');
    const activeNotice = cyberNotices[cyberNoticeIdx % cyberNotices.length];

    return (
      <div
        style={{
          position: 'fixed',
          inset: 0,
          background: 'rgba(3, 7, 18, 0.88)',
          backdropFilter: 'blur(8px)',
          WebkitBackdropFilter: 'blur(8px)',
          zIndex: 999999,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          padding: '20px',
          animation: 'fadeIn 0.25s ease-out',
          cursor: 'pointer',
        }}
        onClick={closeDialog}
        title={t('পপ-আপ বন্ধ করতে ক্লিক করুন', 'Click to close popup')}
      >
        <div
          className="cyber-loader-card"
          onClick={(e) => e.stopPropagation()}
          style={{ cursor: 'default' }}
        >
          <div className="cyber-card-ambient"></div>

          {/* Concentric Orbital Reactor Spinner */}
          <div className="cyber-reactor-wrapper">
            <div className="cyber-ring-outer"></div>
            <div className="cyber-ring-middle"></div>
            <div className="cyber-ring-inner"></div>
            <div className="cyber-reactor-core">
              <i className="fa-solid fa-gamepad"></i>
            </div>
          </div>

          {/* Cloud Server Chip Badge */}
          <div className="cyber-loader-chip">
            <span className="cyber-pulse-dot"></span>
            <span>{`${(window.__INITIAL_DATA__?.settings?.site_name || 'SYSTEM').toUpperCase()} CLOUD ENGINE`}</span>
          </div>

          {/* Dynamic Game Title */}
          <h3 className="cyber-game-title">
            {displayGameName}
          </h3>

          {/* Dynamic Cycling Notice Box */}
          <div className="cyber-status-box">
            <p className="cyber-status-text" key={activeNotice.text}>
              <i className={`fa-solid ${activeNotice.icon}`} style={{ color: activeNotice.color }}></i>
              <span>{activeNotice.text}</span>
            </p>
          </div>

          {/* Animated Neon Progress Bar */}
          <div className="cyber-progress-wrapper">
            <div
              className="cyber-progress-bar"
              style={{ width: `${cyberProgress}%`, transition: 'width 0.35s ease-out' }}
            ></div>
          </div>

          {/* Security & RNG Badges */}
          <div className="cyber-security-badges">
            <span><i className="fa-solid fa-shield-halved"></i> 256-Bit SSL</span>
            <span><i className="fa-solid fa-circle-check"></i> {t('ভেরিফাইড RNG', 'Verified RNG')}</span>
          </div>
        </div>
      </div>
    );
  }

  // Colors & Icons based on type
  let iconHtml = null;
  let titleColor = '#ef4444';
  let defaultTitle = t('সংযোগ ব্যর্থ হয়েছে', 'Connection Failed');

  switch (type) {
    case 'success':
      iconHtml = (
        <div style={{ fontSize: '46px', marginBottom: '14px', color: '#10b981' }}>
          <i className="fa-solid fa-circle-check"></i>
        </div>
      );
      titleColor = '#10b981';
      defaultTitle = t('সফল হয়েছে!', 'Success!');
      break;

    case 'warning':
      iconHtml = (
        <div style={{ fontSize: '46px', marginBottom: '14px', color: '#f59e0b' }}>
          <i className="fa-solid fa-triangle-exclamation"></i>
        </div>
      );
      titleColor = '#f59e0b';
      defaultTitle = t('সতর্কতা!', 'Warning!');
      break;

    case 'info':
      iconHtml = (
        <div style={{ fontSize: '46px', marginBottom: '14px', color: '#3b82f6' }}>
          <i className="fa-solid fa-circle-info"></i>
        </div>
      );
      titleColor = '#ffd700';
      defaultTitle = t('বিজ্ঞপ্তি', 'Notice');
      break;

    case 'error':
    default:
      iconHtml = (
        <div style={{ fontSize: '46px', marginBottom: '14px', color: '#ef4444' }}>
          <i className="fa-solid fa-triangle-exclamation"></i>
        </div>
      );
      titleColor = '#ef4444';
      defaultTitle = t('সংযোগ ব্যর্থ হয়েছে', 'Connection Failed');
      break;
  }

  const handleClose = () => {
    if (onCancel) onCancel();
    closeDialog();
  };

  const handleConfirm = () => {
    if (onConfirm) {
      onConfirm();
    } else if (isLoginAction) {
      closeDialog();
      openLoginModal();
      return;
    } else if (isDepositAction) {
      closeDialog();
      navigate('/deposit');
      return;
    }
    closeDialog();
  };

  const resolvedConfirmText =
    confirmText ||
    (isLoginAction
      ? t('লগইন করুন', 'Login')
      : isDepositAction
      ? t('ডিপোজিট করুন', 'Deposit')
      : t('ঠিক আছে', 'OK'));

  return (
    <div
      style={{
        position: 'fixed',
        inset: 0,
        background: 'rgba(0, 0, 0, 0.85)',
        backdropFilter: 'blur(6px)',
        WebkitBackdropFilter: 'blur(6px)',
        zIndex: 999999,
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        padding: '20px',
        animation: 'fadeIn 0.2s ease-out',
        cursor: showActionButtons ? 'default' : 'pointer',
      }}
      onClick={handleClose}
    >
      <div
        style={{
          background: 'var(--surface-card, #1f1f1f)',
          border: '2px solid var(--brand-primary, #ffd700)',
          color: 'var(--text-main, #fff)',
          borderRadius: '20px',
          width: '100%',
          maxWidth: '440px',
          padding: showActionButtons ? '30px' : '28px 24px',
          textAlign: 'center',
          boxShadow: 'var(--card-shadow, 0 12px 40px rgba(0,0,0,0.8))',
          position: 'relative',
          animation: 'scaleUp 0.25s cubic-bezier(0.16, 1, 0.3, 1)',
          cursor: 'default',
        }}
        onClick={(e) => {
          if (!showActionButtons) {
            handleClose();
          } else {
            e.stopPropagation();
          }
        }}
      >
        {/* Animated / Alert Icon */}
        {iconHtml}

        {/* Title */}
        <h3
          style={{
            color: titleColor,
            fontSize: '16px',
            fontWeight: '800',
            marginBottom: '8px',
            lineHeight: 1.3,
          }}
        >
          {title || defaultTitle}
        </h3>

        {/* Message */}
        <p
          style={{
            color: 'var(--text-muted, #cbd5e1)',
            fontSize: '12.5px',
            marginBottom: showActionButtons ? '20px' : '4px',
            lineHeight: '1.5',
            wordBreak: 'break-word',
          }}
        >
          {message}
        </p>

        {/* Action Buttons (Only shown when explicit action/confirmation is required) */}
        {showActionButtons && (
          <div
            style={{
              display: 'flex',
              gap: '10px',
              justifyContent: 'center',
              flexWrap: 'wrap',
              marginTop: '16px',
            }}
          >
            {/* Close Button */}
            {(showCancel || isLoginAction || isDepositAction) && (
              <button
                type="button"
                onClick={handleClose}
                style={{
                  padding: '10px 20px',
                  background: 'var(--surface-subcard, #334155)',
                  color: 'var(--text-main, #fff)',
                  border: '1px solid var(--border-subtle, #475569)',
                  borderRadius: '10px',
                  fontSize: '12px',
                  fontWeight: 'bold',
                  cursor: 'pointer',
                }}
              >
                {cancelText}
              </button>
            )}

            {/* Confirm / Action Button */}
            <button
              type="button"
              onClick={handleConfirm}
              style={{
                padding: '10px 20px',
                background: 'linear-gradient(135deg, var(--brand-secondary, #ff8008), var(--brand-primary, #ffc837))',
                color: '#000',
                border: 'none',
                borderRadius: '10px',
                fontSize: '12px',
                fontWeight: 'bold',
                cursor: 'pointer',
              }}
            >
              {resolvedConfirmText}
            </button>
          </div>
        )}
      </div>
    </div>
  );
}
