import React, { useState, useEffect } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';

export default function EntryPopupModal() {
  const { initData } = useAuth();
  const { lang } = useLang();
  const isBn = lang === 'bn';

  const [isOpen, setIsOpen] = useState(false);

  const popupConfig = initData?.settings?.entry_popup || null;

  useEffect(() => {
    // Only display if enabled by admin
    if (popupConfig && popupConfig.enabled) {
      // Once Per Visit: check sessionStorage
      // sessionStorage persists across in-tab page changes and refreshes,
      // but resets once the user leaves/closes the tab/browser for a new visit.
      const alreadyShownThisVisit = sessionStorage.getItem('lak44_entry_popup_visit_shown');

      if (!alreadyShownThisVisit) {
        // Automatically display upon entering user panel
        const timer = setTimeout(() => {
          setIsOpen(true);
          sessionStorage.setItem('lak44_entry_popup_visit_shown', 'true');
        }, 500);

        return () => clearTimeout(timer);
      }
    }
  }, [popupConfig]);

  if (!isOpen || !popupConfig || !popupConfig.enabled) return null;

  const handleClose = () => {
    setIsOpen(false);
  };

  const handleImageClick = () => {
    const link = String(popupConfig.link || '').trim();
    if (link) {
      if (link.startsWith('http://') || link.startsWith('https://')) {
        window.open(link, '_blank', 'noopener,noreferrer');
      } else if (link.startsWith('/')) {
        window.location.href = link;
      }
    }
    handleClose();
  };

  const isImageOnly = popupConfig.type === 'image' || (!popupConfig.message && popupConfig.image);
  const isTextOnly = popupConfig.type === 'text' || !popupConfig.image;

  return (
    <div
      className="profile-modal-overlay active"
      onClick={handleClose}
      style={{
        zIndex: 9999,
        background: 'rgba(0, 0, 0, 0.85)',
        backdropFilter: 'blur(5px)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        padding: '16px',
      }}
    >
      <div
        className="profile-modal-card"
        onClick={(e) => e.stopPropagation()}
        style={{
          maxWidth: isImageOnly ? '440px' : '480px',
          width: '94%',
          padding: 0,
          overflow: 'hidden',
          borderRadius: '20px',
          border: '1.5px solid rgba(255, 215, 0, 0.4)',
          background: isImageOnly ? '#0b0f19' : 'linear-gradient(160deg, #0b1120 0%, #070b18 100%)',
          boxShadow: '0 20px 50px rgba(0, 0, 0, 0.9), 0 0 30px rgba(255, 215, 0, 0.25)',
          position: 'relative',
        }}
      >
        {/* Top-Right Standard Close Button (Only close button, clean and crisp) */}
        <button
          type="button"
          onClick={handleClose}
          className="profile-modal-close"
          style={{
            top: '10px',
            right: '10px',
            zIndex: 70,
            background: 'rgba(0, 0, 0, 0.65)',
            border: '1px solid rgba(255, 255, 255, 0.25)',
            color: '#ffffff',
            boxShadow: '0 2px 10px rgba(0,0,0,0.6)',
            width: '32px',
            height: '32px',
            borderRadius: '50%',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            fontSize: '18px',
            cursor: 'pointer',
          }}
          aria-label="Close"
        >
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>

        {/* 1. IMAGE POPUP (Clicking image navigates to link, NO EXTRA BUTTONS) */}
        {isImageOnly && popupConfig.image && (
          <div
            onClick={handleImageClick}
            style={{
              width: '100%',
              cursor: popupConfig.link ? 'pointer' : 'default',
              display: 'block',
              lineHeight: 0,
            }}
          >
            <img
              src={popupConfig.image}
              alt={popupConfig.title || 'Entry Notice'}
              style={{
                width: '100%',
                height: 'auto',
                display: 'block',
                borderRadius: '18px',
                objectFit: 'cover',
                maxHeight: '80vh',
              }}
            />
          </div>
        )}

        {/* 2. TEXT ONLY POPUP */}
        {isTextOnly && (
          <div style={{ padding: '24px' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '14px', paddingRight: '30px' }}>
              <div
                style={{
                  width: '38px',
                  height: '38px',
                  borderRadius: '10px',
                  background: 'rgba(255, 215, 0, 0.15)',
                  border: '1px solid rgba(255, 215, 0, 0.3)',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: '#ffd700',
                  fontSize: '18px',
                  flexShrink: 0,
                }}
              >
                <i className="fa-solid fa-bullhorn"></i>
              </div>
              <h3
                style={{
                  fontSize: '17px',
                  fontWeight: 900,
                  color: '#ffd700',
                  margin: 0,
                  lineHeight: 1.3,
                }}
              >
                {popupConfig.title || (isBn ? 'বিশেষ বিজ্ঞপ্তি' : 'Announcement')}
              </h3>
            </div>

            <div
              style={{
                background: 'rgba(15, 23, 42, 0.7)',
                border: '1px solid rgba(255, 255, 255, 0.08)',
                borderRadius: '14px',
                padding: '16px',
                marginBottom: '16px',
                maxHeight: '320px',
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
                {popupConfig.message}
              </p>
            </div>

            {popupConfig.link && (
              <div
                onClick={handleImageClick}
                style={{
                  textAlign: 'center',
                  padding: '10px',
                  borderRadius: '10px',
                  background: 'rgba(255, 215, 0, 0.1)',
                  border: '1px solid rgba(255, 215, 0, 0.3)',
                  color: '#ffd700',
                  fontSize: '12.5px',
                  fontWeight: 800,
                  cursor: 'pointer',
                }}
              >
                <span>{isBn ? 'বিস্তারিত দেখতে এখানে ক্লিক করুন' : 'Click here for details'} &rarr;</span>
              </div>
            )}
          </div>
        )}

        {/* 3. BOTH (Image on top, clickable; text underneath) */}
        {!isImageOnly && !isTextOnly && popupConfig.image && (
          <div>
            <div
              onClick={handleImageClick}
              style={{
                width: '100%',
                cursor: popupConfig.link ? 'pointer' : 'default',
                lineHeight: 0,
              }}
            >
              <img
                src={popupConfig.image}
                alt={popupConfig.title || 'Entry Notice'}
                style={{
                  width: '100%',
                  height: 'auto',
                  display: 'block',
                  objectFit: 'cover',
                  maxHeight: '300px',
                }}
              />
            </div>
            <div style={{ padding: '18px 22px 22px' }}>
              {popupConfig.title && (
                <h3
                  style={{
                    fontSize: '16px',
                    fontWeight: 900,
                    color: '#ffd700',
                    margin: '0 0 8px',
                  }}
                >
                  {popupConfig.title}
                </h3>
              )}
              {popupConfig.message && (
                <p
                  style={{
                    fontSize: '13px',
                    color: '#cbd5e1',
                    lineHeight: '1.6',
                    margin: 0,
                    whiteSpace: 'pre-line',
                  }}
                >
                  {popupConfig.message}
                </p>
              )}
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
