<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\WithdrawController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminGameController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminAgentController;
use App\Http\Controllers\AdminRoleController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\AdminLogController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AgentAuthController;
use App\Http\Controllers\PlayerAgentRequestController;
use App\Http\Controllers\AdminMonitoringController;
use App\Http\Controllers\AdminSecurityController;
use App\Http\Controllers\AdminPromotionController;
use App\Http\Controllers\GameLaunchController;
use App\Http\Controllers\GameCallbackController;
use App\Http\Controllers\ProviderGameController;
use App\Http\Controllers\FavoriteGameController;
use App\Http\Controllers\AdminProviderController;
use App\Http\Controllers\AdminVoucherController;
use App\Http\Controllers\AdminNineWicketController;
use App\Http\Controllers\NineWicketController;
use App\Http\Controllers\ReferralPortalController;
use App\Http\Controllers\ReferralApiController;
use App\Http\Controllers\FreeSpinController;
use App\Http\Controllers\AdminFreeSpinController;
use App\Http\Controllers\AdminCashbackController;
use App\Http\Controllers\AdminNotificationController;


// Language Switcher & CSRF Token Refresh Routes
Route::get('/lang/{lang}', [HomeController::class, 'changeLanguage'])->name('lang.switch');
Route::get('/csrf-token', function () {
    $activeGuard = null;
    if (Auth::guard('admin')->check()) {
        $activeGuard = 'admin';
    } elseif (Auth::guard('agent')->check()) {
        $activeGuard = 'agent';
    } elseif (Auth::guard('player')->check() || Auth::check()) {
        $activeGuard = 'player';
    }

    return response()->json([
        'csrf_token' => csrf_token(),
        'is_authenticated' => $activeGuard !== null,
        'guard' => $activeGuard,
        'redirect_url' => null,
    ]);
})->name('csrf.token');

Route::get('/api/player/balance', function () {
    $authUser = Auth::guard('player')->user() ?? Auth::user();
    if (!$authUser) {
        return response()->json(['authenticated' => false, 'balance' => 0.00, 'formatted' => '৳ 0.00']);
    }

    // Always fetch fresh model from database to ensure real-time balance accuracy
    $player = \App\Models\Player::where('id', $authUser->id)->orWhere('username', $authUser->username)->first() ?: $authUser;
    $balance = (float)($player->balance ?? 0.00);
    $bonusBalance = (float)($player->bonus_balance ?? 0.00);
    return response()->json([
        'authenticated' => true,
        'balance' => $balance,
        'bonus_balance' => $bonusBalance,
        'formatted' => '৳ ' . number_format($balance, 2, '.', ','),
        'formatted_bonus' => '৳ ' . number_format($bonusBalance, 2, '.', ','),
    ]);
})->name('api.player.balance');

// MHPay payment webhook (signature-verified; outcome always re-verified via the gateway API)
Route::post('/api/payment/mhpay/webhook', [\App\Http\Controllers\AutoPaymentController::class, 'webhook'])->middleware('throttle:120,1')->name('payment.mhpay.webhook');

