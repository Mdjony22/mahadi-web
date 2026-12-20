import React, { useState, useEffect } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';
import { useSearchParams, useNavigate } from 'react-router-dom';

export default function RegisterPage() {
  const { register, openLoginModal, showToast, initData } = useAuth();
  const { t } = useLang();
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();

  // Dynamic admin setting: is phone SMS verification required during registration?
  const [isSmsRequired, setIsSmsRequired] = useState(
    Boolean(initData?.settings?.registration_sms_verification_enabled)
  );

  useEffect(() => {
    if (initData?.settings?.registration_sms_verification_enabled !== undefined) {
      setIsSmsRequired(Boolean(initData.settings.registration_sms_verification_enabled));
    } else {
      api.getInit().then((res) => {
        if (res?.settings?.registration_sms_verification_enabled !== undefined) {
          setIsSmsRequired(Boolean(res.settings.registration_sms_verification_enabled));
        }
      }).catch(() => { });
    }
  }, [initData]);

  const [formData, setFormData] = useState({
    name: '',
    username: '',
    phone: '',
    referral_code: searchParams.get('ref') || '',
    password: '',
    password_confirmation: '',
    terms: true,
    registration_token: '',
  });

  const [submitting, setSubmitting] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);

  // OTP Verification States
  const [otpCode, setOtpCode] = useState('');
  const [isOtpSent, setIsOtpSent] = useState(false);
  const [isPhoneVerified, setIsPhoneVerified] = useState(false);
  const [sendingOtp, setSendingOtp] = useState(false);
  const [verifyingOtp, setVerifyingOtp] = useState(false);
  const [otpCooldown, setOtpCooldown] = useState(0);

  // Cooldown countdown timer
  useEffect(() => {
    let timer;
    if (otpCooldown > 0) {
      timer = setInterval(() => {
        setOtpCooldown((prev) => (prev > 0 ? prev - 1 : 0));
      }, 1000);
    }
    return () => clearInterval(timer);
  }, [otpCooldown]);

  const handleChange = (e) => {
    const { name, value, type, checked } = e.target;

    // If phone number changes after verification, invalidate verification
    if (name === 'phone' && isPhoneVerified) {
      setIsPhoneVerified(false);
      setIsOtpSent(false);
      setOtpCode('');
      setFormData((prev) => ({
        ...prev,
        phone: value,
        registration_token: '',
      }));
      return;
    }

    setFormData((prev) => ({
      ...prev,
      [name]: type === 'checkbox' ? checked : value,
    }));
  };

  const handleSendOtp = async () => {
    const cleanPhone = formData.phone.trim();
    if (!cleanPhone || cleanPhone.length < 10) {
      showToast('warning', t('অনুগ্রহ করে সঠিক মোবাইল নম্বর প্রদান করুন', 'Please enter a valid mobile number first'));
      return;
    }

    try {
      setSendingOtp(true);
      const res = await api.sendRegistrationOtp(cleanPhone);
      if (res.success) {
        setIsOtpSent(true);
        setOtpCooldown(res.cooldown || 60);
        showToast('success', res.message || t('ওটিপি কোড পাঠানো হয়েছে', 'OTP sent to your mobile number'));
      } else {
        showToast('error', res.message || t('ওটিপি পাঠানো সম্ভব হয়নি', 'Failed to send OTP'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('ওটিপি পাঠানো সম্ভব হয়নি', 'Failed to send OTP'));
    } finally {
      setSendingOtp(false);
    }
  };

  const handleVerifyOtp = async () => {
    const cleanPhone = formData.phone.trim();
    const cleanOtp = otpCode.trim();

    if (!cleanOtp || cleanOtp.length < 4) {
      showToast('warning', t('সঠিক ওটিপি কোড লিখুন', 'Please enter a valid 6-digit OTP code'));
      return;
    }

    try {
      setVerifyingOtp(true);
      const res = await api.verifyRegistrationOtp(cleanPhone, cleanOtp);
      if (res.success && (res.registration_token || res.token)) {
        const token = res.registration_token || res.token;
        setIsPhoneVerified(true);
        setFormData((prev) => ({
          ...prev,
          registration_token: token,
        }));
        showToast('success', t('মোবাইল নম্বর সফলভাবে ভেরিফাই হয়েছে!', 'Phone number successfully verified!'));
      } else {
        showToast('error', res.message || t('ভুল ওটিপি কোড', 'Invalid OTP code'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('ভুল ওটিপি কোড', 'Invalid OTP code'));
    } finally {
      setVerifyingOtp(false);
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();

    if (!formData.name.trim() || !formData.username.trim() || !formData.phone.trim() || !formData.password) {
      showToast('warning', t('সকল প্রয়োজনীয় তথ্য পূরণ করুন', 'Please fill all required fields'));
      return;
    }

    // Strictly check phone verification only if admin enabled registration SMS OTP
    if (isSmsRequired && (!isPhoneVerified || !formData.registration_token)) {
      showToast('error', t('রেজিস্ট্রেশন করার আগে আপনার ফোন নম্বরটি ওটিপি কোড দিয়ে ভেরিফাই করুন।', 'Please verify your phone number via SMS OTP before registering.'));
      if (!isOtpSent) {
        handleSendOtp();
      }
      return;
    }

    if (formData.password !== formData.password_confirmation) {
      showToast('error', t('পাসওয়ার্ড দুটি মিলছে না', 'Passwords do not match'));
      return;
    }

    if (!formData.terms) {
      showToast('warning', t('শর্তাবলীতে সম্মত হতে হবে', 'Please accept Terms & Conditions'));
      return;
    }

    try {
      setSubmitting(true);
      const res = await register(formData);
      if (res.success) {
        navigate('/');
      } else {
        if (res.requires_phone_verification) {
          setIsSmsRequired(true);
          setIsPhoneVerified(false);
          setIsOtpSent(true);
        }
      }
    } catch (err) {
      showToast('error', err.message || t('নিবন্ধন ব্যর্থ হয়েছে', 'Registration failed'));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div style={{ padding: '20px 15px 90px', maxWidth: '480px', margin: '0 auto' }}>
      <div
        style={{
          background: 'var(--surface-card, #1e293b)',
          border: '2px solid var(--border-subtle, #ffd700)',
          borderRadius: '16px',
          padding: '25px',
          boxShadow: 'var(--card-shadow, 0 10px 30px rgba(0,0,0,0.5))',
          color: 'var(--text-main, #fff)',
        }}
      >
        <div
          style={{
            fontSize: '22px',
            fontWeight: 'bold',
            color: 'var(--brand-primary, #ffd700)',
            textAlign: 'center',
            marginBottom: '20px',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            gap: '8px',
          }}
        >
          <i className="fa-solid fa-user-plus" style={{ color: '#fbbf24' }}></i>
          <span>{t('নতুন অ্যাকাউন্ট তৈরি করুন', 'Create New Account')}</span>
        </div>

        <form onSubmit={handleSubmit}>
          {/* Full Name */}
          <div style={{ marginBottom: '16px' }}>
            <label style={{ display: 'block', fontSize: '13px', color: 'var(--text-muted, #94a3b8)', marginBottom: '6px', fontWeight: 600 }}>
              {t('পুরো নাম', 'Full Name')} *
            </label>
            <input
              type="text"
              name="name"
              value={formData.name}
              onChange={handleChange}
              placeholder={t('আপনার পুরো নাম লিখুন', 'Enter your full name')}
              required
              className="form-control"
              style={{ width: '100%', padding: '12px', borderRadius: '8px', background: 'var(--input-bg, #0f172a)', border: '1px solid var(--input-border, #334155)', color: '#fff', fontSize: '14px' }}
            />
          </div>

          {/* Username */}
          <div style={{ marginBottom: '16px' }}>
            <label style={{ display: 'block', fontSize: '13px', color: 'var(--text-muted, #94a3b8)', marginBottom: '6px', fontWeight: 600 }}>
              {t('ইউজারনেম (ইংরেজি বর্ণ ও সংখ্যা)', 'Username (Alphanumeric)')} *
            </label>
            <input
              type="text"
              name="username"
              value={formData.username}
              onChange={handleChange}
              placeholder={t('ইউজারনেম দিন', 'Choose a username')}
              required
              className="form-control"
              style={{ width: '100%', padding: '12px', borderRadius: '8px', background: 'var(--input-bg, #0f172a)', border: '1px solid var(--input-border, #334155)', color: '#fff', fontSize: '14px' }}
            />
          </div>

          {/* Phone Number */}
          <div style={{ marginBottom: '16px' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '6px' }}>
              <label style={{ fontSize: '13px', color: 'var(--text-muted, #94a3b8)', fontWeight: 600 }}>
                {t('মোবাইল নম্বর (১১ ডিজিট)', 'Mobile Number (11-digit)')} *
              </label>
              {isSmsRequired && isPhoneVerified && (
                <span style={{ fontSize: '11px', color: '#10b981', fontWeight: 'bold', display: 'flex', alignItems: 'center', gap: '4px' }}>
                  <i className="fa-solid fa-circle-check"></i> {t('ভেরিফাইড', 'Verified')}
                </span>
              )}
            </div>

            <div style={{ display: 'flex', gap: '8px' }}>
              <input
                type="text"
                name="phone"
                value={formData.phone}
                onChange={handleChange}
                placeholder="01700000000"
                required
                disabled={isSmsRequired && isPhoneVerified}
                className="form-control"
                style={{
                  flex: 1,
                  width: isSmsRequired ? 'auto' : '100%',
                  padding: '12px',
                  borderRadius: '8px',
                  background: (isSmsRequired && isPhoneVerified) ? 'rgba(16, 185, 129, 0.1)' : 'var(--input-bg, #0f172a)',
                  border: (isSmsRequired && isPhoneVerified) ? '1px solid #10b981' : '1px solid var(--input-border, #334155)',
                  color: '#fff',
                  fontSize: '14px',
                }}
              />
              {/* OTP Button only visible if OTP verification is enabled by Admin */}
              {isSmsRequired && !isPhoneVerified && (
                <button
                  type="button"
                  onClick={handleSendOtp}
                  disabled={sendingOtp || otpCooldown > 0 || !formData.phone}
                  style={{
                    padding: '0 14px',
                    borderRadius: '8px',
                    background: otpCooldown > 0 ? '#334155' : 'var(--brand-primary, #ffd700)',
                    color: otpCooldown > 0 ? '#94a3b8' : '#000',
                    border: 'none',
                    fontWeight: 'bold',
                    fontSize: '12px',
                    cursor: otpCooldown > 0 || sendingOtp ? 'not-allowed' : 'pointer',
                    whiteSpace: 'nowrap',
                    display: 'flex',
                    alignItems: 'center',
                    gap: '6px',
                  }}
                >
                  {sendingOtp ? (
                    <span>...</span>
                  ) : otpCooldown > 0 ? (
                    <span>{otpCooldown}s</span>
                  ) : isOtpSent ? (
                    <span>{t('পুনরায় ওটিপি', 'Resend')}</span>
                  ) : (
                    <span>{t('ওটিপি পাঠান', 'Send OTP')}</span>
                  )}
                </button>
              )}
            </div>

            {/* OTP Input Row when SMS is required and OTP is dispatched */}
            {isSmsRequired && isOtpSent && !isPhoneVerified && (
              <div style={{ marginTop: '10px', padding: '12px', background: 'rgba(15, 23, 42, 0.8)', border: '1px solid #334155', borderRadius: '10px' }}>
                <label style={{ display: 'block', fontSize: '11px', color: '#ffd700', marginBottom: '6px', fontWeight: 'bold' }}>
                  {t('আপনার মোবাইলে পাঠানো ৬-সংখ্যার ওটিপি কোড লিখুন:', 'Enter 6-digit OTP code sent to your phone:')}
                </label>
                <div style={{ display: 'flex', gap: '8px' }}>
                  <input
                    type="text"
                    value={otpCode}
                    onChange={(e) => setOtpCode(e.target.value.replace(/\D/g, '').slice(0, 6))}
                    placeholder="123456"
                    maxLength={6}
                    style={{
                      flex: 1,
                      padding: '10px',
                      borderRadius: '8px',
                      background: '#070b18',
                      border: '1px solid #475569',
                      color: '#ffd700',
                      fontSize: '16px',
                      letterSpacing: '3px',
                      textAlign: 'center',
                      fontWeight: 'bold',
                    }}
                  />
                  <button
                    type="button"
                    onClick={handleVerifyOtp}
                    disabled={verifyingOtp || otpCode.length < 4}
                    style={{
                      padding: '0 16px',
                      borderRadius: '8px',
                      background: '#10b981',
                      color: '#fff',
                      border: 'none',
                      fontWeight: 'bold',
                      fontSize: '13px',
                      cursor: verifyingOtp || otpCode.length < 4 ? 'not-allowed' : 'pointer',
                      whiteSpace: 'nowrap',
                    }}
                  >
                    {verifyingOtp ? '...' : t('যাচাই করুন', 'Verify')}
                  </button>
                </div>
              </div>
            )}
          </div>

          {/* Referral Code (Optional) */}
          <div style={{ marginBottom: '16px' }}>
            <label style={{ display: 'block', fontSize: '13px', color: 'var(--text-muted, #94a3b8)', marginBottom: '6px', fontWeight: 600 }}>
              {t('রেফারেল কোড (ঐচ্ছিক)', 'Referral Code (Optional)')}
            </label>
            <input
              type="text"
              name="referral_code"
              value={formData.referral_code}
              onChange={handleChange}
              placeholder="REF-12345"
              className="form-control"
              style={{ width: '100%', padding: '12px', borderRadius: '8px', background: 'var(--input-bg, #0f172a)', border: '1px solid var(--input-border, #334155)', color: '#fff', fontSize: '14px' }}
            />
          </div>

          {/* Password */}
          <div style={{ marginBottom: '16px' }}>
            <label style={{ display: 'block', fontSize: '13px', color: 'var(--text-muted, #94a3b8)', marginBottom: '6px', fontWeight: 600 }}>
              {t('পাসওয়ার্ড (কমপক্ষে ৬ অক্ষর)', 'Password (Min 6 Characters)')} *
            </label>
            <div style={{ position: 'relative' }}>
              <input
                type={showPassword ? 'text' : 'password'}
                name="password"
                value={formData.password}
                onChange={handleChange}
                placeholder="••••••••"
                required
                className="form-control"
                style={{ width: '100%', padding: '12px 42px 12px 12px', borderRadius: '8px', background: 'var(--input-bg, #0f172a)', border: '1px solid var(--input-border, #334155)', color: '#fff', fontSize: '14px' }}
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

          {/* Confirm Password */}
          <div style={{ marginBottom: '16px' }}>
            <label style={{ display: 'block', fontSize: '13px', color: 'var(--text-muted, #94a3b8)', marginBottom: '6px', fontWeight: 600 }}>
              {t('পাসওয়ার্ড নিশ্চিত করুন', 'Confirm Password')} *
            </label>
            <div style={{ position: 'relative' }}>
              <input
                type={showConfirmPassword ? 'text' : 'password'}
                name="password_confirmation"
                value={formData.password_confirmation}
                onChange={handleChange}
                placeholder="••••••••"
                required
                className="form-control"
                style={{ width: '100%', padding: '12px 42px 12px 12px', borderRadius: '8px', background: 'var(--input-bg, #0f172a)', border: '1px solid var(--input-border, #334155)', color: '#fff', fontSize: '14px' }}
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

          {/* Terms checkbox */}
          <div style={{ display: 'flex', gap: '8px', alignItems: 'center', marginBottom: '18px' }}>
            <input
              type="checkbox"
              id="terms"
              name="terms"
              checked={formData.terms}
              onChange={handleChange}
              style={{ width: '18px', height: '18px', cursor: 'pointer' }}
            />
            <label htmlFor="terms" style={{ margin: 0, fontSize: '12px', color: '#cbd5e1', cursor: 'pointer' }}>
              {t('আমার বয়স ১৮ বছর বা তার বেশি এবং আমি সকল নিয়মাবলীতে সম্মত।', 'I am at least 18 years old and agree to the Terms & Conditions.')}
            </label>
          </div>

          {/* Submit Button */}
          <button
            type="submit"
            disabled={submitting || (isSmsRequired && !isPhoneVerified)}
            style={{
              width: '100%',
              padding: '14px',
              background: isSmsRequired && !isPhoneVerified
                ? '#475569'
                : 'linear-gradient(135deg, var(--brand-secondary, #ff8008), var(--brand-primary, #ffc837))',
              color: isSmsRequired && !isPhoneVerified ? '#94a3b8' : '#000',
              border: 'none',
              borderRadius: '10px',
              fontWeight: 'bold',
              fontSize: '15px',
              cursor: submitting || (isSmsRequired && !isPhoneVerified) ? 'not-allowed' : 'pointer',
              boxShadow: isSmsRequired && !isPhoneVerified ? 'none' : '0 6px 18px rgba(255, 128, 8, 0.4)',
              transition: 'all 0.2s ease',
            }}
          >
            {submitting
              ? t('অ্যাকাউন্ট তৈরি হচ্ছে...', 'Registering...')
              : isSmsRequired && !isPhoneVerified
                ? t('প্রথমে ফোন ভেরিফাই করুন', 'VERIFY PHONE FIRST')
                : t('রেজিস্ট্রেশন সম্পন্ন করুন', 'REGISTER NOW')}
          </button>
        </form>

        <div style={{ textAlign: 'center', marginTop: '16px', fontSize: '13px', color: 'var(--text-muted, #94a3b8)' }}>
          {t('আগে থেকেই অ্যাকাউন্ট আছে?', 'Already have an account?')}{' '}
          <span
            onClick={openLoginModal}
            style={{ color: 'var(--brand-primary, #ffd700)', fontWeight: 'bold', cursor: 'pointer' }}
          >
            {t('লগইন করুন', 'Login Here')}
          </span>
        </div>
      </div>
    </div>
  );
}
