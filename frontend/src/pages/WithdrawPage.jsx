import React, { useState, useEffect, useMemo } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';
import AutoWithdrawPanel from '../components/AutoWithdrawPanel';

// Live stage of an automatic (MHPay) payout, sent by the server as `auto_status`
const AUTO_STATUS = {
  REVIEW: { bn: 'রিভিউ', en: 'REVIEW', cls: 'status-review' },
  PENDING: { bn: 'অপেক্ষমাণ', en: 'PENDING', cls: 'status-pending' },
  RECEIVE: { bn: 'রিসিভ', en: 'Receive', cls: 'status-receive' },
  COMPLETED: { bn: 'সম্পন্ন', en: 'COMPLETED', cls: 'status-approved' },
  REJECTED: { bn: 'বাতিল', en: 'REJECTED', cls: 'status-rejected' },
};

const renderMethodIcon = (method, size = 34) => {
  if (method?.logo) {
    return (
      <div className="withdraw-method-logo-box">
        <img
          src={method.logo.startsWith('/') ? method.logo : `/${method.logo}`}
          alt={method.name}
          className="withdraw-method-logo-img"
          onError={(e) => {
            e.target.style.display = 'none';
          }}
        />
      </div>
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

const DEFAULT_WITHDRAW_METHODS = [
  { id: 1, name: 'bKash', min_amount: 300, max_amount: 25000, is_active: true },
  { id: 2, name: 'Nagad', min_amount: 300, max_amount: 25000, is_active: true },
  { id: 3, name: 'Rocket', min_amount: 300, max_amount: 25000, is_active: true },
];

export default function WithdrawPage() {
  const { user, isAuthenticated, loading: authLoading, openLoginModal, showToast, refreshBalance } = useAuth();
  const { t } = useLang();

  const [loading, setLoading] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [withdrawData, setWithdrawData] = useState(() => ({
    success: true,
    methods: DEFAULT_WITHDRAW_METHODS,
    wallet: { balance: user?.balance || 0, bonus_balance: user?.bonus_balance || 0 },
    recent_withdrawals: [],
    agent_requests: [],
  }));

  const [mode, setMode] = useState('gateway'); // 'gateway' | 'agent'
  const [historyTab, setHistoryTab] = useState('gateway'); // 'gateway' | 'agent'

  const handleModeChange = (newMode) => {
    setMode(newMode);
    setHistoryTab(newMode);
    setVerifyError(null);
    setVerifyingAgent(false);
  };

  // Gateway mode state
  const [gatewaySelectedMethod, setGatewaySelectedMethod] = useState(() => DEFAULT_WITHDRAW_METHODS[0]);
  const [gatewayAccountNumber, setGatewayAccountNumber] = useState('');
  const [gatewayAmount, setGatewayAmount] = useState('');

  // Agent mode state
  const [agentSelectedMethod, setAgentSelectedMethod] = useState(() => DEFAULT_WITHDRAW_METHODS[0]);
  const [agentIdentifier, setAgentIdentifier] = useState('');
  const [verifiedAgent, setVerifiedAgent] = useState(null);
  const [verifyingAgent, setVerifyingAgent] = useState(false);
  const [verifyError, setVerifyError] = useState(null);
  const [agentAccountNumber, setAgentAccountNumber] = useState('');
  const [agentAmount, setAgentAmount] = useState('');

  // Phone OTP Verification Gate state
  const [showPhoneVerifyModal, setShowPhoneVerifyModal] = useState(false);
  const [withdrawPhoneOtp, setWithdrawPhoneOtp] = useState('');
  const [withdrawPhoneCooldown, setWithdrawPhoneCooldown] = useState(0);
  const [sendingWithdrawOtp, setSendingWithdrawOtp] = useState(false);
  const [verifyingWithdrawOtp, setVerifyingWithdrawOtp] = useState(false);

  useEffect(() => {
    if (withdrawPhoneCooldown <= 0) return;
    const timer = setInterval(() => {
      setWithdrawPhoneCooldown((prev) => (prev > 0 ? prev - 1 : 0));
    }, 1000);
    return () => clearInterval(timer);
  }, [withdrawPhoneCooldown]);

  const handleSendWithdrawOtp = async () => {
    if (withdrawPhoneCooldown > 0) return;
    try {
      setSendingWithdrawOtp(true);
      const res = await api.sendPhoneOtp();
      if (res.success) {
        showToast('success', res.message || t('ভেরিফিকেশন কোড পাঠানো হয়েছে', 'Verification code sent!'));
        setWithdrawPhoneCooldown(res.cooldown_seconds || 60);
      } else {
        showToast('error', res.message || t('কোড পাঠানো যায়নি', 'Failed to send OTP'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('কোড পাঠানো যায়নি', 'Failed to send OTP'));
    } finally {
      setSendingWithdrawOtp(false);
    }
  };

  const handleVerifyWithdrawOtp = async (e) => {
    e.preventDefault();
    if (!withdrawPhoneOtp.trim()) return;
    try {
      setVerifyingWithdrawOtp(true);
      const res = await api.verifyPhoneOtp(withdrawPhoneOtp.trim());
      if (res.success) {
        showToast('success', res.message || t('ফোন নম্বর ভেরিফাই সম্পন্ন হয়েছে! এখন উইথড্র করতে পারেন।', 'Phone verified! You can now withdraw.'));
        setWithdrawPhoneOtp('');
        setShowPhoneVerifyModal(false);
        loadData(true);
      } else {
        showToast('error', res.message || t('যাচাই ব্যর্থ হয়েছে', 'Verification failed'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('যাচাই ব্যর্থ হয়েছে', 'Verification failed'));
    } finally {
      setVerifyingWithdrawOtp(false);
    }
  };

  const loadData = async (force = true) => {
    try {
      const res = await api.getWithdrawData(force);
      if (res && res.success) {
        setWithdrawData(res);
        if (res.methods && res.methods.length > 0) {
          setGatewaySelectedMethod(res.methods[0]);
          setAgentSelectedMethod(res.methods[0]);
        }
      }
    } catch (err) {
      console.error('Failed to load withdraw data:', err);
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

  const maxBalance = useMemo(() => {
    if (withdrawData?.withdrawable_balance !== undefined && withdrawData?.withdrawable_balance !== null) {
      return parseFloat(withdrawData.withdrawable_balance) || 0;
    }
    if (user?.withdrawable_balance !== undefined && user?.withdrawable_balance !== null) {
      return parseFloat(user.withdrawable_balance) || 0;
    }
    return 0;
  }, [withdrawData, user]);

  const nonWithdrawableBalance = useMemo(() => {
    if (withdrawData?.non_withdrawable_balance !== undefined) {
      return parseFloat(withdrawData.non_withdrawable_balance);
    }
    if (user?.non_withdrawable_balance !== undefined) {
      return parseFloat(user.non_withdrawable_balance);
    }
    return 0;
  }, [withdrawData, user]);

  const totalAccountBalance = useMemo(() => {
    if (withdrawData?.total_balance !== undefined) {
      return parseFloat(withdrawData.total_balance);
    }
    if (user?.balance !== undefined) {
      return parseFloat(user.balance);
    }
    return maxBalance + nonWithdrawableBalance;
  }, [withdrawData, user, maxBalance, nonWithdrawableBalance]);

  const isSkipTurnover = Boolean(withdrawData?.skip_turnover ?? user?.skip_turnover);

  const formatMoney = (val) => {
    const num = parseFloat(val);
    return isNaN(num) ? '0.00' : num.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  const getGatewayMinAmount = () => {
    return gatewaySelectedMethod && gatewaySelectedMethod.min_amount ? (parseFloat(gatewaySelectedMethod.min_amount) || 300) : 300;
  };

  const handleGatewayAmountFocus = (e) => {
    if (!gatewayAmount || gatewayAmount === '' || parseFloat(gatewayAmount) <= 0) {
      const min = getGatewayMinAmount();
      setGatewayAmount(min);
    }
    setTimeout(() => {
      e.target?.select?.();
    }, 10);
  };

  const getAgentMinAmount = () => {
    return agentSelectedMethod && agentSelectedMethod.min_amount ? (parseFloat(agentSelectedMethod.min_amount) || 100) : 100;
  };

  const handleAgentAmountFocus = (e) => {
    if (!agentAmount || agentAmount === '' || parseFloat(agentAmount) <= 0) {
      const min = getAgentMinAmount();
      setAgentAmount(min);
    }
    setTimeout(() => {
      e.target?.select?.();
    }, 10);
  };

  const getGatewayQuickAmounts = () => {
    const min = getGatewayMinAmount();
    const max = gatewaySelectedMethod && gatewaySelectedMethod.max_amount ? (parseFloat(gatewaySelectedMethod.max_amount) || 25000) : 25000;
    
    const standard = [500, 1000, 2000, 5000, 10000, 15000, 20000];
    let intermediates = standard.filter((v) => v > min && v < max);
    
    if (intermediates.length < 2 && max > min) {
      const step = (max - min) / 4;
      intermediates = [
        Math.round((min + step) / 100) * 100,
        Math.round((min + step * 2) / 100) * 100,
        Math.round((min + step * 3) / 100) * 100,
      ].filter((v) => v > min && v < max);
    }
    
    const list = [min, ...intermediates];
    if (max > min && !list.includes(max)) {
      list.push(max);
    }
    return [...new Set(list)].sort((a, b) => a - b);
  };

  const getAgentQuickAmounts = () => {
    const min = agentSelectedMethod && agentSelectedMethod.min_amount ? (parseFloat(agentSelectedMethod.min_amount) || 100) : 100;
    const max = agentSelectedMethod && agentSelectedMethod.max_amount ? (parseFloat(agentSelectedMethod.max_amount) || 50000) : 50000;
    
    const standard = [500, 1000, 2000, 5000, 10000, 15000, 20000];
    let intermediates = standard.filter((v) => v > min && v < max);
    
    if (intermediates.length < 2 && max > min) {
      const step = (max - min) / 4;
      intermediates = [
        Math.round((min + step) / 100) * 100,
        Math.round((min + step * 2) / 100) * 100,
        Math.round((min + step * 3) / 100) * 100,
      ].filter((v) => v > min && v < max);
    }
    
    const list = [min, ...intermediates];
    if (max > min && !list.includes(max)) {
      list.push(max);
    }
    return [...new Set(list)].sort((a, b) => a - b);
  };

  const isValidBdMobile = (num) => {
    if (!num) return false;
    const clean = num.trim().replace(/\D/g, '');
    return clean.length >= 8 && clean.length <= 16;
  };

  const isBank = (method) => {
    const name = (method?.name || '').toLowerCase();
    return name.includes('bank') || name.includes('brac') || name.includes('city') || name.includes('islami');
  };

  const handleVerifyAgent = async (overrideIdentifier = null) => {
    const ident = (typeof overrideIdentifier === 'string' ? overrideIdentifier : agentIdentifier).trim();
    if (!ident) {
      showToast('warning', t('এজেন্ট কোড বা ইউজারনেম লিখুন', 'Enter agent code or username'));
      return;
    }

    try {
      setVerifyingAgent(true);
      setVerifyError(null);
      const res = await api.verifyAgent(ident);
      if (res && (res.success || res.valid) && res.agent) {
        setVerifiedAgent(res.agent);
        setAgentIdentifier(res.agent.code || ident);
        showToast('success', t('এজেন্ট সফলভাবে যাচাই হয়েছে!', 'Agent verified successfully!'));
      } else {
        setVerifiedAgent(null);
        setVerifyError(res?.message || t('সঠিক এজেন্ট কোড পাওয়া যায়নি', 'Agent not found'));
      }
    } catch (err) {
      setVerifiedAgent(null);
      setVerifyError(err.data?.message || err.message || t('এজেন্ট যাচাইকরণ ব্যর্থ হয়েছে', 'Agent verification failed'));
    } finally {
      setVerifyingAgent(false);
    }
  };

  const handleGatewaySubmit = async (e) => {
    e.preventDefault();
    if (withdrawData?.phone_verified === false) {
      setShowPhoneVerifyModal(true);
      showToast('warning', t('উইথড্র করার আগে ফোন নম্বর ভেরিফাই করা আবশ্যক।', 'Phone verification is required before withdrawal.'));
      return;
    }
    if (!gatewaySelectedMethod) {
      showToast('warning', t('পেমেন্ট গেটওয়ে নির্বাচন করুন', 'Select payment gateway'));
      return;
    }
    if (!isBank(gatewaySelectedMethod) && !isValidBdMobile(gatewayAccountNumber)) {
      showToast('warning', t('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (যেমন: 013xxxxxx26)', 'Valid 11-digit mobile number required (e.g. 013xxxxxx26)'));
      return;
    }
    const amt = parseFloat(gatewayAmount);
    if (!amt || amt < 10) {
      showToast('warning', t('সর্বনিম্ন উত্তোলন পরিমাণ ১০ টাকা', 'Minimum withdrawal is 10 BDT'));
      return;
    }
    if (amt > maxBalance) {
      showToast('error', t(`উইথড্র করার জন্য শুধুমাত্র বেটিং উইনিং ব্যালেন্স উত্তোলনযোগ্য। আপনার উপলব্ধ উইনিং ব্যালেন্স ৳ ${formatMoney(maxBalance)}।`, `Only betting winning balance can be withdrawn. Your available winning balance is ৳ ${formatMoney(maxBalance)}.`));
      return;
    }

    try {
      setSubmitting(true);
      const res = await api.submitWithdraw({
        payment_method: gatewaySelectedMethod.name,
        account_number: gatewayAccountNumber.trim(),
        amount: amt,
      });

      if (res && res.success) {
        showToast('success', res.message || t('উত্তোলন অনুরোধ সফলভাবে জমা দেওয়া হয়েছে!', 'Withdrawal request submitted!'));
        setGatewayAccountNumber('');
        loadData(true);
        refreshBalance();
      } else {
        showToast('error', res?.message || t('উত্তোলন অনুরোধ ব্যর্থ হয়েছে', 'Withdrawal request failed'));
      }
    } catch (err) {
      if (err.data?.requires_phone_verification) {
        setShowPhoneVerifyModal(true);
      }
      const msg = err.data?.message || err.message || t('উইথড্র অনুরোধ ব্যর্থ হয়েছে', 'Withdrawal failed');
      showToast('error', msg);
    } finally {
      setSubmitting(false);
    }
  };

  const handleAgentSubmit = async (e) => {
    e.preventDefault();
    if (withdrawData?.phone_verified === false) {
      setShowPhoneVerifyModal(true);
      showToast('warning', t('উইথড্র করার আগে ফোন নম্বর ভেরিফাই করা আবশ্যক।', 'Phone verification is required before withdrawal.'));
      return;
    }
    if (!verifiedAgent) {
      showToast('warning', t('অনুগ্রহ করে প্রথমে একজন এজেন্ট কোড বা ইউজারনেম দিয়ে যাচাই করুন', 'Please verify an agent first'));
      return;
    }
    const amt = parseFloat(agentAmount);
    if (!amt || amt < 10) {
      showToast('warning', t('সর্বনিম্ন উত্তোলন পরিমাণ ১০ টাকা', 'Minimum withdrawal is 10 BDT'));
      return;
    }
    if (amt > maxBalance) {
      showToast('error', t(`উইথড্র করার জন্য শুধুমাত্র বেটিং উইনিং ব্যালেন্স উত্তোলনযোগ্য। আপনার উপলব্ধ উইনিং ব্যালেন্স ৳ ${formatMoney(maxBalance)}।`, `Only betting winning balance can be withdrawn. Your available winning balance is ৳ ${formatMoney(maxBalance)}.`));
      return;
    }

    try {
      setSubmitting(true);
      const res = await api.submitAgentWithdraw({
        agent_id: verifiedAgent.id,
        payment_method: 'Agent Cash',
        account_number: user?.phone || user?.username || 'Direct Agent',
        amount: amt,
      });

      if (res && res.success) {
        showToast('success', res.message || t('এজেন্ট উইথড্র রিকোয়েস্ট সফল হয়েছে!', 'Agent withdraw request placed!'));
        setAgentAmount('');
        loadData(true);
        refreshBalance();
      } else {
        showToast('error', res?.message || t('অনুরোধ ব্যর্থ হয়েছে', 'Request failed'));
      }
    } catch (err) {
      const msg = err.data?.message || err.message || t('এজেন্ট উইথড্র ব্যর্থ হয়েছে', 'Agent withdraw failed');
      showToast('error', msg);
    } finally {
      setSubmitting(false);
    }
  };

  const handleCancelAgentRequest = async (id) => {
    if (!window.confirm(t('আপনি কি এই রিকোয়েস্টটি বাতিল করতে চান?', 'Are you sure you want to cancel this request?'))) {
      return;
    }

    try {
      const res = await api.cancelAgentWithdraw(id);
      if (res && res.success) {
        showToast('success', t('রিকোয়েস্ট সফলভাবে বাতিল করা হয়েছে', 'Request cancelled'));
        loadData(true);
        refreshBalance();
      } else {
        showToast('error', res?.message || t('বাতিল করা সম্ভব হয়নি', 'Failed to cancel'));
      }
    } catch (err) {
      showToast('error', err.message || t('বাতিল ব্যর্থ হয়েছে', 'Cancel failed'));
    }
  };

  // Smooth non-blocking UI: fallback methods and wallet data allow instant rendering without loading screens

  if (!isAuthenticated) {
    return (
      <div style={{ maxWidth: '480px', margin: '60px auto', padding: '36px 20px', textAlign: 'center', background: 'var(--card-bg, #0f172a)', borderRadius: '16px', border: '1px solid var(--border-color, #334155)', boxShadow: '0 8px 32px rgba(0,0,0,0.4)' }}>
        <div style={{ width: '64px', height: '64px', borderRadius: '50%', background: 'rgba(245, 158, 11, 0.1)', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 18px' }}>
          <i className="fa-solid fa-money-bill-transfer" style={{ fontSize: '28px', color: 'var(--brand-primary, #ffd700)' }}></i>
        </div>
        <h3 style={{ color: '#fff', fontSize: '18px', fontWeight: '800', marginBottom: '8px' }}>{t('লগইন প্রয়োজন', 'Login Required')}</h3>
        <p style={{ color: '#94a3b8', fontSize: '13px', lineHeight: '1.5', marginBottom: '22px' }}>
          {t('টাকা উত্তোলন করতে অনুগ্রহ করে একাউন্টে লগইন করুন।', 'Please log in to your account to request a withdrawal.')}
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

  const methods = withdrawData?.methods || [];
  const withdrawals = withdrawData?.withdrawals || withdrawData?.recent_withdrawals || [];
  const agentRequests = withdrawData?.agent_requests || withdrawData?.agentRequests || [];

  return (
    <div className="withdraw-page-wrapper">
      {/* MAIN WITHDRAW CONTAINER CARD */}
      <div className="withdraw-main-card">
        {/* Mode Selector Tabs */}
        <div className="mode-selector-grid">
          <div
            className={`mode-tab-pill ${mode === 'gateway' ? 'active-gateway' : 'inactive'}`}
            onClick={() => handleModeChange('gateway')}
          >
            <i className="fa-solid fa-credit-card"></i>
            <span>{t('গেটওয়ে উইথড্র', 'Gateway Withdraw')}</span>
          </div>

          <div
            className={`mode-tab-pill ${mode === 'agent' ? 'active-agent' : 'inactive'}`}
            onClick={() => handleModeChange('agent')}
          >
            <i className="fa-solid fa-user-shield"></i>
            <span>{t('এজেন্ট উইথড্র', 'Agent Withdraw')}</span>
          </div>
        </div>

        {/* Phone Verification Alert Banner if unverified */}
        {withdrawData?.phone_verified === false && (
          <div
            style={{
              background: 'rgba(239, 68, 68, 0.12)',
              border: '1px solid rgba(239, 68, 68, 0.35)',
              borderRadius: '14px',
              padding: '12px 14px',
              marginBottom: '14px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              gap: '12px',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
              <div
                style={{
                  width: '36px',
                  height: '36px',
                  borderRadius: '10px',
                  background: 'rgba(239, 68, 68, 0.2)',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: '#ef4444',
                  fontSize: '16px',
                  flexShrink: 0,
                }}
              >
                <i className="fa-solid fa-mobile-screen-button"></i>
              </div>
              <div>
                <div style={{ color: '#fff', fontSize: '13px', fontWeight: 800 }}>
                  {t('ফোন নম্বর ভেরিফিকেশন প্রয়োজন', 'Phone Verification Required')}
                </div>
                <div style={{ color: '#94a3b8', fontSize: '11px', marginTop: '2px' }}>
                  {t('উইথড্র করার পূর্বে আপনার ফোন নম্বরটি ওটিপি কোড দিয়ে ভেরিফাই করুন।', 'Please verify your registered phone number via SMS OTP before requesting withdrawal.')}
                </div>
              </div>
            </div>
            <button
              type="button"
              onClick={() => setShowPhoneVerifyModal(true)}
              style={{
                background: 'linear-gradient(135deg, #ef4444, #dc2626)',
                color: '#fff',
                border: 'none',
                borderRadius: '8px',
                padding: '8px 14px',
                fontSize: '12px',
                fontWeight: 800,
                cursor: 'pointer',
                whiteSpace: 'nowrap',
                boxShadow: '0 2px 8px rgba(239, 68, 68, 0.3)',
              }}
            >
              {t('ভেরিফাই করুন', 'Verify Now')}
            </button>
          </div>
        )}

        {/* Balance Bar: শুধুমাত্র উত্তোলনযোগ্য ব্যালেন্স */}
        <div className="balance-info-banner">
          <div>
            <span className="balance-label">{t('উত্তোলনযোগ্য ব্যালেন্স', 'Withdrawable Balance')}</span>
            <div className="balance-value">৳ {formatMoney(maxBalance)}</div>
          </div>
          <button
            type="button"
            onClick={() => {
              if (mode === 'gateway') setGatewayAmount(maxBalance);
              else setAgentAmount(maxBalance);
            }}
            style={{
              background: 'rgba(16, 185, 129, 0.15)',
              color: '#10b981',
              border: '1px solid rgba(16, 185, 129, 0.35)',
              fontSize: '11px',
              fontWeight: 800,
              padding: '6px 14px',
              borderRadius: '10px',
              cursor: 'pointer',
              transition: 'all 0.2s ease',
            }}
          >
            Max Balance
          </button>
        </div>

        {/* MODE 1 (automatic): MHPay gateway withdraw, shown when admin turned the manual system OFF */}
        {mode === 'gateway' && withdrawData?.payment_mode === 'automatic' && (
          <AutoWithdrawPanel
            methods={withdrawData.auto_withdraw_methods}
            amount={gatewayAmount}
            setAmount={setGatewayAmount}
            maxBalance={maxBalance}
            phoneVerified={withdrawData?.phone_verified}
            onRequirePhone={() => setShowPhoneVerifyModal(true)}
            t={t}
            showToast={showToast}
            refreshBalance={refreshBalance}
            onDone={() => loadData(true)}
          />
        )}

        {/* MODE 1: GATEWAY WITHDRAW */}
        {mode === 'gateway' && withdrawData?.payment_mode !== 'automatic' && (
          <form onSubmit={handleGatewaySubmit}>
            {/* Payment Method Selector */}
            <div>
              <label className="field-custom-label">
                <span>{t('১. পেমেন্ট গেটওয়ে নির্বাচন করুন:', '1. Select Payment Gateway:')}</span>
                <span style={{ fontSize: '11px', color: '#38bdf8' }}>
                  {gatewaySelectedMethod?.name || ''}
                </span>
              </label>

              <div className="withdraw-methods-grid">
                {methods.map((m) => {
                  const isSelected = gatewaySelectedMethod && gatewaySelectedMethod.id === m.id;
                  return (
                    <div
                      key={m.id}
                      className={`withdraw-method-tile ${isSelected ? 'active' : 'inactive'}`}
                      onClick={() => setGatewaySelectedMethod(m)}
                    >
                      {renderMethodIcon(m, 24)}
                      <span className="withdraw-method-title">{m.name}</span>
                    </div>
                  );
                })}
              </div>
            </div>

            {/* Account Number */}
            <div style={{ marginTop: '16px' }}>
              <label className="field-custom-label">
                <span>
                  {t('২. আপনার', '2. Your')}{' '}
                  <span style={{ color: '#fbbf24' }}>{gatewaySelectedMethod?.name || t('অ্যাকাউন্ট', 'Account')}</span>{' '}
                  {t('নম্বর লিখুন:', 'number:')}
                </span>
              </label>
              <div className="custom-input-card">
                <i className="fa-solid fa-mobile-screen" style={{ color: '#fbbf24' }}></i>
                <input
                  type="text"
                  value={gatewayAccountNumber}
                  onChange={(e) => setGatewayAccountNumber(e.target.value)}
                  placeholder="013xxxxxx26"
                  required
                  className="custom-input-field"
                />
              </div>

              {gatewayAccountNumber && !isBank(gatewaySelectedMethod) && (
                <div style={{ marginTop: '6px', marginBottom: '10px', fontSize: '11px' }}>
                  {isValidBdMobile(gatewayAccountNumber) ? (
                    <div style={{ color: '#34d399', fontWeight: 700, display: 'flex', alignItems: 'center', gap: '4px' }}>
                      <span>✓</span>
                      <span>{t('সঠিক মোবাইল নম্বর (013-019)', 'Valid mobile number (013-019)')}</span>
                    </div>
                  ) : (
                    <div style={{ color: '#f87171', fontWeight: 700, display: 'flex', alignItems: 'center', gap: '4px' }}>
                      <span>⚠</span>
                      <span>{t('১১ ডিজিটের সঠিক মোবাইল নম্বর দিন', 'Must be 11 digits starting with 013-019')}</span>
                    </div>
                  )}
                </div>
              )}
            </div>

            {/* Withdrawal Amount */}
            <div style={{ marginTop: '14px' }}>
              <label className="field-custom-label">
                <span>{t('৩. উইথড্র পরিমাণ (টাকা):', '3. Withdrawal Amount (BDT):')}</span>
              </label>
              <div className="custom-input-card">
                <span style={{ color: '#fbbf24', fontSize: '18px', fontWeight: 900 }}>৳</span>
                <input
                  type="number"
                  value={gatewayAmount}
                  onChange={(e) => setGatewayAmount(e.target.value)}
                  onFocus={handleGatewayAmountFocus}
                  onClick={handleGatewayAmountFocus}
                  placeholder={String(getGatewayMinAmount())}
                  min="10"
                  max={maxBalance}
                  step="any"
                  required
                  className="custom-input-field"
                />
              </div>

              <div className="quick-amount-grid" style={{ marginTop: '8px', marginBottom: '14px' }}>
                {getGatewayQuickAmounts().map((amt) => (
                  <div
                    key={amt}
                    className="quick-amount-pill"
                    onClick={() => setGatewayAmount(amt)}
                  >
                    +৳{amt}
                  </div>
                ))}
              </div>
            </div>

            <button
              type="submit"
              disabled={!gatewaySelectedMethod || submitting}
              className="withdraw-btn-gold"
              style={{ marginTop: '16px' }}
            >
              <span>{submitting ? t('অনুরোধ প্রসেসিং হচ্ছে...', 'Processing...') : t('গেটওয়ে উইথড্র কনফার্ম করুন', 'Confirm & Submit')}</span>
              <span>→</span>
            </button>
          </form>
        )}

        {/* MODE 2: AGENT WITHDRAW */}
        {mode === 'agent' && (
          <form onSubmit={handleAgentSubmit}>
            {/* Step 1: Agent Identifier Input + Verify */}
            <div>
              <label className="field-custom-label">
                <span>{t('১. এজেন্ট কোড বা ইউজারনেম দিয়ে যাচাই করুন:', '1. Enter Agent Code or Username & Verify:')}</span>
              </label>

              <div style={{ display: 'flex', gap: '8px', marginBottom: '12px' }}>
                <div className="custom-input-card" style={{ marginBottom: 0, flex: 1 }}>
                  <i className="fa-solid fa-id-badge" style={{ color: '#fbbf24' }}></i>
                  <input
                    type="text"
                    value={agentIdentifier}
                    onChange={(e) => {
                      setAgentIdentifier(e.target.value);
                      setVerifiedAgent(null);
                      setVerifyError(null);
                    }}
                    onKeyDown={(e) => {
                      if (e.key === 'Enter') {
                        e.preventDefault();
                        handleVerifyAgent();
                      }
                    }}
                    placeholder={t('এজেন্ট কোড বা ইউজারনেম দিন (যেমন: AGT1001)', 'Enter Agent Code or Username')}
                    required
                    className="custom-input-field"
                    style={{ fontFamily: 'monospace', textTransform: 'uppercase' }}
                  />
                </div>
                <button
                  type="button"
                  onClick={() => handleVerifyAgent()}
                  disabled={verifyingAgent || !agentIdentifier.trim()}
                  style={{
                    background: 'linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%)',
                    color: '#000',
                    fontWeight: 800,
                    fontSize: '12px',
                    border: 'none',
                    borderRadius: '12px',
                    padding: '0 16px',
                    cursor: 'pointer',
                    display: 'flex',
                    alignItems: 'center',
                    gap: '6px',
                    boxShadow: '0 4px 12px rgba(245, 158, 11, 0.35)',
                    opacity: (verifyingAgent || !agentIdentifier.trim()) ? 0.6 : 1,
                  }}
                >
                  <i className={`fa-solid ${verifyingAgent ? 'fa-spinner fa-spin' : 'fa-shield-halved'}`}></i>
                  <span>{verifyingAgent ? t('যাচাই হচ্ছে...', 'Verifying...') : t('যাচাই করুন', 'Verify')}</span>
                </button>
              </div>

              {verifyError && (
                <div
                  style={{
                    marginBottom: '12px',
                    padding: '10px 14px',
                    background: 'rgba(239, 68, 68, 0.15)',
                    border: '1px solid rgba(239, 68, 68, 0.3)',
                    borderRadius: '12px',
                    color: '#f87171',
                    fontSize: '11.5px',
                    display: 'flex',
                    alignItems: 'center',
                    gap: '8px',
                  }}
                >
                  <i className="fa-solid fa-triangle-exclamation"></i>
                  <span>{verifyError}</span>
                </div>
              )}

              {verifiedAgent && (
                <div
                  style={{
                    marginBottom: '14px',
                    padding: '12px 14px',
                    background: 'rgba(16, 185, 129, 0.12)',
                    border: '1px solid rgba(16, 185, 129, 0.35)',
                    borderRadius: '14px',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                  }}
                >
                  <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                    <div
                      style={{
                        width: '36px',
                        height: '36px',
                        borderRadius: '10px',
                        background: 'rgba(16, 185, 129, 0.25)',
                        color: '#34d399',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        fontSize: '15px',
                        fontWeight: 900,
                      }}
                    >
                      <i className="fa-solid fa-check"></i>
                    </div>
                    <div>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                        <span style={{ fontSize: '13.5px', fontWeight: 900, color: '#ffffff' }}>
                          {verifiedAgent.name}
                        </span>
                        <span style={{ background: '#10b981', color: '#000', fontSize: '9px', fontWeight: 900, padding: '2px 6px', borderRadius: '10px' }}>
                          Verified
                        </span>
                      </div>
                      <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '2px' }}>
                        Code: <strong style={{ color: '#fbbf24', fontFamily: 'monospace' }}>{verifiedAgent.code}</strong>
                        {verifiedAgent.phone && (
                          <>
                            <span style={{ margin: '0 4px' }}>•</span>
                            Phone: <span style={{ color: '#cbd5e1', fontFamily: 'monospace' }}>{verifiedAgent.phone}</span>
                          </>
                        )}
                      </div>
                    </div>
                  </div>
                  <button
                    type="button"
                    onClick={() => {
                      setVerifiedAgent(null);
                      setAgentIdentifier('');
                      setVerifyError(null);
                    }}
                    style={{
                      background: 'rgba(255, 255, 255, 0.08)',
                      border: '1px solid rgba(255, 255, 255, 0.15)',
                      color: '#cbd5e1',
                      borderRadius: '8px',
                      padding: '4px 10px',
                      fontSize: '11px',
                      cursor: 'pointer',
                      fontWeight: 600,
                    }}
                  >
                    {t('পরিবর্তন', 'Change')}
                  </button>
                </div>
              )}
            </div>

            {/* Step 2: Amount */}
            {verifiedAgent && (
              <>
                <div style={{ marginTop: '14px' }}>
                  <label className="field-custom-label">
                    <span>{t('২. উইথড্র পরিমাণ (টাকা):', '2. Withdrawal Amount (BDT):')}</span>
                  </label>
                  <div className="custom-input-card">
                    <span style={{ color: '#fbbf24', fontSize: '18px', fontWeight: 900 }}>৳</span>
                    <input
                      type="number"
                      value={agentAmount}
                      onChange={(e) => setAgentAmount(e.target.value)}
                      onFocus={handleAgentAmountFocus}
                      onClick={handleAgentAmountFocus}
                      placeholder={String(getAgentMinAmount())}
                      min="10"
                      max={maxBalance}
                      step="any"
                      required
                      className="custom-input-field"
                    />
                  </div>
                  <div className="quick-amount-grid" style={{ marginTop: '8px', marginBottom: '14px' }}>
                    {getAgentQuickAmounts().map((amt) => (
                      <div
                        key={amt}
                        className="quick-amount-pill"
                        onClick={() => setAgentAmount(amt)}
                      >
                        +৳{amt}
                      </div>
                    ))}
                  </div>
                </div>

                <button
                  type="submit"
                  disabled={submitting}
                  className="withdraw-btn-gold"
                  style={{ marginTop: '16px' }}
                >
                  <span>
                    {submitting ? t('অনুরোধ পাঠানো হচ্ছে...', 'Sending request...') : t('এজেন্টের কাছে রিকোয়েস্ট পাঠান', 'Send Request to Agent')}
                  </span>
                  <span>→</span>
                </button>
              </>
            )}
          </form>
        )}
      </div>

      {/* WITHDRAWAL HISTORY */}
      <div className="withdraw-history-card">
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '10px', marginBottom: '14px' }}>
          <h3 className="withdraw-history-title" style={{ margin: 0 }}>
            <i className="fa-solid fa-clock-rotate-left" style={{ color: '#fbbf24' }}></i>
            <span>{t('উত্তোলন ইতিহাস', 'Withdrawal History')}</span>
          </h3>

          <div style={{ display: 'inline-flex', background: 'rgba(15, 23, 42, 0.9)', padding: '3px', borderRadius: '10px', border: '1px solid rgba(255, 255, 255, 0.1)' }}>
            <button
              type="button"
              onClick={() => setHistoryTab('gateway')}
              style={{
                padding: '6px 14px',
                borderRadius: '8px',
                border: 'none',
                fontSize: '11px',
                fontWeight: 800,
                cursor: 'pointer',
                background: historyTab === 'gateway' ? 'linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%)' : 'transparent',
                color: historyTab === 'gateway' ? '#000' : '#94a3b8',
                display: 'inline-flex',
                alignItems: 'center',
                gap: '6px',
                transition: 'all 0.15s ease',
              }}
            >
              <span>{t('গেটওয়ে ইতিহাস', 'Gateway')}</span>
              <span style={{
                background: historyTab === 'gateway' ? '#000' : 'rgba(255, 255, 255, 0.1)',
                color: historyTab === 'gateway' ? '#fbbf24' : '#cbd5e1',
                padding: '1px 6px',
                borderRadius: '10px',
                fontSize: '10px',
                fontWeight: 900
              }}>
                {withdrawals.length}
              </span>
            </button>
            <button
              type="button"
              onClick={() => setHistoryTab('agent')}
              style={{
                padding: '6px 14px',
                borderRadius: '8px',
                border: 'none',
                fontSize: '11px',
                fontWeight: 800,
                cursor: 'pointer',
                background: historyTab === 'agent' ? 'linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%)' : 'transparent',
                color: historyTab === 'agent' ? '#000' : '#94a3b8',
                display: 'inline-flex',
                alignItems: 'center',
                gap: '6px',
                transition: 'all 0.15s ease',
              }}
            >
              <span>{t('এজেন্ট ইতিহাস', 'Agent Withdraw')}</span>
              <span style={{
                background: historyTab === 'agent' ? '#000' : 'rgba(255, 255, 255, 0.1)',
                color: historyTab === 'agent' ? '#fbbf24' : '#cbd5e1',
                padding: '1px 6px',
                borderRadius: '10px',
                fontSize: '10px',
                fontWeight: 900
              }}>
                {agentRequests.length}
              </span>
            </button>
          </div>
        </div>

        {historyTab === 'gateway' ? (
          <div>
            <div
              className="withdraw-history-header-bar"
              style={{
                display: 'grid',
                gridTemplateColumns: '1.25fr 1fr 1fr 1fr',
                gap: '6px',
                alignItems: 'center',
                textAlign: 'center',
              }}
            >
              <span style={{ textAlign: 'left' }}>{t('তারিখ', 'Date')}</span>
              <span style={{ textAlign: 'center' }}>{t('মেথড', 'Method')}</span>
              <span style={{ textAlign: 'center' }}>{t('পরিমাণ', 'Amount')}</span>
              <span style={{ textAlign: 'center' }}>{t('স্ট্যাটাস', 'Status')}</span>
            </div>
            <div>
              {withdrawals.length > 0 ? (
                withdrawals.map((w) => (
                  <div
                    key={w.id}
                    className="withdraw-history-row"
                    style={{
                      display: 'grid',
                      gridTemplateColumns: '1.25fr 1fr 1fr 1fr',
                      gap: '6px',
                      alignItems: 'center',
                      textAlign: 'center',
                      padding: '12px 6px',
                      borderBottom: '1px solid #1e293b',
                    }}
                  >
                    <div style={{ textAlign: 'left', color: '#94a3b8', fontSize: '10px', lineHeight: 1.3, wordBreak: 'break-word' }}>
                      {formatDateTime(w.created_at)}
                    </div>
                    <div style={{ textAlign: 'center' }}>
                      <div style={{ color: '#fbbf24', fontWeight: 800, fontSize: '11px' }}>
                        {w.payment_method || 'Gateway'}
                      </div>
                      {w.account_number && (
                        <div style={{ color: '#38bdf8', fontSize: '9.5px', fontFamily: 'monospace', fontWeight: 700, marginTop: '2px', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '3px' }}>
                          <i className="fa-solid fa-phone" style={{ fontSize: '8px' }}></i>
                          <span>{w.account_number}</span>
                        </div>
                      )}
                    </div>
                    <div style={{ textAlign: 'center', color: '#ffffff', fontWeight: 900, fontSize: '11px' }}>
                      ৳ {parseFloat(w.amount || 0).toLocaleString()}
                    </div>
                    <div style={{ textAlign: 'center', display: 'flex', justifyContent: 'center' }}>
                      {w.auto_status && AUTO_STATUS[w.auto_status] ? (
                        <span className={`history-status-pill ${AUTO_STATUS[w.auto_status].cls}`}>
                          {t(AUTO_STATUS[w.auto_status].bn, AUTO_STATUS[w.auto_status].en)}
                        </span>
                      ) : (
                        <span className={`history-status-pill status-${(w.status || '').toLowerCase()}`}>
                          {w.status === 'approved'
                            ? t('সফল', 'Approved')
                            : w.status === 'pending'
                            ? t('অপেক্ষমাণ', 'Pending')
                            : w.status === 'rejected'
                            ? t('বাতিল', 'Rejected')
                            : (w.status || '').toUpperCase()}
                        </span>
                      )}
                    </div>
                  </div>
                ))
              ) : (
                <div style={{ padding: '24px 10px', textAlign: 'center', color: '#64748b', fontSize: '12px' }}>
                  {t('কোনো গেটওয়ে উইথড্র রেকর্ড নেই', 'No gateway withdrawals found')}
                </div>
              )}
            </div>
          </div>
        ) : (
          <div>
            <div
              className="withdraw-history-header-bar"
              style={{
                display: 'grid',
                gridTemplateColumns: '1.25fr 1fr 1fr 1fr',
                gap: '6px',
                alignItems: 'center',
                textAlign: 'center',
              }}
            >
              <span style={{ textAlign: 'left' }}>{t('তারিখ', 'Date')}</span>
              <span style={{ textAlign: 'center' }}>{t('এজেন্ট / মেথড', 'Agent / Method')}</span>
              <span style={{ textAlign: 'center' }}>{t('পরিমাণ', 'Amount')}</span>
              <span style={{ textAlign: 'center' }}>{t('স্ট্যাটাস', 'Status')}</span>
            </div>
            <div>
              {agentRequests.length > 0 ? (
                agentRequests.map((req) => (
                  <div
                    key={req.id}
                    className="withdraw-history-row"
                    style={{
                      display: 'grid',
                      gridTemplateColumns: '1.25fr 1fr 1fr 1fr',
                      gap: '6px',
                      alignItems: 'center',
                      textAlign: 'center',
                      padding: '12px 6px',
                      borderBottom: '1px solid #1e293b',
                    }}
                  >
                    <div style={{ textAlign: 'left', color: '#94a3b8', fontSize: '10px', lineHeight: 1.3, wordBreak: 'break-word' }}>
                      {formatDateTime(req.created_at)}
                    </div>
                    <div style={{ textAlign: 'center', fontWeight: 800, color: '#ffffff' }}>
                      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '4px' }}>
                        <i className="fa-solid fa-user-shield" style={{ fontSize: '10px', color: '#fbbf24' }}></i>
                        <span>{req.agent?.name || req.agent?.username || 'Agent'}</span>
                      </div>
                      <div style={{ fontSize: '9.5px', color: '#fbbf24', marginTop: '2px' }}>
                        {req.payment_method || 'bKash'} ({req.account_number || 'N/A'})
                      </div>
                    </div>
                    <div style={{ textAlign: 'center', color: '#fbbf24', fontWeight: 900, fontSize: '11px' }}>
                      ৳ {parseFloat(req.amount || 0).toLocaleString()}
                    </div>
                    <div style={{ textAlign: 'center', display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
                      <span className={`history-status-pill status-${(req.status || '').toLowerCase()}`}>
                        {req.status === 'approved'
                          ? t('অনুমোদিত', 'Approved')
                          : req.status === 'pending'
                          ? t('অপেক্ষমাণ', 'Pending')
                          : req.status === 'received' || req.status === 'in_process'
                          ? t('প্রসেসিং', 'Processing')
                          : req.status === 'cancelled'
                          ? t('বাতিলকৃত', 'Cancelled')
                          : req.status === 'refunded'
                          ? t('রিফান্ডেড', 'Refunded')
                          : req.status === 'rejected'
                          ? t('বাতিল', 'Rejected')
                          : (req.status || '').toUpperCase()}
                      </span>
                      {req.status === 'pending' && (
                        <div style={{ marginTop: '4px' }}>
                          <button
                            type="button"
                            onClick={() => handleCancelAgentRequest(req.id)}
                            style={{
                              background: 'rgba(239, 68, 68, 0.2)',
                              color: '#f87171',
                              border: '1px solid rgba(239, 68, 68, 0.4)',
                              fontSize: '9px',
                              fontWeight: 800,
                              borderRadius: '6px',
                              padding: '2px 6px',
                              cursor: 'pointer',
                            }}
                          >
                            {t('বাতিল', 'Cancel')}
                          </button>
                        </div>
                      )}
                    </div>
                  </div>
                ))
              ) : (
                <div style={{ padding: '24px 10px', textAlign: 'center', color: '#64748b', fontSize: '12px' }}>
                  {t('কোনো এজেন্ট উইথড্র রেকর্ড নেই', 'No agent requests found')}
                </div>
              )}
            </div>
          </div>
        )}
      </div>

      {/* Phone Verification Modal */}
      {showPhoneVerifyModal && (
        <div className="modal-overlay" onClick={() => setShowPhoneVerifyModal(false)}>
          <div className="modal-content-card" onClick={(e) => e.stopPropagation()} style={{ maxWidth: '420px', width: '92%' }}>
            <button type="button" className="modal-close-btn" onClick={() => setShowPhoneVerifyModal(false)} aria-label="Close">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
            </button>

            <div style={{ textAlign: 'center', marginBottom: '16px' }}>
              <div
                style={{
                  width: '52px',
                  height: '52px',
                  margin: '0 auto 10px',
                  background: 'rgba(16, 185, 129, 0.15)',
                  border: '1px solid rgba(16, 185, 129, 0.3)',
                  borderRadius: '14px',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: '#10b981',
                  fontSize: '22px',
                }}
              >
                <i className="fa-solid fa-mobile-screen-button"></i>
              </div>
              <h3 style={{ color: '#fff', fontSize: '18px', fontWeight: 800, margin: '0 0 4px' }}>
                {t('ফোন নম্বর ভেরিফিকেশন', 'Phone Verification')}
              </h3>
              <p style={{ color: '#94a3b8', fontSize: '12px', margin: 0 }}>
                {t('উইথড্র করার আগে আপনার নিবন্ধিত নম্বরে SMS OTP ভেরিফাই করুন', 'Verify registered number via SMS OTP before withdraw')}
              </p>
            </div>

            <div style={{ background: '#0f172a', border: '1px solid #334155', borderRadius: '10px', padding: '10px 14px', marginBottom: '14px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <span style={{ fontSize: '12px', color: '#94a3b8' }}>{t('নিবন্ধিত নম্বর', 'Phone')}:</span>
              <span style={{ fontSize: '14px', fontWeight: 800, color: '#fff', fontFamily: 'monospace' }}>
                {withdrawData?.phone || user?.phone || 'N/A'}
              </span>
            </div>

            <div style={{ marginBottom: '14px' }}>
              <button
                type="button"
                onClick={handleSendWithdrawOtp}
                disabled={sendingWithdrawOtp || withdrawPhoneCooldown > 0}
                style={{
                  width: '100%',
                  padding: '12px',
                  background: withdrawPhoneCooldown > 0 ? '#334155' : 'linear-gradient(135deg, #0ea5e9, #0284c7)',
                  color: withdrawPhoneCooldown > 0 ? '#94a3b8' : '#fff',
                  border: 'none',
                  borderRadius: '10px',
                  fontWeight: 800,
                  fontSize: '13px',
                  cursor: sendingWithdrawOtp || withdrawPhoneCooldown > 0 ? 'not-allowed' : 'pointer',
                }}
              >
                {sendingWithdrawOtp
                  ? t('SMS পাঠানো হচ্ছে...', 'Sending SMS...')
                  : withdrawPhoneCooldown > 0
                  ? `${t('পুনরায় কোড পাঠান', 'Resend OTP in')} (${withdrawPhoneCooldown}s)`
                  : t('SMS ভেরিফিকেশন কোড পাঠান', 'Send SMS OTP Code')}
              </button>
            </div>

            <form onSubmit={handleVerifyWithdrawOtp}>
              <div style={{ marginBottom: '14px' }}>
                <input
                  type="text"
                  value={withdrawPhoneOtp}
                  onChange={(e) => setWithdrawPhoneOtp(e.target.value.replace(/\D/g, ''))}
                  placeholder="123456"
                  maxLength={6}
                  required
                  style={{
                    width: '100%',
                    padding: '12px',
                    textAlign: 'center',
                    fontSize: '22px',
                    letterSpacing: '0.25em',
                    fontWeight: 800,
                    fontFamily: 'monospace',
                    background: '#0f172a',
                    border: '1px solid #10b981',
                    borderRadius: '10px',
                    color: '#fff',
                    outline: 'none',
                  }}
                />
              </div>

              <button
                type="submit"
                disabled={verifyingWithdrawOtp || withdrawPhoneOtp.length < 6}
                style={{
                  width: '100%',
                  padding: '12px',
                  background: 'linear-gradient(135deg, #10b981, #059669)',
                  color: '#fff',
                  border: 'none',
                  borderRadius: '10px',
                  fontWeight: 800,
                  fontSize: '14px',
                  cursor: verifyingWithdrawOtp || withdrawPhoneOtp.length < 6 ? 'not-allowed' : 'pointer',
                }}
              >
                {verifyingWithdrawOtp ? t('যাচাই করা হচ্ছে...', 'Verifying...') : t('নম্বর ভেরিফাই করুন ও চালিয়ে যান', 'Verify & Continue')}
              </button>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
