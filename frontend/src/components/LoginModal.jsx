import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';

export default function LoginModal() {
  const { isLoginModalOpen, closeLoginModal, login, verify2FaLogin, showToast } = useAuth();
  const { t } = useLang();
  const navigate = useNavigate();

  // Modes: 'login' | '2fa' | 'forgot_phone' | 'forgot_otp' | 'forgot_reset'
  const [mode, setMode] = useState('login');

  // Login form state
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);

  // 2FA state
  const [challengeToken, setChallengeToken] = useState('');
  const [totpCode, setTotpCode] = useState('');

  // Password reset state
  const [resetPhone, setResetPhone] = useState('');
  const [resetOtp, setResetOtp] = useState('');
  const [resetToken, setResetToken] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showNewPassword, setShowNewPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [cooldown, setCooldown] = useState(0);

  // Reset modal state when closed
  useEffect(() => {
    if (!isLoginModalOpen) {
      setMode('login');
      setUsername('');
      setPassword('');
      setShowPassword(false);
      setChallengeToken('');
      setTotpCode('');
      setResetPhone('');
      setResetOtp('');
      setResetToken('');
      setNewPassword('');
      setConfirmPassword('');
      setShowNewPassword(false);
      setShowConfirmPassword(false);
      setCooldown(0);
    }
  }, [isLoginModalOpen]);

  // Cooldown timer
  useEffect(() => {
    if (cooldown <= 0) return;
    const timer = setInterval(() => {
      setCooldown((prev) => (prev > 0 ? prev - 1 : 0));
    }, 1000);
    return () => clearInterval(timer);
  }, [cooldown]);

  if (!isLoginModalOpen) return null;

  // 1. Regular Login submit
  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!username.trim() || !password.trim()) return;

    setLoading(true);
    const result = await login(username, password);
    setLoading(false);

    if (result && result.requires_2fa) {
      setChallengeToken(result.challenge_token);
      setMode('2fa');
      setTotpCode('');
    } else if (result && result.success) {
      setUsername('');
      setPassword('');
    }
  };

  // 2. 2FA verification submit
  const handle2FaSubmit = async (e) => {
    e.preventDefault();
    if (!totpCode.trim()) return;

    setLoading(true);
    const result = await verify2FaLogin(challengeToken, totpCode.trim());
    setLoading(false);

    if (result && result.success) {
      setMode('login');
      setChallengeToken('');
      setTotpCode('');
    }
  };

  // 3. Forgot Password - Send OTP
  const handleSendResetOtp = async (e) => {
    e.preventDefault();
    if (!resetPhone.trim() || cooldown > 0) return;

    setLoading(true);
    try {
      const res = await api.sendPasswordResetOtp(resetPhone.trim());
      if (res.success) {
        showToast('success', res.message || t('রিসেট কোড পাঠানো হয়েছে', 'Password reset code sent!'));
        setCooldown(res.cooldown_seconds || 60);
        setMode('forgot_otp');
      } else {
        showToast('error', res.message || t('কোড পাঠানো যায়নি', 'Failed to send OTP'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('কোড পাঠানো যায়নি', 'Failed to send OTP'));
    } finally {
      setLoading(false);
    }
  };

  // 4. Forgot Password - Verify OTP
  const handleVerifyResetOtp = async (e) => {
    e.preventDefault();
    if (!resetOtp.trim()) return;

    setLoading(true);
    try {
      const res = await api.verifyPasswordResetOtp(resetPhone.trim(), resetOtp.trim());
      if (res.success && res.reset_token) {
        showToast('success', res.message || t('কোড সঠিক হয়েছে!', 'OTP verified!'));
        setResetToken(res.reset_token);
        setMode('forgot_reset');
      } else {
        showToast('error', res.message || t('ভুল কোড প্রদান করা হয়েছে', 'Invalid OTP code'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('যাচাই ব্যর্থ হয়েছে', 'Verification failed'));
    } finally {
      setLoading(false);
    }
  };

  // 5. Forgot Password - Complete Reset
  const handleCompleteReset = async (e) => {
    e.preventDefault();
    if (!newPassword || newPassword !== confirmPassword) {
      showToast('error', t('পাসওয়ার্ড দুটি মিলছে না', 'Passwords do not match'));
      return;
    }

    setLoading(true);
    try {
      const res = await api.completePasswordReset({
        phone: resetPhone.trim(),
        reset_token: resetToken,
        password: newPassword,
        password_confirmation: confirmPassword,
      });

      if (res.success) {
        showToast('success', res.message || t('পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে! এখন লগইন করুন।', 'Password reset successfully!'));
        setMode('login');
        setPassword('');
      } else {
        showToast('error', res.message || t('রিসেট ব্যর্থ হয়েছে', 'Reset failed'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('রিসেট ব্যর্থ হয়েছে', 'Reset failed'));
    } finally {
      setLoading(false);
    }
  };

  const handleRegisterClick = () => {
    closeLoginModal();
    navigate('/register');
  };

  return (
    <div className="modal-overlay" onClick={closeLoginModal}>
      <div className="modal-content-card" onClick={(e) => e.stopPropagation()} style={{ maxWidth: '420px', width: '92%' }}>
        <button type="button" className="modal-close-btn" onClick={closeLoginModal} aria-label="Close">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>

        {/* ---------------------------------------------------- */}
        {/* VIEW 1: REGULAR LOGIN FORM                           */}
        {/* ---------------------------------------------------- */}
        {mode === 'login' && (
          <>
            <h3
              style={{
                color: 'var(--brand-primary, #ffd700)',
                textAlign: 'center',
                marginBottom: '18px',
                fontSize: '20px',
                fontWeight: '800',
              }}
            >
              {t('লগইন করুন', 'Login to Account')}
            </h3>

            <form onSubmit={handleSubmit}>
              <div style={{ marginBottom: '14px' }}>
                <label
                  style={{
                    fontSize: '12px',
                    color: 'var(--text-muted, #94a3b8)',
                    display: 'block',
                    marginBottom: '5px',
                    fontWeight: '600',
                  }}
                >
                  {t('ইউজারনেম / নম্বর', 'Username / Phone')}
                </label>
                <input
                  type="text"
                  value={username}
                  onChange={(e) => setUsername(e.target.value)}
                  placeholder="Username / Phone"
                  required
                  style={{
                    width: '100%',
                    padding: '12px',
                    background: 'var(--input-bg, #0f172a)',
                    border: '1px solid var(--input-border, #334155)',
                    color: 'var(--input-text, #fff)',
                    borderRadius: '10px',
                    outline: 'none',
                    fontSize: '14px',
                  }}
                />
              </div>

              <div style={{ marginBottom: '10px' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '5px' }}>
                  <label
                    style={{
                      fontSize: '12px',
                      color: 'var(--text-muted, #94a3b8)',
                      fontWeight: '600',
                    }}
                  >
                    {t('পাসওয়ার্ড', 'Password')}
                  </label>
                  <button
                    type="button"
                    onClick={() => setMode('forgot_phone')}
                    style={{
                      background: 'none',
                      border: 'none',
                      color: '#38bdf8',
                      fontSize: '11px',
                      cursor: 'pointer',
                      textDecoration: 'underline',
                      padding: 0,
                    }}
                  >
                    {t('পাসওয়ার্ড ভুলে গেছেন?', 'Forgot Password?')}
                  </button>
                </div>
                <div style={{ position: 'relative' }}>
                  <input
                    type={showPassword ? 'text' : 'password'}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="••••••••"
                    required
                    style={{
                      width: '100%',
                      padding: '12px 42px 12px 12px',
                      background: 'var(--input-bg, #0f172a)',
                      border: '1px solid var(--input-border, #334155)',
                      color: 'var(--input-text, #fff)',
                      borderRadius: '10px',
                      outline: 'none',
                      fontSize: '14px',
                    }}
                  />
                  <button
                    type="button"
                    onClick={() => setShowPassword((prev) => !prev)}
                    title={showPassword ? t('পাসওয়ার্ড লুকান', 'Hide password') : t('পাসওয়ার্ড দেখুন', 'Show password')}
                    style={{
                      position: 'absolute',
                      right: '10px',
                      top: '50%',
                      transform: 'translateY(-50%)',
                      background: 'transparent',
                      border: 'none',
                      color: showPassword ? '#38bdf8' : '#94a3b8',
                      cursor: 'pointer',
                      padding: '4px',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                    }}
                  >
                    {showPassword ? (
                      <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                      </svg>
                    ) : (
                      <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    )}
                  </button>
                </div>
              </div>

              <button
                type="submit"
                disabled={loading}
                style={{
                  width: '100%',
                  marginTop: '12px',
                  padding: '13px',
                  background: 'linear-gradient(135deg, var(--brand-secondary, #ff8008), var(--brand-primary, #ffc837))',
                  color: '#000',
                  border: 'none',
                  borderRadius: '10px',
                  fontWeight: '800',
                  fontSize: '15px',
                  cursor: loading ? 'not-allowed' : 'pointer',
                  opacity: loading ? 0.7 : 1,
                  boxShadow: '0 4px 15px rgba(255, 128, 8, 0.4)',
                }}
              >
                {loading ? t('যাচাই করা হচ্ছে...', 'Logging in...') : t('প্রবেশ করুন', 'Login')}
              </button>
            </form>

            <div
              style={{
                textAlign: 'center',
                marginTop: '16px',
                fontSize: '13px',
                color: 'var(--text-muted, #94a3b8)',
              }}
            >
              {t('একাউন্ট নেই?', "Don't have an account?")}{' '}
              <button
                type="button"
                onClick={handleRegisterClick}
                style={{
                  background: 'none',
                  border: 'none',
                  color: 'var(--brand-primary, #ffd700)',
                  fontWeight: '800',
                  cursor: 'pointer',
                  textDecoration: 'none',
                }}
              >
                {t('রেজিস্ট্রেশন করুন', 'Register Now')}
              </button>
            </div>
          </>
        )}

        {/* ---------------------------------------------------- */}
        {/* VIEW 2: TWO-FACTOR AUTHENTICATION (2FA) CHALLENGE     */}
        {/* ---------------------------------------------------- */}
        {mode === '2fa' && (
          <div>
            <div style={{ textAlign: 'center', marginBottom: '16px' }}>
              <div
                style={{
                  width: '56px',
                  height: '56px',
                  margin: '0 auto 10px',
                  background: 'rgba(16, 185, 129, 0.15)',
                  border: '1px solid rgba(16, 185, 129, 0.3)',
                  borderRadius: '16px',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: '#10b981',
                  fontSize: '24px',
                }}
              >
                <i className="fa-solid fa-shield-halved"></i>
              </div>
              <h3 style={{ color: '#fff', fontSize: '18px', fontWeight: 800, margin: '0 0 4px' }}>
                {t('Google Authenticator 2FA', 'Two-Factor Authentication')}
              </h3>
              <p style={{ color: '#94a3b8', fontSize: '12px', margin: 0 }}>
                {t('আপনার Authenticator অ্যাপ থেকে ৬ ডিজিটের কোডটি লিখুন', 'Enter the 6-digit code from Google Authenticator')}
              </p>
            </div>

            <form onSubmit={handle2FaSubmit}>
              <div style={{ marginBottom: '16px' }}>
                <input
                  type="text"
                  value={totpCode}
                  onChange={(e) => setTotpCode(e.target.value.replace(/\s+/g, ''))}
                  placeholder="123456"
                  maxLength={10}
                  autoFocus
                  required
                  style={{
                    width: '100%',
                    padding: '14px',
                    textAlign: 'center',
                    fontSize: '24px',
                    letterSpacing: '0.25em',
                    fontWeight: 800,
                    fontFamily: 'monospace',
                    background: '#0f172a',
                    border: '1px solid #10b981',
                    borderRadius: '12px',
                    color: '#fff',
                    outline: 'none',
                  }}
                />
                <span style={{ fontSize: '11px', color: '#64748b', display: 'block', textAlign: 'center', marginTop: '6px' }}>
                  {t('জরুরি প্রয়োজনে ব্যাকআপ রিকভারি কোডও দেওয়া যাবে', 'You can also enter a backup recovery code')}
                </span>
              </div>

              <button
                type="submit"
                disabled={loading}
                style={{
                  width: '100%',
                  padding: '13px',
                  background: 'linear-gradient(135deg, #10b981, #059669)',
                  color: '#fff',
                  border: 'none',
                  borderRadius: '10px',
                  fontWeight: 800,
                  fontSize: '15px',
                  cursor: loading ? 'not-allowed' : 'pointer',
                  boxShadow: '0 4px 15px rgba(16, 185, 129, 0.4)',
                }}
              >
                {loading ? t('যাচাই করা হচ্ছে...', 'Verifying...') : t('যাচাই করুন ও প্রবেশ করুন', 'Verify & Login')}
              </button>

              <button
                type="button"
                onClick={() => setMode('login')}
                style={{
                  width: '100%',
                  marginTop: '10px',
                  background: 'none',
                  border: 'none',
                  color: '#94a3b8',
                  fontSize: '12px',
                  cursor: 'pointer',
                  padding: '8px',
                }}
              >
                <i className="fa-solid fa-arrow-left" style={{ marginRight: '6px' }}></i>
                {t('লগইন পৃষ্ঠায় ফিরে যান', 'Back to Login')}
              </button>
            </form>
          </div>
        )}

        {/* ---------------------------------------------------- */}
        {/* VIEW 3: FORGOT PASSWORD - STEP 1 (PHONE INPUT)       */}
        {/* ---------------------------------------------------- */}
        {mode === 'forgot_phone' && (
          <div>
            <div style={{ textAlign: 'center', marginBottom: '16px' }}>
              <div
                style={{
                  width: '52px',
                  height: '52px',
                  margin: '0 auto 10px',
                  background: 'rgba(56, 189, 248, 0.15)',
                  border: '1px solid rgba(56, 189, 248, 0.3)',
                  borderRadius: '14px',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: '#38bdf8',
                  fontSize: '22px',
                }}
              >
                <i className="fa-solid fa-key"></i>
              </div>
              <h3 style={{ color: '#fff', fontSize: '18px', fontWeight: 800, margin: '0 0 4px' }}>
                {t('পাসওয়ার্ড রিসেট', 'Reset Password')}
              </h3>
              <p style={{ color: '#94a3b8', fontSize: '12px', margin: 0 }}>
                {t('আপনার নিবন্ধিত ফোন নম্বর প্রদান করুন', 'Enter your registered phone number to receive OTP')}
              </p>
            </div>

            <form onSubmit={handleSendResetOtp}>
              <div style={{ marginBottom: '16px' }}>
                <label style={{ fontSize: '12px', color: '#94a3b8', display: 'block', marginBottom: '5px' }}>
                  {t('নিবন্ধিত মোবাইল নম্বর', 'Registered Phone Number')}
                </label>
                <input
                  type="tel"
                  value={resetPhone}
                  onChange={(e) => setResetPhone(e.target.value)}
                  placeholder="017xxxxxxxx"
                  required
                  autoFocus
                  style={{
                    width: '100%',
                    padding: '12px',
                    background: '#0f172a',
                    border: '1px solid #334155',
                    color: '#fff',
                    borderRadius: '10px',
                    outline: 'none',
                    fontSize: '14px',
                  }}
                />
              </div>

              <button
                type="submit"
                disabled={loading || cooldown > 0}
                style={{
                  width: '100%',
                  padding: '13px',
                  background: 'linear-gradient(135deg, #0ea5e9, #0284c7)',
                  color: '#fff',
                  border: 'none',
                  borderRadius: '10px',
                  fontWeight: 800,
                  fontSize: '14px',
                  cursor: loading ? 'not-allowed' : 'pointer',
                }}
              >
                {loading
                  ? t('পাঠানো হচ্ছে...', 'Sending...')
                  : cooldown > 0
                  ? `${t('পুনরায় পাঠান', 'Resend in')} (${cooldown}s)`
                  : t('SMS ভেরিফিকেশন কোড পাঠান', 'Send SMS OTP Code')}
              </button>

              <button
                type="button"
                onClick={() => setMode('login')}
                style={{
                  width: '100%',
                  marginTop: '10px',
                  background: 'none',
                  border: 'none',
                  color: '#94a3b8',
                  fontSize: '12px',
                  cursor: 'pointer',
                  padding: '8px',
                }}
              >
                <i className="fa-solid fa-arrow-left" style={{ marginRight: '6px' }}></i>
                {t('লগইন পৃষ্ঠায় ফিরে যান', 'Back to Login')}
              </button>
            </form>
          </div>
        )}

        {/* ---------------------------------------------------- */}
        {/* VIEW 4: FORGOT PASSWORD - STEP 2 (VERIFY OTP)        */}
        {/* ---------------------------------------------------- */}
        {mode === 'forgot_otp' && (
          <div>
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
                <i className="fa-solid fa-message"></i>
              </div>
              <h3 style={{ color: '#fff', fontSize: '18px', fontWeight: 800, margin: '0 0 4px' }}>
                {t('SMS কোড লিখুন', 'Enter SMS OTP Code')}
              </h3>
              <p style={{ color: '#94a3b8', fontSize: '12px', margin: 0 }}>
                {resetPhone} {t('নম্বরে পাঠানো ৬ ডিজিটের কোডটি লিখুন', 'number was sent a 6-digit code')}
              </p>
            </div>

            <form onSubmit={handleVerifyResetOtp}>
              <div style={{ marginBottom: '14px' }}>
                <input
                  type="text"
                  value={resetOtp}
                  onChange={(e) => setResetOtp(e.target.value.replace(/\D/g, ''))}
                  placeholder="123456"
                  maxLength={6}
                  autoFocus
                  required
                  style={{
                    width: '100%',
                    padding: '14px',
                    textAlign: 'center',
                    fontSize: '24px',
                    letterSpacing: '0.25em',
                    fontWeight: 800,
                    fontFamily: 'monospace',
                    background: '#0f172a',
                    border: '1px solid #38bdf8',
                    borderRadius: '12px',
                    color: '#fff',
                    outline: 'none',
                  }}
                />
              </div>

              <button
                type="submit"
                disabled={loading || resetOtp.length < 6}
                style={{
                  width: '100%',
                  padding: '13px',
                  background: 'linear-gradient(135deg, #10b981, #059669)',
                  color: '#fff',
                  border: 'none',
                  borderRadius: '10px',
                  fontWeight: 800,
                  fontSize: '14px',
                  cursor: loading || resetOtp.length < 6 ? 'not-allowed' : 'pointer',
                }}
              >
                {loading ? t('যাচাই করা হচ্ছে...', 'Verifying...') : t('কোড যাচাই করুন', 'Verify OTP')}
              </button>

              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginTop: '12px' }}>
                <button
                  type="button"
                  onClick={() => setMode('forgot_phone')}
                  style={{ background: 'none', border: 'none', color: '#94a3b8', fontSize: '12px', cursor: 'pointer' }}
                >
                  <i className="fa-solid fa-arrow-left" style={{ marginRight: '4px' }}></i>
                  {t('নম্বর পরিবর্তন', 'Change Phone')}
                </button>
                <button
                  type="button"
                  disabled={cooldown > 0}
                  onClick={handleSendResetOtp}
                  style={{
                    background: 'none',
                    border: 'none',
                    color: cooldown > 0 ? '#64748b' : '#38bdf8',
                    fontSize: '12px',
                    cursor: cooldown > 0 ? 'not-allowed' : 'pointer',
                    fontWeight: 'bold',
                  }}
                >
                  {cooldown > 0 ? `${t('পুনরায় পাঠান', 'Resend in')} (${cooldown}s)` : t('পুনরায় কোড পাঠান', 'Resend Code')}
                </button>
              </div>
            </form>
          </div>
        )}

        {/* ---------------------------------------------------- */}
        {/* VIEW 5: FORGOT PASSWORD - STEP 3 (NEW PASSWORD)      */}
        {/* ---------------------------------------------------- */}
        {mode === 'forgot_reset' && (
          <div>
            <div style={{ textAlign: 'center', marginBottom: '16px' }}>
              <div
                style={{
                  width: '52px',
                  height: '52px',
                  margin: '0 auto 10px',
                  background: 'rgba(251, 191, 36, 0.15)',
                  border: '1px solid rgba(251, 191, 36, 0.3)',
                  borderRadius: '14px',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: '#fbbf24',
                  fontSize: '22px',
                }}
              >
                <i className="fa-solid fa-lock"></i>
              </div>
              <h3 style={{ color: '#fff', fontSize: '18px', fontWeight: 800, margin: '0 0 4px' }}>
                {t('নতুন পাসওয়ার্ড সেট করুন', 'Set New Password')}
              </h3>
              <p style={{ color: '#94a3b8', fontSize: '12px', margin: 0 }}>
                {t('কমপক্ষে ৬ অক্ষরের একটি শক্তিশালী পাসওয়ার্ড প্রদান করুন', 'Enter a strong password of at least 6 characters')}
              </p>
            </div>

            <form onSubmit={handleCompleteReset}>
              <div style={{ marginBottom: '12px' }}>
                <label style={{ fontSize: '12px', color: '#94a3b8', display: 'block', marginBottom: '4px' }}>
                  {t('নতুন পাসওয়ার্ড', 'New Password')}
                </label>
                <div style={{ position: 'relative' }}>
                  <input
                    type={showNewPassword ? 'text' : 'password'}
                    value={newPassword}
                    onChange={(e) => setNewPassword(e.target.value)}
                    placeholder="••••••••"
                    minLength={6}
                    required
                    autoFocus
                    style={{
                      width: '100%',
                      padding: '12px 42px 12px 12px',
                      background: '#0f172a',
                      border: '1px solid #334155',
                      color: '#fff',
                      borderRadius: '10px',
                      outline: 'none',
                      fontSize: '14px',
                    }}
                  />
                  <button
                    type="button"
                    onClick={() => setShowNewPassword((prev) => !prev)}
                    title={showNewPassword ? t('পাসওয়ার্ড লুকান', 'Hide password') : t('পাসওয়ার্ড দেখুন', 'Show password')}
                    style={{
                      position: 'absolute',
                      right: '10px',
                      top: '50%',
                      transform: 'translateY(-50%)',
                      background: 'transparent',
                      border: 'none',
                      color: showNewPassword ? '#38bdf8' : '#94a3b8',
                      cursor: 'pointer',
                      padding: '4px',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                    }}
                  >
                    {showNewPassword ? (
                      <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                      </svg>
                    ) : (
                      <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    )}
                  </button>
                </div>
              </div>

              <div style={{ marginBottom: '16px' }}>
                <label style={{ fontSize: '12px', color: '#94a3b8', display: 'block', marginBottom: '4px' }}>
                  {t('নতুন পাসওয়ার্ড নিশ্চিত করুন', 'Confirm New Password')}
                </label>
                <div style={{ position: 'relative' }}>
                  <input
                    type={showConfirmPassword ? 'text' : 'password'}
                    value={confirmPassword}
                    onChange={(e) => setConfirmPassword(e.target.value)}
                    placeholder="••••••••"
                    minLength={6}
                    required
                    style={{
                      width: '100%',
                      padding: '12px 42px 12px 12px',
                      background: '#0f172a',
                      border: '1px solid #334155',
                      color: '#fff',
                      borderRadius: '10px',
                      outline: 'none',
                      fontSize: '14px',
                    }}
                  />
                  <button
                    type="button"
                    onClick={() => setShowConfirmPassword((prev) => !prev)}
                    title={showConfirmPassword ? t('পাসওয়ার্ড লুকান', 'Hide password') : t('পাসওয়ার্ড দেখুন', 'Show password')}
                    style={{
                      position: 'absolute',
                      right: '10px',
                      top: '50%',
                      transform: 'translateY(-50%)',
                      background: 'transparent',
                      border: 'none',
                      color: showConfirmPassword ? '#38bdf8' : '#94a3b8',
                      cursor: 'pointer',
                      padding: '4px',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                    }}
                  >
                    {showConfirmPassword ? (
                      <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                      </svg>
                    ) : (
                      <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    )}
                  </button>
                </div>
              </div>

              <button
                type="submit"
                disabled={loading}
                style={{
                  width: '100%',
                  padding: '13px',
                  background: 'linear-gradient(135deg, #f59e0b, #d97706)',
                  color: '#000',
                  border: 'none',
                  borderRadius: '10px',
                  fontWeight: 800,
                  fontSize: '14px',
                  cursor: loading ? 'not-allowed' : 'pointer',
                }}
              >
                {loading ? t('সংরক্ষণ করা হচ্ছে...', 'Saving...') : t('পাসওয়ার্ড পরিবর্তন সম্পন্ন করুন', 'Complete Password Reset')}
              </button>
            </form>
          </div>
        )}
      </div>
    </div>
  );
}
