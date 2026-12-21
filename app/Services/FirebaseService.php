<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\PlayerAgentRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseService
{
    /**
     * Service Account File Path
     */
    public static function getServiceAccountPath(): string
    {
        $custom = Setting::get('firebase_service_account_path');
        if (!empty($custom) && file_exists($custom)) {
            return $custom;
        }

        $defaultPath = storage_path('app/firebase-service-account.json');
        return $defaultPath;
    }

    /**
     * Check if Firebase Service Account credentials are fully configured and valid
     */
    public static function isConfigured(): bool
    {
        $path = self::getServiceAccountPath();
        if (!file_exists($path)) {
            return false;
        }

        $content = @file_get_contents($path);
        if (!$content) {
            return false;
        }

        $data = json_decode($content, true);
        return is_array($data) 
            && !empty($data['project_id']) 
            && !empty($data['private_key']) 
            && !empty($data['client_email']);
    }

    /**
     * Get Firebase Service Account details
     */
    public static function getServiceAccountDetails(): ?array
    {
        $path = self::getServiceAccountPath();
        if (!file_exists($path)) {
            return null;
        }

        $content = @file_get_contents($path);
        $data = json_decode($content, true);
        if (!is_array($data)) {
            return null;
        }

        return [
            'project_id' => $data['project_id'] ?? 'unknown',
            'client_email' => $data['client_email'] ?? 'unknown',
            'private_key_id' => $data['private_key_id'] ?? 'unknown',
            'has_private_key' => !empty($data['private_key']),
            'file_path' => $path,
            'last_modified' => date('Y-m-d H:i:s', filemtime($path)),
        ];
    }

    /**
     * Get Firebase Web Config (Combines stored settings with .env/config)
     */
    public static function getWebConfig(): array
    {
        $envConfig = array_filter((array) config('services.firebase.web', []), fn ($v) => $v !== null && $v !== '');
        $stored = Setting::get('firebase_web_config');
        if (!empty($stored)) {
            $decoded = json_decode($stored, true);
            if (is_array($decoded)) {
                return array_merge($envConfig, array_filter($decoded, fn ($v) => $v !== null && $v !== ''));
            }
        }
        return $envConfig;
    }

    /**
     * Get Web Push Certificate (VAPID Key)
     */
    public static function getVapidKey(): string
    {
        $stored = Setting::get('firebase_vapid_key');
        if (!empty($stored)) {
            return (string) $stored;
        }
        return (string) config('services.firebase.vapid_key', '');
    }

    /**
     * Base64URL encoding helper for JWT
     */
    private static function base64UrlEncode(string $data): string
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    /**
     * In-memory cached access token for current request lifecycle
     */
    private static ?string $memoryCachedToken = null;

    /**
     * Generate / Retrieve Google OAuth2 Access Token for FCM HTTP v1
     */
    public static function getAccessToken(): ?string
    {
        if (self::$memoryCachedToken !== null) {
            return self::$memoryCachedToken;
        }

        $path = self::getServiceAccountPath();
        if (!file_exists($path)) {
            Log::error('FCM: Service account file does not exist at ' . $path);
            return null;
        }

        $sa = json_decode(@file_get_contents($path), true);
        if (!$sa || empty($sa['client_email']) || empty($sa['private_key'])) {
            Log::error('FCM: Invalid service account file content');
            return null;
        }

        // Cache the token for 56 minutes (Google tokens are valid for 60 minutes)
        $cacheKey = 'firebase_fcm_access_token_' . md5($sa['client_email']);

        $token = Cache::get($cacheKey);
        if ($token && is_string($token) && strlen($token) > 20) {
            self::$memoryCachedToken = $token;
            return $token;
        }

        $messagingScope = (string) config('services.firebase.messaging_scope', '');
        $oauthTokenUrl = (string) config('services.firebase.oauth_token_url', '');
        if ($messagingScope === '' || $oauthTokenUrl === '') {
            Log::warning('FCM: Firebase OAuth endpoints are not configured in services.firebase.');
            return null;
        }

        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claimSet = [
            'iss' => $sa['client_email'],
            'scope' => $messagingScope,
            'aud' => $oauthTokenUrl,
            'exp' => $now + 3600,
            'iat' => $now,
        ];

        $jwt = self::base64UrlEncode(json_encode($header)) . '.' . self::base64UrlEncode(json_encode($claimSet));
        $signature = '';

        $signed = @openssl_sign($jwt, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256);
        if (!$signed) {
            Log::error('FCM: OpenSSL failed to sign JWT with service account private key');
            return null;
        }

        $jwt .= '.' . self::base64UrlEncode($signature);

        try {
            $response = Http::asForm()
                ->timeout(6)
                ->connectTimeout(3)
                ->post($oauthTokenUrl, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $accessToken = $data['access_token'] ?? null;
                if ($accessToken) {
                    Cache::put($cacheKey, $accessToken, 3400);
                    self::$memoryCachedToken = $accessToken;
                    return $accessToken;
                }
            }

            Log::error('FCM: Failed to obtain OAuth2 token from Google: ' . $response->body());
        } catch (\Throwable $e) {
            Log::error('FCM: Network error connecting to Google OAuth2: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Send Web Push notification to an array of FCM registration tokens
     *
     * @param array $tokens Array of FCM registration tokens
     * @param string $title Notification title
     * @param string $body Notification body / text
     * @param string|null $link Click URL destination
     * @param string|null $icon Icon URL
     * @param string|null $image Banner image URL
     * @return array Result stats
     */
    /**
     * Send Web Push notification to an array of FCM registration tokens
     *
     * @param array $tokens Array of FCM registration tokens
     * @param string $title Notification title
     * @param string $body Notification body / text
     * @param string|null $link Click URL destination
     * @param string|null $icon Icon URL
     * @param string|null $image Banner image URL
     * @return array Result stats
     */
    public static function sendPushToTokens(array $tokens, string $title, string $body, ?string $link = null, ?string $icon = null, ?string $image = null): array
    {
        $stats = [
            'total' => count($tokens),
            'success' => 0,
            'failure' => 0,
            'cleaned' => 0,
            'errors' => [],
        ];

        // Sanitize and filter out invalid tokens
        $validTokens = [];
        $invalidUrlTokens = [];
        foreach ($tokens as $t) {
            $t = trim((string)$t);
            if (empty($t) || strlen($t) < 20) {
                continue;
            }
            if (str_starts_with($t, 'http')) {
                $invalidUrlTokens[] = $t;
                continue;
            }
            $validTokens[] = $t;
        }

        $validTokens = array_values(array_unique($validTokens));

        if (!empty($invalidUrlTokens)) {
            PushSubscription::whereIn('fcm_token', $invalidUrlTokens)
                ->orWhereIn('endpoint', $invalidUrlTokens)
                ->delete();
        }

        if (empty($validTokens)) {
            return $stats;
        }

        $accessToken = self::getAccessToken();
        if (!$accessToken) {
            $stats['errors'][] = 'Could not obtain Google OAuth2 access token. Check service account credentials.';
            $stats['failure'] = count($validTokens);
            return $stats;
        }

        $config = self::getWebConfig();
        $projectId = $config['projectId'] ?? (self::getServiceAccountDetails()['project_id'] ?? '');
        if (empty($projectId) || $projectId === 'unknown') {
            $stats['errors'][] = 'Firebase Project ID is not configured.';
            $stats['failure'] = count($validTokens);
            return $stats;
        }
        $fcmSendBaseUrl = rtrim((string) config('services.firebase.fcm_send_base_url', ''), '/');
        if ($fcmSendBaseUrl === '') {
            $stats['errors'][] = 'Firebase FCM send base URL is not configured.';
            $stats['failure'] = count($validTokens);
            return $stats;
        }
        $url = "{$fcmSendBaseUrl}/projects/{$projectId}/messages:send";

        $defaultIcon = asset('/images/logo.png');
        $resolvedIcon = $icon ? (str_starts_with($icon, 'http') ? $icon : asset($icon)) : $defaultIcon;
        $resolvedLink = $link ? (str_starts_with($link, 'http') ? $link : url($link)) : url('/');
        $resolvedImage = $image ? (str_starts_with($image, 'http') ? $image : asset($image)) : null;

        $deadTokens = [];

        // Dispatch in concurrent parallel batches of up to 20 requests per batch for maximum speed
        $chunks = array_chunk($validTokens, 20);

        foreach ($chunks as $chunk) {
            try {
                $responses = Http::pool(function ($pool) use ($chunk, $accessToken, $url, $title, $body, $resolvedLink, $resolvedIcon, $resolvedImage) {
                    $requests = [];
                    foreach ($chunk as $t) {
                        $messagePayload = [
                            'token' => $t,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'webpush' => [
                                'headers' => [
                                    'Urgency' => 'high',
                                    'TTL' => '86400',
                                ],
                                'fcm_options' => [
                                    'link' => $resolvedLink,
                                ],
                                'notification' => [
                                    'icon' => $resolvedIcon,
                                    'badge' => $resolvedIcon,
                                    'requireInteraction' => true,
                                    'tag' => 'lak44-' . time(),
                                ],
                            ],
                            'android' => [
                                'priority' => 'high',
                                'notification' => [
                                    'default_sound' => true,
                                    'default_vibrate_timings' => true,
                                    'notification_priority' => 'PRIORITY_MAX',
                                ],
                            ],
                            'data' => [
                                'click_action' => $resolvedLink,
                                'link' => $resolvedLink,
                                'title' => $title,
                                'body' => $body,
                                'icon' => $resolvedIcon,
                                'time' => (string)round(microtime(true) * 1000),
                            ],
                        ];

                        if ($resolvedImage) {
                            $messagePayload['notification']['image'] = $resolvedImage;
                            $messagePayload['webpush']['notification']['image'] = $resolvedImage;
                        }

                        $requests[$t] = $pool->withToken($accessToken)
                            ->timeout(6)
                            ->withHeaders(['Content-Type' => 'application/json; UTF-8'])
                            ->post($url, ['message' => $messagePayload]);
                    }
                    return $requests;
                });

                foreach ($responses as $tok => $resp) {
                    if ($resp instanceof \Illuminate\Http\Client\Response && $resp->successful()) {
                        $stats['success']++;
                    } else {
                        $stats['failure']++;
                        $errorMsg = 'Unknown error';
                        $isDead = false;

                        if ($resp instanceof \Illuminate\Http\Client\Response) {
                            $resJson = $resp->json();
                            $errorMsg = $resJson['error']['message'] ?? $resp->body();
                            $errorCode = $resJson['error']['status'] ?? '';
                            $errorDetails = $resJson['error']['details'] ?? [];

                            if ($errorCode === 'NOT_FOUND' || $errorCode === 'INVALID_ARGUMENT' || $resp->status() === 404) {
                                $isDead = true;
                            }
                            if (str_contains(strtolower($errorMsg), 'notregistered') || str_contains(strtolower($errorMsg), 'unregistered')) {
                                $isDead = true;
                            }
                            foreach ($errorDetails as $det) {
                                if (($det['errorCode'] ?? '') === 'UNREGISTERED') {
                                    $isDead = true;
                                    break;
                                }
                            }
                        } elseif ($resp instanceof \Throwable) {
                            $errorMsg = $resp->getMessage();
                        }

                        if ($isDead) {
                            $deadTokens[] = $tok;
                        }

                        if (count($stats['errors']) < 5) {
                            $stats['errors'][] = $errorMsg;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::error('FCM batch error: ' . $e->getMessage());
                $stats['failure'] += count($chunk);
                $stats['errors'][] = $e->getMessage();
            }
        }

        // Clean up expired / unregistered device tokens automatically
        if (!empty($deadTokens)) {
            $cleaned = PushSubscription::whereIn('fcm_token', $deadTokens)
                ->orWhereIn('endpoint', $deadTokens)
                ->delete();
            $stats['cleaned'] = $cleaned;
        }

        return $stats;
    }

    /**
     * Broadcast Web Push notification to all registered devices in the system
     */
    public static function broadcastPush(string $title, string $body, ?string $link = null, ?string $icon = null, ?string $image = null): array
    {
        // 1. Gather all unique FCM tokens from push_subscriptions
        $fcmTokens = PushSubscription::whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->pluck('fcm_token')
            ->unique()
            ->values()
            ->toArray();

        // 2. Also check if endpoint column contains an FCM token (in case saved there)
        $endpointTokens = PushSubscription::whereNull('fcm_token')
            ->whereNotNull('endpoint')
            ->pluck('endpoint')
            ->filter(fn($ep) => !str_starts_with($ep, 'http'))
            ->unique()
            ->values()
            ->toArray();

        $allTokens = array_values(array_unique(array_merge($fcmTokens, $endpointTokens)));

        if (empty($allTokens)) {
            return [
                'total' => 0,
                'success' => 0,
                'failure' => 0,
                'cleaned' => 0,
                'errors' => ['কোনো সক্রিয় ডিভাইস নিবন্ধিত নেই (No active devices registered yet)'],
            ];
        }

        return self::sendPushToTokens($allTokens, $title, $body, $link, $icon, $image);
    }

    /**
     * Unified Device Token Registration & Deduplication
     * Safely updates or creates a single device subscription row per FCM token.
     */
    public static function registerDeviceToken(string $token, string $userType, ?int $userId = null, ?string $userAgent = null, ?string $deviceUuid = null): PushSubscription
    {
        $token = trim($token);
        if (str_starts_with($token, 'http')) {
            throw new \InvalidArgumentException('Token must be a valid FCM registration token, not an HTTP URL.');
        }

        $userType = in_array($userType, ['admin', 'agent', 'player']) ? $userType : 'player';

        // Find existing record by token or endpoint
        $subscription = PushSubscription::where('fcm_token', $token)
            ->orWhere('endpoint', $token)
            ->first();

        if (!$subscription) {
            $subscription = new PushSubscription();
            $subscription->fcm_token = $token;
            $subscription->endpoint = $token;
        }

        $subscription->user_type = $userType;

        // Reset and assign the correct owner ID
        $subscription->admin_id = ($userType === 'admin') ? $userId : null;
        $subscription->agent_id = ($userType === 'agent') ? $userId : null;
        $subscription->player_id = ($userType === 'player') ? $userId : null;

        if ($userAgent) {
            $subscription->user_agent = substr($userAgent, 0, 500);
        }
        if ($deviceUuid) {
            $subscription->device_uuid = substr($deviceUuid, 0, 100);
        }

        $subscription->save();

        return $subscription;
    }

    /**
     * Check if Real-Time Push Notifications are enabled specifically for Admin
     */
    public static function isAdminPushEnabled(): bool
    {
        return Setting::get('admin_push_notifications_enabled', '1') === '1';
    }

    /**
     * Send Real-Time FCM Push Notification to all active Admin devices for a new Deposit Request
     */
    public static function sendDepositPushToAdmins(DepositRequest $deposit): array
    {
        if (!self::isAdminPushEnabled()) {
            Log::info("FCM: Admin push notifications are toggled OFF in settings. Skipping deposit alert #{$deposit->id}");
            return ['status' => 'disabled_by_admin', 'total' => 0, 'success' => 0, 'failure' => 0];
        }

        $cacheKey = "fcm_deposit_alert_sent_{$deposit->id}";
        if (!Cache::add($cacheKey, true, 60)) {
            return ['status' => 'skipped_duplicate'];
        }

        $adminTokens = PushSubscription::admins()
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->pluck('fcm_token')
            ->unique()
            ->values()
            ->toArray();

        if (empty($adminTokens)) {
            Log::info("FCM: No admin device tokens registered to receive deposit notification #{$deposit->id}");
            return ['total' => 0, 'success' => 0, 'failure' => 0];
        }

        $user = $deposit->user ?? $deposit->player;
        $username = $user ? $user->username : 'Player';
        $amount = number_format((float)$deposit->amount, 2);
        $method = $deposit->depositMethod->name ?? ($deposit->payment_method ?? 'Payment');
        $trxId = $deposit->transaction_id ?? $deposit->trx_id ?? 'N/A';

        $title = "🔔 নতুন ডিপোজিট রিকোয়েস্ট (৳ {$amount})";
        $body = "ইউজার {$username} {$method} এর মাধ্যমে ৳{$amount} জমা করার রিকোয়েস্ট করেছেন। TrxID: {$trxId}";
        $link = route('admin.deposits') . '?status=pending';

        $res = self::sendPushToTokens($adminTokens, $title, $body, $link);
        if (($res['success'] ?? 0) === 0 && ($res['failure'] ?? 0) > 0) {
            Cache::forget($cacheKey);
        }
        return $res;
    }

    /**
     * Send Real-Time FCM Push Notification to all active Admin devices for a new Withdrawal Request
     */
    public static function sendWithdrawalPushToAdmins(WithdrawalRequest $withdrawReq): array
    {
        if (!self::isAdminPushEnabled()) {
            Log::info("FCM: Admin push notifications are toggled OFF in settings. Skipping withdrawal alert #{$withdrawReq->id}");
            return ['status' => 'disabled_by_admin', 'total' => 0, 'success' => 0, 'failure' => 0];
        }

        $cacheKey = "fcm_withdrawal_alert_sent_{$withdrawReq->id}";
        if (!Cache::add($cacheKey, true, 60)) {
            return ['status' => 'skipped_duplicate'];
        }

        $adminTokens = PushSubscription::admins()
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->pluck('fcm_token')
            ->unique()
            ->values()
            ->toArray();

        if (empty($adminTokens)) {
            Log::info("FCM: No admin device tokens registered to receive withdrawal notification #{$withdrawReq->id}");
            return ['total' => 0, 'success' => 0, 'failure' => 0];
        }

        $user = $withdrawReq->user ?? $withdrawReq->player;
        $username = $user ? $user->username : 'Player';
        $amount = number_format((float)$withdrawReq->amount, 2);
        $method = $withdrawReq->withdrawMethod->name ?? ($withdrawReq->payment_method ?? 'Bank');
        $account = $withdrawReq->account_number ?? '';

        $title = "💸 নতুন উইথড্র রিকোয়েস্ট (৳ {$amount})";
        $body = "ইউজার {$username} {$method} ({$account}) নম্বরে ৳{$amount} উত্তোলনের রিকোয়েস্ট করেছেন।";
        $link = route('admin.withdrawals') . '?status=pending';

        $res = self::sendPushToTokens($adminTokens, $title, $body, $link);
        if (($res['success'] ?? 0) === 0 && ($res['failure'] ?? 0) > 0) {
            Cache::forget($cacheKey);
        }
        return $res;
    }

    /**
     * Send Real-Time FCM Push Notification to a Player when Admin updates their Withdrawal Request status
     */
    public static function sendWithdrawalStatusPushToPlayer(WithdrawalRequest $withdrawReq, string $status, ?string $note = null): array
    {
        $playerId = $withdrawReq->player_id ?? $withdrawReq->user_id;
        if (!$playerId) {
            return ['total' => 0, 'success' => 0, 'failure' => 0];
        }

        $playerTokens = PushSubscription::forPlayer($playerId)
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->pluck('fcm_token')
            ->unique()
            ->values()
            ->toArray();

        if (empty($playerTokens)) {
            return ['total' => 0, 'success' => 0, 'failure' => 0];
        }

        $amount = number_format((float)$withdrawReq->amount, 2);

        if ($status === 'approved') {
            $title = "✅ উইথড্র সফলভাবে অনুমোদিত হয়েছে!";
            $body = "আপনার ৳{$amount} উত্তোলনের রিকোয়েস্ট সফলভাবে অনুমোদিত ও প্রেরিত হয়েছে।";
        } elseif ($status === 'rejected') {
            $title = "❌ উইথড্র রিকোয়েস্ট প্রত্যাখ্যাত হয়েছে";
            $reason = !empty($note) ? " কারণ: {$note}" : "";
            $body = "আপনার ৳{$amount} উত্তোলনের রিকোয়েস্ট বাতিল করা হয়েছে।{$reason}";
        } else {
            $title = "ℹ️ উইথড্র স্ট্যাটাস আপডেট";
            $body = "আপনার ৳{$amount} উত্তোলনের রিকোয়েস্টের বর্তমান স্ট্যাটাস: " . ucfirst($status);
        }

        $link = url('/profile');

        return self::sendPushToTokens($playerTokens, $title, $body, $link);
    }

    /**
     * Send Real-Time FCM Push Notification to the specific Agent when a Player submits a User Withdraw request
     * Strictly targets ONLY the associated agent's devices.
     */
    public static function sendAgentWithdrawPushToAgent(PlayerAgentRequest $agentRequest): array
    {
        $cacheKey = "fcm_agent_withdraw_alert_sent_{$agentRequest->id}";
        if (!Cache::add($cacheKey, true, 60)) {
            return ['status' => 'skipped_duplicate'];
        }

        $agentId = $agentRequest->agent_id;
        if (!$agentId) {
            return ['total' => 0, 'success' => 0, 'failure' => 0];
        }

        // Strictly query ONLY tokens for this agent
        $agentTokens = PushSubscription::forAgent($agentId)
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->pluck('fcm_token')
            ->unique()
            ->values()
            ->toArray();

        if (empty($agentTokens)) {
            Log::info("FCM: Agent #{$agentId} has no registered device tokens for withdrawal request #{$agentRequest->request_number}");
            return ['total' => 0, 'success' => 0, 'failure' => 0];
        }

        $player = $agentRequest->player;
        $playerName = $player ? $player->username : 'Player';
        $amount = number_format((float)$agentRequest->amount, 2);
        $method = $agentRequest->payment_method ?? 'Payment';
        $accountNumber = $agentRequest->account_number ?? '';

        $title = "⚡ নতুন ইউজার উইথড্র রিকোয়েস্ট (৳ {$amount})";
        $body = "ইউজার {$playerName} আপনার কাছে ৳{$amount} উত্তোলনের আবেদন করেছেন ({$method}: {$accountNumber})।";
        $link = route('agent.requests') . '?status=pending';

        $res = self::sendPushToTokens($agentTokens, $title, $body, $link);
        if (($res['success'] ?? 0) === 0 && ($res['failure'] ?? 0) > 0) {
            Cache::forget($cacheKey);
        }
        return $res;
    }

    /**
     * Send Real-Time FCM Push Notification to a Player when Agent approves or rejects their Agent Withdraw request
     */
    public static function sendAgentWithdrawStatusPushToPlayer(PlayerAgentRequest $agentRequest, string $status, ?string $note = null): array
    {
        $playerId = $agentRequest->player_id;
        if (!$playerId) {
            return ['total' => 0, 'success' => 0, 'failure' => 0];
        }

        $playerTokens = PushSubscription::forPlayer($playerId)
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->pluck('fcm_token')
            ->unique()
            ->values()
            ->toArray();

        if (empty($playerTokens)) {
            return ['total' => 0, 'success' => 0, 'failure' => 0];
        }

        $amount = number_format((float)$agentRequest->amount, 2);
        $agent = $agentRequest->agent;
        $agentName = $agent ? ($agent->name ?? $agent->username) : 'এজেন্ট';

        if ($status === 'approved') {
            $title = "✅ এজেন্ট ক্যাশআউট অনুমোদিত!";
            $body = "এজেন্ট {$agentName} আপনার ৳{$amount} উত্তোলনের আবেদন অনুমোদন করেছেন।";
        } elseif ($status === 'rejected') {
            $title = "❌ এজেন্ট ক্যাশআউট বাতিল করা হয়েছে";
            $reason = !empty($note) ? " কারণ: {$note}" : "";
            $body = "আপনার ৳{$amount} এজেন্ট ক্যাশআউট বাতিল করা হয়েছে।{$reason}";
        } else {
            $title = "ℹ️ এজেন্ট ক্যাশআউট স্ট্যাটাস";
            $body = "আপনার ৳{$amount} এজেন্ট ক্যাশআউটের বর্তমান অবস্থা: " . ucfirst($status);
        }

        $link = url('/profile');

        return self::sendPushToTokens($playerTokens, $title, $body, $link);
    }
}

