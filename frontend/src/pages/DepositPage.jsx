import React, { useState, useEffect, useMemo } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';
import { useNavigate } from 'react-router-dom';
import AutoDepositPanel from '../components/AutoDepositPanel';

const renderMethodIcon = (method, size = 20) => {
  if (method?.logo) {
    return (
      <img
        src={method.logo.startsWith('/') ? method.logo : `/${method.logo}`}
        alt={method.name}
        style={{ width: `${size}px`, height: `${size}px`, objectFit: 'contain' }}
        onError={(e) => {
          e.target.style.display = 'none';
        }}
      />
    );
  }
  const name = (method?.name || '').toLowerCase();
  if (name.includes('bkash')) {
    return (
      <svg width={size} height={size} viewBox="0 0 24 24" fill="#e2136e">
        <path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
      </svg>
    );
  }
  if (name.includes('nagad')) {
    return (
      <svg width={size} height={size} viewBox="0 0 24 24" fill="#f97316">
        <path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/>
        <circle cx="12" cy="16.5" r="1"/>
      </svg>
    );
  }
  if (name.includes('rocket')) {
    return (
      <svg width={size} height={size} viewBox="0 0 24 24" fill="#a855f7">
        <path d="M4 10v7h3v-7H4zm6 0v7h3v-7h-3zM2 22h19v-3H2v3zm14-12v7h3v-7h-3zm-5-9L2 6v2h19V6l-10-5z"/>
      </svg>
    );
  }
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="#38bdf8">
      <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/>
    </svg>
  );
};

const formatDateTime = (dateStr) => {
  if (!dateStr) return 'N/A';
  try {
    const d = new Date(dateStr);
    return d.toLocaleString('en-GB', {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      hour12: true,
    });
  } catch (e) {
    return dateStr;
  }
};

const DEFAULT_DEPOSIT_METHODS = [
  { id: 1, name: 'bKash', type: 'Agent', number: '01700000000', account_number: '01700000000', min_amount: 100, max_amount: 50000, is_active: true },
  { id: 2, name: 'Nagad', type: 'Agent', number: '01800000000', account_number: '01800000000', min_amount: 100, max_amount: 50000, is_active: true },
  { id: 3, name: 'Rocket', type: 'Agent', number: '01900000000', account_number: '01900000000', min_amount: 100, max_amount: 50000, is_active: true },
];

