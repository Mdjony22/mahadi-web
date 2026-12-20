<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use App\Models\Setting;
use App\Models\DepositMethod;
use App\Models\WithdrawMethod;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\PlayerAgentRequest;
use App\Models\Agent;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;

class TelegramNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $adminUser;
    protected Player $playerUser;
    protected DepositMethod $depositMethod;

    protected string $dummyBotToken = '123456789:ABCdefGHIjklMNOpqrsTUVwxyz1234567';
    protected string $dummyChatId = '-1001234567890';

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create or reuse Admin
        $this->adminUser = Admin::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin Manager',
                'email' => 'admin@lak44.com',
                'phone' => '01700000001',
                'password' => Hash::make('password123'),
                'role' => 'super-admin',
                'status' => 'active',
                'is_active' => true,
            ]
        );

        // 2. Create Player
        $this->playerUser = Player::create([
            'name' => 'Player One',
            'username' => 'player_tester',
            'phone' => '01711223344',
            'email' => 'telegram_tester@lak44.com',
            'password' => Hash::make('password123'),
            'pin' => Hash::make('password123'),
            'balance' => 2000.00,
            'bet_win_balance' => 2000.00,
            'phone_verified_at' => now(),
            'phone_verified_number' => '01711223344',
            'status' => 'active',
        ]);

        WithdrawMethod::create(['name' => 'Nagad', 'min_amount' => 100, 'max_amount' => 25000, 'is_active' => true]);
        WithdrawMethod::create(['name' => 'bKash', 'min_amount' => 100, 'max_amount' => 25000, 'is_active' => true]);

        // 3. Create Deposit Method
        $this->depositMethod = DepositMethod::create([
            'name' => 'bKash Gateway',
            'account_number' => '01799887766',
            'type' => 'Personal',
            'min_amount' => 100.00,
            'max_amount' => 25000.00,
            'is_active' => true,
        ]);

        // 4. Configure Telegram Service Settings
        Setting::set('mhpay_auto_withdraw_enabled', '0');
        Setting::set('telegram_notifications_enabled', '1');
        Setting::set('telegram_notify_deposits', '1');
        Setting::set('telegram_notify_withdrawals', '1');
        TelegramService::setBotToken($this->dummyBotToken);
        TelegramService::setChatId($this->dummyChatId);
    }

    /**
     * 1. Test Deposit Request triggers real-time Telegram notification.
     */
    public function test_new_deposit_request_triggers_telegram_notification()
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 1001],
            ], 200),
        ]);

        $response = $this->actingAs($this->playerUser, 'player')->post(route('deposit.store'), [
            'deposit_method_id' => $this->depositMethod->id,
            'amount' => 500.00,
            'sender_number' => '01711223344',
            'transaction_id' => 'TRX778899AABB',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('deposit_requests', [
            'user_id' => $this->playerUser->id,
            'transaction_id' => 'TRX778899AABB',
            'status' => 'pending',
        ]);

        // Verify Telegram HTTP call
        Http::assertSent(function ($request) {
            $url = $request->url();
            $data = $request->data();

            return str_contains($url, 'https://api.telegram.org/bot' . $this->dummyBotToken . '/sendMessage')
                && $data['chat_id'] === $this->dummyChatId
                && str_contains($data['text'], 'NEW DEPOSIT REQUEST')
                && str_contains($data['text'], 'player_tester')
                && str_contains($data['text'], '500.00')
                && str_contains($data['text'], 'TRX778899AABB')
                && str_contains($data['text'], 'bKash Gateway');
        });
    }

    /**
     * 2. Test Withdrawal Request triggers real-time Telegram notification.
     */
    public function test_new_withdrawal_request_triggers_telegram_notification()
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 1002],
            ], 200),
        ]);

        $response = $this->actingAs($this->playerUser, 'player')->post(route('withdraw.store'), [
            'payment_method' => 'Nagad',
            'account_number' => '01811223344',
            'amount' => 300.00,
            'pin' => 'password123',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('withdrawal_requests', [
            'user_id' => $this->playerUser->id,
            'amount' => 300.00,
            'status' => 'pending',
        ]);

        // Verify Telegram HTTP call
        Http::assertSent(function ($request) {
            $url = $request->url();
            $data = $request->data();

            return str_contains($url, 'https://api.telegram.org/bot' . $this->dummyBotToken . '/sendMessage')
                && $data['chat_id'] === $this->dummyChatId
                && str_contains($data['text'], 'NEW WITHDRAWAL REQUEST')
                && str_contains($data['text'], 'player_tester')
                && str_contains($data['text'], '300.00')
                && str_contains($data['text'], 'Nagad')
                && str_contains($data['text'], '01811223344');
        });
    }

    /**
     * 3. Test Duplicate Notification Prevention for the same request.
     */
    public function test_duplicate_notification_is_prevented()
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $deposit = DepositRequest::create([
            'user_id' => $this->playerUser->id,
            'deposit_method_id' => $this->depositMethod->id,
            'amount' => 250.00,
            'sender_number' => '01711223344',
            'transaction_id' => 'UNIQUE_TRX_123',
            'status' => 'pending',
        ]);

        // First call should send
        $firstCall = TelegramService::sendDepositNotification($deposit);
        $this->assertTrue($firstCall);

        // Immediate second call should be caught by duplicate prevention cache
        $secondCall = TelegramService::sendDepositNotification($deposit);
        $this->assertFalse($secondCall);

        Http::assertSentCount(1);
    }

    /**
     * 4. Test Notification failure does NOT interrupt deposit/withdrawal submission.
     */
    public function test_telegram_api_failure_does_not_break_deposit_or_withdrawal_flow()
    {
        // Simulate Telegram outage / 500 error
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Internal Telegram Error'], 500),
        ]);

        // Deposit should still succeed
        $responseDep = $this->actingAs($this->playerUser, 'player')->post(route('deposit.store'), [
            'deposit_method_id' => $this->depositMethod->id,
            'amount' => 400.00,
            'sender_number' => '01711223344',
            'transaction_id' => 'FAILTEST_DEP_99',
        ]);

        $responseDep->assertSessionHas('success');
        $this->assertDatabaseHas('deposit_requests', [
            'transaction_id' => 'FAILTEST_DEP_99',
            'status' => 'pending',
        ]);

        // Withdrawal should also still succeed
        $responseWd = $this->actingAs($this->playerUser, 'player')->post(route('withdraw.store'), [
            'payment_method' => 'bKash',
            'account_number' => '01711223344',
            'amount' => 150.00,
            'pin' => 'password123',
        ]);

        $responseWd->assertSessionHas('success');
        $this->assertDatabaseHas('withdrawal_requests', [
            'user_id' => $this->playerUser->id,
            'amount' => 150.00,
            'status' => 'pending',
        ]);
    }

    /**
     * 5. Test when Telegram notifications are disabled, no HTTP request is made.
     */
    public function test_disabled_telegram_notifications_do_not_send_messages()
    {
        Setting::set('telegram_notifications_enabled', '0');
        Http::fake();

        $deposit = DepositRequest::create([
            'user_id' => $this->playerUser->id,
            'deposit_method_id' => $this->depositMethod->id,
            'amount' => 100.00,
            'sender_number' => '01711223344',
            'transaction_id' => 'DISABLED_TEST_TRX',
            'status' => 'pending',
        ]);

        $result = TelegramService::sendDepositNotification($deposit);
        $this->assertFalse($result);

        Http::assertNothingSent();
    }

    /**
     * 6. Test Admin Panel Settings can update and encrypt Telegram credentials.
     */
    public function test_admin_can_update_and_securely_store_telegram_configuration()
    {
        $newToken = '987654321:XYZabc123DEF456ghi789jklMNOpqrSTU';
        $newChatId = '-1009876543210';

        $response = $this->actingAs($this->adminUser, 'admin')->post(route('admin.settings.update'), [
            'telegram_notifications_enabled' => '1',
            'telegram_notify_deposits' => '1',
            'telegram_notify_withdrawals' => '1',
            'telegram_bot_token' => $newToken,
            'telegram_chat_id' => $newChatId,
            'maintenance_mode' => '0',
            'app_download_url' => 'https://lak44.com/app',
            'live_support_url' => 'https://t.me/lak44_support',
        ]);

        $response->assertSessionHas('success');

        // Check that decrypted token matches the new token
        $this->assertEquals($newToken, TelegramService::getBotToken());
        $this->assertEquals($newChatId, TelegramService::getChatId());

        // Check that raw database entry is encrypted (not plain text)
        $rawDbValue = Setting::where('key', 'telegram_bot_token')->value('value');
        $this->assertNotEquals($newToken, $rawDbValue);
        $this->assertEquals($newToken, Crypt::decryptString($rawDbValue));

        // Masked token should mask the secret
        $masked = TelegramService::getMaskedBotToken();
        $this->assertStringContainsString('987654321:', $masked);
        $this->assertStringContainsString('••••', $masked);
        $this->assertStringNotContainsString('XYZabc123DEF456ghi789jklMNOpqrSTU', $masked);
    }

    /**
     * 7. Test Admin panel test notification endpoint.
     */
    public function test_admin_test_telegram_connection_endpoint()
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 888],
            ], 200),
        ]);

        $response = $this->actingAs($this->adminUser, 'admin')->postJson(route('admin.settings.telegram-test'), [
            'bot_token' => $this->dummyBotToken,
            'chat_id' => $this->dummyChatId,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
    }

    /**
     * 8. Test Invalid Bot Token or Chat ID rejects with clear validation error.
     */
    public function test_invalid_bot_token_format_is_rejected_with_error()
    {
        $response = $this->actingAs($this->adminUser, 'admin')->post(route('admin.settings.update'), [
            'telegram_bot_token' => 'invalid_token_without_colon',
            'telegram_chat_id' => '123456789',
        ]);

        $response->assertSessionHas('error');
    }

    /**
     * 9. Test Non-Admin cannot access settings or test Telegram connection.
     */
    public function test_non_admin_cannot_access_or_change_telegram_settings()
    {
        $response = $this->actingAs($this->playerUser, 'player')->postJson(route('admin.settings.telegram-test'), [
            'bot_token' => $this->dummyBotToken,
            'chat_id' => $this->dummyChatId,
        ]);

        // Forbidden or redirected
        $this->assertTrue(in_array($response->status(), [401, 403, 302], true));
    }
}
