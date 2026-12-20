import React, { useState, useEffect, useRef } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { useNavigate } from 'react-router-dom';

export default function GameLauncherModal() {
  const { gameViewport, closeGame, refreshBalance, openLoginModal } = useAuth();
  const { t } = useLang();
  const navigate = useNavigate();

  const [isLoadingFrame, setIsLoadingFrame] = useState(true);
  const [isFadingOut, setIsFadingOut] = useState(false);
  const [loadStep, setLoadStep] = useState(0);
  const [progressPercent, setProgressPercent] = useState(28);
  const [isFullscreen, setIsFullscreen] = useState(false);
  const [slowLoadWarning, setSlowLoadWarning] = useState(false);
  const iframeRef = useRef(null);
  const frameLoadedRef = useRef(false);
  const reloadTimerRef = useRef(null);

  const notices = [
    { text: t('সুরক্ষিত গেমিং সার্ভারের সাথে সংযোগ স্থাপন হচ্ছে...', 'Connecting to secure gaming server...'), icon: 'fa-bolt', color: '#fbbf24', progress: 30 },
    { text: t('প্লেয়ার সেশন ও ব্যালেন্স যাচাই করা হচ্ছে...', 'Verifying player session & wallet balance...'), icon: 'fa-shield-halved', color: '#38bdf8', progress: 62 },
    { text: t('হাই-ডেফিনিশন গ্রাফিক্স ও সাউন্ড সিন্ক্রোনাইজ হচ্ছে...', 'Synchronizing HD textures & audio...'), icon: 'fa-cubes', color: '#a855f7', progress: 85 },
    { text: t('গেম প্রস্তুত! শুভকামনা ও শুভ গেমিং...', 'Game ready! Best of luck...'), icon: 'fa-circle-check', color: '#10b981', progress: 98 }
  ];

  const handleFinishLoading = () => {
    frameLoadedRef.current = true;
    setProgressPercent(100);
    setIsFadingOut(true);
    setTimeout(() => {
      setIsLoadingFrame(false);
      setIsFadingOut(false);
    }, 280);
  };

  useEffect(() => {
    if (gameViewport?.url) {
      frameLoadedRef.current = false;
      setIsLoadingFrame(true);
      setIsFadingOut(false);
      setSlowLoadWarning(false);
      setLoadStep(0);
      setProgressPercent(28);

      const noticeInterval = setInterval(() => {
        setLoadStep((prev) => {
          const next = Math.min(prev + 1, notices.length - 1);
          setProgressPercent(notices[next].progress);
          return next;
        });
      }, 800);

      // Soft hide after 4.5s if cross-origin iframe delays onLoad, and surface New Tab helper after 9s if still unconfirmed
      const softTimer = setTimeout(() => {
        if (!frameLoadedRef.current) {
          handleFinishLoading();
        }
      }, 4500);

      const slowTimer = setTimeout(() => {
        if (!frameLoadedRef.current) {
          setSlowLoadWarning(true);
        }
      }, 9000);

      return () => {
        clearInterval(noticeInterval);
        clearTimeout(softTimer);
        clearTimeout(slowTimer);
        if (reloadTimerRef.current) {
          clearTimeout(reloadTimerRef.current);
        }
      };
    }
  }, [gameViewport]);

  // Lock body scroll and handle Escape key while game is open
  useEffect(() => {
    if (gameViewport?.url) {
      const originalOverflow = document.body.style.overflow;
      document.body.style.overflow = 'hidden';

      const handleKeyDown = (e) => {
        if (e.key === 'Escape') {
          handleClose();
        }
      };
      window.addEventListener('keydown', handleKeyDown);

      return () => {
        document.body.style.overflow = originalOverflow;
        window.removeEventListener('keydown', handleKeyDown);
      };
    }
  }, [gameViewport]);

  // Balance polling while game is open
  useEffect(() => {
    if (!gameViewport) return;
    const interval = setInterval(() => {
      refreshBalance();
    }, 4000);
    return () => clearInterval(interval);
  }, [gameViewport, refreshBalance]);

  if (!gameViewport || !gameViewport.url) return null;

  const handleReload = () => {
    frameLoadedRef.current = false;
    setIsLoadingFrame(true);
    setIsFadingOut(false);
    setSlowLoadWarning(false);
    setLoadStep(0);
    setProgressPercent(28);
    if (iframeRef.current) {
      iframeRef.current.src = gameViewport.url;
    }
    if (reloadTimerRef.current) {
      clearTimeout(reloadTimerRef.current);
    }
    reloadTimerRef.current = setTimeout(() => {
      if (!frameLoadedRef.current) {
        handleFinishLoading();
      }
    }, 4500);
  };

  const handleOpenExternal = () => {
    window.open(gameViewport.url, '_blank', 'noopener,noreferrer');
  };

  const handleToggleFullscreen = () => {
    if (!document.fullscreenElement) {
      document.documentElement.requestFullscreen().then(() => setIsFullscreen(true)).catch(() => {});
    } else {
      document.exitFullscreen().then(() => setIsFullscreen(false)).catch(() => {});
    }
  };

  const handleClose = () => {
    if (document.fullscreenElement) {
      document.exitFullscreen().catch(() => {});
    }
    closeGame();
  };

  return (
    <div className="game-viewport-overlay active" role="dialog" aria-modal="true">
      {/* Top Control Bar */}
      <div className="game-viewport-bar">
        <div className="viewport-left">
          <button className="btn-viewport-back" onClick={handleClose} type="button">
            <i className="fa-solid fa-arrow-left"></i>
            <span>{t('লবি', 'Lobby')}</span>
          </button>
          <div className="viewport-game-title" id="viewportActiveGameTitle" title={gameViewport.title || 'Lak44 Game'}>
            {gameViewport.title || 'Lak44 Game'}
          </div>
        </div>

        <div className="viewport-right">
          <button className="viewport-action-icon" onClick={handleReload} title={t('রিলোড', 'Reload Game')} type="button">
            <i className="fa-solid fa-rotate-right"></i>
          </button>

          <button className="viewport-action-icon" onClick={handleOpenExternal} title={t('নতুন ট্যাবে খুলুন', 'Open in New Tab')} type="button">
            <i className="fa-solid fa-arrow-up-right-from-square"></i>
          </button>

          <button className="viewport-action-icon" onClick={handleToggleFullscreen} title={t('ফুলস্ক্রিন', 'Fullscreen')} type="button">
            <i className={`fa-solid ${isFullscreen ? 'fa-compress' : 'fa-expand'}`}></i>
          </button>

          <button
            className="viewport-action-icon btn-close-game"
            onClick={handleClose}
            title={t('বন্ধ করুন', 'Exit Game')}
            type="button"
          >
            <i className="fa-solid fa-xmark"></i>
          </button>
        </div>
      </div>

      {/* Game Iframe Container */}
      <div className="game-viewport-frame-container">
        {isLoadingFrame && (
          <div
            className={`viewport-loading-screen ${isFadingOut ? 'hidden' : ''}`}
            onClick={handleFinishLoading}
            title={t('লোডিং এড়িয়ে যেতে ক্লিক করুন', 'Click to dismiss loading screen')}
            style={{ cursor: 'pointer' }}
          >
            <div className="cyber-loader-card">
              <div className="cyber-card-ambient"></div>
              <div className="cyber-reactor-wrapper">
                <div className="cyber-ring-outer"></div>
                <div className="cyber-ring-middle"></div>
                <div className="cyber-ring-inner"></div>
                <div className="cyber-reactor-core">
                  <i className="fa-solid fa-gamepad"></i>
                </div>
              </div>
              <div className="cyber-loader-chip">
                <span className="cyber-pulse-dot"></span>
                <span>{t('হাই-স্পিড সার্ভার', 'HIGH SPEED SERVER')}</span>
              </div>
              <h3 className="cyber-game-title">
                {gameViewport.title || t('গেম চালু হচ্ছে...', 'Launching Game...')}
              </h3>
              <div className="cyber-status-box">
                <p className="cyber-status-text">
                  <i className={`fa-solid ${notices[loadStep]?.icon || 'fa-bolt'}`} style={{ color: notices[loadStep]?.color || '#fbbf24' }}></i>
                  <span>{notices[loadStep]?.text}</span>
                </p>
              </div>
              <div className="cyber-progress-wrapper">
                <div
                  className="cyber-progress-bar"
                  style={{ width: `${progressPercent}%`, transition: 'width 0.35s ease-out' }}
                ></div>
              </div>
              <div className="cyber-security-badges">
                <span><i className="fa-solid fa-shield-halved"></i> 256-Bit SSL</span>
                <span><i className="fa-solid fa-circle-check"></i> {t('ভেরিফাইড RNG', 'Verified RNG')}</span>
              </div>
            </div>
          </div>
        )}

        {slowLoadWarning && !isLoadingFrame && (
          <div
            style={{
              position: 'absolute',
              top: '10px',
              right: '12px',
              zIndex: 25,
              background: 'rgba(15, 23, 42, 0.94)',
              border: '1px solid rgba(251, 191, 36, 0.45)',
              borderRadius: '10px',
              padding: '8px 12px',
              display: 'flex',
              alignItems: 'center',
              gap: '8px',
              fontSize: '12px',
              color: '#f8fafc',
              boxShadow: '0 8px 24px rgba(0, 0, 0, 0.45)',
            }}
          >
            <span>{t('গেম লোড হতে দেরি হলে নতুন ট্যাবে খুলুন:', 'Game not showing?')}</span>
            <button
              type="button"
              onClick={handleOpenExternal}
              style={{
                background: 'linear-gradient(135deg, #fbbf24, #f59e0b)',
                color: '#0f172a',
                border: 'none',
                borderRadius: '6px',
                padding: '4px 10px',
                fontWeight: 800,
                fontSize: '11px',
                cursor: 'pointer',
              }}
            >
              {t('নতুন ট্যাবে খুলুন', 'Open in New Tab')}
            </button>
            <button
              type="button"
              onClick={() => setSlowLoadWarning(false)}
              aria-label="Dismiss"
              style={{
                background: 'transparent',
                color: '#94a3b8',
                border: 'none',
                cursor: 'pointer',
                fontSize: '13px',
                padding: '2px 4px',
              }}
            >
              ×
            </button>
          </div>
        )}

        <iframe
          ref={iframeRef}
          className="game-viewport-iframe"
          src={gameViewport.url}
          title={gameViewport.title || 'Game'}
          onLoad={() => {
            setSlowLoadWarning(false);
            handleFinishLoading();
          }}
          allow="autoplay; fullscreen; screen-wake-lock; orientation; clipboard-write; payment; camera; microphone; encrypted-media"
        />
      </div>
    </div>
  );
}