export default function DepositPage() {
  const { user, isAuthenticated, loading: authLoading, openLoginModal, showToast, refreshBalance } = useAuth();
  const { t } = useLang();
  const navigate = useNavigate();

  const [loading, setLoading] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [depositData, setDepositData] = useState(() => ({
    success: true,
    methods: DEFAULT_DEPOSIT_METHODS,
    min_deposit: 100,
    max_deposit: 50000,
  }));

  // Wizard state: Default to 'Agent' per user requirement
  const [step, setStep] = useState(1);
  const [accountType, setAccountType] = useState('Agent');
  const [selectedMethod, setSelectedMethod] = useState(() => DEFAULT_DEPOSIT_METHODS[0]);
  const [amount, setAmount] = useState('');
  const [transactionId, setTransactionId] = useState('');
  const [senderNumber, setSenderNumber] = useState('');

  // Countdown timer for Step 2
  const [timeLeft, setTimeLeft] = useState(300); // 5 minutes

  const loadData = async (force = true) => {
    try {
      const res = await api.getDepositData(force);
      if (res && res.success) {
        setDepositData(res);
        if (res.methods && res.methods.length > 0) {
          // Prioritize Agent as default
          const agentMethod = res.methods.find((m) => (m.type || '').toLowerCase() === 'agent');
          if (agentMethod) {
            setSelectedMethod(agentMethod);
            setAccountType('Agent');
          } else {
            const firstMethod = res.methods[0];
            setSelectedMethod(firstMethod);
            if (firstMethod.type) {
              setAccountType(firstMethod.type);
            }
          }
        }
      }
    } catch (err) {
      console.error('Failed to load deposit data:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (!authLoading) {
      if (isAuthenticated) {
        loadData();
      } else {
        setLoading(false);
      }
    }
  }, [isAuthenticated, authLoading]);

  // Timer countdown
  useEffect(() => {
    if (step !== 2) return;
    setTimeLeft(300);
    const interval = setInterval(() => {
      setTimeLeft((prev) => (prev > 0 ? prev - 1 : 0));
    }, 1000);
    return () => clearInterval(interval);
  }, [step]);

  const timerDisplay = useMemo(() => {
    const mins = Math.floor(timeLeft / 60);
    const secs = timeLeft % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
  }, [timeLeft]);

  const availableAccountTypes = useMemo(() => {
    if (!depositData?.methods) return ['Agent', 'Personal'];
    const types = new Set();
    const hasAgent = depositData.methods.some((m) => (m.type || '').toLowerCase() === 'agent');
    if (hasAgent) types.add('Agent');
    depositData.methods.forEach((m) => {
      if (m.type) types.add(m.type);
      else types.add('Personal');
    });
    return Array.from(types);
  }, [depositData]);

  const filteredMethods = useMemo(() => {
    if (!depositData?.methods) return [];
    return depositData.methods.filter((m) => {
      const mType = (m.type || 'Personal').toLowerCase();
      return mType === accountType.toLowerCase();
    });
  }, [depositData, accountType]);

  const bonusPercentage = depositData?.bonus_percentage ?? depositData?.depositBonusPercentage ?? 3;
  const calcBonus = useMemo(() => {
    const num = parseFloat(amount) || 0;
    return ((num * bonusPercentage) / 100).toFixed(2);
  }, [amount, bonusPercentage]);

  const calcTotal = useMemo(() => {
    const num = parseFloat(amount) || 0;
    const bonus = (num * bonusPercentage) / 100;
    return (num + bonus).toFixed(2);
  }, [amount, bonusPercentage]);

  const handleSelectAccountType = (type) => {
    setAccountType(type);
    const firstMatching = depositData?.methods?.find(
      (m) => (m.type || 'Personal').toLowerCase() === type.toLowerCase()
    );
    if (firstMatching) {
      setSelectedMethod(firstMatching);
    }
  };

  const getMinDepositAmount = () => {
    if (selectedMethod && selectedMethod.min_amount) {
      return parseFloat(selectedMethod.min_amount) || 100;
    }
    return parseFloat(depositData?.min_deposit) || 100;
  };

  const getMaxDepositAmount = () => {
    if (selectedMethod && selectedMethod.max_amount) {
      return parseFloat(selectedMethod.max_amount) || 50000;
    }
    return parseFloat(depositData?.max_deposit) || 50000;
  };

  const handleAmountFocus = (e) => {
    if (amount !== '') {
      setTimeout(() => {
        e.target?.select?.();
      }, 10);
    }
  };

  const getQuickAmounts = () => {
    const min = Math.round(getMinDepositAmount());
    const max = Math.round(getMaxDepositAmount());
    if (min >= max) return [min];

    const middle = [500, 1000, 2000, 5000, 10000].filter((v) => v > min && v < max);
    return [min, ...middle, max];
  };

  const goToStep2 = () => {
    const num = parseFloat(amount);
    if (!amount || isNaN(num) || num <= 0) {
      showToast('warning', t('অনুগ্রহ করে ডিপোজিট পরিমাণ লিখুন', 'Please enter deposit amount'));
      return;
    }
    const min = getMinDepositAmount();
    const max = parseFloat(selectedMethod?.max_amount || depositData?.max_deposit || 50000);

    if (num < min) {
      showToast('warning', `${t('সর্বনিম্ন ডিপোজিট পরিমাণ ৳', 'Minimum deposit is ৳')}${min}`);
      return;
    }
    if (num > max) {
      showToast('warning', `${t('সর্বোচ্চ ডিপোজিট পরিমাণ ৳', 'Maximum deposit is ৳')}${max}`);
      return;
    }
    if (!selectedMethod) {
      showToast('warning', t('দয়া করে পেমেন্ট মেথড নির্বাচন করুন', 'Please select a payment method'));
      return;
    }
    setStep(2);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const copyReceiverNumber = () => {
    const num = selectedMethod?.account_number || selectedMethod?.number || '01700000000';
    navigator.clipboard.writeText(num);
    showToast('success', t('নম্বর কপি করা হয়েছে!', 'Number copied!'));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!transactionId.trim()) {
      showToast('warning', t('ট্রানজেকশন আইডি প্রদান করুন', 'Please provide Transaction ID'));
      return;
    }

    try {
      setSubmitting(true);
      const res = await api.submitDeposit({
        deposit_method_id: selectedMethod?.id,
        amount: parseFloat(amount),
        source: 'admin',
        account_type: accountType,
        transaction_id: transactionId.trim().toUpperCase(),
        sender_number: user?.phone || '',
        receiver_number: selectedMethod?.account_number || selectedMethod?.number || '',
      });

      if (res && res.success) {
        showToast('success', res.message || t('ডিপোজিট আবেদন সফলভাবে জমা দেওয়া হয়েছে!', 'Deposit request submitted successfully!'));
        setStep(1);
        setTransactionId('');
        loadData();
        refreshBalance();
      } else {
        showToast('error', res?.message || t('ডিপোজিট জমা দিতে সমস্যা হয়েছে', 'Deposit failed'));
      }
    } catch (err) {
      const msg = err.data?.message || err.message || t('ডিপোজিট অনুরোধ ব্যর্থ হয়েছে', 'Deposit request failed');
      showToast('error', msg);
    } finally {
      setSubmitting(false);
    }
  };

  if (loading && !depositData) {
    return (
      <div style={{ padding: '60px 20px', textAlign: 'center' }}>
        <p style={{ color: '#94a3b8', fontSize: '13px' }}>{t('ডিপোজিট প্রস্তুত হচ্ছে...', 'Preparing deposit...')}</p>
      </div>
    );
  }

  if (!isAuthenticated) {
    return (
      <div style={{ maxWidth: '480px', margin: '60px auto', padding: '36px 20px', textAlign: 'center', background: 'var(--card-bg, #0f172a)', borderRadius: '16px', border: '1px solid var(--border-color, #334155)', boxShadow: '0 8px 32px rgba(0,0,0,0.4)' }}>
        <div style={{ width: '64px', height: '64px', borderRadius: '50%', background: 'rgba(245, 158, 11, 0.1)', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 18px' }}>
          <i className="fa-solid fa-wallet" style={{ fontSize: '28px', color: 'var(--brand-primary, #ffd700)' }}></i>
        </div>
        <h3 style={{ color: '#fff', fontSize: '18px', fontWeight: '800', marginBottom: '8px' }}>{t('লগইন প্রয়োজন', 'Login Required')}</h3>
        <p style={{ color: '#94a3b8', fontSize: '13px', lineHeight: '1.5', marginBottom: '22px' }}>
          {t('ডিপোজিট করতে অনুগ্রহ করে একাউন্টে লগইন করুন।', 'Please log in to your account to make a deposit.')}
        </p>
        <button
          type="button"
          onClick={openLoginModal}
          style={{
            background: 'linear-gradient(135deg, var(--brand-secondary, #ff8008), var(--brand-primary, #ffc837))',
            color: '#000',
            fontWeight: '800',
            border: 'none',
            borderRadius: '10px',
            padding: '12px 30px',
            cursor: 'pointer',
            fontSize: '14px',
            boxShadow: '0 4px 15px rgba(255, 128, 8, 0.4)'
          }}
        >
          {t('লগইন করুন', 'Login Now')}
        </button>
      </div>
    );
  }

  return (
    <div className="deposit-page-wrapper">
      {/* MAIN DEPOSIT CARD */}
      <div className="deposit-main-card">
        {depositData?.payment_mode === 'automatic' ? (
          <AutoDepositPanel
            config={depositData.auto_deposit}
            bonusPercentage={bonusPercentage}
            t={t}
            showToast={showToast}
            refreshBalance={refreshBalance}
            onUpdated={loadData}
          />
        ) : (
        <>
        {/* Wizard Steps Header */}
        <div className="wizard-steps-header">
          <div className="step-indicator-item" onClick={() => setStep(1)}>
            <div className={`step-circle ${step === 1 ? 'active' : 'inactive'}`}>1</div>
            <div className={`step-text ${step === 1 ? 'active' : 'inactive'}`}>
              <div>{t('১. পরিমাণ', '1. Amount')}</div>
              <div>{t('নির্বাচন', 'Selection')}</div>
            </div>
          </div>

          <div className="step-divider-line"></div>

          <div className="step-indicator-item" onClick={goToStep2}>
            <div className={`step-circle ${step === 2 ? 'active' : 'inactive'}`}>2</div>
            <div className={`step-text ${step === 2 ? 'active' : 'inactive'}`}>
              <div>{t('২. পেমেন্ট ও', '2. Payment &')}</div>
              <div>{t('কনফার্মেশন', 'Confirmation')}</div>
            </div>
          </div>
        </div>

        {/* STEP 1 */}
        {step === 1 && (
          <div>
            {/* Method & Account Type Selector */}
            <div className="method-selector-subcard">
              {/* Account Type Tabs */}
              <div className="account-type-grid">
                {availableAccountTypes.map((type) => (
                  <div
                    key={type}
                    className={`account-type-pill ${accountType.toLowerCase() === type.toLowerCase() ? 'active' : 'inactive'}`}
                    onClick={() => handleSelectAccountType(type)}
                  >
                    {type}
                  </div>
                ))}
              </div>

              {/* Gateway Methods Grid */}
              <div className="gateway-methods-grid">
                {filteredMethods.map((method) => {
                  const isSelected = selectedMethod && selectedMethod.id === method.id;
                  return (
                    <div
                      key={method.id}
                      className={`gateway-method-tile ${isSelected ? 'active' : 'inactive'}`}
                      onClick={() => setSelectedMethod(method)}
                    >
                      {renderMethodIcon(method, 20)}
                      <span className="gateway-method-title">{method.name}</span>
                    </div>
                  );
                })}

                {filteredMethods.length === 0 && (
                  <div
                    style={{
                      gridColumn: '1 / -1',
                      textAlign: 'center',
                      padding: '14px 10px',
                      color: '#94a3b8',
                      fontSize: '12px',
                      background: '#080c14',
                      borderRadius: '12px',
                      border: '1px dashed #334155',
                    }}
                  >
                    {t('এই ক্যাটাগরিতে কোনো পেমেন্ট মেথড সক্রিয় নেই।', 'No active payment methods in this category.')}
                  </div>
                )}
              </div>
            </div>

            {/* Deposit Amount Input */}
            <div style={{ marginTop: '16px' }}>
              <label className="field-custom-label">{t('ডিপোজিট পরিমাণ (টাকা)', 'Deposit Amount (BDT)')}</label>
              <div className="custom-input-card">
                <span style={{ color: '#fbbf24', fontSize: '18px', fontWeight: 900 }}>৳</span>
                <input
                  type="number"
                  value={amount}
                  onChange={(e) => setAmount(e.target.value)}
                  onFocus={handleAmountFocus}
                  onClick={handleAmountFocus}
                  placeholder={`${getMinDepositAmount()} - ${getMaxDepositAmount()}`}
                  min="1"
                  step="any"
                  className="custom-input-field"
                />
              </div>

              {/* Quick Amount Pills */}
              <div className="quick-amount-grid">
                {getQuickAmounts().map((amt) => (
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

            {/* Calculation Subcard */}
            <div className="deposit-calc-subcard">
              {bonusPercentage > 0 && (
                <div className="bonus-badge-banner">
                  <i className="fa-solid fa-gift" style={{ color: '#ffd700' }}></i>
                  <span>
                    {t(`প্রতি ডিপোজিটে ${bonusPercentage}% বোনাস`, `${bonusPercentage}% Bonus on Every Deposit`)}
                  </span>
                </div>
              )}

              <div className="calc-data-row">
                <span className="calc-label">{t('ডিপোজিট পরিমাণ:', 'Deposit Amount:')}</span>
                <span className="calc-val-white">৳ {amount || 0}</span>
              </div>

              {bonusPercentage > 0 && (
                <div className="calc-data-row">
                  <span className="calc-label">{t(`বোনাস (${bonusPercentage}% Bonus):`, `Bonus (${bonusPercentage}%):`)}</span>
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

            {/* Next Step Button */}
            <button type="button" className="deposit-btn-gold" onClick={goToStep2}>
              <span>{t('পরবর্তী ধাপ', 'Next Step')}</span>
              <span>→</span>
            </button>
          </div>
        )}

        {/* STEP 2 */}
        {step === 2 && (
          <div>
            {/* Countdown Timer */}
            <div className="timer-countdown-card">
              <div style={{ fontSize: '13px', fontWeight: 700, color: '#cbd5e1' }}>
                {t('পেমেন্ট সম্পন্ন করার অবশিষ্ট সময়', 'Remaining time to complete payment')}
              </div>
              <div className="timer-neon-digits">{timerDisplay}</div>
            </div>

            {/* Receiver Info Card */}
            <div className="receiver-info-card">
              <div className="receiver-header-row">
                <span style={{ fontSize: '12.5px', fontWeight: 700, color: '#ffffff' }}>
                  {t('নিচে দেওয়া নম্বরে', 'To the number below')}{' '}
                  {accountType.toLowerCase() === 'agent' ? t('ক্যাশ-আউট', 'Cash Out') : t('সেন্ড মানি', 'Send Money')}{' '}
                  {t('করুন:', 'do:')}
                </span>
                <span className="receiver-badge-pill">
                  {selectedMethod?.name || 'bKash'} {accountType}
                </span>
              </div>

              {/* Number Pill + Copy Button */}
              <div className="receiver-number-pill">
                <span
                  style={{
                    color: '#00ffcc',
                    fontSize: '19px',
                    fontWeight: 900,
                    fontFamily: 'monospace',
                    letterSpacing: '0.5px',
                    textShadow: '0 0 10px rgba(0, 255, 204, 0.6)',
                  }}
                >
                  {selectedMethod?.account_number || selectedMethod?.number || '01700112233'}
                </span>
                <button type="button" className="copy-amber-btn" onClick={copyReceiverNumber}>
                  <i className="fa-solid fa-copy"></i>
                  <span>{t('কপি', 'Copy')}</span>
                </button>
              </div>

              <div style={{ fontSize: '12px', color: '#94a3b8', lineHeight: 1.6 }}>
                <div>
                  1. {t('উপরে প্রদত্ত নম্বরে ঠিক ৳', 'To the number above, send exactly ৳')}{' '}
                  <strong style={{ color: '#fff' }}>{amount}</strong>{' '}
                  {accountType.toLowerCase() === 'agent' ? t('ক্যাশ-আউট', 'Cash Out') : t('সেন্ড মানি', 'Send Money')}{' '}
                  {t('করুন।', '.')}
                </div>
                <div>2. {t('পেমেন্ট সম্পন্ন হওয়ার পর প্রাপ্ত TrxID নিচে লিখুন।', 'Enter the TrxID received after payment below.')}</div>
              </div>
            </div>

            {/* Form */}
            <form onSubmit={handleSubmit}>
              <div style={{ marginBottom: '16px' }}>
                <label className="field-custom-label">{t('ট্রানজেকশন আইডি', 'Transaction ID (TrxID)')}</label>
                <div className="custom-input-card">
                  <i className="fa-solid fa-receipt" style={{ color: '#fbbf24' }}></i>
                  <input
                    type="text"
                    value={transactionId}
                    onChange={(e) => setTransactionId(e.target.value)}
                    placeholder="9J87X6K2PL"
                    required
                    className="custom-input-field"
                    style={{ textTransform: 'uppercase', fontFamily: 'monospace', letterSpacing: '1px' }}
                  />
                </div>
              </div>

              <div className="step2-actions-grid">
                <button type="button" className="back-nav-btn" onClick={() => setStep(1)}>
                  ← {t('পেছনে', 'Back')}
                </button>
                <button
                  type="submit"
                  className="deposit-btn-gold"
                  disabled={submitting}
                  style={{ marginTop: 0, borderRadius: '12px', padding: '13px', fontSize: '14.5px' }}
                >
                  {submitting ? t('যাচাই হচ্ছে...', 'Submitting...') : t('কনফার্ম করুন', 'Confirm & Submit')}
                </button>
              </div>
            </form>
          </div>
        )}
        </>
        )}
      </div>

      {/* DEPOSIT HISTORY */}
      <div className="deposit-history-card">
        <h3 className="deposit-history-title">
          <i className="fa-solid fa-clock-rotate-left" style={{ color: '#fbbf24' }}></i>
          <span>{t('ডিপোজিট ইতিহাস', 'Deposit History')}</span>
        </h3>

        <div className="deposit-history-header-bar">
          <span>{t('তারিখ', 'Date')}</span>
          <span>{t('মেথড', 'Method')}</span>
          <span>{t('পরিমাণ', 'Amount')}</span>
          <span>{t('TRXID', 'TrxID')}</span>
          <span>{t('স্ট্যাটাস', 'Status')}</span>
        </div>

        <div className="deposit-history-list">
          {depositData?.deposits && depositData.deposits.length > 0 ? (
            depositData.deposits.map((dep) => (
              <div key={dep.id} className="deposit-history-row">
                <div style={{ color: '#94a3b8', fontSize: '10px' }}>
                  {formatDateTime(dep.created_at)}
                </div>
                <div style={{ color: '#fbbf24', fontWeight: 800, display: 'flex', flexDirection: 'column' }}>
                  <span>{dep.method_name || dep.deposit_method?.name || 'Gateway'}</span>
                  <span style={{ fontSize: '9px', fontWeight: 700, color: '#38bdf8' }}>
                    {String(dep.transaction_id || '').startsWith('MHPAY-') ? t('অটো ডিপোজিট', 'Auto Deposit') : t('ম্যানুয়াল ডিপোজিট', 'Manual Deposit')}
                  </span>
                </div>
                <div style={{ color: '#ffffff', fontWeight: 800 }}>৳ {parseFloat(dep.amount || 0).toLocaleString()}</div>
                <div style={{ color: '#cbd5e1', fontFamily: 'monospace', fontSize: '10px' }}>{dep.transaction_id}</div>
                <div>
                  <span className={`history-status-pill status-${(dep.status || '').toLowerCase()}`}>
                    {dep.status === 'approved' ? t('সফল', 'Approved') : dep.status === 'pending' ? t('অপেক্ষমাণ', 'Pending') : dep.status}
                  </span>
                </div>
              </div>
            ))
          ) : (
            <div style={{ textAlign: 'center', padding: '24px 10px', color: '#94a3b8', fontSize: '12px' }}>
              {t('এখনও কোনো ডিপোজিট হিস্টোরি নেই', 'No deposit records yet')}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
