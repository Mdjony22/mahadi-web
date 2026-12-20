import React, { useState, useEffect } from 'react';
import { api } from '../services/api';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import FreeSpinWheelModal from './FreeSpinWheelModal';

export default function DailyFreeSpinPopup() {
  const { user } = useAuth();
  const { lang } = useLang();
  const isBn = lang === 'bn';

  const [isEnabled, setIsEnabled] = useState(false);
  const [canSpin, setCanSpin] = useState(false);
  const [hasDeposited, setHasDeposited] = useState(true);
  const [alreadySpun, setAlreadySpun] = useState(false);
  const [nextAvailableAt, setNextAvailableAt] = useState(null);
  const [rewards, setRewards] = useState([]);
  const [isModalOpen, setIsModalOpen] = useState(false);

  // Fetch eligibility and rewards from backend
  const fetchStatus = async () => {
    if (!user) {
      setIsEnabled(false);
      setCanSpin(false);
      return;
    }

    try {
      const res = await api.getFreeSpinStatus();
      if (res && res.success && res.data) {
        const data = res.data;
        setIsEnabled(Boolean(data.enabled));
        setCanSpin(Boolean(data.can_spin || data.eligible));
        setHasDeposited(Boolean(data.has_deposited !== false));
        setAlreadySpun(data.reason === 'already_spun_today');
        setNextAvailableAt(data.next_available_at || null);
        if (data.rewards) {
          setRewards(data.rewards);
        }
      }
    } catch (err) {
      console.warn('Free spin status check failed:', err);
    }
  };

  useEffect(() => {
    fetchStatus();
  }, [user?.id]);

  const handleOpenWheel = () => {
    setIsModalOpen(true);
  };

  const handleSpinSuccess = (spinRes) => {
    // Spin completed! Mark spun and store countdown target
    setCanSpin(false);
    setAlreadySpun(true);
    if (spinRes?.next_available_at) {
      setNextAvailableAt(spinRes.next_available_at);
    }
  };

  // Always show floating button if user is authenticated and feature is enabled!
  // Removed alreadySpun check so it always displays as requested by the user
  if (!user || !isEnabled) return null;

  return (
    <>
      {/* Floating Spin Logo Button: Positioned cleanly directly above the Support Icon */}
      <button
        type="button"
        onClick={handleOpenWheel}
        className="floating-spin-btn"
        aria-label={isBn ? 'দৈনিক ফ্রি স্পিন' : 'Daily Free Spin'}
        title={isBn ? 'দৈনিক ফ্রি স্পিন - পুরস্কার দেখুন!' : 'Daily Free Spin - View Rewards!'}
        style={{
          position: 'fixed',
          bottom: '132px',
          right: '10px',
          width: '44px',
          height: '44px',
          borderRadius: '50%',
          background: 'linear-gradient(135deg, #b91c1c 0%, #dc2626 50%, #991b1b 100%)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          boxShadow: '0 4px 16px rgba(220, 38, 38, 0.5), 0 0 12px rgba(245, 158, 11, 0.5), inset 0 1px 2px rgba(255, 255, 255, 0.5)',
          cursor: 'pointer',
          zIndex: 90,
          border: '2px solid #ffd700',
          padding: 0,
          outline: 'none',
        }}
      >
        {/* High-detail Fortune Wheel Vector Matching Image 2 */}
        <svg
          className="spin-icon-svg"
          viewBox="0 0 100 100"
          style={{ width: '30px', height: '30px', display: 'block' }}
        >
          {/* Outer Red Rim with Gold Border */}
          <circle cx="50" cy="50" r="48" fill="#dc2626" stroke="#ffd700" strokeWidth="3" />
          
          {/* Golden Studs around the rim */}
          <circle cx="50" cy="5" r="2.5" fill="#fef08a" />
          <circle cx="82" cy="18" r="2.5" fill="#fef08a" />
          <circle cx="95" cy="50" r="2.5" fill="#fef08a" />
          <circle cx="82" cy="82" r="2.5" fill="#fef08a" />
          <circle cx="50" cy="95" r="2.5" fill="#fef08a" />
          <circle cx="18" cy="82" r="2.5" fill="#fef08a" />
          <circle cx="5" cy="50" r="2.5" fill="#fef08a" />
          <circle cx="18" cy="18" r="2.5" fill="#fef08a" />

          {/* 8 Colored Segments */}
          <path d="M50 50 L50 9 A41 41 0 0 1 79 21 Z" fill="#0284c7" stroke="#ffffff" strokeWidth="1" />
          <path d="M50 50 L79 21 A41 41 0 0 1 91 50 Z" fill="#db2777" stroke="#ffffff" strokeWidth="1" />
          <path d="M50 50 L91 50 A41 41 0 0 1 79 79 Z" fill="#f97316" stroke="#ffffff" strokeWidth="1" />
          <path d="M50 50 L79 79 A41 41 0 0 1 50 91 Z" fill="#10b981" stroke="#ffffff" strokeWidth="1" />
          <path d="M50 50 L50 91 A41 41 0 0 1 21 79 Z" fill="#ef4444" stroke="#ffffff" strokeWidth="1" />
          <path d="M50 50 L21 79 A41 41 0 0 1 9 50 Z" fill="#84cc16" stroke="#ffffff" strokeWidth="1" />
          <path d="M50 50 L9 50 A41 41 0 0 1 21 21 Z" fill="#eab308" stroke="#ffffff" strokeWidth="1" />
          <path d="M50 50 L21 21 A41 41 0 0 1 50 9 Z" fill="#6366f1" stroke="#ffffff" strokeWidth="1" />

          {/* Central 3D Golden Pointer and Hub */}
          <polygon points="50,15 44,28 56,28" fill="#ffd700" stroke="#b45309" strokeWidth="1" />
          <circle cx="50" cy="50" r="14" fill="#f59e0b" stroke="#ffffff" strokeWidth="2" />
          <circle cx="50" cy="50" r="8" fill="#d97706" />
          <circle cx="48" cy="48" r="3" fill="#fef08a" opacity="0.8" />
        </svg>

        {/* Floating FREE Badge (or Lock Badge if never deposited) */}
        <span
          className="floating-spin-badge"
          style={{
            position: 'absolute',
            top: '-4px',
            right: '-4px',
            background: hasDeposited ? 'linear-gradient(135deg, #ffd700, #ff8008)' : 'linear-gradient(135deg, #f59e0b, #ef4444)',
            color: '#000000',
            fontSize: '8px',
            fontWeight: 900,
            borderRadius: '10px',
            padding: '1px 4px',
            border: '1.5px solid #0f172a',
            boxShadow: '0 2px 6px rgba(0, 0, 0, 0.6)',
            letterSpacing: '0.3px',
            lineHeight: 1.1,
          }}
        >
          {hasDeposited ? (isBn ? 'ফ্রি' : 'FREE') : '🔒'}
        </span>
      </button>

      {/* Interactive Wheel Modal (All users can view, only deposited users can spin) */}
      <FreeSpinWheelModal
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        rewards={rewards}
        canSpin={canSpin}
        hasDeposited={hasDeposited}
        alreadySpun={alreadySpun}
        nextAvailableAt={nextAvailableAt}
        onSpinSuccess={handleSpinSuccess}
      />
    </>
  );
}
