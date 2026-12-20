import React, { useEffect, useMemo, useRef, useState } from 'react';
import { api, invalidateCache } from '../services/api';

/**
 * Automatic (MHPay) deposit:
 * 1) Select Payment Type (dynamically from API) -> Select Payment Gateway Card
 * 2) Enter Deposit Amount -> Click "Payment করুন" -> Backend creates invoice & calls select-gateway -> Redirect
 * 3) Pending invoices can be reopened after backend status verification
 * 4) Manual Pending status (webhook status 0 / Pending) is clearly distinguished from regular Pending
 */
const STATUS_TEXT = {
  success: ['সফল', 'Success', '#10b981'],
  pending: ['অপেক্ষমাণ', 'Pending', '#fbbf24'],
  manual_pending: ['ম্যানুয়াল পেন্ডিং', 'Manual Pending', '#38bdf8'],
  initiating: ['অপেক্ষমাণ', 'Pending', '#fbbf24'],
  needs_review: ['যাচাই চলছে', 'Under review', '#f97316'],
  cancelled: ['বাতিল', 'Cancelled', '#94a3b8'],
  expired: ['মেয়াদোত্তীর্ণ', 'Expired', '#94a3b8'],
  failed: ['ব্যর্থ', 'Failed', '#ef4444'],
};

