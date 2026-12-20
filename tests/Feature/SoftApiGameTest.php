<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Game;
use App\Models\GameCategory;
use App\Models\Setting;
use App\Models\Wallet;
use App\Models\BetRecord;
use App\Models\Transaction;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

class SoftApiGameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('game_provider_api_url', 'https://world-casino-api.com/api/v1');
        Setting::set('game_provider_api_token', 'testtoken0000000000000000000000a');
        Setting::set('game_provider_api_secret', 'testsecret000000000000000000000b');
        Setting::set('game_provider_currency', 'BDT');
        Setting::set('game_provider_api_enabled', '1');
    }

    public function test_softapi_encryption_and_decryption()
    {
        $secret = 'testsecret000000000000000000000b';
        $payload = [
            'user_id' => 1001,
            'balance' => 500.50,
            'game_uid' => '737',
            'token' => 'testtoken0000000000000000000000a',
            'timestamp' => 1710000000000,
            'return' => 'https://lak44.com/lobby',
            'callback' => 'https://lak44.com/api/game/callback',
            'currency_code' => 'BDT',
            'language' => 'en',
        ];

        $encrypted = SoftApiService::encrypt($payload, $secret);
        $this->assertNotEmpty($encrypted);
        $this->assertIsString($encrypted);

        $decrypted = SoftApiService::decrypt($encrypted, $secret);
        $this->assertEquals(1001, $decrypted['user_id']);
        $this->assertEquals(500.50, $decrypted['balance']);
        $this->assertEquals('737', $decrypted['game_uid']);
        $this->assertEquals('BDT', $decrypted['currency_code']);
    }

    public function test_ggr_balance_query()
    {
        Http::fake([
            'world-casino-api.com/api/v1/ggr-balance*' => Http::response([
                'code' => 0,
                'msg' => 'Success',
                'data' => [
                    'wallet' => 6161.35,
                ],
            ], 200),
        ]);

        $res = SoftApiService::getGgrBalance();
        $this->assertTrue($res['success']);
        $this->assertEquals(6161.35, $res['wallet']);
        $this->assertEquals('BDT', $res['currency']);
    }

    public function test_demo_game_launch()
    {
        Http::fake([
            'world-casino-api.com/api/v1/demo*' => Http::response(
                'https://aviator-demo.spribegaming.com?demo=true',
                200
            ),
        ]);

        $cat = GameCategory::firstOrCreate(['key' => 'slot'], ['name_bn' => 'স্লট', 'name_en' => 'Slot']);
        $game = Game::create([
            'game_category_id' => $cat->id,
            'name' => 'Aviator Demo Test',
            'slug' => 'aviator-demo-test',
            'thumbnail' => 'https://example.com/logo.png',
            'game_code' => '737',
            'game_uid' => '737',
            'provider' => 'Spribe',
            'is_active' => true,
        ]);

        $response = $this->get(route('games.demo.get', $game->id));
        $response->assertRedirect('https://aviator-demo.spribegaming.com?demo=true');
    }

    public function test_callback_webhook_settlement_atomic_and_idempotent()
    {
        $user = User::factory()->create([
            'username' => 'player_test_cb',
            'balance' => 500.00,
        ]);

        $cat = GameCategory::firstOrCreate(['key' => 'slot'], ['name_bn' => 'স্লট', 'name_en' => 'Slot']);
        $game = Game::create([
            'game_category_id' => $cat->id,
            'name' => 'Test Slot Game',
            'slug' => 'test-slot-game',
            'thumbnail' => 'https://example.com/logo.png',
            'game_code' => '9560',
            'game_uid' => '9560',
            'is_active' => true,
        ]);

        $serial = 'SN-TEST-' . uniqid();
        $payload = [
            'member_account' => (string) $user->id,
            'game_uid' => '9560',
            'game_name' => 'Test Slot Game',
            'bet_amount' => 50.00,
            'win_amount' => 120.00,
            'credit_amount' => 570.00,
            'serial_number' => $serial,
            'game_round' => 'RND-001',
        ];

        $callbackUrl = route('game.callback', ['token' => SoftApiService::getCallbackToken()]);

        // 1. First Callback -> Process and settle
        $response = $this->post($callbackUrl, $payload);
        $response->assertStatus(200);
        $response->assertJson(['status' => 1, 'message' => 'OK']);

        $user->refresh();
        $this->assertEquals(570.00, (float) $user->balance);

        $bet = BetRecord::where('serial_number', $serial)->first();
        $this->assertNotNull($bet);
        $this->assertEquals(50.00, (float) $bet->amount);
        $this->assertEquals(120.00, (float) $bet->win_amount);

        // 2. Duplicate Callback -> Idempotent ignore
        $response2 = $this->post($callbackUrl, $payload);
        $response2->assertStatus(200);

        // Balance remains 570.00 and no double BetRecord
        $user->refresh();
        $this->assertEquals(570.00, (float) $user->balance);
        $this->assertEquals(1, BetRecord::where('serial_number', $serial)->count());
    }

    public function test_callback_webhook_payout_field_variations()
    {
        $user = User::factory()->create([
            'username' => 'player_test_win_variations',
            'balance' => 1000.00,
        ]);

        // Test payload using 'payout' key instead of 'win_amount'
        $serial1 = 'SN-WIN-VAR-' . uniqid();
        $payload1 = [
            'member_account' => (string) $user->id,
            'game_uid' => '737',
            'bet_amount' => 100.00,
            'payout' => 250.00,
            'serial_number' => $serial1,
            'game_round' => 'RND-VAR-001',
        ];

        $callbackUrl = route('game.callback', ['token' => SoftApiService::getCallbackToken()]);
        $response = $this->post($callbackUrl, $payload1);
        $response->assertStatus(200);

        $user->refresh();
        // 1000 - 100 + 250 = 1150
        $this->assertEquals(1150.00, (float) $user->balance);

        // Test payload using 'win' key instead of 'win_amount'
        $serial2 = 'SN-WIN-VAR-' . uniqid();
        $payload2 = [
            'member_account' => (string) $user->id,
            'game_uid' => '737',
            'bet_amount' => 50.00,
            'win' => 200.00,
            'serial_number' => $serial2,
            'game_round' => 'RND-VAR-002',
        ];

        $response2 = $this->post($callbackUrl, $payload2);
        $response2->assertStatus(200);

        $user->refresh();
        // 1150 - 50 + 200 = 1300
        $this->assertEquals(1300.00, (float) $user->balance);
    }

    public function test_admin_can_update_softapi_configuration()
    {
        $admin = \App\Models\Admin::create([
            'username' => 'admin_test_api',
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.games.api-config'), [
            'api_url' => 'https://world-casino-api.com/api/v1',
            'api_token' => 'testtoken0000000000000000000000a',
            'api_secret' => 'testsecret000000000000000000000b',
            'currency' => 'BDT',
            'api_enabled' => '1',
            'mock_mode' => '0',
            'home_url' => 'https://lak44.com/lobby',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals('testtoken0000000000000000000000a', Setting::get('game_provider_api_token'));
        $this->assertEquals('testsecret000000000000000000000b', Setting::get('game_provider_api_secret'));
        $this->assertEquals('BDT', Setting::get('game_provider_currency'));
    }

    public function test_callback_balance_check_action()
    {
        $user = User::factory()->create([
            'username' => 'player_bal_check',
            'balance' => 850.75,
        ]);

        $response = $this->postJson(route('game.callback', ['token' => SoftApiService::getCallbackToken()]), [
            'member_account' => (string) $user->id,
            'action' => 'balance',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 1,
            'message' => 'OK',
            'balance' => 850.75,
        ]);
    }

    public function test_callback_encrypted_payload()
    {
        $user = User::factory()->create([
            'username' => 'player_enc_cb',
            'balance' => 500.00,
        ]);

        $secret = 'testsecret000000000000000000000b';
        $serial = 'SN-ENC-' . uniqid();
        $payload = [
            'member_account' => (string) $user->id,
            'game_uid' => '737',
            'bet_amount' => 50.00,
            'win_amount' => 150.00,
            'serial_number' => $serial,
            'game_round' => 'RND-ENC-001',
        ];

        $encryptedPayload = SoftApiService::encrypt($payload, $secret);

        $response = $this->postJson(route('game.callback'), [
            'payload' => $encryptedPayload,
        ]);

        $response->assertStatus(200);
        $user->refresh();
        $this->assertEquals(600.00, (float) $user->balance);

        $bet = BetRecord::where('serial_number', $serial)->first();
        $this->assertNotNull($bet);
        $this->assertEquals(50.00, (float) $bet->amount);
        $this->assertEquals(150.00, (float) $bet->win_amount);
    }

    public function test_callback_refund_rollback_action()
    {
        $user = User::factory()->create([
            'username' => 'player_refund',
            'balance' => 300.00,
        ]);

        $serial = 'SN-REFUND-' . uniqid();
        $response = $this->postJson(route('game.callback', ['token' => SoftApiService::getCallbackToken()]), [
            'member_account' => (string) $user->id,
            'game_uid' => '737',
            'action' => 'refund',
            'bet_amount' => 50.00,
            'serial_number' => $serial,
            'game_round' => 'RND-REF-001',
        ]);

        // A refund for a bet that was never debited is acknowledged but NOT credited (audit 2026-12-12, C-2):
        // it is recorded for review instead of creating money.
        $response->assertStatus(200);
        $user->refresh();
        $this->assertEquals(300.00, (float) $user->balance);

        $bet = BetRecord::where('serial_number', $serial)->first();
        $this->assertNotNull($bet);
        $this->assertEquals('refund_review', $bet->status);
    }

    public function test_callback_separate_bet_and_win_actions()
    {
        $user = User::factory()->create([
            'username' => 'player_step_cb',
            'balance' => 1000.00,
        ]);

        $gameRound = 'RND-STEP-' . uniqid();

        $callbackUrl = route('game.callback', ['token' => SoftApiService::getCallbackToken()]);

        // Step 1: Bet action
        $serialBet = 'SN-STEP-BET-' . uniqid();
        $responseBet = $this->postJson($callbackUrl, [
            'member_account' => (string) $user->id,
            'game_uid' => '737',
            'action' => 'bet',
            'bet_amount' => 100.00,
            'serial_number' => $serialBet,
            'game_round' => $gameRound,
        ]);

        $responseBet->assertStatus(200);
        $user->refresh();
        $this->assertEquals(900.00, (float) $user->balance);

        // Step 2: Win action for same game round
        $serialWin = 'SN-STEP-WIN-' . uniqid();
        $responseWin = $this->postJson($callbackUrl, [
            'member_account' => (string) $user->id,
            'game_uid' => '737',
            'action' => 'win',
            'win_amount' => 250.00,
            'serial_number' => $serialWin,
            'game_round' => $gameRound,
        ]);

        $responseWin->assertStatus(200);
        $user->refresh();
        $this->assertEquals(1150.00, (float) $user->balance);
    }
}

