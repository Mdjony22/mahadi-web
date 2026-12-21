<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\User;
use App\Models\UserLoginLog;
use App\Services\OtpVerificationService;
use App\Services\TotpService;
use App\Services\QrCodeService;
use App\Services\IdentitySecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PlayerSecurityController extends Controller
{
    public function __construct(
        protected OtpVerificationService $otpService,
        protected TotpService $totpService
    ) {}

    /**
     * Resolve authenticated player across 'player' and default web guards
     */
    protected function resolvePlayer(): ?Player
    {
        $user = Auth::guard('player')->user() ?? Auth::user();
        if (!$user) {
            return null;
        }

        if ($user instanceof Player) {
            return $user;
        }

        return Player::where('username', $user->username)->first();
    }

    /*
    |--------------------------------------------------------------------------
    | 1. PHONE VERIFICATION (SMS OTP)
    |--------------------------------------------------------------------------
    */

    /**
     * Get player's phone verification and 2FA status
     */
    public function getSecurityStatus(Request $request): JsonResponse
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $remainingCodesCount = 0;
        if (is_array($player->two_factor_recovery_codes)) {
            foreach ($player->two_factor_recovery_codes as $codeItem) {
                if (empty($codeItem['used'])) {
                    $remainingCodesCount++;
                }
            }
        }

        return response()->json([
            'success' => true,
            'phone' => [
                'number' => $player->phone,
                'is_verified' => $player->isPhoneVerified(),
                'verified_at' => $player->phone_verified_at?->toIso8601String(),
                'verified_number' => $player->phone_verified_number,
            ],
            'two_factor' => [
                'is_enabled' => $player->hasTwoFactorEnabled(),
                'confirmed_at' => $player->two_factor_confirmed_at?->toIso8601String(),
                'remaining_recovery_codes' => $remainingCodesCount,
            ],
        ]);
    }

    /**
     * Send phone verification SMS OTP to player's registered number
     */
    public function sendPhoneOtp(Request $request): JsonResponse
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        if (empty($player->phone)) {
            return response()->json([
                'success' => false,
                'message' => 'আপনার অ্যাকাউন্টে কোনো ফোন নম্বর যুক্ত করা নেই। প্রোফাইল এডিট করে নম্বর যুক্ত করুন।'
            ], 422);
        }

        if ($player->isPhoneVerified()) {
            return response()->json([
                'success' => false,
                'message' => 'আপনার ফোন নম্বরটি ইতিমধ্যে ভেরিফাই করা হয়েছে।'
            ], 422);
        }

        $result = $this->otpService->sendOtp($player->phone, 'phone_verification', $player, $request->ip());

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Verify phone OTP code
     */
    public function verifyPhoneOtp(Request $request): JsonResponse
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $rawCode = $request->input('code') ?? $request->input('otp') ?? $request->input('totp_code') ?? $request->input('verification_code') ?? $request->input('two_factor_code') ?? '';
        $code = trim((string) $rawCode);
        $request->merge([
            'code' => $code,
            'otp'  => $code,
        ]);

        $request->validate([
            'code' => 'required|string|min:4|max:10',
        ], [
            'code.required' => \App\Support\PlayerLang::pick('ভেরিফিকেশন কোড দেওয়া আবশ্যক।', 'The verification code is required.'),
            'code.min' => 'ওটিপি কোড কমপক্ষে ৪ সংখ্যার হতে হবে।',
            'code.max' => 'ওটিপি কোড সর্বোচ্চ ১০ সংখ্যার হতে হবে।',
        ]);

        $result = $this->otpService->verifyOtp($player->phone, $code, 'phone_verification', $player);

        if ($result['success']) {
            // Also mirror to User model if applicable
            $user = User::where('username', $player->username)->first();
            if ($user) {
                $user->phone_verified_at = $player->phone_verified_at;
                $user->phone_verified_number = $player->phone_verified_number;
                $user->save();
            }
        }

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. FORGOT / RESET PASSWORD WITH SMS OTP
    |--------------------------------------------------------------------------
    */

    /**
     * Send password reset SMS OTP
     */
    public function sendPasswordResetOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
        ]);

        $phone = trim($request->phone);
        $cleanPhone = app(\App\Services\SmsService::class)->formatPhoneNumber($phone);

        if (!app(\App\Services\SmsService::class)->isValidBangladeshiNumber($cleanPhone)) {
            return response()->json([
                'success' => false,
                'message' => 'অনুগ্রহ করে একটি সঠিক বাংলাদেশী মোবাইল নম্বর প্রদান করুন (০১-০১৯ অথবা ৮৮০১-৮৮০১৯)।',
            ], 422);
        }

        $player = Player::where('phone', $cleanPhone)
            ->orWhere('phone', $phone)
            ->first();

        // Enforce anti-enumeration: return identical generic response whether phone exists or not
        if (!$player) {
            return response()->json([
                'success' => true,
                'message' => 'যদি নম্বরটি আমাদের রেকর্ডে থাকে, তবে একটি ওটিপি কোড পাঠানো হয়েছে।',
                'cooldown' => 60,
            ]);
        }

        $result = $this->otpService->sendOtp($cleanPhone, 'password_reset', $player, $request->ip());

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'rate_limited' => $result['rate_limited'] ?? false,
                'message' => $result['message'],
                'cooldown' => $result['cooldown'] ?? 0,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'cooldown' => $result['cooldown'] ?? 60,
        ]);
    }

    /**
     * Verify password reset OTP and obtain single-use reset token
     */
    public function verifyPasswordResetOtp(Request $request): JsonResponse
    {
        $rawCode = $request->input('code') ?? $request->input('otp') ?? $request->input('totp_code') ?? $request->input('verification_code') ?? $request->input('two_factor_code') ?? '';
        $code = trim((string) $rawCode);
        $request->merge([
            'code' => $code,
            'otp'  => $code,
        ]);

        $request->validate([
            'phone' => 'required|string',
            'code'  => 'required|string|min:4|max:10',
        ], [
            'code.required'  => \App\Support\PlayerLang::pick('ভেরিফিকেশন কোড দেওয়া আবশ্যক।', 'The verification code is required.'),
            'phone.required' => \App\Support\PlayerLang::pick('মোবাইল নম্বর দেওয়া আবশ্যক।', 'Phone number is required.'),
            'code.min'       => 'ওটিপি কোড কমপক্ষে ৪ সংখ্যার হতে হবে।',
            'code.max'       => 'ওটিপি কোড সর্বোচ্চ ১০ সংখ্যার হতে হবে।',
        ]);

        $phone = trim($request->phone);
        $result = $this->otpService->verifyOtp($phone, $code, 'password_reset');

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'reset_token' => $result['token'],
            'message' => 'ওটিপি সফলভাবে যাচাই করা হয়েছে! এবার নতুন পাসওয়ার্ড সেট করুন।',
        ]);
    }

    /**
     * Complete password reset using verified single-use reset token
     */
    public function completePasswordReset(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'reset_token' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $phone = trim($request->phone);
        $isValid = $this->otpService->validateAndConsumeToken($phone, 'password_reset', $request->reset_token);

        if (!$isValid) {
            return response()->json([
                'success' => false,
                'message' => 'রিসেট টোকেনটি সঠিক নয় অথবা এর মেয়াদ শেষ হয়ে গেছে। অনুগ্রহ করে পুনরায় চেষ্টা করুন।',
            ], 422);
        }

        $cleanPhone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($cleanPhone, '880') && strlen($cleanPhone) === 13) {
            $cleanPhone = '0' . substr($cleanPhone, 3);
        }

        $player = Player::where('phone', $cleanPhone)
            ->orWhere('phone', $phone)
            ->first();

        if (!$player) {
            return response()->json([
                'success' => false,
                'message' => 'অ্যাকাউন্ট পাওয়া যায়নি।',
            ], 404);
        }

        $player->password = Hash::make($request->password);
        $player->save();

        $user = User::where('username', $player->username)->first();
        if ($user && (int) $user->id !== (int) $player->id) {
            $user->password = $player->password;
            $user->save();
        }

        // Password reset => every existing session / remember-me cookie of this account is revoked
        $player->invalidateOtherSessions();

        return response()->json([
            'success' => true,
            'message' => 'পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে! নতুন পাসওয়ার্ড দিয়ে লগইন করুন।',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. REGISTRATION-TIME SMS OTP VERIFICATION (OPTIONAL SETTING)
    |--------------------------------------------------------------------------
    */

    /**
     * Send OTP for new player registration (used when registration setting is ON)
     */
    public function sendRegistrationOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
        ]);

        $phone = trim($request->phone);
        $cleanPhone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($cleanPhone, '880') && strlen($cleanPhone) === 13) {
            $cleanPhone = '0' . substr($cleanPhone, 3);
        }

        if (Player::where('phone', $cleanPhone)->orWhere('phone', $phone)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'এই ফোন নম্বর দিয়ে ইতিমধ্যে একটি একাউন্ট নিবন্ধিত রয়েছে।',
            ], 422);
        }

        $result = $this->otpService->sendOtp($cleanPhone, 'registration', null, $request->ip());

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    public function verifyRegistrationOtp(Request $request): JsonResponse
    {
        $rawCode = $request->input('code') ?? $request->input('otp') ?? $request->input('totp_code') ?? $request->input('verification_code') ?? '';
        $code = trim((string) $rawCode);
        $request->merge([
            'code' => $code,
            'otp'  => $code,
        ]);

        $request->validate([
            'phone' => 'required|string',
            'code'  => 'required|string|min:4|max:10',
        ], [
            'code.required'  => \App\Support\PlayerLang::pick('ভেরিফিকেশন কোড দেওয়া আবশ্যক।', 'The verification code is required.'),
            'phone.required' => \App\Support\PlayerLang::pick('মোবাইল নম্বর দেওয়া আবশ্যক।', 'Phone number is required.'),
            'code.min'       => 'ওটিপি কোড কমপক্ষে ৪ সংখ্যার হতে হবে।',
            'code.max'       => 'ওটিপি কোড সর্বোচ্চ ১০ সংখ্যার হতে হবে।',
        ]);

        $result = $this->otpService->verifyOtp($request->phone, $code, 'registration');

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'registration_token' => $result['token'],
            'token' => $result['token'],
            'message' => 'ফোন নম্বর ওটিপি সফলভাবে যাচাই করা হয়েছে!',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. GOOGLE AUTHENTICATOR (2FA) MANAGEMENT
    |--------------------------------------------------------------------------
    */

    /**
     * Initialize 2FA setup (returns secret, QR code, and recovery codes for confirmation)
     */
    public function initTwoFactorSetup(Request $request): JsonResponse
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        if ($player->hasTwoFactorEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'গুগল অথেন্টিকেটর ইতিমধ্যে সক্রিয় রয়েছে।'
            ], 422);
        }

        $secret = $this->totpService->generateSecret(16);
        $appName = \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform');
        $otpAuthUri = $this->totpService->getOtpAuthUri($player->username, $secret, $appName);
        $recovery = $this->totpService->generateRecoveryCodes(8);

        // Store temporary setup payload in cache for 15 minutes
        Cache::put("2fa_setup_{$player->id}", [
            'secret' => $secret,
            'recovery_hashed' => $recovery['hashed'],
            'created_at' => now(),
        ], 900);

        $qrSvg = app(QrCodeService::class)->generateSvg($otpAuthUri, 200);
        $qrUrl = app(QrCodeService::class)->generateQrUrl($otpAuthUri, 200);

        return response()->json([
            'success' => true,
            'secret' => $secret,
            'otpauth_uri' => $otpAuthUri,
            'qr_svg' => $qrSvg,
            'qr_code_svg' => $qrSvg,
            'qr_url' => $qrUrl,
            'qr_code_url' => $qrUrl,
            'recovery_codes' => $recovery['plain'],
            'message' => 'গুগল অথেন্টিকেটর অ্যাপে QR কোড স্ক্যান করুন অথবা কোডটি ম্যানুয়ালি প্রবেশ করান।',
        ]);
    }

    /**
     * Confirm 2FA setup by entering the current 6-digit TOTP code
     */
    public function confirmTwoFactorSetup(Request $request): JsonResponse
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $rawCode = $request->input('code') ?? $request->input('otp') ?? $request->input('totp_code') ?? $request->input('verification_code') ?? $request->input('two_factor_code') ?? '';
        $code = trim((string) $rawCode);
        $request->merge([
            'code' => $code,
            'otp'  => $code,
        ]);

        $request->validate([
            'code' => 'required|string|size:6',
        ], [
            'code.required' => \App\Support\PlayerLang::pick('৬-সংখ্যার গুগল অথেন্টিকেটর কোড দিন।', 'The 6-digit authenticator code is required.'),
            'code.size'     => 'কোডটি অবশ্যই ৬ সংখ্যার হতে হবে।',
        ]);

        $setupData = Cache::get("2fa_setup_{$player->id}");
        if (!$setupData || empty($setupData['secret'])) {
            return response()->json([
                'success' => false,
                'message' => 'সেটআপ সেশন মেয়াদোত্তীর্ণ হয়ে গেছে। অনুগ্রহ করে পুনরায় শুরু করুন।'
            ], 422);
        }

        $isValid = $this->totpService->verifyCode($setupData['secret'], $request->code, 1, null, $player);
        if (!$isValid) {
            return response()->json([
                'success' => false,
                'message' => 'অথেন্টিকেটর কোডটি সঠিক নয়! আপনার অ্যাপে প্রদর্শিত সঠিক ৬-সংখ্যার কোডটি দিন।'
            ], 422);
        }

        // Enable 2FA on player record
        $player->two_factor_secret = $setupData['secret'];
        $player->two_factor_enabled = true;
        $player->two_factor_confirmed_at = now();
        $player->two_factor_recovery_codes = $setupData['recovery_hashed'];
        $player->save();

        // Clear setup cache
        Cache::forget("2fa_setup_{$player->id}");

        // Mirror to User model
        $user = User::where('username', $player->username)->first();
        if ($user) {
            $user->two_factor_secret = $player->two_factor_secret;
            $user->two_factor_enabled = true;
            $user->two_factor_confirmed_at = $player->two_factor_confirmed_at;
            $user->two_factor_recovery_codes = $player->two_factor_recovery_codes;
            $user->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'অভিনন্দন! আপনার অ্যাকাউন্টে Google Authenticator 2FA সফলভাবে সক্রিয় করা হয়েছে।',
        ]);
    }

    /**
     * Disable 2FA with password and valid current TOTP code or recovery code
     */
    public function disableTwoFactor(Request $request): JsonResponse
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        if (!$player->hasTwoFactorEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'গুগল অথেন্টিকেটর ইতিমধ্যে নিষ্ক্রিয় রয়েছে।'
            ], 422);
        }

        $rawCode = $request->input('code') ?? $request->input('otp') ?? $request->input('totp_code') ?? $request->input('verification_code') ?? $request->input('two_factor_code') ?? '';
        $code = trim((string) $rawCode);
        $request->merge([
            'code' => $code,
            'otp'  => $code,
        ]);

        $request->validate([
            'password' => 'required|string',
            'code'     => 'required|string',
        ], [
            'code.required'     => \App\Support\PlayerLang::pick('অথেন্টিকেটর কোড দিন।', 'Authenticator code is required.'),
            'password.required' => 'পাসওয়ার্ড প্রদান করা আবশ্যক।',
        ]);

        if (!Hash::check($request->password, $player->password)) {
            return response()->json([
                'success' => false,
                'message' => 'অ্যাকাউন্টের পাসওয়ার্ড সঠিক নয়।'
            ], 422);
        }

        $code = trim($request->code);
        $isTotpValid = $this->totpService->verifyCode($player->two_factor_secret, $code, 1, null, $player);
        $isRecoveryValid = false;

        if (!$isTotpValid) {
            $isRecoveryValid = $this->totpService->verifyAndConsumeRecoveryCode($player, $code);
        }

        if (!$isTotpValid && !$isRecoveryValid) {
            return response()->json([
                'success' => false,
                'message' => 'প্রদত্ত অথেন্টিকেটর বা রিকভারি কোডটি সঠিক নয়।'
            ], 422);
        }

        // Disable 2FA
        $player->two_factor_enabled = false;
        $player->two_factor_secret = null;
        $player->two_factor_confirmed_at = null;
        $player->two_factor_recovery_codes = null;
        $player->save();

        $user = User::where('username', $player->username)->first();
        if ($user) {
            $user->two_factor_enabled = false;
            $user->two_factor_secret = null;
            $user->two_factor_confirmed_at = null;
            $user->two_factor_recovery_codes = null;
            $user->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Google Authenticator 2FA সফলভাবে নিষ্ক্রিয় করা হয়েছে।',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. 2FA LOGIN VERIFICATION CHALLENGE
    |--------------------------------------------------------------------------
    */

    /**
     * Complete login with 2FA TOTP code or recovery code
     */
    /**
     * Show Web Blade view for 2FA challenge fallback
     */
    public function showLoginTwoFactor(Request $request)
    {
        $token = session('2fa_challenge_token') ?? $request->query('token');
        if (!$token || !Cache::has("2fa_challenge_{$token}")) {
            return redirect()->route('login')->with('error', 'লগইন সেশন পাওয়া যায়নি বা মেয়াদ শেষ হয়ে গেছে।');
        }
        return view('auth.login_2fa', compact('token'));
    }

    /**
     * Verify login 2FA challenge code and establish player session
     */
    public function verifyLoginTwoFactor(Request $request)
    {
        $isJson = $request->expectsJson() || $request->is('api/*') || $request->ajax();

        $rawCode = $request->input('code') ?? $request->input('otp') ?? $request->input('totp_code') ?? $request->input('verification_code') ?? $request->input('two_factor_code') ?? '';
        $code = trim((string) $rawCode);
        $request->merge([
            'code' => $code,
            'otp'  => $code,
        ]);

        $request->validate([
            'challenge_token' => 'required|string',
            'code'            => 'required|string',
        ], [
            'code.required'            => \App\Support\PlayerLang::pick('অথেন্টিকেটর বা রিকভারি কোড দিন।', 'Authenticator or recovery code is required.'),
            'challenge_token.required' => 'লগইন সেশন টোকেন দেওয়া আবশ্যক।',
        ]);

        $challenge = Cache::get("2fa_challenge_{$request->challenge_token}");
        if (!$challenge || empty($challenge['player_id'])) {
            $msg = 'লগইন সেশন মেয়াদোত্তীর্ণ হয়ে গেছে। অনুগ্রহ করে পুনরায় ইউজারনেম ও পাসওয়ার্ড দিয়ে লগইন করুন।';
            return $isJson ? response()->json(['success' => false, 'message' => $msg], 422) : redirect()->route('login')->with('error', $msg);
        }

        $player = Player::find($challenge['player_id']);
        if (!$player || !$player->hasTwoFactorEnabled()) {
            $msg = 'অ্যাকাউন্ট ভ্যালিডেশন ব্যর্থ হয়েছে।';
            return $isJson ? response()->json(['success' => false, 'message' => $msg], 422) : redirect()->route('login')->with('error', $msg);
        }

        $code = trim($request->code);
        $isTotpValid = $this->totpService->verifyCode($player->two_factor_secret, $code, 1, null, $player);
        $isRecoveryValid = false;

        if (!$isTotpValid) {
            $isRecoveryValid = $this->totpService->verifyAndConsumeRecoveryCode($player, $code);
        }

        if (!$isTotpValid && !$isRecoveryValid) {
            // Destroy the challenge after 5 wrong codes so it cannot be brute-forced within its 5-minute lifetime
            $challenge['failed_attempts'] = (int) ($challenge['failed_attempts'] ?? 0) + 1;
            if ($challenge['failed_attempts'] >= 5) {
                Cache::forget("2fa_challenge_{$request->challenge_token}");
                $lockMsg = \App\Support\PlayerLang::pick('অনেকবার ভুল কোড দেওয়া হয়েছে। অনুগ্রহ করে পুনরায় ইউজারনেম ও পাসওয়ার্ড দিয়ে লগইন করুন।', 'Too many wrong codes. Please log in again with your username and password.');
                return $isJson ? response()->json(['success' => false, 'message' => $lockMsg], 422) : redirect()->route('login')->with('error', $lockMsg);
            }
            Cache::put("2fa_challenge_{$request->challenge_token}", $challenge, now()->addMinutes(5));
            $msg = 'অথেন্টিকেটর বা রিকভারি কোডটি সঠিক নয়।';
            return $isJson ? response()->json(['success' => false, 'message' => $msg], 422) : redirect()->back()->with('error', $msg);
        }

        // Code valid! Clear challenge
        Cache::forget("2fa_challenge_{$request->challenge_token}");
        session()->forget('2fa_challenge_token');

        // Check if player active
        $isPlayerActive = ($player->status === 'active') && (bool)($player->is_active ?? true);
        if (!$isPlayerActive) {
            $msg = 'Your account has been suspended or blocked by administrator.';
            return $isJson ? response()->json(['success' => false, 'message' => $msg], 403) : redirect()->route('login')->with('error', $msg);
        }

        // Authenticate player
        Auth::guard('player')->login($player, (bool)($challenge['remember'] ?? false));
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

        if (!$isJson) {
            return redirect()->route('profile.index')->with('success', 'Logged in successfully!');
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged in successfully!',
            'user' => [
                'id' => $player->id,
                'name' => $player->name,
                'username' => $player->username,
                'phone' => $player->phone,
                'balance' => (float)$player->balance,
            ],
        ]);
    }
}
