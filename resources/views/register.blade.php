@extends('layouts.app')

@section('content')
<style>
    .register-container {
        padding: 20px 15px;
        max-width: 480px;
        margin: 0 auto;
    }
    .register-card {
        background: var(--surface-card, #1e293b);
        border: 2px solid var(--border-subtle, #ffd700);
        border-radius: 16px;
        padding: 25px;
        box-shadow: var(--card-shadow, 0 10px 30px rgba(0,0,0,0.5));
        color: var(--text-main, #fff);
    }
    .register-title {
        font-size: 22px;
        font-weight: bold;
        color: var(--brand-primary, #ffd700);
        text-align: center;
        margin-bottom: 20px;
    }
    .form-group {
        margin-bottom: 16px;
    }
    .form-group label {
        display: block;
        font-size: 13px;
        color: var(--text-muted, #94a3b8);
        margin-bottom: 6px;
        font-weight: 600;
    }
    .form-control {
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        background: var(--input-bg, #0f172a);
        border: 1px solid var(--input-border, #334155);
        color: var(--input-text, #fff);
        font-size: 14px;
    }
    .captcha-row {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    .captcha-box {
        background: var(--surface-subcard, #0f172a);
        color: var(--brand-primary, #ffd700);
        font-family: 'Courier New', Courier, monospace;
        font-size: 20px;
        font-weight: bold;
        letter-spacing: 4px;
        padding: 10px 15px;
        border-radius: 8px;
        border: 1px dashed var(--brand-primary, #ffd700);
        user-select: none;
    }
    .btn-register {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, var(--brand-secondary, #ff8008), var(--brand-primary, #ffc837));
        color: #000;
        border: none;
        border-radius: 10px;
        font-weight: bold;
        font-size: 16px;
        cursor: pointer;
        margin-top: 10px;
    }
    .login-link-box {
        text-align: center;
        margin-top: 15px;
        font-size: 13px;
        color: var(--text-muted, #94a3b8);
    }
    .login-link-box a {
        color: var(--brand-primary, #ffd700);
        font-weight: bold;
        text-decoration: none;
    }
</style>

<div class="register-container">
    <div class="register-card">
        <div class="register-title"><i class="fa-solid fa-user-plus text-amber-400 me-2"></i> Create New Account</div>

        <form action="{{ route('profile.register') }}" method="POST">
            @csrf
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" class="form-control" placeholder="Enter your full name" value="{{ old('name') }}" required>
            </div>

            <div class="form-group">
                <label>Username (Alphanumeric)</label>
                <input type="text" name="username" class="form-control" placeholder="Choose a username" value="{{ old('username') }}" required>
            </div>

            @php
                $isSmsVerificationRequired = \App\Models\Setting::get('registration_sms_verification_enabled', '0') === '1';
            @endphp

            <div class="form-group">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <label style="margin:0;">Mobile Number (Bangladesh 11-digit) *</label>
                    @if($isSmsVerificationRequired)
                        <span id="phoneVerifiedBadge" style="display:none; font-size:11px; color:#10b981; font-weight:bold;">
                            <i class="fa-solid fa-circle-check"></i> Verified
                        </span>
                    @endif
                </div>
                <div style="display:flex; gap:8px;">
                    <input type="text" id="regPhone" name="phone" class="form-control" placeholder="e.g. 01700000000" value="{{ old('phone') }}" required style="flex:1;">
                    @if($isSmsVerificationRequired)
                        <button type="button" id="btnSendRegOtp" onclick="sendRegistrationOtp()" style="padding:0 14px; border-radius:8px; background:var(--brand-primary, #ffd700); color:#000; border:none; font-weight:bold; font-size:12px; cursor:pointer; white-space:nowrap;">
                            Send OTP
                        </button>
                    @endif
                </div>

                @if($isSmsVerificationRequired)
                    <input type="hidden" name="registration_token" id="registrationToken" value="{{ old('registration_token') }}">

                    <div id="regOtpBox" style="display:none; margin-top:10px; padding:12px; background:rgba(15, 23, 42, 0.8); border:1px solid #334155; border-radius:10px;">
                        <label style="display:block; font-size:11px; color:#ffd700; margin-bottom:6px; font-weight:bold;">
                            Enter 6-digit OTP code sent to your phone:
                        </label>
                        <div style="display:flex; gap:8px;">
                            <input type="text" id="regOtpCode" maxlength="6" placeholder="123456" class="form-control" style="flex:1; text-align:center; letter-spacing:3px; font-size:16px; font-weight:bold; color:#ffd700;">
                            <button type="button" id="btnVerifyRegOtp" onclick="verifyRegistrationOtp()" style="padding:0 16px; border-radius:8px; background:#10b981; color:#fff; border:none; font-weight:bold; font-size:13px; cursor:pointer; white-space:nowrap;">
                                Verify
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="form-group">
                <label>Referral Code (Optional)</label>
                <input type="text" name="referral_code" class="form-control" placeholder="Enter referral code" value="{{ old('referral_code', request('ref')) }}">
            </div>

            <div class="form-group">
                <label>Password (Min 6 Characters)</label>
                <div style="position:relative;">
                    <input type="password" id="regPasswordInput" name="password" class="form-control" placeholder="••••••••" required style="padding-right:42px;">
                    <button type="button" onclick="togglePasswordVisibility('regPasswordInput', this)" title="Show/Hide Password" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px; display:flex; align-items:center; justify-content:center;">
                        <svg class="eye-open" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg class="eye-closed" style="display:none;" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <div style="position:relative;">
                    <input type="password" id="regConfirmPasswordInput" name="password_confirmation" class="form-control" placeholder="••••••••" required style="padding-right:42px;">
                    <button type="button" onclick="togglePasswordVisibility('regConfirmPasswordInput', this)" title="Show/Hide Password" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px; display:flex; align-items:center; justify-content:center;">
                        <svg class="eye-open" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg class="eye-closed" style="display:none;" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                    </button>
                </div>
            </div>

            <div class="form-group" style="display:flex; gap:8px; align-items:center;">
                <input type="checkbox" name="terms" id="termsCheck" required style="width:auto; margin:0;">
                <label for="termsCheck" style="margin:0; font-size:12px; cursor:pointer;">I am at least 18 years old and agree to the <a href="#" style="color:#ffd700;">Terms & Conditions</a>.</label>
            </div>

            <button type="submit" class="btn-register">REGISTER NOW</button>
        </form>

        <div class="login-link-box">
            Already have an account? <a href="#" onclick="openLoginModal(); return false;">Login Here</a>
        </div>
    </div>
</div>

@if($isSmsVerificationRequired)
<script>
let otpCooldown = 0;
let timer = null;

function sendRegistrationOtp() {
    const phoneInput = document.getElementById('regPhone');
    const phone = phoneInput ? phoneInput.value.trim() : '';
    if (!phone || phone.length < 10) {
        alert('অনুগ্রহ করে সঠিক মোবাইল নম্বর লিখুন।');
        return;
    }
    const btn = document.getElementById('btnSendRegOtp');
    btn.disabled = true;
    btn.textContent = '...';

    const csrfToken = document.querySelector('meta[name="csrf-token"]') 
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
        : '{{ csrf_token() }}';

    fetch('/api/player/register/send-otp', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({ phone })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            document.getElementById('regOtpBox').style.display = 'block';
            otpCooldown = data.cooldown || 60;
            btn.disabled = true;
            btn.textContent = otpCooldown + 's';
            if (timer) clearInterval(timer);
            timer = setInterval(() => {
                otpCooldown--;
                if (otpCooldown <= 0) {
                    clearInterval(timer);
                    btn.disabled = false;
                    btn.textContent = 'পুনরায় ওটিপি';
                } else {
                    btn.textContent = otpCooldown + 's';
                }
            }, 1000);
            alert(data.message || 'আপনার মোবাইলে ওটিপি কোড পাঠানো হয়েছে।');
        } else {
            btn.disabled = false;
            btn.textContent = 'Send OTP';
            alert(data.message || 'ওটিপি পাঠাতে সমস্যা হয়েছে।');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = 'Send OTP';
        alert('নেটওয়ার্ক ত্রুটি: ' + err.message);
    });
}

function verifyRegistrationOtp() {
    const phone = document.getElementById('regPhone').value.trim();
    const code = document.getElementById('regOtpCode').value.trim();
    if (!code || code.length < 4) {
        alert('সঠিক ওটিপি কোড লিখুন।');
        return;
    }
    const btn = document.getElementById('btnVerifyRegOtp');
    btn.disabled = true;
    btn.textContent = '...';

    const csrfToken = document.querySelector('meta[name="csrf-token"]') 
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
        : '{{ csrf_token() }}';

    fetch('/api/player/register/verify-otp', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({ phone, code, otp: code })
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.textContent = 'Verify';
        if (data.success && (data.registration_token || data.token)) {
            document.getElementById('registrationToken').value = data.registration_token || data.token;
            document.getElementById('phoneVerifiedBadge').style.display = 'inline-flex';
            document.getElementById('regOtpBox').style.display = 'none';
            document.getElementById('btnSendRegOtp').style.display = 'none';
            document.getElementById('regPhone').readOnly = true;
            alert('ফোন নম্বর সফলভাবে ভেরিফাই হয়েছে!');
        } else {
            alert(data.message || 'ভুল ওটিপি কোড!');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = 'Verify';
        alert('নেটওয়ার্ক ত্রুটি: ' + err.message);
    });
}
</script>
@endif
@endsection
