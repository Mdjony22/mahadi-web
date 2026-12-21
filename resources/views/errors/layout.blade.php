<!DOCTYPE html>
<html lang="{{ app()->getLocale() ?? 'bn' }}" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>@yield('title', 'Error') - {{ (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }}</title>

    <!-- Dynamic Favicon -->
    @php
        $favicon = \App\Models\Setting::get('favicon', '');
        $siteLogo = \App\Models\Setting::get('site_logo', '');
        $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform'));
        $liveSupport = \App\Models\Setting::get('live_support_url', '#');
        $whatsappNum = \App\Models\Setting::get('whatsapp_number', '+8801700000000');
    @endphp
    @if(!empty($favicon))
        <link rel="icon" type="image/x-icon" href="{{ asset($favicon) }}">
        <link rel="shortcut icon" href="{{ asset($favicon) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎰</text></svg>">
    @endif

    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome 6.5.2 Vector Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            background-color: #070b18;
            color: #f8fafc;
            font-family: 'Inter', 'Hind Siliguri', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Ambient glowing background orbs */
        .ambient-glow-1 {
            position: absolute;
            top: -10%;
            left: 20%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255, 215, 0, 0.12) 0%, rgba(255, 128, 0, 0.05) 50%, transparent 70%);
            border-radius: 50%;
            filter: blur(60px);
            pointer-events: none;
            z-index: 0;
            animation: pulseGlow 8s ease-in-out infinite alternate;
        }
        .ambient-glow-2 {
            position: absolute;
            bottom: -10%;
            right: 15%;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, @yield('glow_color', 'rgba(239, 68, 68, 0.12)') 0%, rgba(139, 92, 246, 0.05) 50%, transparent 70%);
            border-radius: 50%;
            filter: blur(60px);
            pointer-events: none;
            z-index: 0;
            animation: pulseGlow 10s ease-in-out infinite alternate-reverse;
        }

        @keyframes pulseGlow {
            0% { transform: scale(0.9) translate(0, 0); opacity: 0.6; }
            100% { transform: scale(1.15) translate(20px, -20px); opacity: 1; }
        }

        /* Main Error Card Container */
        .error-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 540px;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 215, 0, 0.25);
            border-radius: 28px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7), 0 0 35px rgba(255, 215, 0, 0.1);
        }

        /* Platform Brand Header */
        .brand-header {
            margin-bottom: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .brand-logo {
            max-height: 42px;
            max-width: 180px;
            object-contain: contain;
        }
        .brand-fallback {
            font-size: 24px;
            font-weight: 900;
            letter-spacing: 1px;
            background: linear-gradient(135deg, #ffd700, #ff8008);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Status & Code Display */
        .error-badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 16px;
            background: @yield('badge_bg', 'rgba(239, 68, 68, 0.15)');
            color: @yield('badge_color', '#f87171');
            border: 1px solid @yield('badge_border', 'rgba(239, 68, 68, 0.3)');
        }

        .error-code-glitch {
            font-size: 80px;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 12px;
            letter-spacing: -2px;
            background: @yield('code_gradient', 'linear-gradient(135deg, #ffd700 0%, #ff8008 50%, #ef4444 100%)');
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        .error-icon-visual {
            width: 72px;
            height: 72px;
            border-radius: 20px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            background: @yield('icon_bg', 'rgba(255, 215, 0, 0.1)');
            color: @yield('icon_color', '#fbbf24');
            border: 1px solid @yield('icon_border', 'rgba(255, 215, 0, 0.25)');
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }

        .error-title-bn {
            font-size: 20px;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 6px;
        }

        .error-title-en {
            font-size: 13.5px;
            font-weight: 600;
            color: #94a3b8;
            margin-bottom: 14px;
        }

        .error-description {
            font-size: 12.5px;
            color: #cbd5e1;
            line-height: 1.65;
            margin-bottom: 28px;
            padding: 0 10px;
        }

        /* Action Buttons Grid */
        .error-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 24px;
        }
        @media (min-width: 480px) {
            .error-actions {
                flex-direction: row;
                justify-content: center;
            }
        }

        .btn-primary-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 800;
            text-decoration: none;
            background: linear-gradient(135deg, #ffd700, #ff8008);
            color: #0b0f19;
            box-shadow: 0 8px 20px rgba(255, 128, 0, 0.3);
            border: none;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .btn-primary-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(255, 128, 0, 0.45);
            color: #000;
        }

        .btn-secondary-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            background: #1e293b;
            color: #e2e8f0;
            border: 1px solid #334155;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .btn-secondary-action:hover {
            background: #334155;
            color: #ffffff;
            border-color: #64748b;
        }

        /* Support Quick Footer Strip */
        .support-strip {
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            font-size: 11.5px;
            color: #94a3b8;
        }
        .support-link {
            color: #ffd700;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.2s;
        }
        .support-link:hover {
            color: #ffaa00;
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <!-- Ambient Glowing Orbs -->
    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <div class="error-card">
        <!-- Site Logo -->
        <div class="brand-header">
            @if(!empty($siteLogo))
                <a href="{{ url('/') }}">
                    <img src="{{ asset($siteLogo) }}" alt="{{ $siteName }}" class="brand-logo" onerror="this.style.display='none'; document.getElementById('errorBrandFallback').style.display='block';">
                </a>
                <span id="errorBrandFallback" class="brand-fallback" style="display:none;">{{ $siteName }}</span>
            @else
                <a href="{{ url('/') }}" style="text-decoration:none;">
                    <span class="brand-fallback">{{ $siteName }}</span>
                </a>
            @endif
        </div>

        <!-- Visual Icon -->
        <div class="error-icon-visual">
            @yield('icon', '<i class="fa-solid fa-triangle-exclamation"></i>')
        </div>

        <!-- Status Badge Pill -->
        <div>
            <div class="error-badge-pill">
                <i class="@yield('badge_icon', 'fa-solid fa-circle-exclamation')"></i>
                <span>@yield('badge_text', 'ERROR')</span>
            </div>
        </div>

        <!-- Error Code -->
        <div class="error-code-glitch">
            @yield('code', '404')
        </div>

        <!-- Titles -->
        <div class="error-title-bn">@yield('title_bn', 'পৃষ্ঠাটি খুঁজে পাওয়া যায়নি')</div>
        <div class="error-title-en">@yield('title_en', 'Page Not Found')</div>

        <!-- Description -->
        <p class="error-description">
            @yield('description', 'আপনি যে পৃষ্ঠাটি খুঁজছেন তা মুছে ফেলা হয়েছে, স্থানান্তর করা হয়েছে বা সাময়িকভাবে অনুপলব্ধ রয়েছে।')
        </p>

        <!-- Action Buttons -->
        <div class="error-actions">
            <a href="{{ url('/') }}" class="btn-primary-action">
                <i class="fa-solid fa-house"></i>
                <span>হোম পেজে ফিরে যান</span>
            </a>
            <button onclick="window.location.reload()" class="btn-secondary-action">
                <i class="fa-solid fa-rotate-right"></i>
                <span>পুনরায় চেষ্টা করুন</span>
            </button>
        </div>

        <!-- Support Strip -->
        <div class="support-strip">
            <span>সাহায্য প্রয়োজন?</span>
            <a href="{{ $liveSupport }}" target="_blank" class="support-link">
                <i class="fa-solid fa-headset"></i>
                <span>লাইভ সাপোর্ট</span>
            </a>
            <span>•</span>
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $whatsappNum) }}" target="_blank" class="support-link" style="color:#25D366;">
                <i class="fa-brands fa-whatsapp"></i>
                <span>WhatsApp</span>
            </a>
        </div>
    </div>

</body>
</html>
