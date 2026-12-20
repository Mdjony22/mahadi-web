import React, { useEffect, useMemo, useState } from 'react';
import { api } from '../services/api';

/**
 * Automatic (MHPay) withdrawal form. Methods, limits and required account fields come from the
 * gateway's /payment/withdraw/methods (fetched server-side). The server re-validates everything.
 */
/**
 * Gateway method logo. Any format the browser renders is supported (PNG, JPG/JPEG, WEBP, SVG, GIF, AVIF, ICO...);
 * the original URL is used as sent. If it fails to load, an http:// URL is retried once over https://
 * (the site only allows https images), then the default icon is shown.
 */
function MethodLogo({ url, name }) {
  const candidates = url ? (/^http:\/\//i.test(url) ? [url, url.replace(/^http:/i, 'https:')] : [url]) : [];
  const [attempt, setAttempt] = useState(0);

  if (attempt >= candidates.length) {
    return (
      <div className="withdraw-method-logo-box">
        <i className="fa-solid fa-bolt" style={{ color: '#f59e0b', fontSize: '20px' }}></i>
      </div>
    );
  }
  return (
    <div className="withdraw-method-logo-box">
      <img
        key={candidates[attempt]}
        src={candidates[attempt]}
        alt={name}
        loading="lazy"
        decoding="async"
        referrerPolicy="no-referrer"
        onError={() => setAttempt((a) => a + 1)}
        className="withdraw-method-logo-img"
      />
    </div>
  );
}

export default function AutoWithdrawPanel({ methods, amount, setAmount, maxBalance, phoneVerified, onRequirePhone, t, showToast, refreshBalance, onDone }) {
  const list = Array.isArray(methods) ? methods : [];
  const [code, setCode] = useState(list[0]?.code || '');
  const [fields, setFields] = useState({});
  const [submitting, setSubmitting] = useState(false);


  useEffect(() => {
    if (!list.find((m) => m.code === code) && list[0]) setCode(list[0].code);
  }, [list, code]);

  const method = useMemo(() => list.find((m) => m.code === code) || null, [list, code]);
  const min = parseFloat(method?.minAmount) || 0;
  const methodMax = parseFloat(method?.maxAmount) || 0;
  const max = Math.min(methodMax || Infinity, maxBalance || 0);

  const quickAmounts = useMemo(() => {
    const safeMin = Math.round(min > 0 ? min : 100);
    const safeMax = Math.round(methodMax);
    if (!safeMax || safeMin >= safeMax) {
      return [safeMin, 500, 1000, 2000, 5000, 10000].filter((v, i, a) => v >= safeMin && a.indexOf(v) === i);
    }
    const middle = [500, 1000, 2000, 5000, 10000].filter((v) => v > safeMin && v < safeMax);
    return [safeMin, ...middle, safeMax];
  }, [min, methodMax]);

  if (list.length === 0) {
    return (
      <div style={{ textAlign: 'center', padding: '22px 10px', color: '#94a3b8', fontSize: '12.5px' }}>
        <i className="fa-solid fa-circle-exclamation" style={{ color: '#fbbf24', marginRight: '6px' }}></i>
        {t('অটোমেটিক উইথড্র এই মুহূর্তে উপলব্ধ নয়। কিছুক্ষণ পর আবার চেষ্টা করুন।', 'Automatic withdrawal is temporarily unavailable. Please try again shortly.')}
      </div>
    );
  }

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (phoneVerified === false) {
      onRequirePhone?.();
      return;
    }
    const num = parseFloat(amount);
    if (!num || isNaN(num) || num <= 0) {
      showToast?.('warning', t('উইথড্র পরিমাণ লিখুন', 'Please enter amount'));
      return;
    }
    if ((min && num < min) || num > max) {
      showToast?.('warning', `${t('পরিমাণ হতে হবে', 'Amount must be between')} ৳${min} - ৳${Number.isFinite(max) ? max : ''}`);
      return;
    }
    for (const f of method.requiredFields || []) {
      if (f.required && !String(fields[f.key] || '').trim()) {
        showToast?.('warning', `${f.label} ${t('প্রয়োজন', 'is required')}`);
        return;
      }
    }

    try {
      setSubmitting(true);
      const account_details = {};
      (method.requiredFields || []).forEach((f) => {
        if (fields[f.key] !== undefined && fields[f.key] !== '') account_details[f.key] = String(fields[f.key]).trim();
      });
      const res = await api.submitAutoWithdraw({ method_code: method.code, amount: num, account_details });
      showToast?.(res?.success ? 'success' : 'error', res?.message);
      if (res?.success) {
        setAmount('');
        setFields({});
      }
      refreshBalance?.();
      onDone?.();
    } catch (err) {
      if (err.data?.requires_phone_verification) {
        onRequirePhone?.();
      }
      showToast?.('error', err.data?.message || err.message || t('উইথড্র ব্যর্থ হয়েছে', 'Withdrawal failed'));
      refreshBalance?.();
      onDone?.();
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <form onSubmit={handleSubmit}>
      <div>
        <label className="field-custom-label">
          <span>{t('১. উইথড্র মেথড নির্বাচন করুন:', '1. Select Withdrawal Method:')}</span>
          <span style={{ fontSize: '11px', color: '#38bdf8' }}>{method?.name || ''}</span>
        </label>
        <div className="withdraw-methods-grid">
          {list.map((m) => (
            <div
              key={m.code}
              className={`withdraw-method-tile ${m.code === code ? 'active' : 'inactive'}`}
              onClick={() => {
                setCode(m.code);
                setFields({});
              }}
            >
              <MethodLogo key={m.logoUrl || m.code} url={m.logoUrl} name={m.name} />
              <span className="withdraw-method-title">{m.name}</span>
            </div>
          ))}
        </div>
        {method?.description && <div style={{ color: '#94a3b8', fontSize: '11px', marginTop: '6px' }}>{method.description}</div>}
      </div>

      {(method?.requiredFields || []).map((f, idx) => (
        <div key={f.key} style={{ marginTop: '14px' }}>
          <label className="field-custom-label">
            <span>
              {idx + 2}. {f.label}
              {f.required ? ' *' : ''}
            </span>
          </label>
          <div className="custom-input-card">
            <i className={`fa-solid ${f.type === 'tel' ? 'fa-mobile-screen' : 'fa-pen'}`} style={{ color: '#fbbf24' }}></i>
            <input
              type={f.type === 'tel' ? 'tel' : f.type === 'number' ? 'number' : f.type === 'email' ? 'email' : 'text'}
              value={fields[f.key] || ''}
              onChange={(e) => setFields((prev) => ({ ...prev, [f.key]: e.target.value }))}
              placeholder={f.placeholder || (f.type === 'tel' ? '01XXXXXXXXX' : (f.label || ''))}
              maxLength={100}
              required={f.required}
              className="custom-input-field"
            />
          </div>
        </div>
      ))}

      <div style={{ marginTop: '14px' }}>
        <label className="field-custom-label">
          <span>
            {t('উইথড্র পরিমাণ', 'Withdrawal Amount')} (৳{min || 1} - ৳{method?.maxAmount || ''})
          </span>
        </label>
        <div className="custom-input-card">
          <span style={{ color: '#fbbf24', fontSize: '18px', fontWeight: 900 }}>৳</span>
          <input
            type="number"
            value={amount}
            onChange={(e) => setAmount(e.target.value)}
            placeholder={min && method?.maxAmount ? `${min} - ${method.maxAmount}` : String(min || '')}
            min={min || 1}
            step="any"
            required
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

      <button type="submit" disabled={submitting} className="withdraw-btn-gold" style={{ marginTop: '16px' }}>
        <span>{submitting ? t('অনুরোধ প্রসেসিং হচ্ছে...', 'Processing...') : t('অটো উইথড্র কনফার্ম করুন', 'Confirm Auto Withdrawal')}</span>
        <span>→</span>
      </button>
    </form>
  );
}
