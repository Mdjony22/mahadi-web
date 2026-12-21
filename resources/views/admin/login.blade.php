<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $siteName = \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform');
        $siteLogo = \App\Models\Setting::get('site_logo');
        $siteFavicon = \App\Models\Setting::get('site_favicon');
    @endphp
    <title>Admin Portal - {{ $siteName }} Control Center</title>
    @if($siteFavicon)
        <link rel="icon" href="{{ asset($siteFavicon) }}" type="image/x-icon">
    @endif
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --bg-base: #060913;
            --card-bg: rgba(15, 23, 42, 0.72);
            --card-border: rgba(255, 255, 255, 0.1);
            --primary-accent: #6366f1;
            --primary-glow: rgba(99, 102, 241, 0.35);
            --secondary-accent: #8b5cf6;
            --cyan-accent: #06b6d4;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --input-bg: rgba(3, 7, 18, 0.6);
            --input-border: rgba(255, 255, 255, 0.12);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            background-color: var(--bg-base);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-main);
            overflow-x: hidden;
            position: relative;
            padding: 24px 16px;
        }

        /* Ambient Cyber Grid & Glow Orbs Background */
        .cyber-bg {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .cyber-grid {
            position: absolute;
            inset: 0;
            background-image: 
                radial-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px),
                linear-gradient(to right, rgba(255, 255, 255, 0.02) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
            background-size: 28px 28px, 56px 56px, 56px 56px;
            opacity: 0.6;
        }

        .glow-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(90px);
            opacity: 0.45;
            animation: pulse-glow 8s ease-in-out infinite alternate;
        }

        .glow-orb-1 {
            top: -10%;
            left: -5%;
            width: 480px;
            height: 480px;
            background: radial-gradient(circle, #4f46e5 0%, rgba(99, 102, 241, 0) 70%);
        }

        .glow-orb-2 {
            bottom: -15%;
            right: -5%;
            width: 520px;
            height: 520px;
            background: radial-gradient(circle, #7c3aed 0%, rgba(139, 92, 246, 0) 70%);
            animation-delay: -4s;
        }

        .glow-orb-3 {
            top: 40%;
            right: 25%;
            width: 320px;
            height: 320px;
            background: radial-gradient(circle, #0284c7 0%, rgba(6, 182, 212, 0) 70%);
            opacity: 0.25;
            animation-delay: -2s;
        }

        @keyframes pulse-glow {
            0% { transform: scale(0.9) translate(0, 0); opacity: 0.35; }
            100% { transform: scale(1.15) translate(20px, -20px); opacity: 0.55; }
        }

        /* Login Card */
        .login-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 450px;
        }

        .login-card {
            background: var(--card-bg);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid var(--card-border);
            border-radius: 28px;
            box-shadow: 
                0 30px 60px -15px rgba(0, 0, 0, 0.8),
                0 0 0 1px rgba(255, 255, 255, 0.05),
                inset 0 1px 0 rgba(255, 255, 255, 0.15);
            padding: 42px 36px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        /* Top Accent Light Bar */
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #6366f1, #a855f7, #06b6d4, #6366f1);
            background-size: 200% 100%;
            animation: gradient-flow 4s linear infinite;
        }

        @keyframes gradient-flow {
            0% { background-position: 0% 50%; }
            100% { background-position: 200% 50%; }
        }

        /* Brand & Header Section */
        .brand-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .brand-shield-wrapper {
            position: relative;
            width: 74px;
            height: 74px;
            margin: 0 auto 18px auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .brand-shield-glow {
            position: absolute;
            inset: -4px;
            border-radius: 24px;
            background: linear-gradient(135deg, #6366f1, #a855f7, #06b6d4);
            filter: blur(10px);
            opacity: 0.6;
            animation: rotate-shield-glow 6s linear infinite;
        }

        @keyframes rotate-shield-glow {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .brand-shield-box {
            position: relative;
            width: 100%;
            height: 100%;
            border-radius: 22px;
            background: linear-gradient(135deg, #1e1b4b 0%, #0f172a 100%);
            border: 1px solid rgba(167, 139, 250, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            color: #c4b5fd;
            box-shadow: inset 0 2px 6px rgba(255, 255, 255, 0.2);
        }

        .brand-title {
            font-family: 'Outfit', sans-serif;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #ffffff;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .brand-title span.badge-pill {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            background: rgba(99, 102, 241, 0.2);
            color: #a5b4fc;
            border: 1px solid rgba(99, 102, 241, 0.4);
            padding: 3px 9px;
            border-radius: 9999px;
        }

        .brand-subtitle {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 500;
        }

        .ssl-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.25);
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            color: #34d399;
        }

        .ssl-pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulse-dot 2s infinite;
        }

        @keyframes pulse-dot {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        /* Alerts */
        .alert-box {
            padding: 13px 16px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
            animation: slide-in 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes slide-in {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #86efac;
        }

        /* Form Group */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 700;
            color: #cbd5e1;
            margin-bottom: 8px;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-left {
            position: absolute;
            left: 16px;
            color: #64748b;
            font-size: 15px;
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .custom-input {
            width: 100%;
            height: 50px;
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: 14px;
            padding: 0 46px 0 46px;
            color: #ffffff;
            font-size: 14px;
            font-weight: 500;
            outline: none;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .custom-input::placeholder {
            color: #475569;
            font-weight: 400;
        }

        .custom-input:focus {
            background: rgba(15, 23, 42, 0.9);
            border-color: #818cf8;
            box-shadow: 0 0 0 4px var(--primary-glow);
        }

        .custom-input:focus + .input-icon-left,
        .input-wrapper:focus-within .input-icon-left {
            color: #a5b4fc;
        }

        .password-toggle-btn {
            position: absolute;
            right: 14px;
            background: none;
            border: none;
            color: #64748b;
            font-size: 15px;
            cursor: pointer;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
        }

        .password-toggle-btn:hover {
            color: #cbd5e1;
        }

        /* Checkbox & Options */
        .form-options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            font-size: 13px;
        }

        .custom-checkbox-label {
            display: flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
            color: var(--text-muted);
            user-select: none;
            font-weight: 500;
        }

        .custom-checkbox-label input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            background: var(--input-bg);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 6px;
            cursor: pointer;
            display: grid;
            place-content: center;
            transition: all 0.2s ease;
        }

        .custom-checkbox-label input[type="checkbox"]:checked {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            border-color: #818cf8;
        }

        .custom-checkbox-label input[type="checkbox"]:checked::after {
            content: "\f00c";
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 10px;
            color: #ffffff;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            height: 52px;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #9333ea 100%);
            border: none;
            border-radius: 14px;
            color: #ffffff;
            font-family: 'Outfit', sans-serif;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.5);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .btn-submit::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.6s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px -5px rgba(99, 102, 241, 0.65);
        }

        .btn-submit:hover::after {
            left: 100%;
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* Footer Links & Info */
        .footer-nav {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
        }

        .back-link {
            color: #94a3b8;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .back-link:hover {
            color: #ffffff;
        }

        .system-version {
            color: #64748b;
            font-weight: 600;
        }

        .security-disclaimer {
            text-align: center;
            font-size: 11px;
            color: #475569;
            margin-top: 18px;
            line-height: 1.4;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 32px 22px;
                border-radius: 22px;
            }
            .brand-title {
                font-size: 21px;
            }
        }
    </style>
</head>
<body>
    <!-- Ambient Background Lighting -->
    <div class="cyber-bg">
        <div class="cyber-grid"></div>
        <div class="glow-orb glow-orb-1"></div>
        <div class="glow-orb glow-orb-2"></div>
        <div class="glow-orb glow-orb-3"></div>
    </div>

    <!-- Login Container -->
    <div class="login-container">
        <div class="login-card">
            <!-- Header & Branding -->
            <div class="brand-header">
                <div class="brand-shield-wrapper">
                    <div class="brand-shield-glow"></div>
                    <div class="brand-shield-box">
                        @if($siteLogo)
                            <img src="{{ asset($siteLogo) }}" alt="{{ $siteName }}" style="max-width: 44px; max-height: 44px; object-fit: contain;">
                        @else
                            <i class="fa-solid fa-shield-halved"></i>
                        @endif
                    </div>
                </div>

                <h1 class="brand-title">
                    <span>{{ $siteName }}</span>
                    <span class="badge-pill">Admin</span>
                </h1>
                <p class="brand-subtitle">Core Control Center & Administration Portal</p>

                <div class="ssl-badge">
                    <div class="ssl-pulse-dot"></div>
                    <span>Authorized Personnel Only • 256-Bit SSL</span>
                </div>
            </div>

            <!-- Flash Error Message -->
            @if(session('error'))
                <div class="alert-box alert-error">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- Flash Success Message -->
            @if(session('success'))
                <div class="alert-box alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Validation Errors -->
            @if($errors->any())
                <div class="alert-box alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <!-- Login Form -->
            <form action="{{ route('admin.login.submit') }}" method="POST" id="adminLoginForm">
                @csrf

                <!-- Admin Username / Email -->
                <div class="form-group">
                    <label class="form-label" for="adminUsername">
                        <span>Admin Identity</span>
                        <span style="font-size: 10px; color: #64748b;">Username or Email</span>
                    </label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-user-shield input-icon-left"></i>
                        <input 
                            type="text" 
                            id="adminUsername" 
                            name="username" 
                            class="custom-input" 
                            placeholder="Enter administrative username" 
                            value="{{ old('username') }}" 
                            required 
                            autofocus 
                            autocomplete="username"
                        >
                    </div>
                </div>

                <!-- Admin Password -->
                <div class="form-group">
                    <label class="form-label" for="adminPassword">
                        <span>Security Key / Password</span>
                    </label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock input-icon-left"></i>
                        <input 
                            type="password" 
                            id="adminPassword" 
                            name="password" 
                            class="custom-input" 
                            placeholder="••••••••••••" 
                            required 
                            autocomplete="current-password"
                        >
                        <button type="button" class="password-toggle-btn" id="togglePasswordBtn" aria-label="Toggle password visibility">
                            <i class="fa-regular fa-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="form-options-row">
                    <label class="custom-checkbox-label" for="rememberMe">
                        <input type="checkbox" name="remember" id="rememberMe">
                        <span>Remember credentials</span>
                    </label>
                    <span style="color: #64748b; font-size: 11px;">Protected Session</span>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span id="btnText">Authenticate & Enter Console</span>
                </button>
            </form>

            <!-- Bottom Navigation & Information -->
            <div class="footer-nav">
                <a href="{{ url('/') }}" class="back-link">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Main Site</span>
                </a>
                <span class="system-version">System v2.4 • Active</span>
            </div>
        </div>

        <!-- Security Disclaimer Notice -->
        <p class="security-disclaimer">
            <i class="fa-solid fa-lock text-slate-500"></i>
            This is a secure private system. All access attempts are strictly monitored, IP-logged, and encrypted.
        </p>
    </div>

    <!-- CSRF Protection Guard -->
    @include('partials.csrf_guard')

    <!-- Interactive Scripts -->
    <script>
        // Password Show / Hide Toggle
        const passwordInput = document.getElementById('adminPassword');
        const togglePasswordBtn = document.getElementById('togglePasswordBtn');
        const togglePasswordIcon = document.getElementById('togglePasswordIcon');

        if (togglePasswordBtn && passwordInput && togglePasswordIcon) {
            togglePasswordBtn.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                togglePasswordIcon.className = isPassword ? 'fa-regular fa-eye-slash text-indigo-400' : 'fa-regular fa-eye';
            });
        }

        // Form Submission Feedback
        const loginForm = document.getElementById('adminLoginForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');

        if (loginForm && submitBtn && btnText) {
            loginForm.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.85';
                submitBtn.style.cursor = 'wait';
                btnText.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Verifying Credentials...';
            });
        }
    </script>
</body>
</html>