// --- PLAYER REACT FRONTEND API ROUTES ---
Route::prefix('api/player')->group(function () {
    Route::get('/init', [\App\Http\Controllers\PlayerApiController::class, 'init'])->name('api.player.init');
    Route::get('/profile', [\App\Http\Controllers\PlayerApiController::class, 'profile'])->name('api.player.profile');
    Route::get('/transactions', [\App\Http\Controllers\PlayerApiController::class, 'transactions'])->name('api.player.transactions');
    Route::get('/bet-history', [\App\Http\Controllers\PlayerApiController::class, 'betHistory'])->name('api.player.bet-history');
    Route::get('/live-bets', [\App\Http\Controllers\PlayerApiController::class, 'liveBets'])->name('api.player.live-bets');
    Route::get('/agents', [\App\Http\Controllers\PlayerApiController::class, 'activeAgents'])->name('api.player.agents');
    Route::post('/voucher/claim', [\App\Http\Controllers\ProfileController::class, 'claimVoucher'])->middleware('throttle:10,1')->name('api.player.voucher.claim');
    Route::get('/vip-cashback', [\App\Http\Controllers\PlayerApiController::class, 'vipCashback'])->name('api.player.vip-cashback');
    Route::post('/vip-cashback/claim', [\App\Http\Controllers\PlayerApiController::class, 'claimVipCashback'])->middleware('throttle:10,1')->name('api.player.vip-cashback.claim');
    Route::get('/free-spin/status', [FreeSpinController::class, 'status'])->name('api.player.free-spin.status');
    Route::post('/free-spin/spin', [FreeSpinController::class, 'spin'])->middleware('throttle:15,1')->name('api.player.free-spin.spin');
    Route::get('/free-spin/coupons', [FreeSpinController::class, 'coupons'])->name('api.player.free-spin.coupons');
    Route::get('/deposit-data', [\App\Http\Controllers\PlayerApiController::class, 'depositData'])->name('api.player.deposit-data');
    Route::post('/deposit/submit', [\App\Http\Controllers\PlayerApiController::class, 'depositSubmit'])->middleware('throttle:15,1')->name('api.player.deposit.submit');
    Route::get('/withdraw-data', [\App\Http\Controllers\PlayerApiController::class, 'withdrawData'])->name('api.player.withdraw-data');
    Route::post('/withdraw/submit', [\App\Http\Controllers\PlayerApiController::class, 'withdrawSubmit'])->middleware('throttle:10,1')->name('api.player.withdraw.submit');
    // Automatic gateway (MHPay): active only when the admin turns the manual system OFF
    Route::post('/auto-deposit/create', [\App\Http\Controllers\AutoPaymentController::class, 'createDeposit'])->middleware('throttle:10,1')->name('api.player.auto-deposit.create');
    Route::post('/auto-deposit/{reference}/reopen', [\App\Http\Controllers\AutoPaymentController::class, 'reopenDeposit'])->middleware('throttle:20,1')->where('reference', '[A-Z0-9]{8,64}')->name('api.player.auto-deposit.reopen');
    Route::post('/auto-deposit/{reference}/verify', [\App\Http\Controllers\AutoPaymentController::class, 'verifyDeposit'])->middleware('throttle:30,1')->where('reference', '[A-Z0-9]{8,64}')->name('api.player.auto-deposit.verify');
    Route::post('/auto-withdraw/submit', [\App\Http\Controllers\AutoPaymentController::class, 'submitWithdraw'])->middleware('throttle:10,1')->name('api.player.auto-withdraw.submit');
    Route::get('/promotions', [\App\Http\Controllers\PlayerApiController::class, 'promotions'])->name('api.player.promotions');
    Route::get('/captcha', [\App\Http\Controllers\PlayerApiController::class, 'captcha'])->name('api.player.captcha');
    Route::post('/login', [\App\Http\Controllers\PlayerApiController::class, 'login'])->middleware('throttle:10,1')->name('api.player.login');
    Route::post('/register', [\App\Http\Controllers\PlayerApiController::class, 'register'])->middleware('throttle:5,1')->name('api.player.register');
    Route::post('/logout', [\App\Http\Controllers\PlayerApiController::class, 'logout'])->name('api.player.logout');
    Route::post('/push-subscribe', [\App\Http\Controllers\PlayerApiController::class, 'savePushSubscription'])->name('api.player.push-subscribe');

    // Player Security: Phone OTP & Google Authenticator 2FA
    Route::get('/security/status', [\App\Http\Controllers\PlayerSecurityController::class, 'getSecurityStatus'])->name('api.player.security.status');
    Route::post('/phone/send-otp', [\App\Http\Controllers\PlayerSecurityController::class, 'sendPhoneOtp'])->middleware('throttle:5,1')->name('api.player.phone.send-otp');
    Route::post('/phone/verify-otp', [\App\Http\Controllers\PlayerSecurityController::class, 'verifyPhoneOtp'])->middleware('throttle:10,1')->name('api.player.phone.verify-otp');
    Route::post('/password-reset/send-otp', [\App\Http\Controllers\PlayerSecurityController::class, 'sendPasswordResetOtp'])->middleware('throttle:5,1')->name('api.player.password-reset.send-otp');
    Route::post('/password-reset/verify-otp', [\App\Http\Controllers\PlayerSecurityController::class, 'verifyPasswordResetOtp'])->middleware('throttle:10,1')->name('api.player.password-reset.verify-otp');
    Route::post('/password-reset/reset', [\App\Http\Controllers\PlayerSecurityController::class, 'completePasswordReset'])->middleware('throttle:5,1')->name('api.player.password-reset.reset');
    Route::post('/register/send-otp', [\App\Http\Controllers\PlayerSecurityController::class, 'sendRegistrationOtp'])->middleware('throttle:5,1')->name('api.player.register.send-otp');
    Route::post('/register/verify-otp', [\App\Http\Controllers\PlayerSecurityController::class, 'verifyRegistrationOtp'])->middleware('throttle:10,1')->name('api.player.register.verify-otp');
    Route::post('/2fa/setup', [\App\Http\Controllers\PlayerSecurityController::class, 'initTwoFactorSetup'])->name('api.player.2fa.setup');
    Route::post('/2fa/confirm', [\App\Http\Controllers\PlayerSecurityController::class, 'confirmTwoFactorSetup'])->middleware('throttle:10,1')->name('api.player.2fa.confirm');
    Route::post('/2fa/disable', [\App\Http\Controllers\PlayerSecurityController::class, 'disableTwoFactor'])->middleware('throttle:5,1')->name('api.player.2fa.disable');
    Route::post('/login/2fa', [\App\Http\Controllers\PlayerSecurityController::class, 'verifyLoginTwoFactor'])->middleware('throttle:10,1')->name('api.player.login.2fa');
});

// Mobile APK Download Route
Route::get('/download/app.apk', [\App\Http\Controllers\HomeController::class, 'downloadApp'])->name('app.download');


