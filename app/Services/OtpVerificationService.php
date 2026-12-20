<?php

namespace App\Services;

use App\Models\Player;
use App\Models\PlayerOtpVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OtpVerificationService
{
    /**
     * Maximum allowed OTP send attempts within rolling 60 minutes
     */
    public const MAX_HOURLY_ATTEMPTS = 3;

    /**
     * Cooldown period between resend requests in seconds
     */
    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * OTP validity lifetime in minutes
     */
    public const OTP_EXPIRY_MINUTES = 5;

    /**
     * Maximum incorrect verification attempts per OTP challenge
     */
    public const MAX_VERIFY_ATTEMPTS = 5;

    public function __construct(
        protected SmsService $smsService
    ) {}

    /**
     * Clean and format phone number for storage and verification
     */
    public static function cleanPhoneNumber(string $phone): string
    {
        return app(SmsService::class)->formatPhoneNumber($phone);
    }

    /**
     * Send OTP for specific purpose with strict rolling 60-minute rate limit (<= 3 attempts/hr)
     *
     * @param string $phone
     * @param string $purpose phone_verification | withdrawal_verification | password_reset | registration
     * @param Player|null $player
     * @param string|null $ip
     * @return array ['success' => bool, 'message' => string, 'cooldown' => int, 'rate_limited' => ?bool]
     */
    public function sendOtp(string $phone, string $purpose, ?Player $player = null, ?string $ip = null): array
    {
        $cleanPhone = $this->smsService->formatPhoneNumber($phone);

        // 1. Validate phone number format
        if (!$this->smsService->isValidBangladeshiNumber($cleanPhone)) {
            return [
                'success' => false,
                'message' => 'সঠিক বাংলাদেশী মোবাইল নম্বর প্রদান করুন (০১-০১৯ অথবা ৮৮০১-৮৮০১৯)।',
                'cooldown' => 0,
            ];
        }

        // 2. Resolve associated player identity if not explicitly passed
        if (!$player) {
            $player = Player::where('phone', $cleanPhone)->first();
        }

        // 3. Atomically evaluate limits and reserve slot inside DB transaction
        $reservationResult = DB::transaction(function () use ($cleanPhone, $purpose, $player, $ip) {
            $windowStart = now()->subMinutes(60);

            // A. Check rolling 60-minute window limit across ALL purposes
            $hourlyQuery = PlayerOtpVerification::where('created_at', '>=', $windowStart)
                ->where(function ($query) use ($player, $cleanPhone) {
                    if ($player) {
                        $query->where('player_id', $player->id)
                              ->orWhere('phone', $cleanPhone);
                    } else {
                        $query->where('phone', $cleanPhone);
                    }
                });

            $hourlyCount = (clone $hourlyQuery)->lockForUpdate()->count();

            if ($hourlyCount >= self::MAX_HOURLY_ATTEMPTS) {
                // Find oldest attempt in current rolling window to determine unlock time
                $oldestAttempt = (clone $hourlyQuery)->orderBy('created_at', 'asc')->first();
                $retryAfterSeconds = $oldestAttempt
                    ? max(1, now()->diffInSeconds($oldestAttempt->created_at->addMinutes(60), false))
                    : 3600;
                $retryAfterMinutes = max(1, (int) ceil($retryAfterSeconds / 60));

                return [
                    'allowed' => false,
                    'error_type' => 'rate_limit',
                    'message' => "আপনি ১ ঘণ্টায় সর্বোচ্চ ৩ বার ওটিপি পাঠাতে পারবেন। অনুগ্রহ করে {$retryAfterMinutes} মিনিট অপেক্ষা করুন।",
                    'cooldown' => $retryAfterSeconds,
                    'retry_after' => $retryAfterSeconds,
                ];
            }

            // B. Check 60-second resend cooldown
            $recentActiveOtp = PlayerOtpVerification::where('phone', $cleanPhone)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->where('resend_available_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($recentActiveOtp) {
                $secondsLeft = max(1, now()->diffInSeconds($recentActiveOtp->resend_available_at, false));
                return [
                    'allowed' => false,
                    'error_type' => 'cooldown',
                    'message' => "পুনরায় ওটিপি পাঠাতে অনুগ্রহ করে {$secondsLeft} সেকেন্ড অপেক্ষা করুন।",
                    'cooldown' => $secondsLeft,
                    'retry_after' => $secondsLeft,
                ];
            }

            // C. Invalidate any older unconsumed OTPs for this phone & purpose
            PlayerOtpVerification::where('phone', $cleanPhone)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->update([
                    'consumed_at' => now(), // marked as superseded
                ]);

            // D. Generate cryptographically secure 6-digit OTP
            $otpCode = (string) random_int(100000, 999999);
            $otpHash = Hash::make($otpCode);

            // E. Atomically reserve challenge record
            $otpRecord = PlayerOtpVerification::create([
                'player_id' => $player?->id,
                'phone' => $cleanPhone,
                'otp_hash' => $otpHash,
                'purpose' => $purpose,
                'attempts' => 0,
                'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS),
                'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'ip_address' => $ip,
            ]);

            return [
                'allowed' => true,
                'otp_record' => $otpRecord,
                'otp_code' => $otpCode,
            ];
        });

        if (!$reservationResult['allowed']) {
            return [
                'success' => false,
                'rate_limited' => ($reservationResult['error_type'] ?? '') === 'rate_limit',
                'message' => $reservationResult['message'],
                'cooldown' => $reservationResult['cooldown'] ?? 0,
                'retry_after' => $reservationResult['retry_after'] ?? 0,
            ];
        }

        $otpRecord = $reservationResult['otp_record'];
        $otpCode = $reservationResult['otp_code'];

        // 4. Dispatch SMS via SmsService
        $smsResult = $this->smsService->sendOtp($cleanPhone, $otpCode, $purpose);

        if (!$smsResult['success']) {
            // Keep the record in DB so it counts against the 3-per-hour limit (preventing infinite spam attacks),
            // but mark it consumed so an unsent code cannot be verified.
            $otpRecord->update(['consumed_at' => now()]);

            Log::warning("OtpVerificationService: Failed to deliver OTP SMS to " . substr($cleanPhone, -4) . ": " . ($smsResult['error'] ?? 'Unknown error'));

            return [
                'success' => false,
                'message' => $smsResult['message'] ?: 'এসএমএস পাঠাতে ব্যর্থ হয়েছে। অনুগ্রহ করে পুনরায় চেষ্টা করুন।',
                'cooldown' => 0,
            ];
        }

        return [
            'success' => true,
            'message' => 'আপনার মোবাইল নম্বরে একটি ৬-সংখ্যার ওটিপি কোড পাঠানো হয়েছে।',
            'cooldown' => self::RESEND_COOLDOWN_SECONDS,
            'expires_in' => self::OTP_EXPIRY_MINUTES * 60,
        ];
    }

    /**
     * Verify submitted OTP code
     *
     * @param string $phone
     * @param string $code
     * @param string $purpose
     * @param Player|null $player
     * @return array ['success' => bool, 'message' => string, 'token' => ?string]
     */
    public function verifyOtp(string $phone, string $code, string $purpose, ?Player $player = null): array
    {
        $cleanPhone = $this->smsService->formatPhoneNumber($phone);
        $cleanCode = trim($code);

        if (empty($cleanCode) || strlen($cleanCode) < 4) {
            return [
                'success' => false,
                'message' => 'সঠিক ওটিপি কোড লিখুন।',
                'token' => null,
            ];
        }

        return DB::transaction(function () use ($cleanPhone, $cleanCode, $purpose, $player) {
            $otpRecord = PlayerOtpVerification::where('phone', $cleanPhone)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$otpRecord) {
                return [
                    'success' => false,
                    'message' => 'ওটিপি কোডটি সঠিক নয় অথবা এর মেয়াদ শেষ হয়ে গেছে।',
                    'token' => null,
                ];
            }

            // Bind challenge to player if authenticated
            if ($player && $otpRecord->player_id && (int)$otpRecord->player_id !== (int)$player->id) {
                return [
                    'success' => false,
                    'message' => 'অননুমোদিত ওটিপি যাচাই প্রচেষ্টা।',
                    'token' => null,
                ];
            }

            if ($otpRecord->hasExceededAttempts(self::MAX_VERIFY_ATTEMPTS)) {
                $otpRecord->update(['consumed_at' => now()]);
                return [
                    'success' => false,
                    'message' => 'সর্বোচ্চ প্রচেষ্টার সীমা অতিক্রান্ত হয়েছে। অনুগ্রহ করে নতুন ওটিপি পাঠান।',
                    'token' => null,
                ];
            }

            if (!$otpRecord->verifyCode($cleanCode)) {
                $remaining = max(0, self::MAX_VERIFY_ATTEMPTS - $otpRecord->attempts);
                return [
                    'success' => false,
                    'message' => "ভুল ওটিপি কোড! আর {$remaining} বার চেষ্টা করতে পারবেন।",
                    'token' => null,
                ];
            }

            // Code matches! Generate single-use verification token
            $token = $otpRecord->markAsVerified();

            // If this is for phone_verification and player is provided, persist verified status
            if ($purpose === 'phone_verification' && $player) {
                $player->phone_verified_at = now();
                $player->phone_verified_number = $cleanPhone;
                $player->save();

                // Mark OTP as consumed immediately since phone is now permanently verified
                $otpRecord->markAsConsumed();
            }

            return [
                'success' => true,
                'message' => 'ওটিপি সফলভাবে যাচাই করা হয়েছে!',
                'token' => $token,
            ];
        });
    }

    /**
     * Validate and consume a single-use token issued from a previous OTP verification
     * (e.g. for password_reset or registration)
     *
     * @param string $phone
     * @param string $purpose
     * @param string $token
     * @return bool
     */
    public function validateAndConsumeToken(string $phone, string $purpose, string $token): bool
    {
        $cleanPhone = $this->smsService->formatPhoneNumber($phone);
        $cleanToken = trim($token);

        if (empty($cleanToken)) {
            return false;
        }

        return DB::transaction(function () use ($cleanPhone, $purpose, $cleanToken) {
            $otpRecord = PlayerOtpVerification::where('phone', $cleanPhone)
                ->where('purpose', $purpose)
                ->where('token', $cleanToken)
                ->whereNotNull('verified_at')
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$otpRecord) {
                return false;
            }

            $otpRecord->markAsConsumed();
            return true;
        });
    }
}
