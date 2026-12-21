<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /**
     * In-memory array for automated testing assertions
     */
    protected static array $sentMessages = [];

    /**
     * Whether testing environment should mock provider or allow real/fake HTTP
     */
    protected static bool $mockProviderInTesting = true;

    /**
     * Clear captured test messages
     */
    public static function clearSentMessages(): void
    {
        static::$sentMessages = [];
    }

    /**
     * Get captured test messages
     */
    public static function getSentMessages(): array
    {
        return static::$sentMessages;
    }

    /**
     * Control testing behavior: true = allow real/fake HTTP testing; false = in-memory array capture
     */
    public static function useRealHttpForTesting(bool $enable = true): void
    {
        static::$mockProviderInTesting = !$enable;
    }

    /**
     * Retrieve configured SMS endpoint (Gateway 1 - DevBD)
     */
    public static function getApiEndpoint(): string
    {
        return (string) Setting::get('sms_api_endpoint', (string) config('services.sms.endpoint', ''));
    }

    /**
     * Retrieve configured BulkSMSBD endpoint (Gateway 2)
     */
    public static function getBulksmsbdEndpoint(): string
    {
        return (string) Setting::get('bulksmsbd_api_endpoint', (string) config('services.sms.bulksmsbd_endpoint', ''));
    }

    /**
     * Mask sensitive API keys uniformly for admin UI display.
     */
    private static function maskSecret(string $key): string
    {
        if ($key === '') {
            return '';
        }
        $len = strlen($key);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }
        return str_repeat('•', max(4, $len - 4)) . substr($key, -4);
    }

    /**
     * Check boolean-like setting flags consistently.
     */
    private static function isFlagEnabled(mixed $val): bool
    {
        return in_array($val, ['1', 1, 'true', true, 'on'], true);
    }

    /**
     * Retrieve masked API key for admin UI display (Gateway 1 - DevBD)
     */
    public static function getMaskedApiKey(): string
    {
        $key = (string) (Setting::get('sms_api_key') ?: config('services.sms.api_key', ''));
        return static::maskSecret($key);
    }

    /**
     * Retrieve masked BulkSMSBD API key for admin UI display (Gateway 2)
     */
    public static function getMaskedBulksmsbdApiKey(): string
    {
        $key = (string) (Setting::get('bulksmsbd_api_key') ?: config('services.sms.bulksmsbd_api_key', ''));
        return static::maskSecret($key);
    }

    /**
     * Check if SMS system is globally enabled
     */
    public static function isSmsEnabled(): bool
    {
        return Setting::get('sms_enabled', '1') !== '0';
    }

    /**
     * Check if multi-gateway cascading failover mode is enabled in UI.
     */
    public static function isFailoverEnabled(): bool
    {
        return static::isFlagEnabled(Setting::get('sms_failover_enabled', '0'));
    }

    /**
     * Check if Gateway 1 (DevBD) is enabled.
     * Defaults to enabled ONLY when Gateway 1 has not been configured yet AND neither Gateway 2 nor Gateway 3 is enabled.
     */
    public static function isGateway1Enabled(): bool
    {
        $val = Setting::get('sms_gateway1_enabled');
        if ($val === null) {
            return !static::isGateway2Enabled() && !static::isGateway3Enabled();
        }
        return static::isFlagEnabled($val);
    }

    /**
     * Check if Gateway 2 (BulkSMSBD) is enabled
     */
    public static function isGateway2Enabled(): bool
    {
        return static::isFlagEnabled(Setting::get('sms_gateway2_enabled', '0'));
    }

    /**
     * Retrieve configured BulkSMSBD Net endpoint (Gateway 3)
     */
    public static function getBulksmsbdNetEndpoint(): string
    {
        return (string) Setting::get('bulksmsbd_net_api_endpoint', (string) config('services.sms.bulksmsbd_net_endpoint', ''));
    }

    /**
     * Retrieve masked BulkSMSBD Net API key for admin UI display (Gateway 3)
     */
    public static function getMaskedBulksmsbdNetApiKey(): string
    {
        $key = (string) (Setting::get('bulksmsbd_net_api_key') ?: config('services.sms.bulksmsbd_net_api_key', ''));
        return static::maskSecret($key);
    }

    /**
     * Check if Gateway 3 (BulkSMSBD Net) is enabled
     */
    public static function isGateway3Enabled(): bool
    {
        return static::isFlagEnabled(Setting::get('sms_gateway3_enabled', '0'));
    }

    /**
     * Retrieve configured BulkSMSBD Balance endpoint (Gateway 2)
     */
    public static function getBulksmsbdBalanceEndpoint(): string
    {
        return (string) Setting::get('bulksmsbd_balance_endpoint', (string) config('services.sms.bulksmsbd_balance_endpoint', ''));
    }

    /**
     * Retrieve configured BulkSMSBD Net Balance endpoint (Gateway 3)
     */
    public static function getBulksmsbdNetBalanceEndpoint(): string
    {
        return (string) Setting::get('bulksmsbd_net_balance_endpoint', (string) config('services.sms.bulksmsbd_net_balance_endpoint', ''));
    }

    /**
     * Check if registration-time phone verification is enabled
     */
    public static function isRegistrationVerificationEnabled(): bool
    {
        return Setting::get('registration_sms_verification_enabled', '0') === '1';
    }

    /**
     * Validate Bangladeshi mobile number
     * Allowed: 013-019 (11 digits) or 88013-88019 (13 digits)
     */
    public function isValidBangladeshiNumber(string $phone): bool
    {
        $clean = preg_replace('/\D/', '', $phone);
        return (bool) preg_match('/^(01[3-9]\d{8}|8801[3-9]\d{8})$/', $clean);
    }

    /**
     * Format phone number to standard national 11-digit format (01XXXXXXXXX)
     */
    public function formatPhoneNumber(string $phone): string
    {
        $clean = preg_replace('/\D/', '', $phone);
        if (str_starts_with($clean, '880') && strlen($clean) === 13) {
            return '0' . substr($clean, 3);
        }
        return $clean;
    }

    /**
     * Format phone number for BulkSMSBD (international format without plus: 8801XXXXXXXXX)
     */
    public function formatPhoneNumberForBulksmsbd(string $phone): string
    {
        $clean = preg_replace('/\D/', '', $phone);
        if (str_starts_with($clean, '880') && strlen($clean) === 13) {
            return $clean;
        }
        if (str_starts_with($clean, '01') && strlen($clean) === 11) {
            return '88' . $clean;
        }
        return $clean;
    }

    /**
     * Send OTP SMS to phone number
     *
     * @param string $phone
     * @param string $code
     * @param string $purpose
     * @return array ['success' => bool, 'message' => string, 'error' => ?string]
     */
    public function sendOtp(string $phone, string $code, string $purpose = 'verification'): array
    {
        $formattedPhone = $this->formatPhoneNumber($phone);

        // 1. Validate phone number format
        if (!$this->isValidBangladeshiNumber($formattedPhone)) {
            return [
                'success' => false,
                'message' => 'শুধুমাত্র সঠিক বাংলাদেশী মোবাইল নম্বর গ্রহণযোগ্য (০১৩-০১৯ অথবা ৮৮০১৩-৮৮০১৯)।',
                'error' => 'Invalid BD Number',
            ];
        }

        $appName = Setting::get('site_name') ?: config('app.name', 'Platform');

        $purposeText = match ($purpose) {
            'phone_verification' => 'Phone Number Verification',
            'withdrawal_verification' => 'Withdrawal Verification',
            'password_reset' => 'Password Reset',
            'registration' => 'Registration Verification',
            default => 'Verification'
        };

        $message = "{$appName}: Your {$purposeText} code is {$code}. It is valid for 5 minutes. Do not share this code with anyone.";

        // 2. Capture in memory for automated test environment when mock is active
        if (app()->environment('testing') && static::$mockProviderInTesting) {
            static::$sentMessages[] = [
                'phone' => $formattedPhone,
                'code' => $code,
                'purpose' => $purpose,
                'message' => $message,
                'time' => now(),
            ];
            return [
                'success' => true,
                'message' => 'SMS queued successfully in test environment.',
                'error' => null,
            ];
        }

        // 3. Check if SMS gateway is enabled
        if (!static::isSmsEnabled()) {
            Log::warning("SmsService: SMS gateway is disabled in settings. Suppressed delivery for phone ending in " . substr($formattedPhone, -4));
            return [
                'success' => false,
                'message' => 'এসএমএস গেটওয়ে সাময়িকভাবে বন্ধ রয়েছে। অনুগ্রহ করে অ্যাডমিনের সাথে যোগাযোগ করুন।',
                'error' => 'SMS service disabled',
            ];
        }

        // 4. Resolve driver (uses config() so config:cache never breaks OTP delivery)
        $driver = (string) config('services.sms.driver', 'devbd');

        try {
            return match ($driver) {
                'greenweb' => $this->sendViaGreenweb($formattedPhone, $message),
                'generic_http' => $this->sendViaGenericHttp($formattedPhone, $message),
                'log' => $this->logSms($formattedPhone, $purpose),
                default => $this->dispatchSmsWithFailover($formattedPhone, $message),
            };
        } catch (\Throwable $e) {
            Log::error("SmsService Exception: Failed to dispatch SMS to phone ending in " . substr($formattedPhone, -4) . ": " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'এসএমএস পাঠাতে সমস্যা হয়েছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।',
                'error' => 'Provider error',
            ];
        }
    }

    /**
     * Dispatch SMS using active gateways with automatic cascading failover logic:
     * - Evaluates which gateways (Gateway 1, Gateway 2, Gateway 3) are ON.
     * - If only 1 gateway is ON -> dispatch via that gateway.
     * - If multiple gateways are ON -> cascade in order: 1 -> 2 -> 3 (failover to next if previous fails).
     * - If none is ON -> return descriptive failure.
     *
     * @param string $formattedPhone (11-digit 01XXXXXXXXX format)
     * @param string $message
     * @return array ['success' => bool, 'message' => string, 'error' => ?string, 'gateway_used' => ?string]
     */
    /**
     * Return currently active SMS gateways in execution order.
     */
    public function getActiveGateways(): array
    {
        $activeGateways = [];

        if (static::isGateway1Enabled()) {
            $activeGateways[] = [
                'id' => 'gateway1',
                'name' => 'Gateway 1 (DevBD)',
                'handler' => fn (string $p, string $m) => $this->sendViaDevbd($p, $m),
            ];
        }

        if (static::isGateway2Enabled()) {
            $activeGateways[] = [
                'id' => 'gateway2',
                'name' => 'Gateway 2 (BulkSMSBD)',
                'handler' => fn (string $p, string $m) => $this->sendViaBulksmsbd($p, $m),
            ];
        }

        if (static::isGateway3Enabled()) {
            $activeGateways[] = [
                'id' => 'gateway3',
                'name' => 'Gateway 3 (BulkSMSBD Net)',
                'handler' => fn (string $p, string $m) => $this->sendViaBulksmsbdNet($p, $m),
            ];
        }

        return $activeGateways;
    }

    public function dispatchSmsWithFailover(string $formattedPhone, string $message): array
    {
        $activeGateways = $this->getActiveGateways();

        if (empty($activeGateways)) {
            Log::warning("SmsService: No SMS gateway is enabled in settings.");
            return [
                'success' => false,
                'message' => 'কোনো সক্রিয় এসএমএস গেটওয়ে চালু নেই। অনুগ্রহ করে অ্যাডমিন সেটিংস থেকে অন্তত একটি গেটওয়ে চালু করুন।',
                'error' => 'No active SMS gateway enabled',
                'gateway_used' => null,
            ];
        }

        // If only 1 gateway is active
        if (count($activeGateways) === 1) {
            $gw = $activeGateways[0];
            $res = $gw['handler']($formattedPhone, $message);
            $res['gateway_used'] = $gw['name'];
            return $res;
        }

        // Multiple gateways active: Cascading failover (1 -> 2 -> 3)
        $errors = [];
        $attemptCount = 0;
        $totalActive = count($activeGateways);

        foreach ($activeGateways as $index => $gw) {
            $attemptCount++;
            Log::info("SmsService: Attempting SMS dispatch via {$gw['name']} (attempt {$attemptCount} of {$totalActive}) for phone ending in " . substr($formattedPhone, -4));

            $res = $gw['handler']($formattedPhone, $message);

            if (!empty($res['success'])) {
                $failoverTag = $index > 0 ? " [Failover from {$activeGateways[$index - 1]['name']}]" : "";
                $res['gateway_used'] = $gw['name'] . $failoverTag;
                Log::info("SmsService: SMS delivered successfully via {$gw['name']}{$failoverTag}");
                return $res;
            }

            $errMsg = $res['error'] ?? 'Unknown error';
            $shortLabel = match ($gw['id']) {
                'gateway1' => 'Gateway 1',
                'gateway2' => 'Gateway 2',
                'gateway3' => 'Gateway 3',
                default => $gw['name'],
            };
            $errors[] = "{$shortLabel}: {$errMsg}";
            Log::warning("SmsService: {$gw['name']} failed [{$errMsg}]. Proceeding to next gateway if available...");
        }

        Log::error("SmsService: All active gateways failed to dispatch SMS. Details: " . implode('; ', $errors));

        return [
            'success' => false,
            'message' => 'এসএমএস পাঠাতে সমস্যা হয়েছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।',
            'error' => implode('; ', $errors),
            'gateway_used' => 'All Gateways Failed',
        ];
    }

    /**
     * Send direct message using active gateway / failover routing
     *
     * @param string $phone
     * @param string $message
     * @return array
     */
    public function sendDirectMessage(string $phone, string $message): array
    {
        $formattedPhone = $this->formatPhoneNumber($phone);
        if (!$this->isValidBangladeshiNumber($formattedPhone)) {
            return [
                'success' => false,
                'message' => 'শুধুমাত্র সঠিক বাংলাদেশী মোবাইল নম্বর গ্রহণযোগ্য (০১৩-০১৯ অথবা ৮৮০১৩-৮৮০১৯)।',
                'error' => 'Invalid BD Number',
            ];
        }

        if (!static::isSmsEnabled()) {
            return [
                'success' => false,
                'message' => 'এসএমএস গেটওয়ে সাময়িকভাবে বন্ধ রয়েছে।',
                'error' => 'SMS service disabled',
            ];
        }

        return $this->dispatchSmsWithFailover($formattedPhone, $message);
    }

    /**
     * Send test SMS to a specified phone number for testing gateways
     *
     * @param string $phone
     * @param string $gateway 'auto' | 'gateway1' | 'gateway2' | 'gateway3'
     * @return array ['success' => bool, 'message' => string, 'error' => ?string, 'gateway_used' => ?string]
     */
    public function sendTestSms(string $phone, string $gateway = 'auto'): array
    {
        $formattedPhone = $this->formatPhoneNumber($phone);
        if (!$this->isValidBangladeshiNumber($formattedPhone)) {
            return [
                'success' => false,
                'message' => 'শুধুমাত্র সঠিক বাংলাদেশী মোবাইল নম্বর গ্রহণযোগ্য (০১৩-০১৯ অথবা ৮৮০১৩-৮৮০১৯)।',
                'error' => 'Invalid BD Number',
            ];
        }

        $appName = Setting::get('site_name') ?: config('app.name', 'Platform');
        $testCode = (string) rand(100000, 999999);
        $testMsg = "{$appName}: This is a test SMS message. Verification code: {$testCode}. Gateway test successful.";

        if ($gateway === 'gateway1') {
            $res = $this->sendViaDevbd($formattedPhone, $testMsg);
            $res['gateway_used'] = 'Gateway 1 (DevBD)';
            return $res;
        }

        if ($gateway === 'gateway2') {
            $res = $this->sendViaBulksmsbd($formattedPhone, $testMsg);
            $res['gateway_used'] = 'Gateway 2 (BulkSMSBD)';
            return $res;
        }

        if ($gateway === 'gateway3') {
            $res = $this->sendViaBulksmsbdNet($formattedPhone, $testMsg);
            $res['gateway_used'] = 'Gateway 3 (BulkSMSBD Net)';
            return $res;
        }

        return $this->dispatchSmsWithFailover($formattedPhone, $testMsg);
    }

    /**
     * DevBD SMS Gateway Integration (Gateway 1)
     * API: https://devbd.my.id/sms.php?key=API_KEY&number=017XXXXXXXX&msg=YOUR_URL_ENCODED_MESSAGE
     */
    public function sendViaDevbd(string $phone, string $message): array
{
    $endpoint = static::getApiEndpoint();

    $apiKey = Setting::get('sms_api_key')
        ?: config('services.sms.api_key');

    if (empty($apiKey)) {
        Log::error('SmsService: SMS API key is missing.');

        return [
            'success' => false,
            'message' => 'SMS API key is not configured.',
            'error' => 'Missing SMS API key',
        ];
    }

    if (
        !filter_var($endpoint, FILTER_VALIDATE_URL) ||
        !str_starts_with(strtolower($endpoint), 'https://')
    ) {
        return [
            'success' => false,
            'message' => 'Invalid SMS API endpoint.',
            'error' => 'Invalid HTTPS endpoint',
        ];
    }

    try {
        $response = Http::connectTimeout(33)
            ->timeout(66)
            ->get($endpoint, [
                'key' => $apiKey,
                'number' => $phone,
                'msg' => $message,
            ]);

        if (!$response->successful()) {
            Log::error('SMSLab HTTP error', [
                'status' => $response->status(),
            ]);

            return [
                'success' => false,
                'message' => 'SMS gateway request failed.',
                'error' => 'HTTP ' . $response->status(),
            ];
        }

        $body = $response->json();

        if (!is_array($body)) {
            return [
                'success' => false,
                'message' => 'Invalid SMS gateway response.',
                'error' => 'Malformed JSON response',
            ];
        }

        $successFlag = ($body['success'] ?? false) === true
            || ($body['success'] ?? null) === 'true'
            || ($body['success'] ?? null) === 1;

        if (
            $successFlag &&
            (!isset($body['code']) || (int) ($body['code'] ?? 0) === 200)
        ) {
            $status = $body['data']['status'] ?? null;
            $statusOk = $status === null || in_array(strtolower((string) $status), ['delivered', 'sent', 'queued', 'success'], true);

            if (!$statusOk) {
                return [
                    'success' => false,
                    'message' => 'SMS delivery is not confirmed.',
                    'error' => 'Unexpected delivery status',
                ];
            }

            Log::info('DevBD SMS delivered successfully', [
                'phone' => substr($phone, -4),
                'sms_id' => $body['data']['sms_id'] ?? null,
                'status' => $status,
            ]);

            return [
                'success' => true,
                'message' => $body['message'] ?? $body['response'] ?? 'SMS sent successfully.',
                'error' => null,
            ];
        }

        $error = $body['message'] ?? $body['error'] ?? 'SMS provider reported failure';

        Log::warning('DevBD delivery failed', [
            'phone' => substr($phone, -4),
            'error' => $error,
        ]);

        return [
            'success' => false,
            'message' => 'SMS পাঠাতে ব্যর্থ হয়েছে।',
            'error' => $error,
        ];

    } catch (ConnectionException $e) {
        Log::warning('SMSLab connection timeout', [
            'phone' => substr($phone, -4),
        ]);

        return [
            'success' => false,
            'message' => 'SMS gateway connection timeout.',
            'error' => 'Connection timeout',
        ];
    } catch (\Throwable $e) {
        Log::error('DevBD SMS exception: ' . $e->getMessage());

        return [
            'success' => false,
            'message' => 'SMS পাঠাতে সমস্যা হয়েছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।',
            'error' => 'Provider error',
        ];
    }
}

    /**
     * BulkSMSBD SMS Gateway Integration (Gateway 2)
     * API: https://isms.bulksmsbd.info/api/sendsms?api_key=&type=text&phone=&senderid=&message=API%20Testing
     */
    public function sendViaBulksmsbd(string $phone, string $message): array
    {
        $endpoint = static::getBulksmsbdEndpoint();
        $apiKey = Setting::get('bulksmsbd_api_key')
            ?: config('services.sms.bulksmsbd_api_key');
        $senderId = Setting::get('bulksmsbd_sender_id')
            ?: config('services.sms.bulksmsbd_sender_id', '');
        $type = Setting::get('bulksmsbd_type', config('services.sms.bulksmsbd_type', 'text')) ?: 'text';

        if (empty($apiKey)) {
            Log::error('SmsService: BulkSMSBD API key is missing.');
            return [
                'success' => false,
                'message' => 'BulkSMSBD API key is not configured.',
                'error' => 'Missing BulkSMSBD API key',
            ];
        }

        if (
            !filter_var($endpoint, FILTER_VALIDATE_URL) ||
            !str_starts_with(strtolower($endpoint), 'https://')
        ) {
            return [
                'success' => false,
                'message' => 'Invalid BulkSMSBD API endpoint.',
                'error' => 'Invalid HTTPS endpoint',
            ];
        }

        $formattedNumber = $this->formatPhoneNumberForBulksmsbd($phone);

        try {
            $response = Http::connectTimeout(3)
                ->timeout(6)
                ->get($endpoint, [
                    'api_key' => $apiKey,
                    'type' => $type,
                    'phone' => $formattedNumber,
                    'number' => $formattedNumber,
                    'senderid' => $senderId,
                    'message' => $message,
                ]);

            if (!$response->successful()) {
                Log::error('BulkSMSBD HTTP error', [
                    'status' => $response->status(),
                ]);

                return [
                    'success' => false,
                    'message' => 'BulkSMSBD gateway request failed.',
                    'error' => 'HTTP ' . $response->status(),
                ];
            }

            $body = $response->json();

            if (is_array($body)) {
                $responseCode = (int) ($body['response_code'] ?? $body['code'] ?? $body['status_code'] ?? 0);
                $successVal = $body['success'] ?? null;
                $statusStr = strtolower(trim((string) ($body['status'] ?? '')));
                $explicitError = $body['error_message'] ?? $body['error'] ?? null;

                $isErrorCode = $responseCode >= 1000 || ($responseCode > 0 && !in_array($responseCode, [200, 202], true));
                $isStatusFailed = in_array($statusStr, ['failed', 'fail', 'error'], true);

                if (!empty($explicitError) || $successVal === false || $successVal === 'false' || $isErrorCode || $isStatusFailed) {
                    $error = (string) ($explicitError ?: ($body['message'] ?? ('BulkSMSBD error' . ($responseCode > 0 ? " (Code {$responseCode})" : ''))));
                    Log::warning('BulkSMSBD delivery failed', [
                        'phone' => substr($phone, -4),
                        'error' => $error,
                        'code' => $responseCode,
                    ]);

                    return [
                        'success' => false,
                        'message' => 'SMS পাঠাতে ব্যর্থ হয়েছে।',
                        'error' => $error,
                    ];
                }

                $isStatusSuccess = in_array($statusStr, ['success', 'ok', 'submitted', 'sent'], true);
                $isSuccess = ($successVal === true || $successVal === 'true' || $successVal === 1 || $responseCode === 202 || $responseCode === 200 || $isStatusSuccess || !empty($body['message_id']) || !empty($body['success_message']));

                if ($isSuccess) {
                    Log::info('BulkSMSBD SMS delivered successfully', [
                        'phone' => substr($phone, -4),
                        'message_id' => $body['message_id'] ?? null,
                    ]);

                    return [
                        'success' => true,
                        'message' => $body['success_message'] ?? $body['message'] ?? $body['response'] ?? 'SMS sent successfully via BulkSMSBD.',
                        'error' => null,
                    ];
                }
            }

            $rawBody = trim((string) $response->body());
            $looksFailed = (bool) preg_match('/\b(fail|failed|error|invalid|insufficient)\b/i', $rawBody);
            if (
                !$looksFailed && (
                    stripos($rawBody, 'success') !== false ||
                    stripos($rawBody, 'submitted') !== false ||
                    (bool) preg_match('/^(ok|202|1000)\b/i', $rawBody)
                )
            ) {
                Log::info('BulkSMSBD SMS delivered successfully (plain text)', [
                    'phone' => substr($phone, -4),
                ]);

                return [
                    'success' => true,
                    'message' => 'SMS sent successfully via BulkSMSBD.',
                    'error' => null,
                ];
            }

            return [
                'success' => false,
                'message' => 'Invalid SMS gateway response.',
                'error' => 'Malformed response from BulkSMSBD',
            ];
        } catch (ConnectionException $e) {
            Log::warning('BulkSMSBD connection timeout', [
                'phone' => substr($phone, -4),
            ]);

            return [
                'success' => false,
                'message' => 'SMS gateway connection timeout.',
                'error' => 'Connection timeout',
            ];
        } catch (\Throwable $e) {
            Log::error('BulkSMSBD exception: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'SMS পাঠাতে সমস্যা হয়েছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।',
                'error' => 'Provider error',
            ];
        }
    }

    /**
     * BulkSMSBD Net SMS Gateway Integration (Gateway 3)
     * API URL (GET & POST): http://bulksmsbd.net/api/smsapi?api_key=&type=text&number=Receiver&senderid=880961&message=TestSMS
     */
    public function sendViaBulksmsbdNet(string $phone, string $message): array
    {
        $endpoint = static::getBulksmsbdNetEndpoint();
        $apiKey = Setting::get('bulksmsbd_net_api_key')
            ?: config('services.sms.bulksmsbd_net_api_key');
        $senderId = Setting::get('bulksmsbd_net_sender_id')
            ?: config('services.sms.bulksmsbd_net_sender_id', '880961');
        $type = Setting::get('bulksmsbd_net_type', config('services.sms.bulksmsbd_net_type', 'text')) ?: 'text';

        if (empty($apiKey)) {
            Log::error('SmsService: BulkSMSBD Net API key is missing.');
            return [
                'success' => false,
                'message' => 'BulkSMSBD Net API key is not configured.',
                'error' => 'Missing BulkSMSBD Net API key',
            ];
        }

        if (
            !filter_var($endpoint, FILTER_VALIDATE_URL) ||
            (!str_starts_with(strtolower($endpoint), 'http://') && !str_starts_with(strtolower($endpoint), 'https://'))
        ) {
            return [
                'success' => false,
                'message' => 'Invalid BulkSMSBD Net API endpoint.',
                'error' => 'Invalid HTTP/HTTPS endpoint',
            ];
        }

        $formattedNumber = $this->formatPhoneNumberForBulksmsbd($phone);

        try {
            $response = Http::connectTimeout(3)
                ->timeout(6)
                ->get($endpoint, [
                    'api_key' => $apiKey,
                    'type' => $type,
                    'number' => $formattedNumber,
                    'phone' => $formattedNumber,
                    'senderid' => $senderId,
                    'message' => $message,
                ]);

            if (!$response->successful()) {
                Log::error('BulkSMSBD Net HTTP error', [
                    'status' => $response->status(),
                ]);

                return [
                    'success' => false,
                    'message' => 'BulkSMSBD Net gateway request failed.',
                    'error' => 'HTTP ' . $response->status(),
                ];
            }

            $body = $response->json();

            if (is_array($body)) {
                $responseCode = (int) ($body['response_code'] ?? $body['code'] ?? $body['status_code'] ?? 0);
                $successVal = $body['success'] ?? null;
                $successMsg = $body['success_message'] ?? null;
                $errorMsg = $body['error_message'] ?? $body['error'] ?? null;
                $isErrorCode = $responseCode >= 1000 || ($responseCode > 0 && !in_array($responseCode, [200, 202], true));

                if (!empty($errorMsg) || $successVal === false || $successVal === 'false' || $isErrorCode) {
                    $error = !empty($errorMsg) ? $errorMsg : ($body['message'] ?? ('BulkSMSBD Net error (Code ' . $responseCode . ')'));
                    Log::warning('BulkSMSBD Net delivery failed', [
                        'phone' => substr($phone, -4),
                        'error' => $error,
                        'code' => $responseCode,
                    ]);

                    return [
                        'success' => false,
                        'message' => 'SMS পাঠাতে ব্যর্থ হয়েছে।',
                        'error' => $error,
                    ];
                }

                $isSuccess = ($responseCode === 202 || $responseCode === 200 || $successVal === true || $successVal === 'true' || !empty($successMsg) || !empty($body['message_id']));

                if ($isSuccess) {
                    Log::info('BulkSMSBD Net SMS delivered successfully', [
                        'phone' => substr($phone, -4),
                        'message_id' => $body['message_id'] ?? null,
                    ]);

                    return [
                        'success' => true,
                        'message' => $successMsg ?: ($body['message'] ?? 'SMS sent successfully via BulkSMSBD Net.'),
                        'error' => null,
                    ];
                }
            }

            $rawBody = trim((string) $response->body());
            $looksFailed = (bool) preg_match('/\b(fail|failed|error|invalid|insufficient|10\d\d)\b/i', $rawBody);
            if (
                !$looksFailed && (
                    stripos($rawBody, 'success') !== false ||
                    stripos($rawBody, 'submitted') !== false ||
                    (bool) preg_match('/^(ok|202|1000)\b/i', $rawBody)
                )
            ) {
                Log::info('BulkSMSBD Net SMS delivered successfully (plain text)', [
                    'phone' => substr($phone, -4),
                ]);

                return [
                    'success' => true,
                    'message' => 'SMS sent successfully via BulkSMSBD Net.',
                    'error' => null,
                ];
            }

            return [
                'success' => false,
                'message' => 'Invalid SMS gateway response.',
                'error' => 'Malformed response from BulkSMSBD Net',
            ];
        } catch (ConnectionException $e) {
            Log::warning('BulkSMSBD Net connection timeout', [
                'phone' => substr($phone, -4),
            ]);

            return [
                'success' => false,
                'message' => 'SMS gateway connection timeout.',
                'error' => 'Connection timeout',
            ];
        } catch (\Throwable $e) {
            Log::error('BulkSMSBD Net exception: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'SMS পাঠাতে সমস্যা হয়েছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।',
                'error' => 'Provider error',
            ];
        }
    }


    /**
     * Fallback logger driver
     */
    protected function logSms(string $phone, string $purpose): array
    {
        Log::info("SmsService [LOG]: OTP dispatched to phone ending in " . substr($phone, -4) . " for purpose: {$purpose}");
        return [
            'success' => true,
            'message' => 'SMS logged successfully.',
            'error' => null,
        ];
    }

    /**
     * Greenweb BD SMS Gateway
     */
    protected function sendViaGreenweb(string $phone, string $message): array
    {
        $token = Setting::get('sms_api_key') ?: config('services.sms.api_key');
        if (empty($token)) {
            return [
                'success' => false,
                'message' => 'SMS gateway credentials not configured.',
                'error' => 'Missing SMS API key',
            ];
        }

        $url = (string) config('services.sms.url', '');
        if ($url === '') {
            return [
                'success' => false,
                'message' => 'SMS gateway endpoint URL not configured.',
                'error' => 'Missing SMS URL',
            ];
        }
        $response = Http::connectTimeout(3)->timeout(6)->asForm()->post($url, [
            'token' => $token,
            'to' => $phone,
            'message' => $message,
        ]);

        if ($response->successful()) {
            return [
                'success' => true,
                'message' => 'SMS sent successfully via Greenweb.',
                'error' => null,
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to deliver SMS via gateway.',
            'error' => $response->body(),
        ];
    }

    /**
     * Generic REST SMS Gateway
     */
    protected function sendViaGenericHttp(string $phone, string $message): array
    {
        $url = config('services.sms.url');
        $apiKey = Setting::get('sms_api_key') ?: config('services.sms.api_key');
        $senderId = config('services.sms.sender_id') ?: Setting::get('sms_sender_id');

        if (empty($url) || empty($apiKey)) {
            return [
                'success' => false,
                'message' => 'SMS generic gateway URL or API key not configured.',
                'error' => 'Missing SMS configuration',
            ];
        }

        $response = Http::connectTimeout(3)->timeout(6)
            ->withHeaders(['Authorization' => 'Bearer ' . $apiKey])
            ->post($url, [
                'sender' => $senderId,
                'recipient' => $phone,
                'message' => $message,
            ]);

        if ($response->successful()) {
            return [
                'success' => true,
                'message' => 'SMS sent successfully.',
                'error' => null,
            ];
        }

        return [
            'success' => false,
            'message' => 'SMS delivery failed.',
            'error' => $response->body(),
        ];
    }

    /**
     * Check credit/SMS balance for Gateway 2 (BulkSMSBD ISMS)
     * Endpoint: https://isms.bulksmsbd.info/api/checkbalance?api_key=
     */
    public function checkBulksmsbdBalance(): array
    {
        $endpoint = static::getBulksmsbdBalanceEndpoint();
        $apiKey = Setting::get('bulksmsbd_api_key')
            ?: config('services.sms.bulksmsbd_api_key');

        if (empty($apiKey)) {
            return [
                'success' => false,
                'gateway' => 'Gateway 2 (BulkSMSBD ISMS)',
                'message' => 'BulkSMSBD API key is not configured.',
                'error' => 'Missing BulkSMSBD API key',
            ];
        }

        try {
            $response = Http::connectTimeout(3)->timeout(5)->get($endpoint, [
                'api_key' => $apiKey,
            ]);

            $body = $response->json();

            if (is_array($body)) {
                $balance = $body['balance'] ?? $body['current_balance'] ?? $body['data']['balance'] ?? null;
                $isFailed = ($body['status'] ?? '') === 'Failed' || isset($body['error']);

                if ($isFailed && $balance === null) {
                    $err = $body['error'] ?? $body['message'] ?? 'Failed to check balance';
                    return [
                        'success' => false,
                        'gateway' => 'Gateway 2 (BulkSMSBD ISMS)',
                        'balance' => null,
                        'message' => $err,
                        'error' => $err,
                    ];
                }

                if ($balance !== null) {
                    return [
                        'success' => true,
                        'gateway' => 'Gateway 2 (BulkSMSBD ISMS)',
                        'balance' => (string) $balance,
                        'message' => "Current Balance: {$balance}",
                        'raw' => $body,
                    ];
                }
            }

            // Fallback for plain text response
            $raw = trim($response->body());
            if (is_numeric($raw)) {
                return [
                    'success' => true,
                    'gateway' => 'Gateway 2 (BulkSMSBD ISMS)',
                    'balance' => $raw,
                    'message' => "Current Balance: {$raw}",
                ];
            }

            return [
                'success' => false,
                'gateway' => 'Gateway 2 (BulkSMSBD ISMS)',
                'message' => 'Unrecognized balance response.',
                'error' => !empty($raw) ? substr($raw, 0, 100) : 'Empty response',
            ];
        } catch (ConnectionException $e) {
            return [
                'success' => false,
                'gateway' => 'Gateway 2 (BulkSMSBD ISMS)',
                'message' => 'Balance check connection timeout.',
                'error' => 'Connection timeout',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'gateway' => 'Gateway 2 (BulkSMSBD ISMS)',
                'message' => 'Error checking balance: ' . $e->getMessage(),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check credit/SMS balance for Gateway 3 (BulkSMSBD Net)
     * Endpoint: http://bulksmsbd.net/api/getBalanceApi?api_key=
     */
    public function checkBulksmsbdNetBalance(): array
    {
        $endpoint = static::getBulksmsbdNetBalanceEndpoint();
        $apiKey = Setting::get('bulksmsbd_net_api_key')
            ?: config('services.sms.bulksmsbd_net_api_key');

        if (empty($apiKey)) {
            return [
                'success' => false,
                'gateway' => 'Gateway 3 (BulkSMSBD Net)',
                'message' => 'BulkSMSBD Net API key is not configured.',
                'error' => 'Missing BulkSMSBD Net API key',
            ];
        }

        try {
            $response = Http::connectTimeout(3)->timeout(5)->get($endpoint, [
                'api_key' => $apiKey,
            ]);

            $body = $response->json();

            if (is_array($body)) {
                $errorMsg = $body['error_message'] ?? null;
                $balance = $body['balance'] ?? $body['current_balance'] ?? null;
                $maskedBalance = $body['masked_balance'] ?? null;
                $nonMaskedBalance = $body['non_masked_balance'] ?? null;
                $responseCode = (int) ($body['response_code'] ?? $body['status_code'] ?? 0);

                if (!empty($errorMsg) || ($responseCode >= 1001 && $balance === null)) {
                    $err = $errorMsg ?: ($body['message'] ?? 'Failed to check balance');
                    return [
                        'success' => false,
                        'gateway' => 'Gateway 3 (BulkSMSBD Net)',
                        'balance' => null,
                        'message' => $err,
                        'error' => $err,
                    ];
                }

                if ($balance !== null) {
                    $msg = "Current Balance: {$balance}";
                    if ($maskedBalance !== null && $nonMaskedBalance !== null) {
                        $msg .= " (Masked: {$maskedBalance}, Non-Masked: {$nonMaskedBalance})";
                    }

                    return [
                        'success' => true,
                        'gateway' => 'Gateway 3 (BulkSMSBD Net)',
                        'balance' => (string) $balance,
                        'masked_balance' => $maskedBalance,
                        'non_masked_balance' => $nonMaskedBalance,
                        'message' => $msg,
                        'raw' => $body,
                    ];
                }
            }

            $raw = trim($response->body());
            if (is_numeric($raw)) {
                return [
                    'success' => true,
                    'gateway' => 'Gateway 3 (BulkSMSBD Net)',
                    'balance' => $raw,
                    'message' => "Current Balance: {$raw}",
                ];
            }

            return [
                'success' => false,
                'gateway' => 'Gateway 3 (BulkSMSBD Net)',
                'message' => 'Unrecognized balance response.',
                'error' => !empty($raw) ? substr($raw, 0, 100) : 'Empty response',
            ];
        } catch (ConnectionException $e) {
            return [
                'success' => false,
                'gateway' => 'Gateway 3 (BulkSMSBD Net)',
                'message' => 'Balance check connection timeout.',
                'error' => 'Connection timeout',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'gateway' => 'Gateway 3 (BulkSMSBD Net)',
                'message' => 'Error checking balance: ' . $e->getMessage(),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Dispatch balance inquiry for specified gateway or all gateways
     *
     * @param string $gateway 'gateway2' | 'gateway3' | 'all'
     * @return array
     */
    public function checkGatewayBalance(string $gateway = 'all'): array
    {
        if ($gateway === 'gateway2') {
            return $this->checkBulksmsbdBalance();
        }

        if ($gateway === 'gateway3') {
            return $this->checkBulksmsbdNetBalance();
        }

        $g2 = $this->checkBulksmsbdBalance();
        $g3 = $this->checkBulksmsbdNetBalance();

        return [
            'success' => ($g2['success'] || $g3['success']),
            'gateway2' => $g2,
            'gateway3' => $g3,
        ];
    }
}
