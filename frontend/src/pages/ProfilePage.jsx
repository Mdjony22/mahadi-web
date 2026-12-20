import React, { useState, useEffect } from 'react';
import { useAuth } from '../context/AuthContext';
import { useTheme } from '../context/ThemeContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';
import { Link, useNavigate } from 'react-router-dom';
import QRCode from 'qrcode';

const BET_EXCLUDED_TYPES = ['bet', 'win', 'game_bet', 'wager', 'stake', 'debit_bet', 'casino_bet', 'bet_refund', 'bet_rollback', 'bet_cancel', 'game_win', 'game_loss'];
const isBetRelated = (tx) => {
  if (!tx) return false;
  const typeStr = (tx.type || '').toLowerCase();
  const descStr = (tx.description || '').toLowerCase();
  if (BET_EXCLUDED_TYPES.includes(typeStr)) return true;
  if (
    descStr.includes('bet refund') ||
    descStr.includes('game play') ||
    descStr.includes('bet cancel') ||
    descStr.includes('bet rollback') ||
    descStr.includes('(bet:') ||
    descStr.startsWith('bet:')
  ) {
    return true;
  }
  return false;
};

const sanitizeRecordDescription = (desc, fallback, typeStr = '') => {
  const raw = (desc || '').trim();
  if (!raw) return fallback;
  if (typeStr === 'cashback' || /cashback/i.test(raw)) {
    return raw
      .replace(/\(\s*\d+(?:\.\d+)?%\s+on\s+/gi, '(')
      .replace(/\s*at\s+\d+(?:\.\d+)?%\s*(?:rate)?/gi, '')
      .replace(/\b\d+(?:\.\d+)?%\s*(?:cashback|rate|on)?\s*/gi, '')
      .replace(/\(\s*\)/g, '')
      .replace(/\s{2,}/g, ' ')
      .trim() || fallback;
  }
  return raw;
};

export default function ProfilePage() {
  const { user, isAuthenticated, loading: authLoading, openLoginModal, logout, showToast, refreshBalance, initData } = useAuth();
  const { theme, setTheme } = useTheme();
  const { t, locale } = useLang();
  const navigate = useNavigate();

  // Unread badge tracking for Transactions & Betting History (persisted per user)
  const [seenTxCount, setSeenTxCount] = useState(() => {
    if (!user?.id) return 0;
    return parseInt(localStorage.getItem(`lak44_seen_tx_count_${user.id}`) || '0', 10);
  });
  const [seenBetCount, setSeenBetCount] = useState(() => {
    if (!user?.id) return 0;
    return parseInt(localStorage.getItem(`lak44_seen_bet_count_${user.id}`) || '0', 10);
  });

  useEffect(() => {
    if (user?.id) {
      setSeenTxCount(parseInt(localStorage.getItem(`lak44_seen_tx_count_${user.id}`) || '0', 10));
      setSeenBetCount(parseInt(localStorage.getItem(`lak44_seen_bet_count_${user.id}`) || '0', 10));
    }
  }, [user?.id]);

  const [profileData, setProfileData] = useState(() => {
    if (user) {
      return {
        success: true,
        user: user,
        wallet: { balance: user.balance, bonus_balance: user.bonus_balance },
        turnover: { required: 0, completed: 0, remaining: 0, percentage: 0 },
        recent_transactions: [],
        recent_bets: [],
      };
    }
    return null;
  });
  const [loading, setLoading] = useState(() => !user);

  // Active modal state:
  // 'transactionRecordModal' | 'betHistoryModal' | 'turnoverModal' | 'localRecordModal' | 'bonusRecordModal' |
  // 'profileDetailsModal' | 'changePasswordModal' | 'referralHubModal' | 'claimVoucherModal' | 'rewardsModal'
  const [activeModal, setActiveModal] = useState(null);

  const markTransactionsSeen = () => {
    const total = (profileData?.transactions || []).filter((tx) => !isBetRelated(tx)).length;
    if (user?.id) {
      localStorage.setItem(`lak44_seen_tx_count_${user.id}`, String(total));
      setSeenTxCount(total);
    }
  };

  const markBetsSeen = () => {
    const total = (profileData?.bet_records || []).filter(b => {
      const s = (b.status || '').toLowerCase();
      if (['pending', 'open', 'unsettled', 'refunded'].includes(s)) return false;
      const winAmt = parseFloat(b.win_amount || 0);
      const betAmt = parseFloat(b.amount || 0);
      return ['win', 'loss', 'lose', 'won', 'settled'].includes(s) || winAmt > 0 || betAmt > 0;
    }).length;
    if (user?.id) {
      localStorage.setItem(`lak44_seen_bet_count_${user.id}`, String(total));
      setSeenBetCount(total);
    }
  };

  const handleOpenModal = (modalName) => {
    setActiveModal(modalName);
    if (modalName === 'transactionRecordModal') {
      markTransactionsSeen();
    } else if (modalName === 'betHistoryModal') {
      markBetsSeen();
    }
  };

  const handleCloseModal = () => {
    if (activeModal === 'transactionRecordModal') {
      markTransactionsSeen();
    } else if (activeModal === 'betHistoryModal') {
      markBetsSeen();
    }
    setActiveModal(null);
  };

  // Form states
  const [name, setName] = useState(() => user?.name || '');
  const [phone, setPhone] = useState(() => user?.phone || '');
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [voucherCode, setVoucherCode] = useState('');
  const [playerCoupons, setPlayerCoupons] = useState({ active: [], redeemed: [] });
  const [loadingCoupons, setLoadingCoupons] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [copyIdText, setCopyIdText] = useState('Copy');
  const [claimingCashback, setClaimingCashback] = useState(false);
  const [showCashbackHistory, setShowCashbackHistory] = useState(false);

  // Agent List & Bet History states
  const [activeAgentsList, setActiveAgentsList] = useState([]);
  const [loadingAgents, setLoadingAgents] = useState(false);
  const [extraBets, setExtraBets] = useState([]);
  const [betPage, setBetPage] = useState(1);
  const [hasMoreBets, setHasMoreBets] = useState(true);
  const [loadingMoreBets, setLoadingMoreBets] = useState(false);

  // Transaction modal active filter tab ('all' | 'deposit' | 'withdraw' | 'bonus')
  const [txFilter, setTxFilter] = useState('all');

  // Security & 2FA State
  const [securityStatus, setSecurityStatus] = useState(null);
  const [phoneOtp, setPhoneOtp] = useState('');
  const [phoneCooldown, setPhoneCooldown] = useState(0);
  const [sendingPhoneOtp, setSendingPhoneOtp] = useState(false);
  const [verifyingPhoneOtp, setVerifyingPhoneOtp] = useState(false);
  const [twoFactorSetupData, setTwoFactorSetupData] = useState(null);
  const [setupTotpCode, setSetupTotpCode] = useState('');
  const [confirming2Fa, setConfirming2Fa] = useState(false);
  const [disablePassword, setDisablePassword] = useState('');
  const [disableTotpCode, setDisableTotpCode] = useState('');
  const [disabling2Fa, setDisabling2Fa] = useState(false);
  const [copiedSecret, setCopiedSecret] = useState(false);
  const [qrCodeDataUrl, setQrCodeDataUrl] = useState('');

  // Generate offline QR code Data URL whenever setup data changes
  useEffect(() => {
    if (twoFactorSetupData?.otpauth_uri) {
      QRCode.toDataURL(twoFactorSetupData.otpauth_uri, {
        width: 180,
        margin: 1,
        color: { dark: '#000000', light: '#ffffff' },
      })
        .then((url) => setQrCodeDataUrl(url))
        .catch((err) => {
          console.warn('QR data URL generation error:', err);
          setQrCodeDataUrl('');
        });
    } else {
      setQrCodeDataUrl('');
    }
  }, [twoFactorSetupData]);

  // Phone OTP Cooldown countdown
  useEffect(() => {
    if (phoneCooldown <= 0) return;
    const timer = setInterval(() => {
      setPhoneCooldown((prev) => (prev > 0 ? prev - 1 : 0));
    }, 1000);
    return () => clearInterval(timer);
  }, [phoneCooldown]);

  const loadSecurityStatus = async () => {
    try {
      const res = await api.getSecurityStatus();
      if (res && res.success) {
        setSecurityStatus(res);
      }
    } catch (err) {
      console.error('Failed to load security status:', err);
    }
  };

  const loadProfile = async () => {
    try {
      if (!profileData && !user) {
        setLoading(true);
      }
      const [res, withdrawRes, secRes] = await Promise.all([
        api.getProfile(),
        api.getWithdrawData().catch(() => null),
        api.getSecurityStatus().catch(() => null),
      ]);
      if (secRes && secRes.success) {
        setSecurityStatus(secRes);
      }
      if (res && res.success) {
        if (withdrawRes && withdrawRes.agent_requests) {
          res.agent_requests = withdrawRes.agent_requests;
        }
        setProfileData(res);
        if (res.user) {
          setName(res.user.name || '');
          setPhone(res.user.phone || '');
        }
      }
    } catch (err) {
      console.error('Failed to load profile:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (!authLoading) {
      if (isAuthenticated) {
        loadProfile();
      } else {
        setLoading(false);
      }
    }
  }, [isAuthenticated, authLoading]);

  const handleCopyUserId = (idText) => {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(idText).then(() => {
        setCopyIdText('Copied!');
        showToast('success', t('আইডি কপি হয়েছে', 'ID copied to clipboard!'));
        setTimeout(() => setCopyIdText('Copy'), 1800);
      }).catch(() => fallbackCopy(idText));
    } else {
      fallbackCopy(idText);
    }
  };

  const fallbackCopy = (text) => {
    const el = document.createElement('textarea');
    el.value = text;
    document.body.appendChild(el);
    el.select();
    document.execCommand('copy');
    document.body.removeChild(el);
    setCopyIdText('Copied!');
    showToast('success', t('কপি করা হয়েছে!', 'Copied!'));
    setTimeout(() => setCopyIdText('Copy'), 1800);
  };

  const handleCopyText = (text, msg) => {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text);
    } else {
      const el = document.createElement('textarea');
      el.value = text;
      document.body.appendChild(el);
      el.select();
      document.execCommand('copy');
      document.body.removeChild(el);
    }
    showToast('success', msg || t('কপি করা হয়েছে!', 'Copied to clipboard!'));
  };

  const loadActiveAgents = async () => {
    try {
      setLoadingAgents(true);
      const res = await api.getActiveAgents();
      if (res && res.success) {
        setActiveAgentsList(res.agents || []);
      }
    } catch (err) {
      console.error('Failed to load agents:', err);
    } finally {
      setLoadingAgents(false);
    }
  };

  const loadMoreBetsHistory = async () => {
    try {
      setLoadingMoreBets(true);
      const nextPage = betPage + 1;
      const res = await api.getBetHistory({ page: nextPage, per_page: 25 });
      if (res && res.success && res.records && res.records.length > 0) {
        setExtraBets(prev => [...prev, ...res.records]);
        setBetPage(nextPage);
        setHasMoreBets(res.has_more);
      } else {
        setHasMoreBets(false);
      }
    } catch (err) {
      console.error('Failed to load more bets:', err);
      setHasMoreBets(false);
    } finally {
      setLoadingMoreBets(false);
    }
  };

  const loadPlayerCoupons = async () => {
    try {
      setLoadingCoupons(true);
      const res = await api.getFreeSpinCoupons();
      if (res && res.success && res.data) {
        setPlayerCoupons(res.data);
      }
    } catch (err) {
      console.warn('Failed to load free spin coupons:', err);
    } finally {
      setLoadingCoupons(false);
    }
  };

  useEffect(() => {
    if (activeModal === 'claimVoucherModal') {
      loadPlayerCoupons();
    }
  }, [activeModal]);



  const triggerAppInstall = () => {
    if (window.deferredPrompt) {
      window.deferredPrompt.prompt();
      window.deferredPrompt.userChoice.then((choiceResult) => {
        if (choiceResult && choiceResult.outcome === 'accepted') {
          showToast('success', t('অ্যাপ সফলভাবে ইনস্টল করা হয়েছে!', 'App installed successfully!'));
        }
        window.deferredPrompt = null;
      });
      return;
    }

    const appUrl = initData?.settings?.app_download_url || '/download/app.apk';
    if (appUrl && appUrl !== '#' && !appUrl.startsWith('javascript:')) {
      showToast('info', t('অ্যাপ ফাইল ডাউনলোড শুরু হচ্ছে...', 'Starting app download...'));
      window.location.href = appUrl;
      return;
    }

    showToast('info', t('অ্যাপটি ইনস্টল করতে আপনার ব্রাউজার মেনু থেকে "Add to Home screen" নির্বাচন করুন।', 'To install app, choose "Add to Home screen" from your browser menu.'));
  };

  const handleUpdateProfile = async (e) => {
    e.preventDefault();
    try {
      setSubmitting(true);
      const res = await api.updateProfile({ name, phone });
      if (res && res.success) {
        showToast('success', t('প্রোফাইল সফলভাবে আপডেট হয়েছে', 'Profile updated successfully'));
        setActiveModal(null);
        loadProfile();
      } else {
        showToast('error', res?.message || t('আপডেট ব্যর্থ হয়েছে', 'Update failed'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('আপডেট ব্যর্থ হয়েছে', 'Update failed'));
    } finally {
      setSubmitting(false);
    }
  };

  const handleUpdatePassword = async (e) => {
    e.preventDefault();
    if (newPassword !== confirmPassword) {
      showToast('error', t('নতুন পাসওয়ার্ড দুটি মিলছে না', 'Passwords do not match'));
      return;
    }
    try {
      setSubmitting(true);
      const res = await api.updatePassword({
        current_password: currentPassword,
        new_password: newPassword,
        new_password_confirmation: confirmPassword,
      });
      if (res && res.success) {
        showToast('success', t('পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে', 'Password changed successfully'));
        setCurrentPassword('');
        setNewPassword('');
        setConfirmPassword('');
        setActiveModal(null);
      } else {
        showToast('error', res?.message || t('পাসওয়ার্ড পরিবর্তন ব্যর্থ হয়েছে', 'Password change failed'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('পাসওয়ার্ড পরিবর্তন ব্যর্থ', 'Password change failed'));
    } finally {
      setSubmitting(false);
    }
  };

  const handleClaimVoucher = async (e) => {
    e.preventDefault();
    if (!voucherCode.trim()) {
      showToast('warning', t('ভাউচার কোড লিখুন', 'Enter voucher code'));
      return;
    }
    try {
      setSubmitting(true);
      const res = await api.claimVoucher(voucherCode.trim());
      if (res && res.success) {
        showToast('success', res.message || t('ভাউচার সফলভাবে ক্লেইম করা হয়েছে!', 'Voucher claimed!'));
        setVoucherCode('');
        setActiveModal(null);
        if (res.new_balance !== undefined) {
          const newBal = parseFloat(res.new_balance);
          setProfileData(prev => prev ? {
            ...prev,
            user: {
              ...prev.user,
              balance: newBal,
              total_balance: newBal + parseFloat(prev.user?.bonus_balance || 0),
              formatted_balance: '৳ ' + newBal.toFixed(2),
            }
          } : null);
        }
        refreshBalance();
        loadProfile();
        loadPlayerCoupons();
      } else {
        showToast('error', res?.message || t('ভাউচার কোডটি সঠিক নয়', 'Invalid voucher code'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('ভাউচার ক্লেইম ব্যর্থ হয়েছে', 'Claim failed'));
    } finally {
      setSubmitting(false);
    }
  };

  const handleClaimDailyReward = async () => {
    try {
      const res = await api.claimDailyReward();
      if (res && res.success) {
        showToast('success', res.message || t('দৈনিক বোনাস ক্লেইম সফল হয়েছে!', 'Daily reward claimed!'));
        refreshBalance();
        loadProfile();
      } else {
        showToast('warning', res?.message || t('আজকের বোনাস ইতোমধ্যে ক্লেইম করা হয়েছে', 'Already claimed today'));
      }
    } catch (err) {
      showToast('error', err.message || t('ক্লেইম ব্যর্থ হয়েছে', 'Reward claim failed'));
    }
  };

  const handleClaimCashback = async () => {
    try {
      setClaimingCashback(true);
      const res = await api.claimVipCashback();
      if (res && res.success) {
        showToast('success', res.message || t('ভিআইপি ক্যাশব্যাক সফলভাবে ক্লেইম করা হয়েছে!', 'VIP Cashback claimed successfully!'));
        refreshBalance();
        loadProfile();
      } else {
        showToast('error', res?.message || t('ক্যাশব্যাক ক্লেইম ব্যর্থ হয়েছে', 'Failed to claim cashback'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('ক্যাশব্যাক ক্লেইম ব্যর্থ হয়েছে', 'Failed to claim cashback'));
    } finally {
      setClaimingCashback(false);
    }
  };

  // Phone Verification Handlers
  const handleSendPhoneOtp = async () => {
    if (phoneCooldown > 0) return;
    try {
      setSendingPhoneOtp(true);
      const res = await api.sendPhoneOtp();
      if (res.success) {
        showToast('success', res.message || t('ভেরিফিকেশন কোড পাঠানো হয়েছে', 'Verification code sent!'));
        setPhoneCooldown(res.cooldown_seconds || 60);
      } else {
        showToast('error', res.message || t('কোড পাঠানো যায়নি', 'Failed to send OTP'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('কোড পাঠানো যায়নি', 'Failed to send OTP'));
    } finally {
      setSendingPhoneOtp(false);
    }
  };

  const handleVerifyPhoneOtp = async (e) => {
    e.preventDefault();
    if (!phoneOtp.trim()) return;
    try {
      setVerifyingPhoneOtp(true);
      const res = await api.verifyPhoneOtp(phoneOtp.trim());
      if (res.success) {
        showToast('success', res.message || t('ফোন নম্বর সফলভাবে ভেরিফাই হয়েছে!', 'Phone verified successfully!'));
        setPhoneOtp('');
        loadSecurityStatus();
        loadProfile();
      } else {
        showToast('error', res.message || t('যাচাই ব্যর্থ হয়েছে', 'Verification failed'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('যাচাই ব্যর্থ হয়েছে', 'Verification failed'));
    } finally {
      setVerifyingPhoneOtp(false);
    }
  };

  // Google 2FA Handlers
  const handleInit2FaSetup = async () => {
    try {
      setSubmitting(true);
      const res = await api.initTwoFactorSetup();
      if (res.success) {
        setTwoFactorSetupData(res);
        setSetupTotpCode('');
      } else {
        showToast('error', res.message || t('2FA সেটআপ শুরু করা যায়নি', 'Failed to initialize 2FA setup'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('2FA সেটআপ শুরু করা যায়নি', 'Failed to initialize 2FA setup'));
    } finally {
      setSubmitting(false);
    }
  };

  const handleConfirm2FaSetup = async (e) => {
    e.preventDefault();
    if (!setupTotpCode.trim() || !twoFactorSetupData) return;
    try {
      setConfirming2Fa(true);
      const res = await api.confirmTwoFactorSetup({
        code: setupTotpCode.trim(),
        secret: twoFactorSetupData.secret,
        recovery_codes: twoFactorSetupData.recovery_codes,
      });
      if (res.success) {
        showToast('success', res.message || t('Google 2FA সফলভাবে সক্রিয় হয়েছে!', 'Google 2FA enabled successfully!'));
        setTwoFactorSetupData(null);
        setSetupTotpCode('');
        loadSecurityStatus();
      } else {
        showToast('error', res.message || t('অথেন্টিকেটর কোডটি সঠিক নয়', 'Invalid authenticator code'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('অথেন্টিকেটর কোডটি সঠিক নয়', 'Invalid authenticator code'));
    } finally {
      setConfirming2Fa(false);
    }
  };

  const handleDisable2Fa = async (e) => {
    e.preventDefault();
    if (!disablePassword || !disableTotpCode.trim()) return;
    try {
      setDisabling2Fa(true);
      const res = await api.disableTwoFactor({
        password: disablePassword,
        code: disableTotpCode.trim(),
      });
      if (res.success) {
        showToast('success', res.message || t('Google 2FA সফলভাবে নিষ্ক্রিয় করা হয়েছে।', 'Google 2FA disabled successfully!'));
        setDisablePassword('');
        setDisableTotpCode('');
        loadSecurityStatus();
      } else {
        showToast('error', res.message || t('2FA নিষ্ক্রিয় করা যায়নি', 'Failed to disable 2FA'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('2FA নিষ্ক্রিয় করা যায়নি', 'Failed to disable 2FA'));
    } finally {
      setDisabling2Fa(false);
    }
  };

  const formatDate = (dateStr) => {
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

  if (loading && !profileData && !user) {
    return (
      <div style={{ padding: '60px 20px', textAlign: 'center' }}>
        <p style={{ color: '#94a3b8', fontSize: '13px' }}>{t('প্রোফাইল প্রস্তুত হচ্ছে...', 'Preparing profile...')}</p>
      </div>
    );
  }

  if (!isAuthenticated) {
    return (
      <div style={{ maxWidth: '480px', margin: '60px auto', padding: '36px 20px', textAlign: 'center', background: 'var(--card-bg, #0f172a)', borderRadius: '16px', border: '1px solid var(--border-color, #334155)', boxShadow: '0 8px 32px rgba(0,0,0,0.4)' }}>
        <div style={{ width: '64px', height: '64px', borderRadius: '50%', background: 'rgba(245, 158, 11, 0.1)', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 18px' }}>
          <i className="fa-solid fa-lock" style={{ fontSize: '28px', color: 'var(--brand-primary, #ffd700)' }}></i>
        </div>
        <h3 style={{ color: '#fff', fontSize: '18px', fontWeight: '800', marginBottom: '8px' }}>{t('লগইন প্রয়োজন', 'Login Required')}</h3>
        <p style={{ color: '#94a3b8', fontSize: '13px', lineHeight: '1.5', marginBottom: '22px' }}>
          {t('আপনার একাউন্ট তথ্য ও প্রোফাইল দেখতে অনুগ্রহ করে লগইন করুন।', 'Please log in to your account to view your player profile.')}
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

  const u = profileData?.user || user;
  const isPhoneVerified = Boolean(
    securityStatus?.phone?.is_verified ||
    u?.is_phone_verified ||
    u?.phone_verified_at ||
    profileData?.user?.is_phone_verified ||
    profileData?.user?.phone_verified_at
  );
  const wallet = profileData?.wallet || {};
  const turnover = profileData?.turnover || { required: 0, completed: 0, remaining: 0, percentage: 100 };
  const referral = profileData?.referral || {};
  const support = profileData?.support || {};
  const vipCashback = profileData?.vip_cashback || {
    is_enabled: true,
    cashback_percentage: 1.0,
    min_claim_amount: 1.0,
    total_eligible_bet: 0,
    unclaimed_eligible_bet: 0,
    unclaimed_bets_count: 0,
    available_cashback: 0,
    previously_claimed_cashback: 0,
    total_cashback_earned: 0,
    can_claim: false,
    claims_history: [],
  };
  const rawPlayerId = u?.player_id || user?.player_id || '';
  const displayPlayerId = rawPlayerId ? rawPlayerId.replace(/^LAK[-_]?(?=Lak)/i, '') : '';
  const formattedId = displayPlayerId;
  const totalBalance = parseFloat(wallet.balance ?? u?.balance ?? 0);
  const bonusBalance = parseFloat(wallet.bonus_balance ?? u?.bonus_balance ?? 0);

  // All transactions & filter
  const allTxns = profileData?.transactions || [];

  const filteredTransactions = allTxns.filter((tx) => {
    // Exclude bet/win/refund records from transaction logs (handled in bet history)
    if (isBetRelated(tx)) {
      return false;
    }
    if (txFilter === 'all') return true;

    const typeStr = (tx.type || '').toLowerCase();
    const isWithdraw = ['admin_withdrawal', 'agent_withdrawal', 'withdraw', 'withdrawal', 'cashout', 'debit', 'admin_debit'].includes(typeStr);
    const isDeposit = ['deposit', 'gateway_deposit', 'agent_deposit', 'agent_credit', 'topup', 'credit', 'admin_credit'].includes(typeStr);
    const isBonus = ['bonus', 'referral', 'cashback', 'commission', 'reward', 'daily_checkin', 'claim', 'voucher', 'spin', 'gift'].includes(typeStr);

    if (txFilter === 'deposit') return isDeposit;
    if (txFilter === 'withdraw') return isWithdraw;
    if (txFilter === 'bonus') return isBonus;
    return true;
  });

  // Local agent requests
  const localRecords = profileData?.agent_requests || [];

  // Bonus records
  const bonusRecords = allTxns.filter((tx) => {
    if (isBetRelated(tx)) return false;
    const typeStr = (tx.type || '').toLowerCase();
    return ['bonus', 'referral', 'cashback', 'commission', 'reward', 'daily_checkin', 'claim'].includes(typeStr);
  });

  return (
    <div className="profile-new-wrapper">
      {/* 1. USER PROFILE HEADER CARD (LEFT: AVATAR+NAME+ID, RIGHT: BALANCE) */}
      <div className="profile-header-card">
        {/* LEFT SIDE: Avatar + Name + Subtext + ID Copy */}
        <div className="profile-header-left">
          <div className="profile-avatar-box" onClick={() => setActiveModal('profileDetailsModal')} title={t('প্রোফাইল তথ্য এডিট করুন', 'Edit Profile Details')}>
            <div className="profile-avatar-circle">
              {u?.avatar ? (
                <img src={u.avatar.startsWith('/') ? u.avatar : `/${u.avatar}`} alt="Avatar" className="profile-avatar-img" />
              ) : (
                <svg width="34" height="34" viewBox="0 0 24 24" fill="#ffffff">
                  <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" />
                </svg>
              )}
            </div>
            <div className="profile-avatar-edit-badge" title={t('প্রোফাইল তথ্য এডিট করুন', 'Edit Profile Details')}>
              <svg width="11" height="11" viewBox="0 0 24 24" fill="#000000">
                <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z" />
              </svg>
            </div>
          </div>

          <div className="profile-user-info">
            <div className="profile-user-name">{u?.name || u?.username || 'Player'}</div>
            <div className="profile-user-subname">
              @ {u?.username} • {u?.phone || '01712345678'}
            </div>
            <div className="profile-id-box">
              <span className="profile-id-text">ID: {formattedId}</span>
              <button
                type="button"
                className="profile-id-copy-btn"
                onClick={() => handleCopyUserId(formattedId)}
                title={t('ইউজার আইডি কপি করুন', 'Copy User ID')}
              >
                <i className="fa-solid fa-copy"></i>
                <span>{copyIdText}</span>
              </button>
            </div>
          </div>
        </div>

        {/* RIGHT SIDE: Top Right Corner Main Balance Widget */}
        <div className="profile-header-right">
          <div className="profile-wallet-pill">
            <div className="wallet-pill-label">
              <i className="fa-solid fa-wallet text-amber-400"></i>
              <span>{t('মেইন ওয়ালেট', 'Main Wallet')}</span>
            </div>
            <div className="wallet-pill-amount">
              ৳ {totalBalance.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
            </div>
            {bonusBalance > 0 && (
              <div style={{ fontSize: '10px', color: '#fbbf24', fontWeight: 700, marginTop: '3px', display: 'flex', alignItems: 'center', justifyContent: 'flex-end', gap: '3px' }}>
                <i className="fa-solid fa-gift"></i>
                <span>{t('বোনাস:', 'Bonus:')} ৳ {bonusBalance.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* 2. WALLET ACTIONS SECTION */}
      <div className="profile-section-card">
        <div className="profile-section-title">
          <i className="fa-solid fa-wallet"></i>
          <span>{t('ওয়ালেট অপশন', 'Wallet Options')}</span>
        </div>
        <div className="profile-tiles-row-2">
          {/* Deposit */}
          <Link to="/deposit" className="profile-action-tile">
            <span className="tile-badge badge-new">{t('নতুন', 'NEW')}</span>
            <div className="tile-icon-box">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z" />
              </svg>
            </div>
            <span className="tile-label">{t('ডিপোজিট', 'Deposit')}</span>
          </Link>

          {/* Withdrawal */}
          <Link to="/withdraw" className="profile-action-tile">
            <span className="tile-badge badge-fast">{t('দ্রুত', 'FAST')}</span>
            <div className="tile-icon-box">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z" />
                <circle cx="12" cy="15" r="1.5" />
              </svg>
            </div>
            <span className="tile-label">{t('উইথড্র', 'Withdrawal')}</span>
          </Link>
        </div>
      </div>

      {/* 3. RECORDS & HISTORY SECTION */}
      <div className="profile-section-card">
        <div className="profile-section-title">
          <i className="fa-solid fa-clock-rotate-left"></i>
          <span>{t('রেকর্ড ও ইতিহাস', 'Records & History')}</span>
        </div>
        <div className="profile-tiles-row-3">
          {/* Transactions */}
          <div className="profile-action-tile" onClick={() => handleOpenModal('transactionRecordModal')}>
            {(() => {
              const currentTxCount = allTxns.filter((tx) => !isBetRelated(tx)).length;
              const unreadTx = Math.max(0, currentTxCount - seenTxCount);
              return unreadTx > 0 ? (
                <span className="tile-badge badge-count">{unreadTx}</span>
              ) : null;
            })()}
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M18 17H6v-2h12v2zm0-4H6v-2h12v2zm0-4H6V7h12v2zM3 22l1.5-1.5L6 22l1.5-1.5L9 22l1.5-1.5L12 22l1.5-1.5L15 22l1.5-1.5L18 22l1.5-1.5L21 22V2l-1.5 1.5L18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2 7.5 3.5 6 2 4.5 3.5 3 2v20z" />
              </svg>
            </div>
            <span className="tile-label">{t('লেনদেন', 'Transactions')}</span>
          </div>

          {/* Bet History */}
          <div className="profile-action-tile" onClick={() => handleOpenModal('betHistoryModal')}>
            {(() => {
              const currentBetCount = (profileData?.bet_records || []).filter(b => {
                const s = (b.status || '').toLowerCase();
                if (['pending', 'open', 'unsettled', 'refunded'].includes(s)) return false;
                const winAmt = parseFloat(b.win_amount || 0);
                const betAmt = parseFloat(b.amount || 0);
                return ['win', 'loss', 'lose', 'won', 'settled'].includes(s) || winAmt > 0 || betAmt > 0;
              }).length;
              const unreadBet = Math.max(0, currentBetCount - seenBetCount);
              return unreadBet > 0 ? (
                <span className="tile-badge badge-count">{unreadBet}</span>
              ) : null;
            })()}
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M3 13h2v-2H3v2zm0 4h2v-2H3v2zm0-8h2V7H3v2zm4 4h14v-2H7v2zm0 4h14v-2H7v2zM7 7v2h14V7H7z" />
              </svg>
            </div>
            <span className="tile-label">{t('বেটিং হিস্ট্রি', 'Betting History')}</span>
          </div>

          {/* Turnover */}
          <div className="profile-action-tile" onClick={() => setActiveModal('turnoverModal')}>
            <span className="tile-badge badge-turnover">{turnover.percentage || 0}%</span>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M12 4V1L8 5l4 4V6c3.31 0 6 2.69 6 6 0 1.01-.25 1.97-.7 2.8l1.46 1.46A7.93 7.93 0 0020 12c0-4.42-3.58-8-8-8zm0 14c-3.31 0-6-2.69-6-6 0-1.01.25-1.97.7-2.8L5.24 7.74A7.93 7.93 0 004 12c0 4.42 3.58 8 8 8v3l4-4-4-4v3z" />
              </svg>
            </div>
            <span className="tile-label">{t('টার্নওভার', 'Turnover')}</span>
          </div>
        </div>

        <div className="profile-tiles-row-3" style={{ marginTop: '8px' }}>
          {/* VIP Cashback */}
          <div className="profile-action-tile" onClick={() => setActiveModal('vipCashbackModal')}>
            {parseFloat(vipCashback.available_cashback || 0) > 0 ? (
              <span className="tile-badge badge-new" style={{ background: '#fbbf24', color: '#000', fontWeight: 800 }}>
                ৳{parseFloat(vipCashback.available_cashback).toFixed(0)}
              </span>
            ) : null}
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .55-.45 1-1 1H6c-.55 0-1-.45-1-1v-1h14v1z" />
              </svg>
            </div>
            <span className="tile-label">{t('ভিআইপি ক্যাশব্যাক', 'VIP Cashback')}</span>
          </div>

          {/* Bonus Record */}
          <div className="profile-action-tile" onClick={() => setActiveModal('bonusRecordModal')}>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M20 6h-2.18c.11-.31.18-.65.18-1 0-1.66-1.34-3-3-3-1.05 0-1.96.54-2.5 1.35l-.5.65-.5-.65C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1h-2V5c0-.55.45-1 1-1zM9 4c.55 0 1 .45 1 1v1H8c-.55 0-1-.45-1-1s.45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h7v6h2V8h7v6z" />
              </svg>
            </div>
            <span className="tile-label">{t('বোনাস রেকর্ড', 'Bonus Records')}</span>
          </div>

          {/* Agent Record */}
          <div className="profile-action-tile" onClick={() => setActiveModal('localRecordModal')}>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z" />
              </svg>
            </div>
            <span className="tile-label">{t('এজেন্ট রেকর্ড', 'Agent Records')}</span>
          </div>
        </div>

        <div className="profile-tiles-row-3" style={{ marginTop: '8px' }}>
          {/* Agent List */}
          <div className="profile-action-tile" onClick={() => { setActiveModal('agentListModal'); loadActiveAgents(); }}>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#10b981">
                <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" />
              </svg>
            </div>
            <span className="tile-label">{t('এজেন্ট তালিকা', 'Agent List')}</span>
          </div>
        </div>
      </div>

      {/* 4. SETTINGS & SERVICES SECTION */}
      <div className="profile-section-card">
        <div className="profile-section-title">
          <i className="fa-solid fa-sliders"></i>
          <span>{t('সেটিংস ও সেবা', 'Settings & Services')}</span>
        </div>

        <div className="profile-tiles-row-4">
          {/* 1. Profile Details & Avatar Edit */}
          <div className="profile-action-tile" onClick={() => setActiveModal('profileDetailsModal')}>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z" />
              </svg>
            </div>
            <span className="tile-label">{t('প্রোফাইল তথ্য', 'Profile Info')}</span>
          </div>

          {/* 2. Change Password */}
          <div className="profile-action-tile" onClick={() => setActiveModal('changePasswordModal')}>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M12.65 10C11.83 7.67 9.61 6 7 6c-3.31 0-6 2.69-6 6s2.69 6 6 6c2.61 0 4.83-1.67 5.65-4H17v2h2v-2h2v-2H12.65zM7 14c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z" />
              </svg>
            </div>
            <span className="tile-label">{t('পাসওয়ার্ড', 'Password')}</span>
          </div>

          {/* 3. Phone Verification */}
          <div className="profile-action-tile" onClick={() => setActiveModal('phoneVerificationModal')}>
            <span
              className="tile-badge badge-new"
              style={{
                background: securityStatus?.phone?.is_verified ? '#10b981' : '#f59e0b',
                color: securityStatus?.phone?.is_verified ? '#fff' : '#000',
                fontWeight: 800
              }}
            >
              {securityStatus?.phone?.is_verified ? 'Verified' : 'Unverified'}
            </span>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill={securityStatus?.phone?.is_verified ? '#10b981' : '#f59e0b'}>
                <path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z" />
              </svg>
            </div>
            <span className="tile-label">{t('ফোন ভেরিফাই', 'Verify Phone')}</span>
          </div>

          {/* 4. Google Authenticator 2FA */}
          <div className="profile-action-tile" onClick={() => setActiveModal('twoFactorModal')}>
            <span
              className="tile-badge badge-new"
              style={{
                background: securityStatus?.two_factor?.is_enabled ? '#10b981' : '#64748b',
                color: '#fff',
                fontWeight: 800
              }}
            >
              {securityStatus?.two_factor?.is_enabled ? '2FA ON' : '2FA OFF'}
            </span>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill={securityStatus?.two_factor?.is_enabled ? '#10b981' : '#38bdf8'}>
                <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z" />
              </svg>
            </div>
            <span className="tile-label">{t('গুগল 2FA', 'Google 2FA')}</span>
          </div>
        </div>

        <div className="profile-tiles-row-4" style={{ marginTop: '8px' }}>
          {/* 5. Referral Network Portal */}
          <a
            href="/referral"
            className="profile-action-tile"
            style={{ textDecoration: 'none', color: 'inherit' }}
          >
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" />
              </svg>
            </div>
            <span className="tile-label">{t('রেফারেল', 'Referral')}</span>
          </a>

          {/* 6. Voucher Code Claim */}
          <div className="profile-action-tile" onClick={() => setActiveModal('claimVoucherModal')}>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#fbbf24">
                <path d="M19.5 3.5L18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2 7.5 3.5 6 2 4.5 3.5 3 2v20l1.5-1.5L6 22l1.5-1.5L9 22l1.5-1.5L12 22l1.5-1.5L15 22l1.5-1.5L18 22l1.5-1.5L21 22V2l-1.5 1.5zM19 19.09H5V4.91h14v14.18zM6 15h12v2H6zm0-4h12v2H6zm0-4h12v2H6z" />
              </svg>
            </div>
            <span className="tile-label">{t('ভাউচার কোড', 'Voucher Code')}</span>
          </div>

          {/* 7. Mobile App Install */}
          <div className="profile-action-tile" onClick={triggerAppInstall}>
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#a855f7">
                <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
              </svg>
            </div>
            <span className="tile-label">{t('অ্যাপ ইন্সটল', 'Install App')}</span>
          </div>

          {/* 8. Live Support */}
          <a
            href={support.live_support_url || 'https://t.me/bkash77_support'}
            target="_blank"
            rel="noreferrer"
            className="profile-action-tile"
          >
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#06b6d4">
                <path d="M12 1a9 9 0 0 0-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7a9 9 0 0 0-9-9z" />
              </svg>
            </div>
            <span className="tile-label">{t('লাইভ সাপোর্ট', 'Live Support')}</span>
          </a>
        </div>

        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px', marginTop: '8px' }}>
          {/* 9. Telegram Support */}
          <a
            href={support.telegram_link || support.live_support_url || 'https://t.me/bkash77_support'}
            target="_blank"
            rel="noreferrer"
            className="profile-action-tile"
          >
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#0088cc">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 0 0-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.75-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z" />
              </svg>
            </div>
            <span className="tile-label">{t('টেলিগ্রাম সাপোর্ট', 'Telegram Support')}</span>
          </a>

          {/* 10. Logout */}
          <div
            className="profile-action-tile"
            onClick={logout}
            style={{ border: '1px solid rgba(239,68,68,0.4)', background: 'rgba(239,68,68,0.1)' }}
          >
            <div className="tile-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="#ef4444">
                <path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z" />
              </svg>
            </div>
            <span className="tile-label" style={{ color: '#ef4444' }}>{t('লগআউট', 'Logout')}</span>
          </div>
        </div>

        {/* Theme Mode Switcher Strip */}
        <div style={{ background: 'var(--surface-subcard, #1e293b)', border: '1px solid var(--border-subtle, #334155)', borderRadius: '14px', padding: '10px', marginTop: '10px' }}>
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '6px' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '11.5px', fontWeight: 800, color: 'var(--brand-primary, #ffd700)' }}>
              <i className="fa-solid fa-wand-magic-sparkles"></i>
              <span>{t('থিম মোড', 'Theme Mode')}</span>
            </div>
          </div>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: '6px' }}>
            <button
              type="button"
              onClick={() => setTheme('default')}
              className="theme-mode-btn"
              style={{
                padding: '6px 4px',
                borderRadius: '8px',
                fontSize: '11px',
                fontWeight: 'bold',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '4px',
                border: theme === 'default' ? '1px solid #ffd700' : 'none',
                background: theme === 'default' ? '#ffd700' : 'rgba(255,255,255,0.06)',
                color: theme === 'default' ? '#000' : '#cbd5e1',
                cursor: 'pointer',
              }}
            >
              <i className="fa-solid fa-palette" style={{ fontSize: '10px' }}></i>
              <span>{t('ডিফল্ট', 'Default')}</span>
            </button>
            <button
              type="button"
              onClick={() => setTheme('dark')}
              className="theme-mode-btn"
              style={{
                padding: '6px 4px',
                borderRadius: '8px',
                fontSize: '11px',
                fontWeight: 'bold',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '4px',
                border: theme === 'dark' ? '1px solid #ffd700' : 'none',
                background: theme === 'dark' ? '#ffd700' : 'rgba(255,255,255,0.06)',
                color: theme === 'dark' ? '#000' : '#cbd5e1',
                cursor: 'pointer',
              }}
            >
              <i className="fa-solid fa-moon" style={{ fontSize: '10px' }}></i>
              <span>{t('ডার্ক', 'Dark')}</span>
            </button>
            <button
              type="button"
              onClick={() => setTheme('light')}
              className="theme-mode-btn"
              style={{
                padding: '6px 4px',
                borderRadius: '8px',
                fontSize: '11px',
                fontWeight: 'bold',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '4px',
                border: theme === 'light' ? '1px solid #ffd700' : 'none',
                background: theme === 'light' ? '#ffd700' : 'rgba(255,255,255,0.06)',
                color: theme === 'light' ? '#000' : '#cbd5e1',
                cursor: 'pointer',
              }}
            >
              <i className="fa-solid fa-sun" style={{ fontSize: '10px' }}></i>
              <span>{t('লাইট', 'Light')}</span>
            </button>
          </div>
        </div>
      </div>

      {/* ======================================================== */}
      {/* MODAL: VIP CASHBACK                                       */}
      {/* ======================================================== */}
      {activeModal === 'vipCashbackModal' && (
        <div className="profile-modal-overlay active" onClick={handleCloseModal}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()} style={{ maxWidth: '520px', border: '1px solid rgba(251, 191, 36, 0.3)', background: 'linear-gradient(155deg, #0b1120 0%, #0f172a 100%)' }}>
            <button className="profile-modal-close" onClick={handleCloseModal}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>

            {/* Header */}
            <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '14px', paddingRight: '52px', flexWrap: 'wrap' }}>
              <div style={{ color: '#fbbf24', display: 'flex', alignItems: 'center', gap: '8px', fontSize: '16px', fontWeight: 900 }}>
                <span style={{ width: '28px', height: '28px', borderRadius: '8px', background: 'rgba(251, 191, 36, 0.15)', border: '1px solid rgba(251, 191, 36, 0.3)', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', color: '#fbbf24', fontSize: '13px' }}>
                  <i className="fa-solid fa-crown"></i>
                </span>
                <span>{t('ভিআইপি ক্যাশব্যাক', 'VIP Cashback')}</span>
              </div>
              <span style={{
                background: vipCashback.is_enabled ? 'rgba(251, 191, 36, 0.15)' : 'rgba(239, 68, 68, 0.15)',
                border: `1px solid ${vipCashback.is_enabled ? 'rgba(251, 191, 36, 0.35)' : 'rgba(239, 68, 68, 0.35)'}`,
                color: vipCashback.is_enabled ? '#fbbf24' : '#f87171',
                borderRadius: '999px',
                padding: '3px 10px',
                fontSize: '11px',
                fontWeight: 800,
                display: 'inline-flex',
                alignItems: 'center',
                gap: '4px',
              }}>
                <i className={`fa-solid ${vipCashback.is_enabled ? 'fa-bolt' : 'fa-power-off'}`} style={{ fontSize: '9px' }}></i>
                <span>{vipCashback.is_enabled ? t('সক্রিয়', 'Active') : t('নিষ্ক্রিয়', 'Disabled')}</span>
              </span>
            </div>

            {/* 3-Grid Metrics (Rate Hidden) */}
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '8px', marginBottom: '12px' }}>
              <div style={{ background: 'rgba(15, 23, 42, 0.7)', border: '1px solid rgba(255, 255, 255, 0.08)', borderRadius: '12px', padding: '10px 12px' }}>
                <div style={{ fontSize: '10.5px', color: '#94a3b8', fontWeight: 600 }}>{t('উপযুক্ত মোট বেট', 'Eligible Bets')}</div>
                <div style={{ fontSize: '15px', fontWeight: 800, color: '#e2e8f0', marginTop: '2px' }}>৳ {parseFloat(vipCashback.total_eligible_bet || 0).toFixed(2)}</div>
              </div>
              <div style={{ background: 'rgba(15, 23, 42, 0.7)', border: '1px solid rgba(255, 255, 255, 0.08)', borderRadius: '12px', padding: '10px 12px' }}>
                <div style={{ fontSize: '10.5px', color: '#94a3b8', fontWeight: 600 }}>{t('সর্বমোট অর্জিত', 'Total Earned')}</div>
                <div style={{ fontSize: '15px', fontWeight: 800, color: '#10b981', marginTop: '2px' }}>৳ {parseFloat(vipCashback.total_cashback_earned || 0).toFixed(2)}</div>
              </div>
              <div style={{ background: 'rgba(15, 23, 42, 0.7)', border: '1px solid rgba(255, 255, 255, 0.08)', borderRadius: '12px', padding: '10px 12px' }}>
                <div style={{ fontSize: '10.5px', color: '#94a3b8', fontWeight: 600 }}>{t('ইতোমধ্যে ক্লেইমকৃত', 'Claimed Amount')}</div>
                <div style={{ fontSize: '15px', fontWeight: 800, color: '#cbd5e1', marginTop: '2px' }}>৳ {parseFloat(vipCashback.previously_claimed_cashback || 0).toFixed(2)}</div>
              </div>
            </div>

            {/* Minimum Claim Amount Notice (Task 6) */}
            <div style={{
              background: 'rgba(251, 191, 36, 0.08)',
              border: '1px solid rgba(251, 191, 36, 0.25)',
              borderRadius: '12px',
              padding: '10px 12px',
              marginBottom: '12px',
              display: 'flex',
              alignItems: 'center',
              gap: '8px',
            }}>
              <i className="fa-solid fa-circle-exclamation" style={{ color: '#fbbf24', fontSize: '15px', flexShrink: 0 }}></i>
              <div style={{ fontSize: '11px', color: '#cbd5e1', lineHeight: '1.4' }}>
                <span style={{ color: '#fbbf24', fontWeight: 800 }}>
                  {t('নূন্যতম ক্লেইম অ্যামাউন্ট: ', 'Minimum Claim Amount: ')}
                  ৳{parseFloat(vipCashback.min_claim_amount || 1.0).toFixed(2)} BDT
                </span>
                <div style={{ color: '#94a3b8', fontSize: '10.5px', marginTop: '2px' }}>
                  {t('নির্ধারিত নূন্যতম অ্যামাউন্টে না পৌঁছানো পর্যন্ত ক্যাশব্যাক ক্লেইম করা যাবে না।', 'Cashback cannot be claimed until the minimum required amount is reached.')}
                </div>
              </div>
            </div>

            {/* Available Box & Action */}
            <div style={{ background: 'linear-gradient(135deg, rgba(30, 41, 59, 0.9) 0%, rgba(15, 23, 42, 0.95) 100%)', border: '1px solid rgba(251, 191, 36, 0.3)', borderRadius: '14px', padding: '12px', marginBottom: '12px' }}>
              <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '8px' }}>
                <div>
                  <div style={{ fontSize: '10.5px', color: '#94a3b8', fontWeight: 700, textTransform: 'uppercase' }}>{t('দাবিযোগ্য ক্যাশব্যাক', 'Available to Claim')}</div>
                  <div style={{ fontSize: '20px', fontWeight: 900, color: '#fbbf24', marginTop: '2px' }}>
                    ৳ {parseFloat(vipCashback.available_cashback || 0).toFixed(2)} <span style={{ fontSize: '11px', color: '#94a3b8' }}>BDT</span>
                  </div>
                </div>

                <button
                  type="button"
                  disabled={!vipCashback.can_claim || parseFloat(vipCashback.available_cashback || 0) <= 0 || claimingCashback}
                  onClick={handleClaimCashback}
                  style={{
                    background: (vipCashback.can_claim && parseFloat(vipCashback.available_cashback || 0) > 0) ? 'linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%)' : 'rgba(255, 255, 255, 0.08)',
                    color: (vipCashback.can_claim && parseFloat(vipCashback.available_cashback || 0) > 0) ? '#0f172a' : '#64748b',
                    border: 'none',
                    borderRadius: '10px',
                    padding: '10px 18px',
                    fontSize: '12px',
                    fontWeight: 800,
                    cursor: (vipCashback.can_claim && parseFloat(vipCashback.available_cashback || 0) > 0 && !claimingCashback) ? 'pointer' : 'not-allowed',
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '6px',
                    boxShadow: (vipCashback.can_claim && parseFloat(vipCashback.available_cashback || 0) > 0) ? '0 4px 12px rgba(251, 191, 36, 0.3)' : 'none',
                    opacity: claimingCashback ? 0.7 : 1,
                  }}
                >
                  <i className={`fa-solid ${claimingCashback ? 'fa-spinner fa-spin' : 'fa-hand-holding-dollar'}`}></i>
                  <span>{claimingCashback ? t('প্রক্রিয়াধীন...', 'Claiming...') : t('ক্যাশব্যাক ক্লেইম করুন', 'Claim Cashback')}</span>
                </button>
              </div>

              {parseFloat(vipCashback.available_cashback || 0) <= 0 ? (
                <div style={{ background: 'rgba(0, 0, 0, 0.3)', borderRadius: '8px', padding: '8px 10px', fontSize: '11px', color: '#94a3b8', display: 'flex', alignItems: 'center', gap: '6px', marginTop: '10px' }}>
                  <i className="fa-solid fa-circle-info" style={{ color: '#fbbf24', fontSize: '12px' }}></i>
                  <span>{t('বর্তমানে কোনো দাবিযোগ্য ক্যাশব্যাক নেই। নতুন ক্যাশব্যাক অর্জন করতে যেকোনো গেমসে বেট সম্পন্ন করুন।', 'No claimable cashback currently. Place bets on any game to earn cashback.')}</span>
                </div>
              ) : (
                <div style={{ background: 'rgba(16, 185, 129, 0.12)', border: '1px solid rgba(16, 185, 129, 0.3)', borderRadius: '8px', padding: '8px 10px', fontSize: '11px', color: '#34d399', display: 'flex', alignItems: 'center', gap: '6px', marginTop: '10px' }}>
                  <i className="fa-solid fa-circle-check" style={{ fontSize: '12px' }}></i>
                  <span>{vipCashback.unclaimed_bets_count} {t('টি উপযুক্ত বেট থেকে ক্যাশব্যাক দাবি করার জন্য প্রস্তুত!', 'eligible bets ready for cashback claim!')}</span>
                </div>
              )}
            </div>

            {/* History Accordion */}
            <div>
              <button
                type="button"
                onClick={() => setShowCashbackHistory(prev => !prev)}
                style={{ width: '100%', background: 'rgba(255, 255, 255, 0.04)', border: '1px solid rgba(255, 255, 255, 0.06)', borderRadius: '10px', padding: '9px 12px', fontSize: '11.5px', fontWeight: 700, color: '#cbd5e1', display: 'flex', alignItems: 'center', justifyContent: 'space-between', cursor: 'pointer' }}
              >
                <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                  <i className="fa-solid fa-receipt" style={{ color: '#fbbf24' }}></i>
                  <span>{t('ক্যাশব্যাক ক্লেইম ইতিহাস', 'Cashback Claim History')}</span>
                  {(vipCashback.claims_history || []).length > 0 && (
                    <span style={{ background: 'rgba(251, 191, 36, 0.2)', color: '#fbbf24', borderRadius: '999px', padding: '1px 7px', fontSize: '10px', fontWeight: 800 }}>
                      {vipCashback.claims_history.length}
                    </span>
                  )}
                </span>
                <i className={`fa-solid ${showCashbackHistory ? 'fa-chevron-up' : 'fa-chevron-down'}`} style={{ fontSize: '10px', color: '#94a3b8' }}></i>
              </button>

              {showCashbackHistory && (
                <div style={{ marginTop: '8px', maxHeight: '240px', overflowY: 'auto', background: 'rgba(15, 23, 42, 0.7)', border: '1px solid rgba(255, 255, 255, 0.06)', borderRadius: '10px', padding: '8px', display: 'flex', flexDirection: 'column', gap: '6px' }}>
                  {(vipCashback.claims_history || []).length === 0 ? (
                    <div style={{ textAlign: 'center', padding: '16px 8px', color: '#64748b', fontSize: '11px' }}>
                      <i className="fa-solid fa-crown" style={{ fontSize: '20px', color: '#334155', display: 'block', marginBottom: '6px' }}></i>
                      {t('কোনো পূর্ববর্তী ক্লেইম রেকর্ড পাওয়া যায়নি।', 'No prior claim records found.')}
                    </div>
                  ) : (
                    vipCashback.claims_history.map(ch => (
                      <div key={ch.id} style={{ background: 'rgba(255, 255, 255, 0.03)', border: '1px solid rgba(255, 255, 255, 0.04)', borderRadius: '8px', padding: '8px 10px', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                        <div>
                          <div style={{ fontSize: '11px', fontWeight: 800, color: '#f1f5f9', fontFamily: 'monospace' }}>{ch.reference}</div>
                          <div style={{ fontSize: '9.5px', color: '#94a3b8', marginTop: '2px' }}>{ch.date_formatted} • ({ch.bets_count} {t('বেট', 'bets')})</div>
                        </div>
                        <div style={{ textAlign: 'right' }}>
                          <div style={{ fontSize: '12px', fontWeight: 900, color: '#10b981' }}>+৳ {parseFloat(ch.amount || 0).toFixed(2)}</div>
                          <div style={{ fontSize: '9px', color: '#64748b' }}>{t('বেট', 'Bets')}: ৳ {parseFloat(ch.bet_amount || 0).toFixed(2)}</div>
                        </div>
                      </div>
                    ))
                  )}
                </div>
              )}
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: BET RECORD / BET HISTORY                           */}
      {/* ======================================================== */}
      {activeModal === 'betHistoryModal' && (
        <div className="profile-modal-overlay active" onClick={handleCloseModal}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()} style={{ maxWidth: '520px' }}>
            <button className="profile-modal-close" onClick={handleCloseModal}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#ffd700', marginBottom: '8px', fontSize: '16px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-trophy text-amber-400"></i>
              <span>Betting History ({t('বেটিং ইতিহাস', 'Betting History')})</span>
            </h3>

            {(() => {
              const allRawBets = [...(profileData?.bet_records || []), ...extraBets];
              // Deduplicate by bet id
              const seenBetIds = new Set();
              const uniqueBets = [];
              for (const b of allRawBets) {
                if (!seenBetIds.has(b.id)) {
                  seenBetIds.add(b.id);
                  uniqueBets.push(b);
                }
              }

              const validBets = uniqueBets.filter(b => {
                const s = (b.status || '').toLowerCase();
                if (['pending', 'open', 'unsettled', 'refunded'].includes(s)) return false;
                const winAmt = parseFloat(b.win_amount || 0);
                const betAmt = parseFloat(b.amount || 0);
                if (winAmt <= 0 && betAmt <= 0) return false;
                return ['win', 'loss', 'lose', 'won', 'settled'].includes(s) || winAmt > 0 || betAmt > 0;
              });

              return (
                <>
                  <div style={{ fontSize: '12px', color: '#94a3b8', marginBottom: '12px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <span>{t('আপনার বেটিং ও ম্যাচ প্রেডিকশন রেকর্ড:', 'Your betting & match prediction records:')}</span>
                    <span style={{ background: 'rgba(251,191,36,0.12)', color: '#fbbf24', padding: '2px 8px', borderRadius: '4px', fontWeight: 700, fontSize: '11px', border: '1px solid rgba(251,191,36,0.25)' }}>
                      {t(`মোট ${validBets.length} টি রেকর্ড (সর্বশেষ ১০০টি পর্যন্ত)`, `${validBets.length} records (latest 100 max)`)}
                    </span>
                  </div>

                  <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', maxHeight: '420px', overflowY: 'auto', paddingRight: '4px' }}>
                    {validBets.length === 0 ? (
                      <div style={{ textAlign: 'center', padding: '30px 10px', color: '#64748b', fontSize: '12px' }}>
                        {t('কোনো বেট রেকর্ড নেই।', 'No bet records.')}
                      </div>
                    ) : (
                      validBets.map((bet) => {
                        const statusLower = (bet.status || '').toLowerCase();
                        const winAmt = parseFloat(bet.win_amount || 0);
                        const betAmt = parseFloat(bet.amount || 0);
                        const isWin = ['win', 'won'].includes(statusLower) || (winAmt > betAmt) || (winAmt > 0 && betAmt === 0);
                        const displayAmt = isWin ? (winAmt > 0 ? winAmt : betAmt) : betAmt;

                        return (
                          <div key={bet.id} style={{ background: '#0f172a', border: '1px solid #334155', borderRadius: '10px', padding: '11px 13px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                            <div>
                              <div style={{ fontWeight: 700, fontSize: '13.5px', color: '#ffffff', marginBottom: '4px' }}>{bet.game_name || 'Game'}</div>
                              <div style={{ fontSize: '11px', color: '#94a3b8', display: 'flex', alignItems: 'center', gap: '5px' }}>
                                <i className="fa-regular fa-clock" style={{ fontSize: '10px', opacity: 0.7 }}></i>
                                <span>{bet.formatted_time || formatDate(bet.created_at)}</span>
                              </div>
                            </div>
                            <div style={{ textAlign: 'right' }}>
                              <div style={{ fontSize: '13px', fontWeight: 800, color: isWin ? '#10b981' : '#ef4444', marginBottom: '3px' }}>
                                {isWin ? '+' : '-'}৳ {displayAmt.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                              </div>
                              <span style={{
                                fontSize: '10px',
                                textTransform: 'uppercase',
                                fontWeight: 800,
                                letterSpacing: '0.5px',
                                padding: '2px 8px',
                                borderRadius: '4px',
                                background: isWin ? 'rgba(16,185,129,0.18)' : 'rgba(239,68,68,0.18)',
                                color: isWin ? '#10b981' : '#ef4444',
                                border: `1px solid ${isWin ? 'rgba(16,185,129,0.35)' : 'rgba(239,68,68,0.35)'}`
                              }}>
                                {isWin ? t('জয়', 'WIN') : t('হার', 'LOSS')}
                              </span>
                            </div>
                          </div>
                        );
                      })
                    )}

                    {hasMoreBets && (
                      <div style={{ textAlign: 'center', marginTop: '8px' }}>
                        <button
                          type="button"
                          onClick={loadMoreBetsHistory}
                          disabled={loadingMoreBets}
                          style={{
                            background: 'rgba(255,255,255,0.06)',
                            border: '1px solid #475569',
                            color: '#fbbf24',
                            fontSize: '12px',
                            fontWeight: 700,
                            padding: '8px 16px',
                            borderRadius: '8px',
                            cursor: 'pointer',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px'
                          }}
                        >
                          {loadingMoreBets ? (
                            <>
                              <i className="fa-solid fa-spinner fa-spin"></i>
                              <span>{t('লোড হচ্ছে...', 'Loading...')}</span>
                            </>
                          ) : (
                            <>
                              <i className="fa-solid fa-angles-down"></i>
                              <span>{t('আরও বেট রেকর্ড লোড করুন', 'Load More')}</span>
                            </>
                          )}
                        </button>
                      </div>
                    )}
                  </div>
                </>
              );
            })()}
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: AGENT LIST (এজেন্ট তালিকা)                           */}
      {/* ======================================================== */}
      {activeModal === 'agentListModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()} style={{ maxWidth: '480px' }}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#ffd700', marginBottom: '8px', fontSize: '16px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-users text-emerald-400"></i>
              <span>{t('অনুমোদিত এজেন্ট তালিকা', 'Approved Agent List')}</span>
            </h3>
            <div style={{ fontSize: '12px', color: '#94a3b8', marginBottom: '14px' }}>
              {t('অ্যাডমিন কর্তৃক সক্রিয় ও অনুমোদিত এজেন্টদের সাথে সরাসরি হোয়াটসঅ্যাপে যোগাযোগ করুন:', 'Contact active, admin-approved agents directly on WhatsApp:')}
            </div>

            {loadingAgents ? (
              <div style={{ textAlign: 'center', padding: '30px 10px', color: '#fbbf24' }}>
                <i className="fa-solid fa-spinner fa-spin" style={{ fontSize: '20px', marginBottom: '8px' }}></i>
                <div style={{ fontSize: '12px' }}>{t('এজেন্ট তালিকা লোড হচ্ছে...', 'Loading agent list...')}</div>
              </div>
            ) : activeAgentsList.length === 0 ? (
              <div style={{ textAlign: 'center', padding: '30px 10px', color: '#64748b', fontSize: '13px' }}>
                {t('বর্তমানে কোনো সক্রিয় এজেন্ট উপলব্ধ নেই।', 'No active agents are available right now.')}
              </div>
            ) : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '10px', maxHeight: '420px', overflowY: 'auto' }}>
                {activeAgentsList.map((agent) => (
                  <div key={agent.id} style={{ background: '#0f172a', border: '1px solid #334155', borderRadius: '12px', padding: '12px 14px' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '8px' }}>
                      <div>
                        <div style={{ fontWeight: 800, fontSize: '14px', color: '#ffffff', display: 'flex', alignItems: 'center', gap: '6px' }}>
                          <span>{agent.name}</span>
                          <span style={{ fontSize: '10px', background: 'rgba(16,185,129,0.2)', color: '#10b981', padding: '1px 6px', borderRadius: '4px', border: '1px solid rgba(16,185,129,0.4)' }}>
                            <i className="fa-solid fa-circle-check" style={{ marginRight: '3px' }}></i>VERIFIED
                          </span>
                        </div>
                        <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '2px', display: 'flex', alignItems: 'center', gap: '8px' }}>
                          <span>{t('এজেন্ট আইডি:', 'Agent ID:')} <strong style={{ color: '#ffd700' }}>{agent.code || agent.id}</strong></span>
                          <button
                            type="button"
                            onClick={() => copyToClipboard(agent.code || String(agent.id), t('এজেন্ট আইডি কপি করা হয়েছে!', 'Agent ID copied!'))}
                            style={{ background: 'rgba(255,255,255,0.08)', border: '1px solid #475569', color: '#cbd5e1', fontSize: '10px', padding: '1px 6px', borderRadius: '4px', cursor: 'pointer' }}
                          >
                            {t('আইডি কপি', 'Copy ID')}
                          </button>
                        </div>
                      </div>
                    </div>

                    <div style={{ background: '#070b18', border: '1px solid #1e293b', borderRadius: '8px', padding: '8px 10px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginTop: '8px' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <i className="fa-brands fa-whatsapp text-emerald-400" style={{ fontSize: '20px' }}></i>
                        <div>
                          <div style={{ fontSize: '10px', color: '#64748b' }}>{t('হোয়াটসঅ্যাপ নম্বর', 'WhatsApp Number')}</div>
                          <div style={{ fontSize: '13px', fontWeight: 700, color: '#f8fafc' }}>{agent.whatsapp || agent.phone}</div>
                        </div>
                      </div>
                      <div style={{ display: 'flex', gap: '6px' }}>
                        <button
                          type="button"
                          onClick={() => copyToClipboard(agent.whatsapp || agent.phone, t('হোয়াটসঅ্যাপ নম্বর কপি করা হয়েছে!', 'WhatsApp number copied!'))}
                          style={{ background: 'rgba(255,255,255,0.1)', border: '1px solid #475569', color: '#fff', fontSize: '11px', padding: '4px 8px', borderRadius: '6px', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '4px' }}
                        >
                          <i className="fa-regular fa-copy"></i>
                          <span>{t('কপি', 'Copy')}</span>
                        </button>
                        <a
                          href={agent.whatsapp_url}
                          target="_blank"
                          rel="noopener noreferrer"
                          style={{ background: 'linear-gradient(135deg, #10b981 0%, #059669 100%)', color: '#fff', fontSize: '11px', fontWeight: 700, padding: '4px 10px', borderRadius: '6px', textDecoration: 'none', display: 'flex', alignItems: 'center', gap: '4px' }}
                        >
                          <i className="fa-brands fa-whatsapp"></i>
                          <span>{t('চ্যাট', 'Chat')}</span>
                        </a>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: TURNOVER REQUIREMENT & TARGETS                     */}
      {/* ======================================================== */}
      {activeModal === 'turnoverModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#ffd700', marginBottom: '12px', fontSize: '16px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-arrows-rotate text-amber-400"></i>
              <span>{t('টার্নওভার প্রয়োজনীয়তা ও লক্ষ্য', 'Turnover Requirement & Targets')}</span>
            </h3>

            {/* Turnover & Withdrawable Balance Summary Box */}
            <div style={{
              background: 'linear-gradient(145deg, #111827 0%, #0b1120 100%)',
              border: '1.5px solid rgba(255, 255, 255, 0.08)',
              borderRadius: '14px',
              padding: '14px',
              marginBottom: '14px',
            }}>
              {/* Withdrawable Balance Line */}
              <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', paddingBottom: '10px', borderBottom: '1px solid rgba(255, 255, 255, 0.08)' }}>
                <div>
                  <div style={{ fontSize: '11px', color: '#10b981', fontWeight: 800, textTransform: 'uppercase', letterSpacing: '0.5px', display: 'flex', alignItems: 'center', gap: '5px' }}>
                    <i className="fa-solid fa-circle-check"></i>
                    <span>{t('উত্তোলনযোগ্য ব্যালেন্স', 'Withdrawable Balance')}</span>
                  </div>
                  <div style={{ fontSize: '20px', fontWeight: 900, color: '#10b981', marginTop: '2px' }}>
                    ৳ {parseFloat(turnover.withdrawable_balance ?? wallet.withdrawable_balance ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} <span style={{ fontSize: '11px', color: '#94a3b8' }}>BDT</span>
                  </div>
                </div>
              </div>

              {/* Sub Balances: Total Balance & Non-Withdrawable Funds */}
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px', marginTop: '10px' }}>
                <div style={{ background: 'rgba(15, 23, 42, 0.6)', border: '1px solid rgba(255, 255, 255, 0.05)', borderRadius: '10px', padding: '9px 10px' }}>
                  <div style={{ fontSize: '10px', color: '#94a3b8', fontWeight: 600 }}>{t('মোট অ্যাকাউন্ট ব্যালেন্স', 'Total Account Balance')}</div>
                  <div style={{ fontSize: '14px', fontWeight: 800, color: '#e2e8f0', marginTop: '2px' }}>
                    ৳ {parseFloat(wallet.balance ?? user?.balance ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                  </div>
                </div>

                <div style={{ background: 'rgba(15, 23, 42, 0.6)', border: '1px solid rgba(255, 255, 255, 0.05)', borderRadius: '10px', padding: '9px 10px' }}>
                  <div style={{ fontSize: '10px', color: '#f59e0b', fontWeight: 600, display: 'flex', alignItems: 'center', gap: '4px' }}>
                    <i className="fa-solid fa-lock" style={{ fontSize: '9px' }}></i>
                    <span>{t('নন-উইথড্রয়েবল ফান্ড', 'Non-Withdrawable Funds')}</span>
                  </div>
                  <div style={{ fontSize: '14px', fontWeight: 800, color: '#f59e0b', marginTop: '2px' }}>
                    ৳ {parseFloat(turnover.non_withdrawable_balance ?? wallet.non_withdrawable_balance ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                  </div>
                </div>
              </div>

              {/* Special Exemption / Notice */}
              {turnover.skip_turnover ? (
                <div style={{ marginTop: '10px', background: 'rgba(16, 185, 129, 0.12)', border: '1px solid rgba(16, 185, 129, 0.3)', borderRadius: '8px', padding: '8px 10px', fontSize: '11px', color: '#34d399', display: 'flex', alignItems: 'center', gap: '6px' }}>
                  <i className="fa-solid fa-shield-halved" style={{ fontSize: '12px' }}></i>
                  <div>
                    {t(
                      <><strong>টার্নওভার নিয়ম বন্ধ (এডমিন অনুমতি):</strong> আপনার অ্যাকাউন্টে টার্নওভার নিয়ম শিথিল রয়েছে। আপনি সমস্ত ব্যালেন্স সরাসরি উত্তোলন করতে পারবেন।</>,
                      <><strong>Turnover rules OFF (admin permission):</strong> Turnover rules are relaxed on your account. You can withdraw your full balance directly.</>
                    )}
                  </div>
                </div>
              ) : (
                <div style={{ marginTop: '10px', background: 'rgba(15, 23, 42, 0.5)', border: '1px dashed rgba(255, 255, 255, 0.1)', borderRadius: '8px', padding: '8px 10px', fontSize: '11px', color: '#94a3b8', display: 'flex', alignItems: 'flex-start', gap: '6px' }}>
                  <i className="fa-solid fa-circle-info" style={{ color: '#fbbf24', fontSize: '12px', marginTop: '2px' }}></i>
                  <div style={{ lineHeight: '1.4' }}>
                    {t(
                      'শুধুমাত্র বেটিং থেকে অর্জিত উইনিং ব্যালেন্স উত্তোলনযোগ্য। ডিপোজিটকৃত বা বোনাস ফান্ড সরাসরি উইথড্র করা যাবে না; বেট খেলে অর্জিত উইনিং ব্যালেন্সে যুক্ত হয়ে উত্তোলনযোগ্য হবে।',
                      'Only winning balance earned from betting is withdrawable. Deposits and bonuses cannot be directly withdrawn; play bets to convert winnings to withdrawable balance.'
                    )}
                  </div>
                </div>
              )}
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: LOCAL RECORD (AGENT REQUESTS)                     */}
      {/* ======================================================== */}
      {activeModal === 'localRecordModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#ffd700', marginBottom: '12px', fontSize: '16px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-location-dot text-amber-400"></i>
              <span>{t('লোকাল ক্যাশিয়ার ও এজেন্ট রেকর্ড', 'Local Cashier & Agent Records')}</span>
            </h3>

            <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', maxHeight: '420px', overflowY: 'auto' }}>
              {localRecords && localRecords.length > 0 ? (
                localRecords.map((req) => (
                  <div key={req.id} style={{ background: '#0f172a', border: '1px solid #334155', borderRadius: '10px', padding: '10px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <div>
                      <div style={{ fontWeight: 'bold', fontSize: '12.5px', color: '#fff' }}>Req: {req.request_number || req.id}</div>
                      <div style={{ fontSize: '10.5px', color: '#888' }}>{formatDate(req.created_at)}</div>
                    </div>
                    <div style={{ textAlign: 'right' }}>
                      <div style={{ fontSize: '13px', fontWeight: 'bold', color: '#ffd700' }}>৳ {parseFloat(req.amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}</div>
                      <span style={{ fontSize: '10px', textTransform: 'uppercase', fontWeight: 'bold', padding: '1px 6px', borderRadius: '4px', background: 'rgba(255,215,0,0.2)', color: '#ffd700' }}>
                        {req.status}
                      </span>
                    </div>
                  </div>
                ))
              ) : (
                <div style={{ textAlign: 'center', padding: '24px 10px', color: '#666', fontSize: '12px' }}>
                  {t('কোনো লোকাল এজেন্ট রেকর্ড নেই।', 'No local agent records.')}
                </div>
              )}
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: BONUS RECORD & CASHBACK                           */}
      {/* ======================================================== */}
      {activeModal === 'bonusRecordModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#ffd700', marginBottom: '12px', fontSize: '16px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-gift text-amber-400"></i>
              <span>{t('বোনাস রেকর্ড ও ক্যাশব্যাক', 'Bonus Record & Cashback')}</span>
            </h3>

            <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', maxHeight: '420px', overflowY: 'auto' }}>
              {bonusRecords && bonusRecords.length > 0 ? (
                bonusRecords.map((bRec) => (
                  <div key={bRec.id} style={{ background: '#0f172a', border: '1px solid #334155', borderRadius: '10px', padding: '10px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <div>
                      <div style={{ fontWeight: 'bold', fontSize: '12.5px', color: '#00ffcc' }}>{sanitizeRecordDescription(bRec.description, 'Bonus Credited', (bRec.type || '').toLowerCase())}</div>
                      <div style={{ fontSize: '10.5px', color: '#888' }}>{formatDate(bRec.created_at)}</div>
                    </div>
                    <div style={{ fontSize: '13px', fontWeight: 'bold', color: '#10b981' }}>
                      +৳ {parseFloat(bRec.amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}
                    </div>
                  </div>
                ))
              ) : (
                <div style={{ textAlign: 'center', padding: '24px 10px', color: '#666', fontSize: '12px' }}>
                  {t('কোনো বোনাস রেকর্ড নেই।', 'No bonus records.')}
                </div>
              )}
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: TRANSACTION RECORD                                */}
      {/* ======================================================== */}
      {activeModal === 'transactionRecordModal' && (
        <div className="profile-modal-overlay active" onClick={handleCloseModal}>
          <div
            className="profile-modal-card"
            onClick={(e) => e.stopPropagation()}
            style={{
              maxWidth: '540px',
              border: '1px solid rgba(251, 191, 36, 0.3)',
              background: 'linear-gradient(145deg, #0f172a 0%, #1e293b 100%)',
              boxShadow: '0 20px 40px rgba(0,0,0,0.7), 0 0 30px rgba(245, 158, 11, 0.15)',
              borderRadius: '20px'
            }}
          >
            <button className="profile-modal-close" onClick={handleCloseModal}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>

            {/* Header Title */}
            <div style={{ marginBottom: '14px', borderBottom: '1px solid rgba(255,255,255,0.08)', paddingBottom: '10px' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <h3 style={{ color: '#fbbf24', fontSize: '17px', fontWeight: 900, display: 'flex', alignItems: 'center', gap: '10px', margin: 0 }}>
                  <div style={{ width: '34px', height: '34px', borderRadius: '10px', background: 'rgba(251,191,36,0.15)', border: '1px solid rgba(251,191,36,0.3)', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#fbbf24', fontSize: '15px' }}>
                    <i className="fa-solid fa-clock-rotate-left"></i>
                  </div>
                  <span>{t('লেনদেনের ইতিহাস', 'Transaction History Log')}</span>
                </h3>
                <button
                  type="button"
                  onClick={loadProfile}
                  title={t('রিলোড করুন', 'Reload')}
                  style={{
                    background: 'rgba(255,255,255,0.06)',
                    border: '1px solid rgba(255,255,255,0.12)',
                    borderRadius: '8px',
                    padding: '5px 11px',
                    color: '#fbbf24',
                    fontSize: '11px',
                    fontWeight: 700,
                    cursor: 'pointer',
                    display: 'flex',
                    alignItems: 'center',
                    gap: '5px',
                    marginRight: '48px',
                    transition: 'all 0.2s',
                  }}
                  onMouseEnter={(e) => { e.currentTarget.style.background = 'rgba(251,191,36,0.15)'; }}
                  onMouseLeave={(e) => { e.currentTarget.style.background = 'rgba(255,255,255,0.06)'; }}
                >
                  <i className="fa-solid fa-arrows-rotate"></i> {t('রিফ্রেশ', 'Refresh')}
                </button>
              </div>
              <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '4px' }}>
                {t('সকল ডিপোজিট, উইথড্র, বোনাস ও লেনদেনের সম্পূর্ণ রেকর্ড।', 'Complete record of all deposits, withdrawals, bonuses and transactions.')}
              </div>
            </div>

            {/* Filter Pill Tabs */}
            <div style={{ display: 'flex', gap: '6px', marginBottom: '14px', overflowX: 'auto', paddingBottom: '6px', scrollbarWidth: 'none', WebkitOverflowScrolling: 'touch' }}>
              <button
                type="button"
                onClick={() => setTxFilter('all')}
                style={{
                  padding: '7px 14px',
                  borderRadius: '10px',
                  border: '1px solid',
                  fontSize: '11px',
                  whiteSpace: 'nowrap',
                  cursor: 'pointer',
                  flexShrink: 0,
                  transition: 'all 0.2s',
                  ...(txFilter === 'all'
                    ? { background: 'linear-gradient(135deg, #f59e0b, #d97706)', color: '#0f172a', fontWeight: 800, borderColor: '#fbbf24', boxShadow: '0 4px 12px rgba(245,158,11,0.3)' }
                    : { background: '#0f172a', color: '#94a3b8', borderColor: '#334155' })
                }}
              >
                <i className="fa-solid fa-list-ul" style={{ marginRight: '4px' }}></i> All Logs
              </button>
              <button
                type="button"
                onClick={() => setTxFilter('deposit')}
                style={{
                  padding: '7px 14px',
                  borderRadius: '10px',
                  border: '1px solid',
                  fontSize: '11px',
                  whiteSpace: 'nowrap',
                  cursor: 'pointer',
                  flexShrink: 0,
                  transition: 'all 0.2s',
                  ...(txFilter === 'deposit'
                    ? { background: 'linear-gradient(135deg, #10b981, #059669)', color: '#ffffff', fontWeight: 800, borderColor: '#34d399', boxShadow: '0 4px 12px rgba(16,185,129,0.3)' }
                    : { background: '#0f172a', color: '#94a3b8', borderColor: '#334155' })
                }}
              >
                <i className="fa-solid fa-circle-down" style={{ marginRight: '4px' }}></i> Deposit & Top-Up
              </button>
              <button
                type="button"
                onClick={() => setTxFilter('withdraw')}
                style={{
                  padding: '7px 14px',
                  borderRadius: '10px',
                  border: '1px solid',
                  fontSize: '11px',
                  whiteSpace: 'nowrap',
                  cursor: 'pointer',
                  flexShrink: 0,
                  transition: 'all 0.2s',
                  ...(txFilter === 'withdraw'
                    ? { background: 'linear-gradient(135deg, #f43f5e, #e11d48)', color: '#ffffff', fontWeight: 800, borderColor: '#fb7185', boxShadow: '0 4px 12px rgba(244,63,94,0.3)' }
                    : { background: '#0f172a', color: '#94a3b8', borderColor: '#334155' })
                }}
              >
                <i className="fa-solid fa-circle-up" style={{ marginRight: '4px' }}></i> Withdraw & Cashout
              </button>
              <button
                type="button"
                onClick={() => setTxFilter('bonus')}
                style={{
                  padding: '7px 14px',
                  borderRadius: '10px',
                  border: '1px solid',
                  fontSize: '11px',
                  whiteSpace: 'nowrap',
                  cursor: 'pointer',
                  flexShrink: 0,
                  transition: 'all 0.2s',
                  ...(txFilter === 'bonus'
                    ? { background: 'linear-gradient(135deg, #8b5cf6, #7c3aed)', color: '#ffffff', fontWeight: 800, borderColor: '#a78bfa', boxShadow: '0 4px 12px rgba(139,92,246,0.3)' }
                    : { background: '#0f172a', color: '#94a3b8', borderColor: '#334155' })
                }}
              >
                <i className="fa-solid fa-gift" style={{ marginRight: '4px' }}></i> Bonus & Rewards
              </button>
            </div>

            {/* Transaction Items */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: '10px', maxHeight: '440px', overflowY: 'auto', paddingRight: '4px' }}>
              {filteredTransactions.length > 0 ? (
                filteredTransactions.map((tx, idx) => {
                  const typeStr = (tx.type || '').toLowerCase();
                  const isAdminWithdraw = typeStr === 'admin_withdrawal';
                  const isAgentWithdraw = typeStr === 'agent_withdrawal';
                  const isWithdraw = isAdminWithdraw || isAgentWithdraw || ['withdraw', 'withdrawal', 'cashout', 'debit', 'admin_debit'].includes(typeStr);
                  const isAgentDeposit = ['agent_deposit', 'agent_credit'].includes(typeStr);
                  const isDeposit = ['deposit', 'gateway_deposit'].includes(typeStr) || isAgentDeposit || ['topup', 'credit', 'admin_credit'].includes(typeStr);
                  const isBonus = ['bonus', 'referral', 'cashback', 'commission', 'reward', 'daily_checkin', 'claim', 'voucher', 'spin', 'gift'].includes(typeStr);
                  const isRefund = ['refund', 'refunded'].includes(typeStr);

                  const isCredit = isDeposit || isBonus || isRefund || typeStr === 'win';
                  const sign = isCredit ? '+' : '-';

                  let typeColor = '#f43f5e';
                  let badgeBg = 'rgba(244, 63, 94, 0.15)';
                  let badgeBorder = 'rgba(244, 63, 94, 0.3)';
                  let badgeIcon = 'fa-circle-up';
                  let typeBadgeBg = 'rgba(244, 63, 94, 0.2)';
                  let typeBadgeColor = '#fb7185';

                  if (isAdminWithdraw) {
                    typeColor = '#f43f5e';
                    badgeBg = 'rgba(244, 63, 94, 0.15)';
                    badgeBorder = 'rgba(244, 63, 94, 0.3)';
                    badgeIcon = 'fa-building-columns';
                    typeBadgeBg = 'rgba(245, 158, 11, 0.2)';
                    typeBadgeColor = '#fbbf24';
                  } else if (isAgentWithdraw) {
                    typeColor = '#e11d48';
                    badgeBg = 'rgba(225, 29, 72, 0.15)';
                    badgeBorder = 'rgba(225, 29, 72, 0.3)';
                    badgeIcon = 'fa-user-shield';
                    typeBadgeBg = 'rgba(168, 85, 247, 0.2)';
                    typeBadgeColor = '#c084fc';
                  } else if (isAgentDeposit) {
                    typeColor = '#38bdf8';
                    badgeBg = 'rgba(56, 189, 248, 0.15)';
                    badgeBorder = 'rgba(56, 189, 248, 0.3)';
                    badgeIcon = 'fa-hand-holding-dollar';
                    typeBadgeBg = 'rgba(56, 189, 248, 0.2)';
                    typeBadgeColor = '#38bdf8';
                  } else if (isDeposit) {
                    typeColor = '#10b981';
                    badgeBg = 'rgba(16, 185, 129, 0.15)';
                    badgeBorder = 'rgba(16, 185, 129, 0.3)';
                    badgeIcon = 'fa-circle-down';
                    typeBadgeBg = 'rgba(16, 185, 129, 0.2)';
                    typeBadgeColor = '#34d399';
                  } else if (isBonus) {
                    typeColor = '#ffd700';
                    badgeBg = 'rgba(255, 215, 0, 0.15)';
                    badgeBorder = 'rgba(255, 215, 0, 0.3)';
                    badgeIcon = 'fa-gift';
                    typeBadgeBg = 'rgba(255, 215, 0, 0.2)';
                    typeBadgeColor = '#ffd700';
                  } else if (isRefund) {
                    typeColor = '#06b6d4';
                    badgeBg = 'rgba(6, 182, 212, 0.15)';
                    badgeBorder = 'rgba(6, 182, 212, 0.3)';
                    badgeIcon = 'fa-rotate-left';
                    typeBadgeBg = 'rgba(6, 182, 212, 0.2)';
                    typeBadgeColor = '#22d3ee';
                  }

                  let statusRaw = (tx.status || 'completed').toLowerCase();
                  const descLower = (tx.description || '').toLowerCase();
                  if (statusRaw === 'completed' || statusRaw === 'approved' || statusRaw === 'success') {
                    if (isRefund || descLower.includes('refund')) {
                      statusRaw = 'refunded';
                    } else if (descLower.includes('reject') || descLower.includes('declined')) {
                      statusRaw = 'rejected';
                    } else if (descLower.includes('cancel')) {
                      statusRaw = 'cancelled';
                    }
                  }

                  let statusText = t('অনুমোদিত', 'Success');
                  let statusBadgeClass = { background: '#065f46', color: '#34d399', border: '1px solid #059669' };
                  let statusIcon = 'fa-circle-check';

                  if (['pending', 'processing', 'received'].includes(statusRaw)) {
                    statusText = statusRaw === 'received' ? t('প্রসেসিং', 'Processing') : t('অপেক্ষমাণ', 'Pending');
                    statusBadgeClass = { background: '#78350f', color: '#fbbf24', border: '1px solid #d97706' };
                    statusIcon = 'fa-clock';
                  } else if (['refunded', 'refund'].includes(statusRaw)) {
                    statusText = t('রিফান্ডকৃত', 'Refunded');
                    statusBadgeClass = { background: '#075985', color: '#38bdf8', border: '1px solid #0284c7' };
                    statusIcon = 'fa-rotate-left';
                  } else if (['cancelled', 'canceled', 'rejected', 'declined', 'failed'].includes(statusRaw)) {
                    const isExplicitRejected = ['rejected', 'declined'].includes(statusRaw);
                    statusText = isExplicitRejected ? t('প্রত্যাখ্যাত', 'Rejected') : t('বাতিলকৃত', 'Cancelled');
                    statusBadgeClass = { background: '#881337', color: '#fb7185', border: '1px solid #e11d48' };
                    statusIcon = 'fa-ban';
                  }

                  return (
                    <div
                      key={tx.id || `tx-${idx}`}
                      style={{
                        background: 'linear-gradient(135deg, #0b1329 0%, #0f172a 100%)',
                        border: '1px solid rgba(255,255,255,0.08)',
                        borderRadius: '14px',
                        padding: '12px 14px',
                        display: 'flex',
                        flexDirection: 'column',
                        gap: '9px',
                        boxShadow: '0 4px 14px rgba(0,0,0,0.25)',
                        transition: 'all 0.2s',
                      }}
                    >
                      {/* Top Row: Icon + Full Title & Date + Amount */}
                      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: '10px' }}>
                        <div style={{ display: 'flex', alignItems: 'flex-start', gap: '10px', minWidth: 0, flex: 1 }}>
                          <div style={{ width: '36px', height: '36px', borderRadius: '10px', background: badgeBg, border: `1px solid ${badgeBorder}`, display: 'flex', alignItems: 'center', justifyContent: 'center', color: typeColor, fontSize: '14px', flexShrink: 0, marginTop: '2px' }}>
                            <i className={`fa-solid ${badgeIcon}`}></i>
                          </div>
                          <div style={{ minWidth: 0, flex: 1 }}>
                            <div style={{ fontWeight: 800, fontSize: '13px', color: '#ffffff', wordBreak: 'break-word', lineHeight: 1.35 }}>
                              {sanitizeRecordDescription(tx.description, tx.type_label || typeStr.toUpperCase(), typeStr)}
                            </div>
                            <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '3px', display: 'flex', alignItems: 'center', gap: '5px' }}>
                              <i className="fa-regular fa-clock" style={{ fontSize: '10px', color: '#64748b' }}></i>
                              <span>{formatDate(tx.created_at)}</span>
                            </div>
                          </div>
                        </div>

                        {/* Amount & Balance */}
                        <div style={{ textAlign: 'right', flexShrink: 0, display: 'flex', flexDirection: 'column', alignItems: 'flex-end' }}>
                          <div style={{ fontSize: '15px', fontWeight: 900, color: typeColor, fontFamily: 'monospace', letterSpacing: '0.2px' }}>
                            {sign}৳ {parseFloat(tx.amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}
                          </div>
                          {tx.balance_after !== null && tx.balance_after !== undefined && parseFloat(tx.balance_after) > 0 && (
                            <div style={{ fontSize: '9.5px', color: '#64748b', marginTop: '2px', fontWeight: 600 }}>
                              {t('ব্যালেন্স:', 'Bal:')} ৳{parseFloat(tx.balance_after).toLocaleString(undefined, { minimumFractionDigits: 2 })}
                            </div>
                          )}
                        </div>
                      </div>

                      {/* Bottom Row: Metadata Badges (Left) & Status Badge (Right) */}
                      <div style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                        flexWrap: 'wrap',
                        gap: '6px',
                        paddingTop: '8px',
                        borderTop: '1px solid rgba(255,255,255,0.06)',
                      }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap', minWidth: 0 }}>
                          <span style={{ fontSize: '9px', fontWeight: 800, padding: '2px 7px', borderRadius: '5px', background: typeBadgeBg, color: typeBadgeColor, textTransform: 'uppercase' }}>
                            {tx.type_label || typeStr}
                          </span>
                          {tx.processed_by && (
                            <span style={{ fontSize: '9px', fontWeight: 600, color: '#cbd5e1', background: 'rgba(255,255,255,0.06)', padding: '2px 7px', borderRadius: '5px', border: '1px solid rgba(255,255,255,0.1)', display: 'inline-flex', alignItems: 'center', gap: '3px' }}>
                              <i className="fa-solid fa-user-shield text-amber-400"></i> {tx.processed_by}
                            </span>
                          )}
                          {tx.account_number && tx.account_number !== 'N/A' && (
                            <span style={{ fontSize: '9.5px', fontWeight: 700, color: '#38bdf8', background: 'rgba(56, 189, 248, 0.12)', padding: '2px 7px', borderRadius: '5px', border: '1px solid rgba(56, 189, 248, 0.25)', display: 'inline-flex', alignItems: 'center', gap: '3px', fontFamily: 'monospace' }}>
                              <i className="fa-solid fa-phone" style={{ fontSize: '8px' }}></i> {tx.account_number}
                            </span>
                          )}
                          {tx.reference_id && (
                            <span style={{ fontFamily: 'monospace', color: '#64748b', fontSize: '9.5px', background: 'rgba(0,0,0,0.3)', padding: '2px 6px', borderRadius: '4px' }}>
                              #{tx.reference_id}
                            </span>
                          )}
                        </div>

                        <span style={{ fontSize: '9.5px', fontWeight: 800, padding: '2px 8px', borderRadius: '6px', textTransform: 'uppercase', display: 'inline-flex', alignItems: 'center', gap: '4px', flexShrink: 0, ...statusBadgeClass }}>
                          <i className={`fa-solid ${statusIcon}`}></i>
                          <span>{statusText}</span>
                        </span>
                      </div>
                    </div>
                  );
                })
              ) : (
                <div style={{ textAlign: 'center', padding: '32px 12px', color: '#64748b', fontSize: '12px', background: 'rgba(15,23,42,0.5)', borderRadius: '14px', border: '1px dashed rgba(255,255,255,0.1)' }}>
                  <i className="fa-solid fa-folder-open" style={{ fontSize: '24px', color: '#475569', marginBottom: '8px', display: 'block' }}></i>
                  {t('কোনো লেনদেন রেকর্ড পাওয়া যায়নি।', 'No transaction records found.')}
                </div>
              )}
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: PROFILE DETAILS & EDIT                            */}
      {/* ======================================================== */}
      {activeModal === 'profileDetailsModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#ffd700', marginBottom: '12px', fontSize: '16px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-user-gear text-amber-400"></i>
              <span>{t('প্রোফাইল তথ্য ও এডিট', 'Profile Details & Edit')}</span>
            </h3>

            <form onSubmit={handleUpdateProfile}>
              <div style={{ marginBottom: '10px' }}>
                <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>{t('পূর্ণ নাম', 'Full Name')}</label>
                <input
                  type="text"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  required
                  style={{ width: '100%', padding: '10px', background: '#0f172a', border: '1px solid #334155', color: '#fff', borderRadius: '8px', fontSize: '12px' }}
                />
              </div>
              <div style={{ marginBottom: '10px' }}>
                <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>{t('ইউজারনেম', 'Username')}</label>
                <input
                  type="text"
                  value={u?.username || ''}
                  readOnly
                  style={{ width: '100%', padding: '10px', background: '#0a0f1d', border: '1px solid #222', color: '#aaa', borderRadius: '8px', fontSize: '12px' }}
                />
              </div>
              <div style={{ marginBottom: '10px' }}>
                <label style={{ fontSize: '11px', color: '#888', display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '4px' }}>
                  <span>{t('ফোন নম্বর', 'Phone Number')}</span>
                  {isPhoneVerified && (
                    <span style={{ fontSize: '10px', color: '#10b981', fontWeight: 700, display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
                      <i className="fa-solid fa-circle-check"></i> {t('ভেরিফাইড (পরিবর্তনযোগ্য নয়)', 'Verified (cannot be changed)')}
                    </span>
                  )}
                </label>
                {isPhoneVerified ? (
                  <div style={{ position: 'relative' }}>
                    <input
                      type="text"
                      value={phone}
                      readOnly
                      style={{
                        width: '100%',
                        padding: '10px 32px 10px 10px',
                        background: '#0a0f1d',
                        border: '1px solid rgba(16, 185, 129, 0.35)',
                        color: '#94a3b8',
                        borderRadius: '8px',
                        fontSize: '12px',
                        cursor: 'not-allowed',
                      }}
                    />
                    <i
                      className="fa-solid fa-lock"
                      style={{
                        position: 'absolute',
                        right: '10px',
                        top: '50%',
                        transform: 'translateY(-50%)',
                        color: '#10b981',
                        fontSize: '12px',
                      }}
                    ></i>
                    <small style={{ fontSize: '10px', color: '#64748b', marginTop: '4px', display: 'block' }}>
                      {t('ভেরিফাইড ফোন নম্বর পরিবর্তনযোগ্য নয়। প্রয়োজনে কাস্টমার সাপোর্টের সাথে যোগাযোগ করুন।', 'A verified phone number cannot be changed. Contact customer support if needed.')}
                    </small>
                  </div>
                ) : (
                  <input
                    type="text"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                    required
                    style={{ width: '100%', padding: '10px', background: '#0f172a', border: '1px solid #334155', color: '#fff', borderRadius: '8px', fontSize: '12px' }}
                  />
                )}
              </div>
              <div style={{ marginBottom: '10px' }}>
                <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>
                  {t('ইমেইল', 'Email')} <span style={{ fontSize: '10px', color: '#f59e0b' }}>({t('পরিবর্তনযোগ্য নয়', 'Unchangeable')})</span>
                </label>
                <input
                  type="email"
                  value={u?.email || 'N/A'}
                  readOnly
                  style={{ width: '100%', padding: '10px', background: '#0a0f1d', border: '1px solid #222', color: '#888', borderRadius: '8px', fontSize: '12px' }}
                />
              </div>
              <div style={{ marginBottom: '15px' }}>
                <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>{t('প্রোফাইল ছবি', 'Avatar Image')}</label>
                <input
                  type="file"
                  accept="image/*"
                  style={{ width: '100%', padding: '8px', background: '#0f172a', border: '1px solid #334155', color: '#aaa', borderRadius: '8px', fontSize: '11px' }}
                />
              </div>
              <button
                type="submit"
                disabled={submitting}
                style={{ width: '100%', padding: '11px', background: '#f59e0b', color: '#000', fontWeight: 'bold', border: 'none', borderRadius: '8px', cursor: 'pointer', fontSize: '13px' }}
              >
                {submitting ? 'UPDATING...' : 'UPDATE PROFILE'}
              </button>
            </form>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: CHANGE PASSWORD                                   */}
      {/* ======================================================== */}
      {activeModal === 'changePasswordModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#ffd700', marginBottom: '12px', fontSize: '16px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-lock text-amber-400"></i>
              <span>{t('অ্যাকাউন্টের পাসওয়ার্ড পরিবর্তন', 'Change Account Password')}</span>
            </h3>

            <form onSubmit={handleUpdatePassword}>
              <div style={{ marginBottom: '10px' }}>
                <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>{t('বর্তমান পাসওয়ার্ড', 'Current Password')}</label>
                <input
                  type="password"
                  value={currentPassword}
                  onChange={(e) => setCurrentPassword(e.target.value)}
                  required
                  placeholder="••••••••"
                  style={{ width: '100%', padding: '10px', background: '#0f172a', border: '1px solid #334155', color: '#fff', borderRadius: '8px', fontSize: '12px' }}
                />
              </div>
              <div style={{ marginBottom: '10px' }}>
                <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>{t('নতুন পাসওয়ার্ড', 'New Password')}</label>
                <input
                  type="password"
                  value={newPassword}
                  onChange={(e) => setNewPassword(e.target.value)}
                  required
                  placeholder="••••••••"
                  style={{ width: '100%', padding: '10px', background: '#0f172a', border: '1px solid #334155', color: '#fff', borderRadius: '8px', fontSize: '12px' }}
                />
              </div>
              <div style={{ marginBottom: '15px' }}>
                <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>{t('নতুন পাসওয়ার্ড নিশ্চিত করুন', 'Confirm New Password')}</label>
                <input
                  type="password"
                  value={confirmPassword}
                  onChange={(e) => setConfirmPassword(e.target.value)}
                  required
                  placeholder="••••••••"
                  style={{ width: '100%', padding: '10px', background: '#0f172a', border: '1px solid #334155', color: '#fff', borderRadius: '8px', fontSize: '12px' }}
                />
              </div>
              <button
                type="submit"
                disabled={submitting}
                style={{ width: '100%', padding: '11px', background: '#f59e0b', color: '#000', fontWeight: 'bold', border: 'none', borderRadius: '8px', cursor: 'pointer', fontSize: '13px' }}
              >
                {submitting ? 'CHANGING...' : 'CHANGE PASSWORD'}
              </button>
            </form>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: PHONE NUMBER VERIFICATION (SMS OTP)                */}
      {/* ======================================================== */}
      {activeModal === 'phoneVerificationModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()} style={{ maxWidth: '420px', width: '92%' }}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#10b981', marginBottom: '14px', fontSize: '17px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-mobile-screen-button"></i>
              <span>{t('ফোন নম্বর ভেরিফিকেশন', 'Phone Number Verification')}</span>
            </h3>

            {/* Current Status Box */}
            <div style={{ background: '#0f172a', border: '1px solid #334155', borderRadius: '12px', padding: '14px', marginBottom: '16px' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
                <span style={{ fontSize: '11px', color: '#94a3b8' }}>{t('নিবন্ধিত ফোন নম্বর', 'Registered Phone Number')}</span>
                <span style={{
                  fontSize: '11px',
                  fontWeight: 800,
                  padding: '2px 8px',
                  borderRadius: '999px',
                  background: securityStatus?.phone?.is_verified ? 'rgba(16, 185, 129, 0.15)' : 'rgba(245, 158, 11, 0.15)',
                  border: `1px solid ${securityStatus?.phone?.is_verified ? 'rgba(16, 185, 129, 0.35)' : 'rgba(245, 158, 11, 0.35)'}`,
                  color: securityStatus?.phone?.is_verified ? '#10b981' : '#f59e0b',
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: '4px'
                }}>
                  <i className={`fa-solid ${securityStatus?.phone?.is_verified ? 'fa-circle-check' : 'fa-clock'}`}></i>
                  <span>{securityStatus?.phone?.is_verified ? t('ভেরিফাইড', 'Verified') : t('আনভেরিফাইড', 'Unverified')}</span>
                </span>
              </div>
              <div style={{ fontSize: '16px', fontWeight: 800, color: '#fff', fontFamily: 'monospace' }}>
                {securityStatus?.phone?.number || user?.phone || 'N/A'}
              </div>
              {securityStatus?.phone?.is_verified && securityStatus?.phone?.verified_at && (
                <div style={{ fontSize: '10.5px', color: '#64748b', marginTop: '4px' }}>
                  {t('ভেরিফাই সম্পন্ন হয়েছে:', 'Verified on:')} {formatDate(securityStatus.phone.verified_at)}
                </div>
              )}
            </div>

            {securityStatus?.phone?.is_verified ? (
              <div style={{ textAlign: 'center', padding: '10px 0' }}>
                <div style={{ width: '48px', height: '48px', margin: '0 auto 10px', background: 'rgba(16, 185, 129, 0.15)', borderRadius: '50%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#10b981', fontSize: '22px' }}>
                  <i className="fa-solid fa-check-double"></i>
                </div>
                <h4 style={{ color: '#fff', fontSize: '15px', fontWeight: 800, margin: '0 0 4px' }}>
                  {t('আপনার ফোন নম্বর সম্পূর্ণ ভেরিফাইড!', 'Phone Number Verified')}
                </h4>
                <p style={{ color: '#94a3b8', fontSize: '12px', margin: '0 0 16px' }}>
                  {t('উইথড্র আবেদন ও অ্যাকাউন্টের সম্পূর্ণ নিরাপত্তার জন্য আপনার নম্বরটি প্রস্তুত রয়েছে।', 'Your phone number is fully verified. Subsequent withdrawals will not require extra verification.')}
                </p>
                <button
                  type="button"
                  onClick={() => setActiveModal(null)}
                  style={{ width: '100%', padding: '11px', background: '#334155', color: '#fff', fontWeight: 'bold', border: 'none', borderRadius: '10px', cursor: 'pointer', fontSize: '13px' }}
                >
                  {t('ঠিক আছে', 'Done')}
                </button>
              </div>
            ) : (
              <div>
                <p style={{ fontSize: '12px', color: '#94a3b8', margin: '0 0 14px' }}>
                  {t('উইথড্র সম্পন্ন করতে আপনার ফোন নম্বর ভেরিফাই করা আবশ্যক। নিচের বাটনে ক্লিক করে SMS কোড গ্রহণ করুন:', 'Phone verification is required before withdrawing. Request an OTP code below:')}
                </p>

                <div style={{ marginBottom: '14px' }}>
                  <button
                    type="button"
                    onClick={handleSendPhoneOtp}
                    disabled={sendingPhoneOtp || phoneCooldown > 0}
                    style={{
                      width: '100%',
                      padding: '12px',
                      background: phoneCooldown > 0 ? '#334155' : 'linear-gradient(135deg, #0ea5e9, #0284c7)',
                      color: phoneCooldown > 0 ? '#94a3b8' : '#fff',
                      border: 'none',
                      borderRadius: '10px',
                      fontWeight: 800,
                      fontSize: '13px',
                      cursor: sendingPhoneOtp || phoneCooldown > 0 ? 'not-allowed' : 'pointer'
                    }}
                  >
                    {sendingPhoneOtp
                      ? t('SMS পাঠানো হচ্ছে...', 'Sending SMS...')
                      : phoneCooldown > 0
                      ? `${t('পুনরায় কোড পাঠান', 'Resend OTP in')} (${phoneCooldown}s)`
                      : t('SMS ভেরিফিকেশন কোড পাঠান', 'Send SMS Verification Code')}
                  </button>
                </div>

                <form onSubmit={handleVerifyPhoneOtp}>
                  <div style={{ marginBottom: '14px' }}>
                    <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>
                      {t('৬ ডিজিটের OTP কোড লিখুন', 'Enter 6-digit OTP code')}
                    </label>
                    <input
                      type="text"
                      value={phoneOtp}
                      onChange={(e) => setPhoneOtp(e.target.value.replace(/\D/g, ''))}
                      placeholder="123456"
                      maxLength={6}
                      required
                      style={{
                        width: '100%',
                        padding: '12px',
                        background: '#0f172a',
                        border: '1px solid #10b981',
                        borderRadius: '10px',
                        color: '#fff',
                        textAlign: 'center',
                        fontSize: '20px',
                        letterSpacing: '0.25em',
                        fontFamily: 'monospace',
                        fontWeight: 800,
                        outline: 'none'
                      }}
                    />
                  </div>

                  <button
                    type="submit"
                    disabled={verifyingPhoneOtp || phoneOtp.length < 6}
                    style={{
                      width: '100%',
                      padding: '12px',
                      background: 'linear-gradient(135deg, #10b981, #059669)',
                      color: '#fff',
                      border: 'none',
                      borderRadius: '10px',
                      fontWeight: 800,
                      fontSize: '14px',
                      cursor: verifyingPhoneOtp || phoneOtp.length < 6 ? 'not-allowed' : 'pointer'
                    }}
                  >
                    {verifyingPhoneOtp ? t('যাচাই করা হচ্ছে...', 'Verifying...') : t('নম্বর ভেরিফাই করুন', 'Verify Phone Number')}
                  </button>
                </form>
              </div>
            )}
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: GOOGLE AUTHENTICATOR 2FA                           */}
      {/* ======================================================== */}
      {activeModal === 'twoFactorModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()} style={{ maxWidth: '440px', width: '92%' }}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#38bdf8', marginBottom: '14px', fontSize: '17px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-shield-halved"></i>
              <span>{t('Google Authenticator 2FA', 'Two-Factor Authentication (2FA)')}</span>
            </h3>

            {/* Current Status Box */}
            <div style={{ background: '#0f172a', border: '1px solid #334155', borderRadius: '12px', padding: '14px', marginBottom: '16px' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '12px', color: '#94a3b8' }}>{t('2FA নিরাপত্তা স্ট্যাটাস', '2FA Security Status')}</span>
                <span style={{
                  fontSize: '11px',
                  fontWeight: 800,
                  padding: '2px 8px',
                  borderRadius: '999px',
                  background: securityStatus?.two_factor?.is_enabled ? 'rgba(16, 185, 129, 0.15)' : 'rgba(100, 116, 139, 0.15)',
                  border: `1px solid ${securityStatus?.two_factor?.is_enabled ? 'rgba(16, 185, 129, 0.35)' : 'rgba(100, 116, 139, 0.35)'}`,
                  color: securityStatus?.two_factor?.is_enabled ? '#10b981' : '#94a3b8',
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: '4px'
                }}>
                  <i className={`fa-solid ${securityStatus?.two_factor?.is_enabled ? 'fa-lock' : 'fa-lock-open'}`}></i>
                  <span>{securityStatus?.two_factor?.is_enabled ? t('সক্রিয়', 'Enabled') : t('নিষ্ক্রিয়', 'Disabled')}</span>
                </span>
              </div>
              {securityStatus?.two_factor?.is_enabled && (
                <div style={{ fontSize: '11px', color: '#64748b', marginTop: '6px' }}>
                  {t('অবশিষ্ট রিকভারি কোড:', 'Remaining Recovery Codes:')} <strong style={{ color: '#fff' }}>{securityStatus.two_factor.remaining_recovery_codes}</strong>
                </div>
              )}
            </div>

            {/* ---------------------------------------------------- */}
            {/* VIEW A: 2FA IS CURRENTLY DISABLED - SETUP FLOW       */}
            {/* ---------------------------------------------------- */}
            {!securityStatus?.two_factor?.is_enabled && (
              <div>
                {!twoFactorSetupData ? (
                  <div>
                    <p style={{ fontSize: '12px', color: '#94a3b8', lineHeight: '1.6', marginBottom: '16px' }}>
                      {t('আপনার অ্যাকাউন্টের নিরাপত্তা বহুগুণ বৃদ্ধি করতে Google Authenticator চালু করুন। এটি চালু থাকলে লগইনের সময় পাসওয়ার্ডের পাশাপাশি ৬ ডিজিটের কোড প্রয়োজন হবে।', 'Enhance your account security with Google Authenticator. Once enabled, logging in will require an authenticator code.')}
                    </p>
                    <button
                      type="button"
                      onClick={handleInit2FaSetup}
                      disabled={submitting}
                      style={{
                        width: '100%',
                        padding: '13px',
                        background: 'linear-gradient(135deg, #0ea5e9, #0284c7)',
                        color: '#fff',
                        border: 'none',
                        borderRadius: '10px',
                        fontWeight: 800,
                        fontSize: '14px',
                        cursor: submitting ? 'not-allowed' : 'pointer'
                      }}
                    >
                      {submitting ? t('লোড হচ্ছে...', 'Loading...') : t('Google 2FA চালু করুন', 'Enable Google 2FA')}
                    </button>
                  </div>
                ) : (
                  <div>
                    <p style={{ fontSize: '11.5px', color: '#94a3b8', marginBottom: '10px' }}>
                      {t(
                        <>১. আপনার মোবাইলে <strong>Google Authenticator</strong> অ্যাপ দিয়ে নিচের QR কোডটি স্ক্যান করুন:</>,
                        <>1. Scan the QR code below with the <strong>Google Authenticator</strong> app on your phone:</>
                      )}
                    </p>

                    {/* QR Code */}
                    <div style={{ textAlign: 'center', margin: '10px 0', background: '#fff', padding: '12px', borderRadius: '12px', display: 'inline-block', width: '100%' }}>
                      {qrCodeDataUrl ? (
                        <img
                          src={qrCodeDataUrl}
                          alt="2FA QR Code"
                          style={{ width: '160px', height: '160px', margin: '0 auto', display: 'block' }}
                        />
                      ) : (twoFactorSetupData.qr_code_svg || twoFactorSetupData.qr_svg) ? (
                        <div
                          dangerouslySetInnerHTML={{ __html: twoFactorSetupData.qr_code_svg || twoFactorSetupData.qr_svg }}
                          style={{ width: '160px', height: '160px', margin: '0 auto', display: 'flex', alignItems: 'center', justifyContent: 'center' }}
                        />
                      ) : (
                        <img
                          src={twoFactorSetupData.qr_code_url || twoFactorSetupData.qr_url}
                          alt="2FA QR Code"
                          style={{ width: '160px', height: '160px', margin: '0 auto', display: 'block' }}
                        />
                      )}
                    </div>

                    {/* Manual Secret Key */}
                    <div style={{ marginBottom: '12px' }}>
                      <label style={{ fontSize: '10.5px', color: '#94a3b8', display: 'block', marginBottom: '3px' }}>
                        {t('QR কোড স্ক্যান না হলে ম্যানুয়ালি কী যুক্ত করুন:', 'If the QR code does not scan, add the key manually:')}
                      </label>
                      <div style={{ display: 'flex', gap: '6px' }}>
                        <input
                          type="text"
                          readOnly
                          value={twoFactorSetupData.secret}
                          style={{
                            flex: 1,
                            padding: '8px 10px',
                            background: '#0f172a',
                            border: '1px solid #334155',
                            borderRadius: '8px',
                            color: '#fbbf24',
                            fontFamily: 'monospace',
                            fontSize: '12px',
                            fontWeight: 'bold'
                          }}
                        />
                        <button
                          type="button"
                          onClick={() => {
                            navigator.clipboard.writeText(twoFactorSetupData.secret);
                            setCopiedSecret(true);
                            setTimeout(() => setCopiedSecret(false), 2000);
                          }}
                          style={{ padding: '8px 12px', background: '#334155', color: '#fff', border: 'none', borderRadius: '8px', fontSize: '11px', cursor: 'pointer', fontWeight: 'bold' }}
                        >
                          {copiedSecret ? t('কপি হয়েছে', 'Copied') : t('কপি', 'Copy')}
                        </button>
                      </div>
                    </div>

                    {/* Recovery Codes List */}
                    {Array.isArray(twoFactorSetupData.recovery_codes) && twoFactorSetupData.recovery_codes.length > 0 && (
                      <div style={{ background: '#0f172a', border: '1px dashed #f59e0b', borderRadius: '10px', padding: '10px', marginBottom: '14px' }}>
                        <div style={{ fontSize: '11px', color: '#fbbf24', fontWeight: 'bold', marginBottom: '6px' }}>
                          <i className="fa-solid fa-triangle-exclamation mr-1"></i>
                          {t('ব্যাকআপ রিকভারি কোড (সুরক্ষিত রাখুন):', 'Backup Recovery Codes (Keep Private):')}
                        </div>
                        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: '4px', fontFamily: 'monospace', fontSize: '11px', color: '#fff' }}>
                          {twoFactorSetupData.recovery_codes.map((rc, idx) => (
                            <span key={idx} style={{ background: '#1e293b', padding: '2px 6px', borderRadius: '4px', textAlign: 'center' }}>
                              {rc}
                            </span>
                          ))}
                        </div>
                      </div>
                    )}

                    {/* Confirm Step */}
                    <form onSubmit={handleConfirm2FaSetup}>
                      <div style={{ marginBottom: '12px' }}>
                        <label style={{ fontSize: '11px', color: '#94a3b8', display: 'block', marginBottom: '4px' }}>
                          {t('২. অ্যাপে প্রদর্শিত ৬ ডিজিটের কোডটি লিখুন:', '2. Enter the 6-digit code shown in the app:')}
                        </label>
                        <input
                          type="text"
                          value={setupTotpCode}
                          onChange={(e) => setSetupTotpCode(e.target.value.replace(/\s+/g, ''))}
                          placeholder="123456"
                          maxLength={6}
                          required
                          style={{
                            width: '100%',
                            padding: '12px',
                            background: '#0f172a',
                            border: '1px solid #38bdf8',
                            borderRadius: '10px',
                            color: '#fff',
                            textAlign: 'center',
                            fontSize: '20px',
                            letterSpacing: '0.25em',
                            fontFamily: 'monospace',
                            fontWeight: 800,
                            outline: 'none'
                          }}
                        />
                      </div>

                      <div style={{ display: 'flex', gap: '8px' }}>
                        <button
                          type="button"
                          onClick={() => setTwoFactorSetupData(null)}
                          style={{ flex: 1, padding: '11px', background: '#334155', color: '#fff', border: 'none', borderRadius: '10px', fontSize: '12px', cursor: 'pointer' }}
                        >
                          {t('বাতিল', 'Cancel')}
                        </button>
                        <button
                          type="submit"
                          disabled={confirming2Fa || setupTotpCode.length < 6}
                          style={{
                            flex: 2,
                            padding: '11px',
                            background: 'linear-gradient(135deg, #10b981, #059669)',
                            color: '#fff',
                            border: 'none',
                            borderRadius: '10px',
                            fontWeight: 800,
                            fontSize: '13px',
                            cursor: confirming2Fa || setupTotpCode.length < 6 ? 'not-allowed' : 'pointer'
                          }}
                        >
                          {confirming2Fa ? t('যাচাই হচ্ছে...', 'Verifying...') : t('নিশ্চিত করুন ও চালু করুন', 'Confirm & Enable')}
                        </button>
                      </div>
                    </form>
                  </div>
                )}
              </div>
            )}

            {/* ---------------------------------------------------- */}
            {/* VIEW B: 2FA IS CURRENTLY ENABLED - DISABLE FLOW      */}
            {/* ---------------------------------------------------- */}
            {securityStatus?.two_factor?.is_enabled && (
              <div>
                <p style={{ fontSize: '12px', color: '#94a3b8', lineHeight: '1.6', marginBottom: '14px' }}>
                  {t('Google Authenticator বর্তমানে সক্রিয় রয়েছে। এটি নিষ্ক্রিয় করতে আপনার পাসওয়ার্ড ও বর্তমান কোড প্রদান করুন:', 'Google Authenticator is currently enabled. To disable, enter your password and current 6-digit code:')}
                </p>

                <form onSubmit={handleDisable2Fa}>
                  <div style={{ marginBottom: '10px' }}>
                    <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>
                      {t('আপনার পাসওয়ার্ড', 'Your Password')}
                    </label>
                    <input
                      type="password"
                      value={disablePassword}
                      onChange={(e) => setDisablePassword(e.target.value)}
                      placeholder="••••••••"
                      required
                      style={{ width: '100%', padding: '10px', background: '#0f172a', border: '1px solid #334155', color: '#fff', borderRadius: '8px', fontSize: '12px' }}
                    />
                  </div>

                  <div style={{ marginBottom: '14px' }}>
                    <label style={{ fontSize: '11px', color: '#888', display: 'block', marginBottom: '4px' }}>
                      {t('বর্তমান Authenticator কোড বা রিকভারি কোড', 'Current Authenticator / Recovery Code')}
                    </label>
                    <input
                      type="text"
                      value={disableTotpCode}
                      onChange={(e) => setDisableTotpCode(e.target.value.replace(/\s+/g, ''))}
                      placeholder="123456"
                      required
                      style={{
                        width: '100%',
                        padding: '10px',
                        background: '#0f172a',
                        border: '1px solid #ef4444',
                        color: '#fff',
                        borderRadius: '8px',
                        fontSize: '16px',
                        textAlign: 'center',
                        fontFamily: 'monospace',
                        fontWeight: 'bold',
                        outline: 'none'
                      }}
                    />
                  </div>

                  <button
                    type="submit"
                    disabled={disabling2Fa}
                    style={{
                      width: '100%',
                      padding: '12px',
                      background: 'rgba(239, 68, 68, 0.2)',
                      border: '1px solid #ef4444',
                      color: '#f87171',
                      borderRadius: '10px',
                      fontWeight: 800,
                      fontSize: '13px',
                      cursor: disabling2Fa ? 'not-allowed' : 'pointer'
                    }}
                  >
                    {disabling2Fa ? t('নিষ্ক্রিয় করা হচ্ছে...', 'Disabling...') : t('2FA নিষ্ক্রিয় করুন (Disable 2FA)', 'Disable 2FA')}
                  </button>
                </form>
              </div>
            )}
          </div>
        </div>
      )}



      {/* ======================================================== */}
      {/* MODAL: CLAIM VOUCHER                                     */}
      {/* ======================================================== */}
      {activeModal === 'claimVoucherModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#ffd700', marginBottom: '12px', fontSize: '16px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-ticket text-amber-400"></i>
              <span>{t('প্রোমো ভাউচার রিডিম', 'Claim Promo Voucher')}</span>
            </h3>
            <p style={{ fontSize: '12px', color: '#94a3b8', marginBottom: '15px' }}>
              {t('আপনার ভাউচার কোডটি নিচের ঘরে লিখে রিডিম করুন:', 'Enter your voucher code below to redeem it:')}
            </p>

            <form onSubmit={handleClaimVoucher} style={{ marginBottom: '16px' }}>
              <div style={{ display: 'flex', gap: '8px', marginBottom: '8px' }}>
                <input
                  type="text"
                  value={voucherCode}
                  onChange={(e) => setVoucherCode(e.target.value)}
                  placeholder={t('যেমন: LAK50, WIN100', 'e.g. LAK50, WIN100')}
                  required
                  style={{ flex: 1, padding: '11px', background: '#0f172a', border: '1.5px solid #ffcc00', color: '#ffd700', fontWeight: 'bold', fontSize: '14px', borderRadius: '10px', textTransform: 'uppercase', outline: 'none' }}
                />
                <button
                  type="submit"
                  disabled={submitting}
                  style={{ padding: '11px 18px', background: 'linear-gradient(135deg, #ff8008, #ffc837)', color: '#000', fontWeight: 'bold', border: 'none', borderRadius: '10px', cursor: 'pointer', fontSize: '13px', display: 'flex', alignItems: 'center', gap: '6px' }}
                >
                  <i className="fa-solid fa-bolt"></i>
                  <span>{t('রিডিম', 'REDEEM')}</span>
                </button>
              </div>
            </form>

            {/* Assigned Free Spin Coupons List */}
            <div style={{ borderTop: '1px solid #334155', paddingTop: '14px', marginTop: '10px' }}>
              <h4 style={{ fontSize: '13px', fontWeight: 'bold', color: '#ffd700', marginBottom: '8px', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                <span>🎟️ {t('আমার ফ্রি স্পিন কুপন', 'My Free Spin Coupons')}</span>
                {loadingCoupons && <span style={{ fontSize: '10px', color: '#888' }}>{t('লোড হচ্ছে...', 'Loading...')}</span>}
              </h4>

              {playerCoupons.active && playerCoupons.active.length > 0 ? (
                <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', marginBottom: '14px' }}>
                  {playerCoupons.active.map((c) => (
                    <div key={c.id} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', background: '#0f172a', border: '1px solid #7c3aed', borderRadius: '10px', padding: '10px' }}>
                      <div>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                          <span style={{ fontFamily: 'monospace', fontWeight: 'bold', color: '#f59e0b', fontSize: '13px' }}>{c.code}</span>
                          <span style={{ fontSize: '10px', background: 'rgba(124,58,237,0.2)', color: '#c084fc', padding: '2px 6px', borderRadius: '4px', fontWeight: 'bold' }}>{c.formatted_amount}</span>
                        </div>
                        <div style={{ fontSize: '10px', color: '#94a3b8', marginTop: '2px' }}>{c.title} • {t('মেয়াদ:', 'Expires:')} {c.expires_at || t('৭ দিন', '7 days')}</div>
                      </div>
                      <button
                        type="button"
                        disabled={submitting}
                        onClick={async () => {
                          setVoucherCode(c.code);
                          try {
                            setSubmitting(true);
                            const res = await api.claimVoucher(c.code);
                            if (res && res.success) {
                              showToast('success', res.message || t('ভাউচার রিডিম সম্পন্ন!', 'Voucher redeemed!'), t('সফল!', 'Success!'));
                              setVoucherCode('');
                              refreshBalance();
                              loadProfile();
                              loadPlayerCoupons();
                            } else {
                              showToast('error', res?.message || t('ভাউচার রিডিম ব্যর্থ হয়েছে', 'Voucher redemption failed'), t('ব্যর্থ', 'Failed'));
                            }
                          } catch (err) {
                            showToast('error', err.message || t('ত্রুটি', 'Error'), t('ব্যর্থ', 'Failed'));
                          } finally {
                            setSubmitting(false);
                          }
                        }}
                        style={{ padding: '7px 12px', background: '#10b981', color: '#000', fontWeight: 'bold', fontSize: '11px', borderRadius: '8px', border: 'none', cursor: 'pointer' }}
                      >
                        {t('রিডিম করুন', 'Redeem')}
                      </button>
                    </div>
                  ))}
                </div>
              ) : (
                <div style={{ fontSize: '11.5px', color: '#64748b', textAlign: 'center', padding: '10px 0', background: '#0f172a', borderRadius: '8px', marginBottom: '10px' }}>
                  {t('বর্তমানে কোনো অব্যবহৃত কুপন নেই। দৈনিক ফ্রি স্পিন খেলে কুপন জিতুন!', 'No unused coupons right now. Play the daily free spin to win coupons!')}
                </div>
              )}

              {/* Redeemed coupons history */}
              {playerCoupons.redeemed && playerCoupons.redeemed.length > 0 && (
                <div style={{ marginTop: '8px' }}>
                  <div style={{ fontSize: '11px', color: '#64748b', fontWeight: 'bold', marginBottom: '6px' }}>{t('পূর্বে ব্যবহৃত কুপন:', 'Redeemed History:')}</div>
                  <div style={{ maxHeight: '100px', overflowY: 'auto', display: 'flex', flexDirection: 'column', gap: '4px' }}>
                    {playerCoupons.redeemed.slice(0, 5).map((rc) => (
                      <div key={rc.id} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '6px 8px', background: '#080d1a', borderRadius: '6px', fontSize: '10.5px' }}>
                        <span style={{ fontFamily: 'monospace', color: '#94a3b8' }}>{rc.code} ({rc.formatted_amount})</span>
                        <span style={{ color: '#10b981', fontWeight: 'bold' }}>✓ Redeemed</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL: REWARDS & DAILY CHECK-IN                          */}
      {/* ======================================================== */}
      {activeModal === 'rewardsModal' && (
        <div className="profile-modal-overlay active" onClick={() => setActiveModal(null)}>
          <div className="profile-modal-card" onClick={(e) => e.stopPropagation()}>
            <button className="profile-modal-close" onClick={() => setActiveModal(null)}><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            <h3 style={{ color: '#ffd700', marginBottom: '12px', fontSize: '16px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px' }}>
              <i className="fa-solid fa-trophy text-amber-400"></i>
              <span>{t('ডেইলি চেক-ইন ও লয়্যালটি রিওয়ার্ড', 'Daily Check-in & Loyalty Rewards')}</span>
            </h3>

            <div style={{ background: 'linear-gradient(135deg, #1e1b4b, #311042)', border: '1.5px solid #8e2de2', borderRadius: '14px', padding: '16px', textAlign: 'center', marginBottom: '15px' }}>
              <div style={{ width: '48px', height: '48px', borderRadius: '12px', background: 'rgba(251,191,36,0.15)', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', color: '#fbbf24', fontSize: '24px', marginBottom: '8px' }}>
                <i className="fa-solid fa-gift"></i>
              </div>
              <div style={{ fontWeight: 'bold', fontSize: '15px', color: '#ffd700' }}>{t('আজকের ডেইলি চেক-ইন বোনাস', "Today's Daily Check-in Bonus")}</div>
              <div style={{ fontSize: '12px', color: '#00ffcc', margin: '4px 0 12px' }}>{t('প্রতিদিন লগইন করে জিতে নিন ফ্রি ৳২৫ এবং ৫০ রিওয়ার্ড পয়েন্ট', 'Log in daily to win a free ৳25 and 50 reward points')}</div>

              <button
                type="button"
                onClick={handleClaimDailyReward}
                style={{ padding: '10px 24px', background: 'linear-gradient(135deg, #10b981, #059669)', color: '#fff', fontWeight: 'bold', border: 'none', borderRadius: '10px', cursor: 'pointer', fontSize: '13px', boxShadow: '0 4px 12px rgba(16,185,129,0.4)', display: 'inline-flex', alignItems: 'center', gap: '8px' }}
              >
                <i className="fa-solid fa-check"></i>
                <span>{t('আজকের রিওয়ার্ড নিন (৳২৫)', "CLAIM TODAY'S REWARD (৳25)")}</span>
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
