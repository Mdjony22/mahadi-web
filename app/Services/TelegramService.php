<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\PlayerAgentRequest;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    /**
     * Remove the bot token from URLs embedded in HTTP client error messages before logging/displaying.
     */
    private static function redactToken(string $message): string
    {
        return (string) preg_replace('#(/bot)[0-9]+:[A-Za-z0-9_-]+#', '<redacted>', $message);
    }

    /**
     * Check if Telegram notifications are globally enabled.
     */
    public static function isEnabled(): bool
    {
        $enabled = Setting::get('telegram_notifications_enabled', '0');
        return in_array($enabled, ['1', 1, 'true', true, 'on'], true);
    }

    /**
     * Check if deposit notifications are enabled.
     */
    public static function isNotifyDepositsEnabled(): bool
    {
        $enabled = Setting::get('telegram_notify_deposits', '1');
        return in_array($enabled, ['1', 1, 'true', true, 'on'], true);
    }

    /**
     * Check if withdrawal notifications are enabled.
     */
    public static function isNotifyWithdrawalsEnabled(): bool
    {
        $enabled = Setting::get('telegram_notify_withdrawals', '1');
        return in_array($enabled, ['1', 1, 'true', true, 'on'], true);
    }

    /**
     * Retrieve decrypted Telegram Bot Token.
     */
    public static function getBotToken(): ?string
    {
        $raw = Setting::get('telegram_bot_token');
        if (empty($raw)) {
            return null;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable $e) {
            // If already stored in plaintext or legacy format
            if (static::isValidBotTokenFormat($raw)) {
                return $raw;
            }
            return null;
        }
    }

    /**
     * Securely store encrypted Telegram Bot Token.
     */
    public static function setBotToken(?string $token): void
    {
        if (empty($token)) {
            Setting::set('telegram_bot_token', null);
            return;
        }

        $cleanToken = trim($token);
        if (!static::isValidBotTokenFormat($cleanToken)) {
            throw new \InvalidArgumentException('Invalid Telegram Bot Token format. It must follow the pattern: 123456789:ABCdefGHIjklMNOpqrsTUVwxyz');
        }

        $encrypted = Crypt::encryptString($cleanToken);
        Setting::set('telegram_bot_token', $encrypted);
    }

    /**
     * Get masked bot token for safe admin display (never outputs raw secret).
     */
    public static function getMaskedBotToken(): string
    {
        $token = static::getBotToken();
        if (empty($token)) {
            return '';
        }

        $parts = explode(':', $token, 2);
        if (count($parts) === 2) {
            $prefix = $parts[0];
            $secret = $parts[1];
            $secretMasked = strlen($secret) > 8 
                ? substr($secret, 0, 3) . '••••••••••••••••' . substr($secret, -3)
                : '••••••••••••••••';
            return $prefix . ':' . $secretMasked;
        }

        return strlen($token) > 8 
            ? substr($token, 0, 4) . '••••••••••••••••' . substr($token, -4)
            : '••••••••••••••••';
    }

    /**
     * Retrieve Telegram Chat ID.
     */
    public static function getChatId(): ?string
    {
        $chatId = Setting::get('telegram_chat_id');
        return !empty($chatId) ? trim((string) $chatId) : null;
    }

    /**
     * Set Telegram Chat ID.
     */
    public static function setChatId(?string $chatId): void
    {
        if (empty($chatId)) {
            Setting::set('telegram_chat_id', null);
            return;
        }

        $clean = trim((string) $chatId);
        if (!static::isValidChatIdFormat($clean)) {
            throw new \InvalidArgumentException('Invalid Telegram Chat ID format. Must be a numeric ID (e.g. 123456789 or -1001234567890) or channel username (e.g. @mychannel).');
        }

        Setting::set('telegram_chat_id', $clean);
    }

    /**
     * Validate Telegram Bot Token format.
     */
    public static function isValidBotTokenFormat(?string $token): bool
    {
        if (empty($token)) return false;
        // Standard Telegram bot token: 8-12 digits, colon, 30-50 chars
        return (bool) preg_match('/^[0-9]{8,14}:[a-zA-Z0-9_-]{30,55}$/', trim($token));
    }

    /**
     * Validate Telegram Chat ID format.
     */
    public static function isValidChatIdFormat(?string $chatId): bool
    {
        if (empty($chatId)) return false;
        return (bool) preg_match('/^(-?[0-9]{5,20}|@[a-zA-Z0-9_]{4,35})$/', trim($chatId));
    }

    /**
     * Send arbitrary message to Telegram chat.
     * Guaranteed to never throw unhandled exceptions or interrupt main transaction flow.
     */
    public static function sendMessage(string $message, ?string $botToken = null, ?string $chatId = null): array
    {
        $token = $botToken ?: static::getBotToken();
        $targetChatId = $chatId ?: static::getChatId();

        if (empty($token)) {
            return [
                'success' => false,
                'message' => 'Telegram Bot Token is not configured.',
                'error_code' => 'TOKEN_MISSING',
            ];
        }

        if (empty($targetChatId)) {
            return [
                'success' => false,
                'message' => 'Telegram Chat ID is not configured.',
                'error_code' => 'CHAT_ID_MISSING',
            ];
        }

        $apiBaseUrl = rtrim((string) config('services.telegram.api_base_url', ''), '/');
        if ($apiBaseUrl === '') {
            return [
                'success' => false,
                'message' => 'Telegram API base URL is not configured.',
                'error_code' => 'API_BASE_URL_MISSING',
            ];
        }

        try {
            $url = "{$apiBaseUrl}/bot{$token}/sendMessage";
            $response = Http::connectTimeout(3)
                ->timeout(6)
                ->asJson()
                ->post($url, [
                    'chat_id' => $targetChatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->successful()) {
                $responseData = $response->json();
                if (!empty($responseData['ok'])) {
                    return [
                        'success' => true,
                        'message' => 'Telegram notification sent successfully.',
                        'data' => $responseData['result'] ?? null,
                    ];
                }
            }

            $errorMsg = $response->json('description') ?? ('HTTP status ' . $response->status());
            Log::warning("Telegram Notification failed [{$targetChatId}]: {$errorMsg}");

            return [
                'success' => false,
                'message' => "Telegram API error: {$errorMsg}",
                'error_code' => 'API_ERROR',
                'details' => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error("Telegram Notification exception: " . self::redactToken($e->getMessage()));

            return [
                'success' => false,
                'message' => "Failed to connect to Telegram: " . self::redactToken($e->getMessage()),
                'error_code' => 'CONNECTION_FAILED',
            ];
        }
    }

    /**
     * Send Real-Time Alert for New Deposit Request.
     * Prevents duplicate alerts and guarantees safe execution.
     */
    public static function sendDepositNotification(DepositRequest $deposit): bool
    {
        if (!static::isEnabled() || !static::isNotifyDepositsEnabled()) {
            return false;
        }

        // Duplicate prevention using atomic Cache lock
        $cacheKey = "telegram_sent_deposit_alert_{$deposit->id}";
        if (!Cache::add($cacheKey, now()->toIso8601String(), now()->addDays(7))) {
            Log::info("Telegram deposit alert skipped (duplicate): Deposit #{$deposit->id}");
            return false;
        }

        try {
            $user = $deposit->player ?? $deposit->user ?? ($deposit->player_id ? \App\Models\Player::find($deposit->player_id) : null) ?? User::find($deposit->user_id);
            $username = $user ? $user->username : ($deposit->requester_username ?? 'User #' . ($deposit->player_id ?: $deposit->user_id));
            $userPhone = $user->phone ?? ($deposit->sender_number ?? 'N/A');
            $methodName = $deposit->depositMethod->name ?? ($deposit->method ?: 'Payment Gateway');
            $amountFormatted = number_format((float) $deposit->amount, 2);
            $trxId = $deposit->transaction_id ?: 'N/A';
            $senderNo = $deposit->sender_number ?: 'N/A';
            $refId = 'DEP-' . str_pad($deposit->id, 6, '0', STR_PAD_LEFT);
            $dateFormatted = \Carbon\Carbon::parse($deposit->created_at ?? now())
                ->setTimezone('Asia/Dhaka')
                ->format('d M Y, h:i A');

            // Sanitize HTML entities
            $sUsername = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
            $sUserPhone = htmlspecialchars($userPhone, ENT_QUOTES, 'UTF-8');
            $sMethod = htmlspecialchars($methodName, ENT_QUOTES, 'UTF-8');
            $sSender = htmlspecialchars($senderNo, ENT_QUOTES, 'UTF-8');
            $sTrxId = htmlspecialchars($trxId, ENT_QUOTES, 'UTF-8');
            $sRefId = htmlspecialchars($refId, ENT_QUOTES, 'UTF-8');

            $receiverNo = $deposit->receiver_number ?: ($deposit->depositMethod->account_number ?? 'N/A');
            $sReceiver = htmlspecialchars($receiverNo, ENT_QUOTES, 'UTF-8');

            $text = "🟢 <b>NEW DEPOSIT REQUEST</b> 📥\n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n"
                  . "👤 <b>Player:</b> <code>{$sUsername}</code> (ID: #{$deposit->user_id})\n"
                  . "📞 <b>Phone:</b> <code>{$sUserPhone}</code>\n"
                  . "💵 <b>Amount:</b> <b>৳{$amountFormatted}</b>\n"
                  . "💳 <b>Method:</b> {$sMethod}\n"
                  . "📱 <b>From (Sender):</b> <code>{$sSender}</code>\n"
                  . "📥 <b>To (Company):</b> <code>{$sReceiver}</code>\n"
                  . "🆔 <b>Trx ID:</b> <code>{$sTrxId}</code>\n"
                  . "🔖 <b>Ref Number:</b> #{$sRefId}\n"
                  . "⏰ <b>Time:</b> {$dateFormatted} (Asia/Dhaka)\n"
                  . "⏳ <b>Status:</b> <b>PENDING VERIFICATION</b>\n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n"
                  . "👉 <i>Action: Please review and verify in Admin Panel.</i>";

            $result = static::sendMessage($text);
            return $result['success'] ?? false;
        } catch (\Throwable $e) {
            Log::error("Failed to compile or dispatch deposit Telegram alert: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Real-Time Alert for New Withdrawal Request.
     * Prevents duplicate alerts and guarantees safe execution.
     */
    public static function sendWithdrawalNotification(WithdrawalRequest $withdrawal): bool
    {
        if (!static::isEnabled() || !static::isNotifyWithdrawalsEnabled()) {
            return false;
        }

        // Duplicate prevention using atomic Cache lock
        $cacheKey = "telegram_sent_withdrawal_alert_{$withdrawal->id}";
        if (!Cache::add($cacheKey, now()->toIso8601String(), now()->addDays(7))) {
            Log::info("Telegram withdrawal alert skipped (duplicate): Withdrawal #{$withdrawal->id}");
            return false;
        }

        try {
            $user = $withdrawal->player ?? $withdrawal->user ?? ($withdrawal->player_id ? \App\Models\Player::find($withdrawal->player_id) : null) ?? User::find($withdrawal->user_id);
            $username = $user ? $user->username : ('User #' . ($withdrawal->player_id ?: $withdrawal->user_id));
            $userPhone = $user->phone ?? ($withdrawal->account_number ?? 'N/A');
            $methodName = $withdrawal->payment_method ?: 'Gateway';
            $accountNumber = $withdrawal->account_number ?: 'N/A';
            $amountFormatted = number_format((float) $withdrawal->amount, 2);
            $refId = 'WD-' . str_pad($withdrawal->id, 6, '0', STR_PAD_LEFT);
            $dateFormatted = \Carbon\Carbon::parse($withdrawal->created_at ?? now())
                ->setTimezone('Asia/Dhaka')
                ->format('d M Y, h:i A');

            // Sanitize HTML entities
            $sUsername = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
            $sUserPhone = htmlspecialchars($userPhone, ENT_QUOTES, 'UTF-8');
            $sMethod = htmlspecialchars($methodName, ENT_QUOTES, 'UTF-8');
            $sAccount = htmlspecialchars($accountNumber, ENT_QUOTES, 'UTF-8');
            $sRefId = htmlspecialchars($refId, ENT_QUOTES, 'UTF-8');

            $text = "🔴 <b>NEW WITHDRAWAL REQUEST</b> 📤\n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n"
                  . "👤 <b>Player:</b> <code>{$sUsername}</code> (ID: #{$withdrawal->user_id})\n"
                  . "📞 <b>User Phone:</b> <code>{$sUserPhone}</code>\n"
                  . "💵 <b>Withdraw Amount:</b> <b>৳{$amountFormatted}</b>\n"
                  . "💳 <b>Method:</b> {$sMethod}\n"
                  . "📱 <b>Payout Account:</b> <code>{$sAccount}</code>\n"
                  . "🔖 <b>Ref Number:</b> #{$sRefId}\n"
                  . "⏰ <b>Time:</b> {$dateFormatted} (Asia/Dhaka)\n"
                  . "⏳ <b>Status:</b> <b>PENDING APPROVAL</b>\n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n"
                  . "👉 <i>Action: Please review and process payout in Admin Panel.</i>";

            $result = static::sendMessage($text);
            return $result['success'] ?? false;
        } catch (\Throwable $e) {
            Log::error("Failed to compile or dispatch withdrawal Telegram alert: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Real-Time Alert for New Player Agent Withdrawal Request.
     */
    public static function sendPlayerAgentWithdrawalNotification(PlayerAgentRequest $agentRequest): bool
    {
        if (!static::isEnabled() || !static::isNotifyWithdrawalsEnabled()) {
            return false;
        }

        $cacheKey = "telegram_sent_agent_withdrawal_alert_{$agentRequest->id}";
        if (!Cache::add($cacheKey, now()->toIso8601String(), now()->addDays(7))) {
            return false;
        }

        try {
            $player = $agentRequest->player ?? \App\Models\Player::find($agentRequest->player_id);
            $agent = $agentRequest->agent ?? \App\Models\Agent::find($agentRequest->agent_id);

            $playerName = $player ? $player->username : ('Player #' . $agentRequest->player_id);
            $agentName = $agent ? ($agent->name ?? $agent->username) : 'Assigned Agent';
            $agentCode = $agent ? ($agent->code ?? 'N/A') : 'N/A';
            $amountFormatted = number_format((float) $agentRequest->amount, 2);
            $methodName = $agentRequest->payment_method ?: 'Agent Payout';
            $accountNumber = $agentRequest->account_number ?: 'N/A';
            $reqNo = $agentRequest->request_number ?: ('PAR-' . str_pad($agentRequest->id, 6, '0', STR_PAD_LEFT));
            $dateFormatted = \Carbon\Carbon::parse($agentRequest->created_at ?? now())
                ->setTimezone('Asia/Dhaka')
                ->format('d M Y, h:i A');

            $sPlayer = htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8');
            $sAgent = htmlspecialchars("{$agentName} ({$agentCode})", ENT_QUOTES, 'UTF-8');
            $sMethod = htmlspecialchars($methodName, ENT_QUOTES, 'UTF-8');
            $sAccount = htmlspecialchars($accountNumber, ENT_QUOTES, 'UTF-8');
            $sReqNo = htmlspecialchars($reqNo, ENT_QUOTES, 'UTF-8');

            $text = "🚨 <b>NEW AGENT WITHDRAWAL REQUEST</b> 📤\n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n"
                  . "👤 <b>Player:</b> <code>{$sPlayer}</code>\n"
                  . "🤝 <b>Assigned Agent:</b> {$sAgent}\n"
                  . "💵 <b>Amount:</b> <b>৳{$amountFormatted}</b>\n"
                  . "💳 <b>Method:</b> {$sMethod}\n"
                  . "📱 <b>Account:</b> <code>{$sAccount}</code>\n"
                  . "🔖 <b>Request No:</b> <code>{$sReqNo}</code>\n"
                  . "⏰ <b>Time:</b> {$dateFormatted} (Asia/Dhaka)\n"
                  . "⏳ <b>Status:</b> <b>PENDING AGENT REVIEW</b>\n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n"
                  . "👉 <i>Action: Agent and Admin review required.</i>";

            $result = static::sendMessage($text);
            return $result['success'] ?? false;
        } catch (\Throwable $e) {
            Log::error("Failed to compile or dispatch agent withdrawal Telegram alert: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Test Alert to verify Bot Token and Chat ID connection.
     */
    public static function sendTestNotification(?string $customToken = null, ?string $customChatId = null): array
    {
        $token = $customToken ? trim($customToken) : static::getBotToken();
        $chatId = $customChatId ? trim($customChatId) : static::getChatId();

        if (empty($token)) {
            return [
                'success' => false,
                'message' => 'Please provide or save a valid Telegram Bot Token first.',
            ];
        }

        if (!static::isValidBotTokenFormat($token)) {
            return [
                'success' => false,
                'message' => 'Invalid Bot Token format. It must follow the pattern: 123456789:ABCdefGHIjklMNOpqrsTUVwxyz',
            ];
        }

        if (empty($chatId)) {
            return [
                'success' => false,
                'message' => 'Please provide or save a valid Telegram Chat ID first.',
            ];
        }

        if (!static::isValidChatIdFormat($chatId)) {
            return [
                'success' => false,
                'message' => 'Invalid Chat ID format. Must be a numeric ID (e.g. 123456789, -1001234567890) or channel username (e.g. @mychannel).',
            ];
        }

        $now = now()->setTimezone('Asia/Dhaka')->format('d M Y, h:i:s A');

        $siteName = strtoupper((string) (Setting::get('site_name') ?: config('app.name', 'Platform')));
        $message = "🧪 <b>{$siteName} TELEGRAM ALERT TEST</b>\n"
                 . "━━━━━━━━━━━━━━━━━━━━━\n"
                 . "✅ <b>Connection Status:</b> <b>SUCCESSFUL</b>\n"
                 . "⏰ <b>Test Time:</b> {$now} (Asia/Dhaka)\n"
                 . "🔔 <b>Deposit Alerts:</b> " . (static::isNotifyDepositsEnabled() ? '✅ Enabled' : '⏸️ Disabled') . "\n"
                 . "🔔 <b>Withdrawal Alerts:</b> " . (static::isNotifyWithdrawalsEnabled() ? '✅ Enabled' : '⏸️ Disabled') . "\n"
                 . "━━━━━━━━━━━━━━━━━━━━━\n"
                 . "🎉 <i>Real-time Deposit & Withdrawal alerts are now active and will be delivered to this chat instantly.</i>";

        return static::sendMessage($message, $token, $chatId);
    }
}