// 1. Public Homepage & Customer Routes (SPA Player Panel Integration)
$servePlayerSpa = function (\Illuminate\Http\Request $request) {
    $spaFile = public_path('index.html');
    if (file_exists($spaFile)) {
        $html = file_get_contents($spaFile);
        $csrfToken = csrf_token();

        // High-speed cached bootstrap injection for zero-delay instant render
        try {
            $publicData = \App\Http\Controllers\PlayerApiController::getPublicCatalogBootstrap();
            $user = null;
            $isAuth = false;
            $favoriteIds = [];

            $authUser = \Illuminate\Support\Facades\Auth::guard('player')->user() ?? \Illuminate\Support\Facades\Auth::user();
            if ($authUser) {
                // Ensure fresh model from DB so newly updated game balances are immediately reflected
                $playerModel = \App\Models\Player::where('id', $authUser->id)->orWhere('username', $authUser->username)->first() ?: $authUser;
                $wallet = method_exists($playerModel, 'wallet') ? $playerModel->wallet : null;
                $bal = (float)($playerModel->balance ?? ($wallet ? $wallet->balance : 0.00));
                $bonusBal = (float)($playerModel->bonus_balance ?? ($wallet ? $wallet->bonus_balance : 0.00));
                $playerId = !empty($playerModel?->player_id) ? $playerModel->player_id : ($authUser->player_id ?? null);
                if (empty($playerId) && $authUser->id) {
                    $playerId = 'Lak' . str_pad($authUser->id, 4, '0', STR_PAD_LEFT);
                }
                $playerId = preg_replace('/^LAK[-_]?(?=Lak)/i', '', (string)$playerId);
                $user = [
                    'id' => $authUser->id,
                    'player_id' => $playerId,
                    'name' => $authUser->name,
                    'username' => $authUser->username,
                    'phone' => $authUser->phone ?? '',
                    'email' => $authUser->email ?? '',
                    'user_type' => $authUser->user_type ?? 'player',
                    'balance' => $bal,
                    'bonus_balance' => $bonusBal,
                    'total_balance' => $bal + $bonusBal,
                    'formatted_balance' => '৳ ' . number_format($bal, 2),
                    'theme_mode' => $authUser->theme_mode ?? 'default',
                    'is_phone_verified' => ($playerModel && method_exists($playerModel, 'isPhoneVerified') && $playerModel->isPhoneVerified()) || !empty($authUser->phone_verified_at),
                ];
                $isAuth = true;
                $favoriteIds = \App\Models\PlayerGameFavorite::where('user_id', $authUser->id)->pluck('game_id')->toArray();
            }

            $bootstrapPayload = array_merge([
                'success' => true,
                'locale' => session('locale', 'bn'),
                'is_authenticated' => $isAuth,
                'user' => $user,
                'favorite_ids' => $favoriteIds,
            ], $publicData);

            $jsonBootstrap = json_encode($bootstrapPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
            $injectedScript = '<script id="app-preboot">window.__INITIAL_DATA__ = ' . $jsonBootstrap . ';</script>';

            // Dynamically apply site_name, app_url, and favicon from Admin Settings / .env across HTML title, meta tags, and JSON-LD
            $dynSiteName = e($publicData['settings']['site_name'] ?? config('app.name', 'Platform'));
            $dynAppUrl = e(rtrim((string) (config('app.url') ?: url('/')), '/'));
            $dynFavicon = trim((string) ($publicData['settings']['site_favicon'] ?? ''));
            if ($dynSiteName !== '') {
                $html = str_replace('__APP_NAME__', $dynSiteName, $html);
                $html = str_replace('__APP_NAME_UPPER__', strtoupper($dynSiteName), $html);
            }
            $html = str_replace('__APP_URL__', $dynAppUrl, $html);
            if ($dynFavicon !== '' && $dynFavicon !== '/favicon.ico') {
                $safeFav = e($dynFavicon);
                $html = str_replace('href="/favicon.ico"', 'href="' . $safeFav . '"', $html);
            }
        } catch (\Throwable $e) {
            $injectedScript = '';
        }

        $html = str_replace(
            '<meta charset="UTF-8" />',
            '<meta charset="UTF-8" />' . "\n    <meta name=\"csrf-token\" content=\"{$csrfToken}\" />\n    {$injectedScript}",
            $html
        );
        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache, private',
        ]);
    }
    return app(HomeController::class)->index($request);
};

Route::get('/', $servePlayerSpa)->name('home');
Route::get('/all-games', $servePlayerSpa)->name('all-games');
Route::get('/api/games/fetch', [HomeController::class, 'fetchApiGames'])->name('api.games.fetch');
Route::get('/home', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (Auth::guard('agent')->check() || (Auth::check() && Auth::user()->user_type === 'agent')) {
        return redirect()->route('agent.home');
    }
    return $servePlayerSpa($request);
});
Route::get('/promotions', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(PromotionController::class)->index();
})->name('promotions.index');
Route::get('/promotions-list', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(PromotionController::class)->index();
})->name('promotions');

// Default fallback 'login' route for Laravel middleware
Route::get('/login', function(\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (Auth::guard('admin')->check()) {
        return redirect()->route('admin.dashboard');
    }
    if (Auth::guard('agent')->check()) {
        return redirect()->route('agent.dashboard');
    }
    if (Auth::guard('player')->check() || Auth::check()) {
        return redirect()->route('profile.index');
    }
    if (file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return redirect()->route('home');
})->name('login');

// Public User Authentication & Registration Routes
Route::get('/register', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProfileController::class)->showRegisterForm();
})->name('register.page');
Route::post('/register', [ProfileController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');
Route::post('/profile/register', [ProfileController::class, 'register'])->middleware('throttle:5,1')->name('profile.register');
Route::post('/profile/login', [ProfileController::class, 'login'])->middleware('throttle:10,1')->name('profile.login');
Route::match(['GET', 'POST'], '/profile/logout', [ProfileController::class, 'logout'])->name('profile.logout');

// Deposit & Cashout User Routes
Route::get('/deposit', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(DepositController::class)->index($request);
})->name('deposit.index');
Route::post('/deposit/submit', [DepositController::class, 'store'])->name('deposit.store');
Route::get('/withdraw', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(WithdrawController::class)->index($request);
})->name('withdraw.index');
Route::post('/withdraw/submit', [WithdrawController::class, 'store'])->name('withdraw.store');

// Player Profile, Actions, Voucher, and Rewards Routes
Route::get('/profile', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProfileController::class)->index($request);
})->name('profile.index');
Route::post('/profile/update', [ProfileController::class, 'updateProfile'])->name('profile.update');
Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
Route::post('/profile/pin', [ProfileController::class, 'updatePin'])->middleware('throttle:5,1')->name('profile.pin');
Route::post('/profile/voucher/claim', [ProfileController::class, 'claimVoucher'])->middleware('throttle:10,1')->name('profile.voucher.claim');
Route::post('/profile/reward/claim', [ProfileController::class, 'claimReward'])->middleware('throttle:10,1')->name('profile.reward.claim');
Route::post('/profile/theme', [ProfileController::class, 'updateTheme'])->name('profile.theme');
Route::post('/banner/close', [ProfileController::class, 'closeBanner'])->name('banner.close');

// Secure Backend Game Launch & Demo Routes
Route::post('/games/{id}/launch', [GameLaunchController::class, 'launch'])->name('games.launch');
Route::get('/games/{id}/launch', [GameLaunchController::class, 'launch'])->name('games.launch.get');
Route::post('/games/{id}/demo', [GameLaunchController::class, 'demo'])->name('games.demo');
Route::get('/games/{id}/demo', [GameLaunchController::class, 'demo'])->name('games.demo.get');

// Game Favorites API Routes
Route::post('/games/{id}/favorite', [FavoriteGameController::class, 'toggle'])->name('games.favorite.toggle');
Route::get('/games/favorites', [FavoriteGameController::class, 'getFavorites'])->name('games.favorites.list');

