<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\DepositMethod;
use App\Models\MediaFile;
use App\Models\Player;
use App\Models\Setting;
use App\Models\User;
use App\Models\WithdrawMethod;
use App\Services\MhPay\MhPayConfig;
use App\Services\SmsService;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FourModulesAuditAndFixTest extends TestCase
{
    use RefreshDatabase;

    private const MHPAY_BASE = 'https://gw.test/api/v1';

    private function admin(): Admin
    {
        return Admin::create([
            'name' => 'Super Admin',
            'username' => 'audit_admin_' . random_int(100, 999),
            'email' => 'audit_admin_' . random_int(100, 999) . '@bkash77.com',
            'password' => Hash::make('AdminSecret123!'),
            'role' => 'superadmin',
            'user_type' => 'admin',
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    private function player(float $balance = 5000): Player
    {
        $phone = '017' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        $p = Player::create([
            'name' => 'Test Player',
            'username' => 'p_audit_' . random_int(1000, 9999),
            'phone' => $phone,
            'email' => 'p_audit_' . random_int(1000, 9999) . '@bkash77.com',
            'password' => Hash::make('PlayerSecret123!'),
            'status' => 'active',
            'is_active' => true,
            'balance' => $balance,
        ]);

        $p->forceFill([
            'bet_win_balance' => $balance,
            'phone_verified_at' => now(),
            'phone_verified_number' => $phone,
        ])->save();

        return $p;
    }

    private function pngBytes(): string
    {
        // Valid 1x1 PNG binary payload (works without PHP GD extension)
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );
    }

    // =========================================================================
    // 1. ADMIN PANEL – MEDIA MANAGEMENT TESTS
    // =========================================================================

    public function test_media_upload_storage_fallback_and_deletion_work_end_to_end(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        // Upload valid PNG via JSON endpoint (simulates modal AJAX upload)
        $file = UploadedFile::fake()->createWithContent('banner-logo.png', $this->pngBytes());

        $uploadRes = $this->actingAs($admin, 'admin')
            ->postJson(route('admin.media.upload'), ['file' => $file]);

        $uploadRes->assertOk()->assertJsonPath('success', true);

        $media = MediaFile::first();
        $this->assertNotNull($media);
        $this->assertEquals('banner-logo.png', $media->original_name);
        $this->assertStringStartsWith('/storage/uploads/media/', $media->filepath);

        $relativePath = ltrim(str_replace('/storage/', '', $media->filepath), '/');
        Storage::disk('public')->assertExists($relativePath);

        // Index renders the asset cleanly without errors
        $this->actingAs($admin, 'admin')
            ->get(route('admin.media.index'))
            ->assertOk()
            ->assertSee($media->original_name)
            ->assertSee($media->filepath);

        // Invalid extension (e.g. .svg / .html) rejected cleanly with 422
        $svg = UploadedFile::fake()->createWithContent('xss.svg', '<svg><script>alert(1)</script></svg>');
        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.media.upload'), ['file' => $svg])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);

        // Delete removes DB row and stored file
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.media.destroy', $media->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('media_files', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($relativePath);
    }

    public function test_storage_fallback_route_serves_public_media_even_without_symlink(): void
    {
        $filename = 'phpunit_media_check_' . time() . '.png';
        $fullPath = storage_path('app/public/uploads/media/' . $filename);
        @mkdir(dirname($fullPath), 0775, true);
        file_put_contents($fullPath, $this->pngBytes());

        try {
            $res = $this->get('/storage/uploads/media/' . $filename);
            $res->assertOk();
            $this->assertStringStartsWith('image/', (string) $res->headers->get('Content-Type'));
        } finally {
            @unlink($fullPath);
        }
    }

    // =========================================================================
    // 2. ENTREPRENEUR PANEL (MHPAY) – INDEPENDENT AUTO DEPOSIT & WITHDRAW
    // =========================================================================

    private function configureMhPayGateway(): void
    {
        Setting::set(MhPayConfig::KEY_BASE_URL, self::MHPAY_BASE);
        Setting::set(MhPayConfig::KEY_ORIGIN, 'https://bkash77.test');
        MhPayConfig::storeSecret(MhPayConfig::KEY_API_KEY, 'mhpay_branch_test_key_001');
        Setting::set(MhPayConfig::KEY_DEPOSIT_MIN, '100');
        Setting::set(MhPayConfig::KEY_DEPOSIT_MAX, '50000');
        Setting::set('deposit_bonus_percentage', '0');
        config(['app.url' => 'https://bkash77.test']);
    }

    public function test_auto_deposit_on_with_auto_withdraw_off_operates_independently(): void
    {
        $this->configureMhPayGateway();
        $admin = $this->admin();
        $player = $this->player(5000);

        $depMethod = DepositMethod::create([
            'name' => 'bKash Personal', 'account_number' => '01711112222', 'type' => 'Personal',
            'min_amount' => 100, 'max_amount' => 25000, 'is_active' => true,
        ]);
        $wdMethod = WithdrawMethod::create([
            'name' => 'bKash', 'min_amount' => 100, 'max_amount' => 25000, 'is_active' => true,
        ]);

        // Admin turns Auto Deposit ON, leaves Auto Withdraw OFF
        $this->actingAs($admin, 'admin')->post(route('admin.payment-gateway.update'), [
            'auto_mode_controls' => '1',
            'auto_deposit_enabled' => '1',
            'base_url' => self::MHPAY_BASE,
            'origin' => 'https://bkash77.test',
            'expiry_minutes' => 15,
            'deposit_min' => 100,
            'deposit_max' => 50000,
        ])->assertSessionHas('success');

        $this->assertTrue(MhPayConfig::autoDepositEnabled());
        $this->assertFalse(MhPayConfig::autoWithdrawEnabled());
        $this->assertTrue(MhPayConfig::depositAutomaticActive());
        $this->assertFalse(MhPayConfig::withdrawAutomaticActive());

        Http::fake([
            self::MHPAY_BASE . '/*' => Http::response(['success' => true, 'statusCode' => 200, 'data' => []], 200),
        ]);

        // Player Deposit sees automatic mode and blocks manual deposit submit
        $this->actingAs($player, 'player')
            ->getJson('/api/player/deposit-data')
            ->assertOk()
            ->assertJsonPath('payment_mode', 'automatic');

        $this->actingAs($player, 'player')
            ->postJson('/api/player/deposit/submit', [
                'deposit_method_id' => $depMethod->id,
                'amount' => 500,
                'transaction_id' => 'TRXMANBLOCK1',
            ])
            ->assertStatus(403);

        // Player Withdraw stays in MANUAL mode and allows manual withdrawal while blocking auto-withdraw API
        $this->actingAs($player, 'player')
            ->getJson('/api/player/withdraw-data')
            ->assertOk()
            ->assertJsonPath('payment_mode', 'manual');

        $this->actingAs($player, 'player')
            ->postJson('/api/player/auto-withdraw/submit', [
                'method_code' => 'BKASH',
                'amount' => 500,
                'account_details' => ['number' => '01712345678'],
            ])
            ->assertStatus(403);

        $this->actingAs($player, 'player')
            ->postJson('/api/player/withdraw/submit', [
                'payment_method' => $wdMethod->name,
                'amount' => 500,
                'account_number' => '01712345678',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_auto_deposit_off_with_auto_withdraw_on_operates_independently(): void
    {
        $this->configureMhPayGateway();
        $admin = $this->admin();
        $player = $this->player(5000);

        $depMethod = DepositMethod::create([
            'name' => 'Nagad Personal', 'account_number' => '01811112222', 'type' => 'Personal',
            'min_amount' => 100, 'max_amount' => 25000, 'is_active' => true,
        ]);

        // Admin turns Auto Deposit OFF, Auto Withdraw ON
        $this->actingAs($admin, 'admin')->post(route('admin.payment-gateway.update'), [
            'auto_mode_controls' => '1',
            'auto_withdraw_enabled' => '1',
            'base_url' => self::MHPAY_BASE,
            'origin' => 'https://bkash77.test',
            'expiry_minutes' => 15,
            'deposit_min' => 100,
            'deposit_max' => 50000,
        ])->assertSessionHas('success');

        $this->assertFalse(MhPayConfig::autoDepositEnabled());
        $this->assertTrue(MhPayConfig::autoWithdrawEnabled());
        $this->assertFalse(MhPayConfig::depositAutomaticActive());
        $this->assertTrue(MhPayConfig::withdrawAutomaticActive());

        Http::fake([
            self::MHPAY_BASE . '/*' => Http::response(['success' => true, 'statusCode' => 200, 'data' => []], 200),
        ]);

        // Deposit works in manual mode; auto-deposit endpoint blocked with 403
        $this->actingAs($player, 'player')
            ->getJson('/api/player/deposit-data')
            ->assertOk()
            ->assertJsonPath('payment_mode', 'manual');

        $this->actingAs($player, 'player')
            ->postJson('/api/player/auto-deposit/create', ['amount' => 500])
            ->assertStatus(403);

        $this->actingAs($player, 'player')
            ->postJson('/api/player/deposit/submit', [
                'deposit_method_id' => $depMethod->id,
                'amount' => 500,
                'transaction_id' => 'TRXMANALLOW1',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Withdraw stays in automatic mode and blocks manual withdraw submit
        $this->actingAs($player, 'player')
            ->getJson('/api/player/withdraw-data')
            ->assertOk()
            ->assertJsonPath('payment_mode', 'automatic');

        $this->actingAs($player, 'player')
            ->postJson('/api/player/withdraw/submit', [
                'payment_method' => 'bKash',
                'amount' => 500,
                'account_number' => '01712345678',
            ])
            ->assertStatus(403);
    }

    // =========================================================================
    // 3. TELEGRAM NOTIFICATION SETTINGS PERSISTENCE & SYNC
    // =========================================================================

    public function test_telegram_notification_settings_persist_after_save_and_reload(): void
    {
        $admin = $this->admin();
        $token = '987654321:ABCdefGHIjklMNOpqrsTUVwxyz1234567';
        $chatId = '-1009988776655';

        // Enable Telegram notifications in Settings save
        $res = $this->actingAs($admin, 'admin')->post(route('admin.settings.update'), [
            'active_tab' => 'alerts',
            'telegram_settings_configured' => '1',
            'telegram_notifications_enabled' => '1',
            'telegram_notify_deposits' => '1',
            'telegram_notify_withdrawals' => '0',
            'telegram_bot_token' => $token,
            'telegram_chat_id' => $chatId,
        ]);

        $res->assertRedirect(route('admin.settings', ['tab' => 'alerts']))
            ->assertSessionHas('success');

        $this->assertTrue(TelegramService::isEnabled());
        $this->assertTrue(TelegramService::isNotifyDepositsEnabled());
        $this->assertFalse(TelegramService::isNotifyWithdrawalsEnabled());
        $this->assertEquals($token, TelegramService::getBotToken());
        $this->assertEquals($chatId, TelegramService::getChatId());

        // Reloading /admin/settings must still display ONLINE and checked toggles
        $reload = $this->actingAs($admin, 'admin')->get(route('admin.settings', ['tab' => 'alerts']));
        $reload->assertOk()->assertSee('ONLINE')->assertSee($chatId);

        // Unrelated settings update without Alerts checkboxes must NOT silently wipe Telegram setting
        $this->actingAs($admin, 'admin')->post(route('admin.settings.update'), [
            'site_name' => 'Bkash77',
        ])->assertSessionHas('success');

        $this->assertTrue(TelegramService::isEnabled());

        // Test alert API sends via Bot API using saved credentials
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 777]], 200),
        ]);

        $testRes = $this->actingAs($admin, 'admin')->postJson(route('admin.settings.telegram-test'), []);
        $testRes->assertOk()->assertJsonPath('success', true);

        Http::assertSent(function (HttpRequest $request) use ($token, $chatId) {
            return str_contains($request->url(), "/bot{$token}/sendMessage")
                && $request['chat_id'] === $chatId;
        });
    }

    // =========================================================================
    // 4. SMS GATEWAYS – ISOLATION, SWITCHING & FAILOVER TESTS
    // =========================================================================

    public function test_only_enabled_sms_gateway_is_called_without_unintended_cross_calls(): void
    {
        SmsService::useRealHttpForTesting(true);
        $sms = app(SmsService::class);

        Setting::set('sms_enabled', '1');
        Setting::set('sms_api_endpoint', 'https://devbd.my.id/sms.php');
        Setting::set('sms_api_key', 'devbd_key_1');
        Setting::set('bulksmsbd_api_endpoint', 'https://isms.bulksmsbd.info/api/sendsms');
        Setting::set('bulksmsbd_api_key', 'isms_key_2');
        Setting::set('bulksmsbd_sender_id', 'BKASH77');
        Setting::set('bulksmsbd_net_api_endpoint', 'http://bulksmsbd.net/api/smsapi');
        Setting::set('bulksmsbd_net_api_key', 'net_key_3');
        Setting::set('bulksmsbd_net_sender_id', '880961');

        try {
            // Case A: Only Gateway 2 enabled (even if G1 key was never stored explicitly in settings table)
            Setting::set('sms_gateway1_enabled', null);
            Setting::set('sms_gateway2_enabled', '1');
            Setting::set('sms_gateway3_enabled', '0');

            Http::fake([
                'https://isms.bulksmsbd.info/*' => Http::response(['response_code' => 202, 'message' => 'SMS Submitted'], 200),
            ]);

            $resG2 = $sms->sendOtp('01712345678', '112233', 'registration');
            $this->assertTrue($resG2['success']);
            $this->assertEquals('Gateway 2 (BulkSMSBD)', $resG2['gateway_used']);
            Http::assertSentCount(1);
            Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), 'devbd.my.id') || str_contains($r->url(), 'bulksmsbd.net'));

            // Case B: Only Gateway 3 enabled via admin UI save
            $admin = $this->admin();
            $this->actingAs($admin, 'admin')->post(route('admin.settings.update'), [
                'sms_gateways_configured' => '1',
                'sms_enabled' => '1',
                'sms_gateway3_enabled' => '1',
            ])->assertSessionHas('success');

            $this->assertFalse(SmsService::isGateway1Enabled());
            $this->assertFalse(SmsService::isGateway2Enabled());
            $this->assertTrue(SmsService::isGateway3Enabled());

            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake([
                'http://bulksmsbd.net/*' => Http::response(['response_code' => 202, 'success_message' => 'SMS Submitted Successfully 1', 'error_message' => ''], 200),
            ]);

            $resG3 = $sms->sendOtp('01812345678', '445566', 'phone_verification');
            $this->assertTrue($resG3['success']);
            $this->assertEquals('Gateway 3 (BulkSMSBD Net)', $resG3['gateway_used']);
            Http::assertSentCount(1);
            Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), 'devbd.my.id') || str_contains($r->url(), 'isms.bulksmsbd.info'));

            // Case C: Multi-gateway failover cascades cleanly from DevBD exception -> BulkSMSBD Net
            Setting::set('sms_gateway1_enabled', '1');
            Setting::set('sms_gateway2_enabled', '0');
            Setting::set('sms_gateway3_enabled', '1');

            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake([
                'https://devbd.my.id/*' => Http::response(['success' => false, 'message' => 'Invalid Key'], 200),
                'http://bulksmsbd.net/*' => Http::response(['response_code' => 202, 'success_message' => 'OK'], 200),
            ]);

            $resFailover = $sms->sendOtp('01912345678', '778899', 'password_reset');
            $this->assertTrue($resFailover['success']);
            $this->assertStringContainsString('Gateway 3 (BulkSMSBD Net)', $resFailover['gateway_used']);
            Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), 'isms.bulksmsbd.info'));

            // Case D: Gateway 3 numeric provider error code handled accurately (no false success)
            Setting::set('sms_gateway1_enabled', '0');
            Setting::set('sms_gateway3_enabled', '1');
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake([
                'http://bulksmsbd.net/*' => Http::response(['response_code' => 1007, 'error_message' => 'Balance Insufficient'], 200),
            ]);
            $resErr = $sms->sendOtp('01712345678', '000111', 'phone_verification');
            $this->assertFalse($resErr['success']);
            $this->assertEquals('Balance Insufficient', $resErr['error']);
        } finally {
            SmsService::useRealHttpForTesting(false);
        }
    }
}
