import React, { useState, useEffect } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';
import { Link } from 'react-router-dom';

export default function NineWicketHistoryPage() {
  const { user } = useAuth();
  const { t } = useLang();

  const [transactions, setTransactions] = useState([]);
  const [loading, setLoading] = useState(true);
  const [status, setStatus] = useState('all');
  const [fromDate, setFromDate] = useState('');
  const [toDate, setToDate] = useState('');

  const loadData = () => {
    setLoading(true);
    const params = {};
    if (status !== 'all') params.status = status;
    if (fromDate) params.from = fromDate;
    if (toDate) params.to = toDate;

    api.get9WicketTransactions(params)
      .then((res) => {
        if (res && res.transactions) {
          setTransactions(res.transactions);
        }
      })
      .catch((err) => console.error('Failed to load history:', err))
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    loadData();
  }, []);

  const handleFilter = (e) => {
    e.preventDefault();
    loadData();
  };

  const handleReset = () => {
    setStatus('all');
    setFromDate('');
    setToDate('');
    api.get9WicketTransactions({})
      .then((res) => {
        if (res && res.transactions) {
          setTransactions(res.transactions);
        }
      });
  };

  return (
    <div style={{ minHeight: '100vh', background: 'var(--bg-main, #020617)', color: '#fff', padding: '24px 16px 90px' }}>
      <div style={{ maxWidth: '1100px', margin: '0 auto', display: 'flex', flexDirection: 'column', gap: '20px' }}>
        {/* Header */}
        <div
          style={{
            background: 'var(--surface-card, #0f172a)',
            border: '1px solid #1e293b',
            padding: '20px',
            borderRadius: '16px',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            flexWrap: 'wrap',
            gap: '16px',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <Link
              to="/9wicket"
              style={{
                width: '40px',
                height: '40px',
                borderRadius: '10px',
                background: '#1e293b',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                color: '#fbbf24',
                textDecoration: 'none',
              }}
            >
              <i className="fa-solid fa-arrow-left"></i>
            </Link>
            <div>
              <h1 style={{ fontSize: '20px', fontWeight: 'bold', color: '#fff', margin: 0 }}>
                9Wicket Sportsbook History
              </h1>
              <p style={{ fontSize: '11.5px', color: '#94a3b8', margin: '2px 0 0 0' }}>
                {t('আপনার সমস্ত লাইভ ও সেটেল্ড 9Wicket বেট ও ম্যাচ প্রেডিকশনের বিবরণ', 'All your live and settled 9Wicket bets')}
              </p>
            </div>
          </div>

          {user && (
            <div style={{ textAlign: 'right' }}>
              <div style={{ fontSize: '11px', color: '#94a3b8' }}>{t('উপলব্ধ ব্যালেন্স', 'Available Balance')}</div>
              <div style={{ fontSize: '20px', fontWeight: 900, color: '#fbbf24', fontFamily: 'monospace' }}>
                ৳ {parseFloat(user.balance || 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}
              </div>
            </div>
          )}
        </div>

        {/* Filter Form */}
        <div style={{ background: 'var(--surface-card, #0f172a)', border: '1px solid #1e293b', borderRadius: '16px', padding: '18px' }}>
          <form onSubmit={handleFilter} style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', gap: '12px', alignItems: 'flex-end' }}>
            <div>
              <label style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#cbd5e1', textTransform: 'uppercase', marginBottom: '6px' }}>
                Status
              </label>
              <select
                value={status}
                onChange={(e) => setStatus(e.target.value)}
                style={{ width: '100%', background: '#1e293b', border: '1px solid #334155', borderRadius: '10px', padding: '8px 12px', color: '#fff', fontSize: '13px' }}
              >
                <option value="all">{t('সকল বেট', 'All Status')}</option>
                <option value="settled">{t('ফলাফল সম্পন্ন', 'Settled')}</option>
                <option value="open">{t('চলমান বেট', 'Open')}</option>
              </select>
            </div>

            <div>
              <label style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#cbd5e1', textTransform: 'uppercase', marginBottom: '6px' }}>
                From Date
              </label>
              <input
                type="date"
                value={fromDate}
                onChange={(e) => setFromDate(e.target.value)}
                style={{ width: '100%', background: '#1e293b', border: '1px solid #334155', borderRadius: '10px', padding: '8px 12px', color: '#fff', fontSize: '13px' }}
              />
            </div>

            <div>
              <label style={{ display: 'block', fontSize: '11px', fontWeight: 700, color: '#cbd5e1', textTransform: 'uppercase', marginBottom: '6px' }}>
                To Date
              </label>
              <input
                type="date"
                value={toDate}
                onChange={(e) => setToDate(e.target.value)}
                style={{ width: '100%', background: '#1e293b', border: '1px solid #334155', borderRadius: '10px', padding: '8px 12px', color: '#fff', fontSize: '13px' }}
              />
            </div>

            <div style={{ display: 'flex', gap: '8px' }}>
              <button
                type="submit"
                style={{
                  flex: 1,
                  background: '#fbbf24',
                  color: '#020617',
                  fontWeight: 'bold',
                  borderRadius: '10px',
                  padding: '9px 14px',
                  border: 'none',
                  fontSize: '13px',
                  cursor: 'pointer',
                }}
              >
                <i className="fa-solid fa-filter" style={{ marginRight: '6px' }}></i> Filter
              </button>
              <button
                type="button"
                onClick={handleReset}
                style={{
                  background: '#1e293b',
                  color: '#cbd5e1',
                  fontWeight: 'bold',
                  borderRadius: '10px',
                  padding: '9px 14px',
                  border: '1px solid #334155',
                  fontSize: '13px',
                  cursor: 'pointer',
                }}
              >
                Reset
              </button>
            </div>
          </form>
        </div>

        {/* History List */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
          {loading ? (
            <div style={{ textAlign: 'center', padding: '40px 10px', color: '#94a3b8' }}>
              {t('লোড হচ্ছে...', 'Loading...')}
            </div>
          ) : transactions.length > 0 ? (
            transactions.map((bet, idx) => {
              const pnl = parseFloat(bet.profit_loss || 0);
              return (
                <div
                  key={bet.bet_id || idx}
                  style={{
                    background: 'var(--surface-card, #0f172a)',
                    border: '1px solid #1e293b',
                    borderRadius: '16px',
                    padding: '16px',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '12px',
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', flexWrap: 'wrap', gap: '10px' }}>
                    <div>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px', flexWrap: 'wrap' }}>
                        <span style={{ fontSize: '10px', fontWeight: 800, background: 'rgba(245, 158, 11, 0.2)', color: '#fbbf24', padding: '2px 8px', borderRadius: '4px' }}>
                          {bet.sport || 'CRICKET'}
                        </span>
                        <span style={{ fontSize: '11px', color: '#94a3b8', fontFamily: 'monospace' }}>
                          Ticket ID: <strong style={{ color: '#fbbf24' }}>{bet.bet_id}</strong>
                        </span>
                        {bet.placed_at && <span style={{ fontSize: '11px', color: '#64748b' }}>• {bet.placed_at}</span>}
                      </div>

                      <div style={{ fontSize: '14px', fontWeight: 'bold', color: '#fff', marginBottom: '4px' }}>
                        <i className="fa-solid fa-trophy" style={{ color: '#fbbf24', marginRight: '6px' }}></i>
                        {bet.event || 'Match Event'}
                      </div>

                      <div style={{ fontSize: '11.5px', color: '#cbd5e1', display: 'flex', flexWrap: 'wrap', gap: '12px' }}>
                        <span>{t('প্রতিযোগিতা:', 'Competition:')} <strong style={{ color: '#e2e8f0' }}>{bet.competition || 'League'}</strong></span>
                        <span>{t('মার্কেট:', 'Market:')} <strong style={{ color: '#fcd34d' }}>{bet.market || 'Winner'}</strong></span>
                        <span>{t('বাছাই:', 'Pick:')} <strong style={{ color: '#34d399' }}>{bet.selection || '-'}</strong></span>
                        <span>{t('সাইড:', 'Side:')} <strong style={{ color: '#60a5fa', textTransform: 'uppercase' }}>{bet.side || 'Back'}</strong></span>
                      </div>
                    </div>

                    <div style={{ textAlign: 'right' }}>
                      <div style={{ fontSize: '11.5px', color: '#94a3b8' }}>
                        {t('অডস:', 'Odds:')} <span style={{ fontWeight: 'bold', color: '#fff' }}>{parseFloat(bet.odds || 1.0).toFixed(2)}</span>
                      </div>
                      <div style={{ fontSize: '13px', fontWeight: 'bold', color: '#fff', marginTop: '2px' }}>
                        {t('স্টেক:', 'Stake:')} ৳ {parseFloat(bet.stake || 0).toLocaleString()}
                      </div>
                      <div style={{ marginTop: '6px' }}>
                        {pnl > 0 ? (
                          <span style={{ padding: '3px 10px', borderRadius: '9999px', fontSize: '11px', fontWeight: 800, background: 'rgba(16, 185, 129, 0.2)', color: '#34d399', border: '1px solid rgba(16, 185, 129, 0.3)' }}>
                            +৳ {pnl.toFixed(2)} {t('জয়', 'WIN')}
                          </span>
                        ) : pnl < 0 ? (
                          <span style={{ padding: '3px 10px', borderRadius: '9999px', fontSize: '11px', fontWeight: 800, background: 'rgba(239, 68, 68, 0.2)', color: '#f87171', border: '1px solid rgba(239, 68, 68, 0.3)' }}>
                            -৳ {Math.abs(pnl).toFixed(2)} {t('হার', 'LOSS')}
                          </span>
                        ) : (
                          <span style={{ padding: '3px 10px', borderRadius: '9999px', fontSize: '11px', fontWeight: 800, background: 'rgba(245, 158, 11, 0.2)', color: '#fbbf24', border: '1px solid rgba(245, 158, 11, 0.3)' }}>
                            OPEN / UNSETTLED
                          </span>
                        )}
                      </div>
                    </div>
                  </div>
                </div>
              );
            })
          ) : (
            <div style={{ background: '#0f172a', border: '1px solid #1e293b', borderRadius: '16px', padding: '40px 16px', textAlign: 'center', color: '#94a3b8' }}>
              <i className="fa-solid fa-inbox" style={{ fontSize: '36px', color: '#475569', marginBottom: '12px' }}></i>
              <h3 style={{ fontSize: '15px', fontWeight: 'bold', color: '#fff', marginBottom: '4px' }}>
                {t('কোনো 9Wicket ইতিহাস পাওয়া যায়নি', 'No 9Wicket history found')}
              </h3>
              <p style={{ fontSize: '11.5px', color: '#94a3b8', margin: 0 }}>
                {t('নির্দিষ্ট তারিখ বা ফিল্টারে কোনো ম্যাচ বেট পাওয়া যায়নি।', 'No bets found for this filter.')}
              </p>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
