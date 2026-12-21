<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Player;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\Announcement;
use App\Models\GameCategory;
use App\Models\Game;
use App\Models\GameProvider;
use App\Models\Banner;
use App\Models\Promotion;
use App\Models\DepositMethod;
use App\Models\DepositRequest;
use App\Models\WithdrawMethod;
use App\Models\WithdrawalRequest;
use App\Models\PlayerAgentRequest;
use App\Models\Agent;
use App\Models\UserPaymentNumber;
use App\Models\Transaction;
use App\Models\UserReward;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use App\Models\Bonus;
use App\Models\UserBonus;
use App\Models\BetRecord;
use App\Models\LiveBet;
use App\Models\Notification;
use App\Models\PlayerGameFavorite;
use App\Models\UserLoginLog;
use App\Models\ActivityLog;
use App\Services\TelegramService;
use App\Services\AgentSecurityService;
use App\Services\IdentitySecurityService;
use App\Services\VipCashbackService;
use App\Helpers\DateHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PlayerApiController extends Controller
{
    /**
     * Resolve authenticated user across 'player' and default web guards
     */
    protected function getAuthenticatedUser()
    {
        return Auth::guard('player')->user() ?? Auth::user();
    }

    /**
     * Resolve Player account
     */
    protected function resolveUser()
    {
        return $this->resolvePlayer();
    }

    /**
     * Resolve Player model
     */
    protected function resolvePlayer()
    {
        $authUser = $this->getAuthenticatedUser();
        if (!$authUser) {
            return null;
        }

        // Always query fresh model from database so live game mutations are reflected
        $player = Player::where('id', $authUser->id)->orWhere('username', $authUser->username)->first();
        if ($player) {
            return $player;
        }

        return $authUser;
    }

    /**
     * Cached public catalog bootstrap (settings, sliders, categories, games, providers, banners)
     * High-speed: cached in Redis / File cache for instant 1ms response.
     */
    public static function getPublicCatalogBootstrap()
    {
        return Cache::remember('lak44_public_catalog_bootstrap_v2', 180, function () {
            // Site Settings (DB Setting overrides .env APP_NAME)
            $siteName = Setting::get('site_name') ?: config('app.name', 'Lak44');
            $siteSettings = [
                'site_name' => $siteName,
                'site_logo' => Setting::get('site_logo') ?: '/images/logo.png',
                'site_favicon' => Setting::get('favicon') ?: Setting::get('site_favicon') ?: '/favicon.ico',
                'theme_primary' => Setting::get('theme_primary_color', '#ffd700'),
                'theme_secondary' => Setting::get('theme_secondary_color', '#ff8008'),
                'theme_bg' => Setting::get('theme_bg_color', '#070b18'),
                'theme_surface' => Setting::get('theme_surface_color', '#0f172a'),
                'theme_text' => Setting::get('theme_text_color', '#f8fafc'),
                'theme_muted' => Setting::get('theme_muted_color', '#94a3b8'),
                'theme_border' => Setting::get('theme_border_color', '#334155'),
                'theme_accent' => Setting::get('theme_accent_color', '#00ffcc'),
                'theme_default_mode' => Setting::get('theme_default_mode', 'default'),
                'live_support_url' => Setting::get('live_support_url', 'https://t.me/your_live_support_link'),
                'app_download_url' => Setting::get('app_download_url', '#'),
                'company_title_bn' => Setting::get('company_title_bn', $siteName . ' - বিশ্বমানের অনলাইন গেমিং প্ল্যাটফর্ম'),
                'company_title_en' => Setting::get('company_title_en', $siteName . ' - World-Class Online Gaming Platform'),
                'company_desc_bn' => Setting::get('company_desc_bn', ''),
                'company_desc_en' => Setting::get('company_desc_en', ''),
                'registration_sms_verification_enabled' => Setting::get('registration_sms_verification_enabled', '0') === '1',
                'sms_enabled' => Setting::get('sms_enabled', '1') !== '0',
                'entry_popup' => [
                    'enabled' => Setting::get('entry_popup_enabled', '0') === '1',
                    'type' => Setting::get('entry_popup_type', 'image'),
                    'title' => Setting::get('entry_popup_title', 'বিশেষ বিজ্ঞপ্তি / Announcement'),
                    'message' => Setting::get('entry_popup_message', ''),
                    'image' => Setting::get('entry_popup_image', ''),
                    'button_text' => Setting::get('entry_popup_button_text', 'ঠিক আছে'),
                    'link' => Setting::get('entry_popup_link', ''),
                ],
                'pause_notification' => [
                    'enabled' => Setting::get('pause_notification_enabled', '0') === '1',
                    'status' => Setting::get('pause_notification_status', 'active'),
                    'title' => Setting::get('pause_notification_title', 'জরুরি নোটিশ / Important Notice'),
                    'message' => Setting::get('pause_notification_message', ''),
                    'button_text' => Setting::get('pause_notification_button_text', 'ঠিক আছে'),
                    'link' => Setting::get('pause_notification_link', ''),
                    'updated_at' => (int) Setting::get('pause_notification_updated_at', 0),
                ],
                'firebase' => [
                    'enabled' => Setting::get('firebase_push_enabled', '1') === '1',
                    'config' => \App\Services\FirebaseService::getWebConfig(),
                    'vapid_key' => \App\Services\FirebaseService::getVapidKey(),
                ],
            ];

            // Sliders & Announcements
            $sliders = Slider::where('is_active', true)->orderBy('sort_order', 'asc')->get();
            $announcements = Announcement::where('is_active', true)->orderBy('id', 'desc')->get();

            // Game Columns
            $gameColumns = ['id', 'game_category_id', 'brand_id', 'name', 'thumbnail', 'game_code', 'is_hot', 'is_popular', 'is_featured', 'sort_order'];

            // Categories with Games
            $categories = GameCategory::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->with([
                    'games' => function ($q) use ($gameColumns) {
                        $q->where('is_active', true)
                          ->whereNotNull('game_code')
                          ->where('game_code', '!=', '')
                          ->select($gameColumns)
                          ->orderBy('is_hot', 'desc')
                          ->orderBy('sort_order', 'asc')
                          ->orderBy('id', 'desc');
                    }
                ])
                ->get()
                ->each(function ($cat) {
                    if (!empty($cat->icon)) {
                        $cat->icon = \App\Support\IconSanitizer::clean($cat->icon);
                    }
                });

            // Featured Games (All active hot/featured games, strictly ordered by custom sort_order)
            $featuredGames = Game::where('is_active', true)
                ->whereNotNull('game_code')
                ->where('game_code', '!=', '')
                ->where(function ($q) {
                    $q->where('is_hot', true)->orWhere('is_featured', true);
                })
                ->select($gameColumns)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            if ($featuredGames->count() < 4) {
                $extraGames = Game::where('is_active', true)
                    ->whereNotNull('game_code')
                    ->where('game_code', '!=', '')
                    ->whereNotIn('id', $featuredGames->pluck('id'))
                    ->select($gameColumns)
                    ->orderBy('sort_order', 'asc')
                    ->orderBy('id', 'asc')
                    ->take(8)
                    ->get();
                $featuredGames = $featuredGames->concat($extraGames);
            }

            // Popular Games (All active popular/trending games)
            $popularGames = Game::where('is_active', true)
                ->whereNotNull('game_code')
                ->where('game_code', '!=', '')
                ->where(function ($q) {
                    $q->where('is_popular', true)->orWhere('is_trending', true)->orWhere('is_hot', true);
                })
                ->select($gameColumns)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'desc')
                ->get();

            if ($popularGames->isEmpty()) {
                $popularGames = Game::where('is_active', true)
                    ->whereNotNull('game_code')
                    ->where('game_code', '!=', '')
                    ->select($gameColumns)
                    ->get();
            }

            // Providers (all active providers without currency_supported block)
            $providers = GameProvider::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->get();

            // Promotional Banners
            $sidebarBanners = Banner::where('type', 'sidebar')->where('is_active', true)->orderBy('sort_order', 'asc')->take(3)->get();
            $footerSliders = Banner::where('type', 'footer_slider')->where('is_active', true)->orderBy('sort_order', 'asc')->get();
            $referralBanner = Banner::where('type', 'referral')->where('is_active', true)->first();

            return [
                'settings' => $siteSettings,
                'sliders' => $sliders,
                'announcements' => $announcements,
                'categories' => $categories,
                'featured_games' => $featuredGames,
                'popular_games' => $popularGames,
                'providers' => $providers,
                'sidebar_banners' => $sidebarBanners,
                'footer_sliders' => $footerSliders,
                'referral_banner' => $referralBanner,
            ];
        });
    }

    /**
     * 1. GET /api/player/init
     * Returns all initial bootstrap data (cached public data merged with instant user auth status)
     */
    public function init(Request $request)
    {
        $locale = \App\Support\PlayerLang::locale();
        $user = $this->resolveUser();
        $publicData = self::getPublicCatalogBootstrap();

        // Favorite Game IDs
        $favoriteIds = [];
        if ($user) {
            $favoriteIds = PlayerGameFavorite::where('user_id', $user->id)->pluck('game_id')->toArray();
        }

        // User Data
        $userData = null;
        if ($user) {
            $playerModel = Player::where('id', $user->id)->orWhere('username', $user->username)->first() ?: $user;
            $wallet = method_exists($playerModel, 'wallet') ? $playerModel->wallet : (method_exists($user, 'wallet') ? $user->wallet : null);
            $bal = (float)($playerModel->balance ?? ($wallet ? $wallet->balance : 0.00));
            $bonusBal = (float)($playerModel->bonus_balance ?? ($wallet ? $wallet->bonus_balance : 0.00));

            $playerModel = Player::where('username', $user->username)->first();
            $withdrawableBal = $playerModel ? $playerModel->getWithdrawableBalance() : (float)$bal;
            $nonWithdrawableBal = $playerModel ? $playerModel->getNonWithdrawableBalance() : 0.00;
            $isPhoneVerified = ($playerModel && method_exists($playerModel, 'isPhoneVerified') && $playerModel->isPhoneVerified()) || !empty($user->phone_verified_at) || !empty($playerModel?->phone_verified_at);

            $cleanPlayerId = !empty($playerModel?->player_id) ? $playerModel->player_id : (!empty($user->player_id) ? $user->player_id : ('Lak' . str_pad($user->id, 4, '0', STR_PAD_LEFT)));
            $cleanPlayerId = preg_replace('/^LAK[-_]?(?=Lak)/i', '', (string)$cleanPlayerId);

            $userData = [
                'id' => $user->id,
                'player_id' => $cleanPlayerId,
                'name' => $user->name,
                'username' => $user->username,
                'phone' => $user->phone ?? '',
                'email' => $user->email ?? '',
                'user_type' => $user->user_type ?? 'player',
                'balance' => $bal,
                'withdrawable_balance' => $withdrawableBal,
                'non_withdrawable_balance' => $nonWithdrawableBal,
                'bonus_balance' => $bonusBal,
                'total_balance' => $bal + $bonusBal,
                'formatted_balance' => '৳ ' . number_format($bal, 2),
                'theme_mode' => $user->theme_mode ?? Setting::get('theme_default_mode', 'dark'),
                'is_phone_verified' => $isPhoneVerified,
                'phone_verified_at' => $user->phone_verified_at ?? $playerModel?->phone_verified_at,
            ];
        }

        return response()->json(array_merge([
            'success' => true,
            'locale' => $locale,
            'favorite_ids' => $favoriteIds,
            'user' => $userData,
            'is_authenticated' => $user !== null,
        ], $publicData));
    }

    /**
     * 2. GET /api/player/profile
     * Returns full player profile data, wallet, turnover progress, transactions, bets, referral
     */
    public function profile(Request $request)
    {
        $user = $this->resolveUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $locale = \App\Support\PlayerLang::locale();
        $playerModel = Player::where('id', $user->id)->orWhere('username', $user->username)->first() ?: $user;
        $wallet = method_exists($playerModel, 'wallet') ? $playerModel->wallet : (method_exists($user, 'wallet') ? $user->wallet : null);

        $balance = $playerModel->balance ?? ($wallet ? (float)$wallet->balance : (float)($user->balance ?? 0.00));
        $bonusBalance = $playerModel->bonus_balance ?? ($wallet ? (float)$wallet->bonus_balance : (float)($user->bonus_balance ?? 0.00));
        $totalBalance = (float)$balance + (float)$bonusBalance;

        // User & Player IDs resolution
        $canonicalUserId = $user->id;
        $userPlayerIds = [$canonicalUserId];
        $playerId = ($playerModel && $playerModel instanceof Player) ? $playerModel->id : null;

        // Turnover Calculations
        $skipTurnover = (bool) ($user->skip_turnover || ($playerModel && $playerModel->skip_turnover));

        // Required turnover: strictly all incoming funds credited to player account (deposit, agent, admin add, referral transfer, bonus, voucher)
        $incomingTypes = [
            'deposit',
            'gateway_deposit',
            'agent_deposit',
            'agent_credit',
            'topup',
            'admin_credit',
            'credit',
            'referral',
            'referral_transfer',
            'bonus',
            'voucher',
        ];

        $incomingTxTotal = (float) Transaction::where(function($q) use ($canonicalUserId, $playerId) {
            $q->where('user_id', $canonicalUserId);
            if ($playerId) {
                $q->orWhere('player_id', $playerId);
            }
        })->whereIn('type', $incomingTypes)
          ->where(function($q) {
              $q->whereNull('status')->orWhere('status', 'completed')->orWhere('status', 'approved');
          })->sum('amount');

        $depositGatewayTotal = (float) DepositRequest::where(function($q) use ($canonicalUserId, $playerId, $userPlayerIds) {
            $q->whereIn('user_id', $userPlayerIds);
            if ($playerId) {
                $q->orWhere('player_id', $playerId);
            }
        })->where('status', 'approved')->sum('amount');

        $agentTxTotal = (float) \App\Models\AgentTransaction::where('type', 'deposit')
            ->where(function($q) use ($user, $playerModel) {
                $q->where('target_user_identifier', $user->username)
                  ->orWhere('target_user_identifier', (string)$user->id);
                if ($playerModel) {
                    $q->orWhere('target_user_identifier', $playerModel->player_id);
                }
            })->sum('amount');

        $rawRequiredTurnover = max($incomingTxTotal, $depositGatewayTotal, $agentTxTotal, (float)($playerModel->total_deposited ?? 0));
        $turnoverRequired = round($rawRequiredTurnover, 2);

        // Completed turnover: strictly total bet stake/wagering placed (excluding win/loss profit calculation)
        $totalBetAmount = (float) BetRecord::where(function($q) use ($canonicalUserId, $playerId) {
            $q->where('user_id', $canonicalUserId);
            if ($playerId) {
                $q->orWhere('player_id', $playerId);
            }
        })->whereNotIn(\DB::raw('LOWER(status)'), ['refunded', 'cancelled'])->sum('amount');
        $rawCompletedTurnover = max($totalBetAmount, (float)($playerModel->current_turnover ?? 0));
        $turnoverCompleted = round($rawCompletedTurnover, 2);

        // Turnover remaining and progress percentage
        $turnoverRemaining = max(0.00, round($turnoverRequired - $turnoverCompleted, 2));
        $turnoverPercentage = $turnoverRequired > 0 ? min(100, round(($turnoverCompleted / $turnoverRequired) * 100)) : 100;

        // Referral Stats (New Dedicated Referral Architecture)
        $refAccount = null;
        if ($playerModel) {
            $refAccount = $playerModel->ownReferralAccount ?? \App\Models\ReferralAccount::where('player_id', $playerModel->id)->first();
        }
        if (!$refAccount) {
            $refAccount = \App\Models\ReferralAccount::where('username', $user->username)->first();
        }

        $referralIncome = $refAccount ? (float)$refAccount->total_earned : 0.00;
        $totalReferralsCount = $refAccount ? \App\Models\Player::where('referral_account_id', $refAccount->id)->count() : 0;
        $refTodayIncome = $refAccount ? (float)\App\Models\ReferralCommission::where('referral_account_id', $refAccount->id)->where('status', 'credited')->whereBetween('created_at', DateHelper::getBdTodayRange())->sum('commission_amount') : 0.00;
        $refMonthlyIncome = $refAccount ? (float)\App\Models\ReferralCommission::where('referral_account_id', $refAccount->id)->where('status', 'credited')->whereBetween('created_at', DateHelper::getBdThisMonthRange())->sum('commission_amount') : 0.00;
        $activeRefCode = $refAccount ? $refAccount->referral_code : null;
        $activeRefLink = $refAccount ? $refAccount->referral_link : url('/referral');

        // Totals
        $pendingWithdraw = (float) WithdrawalRequest::whereIn('user_id', $userPlayerIds)->where('status', 'pending')->sum('amount');
        $completedWithdraw = (float) WithdrawalRequest::whereIn('user_id', $userPlayerIds)->where('status', 'approved')->sum('amount');
        $totalDeposited = (float) DepositRequest::whereIn('user_id', $userPlayerIds)->where('status', 'approved')->sum('amount');

        // Daily Checkin Status
        $claimedToday = UserReward::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)->orWhere('player_id', $user->id);
        })
            ->where('reward_type', 'daily_checkin')
            ->whereBetween('created_at', DateHelper::getBdTodayRange())
            ->exists();

        $dailyBonusEnabled = Setting::get('daily_bonus_enabled', '1') === '1';
        $dailyBonusAmount = (float) Setting::get('daily_bonus_amount', '25.00');
        $dailyBonusPoints = (int) Setting::get('daily_bonus_points', '50');

        // Recent 100% Unified, Deduplicated & Live-Mapped Transaction Stream
        $transactions = $this->getUnifiedTransactions($userPlayerIds, $user, $locale);

        // Recent Bet Records (Only resolved Win/Loss records; exclude pending/launch records)
        $betRecords = BetRecord::where(function($q) use ($canonicalUserId, $playerId) {
            $q->where('user_id', $canonicalUserId);
            if ($playerId) {
                $q->orWhere('player_id', $playerId);
            }
        })
            ->whereNotIn(\DB::raw('LOWER(status)'), ['pending', 'open', 'unsettled', 'refunded'])
            ->where(function($q) {
                $q->whereIn(\DB::raw('LOWER(status)'), ['win', 'loss', 'lose', 'won', 'settled'])
                  ->orWhere('win_amount', '>', 0)
                  ->orWhere('amount', '>', 0);
            })
            ->latest()
            ->take(100)
            ->get();

        // Referral Network List (New Dedicated Referral Architecture)
        $referredUsers = $refAccount
            ? Player::where('referral_account_id', $refAccount->id)
                ->select('id', 'name', 'username', 'created_at')
                ->latest()
                ->take(20)
                ->get()
            : [];

        $cleanPlayerId = !empty($playerModel?->player_id) ? $playerModel->player_id : (!empty($user->player_id) ? $user->player_id : ('Lak' . str_pad($user->id, 4, '0', STR_PAD_LEFT)));
        $cleanPlayerId = preg_replace('/^LAK[-_]?(?=Lak)/i', '', (string)$cleanPlayerId);

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'player_id' => $cleanPlayerId,
                'name' => $user->name,
                'username' => $user->username,
                'phone' => $user->phone ?? '',
                'email' => $user->email ?? '',
                'referral_code' => $activeRefCode,
                'referral_link' => $activeRefLink,
                'has_referral_account' => (bool)$refAccount,
                'referral_portal_url' => url('/referral'),
                'has_security_pin' => !empty($user->security_pin),
                'theme_mode' => $user->theme_mode ?? Setting::get('theme_default_mode', 'dark'),
                'created_at' => $user->created_at,
                'is_phone_verified' => ($playerModel && method_exists($playerModel, 'isPhoneVerified') && $playerModel->isPhoneVerified()) || !empty($user->phone_verified_at) || !empty($playerModel?->phone_verified_at),
                'phone_verified_at' => $user->phone_verified_at ?? $playerModel?->phone_verified_at,
            ],
            'wallet' => [
                'balance' => $balance,
                'withdrawable_balance' => $playerModel ? $playerModel->getWithdrawableBalance() : (float)$balance,
                'non_withdrawable_balance' => $playerModel ? $playerModel->getNonWithdrawableBalance() : 0.00,
                'bonus_balance' => $bonusBalance,
                'total_balance' => $totalBalance,
                'referral_income' => $referralIncome,
                'total_deposited' => $totalDeposited,
                'pending_withdraw' => $pendingWithdraw,
                'completed_withdraw' => $completedWithdraw,
            ],
            'turnover' => [
                'required' => $turnoverRequired,
                'completed' => $turnoverCompleted,
                'remaining' => $turnoverRemaining,
                'percentage' => $turnoverPercentage,
                'skip_turnover' => $skipTurnover,
                'withdrawable_balance' => $playerModel ? $playerModel->getWithdrawableBalance() : (float)$balance,
                'non_withdrawable_balance' => $playerModel ? $playerModel->getNonWithdrawableBalance() : 0.00,
            ],
            'referral' => [
                'has_account' => (bool)$refAccount,
                'portal_url' => $refAccount ? url('/referral/dashboard') : url('/referral'),
                'referral_code' => $activeRefCode,
                'referral_link' => $activeRefLink,
                'today_income' => $refTodayIncome,
                'monthly_income' => $refMonthlyIncome,
                'total_income' => $referralIncome,
                'balance' => $refAccount ? (float)$refAccount->balance : 0.00,
                'total_referrals_count' => $totalReferralsCount,
                'referred_users' => $referredUsers,
            ],
            'daily_reward' => [
                'claimed_today' => $claimedToday,
                'is_enabled' => $dailyBonusEnabled,
                'amount' => $dailyBonusAmount,
                'points' => $dailyBonusPoints,
            ],
            'vip_cashback' => $playerModel ? app(VipCashbackService::class)->getPlayerSummary($playerModel) : null,
            'support' => [
                'telegram_link' => Setting::get('telegram_support_link', Setting::get('live_support_url', 'https://t.me/lak44_support')),
                'live_support_url' => Setting::get('live_support_url', 'https://t.me/lak44_support'),
            ],
            'transactions' => $transactions,
            'bet_records' => $betRecords,
        ]);
    }

    /**
     * 3. GET /api/deposit/data
     * Returns methods, categories, bonus %, timer, user deposit history
     */
    public function depositData(Request $request)
    {
        $user = $this->resolveUser();
        $methods = DepositMethod::where('is_active', true)
            ->where('id', '!=', \App\Services\MhPay\AutoPaymentService::gatewayDepositMethodId())
            ->orderBy('display_order', 'asc')->get();
        $isAutoMode = \App\Services\MhPay\MhPayConfig::depositAutomaticActive();
        if ($isAutoMode) {
            $methods = collect();
        }

        $depositBonusPercentage = (float) Setting::get('deposit_bonus_percentage', 3.0);
        $depositTimerMinutes = (int) Setting::get('deposit_timer_minutes', 5);
        $categoriesSetting = Setting::get('deposit_categories', 'Agent, Personal, Payment');
        $depositCategories = array_values(array_filter(array_map('trim', explode(',', $categoriesSetting))));
        if (empty($depositCategories)) {
            $depositCategories = ['Agent', 'Personal', 'Payment'];
        }

        $deposits = [];
        $totalDeposited = 0.00;
        $pendingDeposits = 0.00;

        if ($user) {
            $canonicalUserId = $user->id;
            $userPlayerIds = [$canonicalUserId];

            $deposits = DepositRequest::whereIn('user_id', $userPlayerIds)->with('depositMethod')->latest()->take(20)->get();
            $totalDeposited = (float) DepositRequest::whereIn('user_id', $userPlayerIds)->where('status', 'approved')->sum('amount');
            $pendingDeposits = (float) DepositRequest::whereIn('user_id', $userPlayerIds)->where('status', 'pending')->sum('amount');
        }

        $autoDepositData = null;
        if ($isAutoMode) {
            $autoService = app(\App\Services\MhPay\AutoPaymentService::class);
            $gateways = $autoService->depositGateways(true);
            $paymentTypes = $autoService->depositPaymentTypes($gateways);
            $recent = $user
                ? \App\Models\GatewayTransaction::where('player_id', $user->id)
                    ->where('type', 'deposit')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->take(5)
                    ->get([
                        'id',
                        'type',
                        'reference',
                        'amount',
                        'status',
                        'gateway_status',
                        'method_name',
                        'method_code',
                        'payment_type',
                        'gateway_id',
                        'checkout_url',
                        'payment_url',
                        'expires_at',
                        'webhook_events_count',
                        'created_at',
                    ])
                    ->map(fn (\App\Models\GatewayTransaction $tx) => [
                        'reference' => $tx->reference,
                        'amount' => $tx->amount,
                        'status' => $tx->status,
                        'gateway_status' => $tx->gateway_status,
                        'method_name' => $tx->method_name,
                        'method_code' => $tx->method_code,
                        'payment_type' => $tx->payment_type,
                        'gateway_id' => $tx->gateway_id,
                        'expires_at' => optional($tx->expires_at)->toIso8601String(),
                        'webhook_events_count' => (int) $tx->webhook_events_count,
                        'can_reopen' => $tx->canReopen(),
                        'created_at' => optional($tx->created_at)->toIso8601String(),
                    ])
                    ->values()
                : [];

            $autoDepositData = [
                'min' => \App\Services\MhPay\MhPayConfig::depositMin(),
                'max' => \App\Services\MhPay\MhPayConfig::depositMax(),
                'currency' => \App\Services\MhPay\MhPayConfig::currency(),
                'bonus_percentage' => $depositBonusPercentage,
                'gateways' => $gateways,
                'payment_types' => $paymentTypes,
                // "Recent Auto Payment": the 5 newest sessions by creation time (id breaks same-second ties)
                'recent' => $recent,
            ];
        }

        return response()->json([
            'success' => true,
            'methods' => $methods,
            'categories' => $depositCategories,
            'bonus_percentage' => $depositBonusPercentage,
            'depositBonusPercentage' => $depositBonusPercentage,
            'timer_minutes' => $depositTimerMinutes,
            'timer_seconds' => $depositTimerMinutes * 60,
            'deposits' => $deposits,
            'total_deposited' => $totalDeposited,
            'pending_deposits' => $pendingDeposits,
            'payment_mode' => $isAutoMode ? 'automatic' : 'manual',
            'auto_deposit' => $autoDepositData,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * 4. POST /api/deposit/submit
     * Submit player deposit request
     */
    public function depositSubmit(Request $request)
    {
        $user = $this->resolveUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Please login to submit deposit.'], 401);
        }

        // Automatic deposit mode active: manual deposit requests are not accepted
        if (\App\Services\MhPay\MhPayConfig::depositAutomaticActive()) {
            return response()->json(['success' => false, 'payment_mode' => 'automatic', 'message' => \App\Support\PlayerLang::pick('ম্যানুয়াল পেমেন্ট বর্তমানে বন্ধ। অনুগ্রহ করে অটোমেটিক পেমেন্ট ব্যবহার করুন।', 'Manual payment is currently disabled. Please use automatic payment.')], 403);
        }

        $request->validate([
            'deposit_method_id' => 'required|exists:deposit_methods,id',
            'amount' => 'required|numeric|min:1',
            'sender_number' => 'nullable|string|max:50',
            'transaction_id' => 'required|string|max:100|unique:deposit_requests,transaction_id',
            'reference_number' => 'nullable|string|max:100',
            'payment_screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $method = DepositMethod::where('id', $request->deposit_method_id)->where('is_active', true)->first();
        if (!$method) {
            return response()->json(['success' => false, 'message' => \App\Support\PlayerLang::pick('নির্বাচিত পেমেন্ট মেথডটি সক্রিয় নয়।', 'Selected payment method is not available.')], 422);
        }
        if ((int) $method->id === \App\Services\MhPay\AutoPaymentService::gatewayDepositMethodId()) {
            return response()->json(['success' => false, 'message' => 'This payment method cannot be used for manual deposits.'], 422);
        }
        $amount = round((float) $request->amount, 2);
        if ($amount < (float) $method->min_amount || $amount > (float) $method->max_amount) {
            return response()->json([
                'success' => false,
                'message' => \App\Support\PlayerLang::pick(
                    "পরিমাণ ৳{$method->min_amount} থেকে ৳{$method->max_amount}-এর মধ্যে হতে হবে।",
                    "Amount must be between ৳{$method->min_amount} and ৳{$method->max_amount}."
                ),
            ], 422);
        }
        $senderNumber = $request->filled('sender_number') ? trim($request->sender_number) : ($user->phone ?? null);

        if ($request->filled('sender_number')) {
            $cleanSender = preg_replace('/\D/', '', $senderNumber);
            if (str_starts_with($cleanSender, '880')) {
                $cleanSender = substr($cleanSender, 2);
            }
            $isBank = (bool) (stripos($method->name, 'bank') !== false);
            if (!$isBank && !empty($cleanSender)) {
                if (strlen($cleanSender) < 8 || strlen($cleanSender) > 18) {
                    return response()->json([
                        'success' => false,
                        'message' => \App\Support\PlayerLang::pick('প্রেরক নম্বরটি সঠিক নয়! সঠিক মোবাইল নম্বর প্রদান করুন।', 'The sender number is invalid. Please enter a valid mobile number.')
                    ], 422);
                }
            }
        }

        $chargeAmount = round(($amount * ($method->charge_percentage / 100)) + $method->charge_fixed, 2);
        $payableAmount = round($amount + $chargeAmount, 2);

        $screenshotPath = null;
        if ($request->hasFile('payment_screenshot')) {
            $file = $request->file('payment_screenshot');
            $filename = time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move(public_path('uploads/deposits'), $filename);
            $screenshotPath = 'uploads/deposits/' . $filename;
        }

        $depositTimerMinutes = (int) Setting::get('deposit_timer_minutes', 5);
        $expiresAt = now()->addMinutes(max(1, $depositTimerMinutes));

        $receiverNumber = $method->account_number ?? ($request->receiver_number ?? null);

        // All manual deposits submitted by players are admin deposits
        $source = DepositRequest::SOURCE_ADMIN;

        $playerModel = Player::where('username', $user->username)->first();

        $deposit = DepositRequest::create([
            'user_id' => $user->id,
            'player_id' => $playerModel ? $playerModel->id : null,
            'deposit_method_id' => $method->id,
            'source' => $source,
            'amount' => $amount,
            'charge_amount' => $chargeAmount,
            'payable_amount' => $payableAmount,
            'sender_number' => $senderNumber,
            'receiver_number' => $receiverNumber,
            'transaction_id' => strtoupper(trim($request->transaction_id)),
            'reference_number' => $request->reference_number,
            'payment_screenshot' => $screenshotPath,
            'expires_at' => $expiresAt,
            'status' => 'pending',
        ]);

        try {
            UserPaymentNumber::bindNumber($senderNumber, $user->id, $user->username, $method->name);
        } catch (\Exception $e) {}

        Notification::create([
            'user_id' => $user->id,
            'title' => 'Deposit Request Submitted',
            'message' => "Deposit request of ৳{$amount} via {$method->name} (TrxID: {$deposit->transaction_id}) received. Review in progress.",
            'type' => 'deposit',
        ]);

        TelegramService::sendDepositNotification($deposit);
        \App\Services\FirebaseService::sendDepositPushToAdmins($deposit);

        return response()->json([
            'success' => true,
            'message' => 'Deposit request submitted successfully! Admin will verify your Transaction ID.',
            'deposit' => $deposit,
        ]);
    }

    /**
     * 5. GET /api/withdraw/data
     * Returns withdraw methods, saved numbers, withdrawal history, agent requests
     */
    public function withdrawData(Request $request)
    {
        $user = $this->resolveUser();
        $methods = WithdrawMethod::where('is_active', true)->get();
        $isAutoMode = \App\Services\MhPay\MhPayConfig::withdrawAutomaticActive();
        $autoWithdrawMethods = [];
        if ($isAutoMode) {
            // Manual methods stay in the payload: the agent cash-out tab uses them for its limits.
            // The manual gateway form is hidden by the SPA and manual submits are rejected server-side.
            $autoWithdrawMethods = app(\App\Services\MhPay\AutoPaymentService::class)->withdrawMethods(true);
        }

        $savedNumbers = [];
        $withdrawals = [];
        $agentRequests = [];
        $pendingTotal = 0.00;
        $completedTotal = 0.00;
        $playerModel = null;

        if ($user) {
            $canonicalUserId = $user->id;
            $userPlayerIds = [$canonicalUserId];
            $playerModel = Player::where('username', $user->username)->first();
            $playerId = $playerModel ? $playerModel->id : null;

            $withdrawals = WithdrawalRequest::whereIn('user_id', $userPlayerIds)->latest()->take(20)->get();

            // Automatic (MHPay) payouts: add the live gateway stage (REVIEW / PENDING / RECEIVE / COMPLETED / REJECTED)
            $gatewayPayouts = \App\Models\GatewayTransaction::where('type', \App\Models\GatewayTransaction::TYPE_WITHDRAW)
                ->whereIn('withdrawal_request_id', $withdrawals->pluck('id'))
                ->get()
                ->keyBy('withdrawal_request_id');
            $withdrawals->each(function ($w) use ($gatewayPayouts) {
                $tx = $gatewayPayouts->get($w->id);
                $w->setAttribute('auto_status', $tx ? \App\Services\MhPay\AutoPaymentService::playerPayoutStatus($tx) : null);
            });
            $pendingTotal = (float) WithdrawalRequest::whereIn('user_id', $userPlayerIds)->where('status', 'pending')->sum('amount');
            $completedTotal = (float) WithdrawalRequest::whereIn('user_id', $userPlayerIds)->where('status', 'approved')->sum('amount');

            $agentRequests = PlayerAgentRequest::with('agent')
                ->where(function ($q) use ($playerId, $user) {
                    if ($playerId) {
                        $q->where('player_id', $playerId);
                    } else {
                        $q->whereHas('player', function ($pq) use ($user) {
                            $pq->where('username', $user->username);
                        });
                    }
                })
                ->latest()
                ->take(20)
                ->get();

            $savedNumbers = UserPaymentNumber::where('user_id', $canonicalUserId)
                ->where('is_active', true)
                ->get();
        }

        return response()->json([
            'success' => true,
            'methods' => $methods,
            'saved_numbers' => $savedNumbers,
            'withdrawals' => $withdrawals,
            'agent_requests' => $agentRequests,
            'agentRequests' => $agentRequests,
            'pending_total' => $pendingTotal,
            'completed_total' => $completedTotal,
            'withdrawable_balance' => $playerModel ? $playerModel->getWithdrawableBalance() : (float)($user ? ($user->balance ?? 0.00) : 0.00),
            'non_withdrawable_balance' => $playerModel ? $playerModel->getNonWithdrawableBalance() : 0.00,
            'total_balance' => (float)($playerModel ? $playerModel->balance : ($user ? ($user->balance ?? 0.00) : 0.00)),
            'skip_turnover' => (bool)($playerModel ? $playerModel->skip_turnover : false),
            'phone_verified' => $playerModel ? $playerModel->isPhoneVerified() : false,
            'phone' => $playerModel ? $playerModel->phone : ($user->phone ?? null),
            'payment_mode' => $isAutoMode ? 'automatic' : 'manual',
            'auto_withdraw_methods' => $autoWithdrawMethods,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * 6. POST /api/withdraw/submit
     * Submit player withdrawal request to admin gateway
     */
    public function withdrawSubmit(Request $request)
    {
        $user = $this->resolveUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Please login to withdraw.'], 401);
        }

        // Automatic withdrawal mode active: manual withdrawal requests are not accepted
        if (\App\Services\MhPay\MhPayConfig::withdrawAutomaticActive()) {
            return response()->json(['success' => false, 'payment_mode' => 'automatic', 'message' => \App\Support\PlayerLang::pick('ম্যানুয়াল পেমেন্ট বর্তমানে বন্ধ। অনুগ্রহ করে অটোমেটিক পেমেন্ট ব্যবহার করুন।', 'Manual payment is currently disabled. Please use automatic payment.')], 403);
        }

        $playerModel = Player::where('username', $user->username)->first();
        if (!$playerModel || !$playerModel->isPhoneVerified()) {
            return response()->json([
                'success' => false,
                'requires_phone_verification' => true,
                'message' => 'উইথড্র করার আগে আপনার ফোন নম্বর ভেরিফাই করা আবশ্যক। অনুগ্রহ করে আপনার প্রোফাইল বা সিকিউরিটি সেটিংস থেকে ফোন নম্বর ভেরিফাই করুন।'
            ], 403);
        }

        $request->validate([
            'payment_method' => 'required|string',
            'account_number' => 'required|string|max:50',
            'amount' => 'required|numeric|min:1',
        ]);

        $cleanNumber = preg_replace('/\D/', '', $request->account_number);
        if (str_starts_with($cleanNumber, '880')) {
            $cleanNumber = substr($cleanNumber, 2);
        }
        $isBank = (bool) (stripos($request->payment_method, 'bank') !== false);

        if (!$isBank) {
            if (strlen($cleanNumber) < 8 || strlen($cleanNumber) > 16) {
                return response()->json(['success' => false, 'message' => 'অ্যাকাউন্ট নম্বরটি সঠিক নয়! সঠিক মোবাইল নম্বর প্রদান করুন (যেমন: 01xxxxxxxxx)।'], 422);
            }
        }

        $method = WithdrawMethod::where('name', $request->payment_method)->where('is_active', true)->first();
        if (!$method) {
            // Unknown/inactive methods previously skipped min/max limits and charges
            return response()->json(['success' => false, 'message' => \App\Support\PlayerLang::pick('নির্বাচিত পেমেন্ট মেথডটি সক্রিয় নয়।', 'The selected payment method is not available.')], 422);
        }
        $amount = round((float) $request->amount, 2);
        if ($amount < $method->min_amount || $amount > $method->max_amount) {
            return response()->json(['success' => false, 'message' => "Amount must be between ৳{$method->min_amount} and ৳{$method->max_amount}."], 422);
        }
        $charge = round(($amount * ($method->charge_percentage / 100)) + $method->charge_fixed, 2);

        $netAmount = round(max(0, $amount - $charge), 2);

        $player = Player::where('username', $user->username)->first() ?? $user;
        $withdrawable = method_exists($player, 'getWithdrawableBalance') ? $player->getWithdrawableBalance() : (float)$player->balance;

        if ((float)$request->amount > $withdrawable) {
            return response()->json([
                'success' => false,
                'message' => "উইথড্র করার জন্য শুধুমাত্র বেটিং উইনিং ব্যালেন্স উত্তোলনযোগ্য। আপনার বর্তমান উত্তোলনযোগ্য ব্যালেন্স ৳" . number_format($withdrawable, 2) . "।"
            ], 422);
        }


        DB::beginTransaction();
        try {
            $playerLocked = Player::where('id', $player->id)->lockForUpdate()->firstOrFail();
            $lockedWithdrawable = $playerLocked->getWithdrawableBalance();

            if ((float)$request->amount > $lockedWithdrawable) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => "উইথড্র করার জন্য শুধুমাত্র বেটিং উইনিং ব্যালেন্স উত্তোলনযোগ্য। আপনার বর্তমান উত্তোলনযোগ্য ব্যালেন্স ৳" . number_format($lockedWithdrawable, 2) . "।"], 422);
            }

            $newBalance = max(0, round((float)$playerLocked->balance - (float)$request->amount, 2));

            $playerLocked->balance = $newBalance;
            $playerLocked->total_withdrawn = round(((float)$playerLocked->total_withdrawn) + $request->amount, 2);
            $playerLocked->deductBetWin((float)$request->amount);
            $playerLocked->non_withdrawable_balance = $playerLocked->getNonWithdrawableBalance();
            $playerLocked->save();

            $withdrawReq = WithdrawalRequest::create([
                'user_id' => $playerLocked->id,
                'player_id' => $playerLocked->id,
                'payment_method' => $request->payment_method,
                'account_number' => $request->account_number,
                'amount' => $amount,
                'charge' => $charge,
                'net_amount' => $netAmount,
                'status' => 'pending',
            ]);

            try {
                UserPaymentNumber::bindNumber($request->account_number, $user->id, $user->username, $request->payment_method);
            } catch (\Exception $e) {}

            Transaction::create([
                'user_id' => $user->id,
                'player_id' => $playerModel ? $playerModel->id : null,
                'type' => 'withdrawal',
                'amount' => $amount,
                'balance_after' => $newBalance,
                'description' => "Withdrawal request via {$request->payment_method} to {$request->account_number}",
                'reference_id' => 'WD-' . $withdrawReq->id,
                'status' => 'pending',
            ]);

            Notification::create([
                'user_id' => $user->id,
                'title' => 'Withdrawal Submitted',
                'message' => "Your withdrawal request of ৳{$request->amount} via {$request->payment_method} has been submitted for review.",
                'type' => 'withdraw',
            ]);

            DB::commit();

            TelegramService::sendWithdrawalNotification($withdrawReq);
            \App\Services\FirebaseService::sendWithdrawalPushToAdmins($withdrawReq);

            return response()->json([
                'success' => true,
                'message' => 'Withdrawal request submitted successfully and is pending admin approval.',
                'withdrawal' => $withdrawReq,
                'remaining_balance' => (float) $playerLocked->balance,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Withdrawal error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'উইথড্র আবেদন প্রক্রিয়াকরণে সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন বা সাপোর্টে যোগাযোগ করুন।'], 500);
        }
    }

    /**
     * 7. POST /api/promotions
     * Returns promotions list
     */
    public function promotions(Request $request)
    {
        $locale = \App\Support\PlayerLang::locale();
        $promotions = Promotion::where('is_active', true)->orderBy('sort_order', 'asc')->get();
        return response()->json([
            'success' => true,
            'locale' => $locale,
            'promotions' => $promotions,
        ]);
    }

    /**
     * 8. GET /api/player/captcha
     * Generates a 6-digit captcha code, saves in session and returns
     */
    public function captcha(Request $request)
    {
        $code = (string) rand(100000, 999999);
        session(['captcha_code' => $code]);
        return response()->json([
            'success' => true,
            'captcha' => $code,
        ]);
    }

    /**
     * 9. POST /api/player/login
     * JSON login endpoint
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $player = Player::where('username', $request->username)
            ->orWhere('phone', $request->username)
            ->orWhere('email', $request->username)
            ->first();

        if ($player && Hash::check($request->password, $player->password)) {
            $isPlayerActive = ($player->status === 'active') && (bool)($player->is_active ?? true);
            if (!$isPlayerActive) {
                return response()->json(['success' => false, 'message' => 'Your account has been suspended or blocked by administrator.'], 403);
            }

            // If player has Google Authenticator 2FA enabled, require 2FA challenge before issuing session
            if ($player->hasTwoFactorEnabled()) {
                $challengeToken = \Illuminate\Support\Str::random(64);
                Cache::put('2fa_challenge_' . $challengeToken, [
                    'player_id' => $player->id,
                    'remember' => $request->boolean('remember'),
                ], now()->addMinutes(5));

                return response()->json([
                    'success' => true,
                    'requires_2fa' => true,
                    'challenge_token' => $challengeToken,
                    'message' => 'Please enter the 6-digit code from your authenticator app to complete login.',
                ]);
            }

            Auth::guard('player')->login($player, $request->boolean('remember'));

            if ($request->hasSession()) {
                $request->session()->regenerate();
            }

            $player->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            UserLoginLog::create([
                'user_id' => $player->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'device' => $request->header('User-Agent'),
                'logged_in_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Logged in successfully!',
                'user' => [
                    'id' => $player->id,
                    'player_id' => $player->player_id,
                    'name' => $player->name,
                    'username' => $player->username,
                    'phone' => $player->phone,
                    'balance' => (float)$player->balance,
                ],
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid username/phone or password!'], 401);
    }

    /**
     * 10. POST /api/player/register
     * JSON register endpoint
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash:ascii|not_regex:/^[0-9]+$/|unique:players,username',
            'phone' => 'required|string|max:20|unique:players,phone',
            'email' => 'nullable|email|max:255|unique:players,email',
            'password' => 'required|string|min:6|confirmed',
            'captcha' => 'nullable|string',
            'referral_code' => 'nullable|string',
        ]);

        if (IdentitySecurityService::isUserPhoneTaken($request->phone)) {
            return response()->json(['success' => false, 'message' => 'এই ফোন নম্বর দিয়ে ইতিমধ্যে একটি একাউন্ট নিবন্ধিত রয়েছে।'], 422);
        }

        if ($request->filled('email') && IdentitySecurityService::isUserEmailTaken($request->email)) {
            return response()->json(['success' => false, 'message' => 'এই ইমেইল এড্রেস দিয়ে ইতিমধ্যে একটি একাউন্ট নিবন্ধিত রয়েছে।'], 422);
        }

        if ($request->filled('captcha')) {
            $sessCaptcha = session('captcha_code');
            if ($sessCaptcha && trim($request->captcha) !== $sessCaptcha) {
                return response()->json(['success' => false, 'message' => 'Invalid Verification CAPTCHA code!'], 422);
            }
        }

        $isSmsVerificationRequired = Setting::get('registration_sms_verification_enabled', '0') === '1';
        if ($isSmsVerificationRequired) {
            if (!$request->filled('registration_token')) {
                return response()->json([
                    'success' => false,
                    'requires_phone_verification' => true,
                    'message' => \App\Support\PlayerLang::pick('নিবন্ধনের জন্য ফোন নম্বর ভেরিফিকেশন কোড (OTP) প্রদান করা আবশ্যক।', 'A phone verification code (OTP) is required to register.')
                ], 422);
            }

            $isValid = app(\App\Services\OtpVerificationService::class)->validateAndConsumeToken(
                $request->phone,
                'registration',
                $request->registration_token
            );

            if (!$isValid) {
                return response()->json([
                    'success' => false,
                    'message' => 'ওটিপি ভেরিফিকেশন টোকেনটি সঠিক নয় অথবা এর মেয়াদ শেষ হয়ে গেছে।'
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $referrer = null;
            $referralAccountId = null;
            $refInput = trim($request->referral_code ?? session('user_ref') ?? '');

            if (!empty($refInput)) {
                // 1. Check dedicated ReferralAccount by referral_code or username
                $refAccount = \App\Models\ReferralAccount::where('referral_code', $refInput)
                    ->orWhere('username', $refInput)
                    ->first();

                if ($refAccount && $refAccount->isActive()) {
                    // Self-referral prevention
                    $isSelf = (strtolower($refAccount->username) === strtolower(trim($request->username)))
                        || (!empty($refAccount->phone) && $refAccount->phone === trim($request->phone));

                    if (!$isSelf) {
                        $referralAccountId = $refAccount->id;
                        $referrer = $refAccount->player ?? ($refAccount->player_id ? Player::find($refAccount->player_id) : null);
                    }
                }

                // 2. Fallback check Player referral_code
                if (!$referralAccountId) {
                    $playerReferrer = Player::where('referral_code', $refInput)
                        ->orWhere('username', $refInput)
                        ->first();

                    if ($playerReferrer && strtolower($playerReferrer->username) !== strtolower(trim($request->username))) {
                        $referrer = $playerReferrer;
                        if ($playerReferrer->referral_account_id) {
                            $referralAccountId = $playerReferrer->referral_account_id;
                        } elseif ($playerReferrer->ownReferralAccount) {
                            $referralAccountId = $playerReferrer->ownReferralAccount->id;
                        }
                    }
                }
            }

            $referralCode = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));

            $player = Player::create([
                'name' => $request->name,
                'username' => strtolower(trim($request->username)),
                'phone' => trim($request->phone),
                'email' => $request->filled('email') ? trim($request->email) : null,
                'password' => Hash::make($request->password),
                'user_type' => 'player',
                'status' => 'active',
                'is_active' => true,
                'balance' => 0.00,
                'bonus_balance' => 0.00,
                'currency' => Setting::get('site_currency', 'BDT'),
                'referral_code' => $referralCode,
                'referred_by' => $referrer ? $referrer->id : null,
                'referral_account_id' => $referralAccountId,
                'phone_verified_at' => $isSmsVerificationRequired ? now() : null,
                'phone_verified_number' => $isSmsVerificationRequired ? \App\Services\OtpVerificationService::cleanPhoneNumber($request->phone) : null,
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            // Automatically bind user's registered phone as authorized payment number
            try {
                UserPaymentNumber::bindNumber($player->phone, $player->id, $player->username, 'registered');
            } catch (\Exception $e) {}

            // Auto-credit registration / welcome bonus if enabled
            $rawBonusEnabled = Setting::get('register_bonus_enabled', '1');
            $regBonusEnabled = ($rawBonusEnabled === '1' || $rawBonusEnabled === 1 || $rawBonusEnabled === true || $rawBonusEnabled === 'true' || $rawBonusEnabled === 'on');
            $rawBonusAmount = Setting::get('register_bonus_amount', null);
            $regBonusAmount = ($rawBonusAmount !== null && $rawBonusAmount !== '') ? (float) $rawBonusAmount : 50.00;
            $signupBonus = Bonus::whereIn('type', ['signup', 'register', 'welcome'])->where('is_active', true)->first();

            $bonusAmountToCredit = 0.00;
            $bonusId = $signupBonus ? $signupBonus->id : null;

            if ($regBonusEnabled && $regBonusAmount > 0) {
                $bonusAmountToCredit = $regBonusAmount;
            } elseif ($signupBonus && $signupBonus->amount > 0 && $regBonusEnabled) {
                $bonusAmountToCredit = (float) $signupBonus->amount;
            }

            if ($bonusAmountToCredit > 0) {
                $rawMultiplier = Setting::get('register_bonus_turnover_multiplier', '1.00');
                $turnoverMultiplier = is_numeric($rawMultiplier) ? (float) $rawMultiplier : 1.00;
                $requiredTurnover = $turnoverMultiplier > 0 ? round($bonusAmountToCredit * $turnoverMultiplier, 2) : 0.00;

                $player->balance += $bonusAmountToCredit;
                $player->bonus_balance += $bonusAmountToCredit;
                $player->required_turnover = ((float)($player->required_turnover ?? 0)) + $requiredTurnover;
                $player->save();

                if (!$bonusId) {
                    $signupBonus = Bonus::firstOrCreate(
                        ['type' => 'signup'],
                        [
                            'name' => 'Sign Up Welcome Bonus',
                            'amount' => $bonusAmountToCredit,
                            'min_deposit' => 0.00,
                            'is_active' => true,
                        ]
                    );
                    $bonusId = $signupBonus ? $signupBonus->id : null;
                }

                UserBonus::create([
                    'user_id' => $player->id,
                    'bonus_id' => $bonusId,
                    'amount' => $bonusAmountToCredit,
                    'status' => 'claimed',
                ]);

                Transaction::create([
                    'user_id' => $player->id,
                    'player_id' => $player->id,
                    'type' => 'bonus',
                    'amount' => $bonusAmountToCredit,
                    'balance_after' => $player->balance,
                    'description' => "Welcome Registration Bonus credited (৳" . number_format($bonusAmountToCredit, 2) . ")",
                    'reference_id' => 'REG-BONUS-' . strtoupper(uniqid()),
                    'status' => 'completed',
                ]);
            }

            DB::commit();

            Auth::guard('player')->login($player);
            if ($request->hasSession()) {
                $request->session()->regenerate();
            }

            return response()->json([
                'success' => true,
                'message' => $bonusAmountToCredit > 0
                    ? 'Account registered successfully! Welcome bonus credited to your account.'
                    : 'Account registered successfully! Welcome to ' . (Setting::get('site_name') ?: config('app.name', 'Lak44')) . '.',
                'user' => [
                    'id' => $player->id,
                    'player_id' => $player->player_id,
                    'name' => $player->name,
                    'username' => $player->username,
                    'phone' => $player->phone,
                    'balance' => (float) $player->balance,
                    'bonus_balance' => (float) $player->bonus_balance,
                    'total_balance' => (float) ($player->balance + $player->bonus_balance),
                    'formatted_balance' => '৳ ' . number_format($player->balance, 2),
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Registration error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'রেজিস্ট্রেশন প্রক্রিয়ায় সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।'], 500);
        }
    }

    /**
     * 11. POST /api/player/logout
     */
    public function logout(Request $request)
    {
        Auth::guard('player')->logout();
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->forget([
                'player_id',
                'player_username',
                'phone_otp_verified',
                'impersonating',
            ]);

            // Isolated logout: only rotate session if no other portal guard (admin, agent, referral) is logged in
            $otherGuardsActive = Auth::guard('admin')->check() || Auth::guard('agent')->check() || Auth::guard('referral')->check();
            if (!$otherGuardsActive) {
                $request->session()->regenerate();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * 12. GET /api/player/transactions
     * Returns unified, deduplicated, filtered transactions
     */
    public function transactions(Request $request)
    {
        $user = $this->resolveUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $locale = \App\Support\PlayerLang::locale();
        $canonicalUserId = $user->id;
        $userPlayerIds = [$canonicalUserId];

        $allLogs = $this->getUnifiedTransactions($userPlayerIds, $user, $locale);

        $filterType = strtolower(trim($request->get('type', 'all')));
        if ($filterType !== 'all') {
            $allLogs = array_values(array_filter($allLogs, function ($item) use ($filterType) {
                $t = strtolower($item->type ?? '');
                if ($filterType === 'deposit') {
                    return in_array($t, ['deposit', 'gateway_deposit', 'agent_deposit', 'agent_credit', 'topup', 'credit', 'admin_credit']);
                }
                if ($filterType === 'withdraw') {
                    return in_array($t, ['admin_withdrawal', 'agent_withdrawal', 'withdraw', 'withdrawal', 'cashout', 'debit', 'admin_debit']);
                }
                if ($filterType === 'bonus') {
                    return in_array($t, ['bonus', 'referral', 'cashback', 'commission', 'reward', 'daily_checkin', 'claim']);
                }
                return true;
            }));
        }

        $limit = (int) $request->get('limit', 50);
        if ($limit > 0) {
            $allLogs = array_slice($allLogs, 0, $limit);
        }

        return response()->json([
            'success' => true,
            'count' => count($allLogs),
            'transactions' => $allLogs,
        ]);
    }

    /**
     * Build unified, deduplicated, 100% accurate transaction stream
     */
    protected function getUnifiedTransactions(array $userPlayerIds, $user, string $locale = 'bn'): array
    {
        $unifiedLogs = collect();
        $processedRefMap = [];
        $processedDepositIds = [];
        $processedWithdrawalIds = [];
        $processedAgentReqIds = [];

        // 1. Gateway & Admin Withdrawals
        $withdrawals = WithdrawalRequest::whereIn('user_id', $userPlayerIds)
            ->latest()
            ->get();

        foreach ($withdrawals as $wd) {
            $formattedId = 'WD-' . str_pad($wd->id, 6, '0', STR_PAD_LEFT);
            $shortId = 'WD-' . $wd->id;
            $rawStatus = strtolower(trim($wd->status ?: 'pending'));
            $methodName = $wd->payment_method ?: ($wd->method ?: 'Gateway');
            $logId = 'wd_' . $wd->id;

            $record = (object)[
                'id' => $logId,
                'source' => 'withdrawal_request',
                'type' => 'admin_withdrawal',
                'type_label' => $locale === 'bn' ? 'এডমিন উইথড্র' : 'Admin Withdrawal',
                'amount' => (float) abs($wd->amount),
                'balance_after' => null,
                'description' => ($locale === 'bn' ? "উইথড্র রিকোয়েস্ট: {$methodName}" : "Withdrawal request: {$methodName}") . ($wd->account_number ? " ({$wd->account_number})" : ''),
                'processed_by' => "Admin Gateway ({$methodName})",
                'account_number' => $wd->account_number ?: 'N/A',
                'reference_id' => $formattedId,
                'status' => $rawStatus,
                'created_at' => $wd->created_at ? $wd->created_at->toIso8601String() : null,
                'raw_timestamp' => $wd->created_at ? $wd->created_at->timestamp : 0,
            ];

            $idx = $unifiedLogs->count();
            $unifiedLogs->push($record);
            $processedWithdrawalIds[$wd->id] = $idx;
            $processedRefMap[strtolower($formattedId)] = $idx;
            $processedRefMap[strtolower($shortId)] = $idx;
            $processedRefMap['wd_' . $wd->id] = $idx;
        }

        // 2. Agent Withdrawal Requests (PlayerAgentRequest)
        $playerModel = Player::where('username', $user->username)->first();
        $playerId = $playerModel ? $playerModel->id : null;
        $agentWithdrawals = PlayerAgentRequest::with('agent')
            ->where(function($q) use ($playerId, $user) {
                if ($playerId) {
                    $q->where('player_id', $playerId);
                } else {
                    $q->whereHas('player', function($pq) use ($user) {
                        $pq->where('username', $user->username);
                    });
                }
            })
            ->latest()
            ->get();

        foreach ($agentWithdrawals as $par) {
            $refId = $par->request_number ?: ('PAR-' . str_pad($par->id, 6, '0', STR_PAD_LEFT));
            $shortId = 'PAR-' . $par->id;
            $rawStatus = strtolower(trim($par->status ?: 'pending'));

            $agentName = $par->agent ? ($par->agent->name ?? $par->agent->username) : 'Agent';
            $agentCode = $par->agent ? ($par->agent->code ?? '') : '';
            $agentLabel = $agentCode ? "{$agentName} ({$agentCode})" : $agentName;
            $methodName = $par->payment_method ?: 'Mobile Banking';
            $logId = 'par_' . $par->id;

            $record = (object)[
                'id' => $logId,
                'source' => 'agent_withdrawal_request',
                'type' => 'agent_withdrawal',
                'type_label' => $locale === 'bn' ? 'এজেন্ট উইথড্র' : 'Agent Withdrawal',
                'amount' => (float) abs($par->amount),
                'balance_after' => null,
                'description' => ($locale === 'bn' ? "এজেন্ট ক্যাশআউট: {$agentLabel} - {$methodName}" : "Agent cash-out: {$agentLabel} - {$methodName}") . ($par->account_number ? " ({$par->account_number})" : ''),
                'processed_by' => "Agent: {$agentLabel}",
                'account_number' => $par->account_number ?: 'N/A',
                'reference_id' => $refId,
                'status' => $rawStatus,
                'created_at' => $par->created_at ? $par->created_at->toIso8601String() : null,
                'raw_timestamp' => $par->created_at ? $par->created_at->timestamp : 0,
            ];

            $idx = $unifiedLogs->count();
            $unifiedLogs->push($record);
            $processedAgentReqIds[$par->id] = $idx;
            $processedRefMap[strtolower($refId)] = $idx;
            $processedRefMap[strtolower($shortId)] = $idx;
            if ($par->request_number) {
                $processedRefMap[strtolower($par->request_number)] = $idx;
            }
        }

        // 3. Gateway & Admin Deposit Requests (DepositRequest)
        $deposits = DepositRequest::whereIn('user_id', $userPlayerIds)
            ->with('depositMethod')
            ->latest()
            ->get();

        foreach ($deposits as $dep) {
            $formattedId = 'DEP-' . str_pad($dep->id, 6, '0', STR_PAD_LEFT);
            $shortId = 'DEP-' . $dep->id;
            $trxId = trim($dep->transaction_id ?? '');
            $refNum = trim($dep->reference_number ?? '');
            $rawStatus = strtolower(trim($dep->status ?: 'pending'));
            $methodName = $dep->depositMethod->name ?? ($dep->method ?? 'Gateway');
            $logId = 'dep_' . $dep->id;

            $sourceLabel = ($locale === 'bn' ? 'ম্যানুয়াল ডিপোজিট' : 'Manual Deposit');
            $processedBy = "Payment Gateway ({$methodName})";

            $record = (object)[
                'id' => $logId,
                'source' => 'deposit_request',
                'deposit_source' => 'admin',
                'type' => 'deposit',
                'type_label' => $sourceLabel,
                'amount' => (float) abs($dep->amount),
                'balance_after' => null,
                'description' => ($locale === 'bn' ? "ডিপোজিট: {$methodName}" : "Deposit: {$methodName}") . ($dep->sender_number ? " ({$dep->sender_number})" : ''),
                'processed_by' => $processedBy,
                'account_number' => $dep->sender_number ?: ($trxId ?: 'N/A'),
                'reference_id' => $trxId ?: $formattedId,
                'status' => $rawStatus,
                'created_at' => $dep->created_at ? $dep->created_at->toIso8601String() : null,
                'raw_timestamp' => $dep->created_at ? $dep->created_at->timestamp : 0,
            ];

            $idx = $unifiedLogs->count();
            $unifiedLogs->push($record);
            $processedDepositIds[$dep->id] = $idx;
            $processedRefMap[strtolower($formattedId)] = $idx;
            $processedRefMap[strtolower($shortId)] = $idx;
            if ($trxId) {
                $processedRefMap[strtolower($trxId)] = $idx;
            }
            if ($refNum) {
                $processedRefMap[strtolower($refNum)] = $idx;
            }
        }

        // 4. Raw Transactions from `transactions` table (Bonuses, Referrals, Manual Adjustments, Refunds, etc.)
        $betExcludedTypes = ['bet', 'win', 'game_bet', 'wager', 'stake', 'debit_bet', 'casino_bet', 'bet_refund', 'bet_rollback', 'bet_cancel', 'game_win', 'game_loss'];
        $rawTransactions = Transaction::where(function($q) use ($userPlayerIds, $playerId) {
                $q->whereIn('user_id', $userPlayerIds);
                if ($playerId) {
                    $q->orWhere('player_id', $playerId);
                }
            })
            ->whereNotIn('type', $betExcludedTypes)
            ->where(function($q) {
                $q->whereNull('description')
                  ->orWhere(function($sub) {
                      $sub->where('description', 'not like', '%Bet Refund%')
                          ->where('description', 'not like', '%Game Play%')
                          ->where('description', 'not like', '%Bet Cancel%')
                          ->where('description', 'not like', '%Bet Rollback%')
                          ->where('description', 'not like', '%Bet:%')
                          ->where('description', 'not like', '%(Bet:%');
                  });
            })
            ->latest()
            ->get();

        foreach ($rawTransactions as $tx) {
            $descLower = strtolower($tx->description ?? '');
            $refId = trim($tx->reference_id ?? '');
            $refKey = strtolower($refId);
            $txType = strtolower(trim($tx->type ?? 'transaction'));

            // Strictly filter out any betting, gameplay or bet refund records
            if (
                in_array($txType, $betExcludedTypes)
                || str_contains($descLower, 'bet refund')
                || str_contains($descLower, 'game play')
                || str_contains($descLower, 'bet cancel')
                || str_contains($descLower, 'bet rollback')
                || str_contains($descLower, '(bet:')
                || str_starts_with($descLower, 'bet:')
            ) {
                continue;
            }

            // Check if this transaction matches an already processed Deposit, Withdrawal or Agent Request
            $matchedIdx = null;
            if ($refKey && isset($processedRefMap[$refKey])) {
                $matchedIdx = $processedRefMap[$refKey];
            } elseif (in_array($txType, ['deposit', 'withdrawal', 'admin_withdrawal', 'agent_withdrawal'])) {
                foreach (['dep_', 'wd_', 'par_'] as $prefix) {
                    if (str_starts_with($refKey, $prefix)) {
                        $rawNum = (int) substr($refKey, strlen($prefix));
                        if ($prefix === 'dep_' && isset($processedDepositIds[$rawNum])) {
                            $matchedIdx = $processedDepositIds[$rawNum];
                        } elseif ($prefix === 'wd_' && isset($processedWithdrawalIds[$rawNum])) {
                            $matchedIdx = $processedWithdrawalIds[$rawNum];
                        } elseif ($prefix === 'par_' && isset($processedAgentReqIds[$rawNum])) {
                            $matchedIdx = $processedAgentReqIds[$rawNum];
                        }
                    }
                }
            }

            // If matched with an existing request:
            if ($matchedIdx !== null) {
                $existing = $unifiedLogs->get($matchedIdx);
                if ($existing) {
                    if ($tx->balance_after !== null) {
                        $existing->balance_after = (float) $tx->balance_after;
                    }
                    if (strtolower($tx->status) === 'completed' && in_array(strtolower($existing->status), ['approved', 'processing'])) {
                        $existing->status = 'completed';
                    }
                }
                // Skip to prevent duplicates
                continue;
            }

            // Unique independent transaction (Bonus, Reward, Refund, Referral, Manual Transfer)
            $typeLabel = ucfirst(str_replace('_', ' ', $txType));
            $processedBy = 'System';

            if (in_array($txType, ['agent_deposit', 'agent_credit'])) {
                $typeLabel = $locale === 'bn' ? 'এজেন্ট ডিপোজিট' : 'Agent Deposit';
                $processedBy = 'Agent Transfer';
            } elseif (in_array($txType, ['refund', 'refunded'])) {
                $typeLabel = $locale === 'bn' ? 'রিফান্ড' : 'Refund';
                $processedBy = 'System Refund';
            } elseif (in_array($txType, ['referral', 'referral_commission', 'commission'])) {
                $typeLabel = $locale === 'bn' ? 'রেফারেল কমিশন' : 'Referral Commission';
                $processedBy = 'Referral Program';
            } elseif (in_array($txType, ['bonus', 'reward', 'daily_checkin', 'claim', 'voucher', 'spin'])) {
                $typeLabel = $locale === 'bn' ? 'বোনাস ও রিওয়ার্ড' : 'Bonus & Reward';
                $processedBy = 'System Bonus';
            }

            // Normalize transaction status accurately (Never show 'success/completed' for refunds or rejections)
            $txStatusNormalized = strtolower($tx->status ?: 'completed');
            if ($txType === 'refund' || str_contains($descLower, 'refund')) {
                $txStatusNormalized = 'refunded';
            } elseif (str_contains($descLower, 'reject') || str_contains($descLower, 'declined')) {
                $txStatusNormalized = 'rejected';
            } elseif (str_contains($descLower, 'cancel')) {
                $txStatusNormalized = 'cancelled';
            }

            $txAccountNo = $tx->account_number ?? 'N/A';
            if (($txAccountNo === 'N/A' || empty($txAccountNo)) && preg_match('/(?:to\s+|account\s+|number\s+|\()?(01[3-9]\d{8})\b/i', $tx->description ?? '', $phoneMatch)) {
                $txAccountNo = $phoneMatch[1];
            }

            $unifiedLogs->push((object)[
                'id' => 'tx_' . $tx->id,
                'source' => 'transaction',
                'type' => $txType,
                'type_label' => $typeLabel,
                'amount' => (float) abs($tx->amount),
                'balance_after' => $tx->balance_after !== null ? (float) $tx->balance_after : null,
                'description' => $tx->description ?: $typeLabel,
                'processed_by' => $processedBy,
                'account_number' => $txAccountNo,
                'reference_id' => $refId ?: ('TRX-' . str_pad($tx->id, 6, '0', STR_PAD_LEFT)),
                'status' => $txStatusNormalized,
                'created_at' => $tx->created_at ? $tx->created_at->toIso8601String() : null,
                'raw_timestamp' => $tx->created_at ? $tx->created_at->timestamp : 0,
            ]);
        }

        // 5. Sort all logs strictly by timestamp descending (newest first)
        $sorted = $unifiedLogs->sortByDesc('raw_timestamp')->values();

        // 6. Final deduplication guarantee by unique ID & reference
        $seenIds = [];
        $finalLogs = [];
        foreach ($sorted as $log) {
            $dedupKey = $log->id . '_' . ($log->reference_id ?? '');
            if (isset($seenIds[$dedupKey])) {
                continue;
            }
            $seenIds[$dedupKey] = true;
            $finalLogs[] = $log;
        }

        return $finalLogs;
    }

    /**
     * GET /api/player/bet-history
     * Paginated player betting records (minimum 100 available)
     */
    public function betHistory(Request $request)
    {
        $user = $this->resolveUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $canonicalUserId = $user->id;
        $playerModel = Player::where('username', $user->username)->first();
        $playerId = $playerModel ? $playerModel->id : null;

        $page = max(1, (int)$request->query('page', 1));
        $perPage = min(100, max(10, (int)$request->query('per_page', 20)));

        $query = BetRecord::where(function($q) use ($canonicalUserId, $playerId) {
            $q->where('user_id', $canonicalUserId);
            if ($playerId) {
                $q->orWhere('player_id', $playerId);
            }
        })
        ->whereNotIn(\DB::raw('LOWER(status)'), ['pending', 'open', 'unsettled', 'refunded'])
        ->where(function($q) {
            $q->whereIn(\DB::raw('LOWER(status)'), ['win', 'loss', 'lose', 'won', 'settled'])
              ->orWhere('win_amount', '>', 0)
              ->orWhere('amount', '>', 0);
        })
        ->latest();

        $total = $query->count();
        $records = $query->skip(($page - 1) * $perPage)->take($perPage)->get();

        $formatted = $records->map(function ($bet) {
            $statusLower = strtolower($bet->status ?? '');
            $winAmt = (float)($bet->win_amount ?? 0);
            $betAmt = (float)($bet->amount ?? 0);
            $isWin = in_array($statusLower, ['win', 'won']) || ($winAmt > $betAmt) || ($winAmt > 0 && $betAmt === 0);
            $displayAmt = $isWin ? ($winAmt > 0 ? $winAmt : $betAmt) : $betAmt;

            return [
                'id' => $bet->id,
                'game_name' => $bet->game_name ?: 'Game',
                'amount' => $betAmt,
                'win_amount' => $winAmt,
                'display_amount' => $displayAmt,
                'status' => $bet->status,
                'result' => $isWin ? 'WIN' : 'LOSS',
                'is_win' => $isWin,
                'serial_number' => $bet->serial_number,
                'game_round' => $bet->game_round,
                'created_at' => $bet->created_at ? $bet->created_at->toIso8601String() : null,
                'formatted_time' => $bet->created_at ? $bet->created_at->format('d M Y, h:i A') : '',
            ];
        });

        return response()->json([
            'success' => true,
            'status' => 'success',
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int)ceil($total / $perPage),
            'has_more' => ($page * $perPage) < $total,
            'records' => $formatted,
            'data' => $formatted,
        ]);
    }

    /**
     * GET /api/player/live-bets
     * Fetch dedicated Live Bet history with full lifecycle status (pending, won, lost, settled, refunded)
     */
    public function liveBets(Request $request)
    {
        $user = $this->resolveUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Please login to view live bets.'], 401);
        }

        $canonicalUserId = $user->id;
        $playerModel = Player::where('username', $user->username)->first();
        $playerId = $playerModel ? $playerModel->id : null;

        $page = max(1, (int)$request->query('page', 1));
        $perPage = min(100, max(10, (int)$request->query('per_page', 20)));
        $statusFilter = $request->query('status'); // e.g. 'pending', 'won', 'lost', 'settled'

        $query = LiveBet::where(function($q) use ($canonicalUserId, $playerId) {
            if ($playerId) {
                $q->where('player_id', $playerId);
            } else {
                $q->where('user_id', $canonicalUserId);
            }
        });

        if ($statusFilter && in_array(strtolower($statusFilter), ['pending', 'won', 'lost', 'settled', 'refunded', 'cancelled'])) {
            $query->where('status', strtolower($statusFilter));
        }

        $query->latest('placed_at');

        $total = $query->count();
        $records = $query->skip(($page - 1) * $perPage)->take($perPage)->get();

        $formatted = $records->map(function ($bet) {
            $statusLower = strtolower($bet->status ?? 'pending');
            $winAmt = (float)($bet->win_amount ?? 0);
            $betAmt = (float)($bet->amount ?? 0);
            $isPending = ($statusLower === 'pending');
            $isWin = in_array($statusLower, ['win', 'won']) || ($winAmt > $betAmt);

            return [
                'id' => $bet->id,
                'game_name' => $bet->game_name ?: 'Live Game',
                'provider' => $bet->provider,
                'table_id' => $bet->table_id,
                'round_id' => $bet->round_id,
                'amount' => $betAmt,
                'win_amount' => $winAmt,
                'status' => $bet->status,
                'status_label' => match($statusLower) {
                    'pending'   => \App\Support\PlayerLang::pick('চলমান', 'Pending'),
                    default     => ucfirst($statusLower),
                },
                'is_pending' => $isPending,
                'is_win' => $isWin,
                'serial_number' => $bet->serial_number,
                'bet_id' => $bet->bet_id,
                'placed_at' => $bet->placed_at ? $bet->placed_at->toIso8601String() : null,
                'settled_at' => $bet->settled_at ? $bet->settled_at->toIso8601String() : null,
                'formatted_time' => $bet->placed_at ? $bet->placed_at->format('d M Y, h:i A') : '',
            ];
        });

        return response()->json([
            'success' => true,
            'status' => 'success',
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int)ceil($total / $perPage),
            'has_more' => ($page * $perPage) < $total,
            'records' => $formatted,
            'data' => $formatted,
        ]);
    }

    /**
     * GET /api/player/agents
     * Active approved agents list for user panel
     */
    public function activeAgents(Request $request)
    {
        $agents = Agent::where('is_active', true)
            ->where('status', 'active')
            ->where('is_flagged', false)
            ->where('is_visible_to_players', true)
            ->select(['id', 'name', 'username', 'code', 'phone', 'email'])
            ->orderBy('id', 'asc')
            ->get();

        $formatted = $agents->map(function ($agent) {
            $phone = preg_replace('/[^0-9]/', '', $agent->phone ?? '');
            $cleanPhone = $phone;
            if (str_starts_with($cleanPhone, '0')) {
                $whatsappDigits = '88' . $cleanPhone;
            } elseif (str_starts_with($cleanPhone, '880')) {
                $whatsappDigits = $cleanPhone;
            } else {
                $whatsappDigits = '880' . ltrim($cleanPhone, '0');
            }

            return [
                'id' => $agent->id,
                'name' => $agent->name,
                'code' => $agent->code,
                'phone' => $agent->phone,
                'whatsapp' => $agent->phone,
                'whatsapp_digits' => $whatsappDigits,
                'whatsapp_url' => 'https://wa.me/' . $whatsappDigits,
                'status' => 'active',
            ];
        });

        return response()->json([
            'success' => true,
            'agents' => $formatted,
        ]);
    }

    /**
     * GET /api/player/vip-cashback
     * Get player's VIP cashback summary and claim history
     */
    public function vipCashback(Request $request, VipCashbackService $cashbackService)
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $summary = $cashbackService->getPlayerSummary($player);

        return response()->json([
            'success' => true,
            'cashback' => $summary,
        ]);
    }

    /**
     * POST /api/player/vip-cashback/claim
     * Claim available VIP cashback
     */
    public function claimVipCashback(Request $request, VipCashbackService $cashbackService)
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        try {
            $result = $cashbackService->claimCashback($player, $request->ip());

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'claimed_amount' => $result['claimed_amount'],
                'new_balance' => $result['new_balance'],
                'claim_reference' => $result['claim_reference'],
                'cashback' => $cashbackService->getPlayerSummary($player),
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => \App\Support\SafeError::message($e),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('VIP Cashback Claim Error: ' . $e->getMessage(), [
                'player_id' => $player->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process cashback claim. Please try again or contact support.',
            ], 500);
        }
    }

    /**
     * Save Browser Web Push Subscription (Firebase Cloud Messaging & Web Push)
     */
    public function savePushSubscription(Request $request)
    {
        $fcmToken = $request->input('fcm_token') ?? $request->input('token') ?? $request->input('endpoint');

        if (!$fcmToken || str_starts_with((string)$fcmToken, 'http')) {
            return response()->json([
                'success' => false,
                'message' => 'Valid FCM Token is required.'
            ], 422);
        }

        $user = $this->resolveUser();
        $playerId = $user ? $user->id : null;

        $sub = \App\Services\FirebaseService::registerDeviceToken(
            $fcmToken,
            'player',
            $playerId,
            $request->userAgent(),
            $request->input('device_uuid')
        );

        if ($request->filled('keys.p256dh')) {
            $sub->p256dh = $request->input('keys.p256dh');
            $sub->auth = $request->input('keys.auth');
            $sub->save();
        }

        return response()->json([
            'success' => true,
            'message' => \App\Support\PlayerLang::pick('ডিভাইস সফলভাবে পুশ নোটিফিকেশনে নিবন্ধিত হয়েছে।', 'Push subscription registered.')
        ]);
    }
}

