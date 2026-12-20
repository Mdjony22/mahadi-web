<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Player;
use App\Models\PlayerOtpVerification;
use App\Models\Setting;
use App\Services\OtpVerificationService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DevBdSmsIntegrationAndRateLimitingTest extends TestCase
{
    use RefreshDatabase;

    protected SmsService $smsService;
    protected OtpVerificationService $otpService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->smsService = app(SmsService::class);
        $this->otpService = app(OtpVerificationService::class);

        // Configure default devbd settings
        Setting::set('sms_api_endpoint', 'https://devbd.my.id/sms.php');
        Setting::set('sms_api_key', 'test_secret_api_key_12345');
        Setting::set('sms_enabled', '1');
        Setting::set('registration_sms_verification_enabled', '0');

        // Allow real/fake HTTP in SmsService for this test suite
        SmsService::useRealHttpForTesting(true);
        SmsService::clearSentMessages();
    }

    protected function tearDown(): void
    {
        SmsService::useRealHttpForTesting(false);
        parent::tearDown();
    }

    protected function createPlayer(array $attributes = []): Player
    {
        static $seq = 2000;
        $seq++;

        return Player::create(array_merge([
            'name' => 'Player ' . $seq,
            'username' => 'player_' . $seq,
            'email' => 'player_' . $seq . '@example.com',
            'phone' => '0171' . str_pad((string)$seq, 7, '0', STR_PAD_LEFT),
            'password' => Hash::make('Secret123!'),
            'balance' => 1500.00,
            'non_withdrawable_balance' => 0.00,
            'bonus_balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ], $attributes));
    }

    // =========================================================================
    // SECTION 1: SMS API Integration Tests (DevBD Provider)
    // =========================================================================

    public function test_01_devbd_provider_valid_success_response(): void
    {
        Http::fake([
            'https://devbd.my.id/sms.php*' => Http::response([
                'success' => true,
                'response' => 'SMS Sent Successfully',
                'number' => '01712345678',
                'message' => 'Hello',
            ], 200),
        ]);

        $result = $this->smsService->sendOtp('01712345678', '123456', 'phone_verification');

        $this->assertTrue($result['success']);
        $this->assertNull($result['error']);

        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), 'devbd.my.id/sms.php')
                && $request['key'] === 'test_secret_api_key_12345'
                && $request['number'] === '01712345678'
                && str_contains($request['msg'], '123456');
        });
    }

    public function test_02_devbd_provider_error_response_with_success_false(): void
    {
        Http::fake([
            'https://devbd.my.id/sms.php*' => Http::response([
                'success' => false,
                'error' => 'Invalid BD Number',
                'message' => 'Only valid BD numbers (013-019) or (88013-88019) are allowed.',
            ], 200),
        ]);

        $result = $this->smsService->sendOtp('01712345678', '654321', 'phone_verification');

        $this->assertFalse($result['success']);
        $this->assertNotNull($result['error']);
        $this->assertEquals('Only valid BD numbers (013-019) or (88013-88019) are allowed.', $result['error']);
    }

    public function test_03_invalid_bangladeshi_number_rejected_before_calling_api(): void
    {
        Http::fake();

        // 1. Invalid prefix (010, 011, 012 not allowed in BD)
        $result1 = $this->smsService->sendOtp('01012345678', '123456');
        $this->assertFalse($result1['success']);
        $this->assertEquals('Invalid BD Number', $result1['error']);

        // 2. Too short
        $result2 = $this->smsService->sendOtp('0171234', '123456');
        $this->assertFalse($result2['success']);

        // 3. Foreign number
        $result3 = $this->smsService->sendOtp('+14155552671', '123456');
        $this->assertFalse($result3['success']);

        // Verify provider API was NEVER called for invalid numbers
        Http::assertNothingSent();
    }

    public function test_04_malformed_json_response_handled_gracefully(): void
    {
        Http::fake([
            'https://devbd.my.id/sms.php*' => Http::response('<html><body>Gateway Timeout / Bad Gateway</body></html>', 200),
        ]);

        $result = $this->smsService->sendOtp('01712345678', '112233');

        $this->assertFalse($result['success']);
        $this->assertEquals('Malformed JSON response', $result['error']);
    }

    public function test_05_http_server_error_and_timeout_handled_safely(): void
    {
        // A. HTTP 500 Internal Server Error
        Http::fake([
            'https://devbd.my.id/sms.php*' => Http::response(['error' => 'Internal Server Error'], 500),
        ]);

        $result500 = $this->smsService->sendOtp('01712345678', '998877');
        $this->assertFalse($result500['success']);
        $this->assertStringContainsString('HTTP 500', $result500['error']);

        // B. Connection Timeout Exception
        Http::fake([
            'https://devbd.my.id/sms.php*' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection timed out after 5000ms');
            },
        ]);

        $resultTimeout = $this->smsService->sendOtp('01712345678', '998877');
        $this->assertFalse($resultTimeout['success']);
        $this->assertEquals('Connection timeout', $resultTimeout['error']);
    }

    public function test_06_missing_api_key_and_invalid_endpoint_safeguards(): void
    {
        Http::fake();

        // 1. Missing API Key
        Setting::set('sms_api_key', '');
        $resultMissing = $this->smsService->sendOtp('01712345678', '111111');
        $this->assertFalse($resultMissing['success']);
        $this->assertEquals('Missing SMS API key', $resultMissing['error']);

        // 2. Non-HTTPS endpoint rejected
        Setting::set('sms_api_key', 'valid_key');
        Setting::set('sms_api_endpoint', 'http://insecure-endpoint.com/sms.php');
        $resultInsecure = $this->smsService->sendOtp('01712345678', '111111');
        $this->assertFalse($resultInsecure['success']);
        $this->assertEquals('Invalid HTTPS endpoint', $resultInsecure['error']);

        // 3. SMS Service globally disabled
        Setting::set('sms_api_endpoint', 'https://devbd.my.id/sms.php');
        Setting::set('sms_enabled', '0');
        $resultDisabled = $this->smsService->sendOtp('01712345678', '111111');
        $this->assertFalse($resultDisabled['success']);
        $this->assertEquals('SMS service disabled', $resultDisabled['error']);

        Http::assertNothingSent();
    }

    public function test_07_api_credentials_masked_in_service_helper(): void
    {
        Setting::set('sms_api_key', 'DEVBD_SECRET_KEY_998877');
        $masked = SmsService::getMaskedApiKey();

        $this->assertStringEndsWith('8877', $masked);
        $this->assertStringContainsString('••••', $masked);
        $this->assertStringNotContainsString('DEVBD_SECRET', $masked);
    }

    // =========================================================================
    // SECTION 2: Rolling 60-Minute Rate Limiting (Strict <= 3 per hour)
    // =========================================================================

    public function test_08_strictly_maximum_three_attempts_per_rolling_60_minutes(): void
    {
        Http::fake([
            'https://devbd.my.id/sms.php*' => Http::response([
                'success' => true,
                'response' => 'SMS Sent Successfully',
            ], 200),
        ]);

        $player = $this->createPlayer(['phone' => '01719999001']);

        // Attempt 1: Should SUCCEED
        $res1 = $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp');
        $res1->assertStatus(200)->assertJson(['success' => true]);

        // Clear 60s cooldown for immediate next attempt
        PlayerOtpVerification::where('phone', '01719999001')->update(['resend_available_at' => now()->subSecond()]);

        // Attempt 2: Should SUCCEED
        $res2 = $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp');
        $res2->assertStatus(200)->assertJson(['success' => true]);

        // Clear 60s cooldown
        PlayerOtpVerification::where('phone', '01719999001')->update(['resend_available_at' => now()->subSecond()]);

        // Attempt 3: Should SUCCEED
        $res3 = $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp');
        $res3->assertStatus(200)->assertJson(['success' => true]);

        // Clear 60s cooldown
        PlayerOtpVerification::where('phone', '01719999001')->update(['resend_available_at' => now()->subSecond()]);

        // Attempt 4 within rolling 60 minutes: MUST BE STRICTLY REJECTED!
        $res4 = $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp');
        $res4->assertStatus(422)
            ->assertJson([
                'success' => false,
                'rate_limited' => true,
            ]);
        $this->assertStringContainsString('সর্বোচ্চ ৩ বার', $res4->json('message'));

        // Verify provider API was called EXACTLY 3 times, NOT 4 times!
        Http::assertSentCount(3);
    }

    public function test_09_switching_between_pin_reset_and_profile_cannot_bypass_rolling_limit(): void
    {
        Http::fake([
            'https://devbd.my.id/sms.php*' => Http::response([
                'success' => true,
                'response' => 'SMS Sent Successfully',
            ], 200),
        ]);

        $player = $this->createPlayer(['phone' => '01719999002']);

        // Attempt 1: Profile phone verification
        $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp')->assertStatus(200);
        PlayerOtpVerification::where('phone', '01719999002')->update(['resend_available_at' => now()->subSecond()]);

        // Attempt 2: PIN / Password Reset
        $this->postJson('/api/player/password-reset/send-otp', ['phone' => '01719999002'])->assertStatus(200);
        PlayerOtpVerification::where('phone', '01719999002')->update(['resend_available_at' => now()->subSecond()]);

        // Attempt 3: Profile phone verification
        $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp')->assertStatus(200);
        PlayerOtpVerification::where('phone', '01719999002')->update(['resend_available_at' => now()->subSecond()]);

        // Total attempts across all purposes is now 3.
        // Attempt 4: PIN / Password Reset MUST BE BLOCKED!
        $resBlocked = $this->postJson('/api/player/password-reset/send-otp', ['phone' => '01719999002']);
        $resBlocked->assertStatus(422)
            ->assertJson([
                'success' => false,
                'rate_limited' => true,
            ]);

        // Provider API must only have been invoked 3 times
        Http::assertSentCount(3);
    }

    public function test_10_rolling_window_resets_after_60_minutes(): void
    {
        Http::fake([
            'https://devbd.my.id/sms.php*' => Http::response([
                'success' => true,
                'response' => 'SMS Sent Successfully',
            ], 200),
        ]);

        $player = $this->createPlayer(['phone' => '01719999003']);

        // Seed 3 attempts that happened 65 minutes ago directly in database table
        for ($i = 0; $i < 3; $i++) {
            DB::table('player_otp_verifications')->insert([
                'player_id' => $player->id,
                'phone' => '01719999003',
                'otp_hash' => Hash::make('12345' . $i),
                'purpose' => 'phone_verification',
                'attempts' => 0,
                'resend_available_at' => now()->subMinutes(64),
                'expires_at' => now()->subMinutes(60),
                'consumed_at' => now()->subMinutes(60),
                'created_at' => now()->subMinutes(65),
                'updated_at' => now()->subMinutes(65),
            ]);
        }

        // Now an attempt today should SUCCEED because the older 3 are outside the 60-min window
        $res = $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp');
        $res->assertStatus(200)->assertJson(['success' => true]);

        Http::assertSentCount(1);
    }

    // =========================================================================
    // SECTION 3: PIN Reset Flow with Anti-Enumeration & Single-Use Authorization
    // =========================================================================

    public function test_11_pin_reset_account_lookup_anti_enumeration(): void
    {
        Http::fake();

        // Non-existent phone returns identical generic success message to prevent account enumeration
        $response = $this->postJson('/api/player/password-reset/send-otp', [
            'phone' => '01719999999', // doesn't exist
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
        $this->assertStringContainsString('যদি নম্বরটি আমাদের রেকর্ডে থাকে', $response->json('message'));

        // Provider should NOT be called for non-existent account
        Http::assertNothingSent();
    }

    public function test_12_pin_reset_complete_workflow_and_single_use_token(): void
    {
        Http::fake([
            'https://devbd.my.id/sms.php*' => Http::response([
                'success' => true,
                'response' => 'SMS Sent Successfully',
            ], 200),
        ]);

        $player = $this->createPlayer([
            'phone' => '01718888001',
            'password' => Hash::make('OldPassword123!'),
        ]);

        // 1. Send OTP for password reset
        $sendRes = $this->postJson('/api/player/password-reset/send-otp', ['phone' => '01718888001']);
        $sendRes->assertStatus(200);

        // Fetch generated OTP from database
        $otpRecord = PlayerOtpVerification::where('phone', '01718888001')
            ->where('purpose', 'password_reset')
            ->latest('id')
            ->first();
        $this->assertNotNull($otpRecord);

        // Force a known OTP code in hash for verification test
        $otpRecord->update(['otp_hash' => Hash::make('789012')]);

        // 2. Verify with wrong OTP
        $wrongRes = $this->postJson('/api/player/password-reset/verify-otp', [
            'phone' => '01718888001',
            'code' => '000000',
        ]);
        $wrongRes->assertStatus(422);

        // 3. Verify with correct OTP
        $verifyRes = $this->postJson('/api/player/password-reset/verify-otp', [
            'phone' => '01718888001',
            'code' => '789012',
        ]);
        $verifyRes->assertStatus(200)
            ->assertJsonStructure(['success', 'reset_token']);

        $resetToken = $verifyRes->json('reset_token');
        $this->assertNotEmpty($resetToken);

        // 4. Complete password reset
        $completeRes = $this->postJson('/api/player/password-reset/reset', [
            'phone' => '01718888001',
            'reset_token' => $resetToken,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ]);
        $completeRes->assertStatus(200);

        // Verify player password changed
        $this->assertTrue(Hash::check('NewSecurePassword123!', $player->fresh()->password));

        // 5. Replay attack: try to reuse the reset token again -> MUST FAIL!
        $replayRes = $this->postJson('/api/player/password-reset/reset', [
            'phone' => '01718888001',
            'reset_token' => $resetToken,
            'password' => 'AnotherPassword123!',
            'password_confirmation' => 'AnotherPassword123!',
        ]);
        $replayRes->assertStatus(422);
    }

    public function test_13_cross_purpose_otp_isolation(): void
    {
        Http::fake([
            'https://devbd.my.id/sms.php*' => Http::response([
                'success' => true,
                'response' => 'SMS Sent Successfully',
            ], 200),
        ]);

        $player = $this->createPlayer(['phone' => '01717777001']);

        // Generate OTP for phone_verification
        $this->actingAs($player, 'player')->postJson('/api/player/phone/send-otp');

        $otpRecord = PlayerOtpVerification::where('phone', '01717777001')->latest('id')->first();
        $otpRecord->update(['otp_hash' => Hash::make('445566')]);

        // Attempt to verify that code for password_reset -> MUST FAIL!
        $crossRes = $this->postJson('/api/player/password-reset/verify-otp', [
            'phone' => '01717777001',
            'code' => '445566',
        ]);
        $crossRes->assertStatus(422);
    }

    // =========================================================================
    // SECTION 4: Admin Panel Settings & Masking
    // =========================================================================

    public function test_14_admin_panel_sms_settings_update_and_masking(): void
    {
        $admin = Admin::where('username', 'admin')->first();
        if (!$admin) {
            $admin = Admin::create([
                'name' => 'Super Admin',
                'username' => 'admin',
                'email' => 'admin@example.com',
                'password' => Hash::make('AdminPass123!'),
                'role' => 'superadmin',
                'user_type' => 'admin',
                'status' => 'active',
                'is_active' => true,
            ]);
        } else {
            $admin->update(['role' => 'superadmin', 'is_active' => true]);
        }

        // 1. Submit invalid non-HTTPS endpoint -> Rejected
        $insecureRes = $this->actingAs($admin, 'admin')->post(route('admin.settings.update'), [
            'sms_api_endpoint' => 'http://insecure.devbd.my.id/sms.php',
            'sms_api_key' => 'live_sms_key_abcdef123456',
        ]);
        $insecureRes->assertSessionHas('error');

        // 2. Submit valid HTTPS endpoint and API key
        $validRes = $this->actingAs($admin, 'admin')->post(route('admin.settings.update'), [
            'sms_api_endpoint' => 'https://devbd.my.id/sms.php',
            'sms_api_key' => 'live_sms_key_abcdef123456',
            'sms_enabled' => '1',
            'registration_sms_verification_enabled' => '1',
        ]);
        $validRes->assertSessionHas('success');

        // Verify values persisted
        $this->assertEquals('https://devbd.my.id/sms.php', Setting::get('sms_api_endpoint'));
        $this->assertEquals('live_sms_key_abcdef123456', Setting::get('sms_api_key'));
        $this->assertEquals('1', Setting::get('sms_enabled'));
        $this->assertEquals('1', Setting::get('registration_sms_verification_enabled'));

        // 3. Masking helper properly masks the key
        $masked = SmsService::getMaskedApiKey();
        $this->assertStringEndsWith('3456', $masked);
        $this->assertStringNotContainsString('abcdef', $masked);

        // 4. Submitting masked placeholder should preserve original key untouched
        $updateKeepKey = $this->actingAs($admin, 'admin')->post(route('admin.settings.update'), [
            'sms_api_endpoint' => 'https://devbd.my.id/sms.php',
            'sms_api_key' => '••••••••••••3456', // Masked placeholder
        ]);
        $updateKeepKey->assertSessionHas('success');
        $this->assertEquals('live_sms_key_abcdef123456', Setting::get('sms_api_key'));
    }
}
