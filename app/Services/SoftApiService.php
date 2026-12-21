<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GameCategory;
use App\Models\GameProvider;
use App\Models\Setting;
use App\Models\BetRecord;
use App\Models\LiveBet;
use App\Models\ProviderTransaction;
use App\Models\ActivityLog;
use App\Models\Player;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SoftApiService
{
    const DEFAULT_API_URL = '';
    const DEFAULT_CURRENCY = 'BDT';
    const DEFAULT_HOME_URL = '';

    /**
     * Fallback provider credentials from .env (never hard-code secrets in source).
     */
    public static function defaultToken(): string
    {
        return (string) config('services.softapi.token', '');
    }

    public static function defaultSecret(): string
    {
        return (string) config('services.softapi.secret', '');
    }

    /**
     * Resolve a valid, public HTTPS URL required by World Casino API for return/callback payloads.
     */
    public static function resolvePublicUrl(?string $rawUrl, ?Request $request = null, string $fallbackPath = '/'): string
    {
        $normalize = static function (?string $value): ?string {
            $val = trim((string) ($value ?? ''));
            if ($val === '') {
                return null;
            }
            if (!preg_match('#^https?://#i', $val)) {
                $val = 'https://' . ltrim($val, '/');
            }
            $val = preg_replace('#^http://#i', 'https://', $val);
            if (!filter_var($val, FILTER_VALIDATE_URL)) {
                return null;
            }
            $host = strtolower((string) parse_url($val, PHP_URL_HOST));
            if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '::1' || !str_contains($host, '.')) {
                return null;
            }
            return $val;
        };

        if ($valid = $normalize($rawUrl)) {
            return $valid;
        }

        if ($request) {
            $hostHeader = trim((string) $request->getHttpHost());
            $hostOnly = strtolower(explode(':', $hostHeader)[0]);
            if ($hostOnly !== '' && $hostOnly !== 'localhost' && $hostOnly !== '127.0.0.1' && str_contains($hostOnly, '.')) {
                $suffix = str_starts_with($fallbackPath, '/') ? $fallbackPath : ('/' . $fallbackPath);
                if ($validReq = $normalize('https://' . $hostOnly . $suffix)) {
                    return $validReq;
                }
            }
        }

        $appBase = $normalize((string) config('app.url'));
        if ($appBase) {
            $suffix = str_starts_with($fallbackPath, '/') ? $fallbackPath : ('/' . $fallbackPath);
            return rtrim($appBase, '/') . $suffix;
        }

        $suffix = str_starts_with($fallbackPath, '/') ? $fallbackPath : ('/' . $fallbackPath);
        return rtrim(self::DEFAULT_HOME_URL, '/') . $suffix;
    }

    /**
     * Get active API configuration settings.
     */
    public static function getConfig(): array
    {
        $defaultHomeUrl = (string) (config('services.softapi.home_url') ?: config('app.url', self::DEFAULT_HOME_URL));
        $homeUrl = self::resolvePublicUrl(
            Setting::get('game_provider_home_url', $defaultHomeUrl),
            app()->runningInConsole() ? null : request(),
            '/'
        );

        return [
            'api_url'     => Setting::get('game_provider_api_url', (string) config('services.softapi.api_url', self::DEFAULT_API_URL)),
            'api_token'   => (Setting::get('game_provider_api_token') ?: self::defaultToken()),
            'api_secret'  => (Setting::get('game_provider_api_secret') ?: self::defaultSecret()),
            'currency'    => Setting::get('game_provider_currency', self::DEFAULT_CURRENCY),
            'api_enabled' => Setting::get('game_provider_api_enabled', '1') === '1',
            'mock_mode'   => Setting::get('game_provider_mock_mode', '0') === '1',
            'home_url'    => $homeUrl,
        ];
    }

    /**
     * Get secure deterministic callback authentication token.
     */
    public static function getCallbackToken(): string
    {
        $config = self::getConfig();
        $token  = $config['api_token'] ?: self::defaultToken();
        $secret = $config['api_secret'] ?: self::defaultSecret();
        return substr(hash('sha256', $token . '_softapi_secure_callback_' . $secret), 0, 32);
    }

    /**
     * Encrypt plaintext array payload with 32-character Secret using AES-256-ECB with PKCS7 padding.
     */
    public static function encrypt(array $plain, string $secret32): string
    {
        $secret32 = trim($secret32);
        if (strlen($secret32) !== 32) {
            throw new \RuntimeException('API Secret must be exactly 32 characters, got ' . strlen($secret32));
        }

        $json = json_encode($plain, JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Failed to JSON encode launch payload');
        }

        $pad  = 16 - (strlen($json) % 16);
        $json .= str_repeat(chr($pad), $pad);

        $raw = openssl_encrypt($json, 'AES-256-ECB', $secret32, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING);
        if ($raw === false) {
            throw new \RuntimeException('Encryption failed: ' . openssl_error_string());
        }

        return base64_encode($raw);
    }

    /**
     * Decrypt AES-256-ECB ciphertext using 32-character Secret and parse PKCS7 unpadded JSON.
     */
    public static function decrypt(string $ciphertextBase64, string $secret32): array
    {
        $secret32 = trim($secret32);
        if (strlen($secret32) !== 32) {
            throw new \RuntimeException('API Secret must be exactly 32 characters, got ' . strlen($secret32));
        }

        // Sanitize base64 string (spaces to +, strip whitespace)
        $ciphertextBase64 = str_replace(' ', '+', trim($ciphertextBase64));

        $rawCipher = base64_decode($ciphertextBase64, true);
        if ($rawCipher === false) {
            // Fallback for non-strict base64
            $rawCipher = base64_decode($ciphertextBase64);
        }

        if ($rawCipher === false || $rawCipher === '') {
            throw new \RuntimeException('Invalid base64 ciphertext');
        }

        $decrypted = openssl_decrypt($rawCipher, 'AES-256-ECB', $secret32, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING);
        if ($decrypted === false) {
            throw new \RuntimeException('Decryption failed: ' . openssl_error_string());
        }

        // Remove PKCS7 padding safely
        $pad = ord(substr($decrypted, -1));
        if ($pad >= 1 && $pad <= 16) {
            $paddingBytes = substr($decrypted, -$pad);
            if ($paddingBytes === str_repeat(chr($pad), $pad)) {
                $decrypted = substr($decrypted, 0, -$pad);
            }
        }

        // Remove UTF-8 BOM if present
        $decrypted = preg_replace('/^\xEF\xBB\xBF/', '', trim($decrypted));

        $data = json_decode($decrypted, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Decrypted content is not valid JSON');
        }

        return $data;
    }

    /**
     * Launch Game (Real Play or Free Demo).
     */
    public static function launch(Game $game, $player, ?Request $request = null, bool $demo = false): array
    {
        $request = $request ?? request();
        $refId = 'GL-' . strtoupper(Str::random(10));
        $config = self::getConfig();

        // 1. Player Verification (for Real & Demo Play)
        if ($player) {
            $username = $player->username ?? null;
            $userRecord = ($player instanceof User) ? $player : User::where('username', $username)->first();
            $playerRecord = ($player instanceof Player) ? $player : Player::where('username', $username)->first();

            $isUserActive = $userRecord ? (($userRecord->status ?? 'active') === 'active' && ($userRecord->is_active ?? true)) : true;
            $isPlayerActive = $playerRecord ? (($playerRecord->status ?? 'active') === 'active' && ($playerRecord->is_active ?? true)) : true;

            if (!$isUserActive || !$isPlayerActive) {
                return [
                    'success' => false,
                    'message' => 'Your player account is inactive or suspended. Please contact support.',
                    'code' => 'ACCOUNT_INACTIVE',
                ];
            }
        } elseif (!$demo) {
            return [
                'success' => false,
                'message' => 'User must be authenticated to play for real money.',
                'code' => 'UNAUTHENTICATED',
            ];
        }

        // 2. Game Validation
        if (!$game->is_active) {
            self::logLaunchAttempt($game, $player, 'failed', $refId, 'Game is currently inactive/maintenance.');
            return [
                'success' => false,
                'message' => 'This game is currently undergoing maintenance. Please try another game.',
                'code' => 'GAME_INACTIVE',
            ];
        }

        $gameUid = trim((string)($game->game_uid ?: $game->game_code ?: $game->id));

        // 3. Demo / Free Play Mode
        if ($demo) {
            return self::launchDemo($game, $gameUid, $player, $refId);
        }

        // 4. Deposit Obligation Check (check both Player and User IDs + total_deposited)
        $playerRecord = ($player instanceof Player) ? $player : ($player->username ? Player::where('username', $player->username)->first() : null);
        $userRecord = ($player instanceof User) ? $player : ($player->username ? User::where('username', $player->username)->first() : null);
        $canPlayWithoutDeposit = (bool) ($player->allow_play_without_deposit ?? false)
            || (bool) ($playerRecord->allow_play_without_deposit ?? false)
            || (bool) ($userRecord->allow_play_without_deposit ?? false);

        if (!$canPlayWithoutDeposit) {
            $candidateUserIds = array_values(array_unique(array_filter([
                $player->id ?? null,
                $playerRecord->id ?? null,
                $userRecord->id ?? null,
            ])));

            $approvedDepositCount = !empty($candidateUserIds)
                ? \App\Models\DepositRequest::whereIn('user_id', $candidateUserIds)->where('status', 'approved')->count()
                : 0;

            $totalDeposited = max(
                (float) ($playerRecord->total_deposited ?? 0),
                (float) ($player->total_deposited ?? 0),
                (float) (method_exists($player, 'wallet') && $player->wallet ? $player->wallet->total_deposited : 0),
                (float) ($userRecord && method_exists($userRecord, 'wallet') && $userRecord->wallet ? $userRecord->wallet->total_deposited : 0)
            );

            $hasAgentDeposit = !empty($player->username)
                && \App\Models\AgentTransaction::where('target_user_identifier', $player->username)->where('type', 'deposit')->exists();

            if ($approvedDepositCount === 0 && $totalDeposited <= 0 && !$hasAgentDeposit) {
                self::logLaunchAttempt($game, $player, 'failed', $refId, 'Deposit required before playing games.');
                return [
                    'success' => false,
                    'require_deposit' => true,
                    'deposit_url' => route('deposit.index'),
                    'message' => 'গেম খেলতে হলে আপনাকে প্রথমে ডিপোজিট সম্পন্ন করতে হবে।',
                    'code' => 'DEPOSIT_REQUIRED',
                ];
            }
        }

        // 5. API Enabled Check
        if (!$config['api_enabled']) {
            self::logLaunchAttempt($game, $player, 'failed', $refId, 'Game API is disabled in system settings.');
            return [
                'success' => false,
                'message' => 'Game server connectivity is temporarily disabled.',
                'code' => 'API_DISABLED',
            ];
        }

        // 6. Player Balance and Session Attributes (canonical balance lives on Player; fallback to User / Wallet)
        if (!$userRecord && !empty($player->username)) {
            try {
                $userRecord = User::firstOrCreate(
                    ['username' => $player->username],
                    [
                        'name' => $player->name ?? $player->username,
                        'phone' => $player->phone ?: ('01' . str_pad((string) ($player->id ?? random_int(100000000, 999999999)), 9, '0', STR_PAD_LEFT)),
                        'email' => $player->email,
                        'password' => $player->password ?? bcrypt(Str::random(24)),
                        'user_type' => 'player',
                        'status' => 'active',
                        'is_active' => true,
                    ]
                );
            } catch (\Throwable $syncEx) {
                Log::warning('SoftAPI launch User sync fallback: ' . $syncEx->getMessage());
            }
        }

        if ($playerRecord !== null && isset($playerRecord->balance)) {
            $balance = (float) $playerRecord->balance;
        } elseif (isset($player->balance)) {
            $balance = (float) $player->balance;
        } elseif ($userRecord && $userRecord->wallet) {
            $balance = (float) $userRecord->wallet->balance;
        } else {
            $balance = 0.00;
        }

        $userId = (int) ($userRecord ? $userRecord->id : ($playerRecord ? $playerRecord->id : $player->id));
        $currencyCode = $config['currency'] ?: 'BDT';
        $language = 'en';

        // 7. Resolve Return and Callback URLs (Provider requires valid public HTTPS domain URL)
        $returnUrl = self::resolvePublicUrl($config['home_url'] ?? '', $request, '/');

        $callbackToken = self::getCallbackToken();
        $rawCallbackUrl = route('game.callback', ['token' => $callbackToken]);
        $callbackUrl = self::resolvePublicUrl($rawCallbackUrl, $request, '/api/game/callback?token=' . urlencode($callbackToken));

        // Record active session for player and game to verify incoming callbacks
        Cache::put("softapi_active_user_{$userId}", now()->timestamp, now()->addHours(12));
        Cache::put("softapi_active_session_{$userId}_{$gameUid}", now()->timestamp, now()->addHours(12));

        // 8. Build Payload according to API Docs
        $plainPayload = [
            'user_id'       => $userId,
            'balance'       => $balance,
            'game_uid'      => (string) $gameUid,
            'token'         => $config['api_token'],
            'timestamp'     => (int) round(microtime(true) * 1000),
            'return'        => $returnUrl,
            'callback'      => $callbackUrl,
            'currency_code' => $currencyCode,
            'language'      => $language,
        ];

        // 8b. Mock Mode Check (Offline / Automated Testing)
        if (!empty($config['mock_mode'])) {
            $mockUrl = rtrim((string) config('app.url', ''), '/') . "/mock-game/launcher?game={$gameUid}&token=" . md5($refId);
            self::logLaunchAttempt($game, $player, 'success', $refId, "Mock Launch URL generated for Game {$game->name} ({$gameUid})", $mockUrl);

            return [
                'success' => true,
                'message' => 'Launch URL generated successfully.',
                'launchUrl' => $mockUrl,
                'game' => [
                    'id' => $game->id,
                    'name' => $game->name,
                    'code' => $gameUid,
                ],
                'reference_id' => $refId,
            ];
        }

        // 9. Execute Real Launch Request
        if (empty($config['api_token']) || strlen(trim((string) $config['api_secret'])) !== 32) {
            self::logLaunchAttempt($game, $player, 'failed', $refId, 'Game provider API credentials are missing or invalid.');
            return [
                'success' => false,
                'message' => 'Game server credentials are not properly configured. Please contact support.',
                'code' => 'API_NOT_CONFIGURED',
            ];
        }

        try {
            $encryptedPayload = self::encrypt($plainPayload, $config['api_secret']);

            $postData = [
                'token'   => $config['api_token'],
                'payload' => $encryptedPayload,
            ];

            $response = Http::timeout(25)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ])
                ->post($config['api_url'], $postData);

            $resBody = $response->json();
            $httpStatus = $response->status();

            if ($response->successful() && is_array($resBody) && isset($resBody['code']) && (int)$resBody['code'] === 0 && !empty($resBody['data']['url'])) {
                $launchUrl = $resBody['data']['url'];

                self::logLaunchAttempt($game, $player, 'success', $refId, "Launch URL generated for Game {$game->name} ({$gameUid})", $launchUrl);

                return [
                    'success' => true,
                    'message' => 'Game launched successfully.',
                    'launchUrl' => $launchUrl,
                    'game' => [
                        'id' => $game->id,
                        'name' => $game->name,
                        'code' => $gameUid,
                    ],
                    'reference_id' => $refId,
                ];
            }

            // Handle API Errors gracefully (including HTTP 429 or non-2xx JSON errors)
            $errorMsg = is_array($resBody)
                ? ($resBody['msg'] ?? ($resBody['message'] ?? 'Unable to launch game from provider.'))
                : ($httpStatus === 429 ? 'Provider rate limit exceeded. Please try again shortly.' : 'Unable to launch game from provider.');
            $safeMsg = self::sanitizeError($errorMsg);

            Log::warning("SoftAPI Game Launch Error: [HTTP {$httpStatus}] " . (is_array($resBody) ? json_encode($resBody) : substr($response->body(), 0, 300)));
            self::logLaunchAttempt($game, $player, 'failed', $refId, "Provider Error: {$errorMsg}");

            return [
                'success' => false,
                'message' => $safeMsg,
                'code' => $httpStatus === 429 ? 'RATE_LIMITED' : 'PROVIDER_ERROR',
                'raw_error' => config('app.debug') ? $errorMsg : null,
            ];

        } catch (\Exception $e) {
            Log::error("SoftAPI Launch Exception: " . $e->getMessage());
            self::logLaunchAttempt($game, $player, 'failed', $refId, "Exception: " . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to launch game at this moment. Please try again in a few moments.',
                'code' => 'LAUNCH_EXCEPTION',
            ];
        }
    }

    /**
     * Launch Demo / Trial Mode.
     */
    public static function launchDemo(Game $game, string $gameUid, $player = null, string $refId = ''): array
    {
        $config = self::getConfig();

        if (!$config['api_enabled']) {
            return [
                'success' => false,
                'message' => 'Game server connectivity is temporarily disabled.',
                'code' => 'API_DISABLED',
            ];
        }

        if (!empty($config['mock_mode'])) {
            $mockUrl = rtrim((string) config('app.url', ''), '/') . "/mock-game/demo?game={$gameUid}&token=" . md5($refId ?: uniqid('', true));
            if ($player) {
                self::logLaunchAttempt($game, $player, 'success', $refId, "Mock Demo URL generated for {$game->name}", $mockUrl);
            }
            return [
                'success' => true,
                'message' => 'Demo game launched successfully.',
                'launchUrl' => $mockUrl,
                'is_demo' => true,
            ];
        }

        if (empty($config['api_token'])) {
            return [
                'success' => false,
                'message' => 'Demo mode unavailable: API token is not configured.',
                'code' => 'API_NOT_CONFIGURED',
            ];
        }

        try {
            $demoUrl = rtrim($config['api_url'], '/') . '/demo?token=' . urlencode($config['api_token']) . '&game_uid=' . urlencode($gameUid);

            $response = Http::timeout(15)->get($demoUrl);
            $body = trim($response->body());

            if ($response->successful() && (str_starts_with($body, 'http://') || str_starts_with($body, 'https://'))) {
                if ($player) {
                    self::logLaunchAttempt($game, $player, 'success', $refId, "Demo URL generated for {$game->name}", $body);
                }

                return [
                    'success' => true,
                    'message' => 'Demo game launched successfully.',
                    'launchUrl' => $body,
                    'is_demo' => true,
                ];
            }

            // Parse JSON error response across 2xx and non-2xx statuses (API returns 401/403/404/1008 JSON)
            $json = json_decode($body, true);
            if (is_array($json) && isset($json['msg'])) {
                return [
                    'success' => false,
                    'message' => self::sanitizeError((string) $json['msg']),
                    'code' => 'DEMO_NOT_SUPPORTED',
                ];
            }

            return [
                'success' => false,
                'message' => 'Demo mode is not available for this game.',
                'code' => 'DEMO_UNAVAILABLE',
            ];
        } catch (\Exception $e) {
            Log::error("SoftAPI Demo Exception: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Demo mode temporarily unavailable.',
                'code' => 'DEMO_ERROR',
            ];
        }
    }

    /**
     * Fetch Live GGR Billing Wallet Balance.
     */
    public static function getGgrBalance(): array
    {
        $config = self::getConfig();
        try {
            $url = rtrim($config['api_url'], '/') . '/ggr-balance?token=' . urlencode($config['api_token']);
            $response = Http::timeout(10)->get($url);

            if ($response->successful()) {
                $json = $response->json();
                if (isset($json['code']) && (int)$json['code'] === 0 && isset($json['data']['wallet'])) {
                    return [
                        'success' => true,
                        'wallet' => (float) $json['data']['wallet'],
                        'currency' => $config['currency'] ?: 'BDT',
                    ];
                }
            }

            return [
                'success' => false,
                'wallet' => 0.00,
                'message' => 'Unable to fetch live GGR balance.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'wallet' => 0.00,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Fetch one player's 9Wicket sports bets transactions from SoftAPI.
     * API Docs Section: 9Wicket transactions
     * GET https://world-casino-api.com/api/v1/9w/transactions?token=YOUR_TOKEN&user_id=1001
     *
     * @param int $userId SoftAPI user_id
     * @param string|null $from YYYY-MM-DD
     * @param string|null $to YYYY-MM-DD
     * @param string|null $status open|settled
     * @param int $page Default 1
     * @param int $pageSize Default 50, max 200
     * @return array
     */
    public static function getNineWicketTransactions(
        int $userId,
        ?string $from = null,
        ?string $to = null,
        ?string $status = null,
        int $page = 1,
        int $pageSize = 50
    ): array {
        $config = self::getConfig();
        $params = [
            'token'     => $config['api_token'],
            'user_id'   => $userId,
            'page'      => max(1, $page),
            'page_size' => min(200, max(1, $pageSize)),
        ];

        if (!empty($from)) {
            $params['from'] = $from;
        }
        if (!empty($to)) {
            $params['to'] = $to;
        }
        if (!empty($status) && in_array(strtolower($status), ['open', 'settled'])) {
            $params['status'] = strtolower($status);
        }

        $url = rtrim($config['api_url'], '/') . '/9w/transactions?' . http_build_query($params);

        try {
            $response = Http::timeout(20)->get($url);
            if ($response->successful()) {
                $json = $response->json();
                if (is_array($json) && isset($json['code']) && (int)$json['code'] === 0 && isset($json['data'])) {
                    return [
                        'success'   => true,
                        'user_id'   => $json['data']['user_id'] ?? $userId,
                        'from'      => $json['data']['from'] ?? ($from ?? ''),
                        'to'        => $json['data']['to'] ?? ($to ?? ''),
                        'page'      => (int)($json['data']['page'] ?? $page),
                        'page_size' => (int)($json['data']['page_size'] ?? $pageSize),
                        'total'     => (int)($json['data']['total'] ?? 0),
                        'count'     => (int)($json['data']['count'] ?? 0),
                        'records'   => $json['data']['records'] ?? [],
                        'raw'       => $json['data'],
                    ];
                }

                return [
                    'success' => false,
                    'message' => $json['msg'] ?? 'Failed to fetch 9Wicket transactions',
                    'records' => [],
                    'total'   => 0,
                ];
            }

            return [
                'success' => false,
                'message' => 'API HTTP request failed with status ' . $response->status(),
                'records' => [],
                'total'   => 0,
            ];
        } catch (\Exception $e) {
            Log::error("SoftAPI 9Wicket Transactions Exception: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'records' => [],
                'total'   => 0,
            ];
        }
    }

    /**
     * Fetch bets for one 9Wicket launch session from SoftAPI.
     * API Docs Section: 9Wicket session transactions
     * GET https://world-casino-api.com/api/v1/9w/session-transactions?token=YOUR_TOKEN&session_id=123
     *
     * @param int|null $sessionId
     * @param int|null $userId
     * @param int|null $launchedAt Milliseconds timestamp
     * @param string|null $status open|settled
     * @param int $page Default 1
     * @param int $pageSize Default 50, max 200
     * @return array
     */
    public static function getNineWicketSessionTransactions(
        ?int $sessionId = null,
        ?int $userId = null,
        ?int $launchedAt = null,
        ?string $status = null,
        int $page = 1,
        int $pageSize = 50
    ): array {
        $config = self::getConfig();
        $params = [
            'token'     => $config['api_token'],
            'page'      => max(1, $page),
            'page_size' => min(200, max(1, $pageSize)),
        ];

        if ($sessionId) {
            $params['session_id'] = $sessionId;
        } elseif ($userId && $launchedAt) {
            $params['user_id']     = $userId;
            $params['launched_at'] = $launchedAt;
        } else {
            return [
                'success' => false,
                'message' => 'Either session_id or (user_id and launched_at) is required for 9Wicket session transactions.',
                'records' => [],
            ];
        }

        if (!empty($status) && in_array(strtolower($status), ['open', 'settled'])) {
            $params['status'] = strtolower($status);
        }

        $url = rtrim($config['api_url'], '/') . '/9w/session-transactions?' . http_build_query($params);

        try {
            $response = Http::timeout(20)->get($url);
            if ($response->successful()) {
                $json = $response->json();
                if (is_array($json) && isset($json['code']) && (int)$json['code'] === 0 && isset($json['data'])) {
                    return [
                        'success'    => true,
                        'session_id' => $json['data']['session_id'] ?? $sessionId,
                        'user_id'    => $json['data']['user_id'] ?? $userId,
                        'status'     => $json['data']['status'] ?? '',
                        'started_at' => $json['data']['started_at'] ?? '',
                        'closed_at'  => $json['data']['closed_at'] ?? '',
                        'page'       => (int)($json['data']['page'] ?? $page),
                        'page_size'  => (int)($json['data']['page_size'] ?? $pageSize),
                        'total'      => (int)($json['data']['total'] ?? 0),
                        'count'      => (int)($json['data']['count'] ?? 0),
                        'records'    => $json['data']['records'] ?? [],
                    ];
                }

                return [
                    'success' => false,
                    'message' => $json['msg'] ?? 'Failed to fetch 9Wicket session transactions',
                    'records' => [],
                ];
            }

            return [
                'success' => false,
                'message' => 'API HTTP request failed with status ' . $response->status(),
                'records' => [],
            ];
        } catch (\Exception $e) {
            Log::error("SoftAPI 9Wicket Session Transactions Exception: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'records' => [],
            ];
        }
    }

    /**
     * Fetch all active game providers from SoftAPI.
     */
    public static function fetchProviders(bool $currencySupported = false): array
    {
        $config = self::getConfig();
        $url = rtrim($config['api_url'], '/') . '/providers?token=' . urlencode($config['api_token']) . ($currencySupported ? '&currency_supported=1' : '');

        try {
            $response = Http::timeout(25)->get($url);
            if ($response->successful()) {
                $json = $response->json();
                if (isset($json['code']) && (int)$json['code'] === 0 && isset($json['data']['providers'])) {
                    return [
                        'success' => true,
                        'count' => $json['data']['count'] ?? count($json['data']['providers']),
                        'providers' => $json['data']['providers'],
                    ];
                }
            }
            return ['success' => false, 'providers' => [], 'message' => 'Failed to fetch providers'];
        } catch (\Exception $e) {
            return ['success' => false, 'providers' => [], 'message' => $e->getMessage()];
        }
    }

    /**
     * Synchronize and store all providers from API into the database.
     */
    public static function syncProviders(): array
    {
        $res = self::fetchProviders(false);
        if (!$res['success'] || empty($res['providers'])) {
            return ['success' => false, 'message' => $res['message'] ?? 'Unable to fetch providers from API', 'synced' => 0];
        }

        $syncedCount = 0;
        $order = 1;

        foreach ($res['providers'] as $pData) {
            $brandId = (string)($pData['brand_id'] ?? '');
            if (!$brandId) continue;

            $name = trim($pData['name'] ?? ('Provider #' . $brandId));
            $logo = $pData['logo'] ?? null;
            $gameCount = (int)($pData['game_count'] ?? 0);
            $currencySupported = array_key_exists('currency_supported', $pData) ? !empty($pData['currency_supported']) : true;

            GameProvider::updateOrCreate(
                ['brand_id' => $brandId],
                [
                    'name' => $name,
                    'logo' => $logo,
                    'game_count' => $gameCount,
                    'currency_supported' => $currencySupported,
                    'is_active' => true,
                    'sort_order' => $order++,
                ]
            );
            $syncedCount++;
        }

        Cache::forget('lak44_public_catalog_bootstrap_v2');

        return ['success' => true, 'synced' => $syncedCount, 'message' => "Successfully synchronized {$syncedCount} game providers."];
    }

    /**
     * Fetch games catalog from SoftAPI (Cached for 10 minutes per parameter set).
     * Set limit = 0 to fetch all games from the API (automatically loops pages if upstream paginates).
     */
    public static function fetchGames(?int $brandId = null, int $limit = 0, int $offset = 0, bool $currencySupported = false): array
    {
        $config = self::getConfig();
        $limit  = $limit >= 0 ? $limit : 0;
        $offset = $offset >= 0 ? $offset : 0;

        $cacheKey = 'softapi_games_v4_' . ($brandId ?? 'all') . "_{$limit}_{$offset}_" . ($currencySupported ? '1' : '0');
        $cacheStore = app()->environment('testing') ? Cache::store() : Cache::store('file');

        try {
            if ($cacheStore->has($cacheKey)) {
                return $cacheStore->get($cacheKey);
            }
        } catch (\Exception $ce) {
            // Ignore cache read failures
        }

        $baseParams = [
            'token' => $config['api_token'],
        ];

        if ($limit > 0) {
            $baseParams['limit']  = $limit;
            $baseParams['offset'] = $offset;
        }

        if ($currencySupported) {
            $baseParams['currency_supported'] = 1;
        }

        if ($brandId) {
            $baseParams['brand_id'] = $brandId;
        }

        try {
            $allRawGames = [];
            $totalFromApi = null;
            $currentOffset = $offset;
            $firstBatchSignature = null;
            $maxPages = 50;

            for ($pageIdx = 0; $pageIdx < $maxPages; $pageIdx++) {
                $params = $baseParams;
                if ($currentOffset > 0 || $pageIdx > 0) {
                    $params['offset'] = $currentOffset;
                }

                $url = rtrim($config['api_url'], '/') . '/games?' . http_build_query($params);
                $response = Http::timeout(60)->get($url);

                if (!$response->successful()) {
                    if ($pageIdx > 0 && !empty($allRawGames)) {
                        break;
                    }
                    $errorBody = $response->json();
                    $errorMsg = $response->status() === 429
                        ? 'Game catalog rate limit reached (HTTP 429). Please retry shortly.'
                        : ($errorBody['msg'] ?? ($errorBody['message'] ?? 'Failed to fetch games'));
                    return ['success' => false, 'games' => [], 'total' => 0, 'message' => $errorMsg];
                }

                $json = $response->json();
                if (!isset($json['code']) || (int)$json['code'] !== 0 || !isset($json['data']['games']) || !is_array($json['data']['games'])) {
                    if ($pageIdx > 0 && !empty($allRawGames)) {
                        break;
                    }
                    $errorMsg = $json['msg'] ?? ($json['message'] ?? 'Failed to fetch games');
                    return ['success' => false, 'games' => [], 'total' => 0, 'message' => $errorMsg];
                }

                $batch = $json['data']['games'];
                if ($totalFromApi === null && isset($json['data']['total'])) {
                    $totalFromApi = (int) $json['data']['total'];
                }

                if (empty($batch)) {
                    break;
                }

                $batchSig = (string) ($batch[0]['game_uid'] ?? $batch[0]['game_id'] ?? '') . ':' . count($batch);
                if ($pageIdx === 0) {
                    $firstBatchSignature = $batchSig;
                } elseif ($batchSig === $firstBatchSignature) {
                    // Upstream ignored offset and returned page 1 again; stop cleanly
                    break;
                }

                array_push($allRawGames, ...$batch);

                // Stop when a fixed page limit was requested, or when all upstream items are fetched
                if ($limit > 0) {
                    break;
                }
                if ($totalFromApi === null || count($allRawGames) >= $totalFromApi) {
                    break;
                }

                $currentOffset += count($batch);
            }

            $trimmedGames = [];
            $seenUids = [];
            foreach ($allRawGames as $g) {
                $uid = (string)($g['game_uid'] ?? $g['game_id'] ?? '');
                if ($uid !== '') {
                    if (isset($seenUids[$uid])) {
                        continue;
                    }
                    $seenUids[$uid] = true;
                }

                $rawLogo = trim((string)($g['logo'] ?? $g['thumbnail'] ?? ''));
                if ($rawLogo === '' || $rawLogo === 'null' || $rawLogo === 'undefined') {
                    $rawLogo = '/images/game-placeholder.jpg';
                }

                $trimmedGames[] = [
                    'game_id'   => $g['game_id'] ?? $g['game_uid'] ?? null,
                    'game_uid'  => $uid,
                    'name'      => $g['name'] ?? 'Game',
                    'brand_id'  => $g['brand_id'] ?? null,
                    'provider'  => $g['provider'] ?? '',
                    'category'  => $g['category'] ?? '',
                    'logo'      => $rawLogo,
                    'thumbnail' => $rawLogo,
                    'is_hot'    => !empty($g['is_hot']) || !empty($g['hot']),
                ];
            }

            $result = [
                'success' => true,
                'total'   => $totalFromApi !== null ? max($totalFromApi, count($trimmedGames)) : count($trimmedGames),
                'count'   => count($trimmedGames),
                'limit'   => $limit,
                'offset'  => $offset,
                'games'   => $trimmedGames,
            ];

            try {
                $cacheStore->put($cacheKey, $result, 1800);
            } catch (\Exception $e) {
                Log::warning("SoftAPI Cache Put Warning: " . $e->getMessage());
            }

            return $result;
        } catch (\Exception $e) {
            return ['success' => false, 'games' => [], 'total' => 0, 'message' => $e->getMessage()];
        }
    }

    /**
     * Auto Sync Full Catalog to Database (Batch process ALL games into database).
     * Pass limit = 0 to sync all available games.
     */
    public static function syncCatalog(int $limit = 0, ?int $brandId = null): array
    {
        @set_time_limit(600);
        $syncedCount = 0;

        // 1. Fetch all games from API without currency_supported block
        $gamesRes = self::fetchGames($brandId, $limit, 0, false);
        if (!$gamesRes['success'] || empty($gamesRes['games'])) {
            return ['success' => false, 'synced_count' => 0, 'message' => $gamesRes['message'] ?? 'Failed to fetch games from API'];
        }

        $games = $gamesRes['games'];
        if ($limit > 0 && count($games) > $limit) {
            $games = array_slice($games, 0, $limit);
        }

        // 2. Pre-load existing games map (game_code / game_uid / name+provider -> id) for ultra-fast updates
        $existingGamesMap = Game::withTrashed()->pluck('id', 'game_code')->toArray();
        $existingGameUidMap = Game::withTrashed()->pluck('id', 'game_uid')->toArray();
        $existingNameMap = [];
        foreach (Game::withTrashed()->get(['id', 'name', 'provider']) as $gItem) {
            $nameProvKey = strtolower(trim($gItem->name)) . '___' . strtolower(trim($gItem->provider));
            $existingNameMap[$nameProvKey] = $gItem->id;
        }

        // 3. Pre-load category cache
        $categoryCache = [];
        foreach (GameCategory::withTrashed()->get() as $cat) {
            $categoryCache[Str::slug($cat->name_en)] = $cat->id;
            $categoryCache[Str::slug($cat->key)] = $cat->id;
        }

        // 4. Pre-load provider cache
        $providerCache = GameProvider::pluck('id', 'brand_id')->toArray();

        // 5. Process games in DB transaction chunks for max speed in SQLite
        $chunks = array_chunk($games, 1000);

        foreach ($chunks as $chunk) {
            DB::transaction(function() use ($chunk, &$syncedCount, &$categoryCache, &$providerCache, &$existingGamesMap, &$existingGameUidMap, &$existingNameMap) {
                foreach ($chunk as $apiGame) {
                    $gameUid = (string)($apiGame['game_uid'] ?? $apiGame['game_id'] ?? '');
                    if (!$gameUid) continue;

                    $gameName = trim($apiGame['name'] ?? ('Game #' . $gameUid));
                    $providerName = trim($apiGame['provider'] ?? 'SoftAPI');
                    $brandId = !empty($apiGame['brand_id']) ? (string)$apiGame['brand_id'] : null;
                    $rawCategory = trim($apiGame['category'] ?? 'Slot');
                    if (empty($rawCategory)) {
                        $rawCategory = 'Slot';
                    }
                    $logoUrl = trim($apiGame['logo'] ?? '');

                    // Dynamic Category resolution & Auto-Creation if missing
                    $catKey = Str::slug($rawCategory);
                    if (empty($catKey)) {
                        $catKey = 'slot';
                    }

                    if (!isset($categoryCache[$catKey])) {
                        $categoryModel = GameCategory::withTrashed()
                            ->where('key', $catKey)
                            ->orWhere('name_en', 'LIKE', $rawCategory)
                            ->first();

                        if ($categoryModel) {
                            if ($categoryModel->trashed()) {
                                $categoryModel->restore();
                            }
                        } else {
                            $uniqueKey = $catKey;
                            $counter = 1;
                            while (GameCategory::withTrashed()->where('key', $uniqueKey)->orWhere('seo_slug', $uniqueKey)->exists()) {
                                $uniqueKey = $catKey . '-' . $counter++;
                            }

                            $categoryModel = GameCategory::create([
                                'key'          => $uniqueKey,
                                'seo_slug'     => $uniqueKey,
                                'name_en'      => ucfirst($rawCategory),
                                'name_bn'      => self::translateCategoryBn($rawCategory),
                                'icon'         => self::getCategoryIcon($rawCategory),
                                'sort_order'   => (GameCategory::withTrashed()->max('sort_order') ?? 0) + 1,
                                'display_mode' => 'games',
                                'is_active'    => true,
                            ]);
                        }
                        $categoryCache[$catKey] = $categoryModel->id;
                    }

                    $targetCatId = $categoryCache[$catKey];
                    $lowerName = strtolower($gameName);

                    // Auto-ensure provider exists in database
                    if ($brandId && !isset($providerCache[$brandId])) {
                        $prov = GameProvider::firstOrCreate(
                            ['brand_id' => $brandId],
                            [
                                'name' => $providerName,
                                'logo' => $logoUrl ?: null,
                                'currency_supported' => true,
                                'is_active' => true,
                                'sort_order' => (GameProvider::max('sort_order') ?? 0) + 1,
                            ]
                        );
                        $providerCache[$brandId] = $prov->id;
                    }

                    $nameProvKey = strtolower($gameName) . '___' . strtolower($providerName);
                    $existingId = $existingGamesMap[$gameUid] ?? $existingGameUidMap[$gameUid] ?? ($existingNameMap[$nameProvKey] ?? null);

                    $gameData = [
                        'game_category_id' => $targetCatId,
                        'name' => $gameName,
                        'provider' => $providerName,
                        'brand_id' => $brandId,
                        'game_code' => $gameUid,
                        'game_uid' => $gameUid,
                        'thumbnail' => $logoUrl ?: asset('images/game-placeholder.jpg'),
                        'is_active' => true,
                    ];

                    if ($existingId) {
                        // Do NOT overwrite manual is_hot / is_popular settings on existing games
                        Game::withTrashed()->where('id', $existingId)->update($gameData);
                    } else {
                        $gameData['is_hot'] = false;
                        $gameData['is_popular'] = false;
                        $gameData['slug'] = Str::slug($gameName) . '-' . $gameUid;
                        $created = Game::create($gameData);
                        $existingGamesMap[$gameUid] = $created->id;
                        $existingGameUidMap[$gameUid] = $created->id;
                        $existingNameMap[$nameProvKey] = $created->id;
                    }

                    $syncedCount++;
                }
            });
        }

        // Deactivate any dummy games that have no game_code / game_uid
        Game::whereNull('game_code')->orWhere('game_code', '')->update(['is_active' => false]);

        Cache::forget('lak44_public_catalog_bootstrap_v2');

        return [
            'success' => true,
            'message' => "Successfully synchronized all {$syncedCount} games from SoftAPI into database!",
            'synced_count' => $syncedCount,
        ];
    }

    /**
     * Programmatic wrapper to process bet callback directly.
     */
    public static function processBetCallback(array $data): array
    {
        $token = self::getCallbackToken();
        $payload = array_merge(['token' => $token], $data);
        $request = Request::create('/api/game/callback', 'POST', $payload, [], [], [
            'REMOTE_ADDR' => '72.60.96.75',
        ]);
        return self::handleCallback($request);
    }

    /**
     * Programmatic wrapper to refund bet directly.
     */
    public static function refundBet(array $data): array
    {
        $payload = array_merge($data, ['action' => 'cancel']);
        return self::processBetCallback($payload);
    }

    /**
     * Process incoming SoftAPI Settle / Bet Callback (Idempotent & Atomic).
     */
    public static function handleCallback(Request $request): array
    {
        $config = self::getConfig();
        $input = $request->all();

        // If request body is raw JSON or $input is empty / string, parse content
        if (empty($input)) {
            $rawContent = $request->getContent();
            if (!empty($rawContent)) {
                $decoded = json_decode($rawContent, true);
                if (is_array($decoded)) {
                    $input = $decoded;
                }
            }
        } elseif (is_string($input)) {
            $decoded = json_decode($input, true);
            if (is_array($decoded)) {
                $input = $decoded;
            }
        }

        // 1. Process Payload: Encrypted (enc = 1) OR Authenticated Plain Notify (as per API Docs)
        $isEncrypted = !empty($input['payload']);
        $expectedToken = self::getCallbackToken();
        $receivedToken = (string)($request->query('token') ?? ($request->header('X-Callback-Token') ?? ($input['token'] ?? '')));

        if ($isEncrypted) {
            try {
                $data = self::decrypt((string)$input['payload'], $config['api_secret']);
            } catch (\Exception $e) {
                Log::error("SoftAPI Callback Decrypt Error: " . $e->getMessage() . " IP: " . $request->ip());
                return [
                    'success' => false,
                    'message' => 'Unauthorized callback: Decryption failed',
                    'http_code' => 401,
                ];
            }
        } elseif (is_array($input) && !empty($input)) {
            // Plain callback payload: only trusted when it carries the secret callback token
            // that was embedded in the callback URL sent to the provider at launch.
            if ($receivedToken === '' || !hash_equals($expectedToken, $receivedToken)) {
                Log::warning("SoftAPI Callback Rejected: missing or invalid callback token. IP: " . $request->ip());
                return [
                    'success' => false,
                    'message' => 'Unauthorized callback: Signature or secret token verification failed',
                    'http_code' => 401,
                ];
            }
            $data = $input;
        } else {
            Log::warning("SoftAPI Callback Rejected: Empty request body. IP: " . $request->ip());
            return [
                'success' => false,
                'message' => 'Empty callback payload',
                'http_code' => 400,
            ];
        }

        // Merge nested 'data' or 'result' array if provider wraps fields
        if (isset($data['data']) && is_array($data['data'])) {
            $data = array_merge($data, $data['data']);
        } elseif (isset($data['result']) && is_array($data['result'])) {
            $data = array_merge($data, $data['result']);
        }

        // 2. Extract Data fields with intelligent key resolution
        $memberAccount = '';
        foreach (['member_account', 'user_id', 'player_id', 'username', 'account', 'user', 'user_code', 'userId', 'playerId', 'member_name', 'member', 'player', 'account_name', 'user_name'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                $memberAccount = trim((string)$data[$key]);
                break;
            }
        }

        $gameUid = '';
        foreach (['game_uid', 'game_id', 'game_code', 'game'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                $gameUid = trim((string)$data[$key]);
                break;
            }
        }

        $serialNumber = '';
        foreach (['serial_number', 'trx_id', 'transaction_id', 'tx_id', 'ref', 'reference', 'ticket_id', 'transfer_id', 'bet_id', 'betId', 'wager_id', 'wagerId', 'ticket_no', 'ticketNo', 'id'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                $serialNumber = trim((string)$data[$key]);
                break;
            }
        }

        $originalSerialNumber = '';
        foreach (['original_serial_number', 'original_trx_id', 'original_tx_id', 'original_bet_id', 'parent_serial_number', 'parent_trx_id', 'bet_trx_id', 'ref_serial_number'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                $originalSerialNumber = trim((string)$data[$key]);
                break;
            }
        }

        $gameRound = '';
        foreach (['game_round', 'round_id', 'round', 'round_code', 'session_id'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                $gameRound = trim((string)$data[$key]);
                break;
            }
        }

        $gameName = 'Casino Game';
        foreach (['game_name', 'game_title', 'title'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                $gameName = trim((string)$data[$key]);
                break;
            }
        }

        $action = '';
        foreach (['action', 'type', 'event', 'method'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                $action = strtolower(trim((string)$data[$key]));
                break;
            }
        }

        // Extract Bet Amount across all provider field naming conventions
        $betAmount = 0.00;
        if (isset($data['bet_amount'])) {
            $betAmount = (float)$data['bet_amount'];
        } elseif (isset($data['betAmount'])) {
            $betAmount = (float)$data['betAmount'];
        } elseif (isset($data['bet'])) {
            $betAmount = (float)$data['bet'];
        } elseif (isset($data['stake'])) {
            $betAmount = (float)$data['stake'];
        } elseif (isset($data['debit_amount'])) {
            $betAmount = (float)$data['debit_amount'];
        } elseif (isset($data['amount_bet'])) {
            $betAmount = (float)$data['amount_bet'];
        } elseif (in_array($action, ['bet', 'debit', 'stake', 'place_bet']) && isset($data['amount'])) {
            $betAmount = (float)$data['amount'];
        }

        // Extract Win Amount across all provider field naming conventions
        $winAmount = 0.00;
        if (isset($data['win_amount'])) {
            $winAmount = (float)$data['win_amount'];
        } elseif (isset($data['winAmount'])) {
            $winAmount = (float)$data['winAmount'];
        } elseif (isset($data['loot_amount'])) {
            $winAmount = (float)$data['loot_amount'];
        } elseif (isset($data['lootAmount'])) {
            $winAmount = (float)$data['lootAmount'];
        } elseif (isset($data['win'])) {
            $winAmount = (float)$data['win'];
        } elseif (isset($data['payout'])) {
            $winAmount = (float)$data['payout'];
        } elseif (isset($data['payout_amount'])) {
            $winAmount = (float)$data['payout_amount'];
        } elseif (isset($data['amount_win'])) {
            $winAmount = (float)$data['amount_win'];
        } elseif (isset($data['pay_amount'])) {
            $winAmount = (float)$data['pay_amount'];
        } elseif (in_array($action, ['win', 'credit', 'payout', 'settle_win']) && isset($data['amount'])) {
            $winAmount = (float)$data['amount'];
        }

        // Fallback for generic 'amount' field when action is not specified
        if ($betAmount == 0 && $winAmount <= 0 && isset($data['amount'])) {
            $amt = (float)$data['amount'];
            if (in_array($action, ['win', 'credit', 'payout', 'settle_win'])) {
                $winAmount = $amt;
            } else {
                $betAmount = $amt;
            }
        }

        // Intelligent Action Inference when provider sends empty or generic action
        if (empty($action)) {
            if ($betAmount < 0 || isset($data['refund_amount']) || isset($data['cancel_amount'])) {
                $action = 'cancel';
            } elseif ($betAmount > 0 && $winAmount == 0) {
                $action = 'bet';
            } elseif ($betAmount == 0 && $winAmount > 0) {
                $action = 'win';
            } elseif ($betAmount == 0 && $winAmount == 0) {
                $action = 'settle';
            }
        } elseif ($betAmount < 0) {
            $action = 'cancel';
        }

        if ($winAmount < 0) {
            Log::warning("SoftAPI Callback Rejected: Negative win_amount={$winAmount} for Member={$memberAccount}, Serial={$serialNumber}");
            return ['success' => false, 'message' => 'Invalid negative win amount', 'http_code' => 400];
        }

        Log::debug("SoftAPI Callback Received: Action={$action}, Member={$memberAccount}, Bet={$betAmount}, Win={$winAmount}, Serial={$serialNumber}");

        if (empty($memberAccount)) {
            Log::warning("SoftAPI Callback Warning: Missing member_account. Request Data: " . json_encode($data));
            return ['success' => false, 'message' => 'Missing member_account', 'http_code' => 400];
        }

        // 3. Resolve User & Player models robustly with strict single-account binding
        $user = null;
        $playerModel = null;

        // A. Resolve User by the exact numeric ID first: launch() sends users.id as user_id, and the
        //    provider echoes it back as member_account. Matching by ID first prevents another account
        //    whose username/phone equals that number from capturing the settlement.
        $withWallet = self::walletsTableExists();
        if (ctype_digit($memberAccount) && strlen($memberAccount) <= 10) {
            $user = $withWallet ? User::with('wallet')->find((int)$memberAccount) : User::find((int)$memberAccount);
        }

        // B. Fallback: resolve by username, then by phone (legacy sessions)
        if (!$user) {
            $userQuery = $withWallet ? User::with('wallet') : User::query();
            $user = (clone $userQuery)->where('username', $memberAccount)->first()
                ?? (clone $userQuery)->where('phone', $memberAccount)->first();
        }

        // C. Always strictly bind Player model to the EXACT SAME username
        if ($user) {
            $playerModel = Player::where('username', $user->username)->first();
        } else {
            // Search Player by username or phone
            $playerModel = Player::where('username', $memberAccount)
                ->orWhere('phone', $memberAccount)
                ->first();

            if (!$playerModel && is_numeric($memberAccount)) {
                $playerModel = Player::find((int)$memberAccount);
            }

            if ($playerModel) {
                $user = (self::walletsTableExists() ? User::with('wallet') : User::query())->where('username', $playerModel->username)->first();
            }
        }

        if (!$user && $playerModel) {
            $user = User::firstOrCreate(
                ['username' => $playerModel->username],
                [
                    'name' => $playerModel->name ?? $playerModel->username,
                    'phone' => $playerModel->phone,
                    'email' => $playerModel->email,
                    'password' => $playerModel->password,
                    'user_type' => 'player',
                    'status' => 'active',
                    'is_active' => true,
                ]
            );
        }

        if (!$user) {
            Log::warning("SoftAPI Callback Warning: Player not found for member_account '{$memberAccount}'");
            return ['success' => false, 'message' => 'Player not found', 'http_code' => 404];
        }

        // 4. Handle Balance Check Callback Action (ReadOnly)
        $isBalanceCheck = in_array($action, ['balance', 'get_balance', 'check_balance', 'user_balance', 'ping', 'verify', 'verify_user', 'auth', 'user_info', 'query_balance', 'getbalance', 'checkbalance'])
            || ($betAmount <= 0 && $winAmount <= 0 && in_array($action, ['', 'none', 'info']));

        if ($isBalanceCheck) {
            $effectivePlayer = $playerModel ?: Player::where('username', $user->username)->first();
            $currentBalance = $effectivePlayer ? (float)$effectivePlayer->balance : ($user ? (float)$user->balance : 0.00);
            return ['success' => true, 'message' => 'OK', 'balance' => $currentBalance, 'http_code' => 200];
        }

        // 5. Atomic Balance & Bet Settlement Transaction (Every valid bet processed separately)
        //    Idempotency: every applied provider event is stored in provider_transactions with a unique
        //    (player_id, action-group:serial) key inside the same DB transaction, so a retried callback
        //    returns the current balance without being applied twice.
        $isRefundAction = in_array($action, ['refund', 'rollback', 'cancel', 'cancel_bet', 'cancelbet', 'cancel_debit', 'debit_cancel', 'void', 'cancel_round', 'unbet', 'reject', 'cancel_wager', 'cancelwager', 'cancel_stake', 'rollback_bet']);
        $isBetPlacementAction = in_array($action, ['bet', 'debit', 'stake', 'place_bet', 'wager']);
        $isWinCreditAction    = in_array($action, ['win', 'credit', 'payout', 'settle_win', 'cashout', 'cash_out', 'withdraw', 'reward', 'loot'])
                                || (in_array($action, ['settle', 'settlement', 'result', 'round_end', 'end_round', 'settle_bet']) && $winAmount > 0);
        $isLossAction         = in_array($action, ['loss', 'lost', 'settle_loss', 'lose'])
                                || (in_array($action, ['settle', 'settlement', 'result', 'round_end', 'end_round', 'settle_bet']) && $winAmount <= 0);
        $txnKey = $serialNumber !== ''
            ? mb_substr(ProviderTransaction::actionGroup($action, $isRefundAction, $isBetPlacementAction, $isWinCreditAction, $isLossAction) . ':' . $serialNumber, 0, 191)
            : null;

        try {
            $finalBalance = 0.00;
            $insufficientBalance = false;

            DB::transaction(function () use ($user, &$playerModel, $gameUid, $gameName, $betAmount, $winAmount, $serialNumber, $originalSerialNumber, $gameRound, $action, $data, &$finalBalance, &$insufficientBalance, $isRefundAction, $isBetPlacementAction, $isWinCreditAction, $isLossAction, $txnKey) {
                $playerModelId = $playerModel ? $playerModel->id : ($user ? $user->id : null);
                $lockedPlayer = null;
                if ($playerModelId) {
                    $lockedPlayer = Player::where('id', $playerModelId)->lockForUpdate()->first();
                    if ($lockedPlayer) {
                        $playerModel = $lockedPlayer;
                    }
                }

                $wallet = null;
                if (self::walletsTableExists()) {
                    $wallet = \App\Models\Wallet::where('user_id', $user->id)->lockForUpdate()->first();
                    if (!$wallet) {
                        $wallet = \App\Models\Wallet::create(['user_id' => $user->id, 'balance' => (float)($lockedPlayer ? $lockedPlayer->balance : ($user->balance ?? 0.00)), 'currency' => 'BDT']);
                    }
                }

                $oldBalance = $lockedPlayer ? (float)$lockedPlayer->balance : ($wallet ? (float)$wallet->balance : (float)$user->balance);
                $ledgerPlayerId = $lockedPlayer ? $lockedPlayer->id : $user->id;

                // The legacy User model maps to the same `players` row: never save a stale copy over the locked Player.
                $userIsSameRow = $playerModel !== null
                    && $user->getTable() === $playerModel->getTable()
                    && (int) $user->id === (int) $playerModel->id;

                // 0. Idempotency: this exact provider event was already applied => report current balance only
                $ledgerOn = self::providerLedgerAvailable(); // tolerate code deployed before its migration
                if ($ledgerOn && $txnKey !== null && ProviderTransaction::where('player_id', $ledgerPlayerId)->where('txn_key', $txnKey)->exists()) {
                    $finalBalance = $oldBalance;
                    return;
                }

                $ledger = function (array $attrs) use ($ledgerOn, $ledgerPlayerId, $txnKey, $action, $serialNumber, $originalSerialNumber, $gameRound, $gameUid, $betAmount, $winAmount, $oldBalance) {
                    if (!$ledgerOn) {
                        return;
                    }
                    // Review rows are not keyed: a later retry (e.g. once the bet exists) must be re-evaluated, not skipped.
                    $isReview = ($attrs['status'] ?? ProviderTransaction::STATUS_APPLIED) === ProviderTransaction::STATUS_REVIEW;
                    ProviderTransaction::create(array_merge([
                        'provider' => 'softapi',
                        'player_id' => $ledgerPlayerId,
                        'txn_key' => $isReview ? null : $txnKey,
                        'action' => mb_substr($action !== '' ? $action : 'combined', 0, 40),
                        'serial_number' => $serialNumber !== '' ? mb_substr($serialNumber, 0, 191) : null,
                        'original_serial_number' => $originalSerialNumber !== '' ? mb_substr($originalSerialNumber, 0, 191) : null,
                        'game_round' => $gameRound !== '' ? mb_substr($gameRound, 0, 191) : null,
                        'game_uid' => $gameUid !== '' ? mb_substr($gameUid, 0, 100) : null,
                        'bet_amount' => round($betAmount, 2),
                        'win_amount' => round($winAmount, 2),
                        'net_change' => 0,
                        'balance_before' => round($oldBalance, 2),
                        'balance_after' => round($oldBalance, 2),
                        'status' => ProviderTransaction::STATUS_APPLIED,
                    ], $attrs));
                };

                // Handle Refund / Rollback / Cancel Bet Action
                if ($isRefundAction) {
                    // 1. Locate existing bet record by original serial number, serial number, or bet_id
                    $existingBetRecord = null;
                    if (!empty($originalSerialNumber)) {
                        $existingBetRecord = BetRecord::where('user_id', $user->id)
                            ->where('status', '!=', 'refund_review')
                            ->where(function ($q) use ($originalSerialNumber) {
                                $q->where('serial_number', $originalSerialNumber)
                                  ->orWhere('bet_id', $originalSerialNumber)
                                  ->orWhere('bet_id', 'BET-' . $originalSerialNumber);
                            })
                            ->first();
                    }
                    if (!$existingBetRecord && !empty($serialNumber)) {
                        $existingBetRecord = BetRecord::where('user_id', $user->id)
                            ->where('status', '!=', 'refund_review')
                            ->where(function ($q) use ($serialNumber) {
                                $q->where('serial_number', $serialNumber)
                                  ->orWhere('bet_id', $serialNumber)
                                  ->orWhere('bet_id', 'BET-' . $serialNumber);
                            })
                            ->first();
                    }

                    // 2. Extract exact refund amount across all provider parameter formats
                    $refundAmount = 0.00;
                    foreach (['refund_amount', 'refundAmount', 'cancel_amount', 'cancelAmount', 'rollback_amount', 'rollbackAmount'] as $rk) {
                        if (isset($data[$rk]) && (float)$data[$rk] > 0) {
                            $refundAmount = (float)$data[$rk];
                            break;
                        }
                    }
                    if ($refundAmount <= 0 && $betAmount != 0) {
                        $refundAmount = abs($betAmount);
                    }

                    // 3. Fallback search by game_round: match exact pending bet amount first (FIFO)
                    if (!$existingBetRecord && !empty($gameRound)) {
                        if ($refundAmount > 0) {
                            $existingBetRecord = BetRecord::where('user_id', $user->id)
                                ->where('game_round', $gameRound)
                                ->where('status', 'pending')
                                ->where('amount', $refundAmount)
                                ->oldest()
                                ->first();
                        }
                        if (!$existingBetRecord) {
                            $existingBetRecord = BetRecord::where('user_id', $user->id)
                                ->where('game_round', $gameRound)
                                ->where('status', 'pending')
                                ->oldest()
                                ->first();
                        }
                    }

                    // 4. Prevent duplicate refund processing (Idempotency)
                    if ($existingBetRecord && $existingBetRecord->status === 'refunded') {
                        $finalBalance = $oldBalance;
                        return;
                    }

                    $game = Game::where('game_uid', $gameUid)->orWhere('game_code', $gameUid)->first();
                    $effectivePlayerId = $playerModel ? $playerModel->id : $user->id;
                    $debited = $existingBetRecord ? (float)$existingBetRecord->amount : 0.00;

                    // 5. A refund is only paid back against a bet we actually debited. A refund for an unknown
                    //    (or never-debited, e.g. rejected for insufficient balance) bet is recorded for review, not credited.
                    if (!$existingBetRecord || $debited <= 0) {
                        $finalBalance = $oldBalance;
                        $reviewRecord = BetRecord::create([
                            'user_id'         => $user->id,
                            'player_id'       => $effectivePlayerId,
                            'game_id'         => $game ? $game->id : null,
                            'game_uid'        => $gameUid,
                            'game_name'       => $gameName,
                            'bet_id'          => 'REFREV-' . ($serialNumber ? $serialNumber . '-' : '') . uniqid(),
                            'serial_number'   => $serialNumber ?: ('SN-REFREV-' . uniqid()),
                            'game_round'      => $gameRound,
                            'amount'          => 0.00,
                            'win_amount'      => 0.00,
                            'turnover_amount' => 0.00,
                            'status'          => 'refund_review',
                        ]);
                        $ledger([
                            'status' => ProviderTransaction::STATUS_REVIEW,
                            'note' => mb_substr('Refund of ' . round($refundAmount, 2) . ' for an unknown or non-debited bet: NOT credited, needs review.', 0, 255),
                            'bet_record_id' => $reviewRecord->id,
                        ]);
                        Log::warning("SoftAPI refund for unknown bet not credited (player #{$effectivePlayerId}, serial {$serialNumber}, original {$originalSerialNumber}, round {$gameRound}, amount {$refundAmount}).");
                        return;
                    }

                    // Never refund more than was debited for this bet
                    if ($refundAmount <= 0 || $refundAmount > $debited) {
                        $refundAmount = $debited;
                    }

                    // A rollback of an already-paid win must take the win back as well
                    $paidWin = in_array($existingBetRecord->status, ['win', 'settled'], true) ? (float)$existingBetRecord->win_amount : 0.00;
                    $netRefund = round($refundAmount - $paidWin, 2);

                    if ($netRefund < 0 && $oldBalance < abs($netRefund)) {
                        $finalBalance = $oldBalance;
                        $ledger([
                            'status' => ProviderTransaction::STATUS_REVIEW,
                            'note' => mb_substr("Rollback of a paid win needs {$netRefund} but balance is {$oldBalance}: not applied, needs review.", 0, 255),
                            'bet_record_id' => $existingBetRecord->id,
                        ]);
                        Log::warning("SoftAPI rollback of paid win could not be applied (player #{$effectivePlayerId}, bet #{$existingBetRecord->id}): insufficient balance.");
                        return;
                    }

                    $newBalance = max(0.00, round($oldBalance + $netRefund, 2));
                    $finalBalance = $newBalance;

                    if ($wallet) {
                        $wallet->current_turnover = max(0.00, round(((float)($wallet->current_turnover ?? 0)) - $refundAmount, 2));
                        $wallet->non_withdrawable_balance = min($newBalance, round(((float)($wallet->non_withdrawable_balance ?? 0.00)) + $refundAmount, 2));
                        $wallet->required_turnover = $wallet->non_withdrawable_balance;
                        $wallet->balance = $newBalance;
                        $wallet->save();
                    }

                    if (!$playerModel) {
                        $playerModel = Player::where('username', $user->username)->first();
                    }
                    if ($playerModel) {
                        $playerModel->balance = $newBalance;
                        if ($paidWin > 0) {
                            $playerModel->bet_win_balance = max(0.00, round(((float)($playerModel->bet_win_balance ?? 0.00)) - $paidWin, 2));
                        }
                        if ((float)($playerModel->bet_win_balance ?? 0.00) > $newBalance) {
                            $playerModel->bet_win_balance = $newBalance;
                        }
                        $playerModel->restoreNonWithdrawableTurnover($refundAmount);
                        $playerModel->save();
                    }

                    if (!$userIsSameRow) {
                        $user->balance = $newBalance;
                        $user->current_turnover = max(0.00, round(((float)($user->current_turnover ?? 0)) - $refundAmount, 2));
                        $user->non_withdrawable_balance = $playerModel ? $playerModel->non_withdrawable_balance : ($wallet ? $wallet->non_withdrawable_balance : 0.00);
                        $user->required_turnover = $user->non_withdrawable_balance;
                        $user->save();
                    }

                    $existingBetRecord->update([
                        'win_amount' => $refundAmount,
                        'status'     => 'refunded',
                        'game_name'  => $gameName ?: $existingBetRecord->game_name,
                    ]);

                    // Reverse referral commission if previously credited for this bet
                    try {
                        app(\App\Services\ReferralCommissionService::class)->reverseBetCommission($existingBetRecord->bet_id, 'Bet refunded or cancelled');
                    } catch (\Throwable $e) {
                        Log::error('Error reversing referral commission on refund: ' . $e->getMessage());
                    }

                    // Update LiveBet if one exists for this round or serial number
                    $liveBetQuery = LiveBet::where('player_id', $effectivePlayerId);
                    $liveSerial = $existingBetRecord->serial_number ?: $serialNumber;
                    if (!empty($liveSerial)) {
                        $liveBetQuery->where(function ($q) use ($liveSerial) {
                            $q->where('serial_number', $liveSerial)
                              ->orWhere('bet_id', $liveSerial)
                              ->orWhere('bet_id', 'BET-' . $liveSerial);
                        });
                    } elseif (!empty($gameRound)) {
                        $liveBetQuery->where('round_id', $gameRound);
                    }
                    $existingLiveBet = $liveBetQuery->first();
                    if ($existingLiveBet) {
                        $existingLiveBet->update([
                            'win_amount' => $refundAmount,
                            'status'     => 'refunded',
                            'settled_at' => now(),
                        ]);
                    }

                    $ledger([
                        'net_change' => $netRefund,
                        'balance_after' => $newBalance,
                        'note' => $paidWin > 0 ? mb_substr("Refund {$refundAmount} minus reversed win {$paidWin}.", 0, 255) : null,
                        'bet_record_id' => $existingBetRecord->id,
                    ]);

                    return;
                }

                // Check if a bet placement record exists for this specific ticket reference
                $existingBetRecord = null;
                $ticketDeducted = false;
                $reopenedZeroLoss = false;

                if (!empty($originalSerialNumber)) {
                    $existingBetRecord = BetRecord::where('user_id', $user->id)
                        ->where('status', '!=', 'refund_review')
                        ->where(function ($q) use ($originalSerialNumber) {
                            $q->where('serial_number', $originalSerialNumber)
                              ->orWhere('bet_id', $originalSerialNumber)
                              ->orWhere('bet_id', 'BET-' . $originalSerialNumber);
                        })
                        ->first();
                }

                if (!$existingBetRecord && !empty($serialNumber)) {
                    $existingBetRecord = BetRecord::where('user_id', $user->id)
                        ->where('status', '!=', 'refund_review')
                        ->where(function ($q) use ($serialNumber) {
                            $q->where('serial_number', $serialNumber)
                              ->orWhere('bet_id', $serialNumber)
                              ->orWhere('bet_id', 'BET-' . $serialNumber);
                        })
                        ->first();
                }

                // Only fall back to game_round pending match for settlements/wins/losses, NEVER for new bet placements
                if (!$existingBetRecord && !empty($gameRound) && !$isBetPlacementAction) {
                    $targetAmt = $betAmount > 0 ? $betAmount : 0;
                    if ($targetAmt > 0) {
                        $existingBetRecord = BetRecord::where('user_id', $user->id)
                            ->where('game_round', $gameRound)
                            ->where('status', 'pending')
                            ->where('amount', $targetAmt)
                            ->oldest()
                            ->first();
                    }
                    if (!$existingBetRecord) {
                        $existingBetRecord = BetRecord::where('user_id', $user->id)
                            ->where('game_round', $gameRound)
                            ->where('status', 'pending')
                            ->oldest()
                            ->first();
                    }

                    // A win that arrives after a zero "settle" closed the round's bet as a loss belongs to that bet:
                    // attach it there instead of creating a second, unrelated bet record.
                    // Only for a pure win (no stake in this callback): a combined bet+win callback must debit its own bet.
                    if (!$existingBetRecord && $isWinCreditAction && $winAmount > 0 && $betAmount <= 0) {
                        $existingBetRecord = BetRecord::where('user_id', $user->id)
                            ->where('game_round', $gameRound)
                            ->where('status', 'loss')
                            ->where('amount', '>', 0)
                            ->where('win_amount', 0)
                            ->oldest()
                            ->first();
                        $reopenedZeroLoss = $existingBetRecord !== null;
                    }
                }

                if ($existingBetRecord && !$reopenedZeroLoss && in_array($existingBetRecord->status, ['settled', 'win', 'loss', 'refunded'])) {
                    $finalBalance = $oldBalance;
                    return;
                }

                if ($existingBetRecord && (float)$existingBetRecord->amount > 0) {
                    $ticketDeducted = true;
                }

                // Refresh active session cache timestamp for user and game
                Cache::put("softapi_active_user_{$user->id}", now()->timestamp, now()->addHours(12));
                Cache::put("softapi_active_session_{$user->id}_{$gameUid}", now()->timestamp, now()->addHours(12));

                // Calculate Net Balance Change per Ticket
                if ($isBetPlacementAction) {
                    // Bet Placement (or combined bet+win sent with action='bet'): include winAmount if present
                    $netChange = $ticketDeducted ? $winAmount : ($winAmount - $betAmount);
                } elseif ($isWinCreditAction) {
                    // Win / Cash Out: credit win amount. If bet was already deducted, do not subtract bet amount again.
                    $netChange = $ticketDeducted ? $winAmount : ($winAmount - $betAmount);
                } elseif ($isLossAction) {
                    // Loss settlement: if bet was already deducted during placement, net change is 0. If single combined, subtract bet amount.
                    $netChange = $ticketDeducted ? 0.00 : -$betAmount;
                } else {
                    // Generic / Combined settlement: if ticket bet was already deducted, credit winAmount. Otherwise winAmount - betAmount.
                    $netChange = $ticketDeducted ? $winAmount : ($winAmount - $betAmount);
                }

                // Check insufficient balance for negative net change or un-deducted bet stake
                if ((!$ticketDeducted && $betAmount > 0 && $oldBalance < $betAmount) || ($netChange < 0 && $oldBalance < abs($netChange))) {
                    $insufficientBalance = true;
                    $finalBalance = $oldBalance;
                    return;
                }

                $newBalance = max(0.00, round($oldBalance + $netChange, 2));
                $finalBalance = $newBalance;

                $turnoverToAdd = ($betAmount > 0 && !$ticketDeducted) ? $betAmount : 0.00;

                if ($wallet) {
                    if ($turnoverToAdd > 0) {
                        $wallet->current_turnover = round(((float)($wallet->current_turnover ?? 0)) + $turnoverToAdd, 2);
                        $wallet->non_withdrawable_balance = max(0.00, round(((float)($wallet->non_withdrawable_balance ?? 0.00)) - $turnoverToAdd, 2));
                        if ($newBalance <= 0) {
                            $wallet->non_withdrawable_balance = 0.00;
                        } elseif ($wallet->non_withdrawable_balance > $newBalance) {
                            $wallet->non_withdrawable_balance = $newBalance;
                        }
                        $wallet->required_turnover = $wallet->non_withdrawable_balance;
                    } elseif ($newBalance <= 0) {
                        $wallet->non_withdrawable_balance = 0.00;
                        $wallet->required_turnover = 0.00;
                    }
                    $wallet->balance = $newBalance;
                    $wallet->save();
                }

                // Synchronize Player table balance, bet winnings, and turnover
                if (!$playerModel) {
                    $playerModel = Player::where('username', $user->username)->first();
                }
                if ($playerModel) {
                    $playerModel->balance = $newBalance;
                    if ($winAmount > 0) {
                        $playerModel->bet_win_balance = min($newBalance, round(((float)($playerModel->bet_win_balance ?? 0.00)) + $winAmount, 2));
                    } else {
                        if ($newBalance <= 0) {
                            $playerModel->bet_win_balance = 0.00;
                        } elseif ((float)($playerModel->bet_win_balance ?? 0.00) > $newBalance) {
                            $playerModel->bet_win_balance = $newBalance;
                        }
                    }
                    if ($turnoverToAdd > 0) {
                        $playerModel->current_turnover = round(((float)($playerModel->current_turnover ?? 0.00)) + $turnoverToAdd, 2);
                    }
                    $playerModel->non_withdrawable_balance = $playerModel->getNonWithdrawableBalance();
                    $playerModel->required_turnover = $playerModel->non_withdrawable_balance;
                    $playerModel->save();
                }

                // Synchronize the legacy User record only when it is a different row (otherwise it would overwrite the locked Player with stale values)
                if (!$userIsSameRow) {
                    $user->balance = $newBalance;
                    if ($turnoverToAdd > 0) {
                        $user->current_turnover = round(((float)($user->current_turnover ?? 0)) + $turnoverToAdd, 2);
                        $user->non_withdrawable_balance = $playerModel ? $playerModel->non_withdrawable_balance : ($wallet ? $wallet->non_withdrawable_balance : 0.00);
                        $user->required_turnover = $user->non_withdrawable_balance;
                    } elseif ($newBalance <= 0) {
                        $user->non_withdrawable_balance = 0.00;
                        $user->required_turnover = 0.00;
                    }
                    $user->save();
                }

                // Find game reference
                $game = Game::where('game_uid', $gameUid)->orWhere('game_code', $gameUid)->first();

                // Determine bet record status
                $status = 'settled';
                if ($winAmount > $betAmount || ($isWinCreditAction && $winAmount > 0)) {
                    $status = 'win';
                } elseif ($winAmount > 0) {
                    $status = 'settled';
                } elseif ($isLossAction || ($winAmount <= 0 && !$isBetPlacementAction)) {
                    $status = 'loss';
                } else {
                    $status = 'pending';
                }

                $effectivePlayerId = $playerModel ? $playerModel->id : $user->id;

                // Create or Update BetRecord per Ticket (Global Betting History)
                $targetBetRecord = null;
                if ($existingBetRecord) {
                    $updateData = [
                        'win_amount' => $winAmount > 0 ? $winAmount : $existingBetRecord->win_amount,
                        'status' => $status,
                        'game_name' => $gameName ?: $existingBetRecord->game_name,
                    ];
                    if ((float) $existingBetRecord->amount <= 0 && $betAmount > 0) {
                        $updateData['amount'] = $betAmount;
                        $updateData['turnover_amount'] = $betAmount;
                    }
                    $existingBetRecord->update($updateData);
                    $targetBetRecord = $existingBetRecord;
                } else {
                    $targetBetRecord = BetRecord::create([
                        'user_id'         => $user->id,
                        'player_id'       => $effectivePlayerId,
                        'game_id'         => $game ? $game->id : null,
                        'game_uid'        => $gameUid,
                        'game_name'       => $gameName,
                        'bet_id'          => 'BET-' . ($serialNumber ? $serialNumber . '-' : '') . uniqid(),
                        'serial_number'   => $serialNumber ?: ('SN-' . uniqid()),
                        'game_round'      => $gameRound,
                        'amount'          => $betAmount,
                        'win_amount'      => $winAmount,
                        'turnover_amount' => $betAmount,
                        'status'          => $status,
                    ]);
                }

                // Credit referral bet commission if eligible
                if ($targetBetRecord && (float)$targetBetRecord->amount > 0) {
                    try {
                        app(\App\Services\ReferralCommissionService::class)->recordBetCommission($targetBetRecord);
                    } catch (\Throwable $e) {
                        Log::error('Error recording referral bet commission in callback: ' . $e->getMessage());
                    }
                }

                // Dedicated Live Bet System (Live Casino & Sports Exchange Bets)
                $isLiveGame = false;
                if ($game) {
                    $categoryLower = strtolower($game->category ?? '');
                    $providerLower = strtolower($game->provider ?? '');
                    $gameNameLower = strtolower($game->name ?? '');
                    if (
                        str_contains($providerLower, 'live') ||
                        str_contains($providerLower, 'evolution') ||
                        str_contains($providerLower, 'sexy') ||
                        str_contains($providerLower, '9wicket') ||
                        str_contains($categoryLower, 'live') ||
                        str_contains($categoryLower, 'casino') ||
                        str_contains($categoryLower, 'sport') ||
                        str_contains($gameNameLower, 'live') ||
                        !empty($data['table_id']) ||
                        !empty($data['tableId'])
                    ) {
                        $isLiveGame = true;
                    }
                }

                if ($isLiveGame) {
                    $liveBetQuery = LiveBet::where('player_id', $effectivePlayerId);
                    if (!empty($serialNumber)) {
                        $liveBetQuery->where(function ($q) use ($serialNumber) {
                            $q->where('serial_number', $serialNumber)
                              ->orWhere('bet_id', $serialNumber)
                              ->orWhere('bet_id', 'BET-' . $serialNumber);
                        });
                    } elseif (!empty($gameRound)) {
                        $liveBetQuery->where('round_id', $gameRound)->where('status', 'pending');
                    }
                    $existingLiveBet = $liveBetQuery->first();

                    $liveStatus = 'pending';
                    if ($winAmount > $betAmount || ($isWinCreditAction && $winAmount > 0)) {
                        $liveStatus = 'won';
                    } elseif ($isLossAction || ($winAmount <= 0 && !$isBetPlacementAction)) {
                        $liveStatus = 'lost';
                    } elseif ($status === 'settled') {
                        $liveStatus = 'settled';
                    }

                    if ($existingLiveBet) {
                        $existingLiveBet->update([
                            'win_amount'  => $winAmount > 0 ? $winAmount : $existingLiveBet->win_amount,
                            'status'      => $liveStatus,
                            'settled_at'  => $liveStatus !== 'pending' ? now() : null,
                            'game_name'   => $gameName ?: $existingLiveBet->game_name,
                        ]);
                    } else {
                        LiveBet::create([
                            'player_id'     => $effectivePlayerId,
                            'user_id'       => $user->id,
                            'game_id'       => $game ? $game->id : null,
                            'game_name'     => $gameName ?: ($game ? $game->name : 'Live Game'),
                            'game_code'     => $game ? ($game->game_code ?? $game->game_uid) : $gameUid,
                            'provider'      => $game ? ($game->provider ?? 'Live Provider') : 'Live Provider',
                            'table_id'      => $data['table_id'] ?? $data['tableId'] ?? null,
                            'round_id'      => $gameRound,
                            'bet_id'        => 'BET-' . ($serialNumber ? $serialNumber . '-' : '') . uniqid(),
                            'serial_number' => $serialNumber ?: ('SN-' . uniqid()),
                            'amount'        => $betAmount,
                            'win_amount'    => $winAmount,
                            'status'        => $liveStatus,
                            'bet_details'   => $data,
                            'placed_at'     => now(),
                            'settled_at'    => $liveStatus !== 'pending' ? now() : null,
                        ]);
                    }
                }

                // Process Affiliate Commission if applicable
                try {
                    if (class_exists(AffiliateCommissionService::class)) {
                        AffiliateCommissionService::processBetCommission($user, $betAmount, $winAmount, $game ? $game->id : null);
                    }
                } catch (\Throwable $e) {
                    Log::warning("Affiliate commission process warning on callback: " . $e->getMessage());
                }

                $ledger([
                    'net_change' => round($newBalance - $oldBalance, 2),
                    'balance_after' => $newBalance,
                    'bet_record_id' => $targetBetRecord ? $targetBetRecord->id : null,
                ]);
            });

            if ($insufficientBalance) {
                return ['success' => false, 'message' => 'Insufficient balance', 'balance' => $finalBalance, 'http_code' => 400];
            }

            return ['success' => true, 'message' => 'OK', 'balance' => $finalBalance, 'http_code' => 200];

        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            if (!str_contains($e->getMessage(), 'provider_tx') && !str_contains($e->getMessage(), 'provider_transactions')) {
                Log::error('SoftAPI Callback unique violation (not the idempotency key): ' . $e->getMessage());
                return ['success' => false, 'message' => 'Internal processing error', 'http_code' => 500];
            }
            // A concurrent delivery of the same provider event won the race: it was applied exactly once.
            $current = $playerModel ? (float) (Player::whereKey($playerModel->id)->value('balance') ?? 0) : (float) ($user->fresh()->balance ?? 0);
            return ['success' => true, 'message' => 'OK', 'balance' => $current, 'http_code' => 200];
        } catch (\Throwable $e) {
            Log::error("SoftAPI Callback Processing Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Internal processing error', 'http_code' => 500];
        }
    }

    /** Schema check cached per process: the per-callback Schema::hasTable() calls cost several queries each. */
    private static ?bool $walletsTableExists = null;

    private static ?bool $providerLedgerAvailable = null;

    private static function providerLedgerAvailable(): bool
    {
        if (self::$providerLedgerAvailable !== true) {
            self::$providerLedgerAvailable = \Illuminate\Support\Facades\Schema::hasTable('provider_transactions');
        }
        return self::$providerLedgerAvailable;
    }

    private static function walletsTableExists(): bool
    {
        if (self::$walletsTableExists === null) {
            self::$walletsTableExists = \Illuminate\Support\Facades\Schema::hasTable('wallets');
        }
        return self::$walletsTableExists;
    }

    private static function sanitizeError(string $error): string
    {
        $lower = strtolower($error);
        if (str_contains($lower, 'secret') || str_contains($lower, 'token')) {
            return 'Game server authentication issue. Please contact support.';
        }
        if (str_contains($lower, 'low ggr')) {
            return 'Game provider billing balance low. Please contact administrator.';
        }
        if (str_contains($lower, 'ip not') || str_contains($lower, 'whitelist')) {
            return 'Server IP not whitelisted on provider portal. Please contact administrator.';
        }
        return $error;
    }

    private static function translateCategoryBn(string $name): string
    {
        $map = [
            'Slot' => 'স্লট গেম',
            'Live Casino' => 'লাইভ ক্যাসিনো',
            'Crash' => 'ক্র্যাশ গেম',
            'Table' => 'টেবিল গেম',
            'Sports' => 'স্পোর্টস',
            'Fishing' => 'ফিশিং গেম',
            'Arcade' => 'আর্কেড',
        ];
        return $map[$name] ?? $name;
    }

    private static function getCategoryIcon(string $name): string
    {
        $map = [
            'Slot' => '🎰',
            'Live Casino' => '🎲',
            'Crash' => '🚀',
            'Table' => '🃏',
            'Sports' => '⚽',
            'Fishing' => '🎣',
            'Arcade' => '🕹️',
        ];
        return $map[$name] ?? '🎮';
    }

    private static function logLaunchAttempt(
        Game $game,
        $player,
        string $status,
        string $refId,
        string $details,
        ?string $launchUrl = null
    ): void {
        try {
            if ($player) {
                ActivityLog::log(
                    $status === 'success' ? 'Game Launch Success' : 'Game Launch Failed',
                    "[{$status}] Player #{$player->id} ({$player->username}) launched '{$game->name}' ({$game->game_uid}). Ref: {$refId}. Details: {$details}",
                    'player',
                    $player->id,
                    $player->name ?? $player->username
                );
            }
        } catch (\Exception $e) {
            Log::warning("Failed to log game launch attempt: " . $e->getMessage());
        }
    }
}
