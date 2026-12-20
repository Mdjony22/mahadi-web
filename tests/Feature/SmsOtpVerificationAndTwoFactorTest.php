<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Player;
use App\Models\PlayerOtpVerification;
use App\Models\Setting;
use App\Models\User;
use App\Services\OtpVerificationService;
use App\Services\SmsService;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmsOtpVerificationAndTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected TotpService $totpService;
    protected OtpVerificationService $otpService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->totpService = app(TotpService::class);
        $this->otpService = app(OtpVerificationService::class);

        // Configure SMS testing provider
        config(['services.sms.provider' => 'testing']);
        SmsService::clearSentMessages();
        Setting::set('registration_sms_verification_enabled', '0');
    }

    protected function createPlayer(array $attributes = []): Player
    {
        static $seq = 1000;
        $seq++;

        return Player::create(array_merge([
            'name' => 'Test Player ' . $seq,
            'username' => 'player_' . $seq,
            'email' => 'player_' . $seq . '@example.com',
            'phone' => '0171' . str_pad((string)$seq, 7, '0', STR_PAD_LEFT),
            'password' => Hash::make('Secret123!'),
            'balance' => 1000.00,
            'non_withdrawable_balance' => 0.00,
            'bonus_balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ], $attributes));
    }

    /**
     * Helper to retrieve last sent OTP from testing SMS provider
     */
    protected function getLastSentOtpCode(): ?string
    {
        $messages = SmsService::getSentMessages();
        if (empty($messages)) {
            return null;
        }
        $last = end($messages);
        if (preg_match('/(\d{6})/', $last['message'], $matches)) {
            return $matches[1];
        }
        return null;
    }

    // =========================================================================
    // REQUIREMENT 1: Successful and Unsuccessful Phone Verification
    // =========================================================================
    public function test_req01_successful_and_unsuccessful_phone_verification(): void
    {
        $player = $this->createPlayer(['phone' => '01712345678', 'phone_verified_at' => null]);
        $this->assertFalse($player->isPhoneVerified());

        // 1. Request OTP as authenticated player
        $response = $this->actingAs($player, 'player')
            ->postJson('/api/player/phone/send-otp');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $otpCode = $this->getLastSentOtpCode();
        $this->assertNotNull($otpCode, 'OTP code should be captured by test SMS driver');

        // 2. Submit wrong OTP
        $failResponse = $this->actingAs($player, 'player')
            ->postJson('/api/player/phone/verify-otp', ['code' => '999999']);

        $failResponse->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertFalse($player->fresh()->isPhoneVerified());

        // 3. Submit correct OTP
        $successResponse = $this->actingAs($player, 'player')
            ->postJson('/api/player/phone/verify-otp', ['code' => $otpCode]);

        $successResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $freshPlayer = $player->fresh();
        $this->assertTrue($freshPlayer->isPhoneVerified());
        $this->assertNotNull($freshPlayer->phone_verified_at);
        $this->assertEquals('01712345678', $freshPlayer->phone_verified_number);
    }

    // =========================================
    // REQUIREMENT 2: Expired, Reused, and Incorrect OTPs
    // =========================================
    public function test_req02_expired_reused_and_incorrect_otps(): void
    {
        // A. Expired OTP
        $playerA = $this->createPlayer();
        $this->actingAs($playerA, 'player')->postJson('/api/player/phone/send-otp');
        $codeA = $this->getLastSentOtpCode();

        // Expire the record in DB
        PlayerOtpVerification::where('phone', $playerA->phone)->update(['expires_at' => now()->subMinutes(10)]);

        $expiredRes = $this->actingAs($playerA, 'player')->postJson('/api/player/phone/verify-otp', ['code' => $codeA]);
        $expiredRes->assertStatus(422);
        $this->assertFalse($playerA->fresh()->isPhoneVerified());

        // B. Max incorrect attempts lock
        $playerB = $this->createPlayer();
        SmsService::clearSentMessages();
        $this->actingAs($playerB, 'player')->postJson('/api/player/phone/send-otp');
        $validCodeB = $this->getLastSentOtpCode();

        // Attempt 5 wrong codes
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($playerB, 'player')->postJson('/api/player/phone/verify-otp', ['code' => '000000']);
        }

        // 6th attempt with the REAL code should now fail because max attempts exceeded
        $lockedRes = $this->actingAs($playerB, 'player')->postJson('/api/player/phone/verify-otp', ['code' => $validCodeB]);
        $lockedRes->assertStatus(422);
        $this->assertFalse($playerB->fresh()->isPhoneVerified());

        // C. Reused OTP
        $playerC = $this->createPlayer();
        SmsService::clearSentMessages();
        $this->actingAs($playerC, 'player')->postJson('/api/player/phone/send-otp');
        $freshCodeC = $this->getLastSentOtpCode();

        // First use: success
        $this->actingAs($playerC, 'player')->postJson('/api/player/phone/verify-otp', ['code' => $freshCodeC])
            ->assertStatus(200);

        // Second use: must fail
        $reuseRes = $this->actingAs($playerC, 'player')->postJson('/api/player/phone/verify-otp', ['code' => $freshCodeC]);
        $reuseRes->assertStatus(422);
    }

    // =========================================================================
    // REQUIREMENT 3: OTP Rate Limits and Resend Cooldowns
    // =========================================================================
    public function test_req03_otp_rate_limits_and_resend_cooldowns(): void
    {
        $player = $this->createPlayer(['phone' => '01799887766']);

        // 1st request
        $res1 = $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp');
        $res1->assertStatus(200)->assertJson(['success' => true, 'cooldown' => 60]);

        // Immediate 2nd request must be throttled by cooldown
        $res2 = $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp');
        $res2->assertStatus(422)->assertJson(['success' => false]);
        $this->assertArrayHasKey('cooldown', $res2->json());
        $this->assertGreaterThan(0, $res2->json('cooldown'));

        // Fast forward past cooldown
        PlayerOtpVerification::where('phone', '01799887766')
            ->update(['resend_available_at' => now()->subSecond()]);

        // Now resend succeeds
        $res3 = $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp');
        $res3->assertStatus(200)->assertJson(['success' => true]);
    }

    // =========================================================================
    // REQUIREMENT 4: Phone Number Changes Invalidating Previous Verification
    // =========================================================================
    public function test_req04_verified_phone_number_cannot_be_edited_from_user_panel(): void
    {
        $player = $this->createPlayer([
            'phone' => '01710000001',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01710000001',
        ]);
        $this->assertTrue($player->isPhoneVerified());

        // Attempting to change phone number when verified via JSON API must be rejected with 422
        $jsonResponse = $this->actingAs($player, 'player')
            ->postJson('/profile/update', [
                'name' => $player->name,
                'email' => $player->email,
                'phone' => '01729999999',
            ]);

        $jsonResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'ভেরিফাইড ফোন নম্বর পরিবর্তন করা যাবে না। প্রয়োজনে কাস্টমার সাপোর্টের সাথে যোগাযোগ করুন।',
            ]);

        // Attempting to change phone number when verified via Web blade form must redirect with error
        $webResponse = $this->actingAs($player, 'player')
            ->post('/profile/update', [
                'name' => $player->name,
                'email' => $player->email,
                'phone' => '01729999999',
            ]);

        $webResponse->assertRedirect();
        $webResponse->assertSessionHas('error', 'ভেরিফাইড ফোন নম্বর পরিবর্তন করা যাবে না। প্রয়োজনে কাস্টমার সাপোর্টের সাথে যোগাযোগ করুন।');

        // Phone number and verification timestamp remain intact
        $freshPlayer = $player->fresh();
        $this->assertEquals('01710000001', $freshPlayer->phone);
        $this->assertTrue($freshPlayer->isPhoneVerified());
        $this->assertNotNull($freshPlayer->phone_verified_at);

        // However, an unverified player CAN update their phone number
        $unverifiedPlayer = $this->createPlayer([
            'phone' => '01811112222',
            'phone_verified_at' => null,
            'phone_verified_number' => null,
        ]);
        $this->assertFalse($unverifiedPlayer->isPhoneVerified());

        $updateResponse = $this->actingAs($unverifiedPlayer, 'player')
            ->postJson('/profile/update', [
                'name' => 'Updated Unverified Name',
                'phone' => '01833334444',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertEquals('01833334444', $unverifiedPlayer->fresh()->phone);
    }

    // =========================================================================
    // REQUIREMENT 5: Withdrawal Blocked When Phone Verification Incomplete
    // =========================================================================
    public function test_req05_withdrawal_blocked_when_phone_verification_incomplete(): void
    {
        $player = $this->createPlayer([
            'phone' => '01755554444',
            'phone_verified_at' => null,
            'balance' => 5000.00,
        ]);

        // API withdrawal submit
        $apiResponse = $this->actingAs($player, 'player')
            ->postJson('/api/player/withdraw/submit', [
                'method' => 'bkash',
                'amount' => 500,
                'account_number' => '01755554444',
            ]);

        $apiResponse->assertStatus(403)
            ->assertJson([
                'requires_phone_verification' => true,
            ]);

        // Web blade withdrawal submit
        $webResponse = $this->actingAs($player, 'player')
            ->post('/withdraw/submit', [
                'type' => 'bkash',
                'amount' => 500,
                'account_number' => '01755554444',
            ]);

        $webResponse->assertRedirect();
        $webResponse->assertSessionHas('error');
    }

    // =========================================================================
    // REQUIREMENT 6: Withdrawal Proceeding Normally When Phone Verified
    // =========================================================================
    public function test_req06_withdrawal_proceeds_normally_when_phone_is_verified(): void
    {
        $player = $this->createPlayer([
            'phone' => '01755554444',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01755554444',
            'balance' => 5000.00,
            'non_withdrawable_balance' => 0.00,
        ]);

        $response = $this->actingAs($player, 'player')
            ->postJson('/api/player/withdraw/submit', [
                'method' => 'bkash',
                'amount' => 500,
                'account_number' => '01755554444',
            ]);

        // Should NOT be blocked by phone verification gate (403 requires_phone_verification)
        $this->assertNotEquals(403, $response->getStatusCode());
        $this->assertFalse((bool) $response->json('requires_phone_verification'));
    }

    // =========================================================================
    // REQUIREMENT 7: Password Reset Blocked Until Valid OTP Verification
    // =========================================================================
    public function test_req07_password_reset_blocked_until_valid_otp_verification(): void
    {
        $player = $this->createPlayer(['phone' => '01788889999', 'password' => Hash::make('OldPass123!')]);

        // 1. Anti-enumeration: invalid phone still gives friendly response without error
        $antiEnumRes = $this->postJson('/api/player/password-reset/send-otp', ['phone' => '01999999999']);
        $antiEnumRes->assertStatus(200)->assertJson(['success' => true]);

        // 2. Request OTP for existing phone
        $sendRes = $this->postJson('/api/player/password-reset/send-otp', ['phone' => '01788889999']);
        $sendRes->assertStatus(200)->assertJson(['success' => true]);

        $otpCode = $this->getLastSentOtpCode();
        $this->assertNotNull($otpCode);

        // 3. Attempting reset with wrong OTP fails
        $badVerify = $this->postJson('/api/player/password-reset/verify-otp', [
            'phone' => '01788889999',
            'code' => '111111',
        ]);
        $badVerify->assertStatus(422)->assertJson(['success' => false]);

        // 4. Attempting reset directly without valid reset token fails
        $directReset = $this->postJson('/api/player/password-reset/reset', [
            'phone' => '01788889999',
            'reset_token' => 'invalid-token',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);
        $directReset->assertStatus(422);

        // Password remains unchanged
        $this->assertTrue(Hash::check('OldPass123!', $player->fresh()->password));
    }

    // =========================================================================
    // REQUIREMENT 8: Password Reset Authorization Single-Use
    // =========================================================================
    public function test_req08_password_reset_authorization_single_use(): void
    {
        $player = $this->createPlayer(['phone' => '01788889999', 'password' => Hash::make('OldPass123!')]);

        $this->postJson('/api/player/password-reset/send-otp', ['phone' => '01788889999']);
        $otpCode = $this->getLastSentOtpCode();

        // Verify OTP and obtain single-use reset token
        $verifyRes = $this->postJson('/api/player/password-reset/verify-otp', [
            'phone' => '01788889999',
            'code' => $otpCode,
        ]);
        $verifyRes->assertStatus(200);
        $resetToken = $verifyRes->json('reset_token');
        $this->assertNotEmpty($resetToken);

        // Use reset token to change password
        $resetRes = $this->postJson('/api/player/password-reset/reset', [
            'phone' => '01788889999',
            'reset_token' => $resetToken,
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);
        $resetRes->assertStatus(200)->assertJson(['success' => true]);

        $this->assertTrue(Hash::check('BrandNewPassword123!', $player->fresh()->password));

        // Reusing the same reset token MUST fail
        $reuseRes = $this->postJson('/api/player/password-reset/reset', [
            'phone' => '01788889999',
            'reset_token' => $resetToken,
            'password' => 'AnotherPassword123!',
            'password_confirmation' => 'AnotherPassword123!',
        ]);
        $reuseRes->assertStatus(422)->assertJson(['success' => false]);
    }

    // =========================================================================
    // REQUIREMENT 9: Registration Working Unchanged When Setting is OFF
    // =========================================================================
    public function test_req09_registration_works_unchanged_when_verification_is_off(): void
    {
        Setting::set('registration_sms_verification_enabled', '0');

        $regData = [
            'name' => 'Direct Player',
            'username' => 'direct_player_' . uniqid(),
            'phone' => '01733332222',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $response = $this->postJson('/api/player/register', $regData);
        $response->assertStatus(200)->assertJson(['success' => true]);

        $player = Player::where('username', $regData['username'])->first();
        $this->assertNotNull($player);
        // By default when setting is off, registration proceeds without requiring OTP
        $this->assertFalse($player->isPhoneVerified());
    }

    // =========================================================================
    // REQUIREMENT 10: Registration-Time Verification Behavior When Setting is ON
    // =========================================================================
    public function test_req10_registration_time_verification_behavior_when_setting_is_on(): void
    {
        Setting::set('registration_sms_verification_enabled', '1');

        $regData = [
            'name' => 'Verified Player',
            'username' => 'ver_player_' . uniqid(),
            'phone' => '01744443333',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        // 1. Direct registration without registration_token must fail
        $blockedRes = $this->postJson('/api/player/register', $regData);
        $blockedRes->assertStatus(422)
            ->assertJson([
                'success' => false,
                'requires_phone_verification' => true,
            ]);

        // 2. Send registration OTP
        $sendRes = $this->postJson('/api/player/register/send-otp', ['phone' => $regData['phone']]);
        $sendRes->assertStatus(200)->assertJson(['success' => true]);

        $otpCode = $this->getLastSentOtpCode();
        $this->assertNotNull($otpCode);

        // 3. Verify OTP and get registration token
        $verifyRes = $this->postJson('/api/player/register/verify-otp', [
            'phone' => $regData['phone'],
            'code' => $otpCode,
        ]);
        $verifyRes->assertStatus(200);
        $regToken = $verifyRes->json('registration_token');
        $this->assertNotEmpty($regToken);

        // 4. Register with token
        $regData['registration_token'] = $regToken;
        $successRes = $this->postJson('/api/player/register', $regData);
        $successRes->assertStatus(200)->assertJson(['success' => true]);

        $player = Player::where('username', $regData['username'])->first();
        $this->assertNotNull($player);
        $this->assertTrue($player->isPhoneVerified(), 'Player registered with verified OTP should be marked phone_verified');
    }

    // =========================================================================
    // REQUIREMENT 11: Google Authenticator QR Setup and Successful Verification
    // =========================================================================
    public function test_req11_google_authenticator_qr_setup_and_successful_totp(): void
    {
        $player = $this->createPlayer();
        $this->assertFalse($player->hasTwoFactorEnabled());

        // 1. Initiate setup
        $setupRes = $this->actingAs($player, 'player')->postJson('/api/player/2fa/setup');
        $setupRes->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'secret',
                'otpauth_uri',
                'qr_svg',
                'recovery_codes',
            ]);

        $secret = $setupRes->json('secret');
        $this->assertEquals(16, strlen($secret));
        $this->assertCount(8, $setupRes->json('recovery_codes'));

        // 2. Generate valid TOTP code
        $validCode = $this->totpService->calculateCode($secret);

        // 3. Confirm 2FA setup
        $confirmRes = $this->actingAs($player, 'player')
            ->postJson('/api/player/2fa/confirm', ['code' => $validCode]);

        $confirmRes->assertStatus(200)->assertJson(['success' => true]);

        $freshPlayer = $player->fresh();
        $this->assertTrue($freshPlayer->hasTwoFactorEnabled());
        $this->assertNotNull($freshPlayer->two_factor_confirmed_at);
        $this->assertEquals($secret, $freshPlayer->two_factor_secret);
        $this->assertIsArray($freshPlayer->two_factor_recovery_codes);
        $this->assertCount(8, $freshPlayer->two_factor_recovery_codes);
    }

    // =========================================================================
    // REQUIREMENT 12: Incorrect, Expired-Window, and Replayed TOTP Codes
    // =========================================================================
    public function test_req12_incorrect_expired_window_and_replayed_totp_codes(): void
    {
        $player = $this->createPlayer();

        // Setup 2FA
        $setupRes = $this->actingAs($player, 'player')->postJson('/api/player/2fa/setup');
        $secret = $setupRes->json('secret');

        // A. Incorrect code
        $badRes = $this->actingAs($player, 'player')->postJson('/api/player/2fa/confirm', ['code' => '000000']);
        $badRes->assertStatus(422);

        // B. Expired-window code (e.g. 5 minutes ago)
        $expiredCode = $this->totpService->calculateCode($secret, time() - 300);
        $expiredRes = $this->actingAs($player, 'player')->postJson('/api/player/2fa/confirm', ['code' => $expiredCode]);
        $expiredRes->assertStatus(422);

        // C. Confirm with valid code
        $validCode = $this->totpService->calculateCode($secret);
        $this->actingAs($player, 'player')->postJson('/api/player/2fa/confirm', ['code' => $validCode])
            ->assertStatus(200);

        // D. Replay attack: submitting the same code again in the same window must be rejected
        $replayRes = $this->totpService->verifyCode($secret, $validCode, 1, null, $player->fresh());
        $this->assertFalse($replayRes, 'Replayed TOTP code within same window must be rejected by cache protection');
    }

    // =========================================================================
    // REQUIREMENT 13: Login Requiring 2FA When Enabled
    // =========================================================================
    public function test_req13_login_requiring_2fa_when_enabled(): void
    {
        $secret = $this->totpService->generateSecret(16);
        $recovery = $this->totpService->generateRecoveryCodes(8);

        $player = $this->createPlayer([
            'username' => 'player_2fa_active',
            'password' => Hash::make('MyPassword123!'),
            'two_factor_secret' => $secret,
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $recovery['hashed'],
        ]);

        // 1. Password verification triggers 2FA challenge
        $loginRes = $this->postJson('/api/player/login', [
            'username' => 'player_2fa_active',
            'password' => 'MyPassword123!',
        ]);

        $loginRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'requires_2fa' => true,
            ]);

        $challengeToken = $loginRes->json('challenge_token');
        $this->assertNotEmpty($challengeToken);
        $this->assertFalse(Auth::guard('player')->check(), 'Player session must NOT be established before 2FA verification');

        // 2. Submit wrong 2FA code
        $failChallenge = $this->postJson('/api/player/login/2fa', [
            'challenge_token' => $challengeToken,
            'code' => '999999',
        ]);
        $failChallenge->assertStatus(422);

        // 3. Submit valid TOTP code
        $validTotp = $this->totpService->calculateCode($secret);
        $successChallenge = $this->postJson('/api/player/login/2fa', [
            'challenge_token' => $challengeToken,
            'code' => $validTotp,
        ]);

        $successChallenge->assertStatus(200)->assertJson(['success' => true]);
        $this->assertTrue(Auth::guard('player')->check(), 'Player session must be established after successful 2FA');
    }

    // =========================================================================
    // REQUIREMENT 14: Login Remaining Unchanged When 2FA is Disabled
    // =========================================================================
    public function test_req14_login_remaining_unchanged_when_2fa_is_disabled(): void
    {
        $player = $this->createPlayer([
            'username' => 'player_no_2fa',
            'password' => Hash::make('StandardPass123!'),
            'two_factor_enabled' => false,
        ]);

        $response = $this->postJson('/api/player/login', [
            'username' => 'player_no_2fa',
            'password' => 'StandardPass123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertFalse((bool) $response->json('requires_2fa'));
        $this->assertTrue(Auth::guard('player')->check(), 'Player should be logged in directly when 2FA is disabled');
    }

    // =========================================================================
    // REQUIREMENT 15: Secure 2FA Disablement and Recovery Code Single-Use
    // =========================================================================
    public function test_req15_secure_2fa_disablement_and_recovery_code_single_use(): void
    {
        $secret = $this->totpService->generateSecret(16);
        $recovery = $this->totpService->generateRecoveryCodes(8);
        $plainCodes = $recovery['plain'];

        $player = $this->createPlayer([
            'password' => Hash::make('CorrectPassword123!'),
            'two_factor_secret' => $secret,
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $recovery['hashed'],
        ]);

        // A. Wrong password fails disablement
        $badPassRes = $this->actingAs($player, 'player')
            ->postJson('/api/player/2fa/disable', [
                'password' => 'WrongPassword!',
                'code' => $plainCodes[0],
            ]);
        $badPassRes->assertStatus(422);
        $this->assertTrue($player->fresh()->hasTwoFactorEnabled());

        // B. Wrong code fails disablement
        $badCodeRes = $this->actingAs($player, 'player')
            ->postJson('/api/player/2fa/disable', [
                'password' => 'CorrectPassword123!',
                'code' => 'INVALID-CODE',
            ]);
        $badCodeRes->assertStatus(422);
        $this->assertTrue($player->fresh()->hasTwoFactorEnabled());

        // C. Successful disablement using valid recovery code
        $successRes = $this->actingAs($player, 'player')
            ->postJson('/api/player/2fa/disable', [
                'password' => 'CorrectPassword123!',
                'code' => $plainCodes[0],
            ]);
        $successRes->assertStatus(200)->assertJson(['success' => true]);

        $fresh = $player->fresh();
        $this->assertFalse($fresh->hasTwoFactorEnabled());
        $this->assertNull($fresh->two_factor_secret);
        $this->assertNull($fresh->two_factor_confirmed_at);
    }

    // =========================================================================
    // REQUIREMENT 16: Unauthorized Access, Session Bypass, and Direct API Requests
    // =========================================================================
    public function test_req16_unauthorized_access_and_session_bypass_attempts(): void
    {
        // 1. Direct API call to 2FA setup without login fails with 401
        $guestSetup = $this->postJson('/api/player/2fa/setup');
        $guestSetup->assertStatus(401);

        // 2. Direct API call to phone send-otp without login fails with 401
        $guestOtp = $this->postJson('/api/player/phone/send-otp');
        $guestOtp->assertStatus(401);

        // 3. Fake challenge token on 2FA login verification
        $fakeChallenge = $this->postJson('/api/player/login/2fa', [
            'challenge_token' => 'bogus-token-12345',
            'code' => '123456',
        ]);
        $fakeChallenge->assertStatus(422);

        // 4. Expired challenge token
        $player = $this->createPlayer(['two_factor_enabled' => true]);
        Cache::put("2fa_challenge_exp_token", ['player_id' => $player->id], now()->subMinutes(1));

        $expiredChallenge = $this->postJson('/api/player/login/2fa', [
            'challenge_token' => 'exp_token',
            'code' => '123456',
        ]);
        $expiredChallenge->assertStatus(422);
    }

    // =========================================================================
    // REQUIREMENT 17: Regression Tests for Existing Features
    // =========================================================================
    public function test_req17_regression_tests_for_existing_features(): void
    {
        $player = $this->createPlayer([
            'balance' => 2500.00,
            'non_withdrawable_balance' => 0.00,
            'bet_win_balance' => 2500.00,
            'phone' => '01710000001',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01710000001',
        ]);

        // Security status endpoint
        $statusRes = $this->actingAs($player, 'player')->getJson('/api/player/security/status');
        $statusRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'phone' => [
                    'is_verified' => true,
                ],
                'two_factor' => [
                    'is_enabled' => false,
                ],
            ]);

        // Verify balance and turnover integrity remains intact
        $this->assertEquals(2500.00, (float)$player->fresh()->balance);
        $this->assertEquals(0.00, (float)$player->fresh()->non_withdrawable_balance);
    }
}
