import React, { useState, useEffect } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';
import { Link, useNavigate } from 'react-router-dom';

export default function NineWicketPage() {
  const { user, initData, openLoginModal, openGame, showToast, closeDialog } = useAuth();
  const { t } = useLang();
  const navigate = useNavigate();

  const [transactions, setTransactions] = useState([]);
  const [loading, setLoading] = useState(true);
  const [launching, setLaunching] = useState(false);

  // Resolve 9Wicket Sportsbook game from initData pools (categories, featured, popular) with '9W' UID fallback
  const nineWicketGame = React.useMemo(() => {
    const pools = [
      ...(initData?.featured_games || []),
      ...(initData?.popular_games || []),
      ...((initData?.categories || []).flatMap((c) => c.games || [])),
    ];
    const match = pools.find((g) => {
      const name = (g.name || '').toLowerCase();
      const provider = (g.provider || '').toLowerCase();
      const uid = String(g.game_uid || g.game_code || '').toUpperCase();
      return uid === '9W' || name.includes('9wicket') || provider.includes('9wicket');
    });
    if (match) {
      return match;
    }
    const provMatch = (initData?.providers || []).find((p) => (p.name || '').toLowerCase().includes('9wicket'));
    return {
      game_uid: '9W',
      name: '9Wicket Sportsbook',
      brand_id: provMatch?.brand_id || null,
    };
  }, [initData]);

  useEffect(() => {
    if (user) {
      api.get9WicketTransactions({ limit: 5 })
        .then((res) => {
          if (res && res.transactions) {
            setTransactions(res.transactions);
          }
        })
        .catch((err) => console.error('Failed to load 9wicket transactions:', err))
        .finally(() => setLoading(false));
    } else {
      setLoading(false);
    }
  }, [user]);

  const handleLaunch = async () => {
    if (!user) {
      openLoginModal();
      return;
    }

    try {
      setLaunching(true);
      showToast('game_launch', '9Wicket Sportsbook', '9Wicket Sportsbook', { isGameLaunch: true, gameName: '9Wicket Sportsbook', duration: 15000 });
      const targetId = nineWicketGame.id || nineWicketGame.game_uid || '9W';
      const res = await api.launchGame(targetId, {
        game_name: nineWicketGame.name || '9Wicket Sportsbook',
        brand_id: nineWicketGame.brand_id || undefined,
        game_uid: nineWicketGame.game_uid || '9W',
        from_api: !nineWicketGame.id,
      });
      if (res && res.success && res.launchUrl) {
        closeDialog();
        openGame(res.launchUrl, '9Wicket Sportsbook', true);
      } else {
        showToast('error', res?.message || t('9Wicket স্পোর্টসবুক চালু করা যায়নি', 'Failed to launch 9Wicket'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('সংযোগে ত্রুটি', 'Connection error'));
    } finally {
      setLaunching(false);
    }
  };

  return (
    <div style={{ minHeight: '100vh', background: 'var(--bg-main, #020617)', color: '#fff', paddingBottom: '90px' }}>
      {/* Hero Banner */}
      <div
        style={{
          position: 'relative',
          overflow: 'hidden',
          background: 'linear-gradient(135deg, rgba(69, 26, 3, 0.8) 0%, rgba(15, 23, 42, 0.95) 50%, #020617 100%)',
          borderBottom: '1px solid rgba(245, 158, 11, 0.2)',
          padding: '30px 16px',
        }}
      >
        <div style={{ maxWidth: '1100px', margin: '0 auto', display: 'flex', flexDirection: 'column', gap: '20px' }}>
          <div>
            <div
              style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: '8px',
                padding: '4px 12px',
                borderRadius: '9999px',
                background: 'rgba(245, 158, 11, 0.2)',
                border: '1px solid rgba(245, 158, 11, 0.4)',
                color: '#fcd34d',
                fontSize: '11px',
                fontWeight: 800,
                textTransform: 'uppercase',
                marginBottom: '12px',
              }}
            >
              <i className="fa-solid fa-trophy"></i>
              <span>{t('প্রিমিয়ার স্পোর্টসবুক', 'Premier Sportsbook')}</span>
            </div>

            <h1 style={{ fontSize: '28px', fontWeight: 900, color: '#fff', margin: '0 0 10px 0', lineHeight: 1.2 }}>
              9Wicket <span style={{ color: '#fbbf24' }}>Sportsbook</span>
            </h1>

            <p style={{ color: '#cbd5e1', fontSize: '13.5px', maxWidth: '600px', lineHeight: 1.6, margin: '0 0 18px 0' }}>
              {t(
                'লাইভ ক্রিকেট, ফুটবল, টেনিস ও বিশ্বমানের সমস্ত খেলার রিয়েল-টাইম অডস, ইন-প্লে বেটিং এবং সর্বোচ্চ পে-আউট।',
                'Live cricket, football, tennis & all world-class sports with real-time odds, in-play betting and highest payouts.'
              )}
            </p>

            {/* Launch CTA & History */}
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '12px' }}>
              <button
                type="button"
                onClick={handleLaunch}
                disabled={launching}
                style={{
                  padding: '12px 24px',
                  borderRadius: '12px',
                  background: 'linear-gradient(135deg, #fbbf24, #f59e0b)',
                  color: '#020617',
                  fontWeight: 900,
                  fontSize: '14px',
                  textTransform: 'uppercase',
                  border: 'none',
                  cursor: 'pointer',
                  display: 'flex',
                  alignItems: 'center',
                  gap: '8px',
                  boxShadow: '0 10px 25px -5px rgba(245, 158, 11, 0.4)',
                }}
              >
                <i className="fa-solid fa-gamepad" style={{ fontSize: '16px' }}></i>
                <span>{launching ? t('লোড হচ্ছে...', 'Loading...') : t('Play 9Wicket Now', 'Play 9Wicket Now')}</span>
              </button>

              <Link
                to="/9wicket/history"
                style={{
                  padding: '12px 20px',
                  borderRadius: '12px',
                  background: 'rgba(30, 41, 59, 0.8)',
                  color: '#e2e8f0',
                  fontWeight: 'bold',
                  fontSize: '13px',
                  border: '1px solid #334155',
                  textDecoration: 'none',
                  display: 'flex',
                  alignItems: 'center',
                  gap: '8px',
                }}
              >
                <i className="fa-solid fa-clock-rotate-left" style={{ color: '#fbbf24' }}></i>
                <span>{t('বেটিং হিস্টোরি', 'Betting History')}</span>
              </Link>
            </div>
          </div>

          {/* Wallet Balance Card */}
          {user && (
            <div
              style={{
                background: 'rgba(15, 23, 42, 0.9)',
                border: '1px solid rgba(245, 158, 11, 0.3)',
                borderRadius: '16px',
                padding: '16px',
                maxWidth: '340px',
              }}
            >
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderBottom: '1px solid #1e293b', paddingBottom: '8px', marginBottom: '8px' }}>
                <span style={{ fontSize: '11px', fontWeight: 800, color: '#94a3b8', textTransform: 'uppercase' }}>
                  {t('আপনার স্পোর্টস ব্যালেন্স', 'Your Sports Balance')}
                </span>
                <span style={{ width: '8px', height: '8px', borderRadius: '50%', background: '#34d399' }}></span>
              </div>
              <div style={{ fontSize: '24px', fontWeight: 900, color: '#fbbf24', fontFamily: 'monospace' }}>
                ৳ {parseFloat(user.balance || 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}
              </div>
              <p style={{ fontSize: '11px', color: '#94a3b8', margin: '4px 0 0 0' }}>
                {t('খেলার জন্য ওয়ালেটে পর্যাপ্ত ব্যালেন্স রাখুন', 'Maintain sufficient balance in wallet to bet')}
              </p>
            </div>
          )}
        </div>
      </div>

      {/* Sports Categories */}
      <div style={{ maxWidth: '1100px', margin: '24px auto', padding: '0 16px' }}>
        <h2 style={{ fontSize: '17px', fontWeight: 800, color: '#fff', marginBottom: '14px', display: 'flex', alignItems: 'center', gap: '8px' }}>
          <i className="fa-solid fa-futbol" style={{ color: '#fbbf24' }}></i>
          <span>{t('জনপ্রিয় স্পোর্টস ক্যাটাগরি', 'Popular Sports Categories')}</span>
        </h2>

        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(130px, 1fr))', gap: '12px' }}>
          {[
            { icon: '🏏', name: 'Cricket', sub: 'Live Match Odds' },
            { icon: '⚽', name: 'Football', sub: 'EPL & UCL' },
            { icon: '🎾', name: 'Tennis', sub: 'ATP & WTA' },
            { icon: '🏀', name: 'Basketball', sub: 'NBA League' },
            { icon: '🥊', name: 'Boxing / MMA', sub: 'UFC Fights' },
            { icon: '🎯', name: 'Virtual Sports', sub: 'Instant Play' },
          ].map((sport) => (
            <div
              key={sport.name}
              onClick={handleLaunch}
              style={{
                background: 'var(--surface-card, #0f172a)',
                border: '1px solid #1e293b',
                borderRadius: '12px',
                padding: '14px 10px',
                textAlign: 'center',
                cursor: 'pointer',
                transition: 'transform 0.2s',
              }}
            >
              <div style={{ fontSize: '28px', marginBottom: '6px' }}>{sport.icon}</div>
              <div style={{ fontWeight: 800, fontSize: '13px', color: '#fff' }}>{sport.name}</div>
              <div style={{ fontSize: '10px', color: '#94a3b8', marginTop: '2px' }}>{sport.sub}</div>
            </div>
          ))}
        </div>
      </div>

      {/* Recent Bets */}
      {user && (
        <div style={{ maxWidth: '1100px', margin: '24px auto', padding: '0 16px' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px' }}>
            <h2 style={{ fontSize: '17px', fontWeight: 800, color: '#fff', display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-list-check" style={{ color: '#fbbf24' }}></i>
              <span>{t('আপনার সাম্প্রতিক 9Wicket বেটসমূহ', 'Recent 9Wicket Bets')}</span>
            </h2>
            <Link to="/9wicket/history" style={{ fontSize: '12px', fontWeight: 700, color: '#fbbf24', textDecoration: 'none' }}>
              {t('সকল হিস্টোরি দেখুন →', 'View All History →')}
            </Link>
          </div>

          <div style={{ background: '#0f172a', border: '1px solid #1e293b', borderRadius: '16px', overflow: 'hidden' }}>
            {transactions.length > 0 ? (
              transactions.map((bet, idx) => (
                <div
                  key={bet.bet_id || idx}
                  style={{
                    padding: '12px 16px',
                    borderBottom: idx !== transactions.length - 1 ? '1px solid #1e293b' : 'none',
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    flexWrap: 'wrap',
                    gap: '10px',
                  }}
                >
                  <div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '3px' }}>
                      <span style={{ fontSize: '10px', fontWeight: 800, background: 'rgba(245, 158, 11, 0.2)', color: '#fbbf24', padding: '2px 6px', borderRadius: '4px' }}>
                        {bet.sport || 'CRICKET'}
                      </span>
                      <span style={{ fontSize: '11px', color: '#94a3b8', fontFamily: 'monospace' }}>{t('রেফ:', 'Ref:')} {bet.bet_id}</span>
                    </div>
                    <div style={{ fontWeight: 800, fontSize: '13px', color: '#fff' }}>{bet.event || 'Match Event'}</div>
                    <div style={{ fontSize: '11px', color: '#94a3b8' }}>
                      Market: <span style={{ color: '#fbbf24' }}>{bet.market || '-'}</span> | Pick: <strong style={{ color: '#34d399' }}>{bet.selection || '-'}</strong>
                    </div>
                  </div>

                  <div style={{ textAlign: 'right' }}>
                    <div style={{ fontSize: '11px', color: '#94a3b8' }}>{t('স্টেক:', 'Stake:')} ৳ {parseFloat(bet.stake || 0).toLocaleString()}</div>
                    <div style={{ fontSize: '13px', fontWeight: 800, color: parseFloat(bet.profit_loss || 0) > 0 ? '#10b981' : '#ef4444' }}>
                      {parseFloat(bet.profit_loss || 0) > 0 ? `+৳ ${parseFloat(bet.profit_loss).toLocaleString()}` : `-৳ ${parseFloat(bet.stake || 0).toLocaleString()}`}
                    </div>
                  </div>
                </div>
              ))
            ) : (
              <div style={{ textAlign: 'center', padding: '30px 10px', color: '#94a3b8', fontSize: '12px' }}>
                {t('কোনো সাম্প্রতিক 9Wicket বেট পাওয়া যায়নি', 'No recent 9Wicket bets found')}
              </div>
            )}
          </div>
        </div>
      )}
    </div>
  );
}