// Provider & Category Game Pages
Route::get('/games/category/{category?}', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request);
})->name('games.category');
Route::get('/games/{category}', function (\Illuminate\Http\Request $request, $category) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, $category);
})->where('category', '^(?!launch|demo|favorites)[a-zA-Z0-9_\-]+$')->name('games.by-category');
Route::get('/slot', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'slots');
})->defaults('categoryKey', 'slots')->name('games.slot');
Route::get('/slots', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'slots');
})->defaults('categoryKey', 'slots')->name('games.slots');
Route::get('/casino', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'casino');
})->defaults('categoryKey', 'casino')->name('games.casino');
Route::get('/live', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'casino');
})->defaults('categoryKey', 'casino')->name('games.live');
Route::get('/table', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'table');
})->defaults('categoryKey', 'table')->name('games.table');
Route::get('/crash', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'crash');
})->defaults('categoryKey', 'crash')->name('games.crash');
Route::get('/sports', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'sports');
})->defaults('categoryKey', 'sports')->name('games.sports');
Route::get('/fishing', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'fishing');
})->defaults('categoryKey', 'fishing')->name('games.fishing');
Route::get('/arcade', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'arcade');
})->defaults('categoryKey', 'arcade')->name('games.arcade');
Route::get('/lottery', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, 'lottery');
})->defaults('categoryKey', 'lottery')->name('games.lottery');
Route::get('/provider/{vendor}', function (\Illuminate\Http\Request $request, $vendor) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(ProviderGameController::class)->index($request, $vendor);
})->defaults('categoryKey', 'slots')->name('games.provider');

// 9Wicket Sportsbook Player Routes
Route::get('/9wicket', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(NineWicketController::class)->index($request);
})->name('9wicket.index');
Route::get('/9wicket/history', function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    return app(NineWicketController::class)->history($request);
})->name('9wicket.history');
Route::get('/9wicket/api/transactions', [NineWicketController::class, 'getTransactions'])->name('9wicket.api.transactions');

// SoftAPI Settle & Bet Webhook Callbacks
Route::any('/api/game/callback', [GameCallbackController::class, 'handle'])->name('game.callback');
Route::any('/game/callback', [GameCallbackController::class, 'handle']);
Route::any('/notify', [GameCallbackController::class, 'handle']);

// ==========================================
// MODULE 1: SEPARATE AUTHENTICATION SYSTEM
// ==========================================

// --- A. ADMIN SYSTEM AUTHENTICATION ---
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::match(['GET', 'POST'], '/logout', [AdminAuthController::class, 'logout'])->name('logout');
});