function GatewayCardIcon({ url, name }) {
  const candidates = url ? (/^http:\/\//i.test(url) ? [url, url.replace(/^http:/i, 'https:')] : [url]) : [];
  const [attempt, setAttempt] = useState(0);

  if (attempt >= candidates.length) {
    return (
      <div className="gw-card-icon-fallback">
        <i className="fa-solid fa-wallet"></i>
      </div>
    );
  }

  return (
    <img
      key={candidates[attempt]}
      src={candidates[attempt]}
      alt={name}
      loading="lazy"
      decoding="async"
      referrerPolicy="no-referrer"
      onError={() => setAttempt((a) => a + 1)}
      className="gw-card-icon-img"
    />
  );
}

export default function AutoDepositPanel({ config, bonusPercentage, t, showToast, refreshBalance, onUpdated }) {
  const min = parseFloat(config?.min) || 100;
  const max = parseFloat(config?.max) || 50000;
  const effectiveBonusPct = parseFloat(config?.bonus_percentage ?? bonusPercentage ?? 0) || 0;

  const gateways = useMemo(() => (Array.isArray(config?.gateways) ? config.gateways : []), [config?.gateways]);

  const paymentTypes = useMemo(() => {
    if (Array.isArray(config?.payment_types) && config.payment_types.length > 0) {
      return config.payment_types;
    }
    const seen = new Set();
    const list = [];
    for (const g of gateways) {
      const tp = String(g?.type || '').trim();
      if (tp && !seen.has(tp.toLowerCase())) {
        seen.add(tp.toLowerCase());
        list.push(tp);
      }
    }
    return list;
  }, [config?.payment_types, gateways]);

  const [selectedType, setSelectedType] = useState('');
  const [selectedGatewayId, setSelectedGatewayId] = useState('');
  const [amount, setAmount] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [reopeningRef, setReopeningRef] = useState(null);
  const [returnState, setReturnState] = useState(null);
  const pollRef = useRef(null);

  // Sync default selected payment type when API gateways arrive (prefer 'Agent' if available)
  useEffect(() => {
    if (paymentTypes.length === 0) {
      setSelectedType('');
      return;
    }
    const match = paymentTypes.find((pt) => pt.toLowerCase() === selectedType.toLowerCase());
    if (!match) {
      const agentType = paymentTypes.find((pt) => pt.toLowerCase() === 'agent');
      setSelectedType(agentType || paymentTypes[0]);
    }
  }, [paymentTypes, selectedType]);

  const filteredGateways = useMemo(() => {
    if (!selectedType) return gateways;
    return gateways.filter((g) => String(g?.type || '').toLowerCase() === selectedType.toLowerCase());
  }, [gateways, selectedType]);

  // Sync default selected gateway within active payment type
  useEffect(() => {
    if (filteredGateways.length === 0) {
      setSelectedGatewayId('');
      return;
    }
    if (!filteredGateways.some((g) => g.id === selectedGatewayId)) {
      setSelectedGatewayId(filteredGateways[0].id);
    }
  }, [filteredGateways, selectedGatewayId]);

  const selectedGateway = useMemo(
    () => filteredGateways.find((g) => g.id === selectedGatewayId) || null,
    [filteredGateways, selectedGatewayId]
  );

  // Handle return from the hosted checkout (?mhpay_ref=...)
  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const ref = params.get('mhpay_ref');
    if (!ref || !/^[A-Z0-9]{8,64}$/.test(ref)) return undefined;

    params.delete('mhpay_ref');
    const qs = params.toString();
    window.history.replaceState({}, '', window.location.pathname + (qs ? `?${qs}` : ''));

    let tries = 0;
    let cancelled = false;
    const check = async () => {
      tries += 1;
      try {
        const res = await api.verifyAutoDeposit(ref);
        if (cancelled) return;
        setReturnState({ reference: ref, status: res.status, message: res.message });
        if (res.status === 'success') {
          showToast?.('success', res.message);
          refreshBalance?.();
          invalidateCache('/api/player/deposit-data');
          onUpdated?.();
          return;
        }
        if (res.status === 'pending' && tries < 10) {
          pollRef.current = setTimeout(check, 4000);
        } else {
          invalidateCache('/api/player/deposit-data');
          onUpdated?.();
        }
      } catch (err) {
        if (!cancelled) setReturnState({ reference: ref, status: 'failed', message: err.data?.message || err.message });
      }
    };
    setReturnState({ reference: ref, status: 'pending', message: t('পেমেন্ট যাচাই করা হচ্ছে...', 'Verifying your payment...') });
    check();

    return () => {
      cancelled = true;
      if (pollRef.current) clearTimeout(pollRef.current);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const quickAmounts = useMemo(() => {
    const safeMin = Math.round(min);
    const safeMax = Math.round(max);
    if (safeMin >= safeMax) return [safeMin];
    const middle = [500, 1000, 2000, 5000, 10000].filter((v) => v > safeMin && v < safeMax);
    return [safeMin, ...middle, safeMax];
  }, [min, max]);

  const handlePay = async () => {
    if (!selectedType) {
      showToast?.('warning', t('অনুগ্রহ করে পেমেন্ট টাইপ নির্বাচন করুন', 'Please select a payment type'));
      return;
    }
    if (!selectedGateway) {
      showToast?.('warning', t('অনুগ্রহ করে একটি পেমেন্ট গেটওয়ে নির্বাচন করুন', 'Please select a payment gateway'));
      return;
    }
    const num = parseFloat(amount);
    if (!num || isNaN(num)) {
      showToast?.('warning', t('অনুগ্রহ করে ডিপোজিট পরিমাণ লিখুন', 'Please enter deposit amount'));
      return;
    }
    if (num < min || num > max) {
      showToast?.('warning', `${t('পরিমাণ হতে হবে', 'Amount must be between')} ৳${min} - ৳${max}`);
      return;
    }

    try {
      setSubmitting(true);
      const res = await api.createAutoDeposit({
        amount: num,
        gateway_id: selectedGateway.id,
        gateway_code: selectedGateway.code,
        payment_type: selectedGateway.type,
      });
      const redirectUrl = res?.payment_url || res?.checkout_url;
      if (res?.success && typeof redirectUrl === 'string' && redirectUrl.startsWith('https://')) {
        window.location.assign(redirectUrl);
        return;
      }
      showToast?.('error', res?.message || t('পেমেন্ট শুরু করা যায়নি', 'Could not start payment'));
    } catch (err) {
      showToast?.('error', err.data?.message || err.message || t('পেমেন্ট শুরু করা যায়নি', 'Could not start payment'));
    } finally {
      setSubmitting(false);
    }
  };

  const handleReopen = async (reference) => {
    if (!reference || reopeningRef) return;
    try {
      setReopeningRef(reference);
      const res = await api.reopenAutoDeposit(reference);
      const url = res?.redirect_url || res?.checkout_url;
      if (res?.success && typeof url === 'string' && url.startsWith('https://')) {
        window.location.assign(url);
        return;
      }
      showToast?.('error', res?.message || t('ইনভয়েসটি পুনরায় খোলা যায়নি', 'Could not reopen invoice'));
      invalidateCache('/api/player/deposit-data');
      onUpdated?.();
    } catch (err) {
      showToast?.('error', err.data?.message || err.message || t('ইনভয়েসটি পুনরায় খোলা যায়নি', 'Could not reopen invoice'));
      refreshBalance?.();
      invalidateCache('/api/player/deposit-data');
      onUpdated?.();
    } finally {
      setReopeningRef(null);
    }
  };

  // "Recent Auto Payment": newest first by transaction time, at most 5
  const recent = (Array.isArray(config?.recent) ? [...config.recent] : [])
    .sort((a, b) => (Date.parse(b?.created_at) || 0) - (Date.parse(a?.created_at) || 0))
    .slice(0, 5);

  const formatWhen = (value) => {
    const d = value ? new Date(value) : null;
    if (!d || Number.isNaN(d.getTime())) return '';
    return d.toLocaleString(t('bn-BD', 'en-GB'), { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true });
  };

  const amountNum = parseFloat(amount) || 0;
  const calcBonus = ((amountNum * effectiveBonusPct) / 100).toFixed(2);
  const calcTotal = (amountNum + (amountNum * effectiveBonusPct) / 100).toFixed(2);

  const returnColor = (STATUS_TEXT[returnState?.status] || STATUS_TEXT.pending)[2];

  return (
    <div className="auto-dep">
      {returnState && (
        <div className="auto-dep-return" style={{ borderColor: `${returnColor}55`, background: `${returnColor}1a` }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            {returnState.status === 'pending' && <i className="fa-solid fa-spinner fa-spin" style={{ color: '#fbbf24' }}></i>}
            {returnState.status === 'manual_pending' && <i className="fa-solid fa-clock" style={{ color: '#38bdf8' }}></i>}
            {returnState.status === 'success' && <i className="fa-solid fa-circle-check" style={{ color: '#10b981' }}></i>}
            <span>{returnState.message}</span>
          </div>
          <div className="auto-dep-mono">{returnState.reference}</div>
        </div>
      )}

      {/* Payment Type Selection + Gateway Cards */}
      <div className="method-selector-subcard">
        {paymentTypes.length > 0 && (
          <div
            className="account-type-grid"
            style={{ gridTemplateColumns: `repeat(${Math.min(3, Math.max(2, paymentTypes.length))}, 1fr)` }}
          >
            {paymentTypes.map((type) => (
              <div
                key={type}
                role="button"
                tabIndex={0}
                className={`account-type-pill ${selectedType.toLowerCase() === type.toLowerCase() ? 'active' : 'inactive'}`}
                onClick={() => setSelectedType(type)}
                onKeyDown={(e) => {
                  if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    setSelectedType(type);
                  }
                }}
              >
                {type}
              </div>
            ))}
          </div>
        )}

        {/* Section Header matching Reference Screenshot */}
        <div className="gw-section-header">
          <span className="gw-section-accent" aria-hidden="true"></span>
          <span className="gw-section-title">{t('পেমেন্ট পদ্ধতি', 'Payment Method')}</span>
        </div>
        <div className="gw-section-divider"></div>

        {/* Gateway Cards Grid */}
        {filteredGateways.length > 0 ? (
          <div className="gw-cards-grid">
            {filteredGateways.map((gw) => {
              const isSelected = selectedGateway && selectedGateway.id === gw.id;
              return (
                <button
                  key={gw.id}
                  type="button"
                  className={`gw-card ${isSelected ? 'selected' : ''}`}
                  onClick={() => setSelectedGatewayId(gw.id)}
                  aria-pressed={Boolean(isSelected)}
                >
                  <div className="gw-card-icon-wrap">
                    <GatewayCardIcon url={gw.icon_url} name={gw.name} />
                  </div>
                  <div className="gw-card-name">{gw.name}</div>
                  {isSelected && (
                    <span className="gw-card-check" aria-hidden="true">
                      <i className="fa-solid fa-check"></i>
                    </span>
                  )}
                </button>
              );
            })}
          </div>
        ) : (
          <div className="gw-empty-state">
            <i className="fa-solid fa-circle-exclamation" style={{ color: '#fbbf24', marginRight: '6px' }}></i>
            {t('এই মুহূর্তে কোনো পেমেন্ট গেটওয়ে পাওয়া যায়নি। অনুগ্রহ করে পরে আবার চেষ্টা করুন।', 'No payment gateways available right now. Please try again later.')}
          </div>
        )}
      </div>

      {/* Amount */}
      <div style={{ marginTop: '4px' }}>
        <label className="field-custom-label" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <span>{t('ডিপোজিট পরিমাণ (টাকা)', 'Deposit Amount (BDT)')}</span>
          <span className="auto-dep-limit">
            {t('সীমা', 'Limit')}: ৳{min.toLocaleString()} - ৳{max.toLocaleString()}
          </span>
        </label>
        <div className="custom-input-card">
          <span style={{ color: '#fbbf24', fontSize: '18px', fontWeight: 900 }}>৳</span>
          <input
            type="number"
            value={amount}
            onChange={(e) => setAmount(e.target.value)}
            placeholder={`${min} - ${max}`}
            min={min}
            max={max}
            step="any"
            className="custom-input-field"
          />
        </div>
        <div className="quick-amount-grid">
          {quickAmounts.map((amt) => (
            <div
              key={amt}
              className={`quick-amount-pill ${Number(amount) === amt ? 'auto-dep-pill-active' : ''}`}
              onClick={() => setAmount(amt)}
            >
              ৳{amt.toLocaleString()}
            </div>
          ))}
        </div>
      </div>

      {/* Bonus & Total Wallet Balance Calculation Subcard */}
      <div className="deposit-calc-subcard">
        {effectiveBonusPct > 0 && (
          <div className="bonus-badge-banner">
            <i className="fa-solid fa-gift" style={{ color: '#ffd700' }}></i>
            <span>
              {t(`প্রতি ডিপোজিটে ${effectiveBonusPct}% বোনাস`, `${effectiveBonusPct}% Bonus on Every Deposit`)}
            </span>
          </div>
        )}

        <div className="calc-data-row">
          <span className="calc-label">{t('ডিপোজিট পরিমাণ:', 'Deposit Amount:')}</span>
          <span className="calc-val-white">৳ {amount || 0}</span>
        </div>

        {effectiveBonusPct > 0 && (
          <div className="calc-data-row">
            <span className="calc-label">{t(`বোনাস (${effectiveBonusPct}% Bonus):`, `Bonus (${effectiveBonusPct}%):`)}</span>
            <span className="calc-val-cyan">+ ৳ {calcBonus}</span>
          </div>
        )}

        <hr style={{ border: 'none', borderTop: '1px solid #1e293b', margin: '10px 0' }} />

        <div className="calc-data-row">
          <span style={{ color: '#fbbf24', fontWeight: 900, fontSize: '14.5px' }}>
            {t('মোট ওয়ালেট ব্যালেন্স:', 'Total Wallet Balance:')}
          </span>
          <span className="calc-val-gold">৳ {calcTotal}</span>
        </div>
      </div>

      <button
        type="button"
        className="deposit-btn-gold"
        onClick={handlePay}
        disabled={submitting || filteredGateways.length === 0}
        style={{ opacity: submitting || filteredGateways.length === 0 ? 0.65 : 1 }}
      >
        <span>
          {submitting ? t('অপেক্ষা করুন...', 'Please wait...') : t('Payment করুন', 'Make Payment')}
        </span>
        <span>→</span>
      </button>

      {/* Recent Auto Payment */}
      <div className="auto-dep-recent">
        <div className="auto-dep-recent-head">
          <span>
            <i className="fa-solid fa-clock-rotate-left" style={{ color: '#fbbf24' }}></i> {t('সাম্প্রতিক অটো পেমেন্ট', 'Recent Auto Payment')}
          </span>
          {recent.length > 0 && <span className="auto-dep-recent-count">{t(`সর্বশেষ ${recent.length}টি`, `Latest ${recent.length}`)}</span>}
        </div>

        {recent.length === 0 ? (
          <div className="auto-dep-empty">{t('এখনও কোনো অটো পেমেন্ট নেই।', 'No automatic payments yet.')}</div>
        ) : (
          recent.map((r) => {
            const st = STATUS_TEXT[r.status] || STATUS_TEXT.pending;
            const isReopening = reopeningRef === r.reference;
            return (
              <div key={r.reference} className="auto-dep-row">
                <div style={{ minWidth: 0 }}>
                  <div className="auto-dep-row-amount">৳ {parseFloat(r.amount || 0).toLocaleString()}</div>
                  <div className="auto-dep-row-meta">
                    {formatWhen(r.created_at)}
                    {r.method_name ? ` · ${r.method_name}` : ''}
                    {r.payment_type ? ` (${r.payment_type})` : ''}
                  </div>
                  <div className="auto-dep-mono">{r.reference}</div>
                </div>
                <div className="auto-dep-row-actions">
                  <span className="auto-dep-status" style={{ color: st[2], borderColor: `${st[2]}55`, background: `${st[2]}1a` }}>
                    {t(st[0], st[1])}
                  </span>
                  {r.can_reopen && (
                    <button
                      type="button"
                      className="auto-dep-reopen-btn"
                      onClick={() => handleReopen(r.reference)}
                      disabled={Boolean(reopeningRef)}
                    >
                      <i className="fa-solid fa-arrow-up-right-from-square"></i>{' '}
                      {isReopening ? t('খুলছে...', 'Opening...') : 'Reopen'}
                    </button>
                  )}
                </div>
              </div>
            );
          })
        )}
      </div>
    </div>
  );
}