// --- B. AGENT SYSTEM AUTHENTICATION ---
Route::prefix('agent')->name('agent.')->group(function () {
    Route::get('/login', [AgentAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AgentAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::match(['GET', 'POST'], '/logout', [AgentAuthController::class, 'logout'])->name('logout');
});

// ==========================================
// MODULE 2 & 4: INDEPENDENT PANELS & MODULES
// ==========================================

// 1. ADMIN PANEL (Protected by dedicated Admin Access Middleware)
// 1. ADMIN PANEL (Protected by dedicated Admin Access Middleware & RBAC Permission Guards)
Route::prefix('admin')->name('admin.')->middleware('admin.access')->group(function () {
    Route::post('/push-token', [AdminNotificationController::class, 'saveAdminPushToken'])->name('push.token');
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/api/top-balance-players', [AdminController::class, 'getLiveTopBalancePlayers'])->middleware('admin.permission:manage_users')->name('api.top-balance-players');

    // Category Management
    Route::middleware('admin.permission:manage_categories')->group(function () {
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories/store', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::post('/categories/{id}/update', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::post('/categories/{id}/toggle', [AdminCategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
        Route::post('/categories/{id}/restore', [AdminCategoryController::class, 'restore'])->name('categories.restore');
        Route::match(['POST', 'DELETE'], '/categories/{id}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
    });

    // Provider Management
    Route::middleware('admin.permission:manage_providers')->group(function () {
        Route::get('/providers', [AdminProviderController::class, 'index'])->name('providers.index');
        Route::post('/providers/store', [AdminProviderController::class, 'store'])->name('providers.store');
        Route::match(['GET', 'POST'], '/providers/sync-api', [AdminProviderController::class, 'syncFromApi'])->name('providers.sync-api');
        Route::post('/providers/{id}/update', [AdminProviderController::class, 'update'])->name('providers.update');
        Route::post('/providers/{id}/toggle-status', [AdminProviderController::class, 'toggleStatus'])->name('providers.toggle-status');
        Route::post('/providers/{id}/toggle-currency', [AdminProviderController::class, 'toggleCurrency'])->name('providers.toggle-currency');
        Route::match(['POST', 'DELETE'], '/providers/{id}', [AdminProviderController::class, 'destroy'])->name('providers.destroy');
    });

    // Games Suite Management
    Route::middleware('admin.permission:manage_games')->group(function () {
        Route::get('/games', [AdminGameController::class, 'index'])->name('games.index');
        Route::post('/games/store', [AdminGameController::class, 'store'])->name('games.store');
        Route::post('/games/api-config', [AdminGameController::class, 'updateApiConfig'])->name('games.api-config');
        Route::match(['GET', 'POST'], '/games/sync-api', [AdminGameController::class, 'syncApiCatalog'])->name('games.sync-api');
        Route::post('/games/sync-providers', [AdminGameController::class, 'syncProviders'])->name('games.sync-providers');
        Route::post('/games/bulk-delete', [AdminGameController::class, 'bulkDestroy'])->name('games.bulk-delete');
        Route::post('/games/search-api', [AdminGameController::class, 'searchApiGames'])->name('games.search-api');
        Route::post('/games/add-api-game', [AdminGameController::class, 'addApiGame'])->name('games.add-api-game');
        Route::post('/games/{id}/update', [AdminGameController::class, 'update'])->name('games.update');
        Route::post('/games/{id}/toggle', [AdminGameController::class, 'toggleStatus'])->name('games.toggle');
        Route::post('/games/{id}/toggle-status', [AdminGameController::class, 'toggleStatus'])->name('games.toggle-status');
        Route::post('/games/{id}/popular', [AdminGameController::class, 'togglePopular'])->name('games.toggle-popular');
        Route::post('/games/{id}/hot', [AdminGameController::class, 'toggleHot'])->name('games.toggle-hot');
        Route::post('/games/{id}/sort-order', [AdminGameController::class, 'updateSortOrder'])->name('games.update-sort-order');
        Route::post('/games/bulk-sort-order', [AdminGameController::class, 'bulkUpdateSortOrder'])->name('games.bulk-sort-order');
        Route::post('/games/{id}/restore', [AdminGameController::class, 'restore'])->name('games.restore');
        Route::match(['POST', 'DELETE'], '/games/{id}', [AdminGameController::class, 'destroy'])->name('games.destroy');
    });

    // 9Wicket Sportsbook Management
    Route::middleware('admin.permission:manage_games')->group(function () {
        Route::get('/9wicket', [AdminNineWicketController::class, 'index'])->name('9wicket.index');
        Route::get('/9wicket/transactions/{userId?}', [AdminNineWicketController::class, 'playerTransactions'])->name('9wicket.transactions');
    });

    // Media Manager
    Route::middleware('admin.permission:manage_media')->group(function () {
        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::post('/media/upload', [MediaController::class, 'upload'])->name('media.upload');
        Route::match(['POST', 'DELETE'], '/media/{id}', [MediaController::class, 'destroy'])->name('media.destroy');
    });

    // Sliders, Banners, Announcements & Promotions
    Route::middleware('admin.permission:manage_promotions')->group(function () {
        Route::get('/sliders', [AdminController::class, 'sliders'])->name('sliders');
        Route::post('/sliders/store', [AdminController::class, 'storeSlider'])->name('sliders.store');
        Route::post('/sliders/{id}/update', [AdminController::class, 'updateSlider'])->name('sliders.update');
        Route::post('/sliders/{id}/toggle', [AdminController::class, 'toggleSlider'])->name('sliders.toggle');
        Route::match(['POST', 'DELETE'], '/sliders/{id}', [AdminController::class, 'destroySlider'])->name('sliders.destroy');

        Route::post('/banners/store', [AdminController::class, 'storeBanner'])->name('banners.store');
        Route::post('/banners/{id}/update', [AdminController::class, 'updateBanner'])->name('banners.update');
        Route::post('/banners/{id}/toggle', [AdminController::class, 'toggleBanner'])->name('banners.toggle');
        Route::match(['POST', 'DELETE'], '/banners/{id}', [AdminController::class, 'destroyBanner'])->name('banners.destroy');

        Route::get('/announcements', [AdminController::class, 'announcements'])->name('announcements.index');
        Route::post('/announcements/store', [AdminController::class, 'storeAnnouncement'])->name('announcements.store');
        Route::post('/announcements/{id}/update', [AdminController::class, 'updateAnnouncement'])->name('announcements.update');
        Route::post('/announcements/{id}/toggle', [AdminController::class, 'toggleAnnouncement'])->name('announcements.toggle');
        Route::match(['POST', 'DELETE'], '/announcements/{id}', [AdminController::class, 'destroyAnnouncement'])->name('announcements.destroy');

        Route::get('/promotions', [AdminPromotionController::class, 'index'])->name('promotions.index');
        Route::post('/promotions/store', [AdminPromotionController::class, 'store'])->name('promotions.store');
        Route::post('/promotions/{id}/update', [AdminPromotionController::class, 'update'])->name('promotions.update');
        Route::post('/promotions/{id}/toggle', [AdminPromotionController::class, 'toggleStatus'])->name('promotions.toggle');
        Route::match(['POST', 'DELETE'], '/promotions/{id}', [AdminPromotionController::class, 'destroy'])->name('promotions.destroy');

        // Notice & Popup System (Push Notification & User Entry Popup)
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/update', [AdminNotificationController::class, 'update'])->name('notifications.update');
        Route::post('/notifications/toggle-pause', [AdminNotificationController::class, 'togglePause'])->name('notifications.toggle-pause');
        Route::post('/notifications/send-push', [AdminNotificationController::class, 'sendPushNotification'])->name('notifications.send-push');
        Route::post('/notifications/send-firebase-push', [AdminNotificationController::class, 'sendFirebasePush'])->name('notifications.send-firebase-push');
        // Uploads a service-account private key: settings permission, not marketing (audit 2026-12-12)
        Route::post('/notifications/save-firebase-config', [AdminNotificationController::class, 'saveFirebaseConfig'])->middleware('admin.permission:manage_settings')->name('notifications.save-firebase-config');
        Route::post('/notifications/clear-dead-subscribers', [AdminNotificationController::class, 'clearDeadSubscribers'])->name('notifications.clear-dead-subscribers');
        Route::post('/notifications/update-inapp-popup', [AdminNotificationController::class, 'updateInAppPopup'])->name('notifications.update-inapp-popup');
    });

    // Promo Voucher Management
    Route::middleware('admin.permission:manage_vouchers')->group(function () {
        Route::get('/vouchers', [AdminVoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/vouchers/store', [AdminVoucherController::class, 'store'])->name('vouchers.store');
        Route::post('/vouchers/{id}/update', [AdminVoucherController::class, 'update'])->name('vouchers.update');
        Route::post('/vouchers/{id}/toggle', [AdminVoucherController::class, 'toggleStatus'])->name('vouchers.toggle');
        Route::match(['POST', 'DELETE'], '/vouchers/{id}', [AdminVoucherController::class, 'destroy'])->name('vouchers.destroy');
        Route::get('/vouchers/claims', [AdminVoucherController::class, 'claims'])->name('vouchers.claims');
    });

    // Daily Free Spin Bonus Management
    Route::middleware('admin.permission:manage_promotions')->group(function () {
        Route::get('/free-spin', [AdminFreeSpinController::class, 'index'])->name('free-spin.index');
        Route::post('/free-spin/settings', [AdminFreeSpinController::class, 'updateSettings'])->name('free-spin.settings');
        Route::post('/free-spin/rewards/store', [AdminFreeSpinController::class, 'storeReward'])->name('free-spin.rewards.store');
        Route::post('/free-spin/rewards/{id}/update', [AdminFreeSpinController::class, 'updateReward'])->name('free-spin.rewards.update');
        Route::post('/free-spin/rewards/{id}/toggle', [AdminFreeSpinController::class, 'toggleReward'])->name('free-spin.rewards.toggle');
        Route::match(['POST', 'DELETE'], '/free-spin/rewards/{id}', [AdminFreeSpinController::class, 'destroyReward'])->name('free-spin.rewards.destroy');
        Route::get('/free-spin/logs', [AdminFreeSpinController::class, 'logs'])->name('free-spin.logs');
    });

    // VIP Cashback Management
    Route::middleware('admin.permission:manage_promotions')->group(function () {
        Route::get('/vip-cashback', [AdminCashbackController::class, 'index'])->name('vip-cashback.index');
        Route::post('/vip-cashback/settings', [AdminCashbackController::class, 'updateSettings'])->name('vip-cashback.settings');
    });

    // Users & KYC Management
    Route::middleware('admin.permission:manage_users')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users');
        Route::post('/users/store', [AdminUserController::class, 'store'])->name('users.store');
        Route::post('/users/{id}/update', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('/users/{id}/balance', [AdminUserController::class, 'adjustBalance'])->name('users.balance');
        Route::post('/users/{id}/kyc', [AdminUserController::class, 'toggleKyc'])->name('users.toggle-kyc');
        Route::post('/users/{id}/phone-verify', [AdminUserController::class, 'togglePhoneVerify'])->name('users.toggle-phone-verify');
        Route::post('/users/{id}/ban', [AdminUserController::class, 'toggleBan'])->name('users.toggle-ban');
        Route::match(['POST', 'DELETE'], '/users/{id}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{id}/login-as', [AdminUserController::class, 'loginAs'])->name('users.login-as');
        Route::get('/referrals', [AdminController::class, 'referrals'])->name('referrals');
        Route::post('/referrals/settings', [AdminController::class, 'updateReferralSettings'])->name('referrals.settings');
        Route::post('/referrals/accounts/{id}/toggle', [AdminController::class, 'toggleReferralAccountStatus'])->name('referrals.accounts.toggle');
        Route::post('/referrals/accounts/{id}/update', [AdminController::class, 'updateReferralAccount'])->name('referrals.accounts.update');
        Route::get('/referrals/accounts/{id}/users', [AdminController::class, 'getReferralAccountUsers'])->name('referrals.accounts.users');
    });

    // Agent Management
    Route::middleware('admin.permission:manage_agents')->group(function () {
        Route::get('/agents', [AdminAgentController::class, 'index'])->name('agents');
        Route::post('/agents/store', [AdminAgentController::class, 'store'])->name('agents.store');
        Route::post('/agents/{id}/update', [AdminAgentController::class, 'update'])->name('agents.update');
        Route::post('/agents/{id}/balance', [AdminAgentController::class, 'adjustBalance'])->name('agents.balance');
        Route::post('/agents/{id}/toggle', [AdminAgentController::class, 'toggleStatus'])->name('agents.toggle');
        Route::post('/agents/{id}/toggle-visibility', [AdminAgentController::class, 'toggleVisibility'])->name('agents.toggle-visibility');
        Route::post('/agents/convert-commissions', [AdminAgentController::class, 'convertCommissions'])->name('agents.convert-commissions');
        Route::post('/agents/deduct-commission', [AdminAgentController::class, 'deductCommission'])->name('agents.deduct-commission');
        Route::post('/agents/commission-settings', [AdminAgentController::class, 'updateCommissionSettings'])->name('agents.commission-settings');
        Route::post('/agents/{id}/login-as', [AdminAgentController::class, 'loginAs'])->name('agents.login-as');

        Route::get('/agent-deposits', [AdminAgentController::class, 'deposits'])->name('agent-deposits');
        Route::get('/agent-topups', [AdminAgentController::class, 'topupHistory'])->name('agent-topups');
        Route::get('/agents/financial-history', [AdminAgentController::class, 'financialHistory'])->name('agents.financial-history');
        Route::post('/agent-deposits/{id}/approve', [AdminAgentController::class, 'approveDeposit'])->name('agent-deposits.approve');
        Route::post('/agent-deposits/{id}/reject', [AdminAgentController::class, 'rejectDeposit'])->name('agent-deposits.reject');

        Route::get('/agent-payment-methods', [AdminAgentController::class, 'paymentMethods'])->name('agent-payment-methods.index');
        Route::post('/agent-payment-methods/store', [AdminAgentController::class, 'storePaymentMethod'])->name('agent-payment-methods.store');
        Route::post('/agent-payment-methods/{id}/update', [AdminAgentController::class, 'updatePaymentMethod'])->name('agent-payment-methods.update');
        Route::post('/agent-payment-methods/{id}/toggle', [AdminAgentController::class, 'togglePaymentMethod'])->name('agent-payment-methods.toggle');
        Route::match(['POST', 'DELETE'], '/agent-payment-methods/{id}', [AdminAgentController::class, 'destroyPaymentMethod'])->name('agent-payment-methods.destroy');

        Route::get('/player-agent-requests', [AdminMonitoringController::class, 'playerAgentRequests'])->name('player-agent-requests');
    });

    // Deposits Management
    Route::middleware('admin.permission:manage_deposits')->group(function () {
        Route::get('/deposits', [AdminController::class, 'deposits'])->name('deposits');
        Route::post('/deposits/{id}/approve', [AdminController::class, 'approveDeposit'])->name('deposits.approve');
        Route::post('/deposits/{id}/reject', [AdminController::class, 'rejectDeposit'])->name('deposits.reject');
        Route::post('/deposits/{id}/status', [AdminController::class, 'updateDepositStatus'])->name('deposits.status');
        Route::post('/deposits/methods/store', [AdminController::class, 'storeDepositMethod'])->name('deposits.method.store');
        Route::post('/deposits/methods/{id}/update', [AdminController::class, 'updateDepositMethod'])->name('deposits.method.update');
        Route::post('/deposits/methods/{id}/toggle', [AdminController::class, 'toggleDepositMethod'])->name('deposits.method.toggle');
        Route::match(['POST', 'DELETE'], '/deposits/methods/{id}', [AdminController::class, 'destroyDepositMethod'])->name('deposits.method.destroy');
    });

    // Withdrawals Management
    Route::middleware('admin.permission:manage_withdrawals')->group(function () {
        Route::get('/withdrawals', [AdminController::class, 'withdrawals'])->name('withdrawals');
        Route::get('/withdrawals/reports', [AdminController::class, 'withdrawReports'])->name('withdrawals.reports');
        Route::post('/withdrawals/{id}/approve', [AdminController::class, 'approveWithdrawal'])->name('withdrawals.approve');
        Route::post('/withdrawals/{id}/reject', [AdminController::class, 'rejectWithdrawal'])->name('withdrawals.reject');
        Route::post('/withdrawals/{id}/status', [AdminController::class, 'updateWithdrawalStatus'])->name('withdrawals.status');
        Route::post('/withdrawals/methods/store', [AdminController::class, 'storeWithdrawMethod'])->name('withdrawals.method.store');
        Route::post('/withdrawals/methods/{id}/update', [AdminController::class, 'updateWithdrawMethod'])->name('withdrawals.method.update');
        Route::post('/withdrawals/methods/{id}/toggle', [AdminController::class, 'toggleWithdrawMethod'])->name('withdrawals.method.toggle');
        Route::match(['POST', 'DELETE'], '/withdrawals/methods/{id}', [AdminController::class, 'destroyWithdrawMethod'])->name('withdrawals.method.destroy');
    });

    // RBAC Roles Management
    Route::middleware('admin.permission:manage_roles')->group(function () {
        Route::get('/roles', [AdminRoleController::class, 'index'])->name('roles.index');
        Route::post('/roles/store', [AdminRoleController::class, 'store'])->name('roles.store');
        Route::post('/roles/{id}/update', [AdminRoleController::class, 'update'])->name('roles.update');
        Route::match(['POST', 'DELETE'], '/roles/{id}', [AdminRoleController::class, 'destroy'])->name('roles.destroy');
    });

    // Staff Management
    Route::middleware('admin.permission:manage_staff')->group(function () {
        Route::get('/staff', [AdminStaffController::class, 'index'])->name('staff.index');
        Route::post('/staff/store', [AdminStaffController::class, 'store'])->name('staff.store');
        Route::post('/staff/{id}/update', [AdminStaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{id}/toggle', [AdminStaffController::class, 'toggleStatus'])->name('staff.toggle');
        Route::match(['POST', 'DELETE'], '/staff/{id}', [AdminStaffController::class, 'destroy'])->name('staff.destroy');
        Route::post('/staff/{id}/login-as', [AdminStaffController::class, 'loginAs'])->name('staff.login-as');
    });

    // System Audit & Activity Logs
    Route::middleware('admin.permission:manage_logs')->group(function () {
        Route::get('/logs', [AdminLogController::class, 'index'])->name('logs.index');
        Route::get('/activity-logs', [AdminMonitoringController::class, 'activityLogs'])->name('activity-logs');
    });

    // Site Settings
    Route::middleware('admin.permission:manage_settings')->group(function () {
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/pause-notification-toggle', [AdminController::class, 'togglePauseNotification'])->name('settings.pause_notification.toggle');
        Route::post('/settings/telegram-test', [AdminController::class, 'testTelegram'])->name('settings.telegram-test');
        Route::post('/settings/sms-test', [AdminController::class, 'testSms'])->name('settings.sms-test');
        Route::post('/settings/sms-balance', [AdminController::class, 'checkSmsBalance'])->name('settings.sms-balance');
        Route::get('/payment-gateway', [\App\Http\Controllers\AdminPaymentGatewayController::class, 'index'])->name('payment-gateway');
        Route::post('/payment-gateway', [\App\Http\Controllers\AdminPaymentGatewayController::class, 'update'])->name('payment-gateway.update');
        Route::post('/payment-gateway/test', [\App\Http\Controllers\AdminPaymentGatewayController::class, 'test'])->middleware('throttle:10,1')->name('payment-gateway.test');
        Route::post('/payment-gateway/transactions/{id}/recheck', [\App\Http\Controllers\AdminPaymentGatewayController::class, 'recheck'])->middleware('throttle:30,1')->whereNumber('id')->name('payment-gateway.recheck');
        Route::post('/payment-gateway/transactions/{id}/resolve', [\App\Http\Controllers\AdminPaymentGatewayController::class, 'resolveWithdraw'])->whereNumber('id')->name('payment-gateway.resolve');
    });

    // Agent Security & Risk Center
    Route::middleware('admin.permission:manage_security')->group(function () {
        Route::get('/security', [AdminSecurityController::class, 'index'])->name('security.index');
        Route::post('/security/signals/{id}/status', [AdminSecurityController::class, 'updateSignalStatus'])->name('security.signal-status');
        Route::post('/security/agents/{id}/toggle-flag', [AdminSecurityController::class, 'toggleAgentFlag'])->name('security.agent-flag');
        Route::post('/security/players/{id}/toggle-flag', [AdminSecurityController::class, 'togglePlayerFlag'])->name('security.player-flag');
    });
});

// 2. AGENT PANEL (Protected by dedicated Agent Access Middleware)
Route::prefix('agent')->name('agent.')->middleware('agent.access')->group(function () {
    Route::get('/', [AgentController::class, 'home']);
    Route::get('/home', [AgentController::class, 'home'])->name('home');
    Route::get('/recent-transactions-live', [AgentController::class, 'getLiveRecentTransactions'])->name('recent-transactions-live');
    Route::get('/dashboard', [AgentController::class, 'dashboard'])->name('dashboard');
    Route::get('/deposit', [AgentController::class, 'deposit'])->name('deposit');
    Route::post('/deposit/store', [AgentController::class, 'storeDeposit'])->name('deposit.store');
    Route::get('/balance-loads', [AgentController::class, 'balanceLoads'])->name('balance-loads');
    Route::get('/commission-history', [AgentController::class, 'commissionHistory'])->name('commission-history');
    Route::get('/profile', [AgentController::class, 'profile'])->name('profile');
    Route::post('/profile/update-password', [AgentController::class, 'updatePassword'])->name('profile.update-password');
    Route::get('/requests', [AgentController::class, 'requests'])->name('requests');
    Route::post('/requests/{id}/receive', [AgentController::class, 'receiveRequest'])->name('requests.receive');
    Route::post('/requests/{id}/approve', [AgentController::class, 'approveRequest'])->name('requests.approve');
    Route::post('/requests/{id}/reject', [AgentController::class, 'rejectRequest'])->name('requests.reject');
    Route::post('/withdraw', [AgentController::class, 'withdraw'])->name('withdraw');
    Route::get('/transactions', [AgentController::class, 'transactions'])->name('transactions');
    Route::get('/players', [AgentController::class, 'players'])->name('players');
    Route::post('/transaction', [AgentController::class, 'processTransaction'])->name('transaction');
    Route::post('/transaction/process', [AgentController::class, 'processTransaction'])->name('transaction.process');
    Route::post('/verify-player', [AgentController::class, 'verifyPlayer'])->name('verify-player');
    Route::post('/push-token', [AgentController::class, 'saveAgentPushToken'])->name('push.token');
});

// 3. PLAYER TO AGENT CASHOUT / WITHDRAW REQUESTS
Route::post('/agent/verify', [PlayerAgentRequestController::class, 'verifyAgent'])->name('agent.verify');
Route::post('/withdraw/agent-request/store', [PlayerAgentRequestController::class, 'store'])->name('agent-withdraw-request.store');
Route::post('/withdraw/agent-request/{id}/cancel', [PlayerAgentRequestController::class, 'cancel'])->name('agent-withdraw-request.cancel');

// Compatibility route aliases
Route::post('/applet/verify-agent', [PlayerAgentRequestController::class, 'verifyAgent'])->name('applet.verify-agent');
Route::post('/applet/agent-withdraw-request/store', [PlayerAgentRequestController::class, 'store'])->name('applet.agent-withdraw-request.store');
Route::post('/applet/agent-withdraw-request/{id}/cancel', [PlayerAgentRequestController::class, 'cancel'])->name('applet.agent-withdraw-request.cancel');
Route::get('/applet/dashboard', [ProfileController::class, 'index'])->name('applet.dashboard');

// ==========================================
// 4. REFERRAL PORTAL (INDEPENDENT AUTH & DASHBOARD)
// ==========================================
Route::prefix('referral')->name('referral.')->group(function () {
    Route::get('/', [ReferralPortalController::class, 'index'])->name('index');
    Route::get('/login', [ReferralPortalController::class, 'showLogin'])->name('login');
    Route::post('/login', [ReferralPortalController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::get('/register', [ReferralPortalController::class, 'showRegister'])->name('register');
    Route::post('/register', [ReferralPortalController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');
    Route::post('/logout', [ReferralPortalController::class, 'logout'])->name('logout');
    Route::get('/download/app.apk', [ReferralPortalController::class, 'downloadApp'])->name('app.download');

    Route::middleware('auth:referral')->group(function () {
        Route::get('/dashboard', [ReferralPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/earnings', [ReferralPortalController::class, 'earnings'])->name('earnings');
        Route::get('/transfer', [ReferralPortalController::class, 'transfer'])->name('transfer');
        Route::post('/transfer', [ReferralPortalController::class, 'processTransfer'])->name('transfer.submit');
        Route::match(['get', 'post'], '/search-user', [ReferralPortalController::class, 'searchUser'])->middleware('throttle:20,1')->name('search-user');
        Route::get('/players', [ReferralPortalController::class, 'players'])->name('players');
        Route::post('/link-player', [ReferralPortalController::class, 'linkPlayer'])->middleware('throttle:5,1')->name('link-player');
    });
});

// ==========================================
// 5. REFERRAL REST APIS (FOR MOBILE APPS & SPA)
// ==========================================
Route::prefix('api/referral')->name('api.referral.')->group(function () {
    Route::post('/register', [ReferralApiController::class, 'register'])->middleware('throttle:5,1')->name('register');
    Route::post('/login', [ReferralApiController::class, 'login'])->middleware('throttle:10,1')->name('login');
    Route::post('/logout', [ReferralApiController::class, 'logout'])->name('logout');

    Route::middleware('auth:referral')->group(function () {
        Route::get('/me', [ReferralApiController::class, 'me'])->name('me');
        Route::get('/dashboard', [ReferralApiController::class, 'dashboard'])->name('dashboard');
        Route::get('/commissions', [ReferralApiController::class, 'commissions'])->name('commissions');
        Route::get('/transfers', [ReferralApiController::class, 'transfers'])->name('transfers');
        Route::post('/transfer', [ReferralApiController::class, 'transfer'])->middleware('throttle:10,1')->name('transfer');
        Route::match(['get', 'post'], '/search-user', [ReferralApiController::class, 'searchUser'])->middleware('throttle:20,1')->name('search-user');
    });
});

// Fallback route for public storage assets in case public/storage symlink is absent on hosting
Route::get('/storage/{path}', function (string $path) {
    $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
    if ($cleanPath === '' || str_contains($cleanPath, '..')) {
        abort(404);
    }

    $candidates = [
        storage_path('app/public/' . $cleanPath),
        public_path('storage/' . $cleanPath),
    ];

    foreach ($candidates as $filePath) {
        if (is_file($filePath)) {
            $mime = @mime_content_type($filePath) ?: 'application/octet-stream';
            return response()->file($filePath, [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }
    }

    abort(404);
})->where('path', '.*')->name('storage.fallback');

// 6. PLAYER SPA ROUTE FALLBACK (Serves compiled React SPA for client-side player routes)
Route::fallback(function (\Illuminate\Http\Request $request) use ($servePlayerSpa) {
    if (!$request->expectsJson() && file_exists(public_path('index.html'))) {
        return $servePlayerSpa($request);
    }
    abort(404);
});
