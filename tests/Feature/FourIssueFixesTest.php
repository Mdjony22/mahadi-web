<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Player;
use App\Models\Voucher;
use App\Models\Setting;
use App\Models\BetRecord;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FourIssueFixesTest extends TestCase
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

    /**
     * Issue 1 Test: Single combined callback (action = settle) correctly deducts bet amount
     */
    public function test_issue_1_combined_callback_deducts_bet_amount_correctly()
    {
        $player = Player::create([
            'name' => 'Issue 1 Player',
            'username' => 'test_issue1_player',
            'phone' => '01711223301',
            'password' => bcrypt('password123'),
            'balance' => 500.00,
            'status' => 'active',
        ]);

        $serial = 'SN-COMBINED-' . uniqid();
        $payload = [
            'member_account' => (string)$player->id,
            'game_uid' => 'slot_101',
            'game_name' => 'Slot Game 101',
            'action' => 'settle',
            'bet_amount' => 100.00,
            'win_amount' => 250.00,
            'serial_number' => $serial,
            'game_round' => 'RND-ISSUE1-01',
        ];

        $response = $this->postJson(route('game.callback', ['token' => SoftApiService::getCallbackToken()]), $payload);
        $response->assertStatus(200);

        $player->refresh();
        // 500 - 100 + 250 = 650.00 (Bet 100 is deducted, Win 250 is added)
        $this->assertEquals(650.00, (float)$player->balance);

        $bet = BetRecord::where('serial_number', $serial)->first();
        $this->assertNotNull($bet);
        $this->assertEquals(100.00, (float)$bet->amount);
        $this->assertEquals(250.00, (float)$bet->win_amount);
    }

    /**
     * Issue 1 Test: Single loss callback (action = settle, win_amount = 0) correctly deducts bet amount
     */
    public function test_issue_1_combined_loss_callback_deducts_bet_amount()
    {
        $player = Player::create([
            'name' => 'Issue 1 Loss Player',
            'username' => 'test_issue1_loss_player',
            'phone' => '01711223302',
            'password' => bcrypt('password123'),
            'balance' => 500.00,
            'status' => 'active',
        ]);

        $serial = 'SN-LOSS-' . uniqid();
        $payload = [
            'member_account' => (string)$player->id,
            'game_uid' => 'slot_102',
            'game_name' => 'Slot Game 102',
            'action' => 'settle',
            'bet_amount' => 100.00,
            'win_amount' => 0.00,
            'serial_number' => $serial,
            'game_round' => 'RND-ISSUE1-02',
        ];

        $response = $this->postJson(route('game.callback', ['token' => SoftApiService::getCallbackToken()]), $payload);
        $response->assertStatus(200);

        $player->refresh();
        // 500 - 100 = 400.00 (Bet 100 deducted)
        $this->assertEquals(400.00, (float)$player->balance);
    }

    /**
     * Issue 2 Test: Browser / Voucher code apply validations
     */
    public function test_issue_2_browser_voucher_code_apply_validations()
    {
        $player = Player::create([
            'username' => 'test_issue2_player',
            'name' => 'Issue 2 Player',
            'phone' => '01711223399',
            'password' => bcrypt('password123'),
            'balance' => 100.00,
            'status' => 'active',
        ]);

        // 1. Invalid Code
        $resInvalid = $this->actingAs($player, 'player')->post(route('profile.voucher.claim'), ['voucher_code' => 'INVALID999']);
        $resInvalid->assertSessionHas('error', 'ভাউচার কোডটি সঠিক নয়। অনুগ্রহ করে কোডটি পুনরায় যাচাই করুন।');

        // 2. Inactive Code
        $inactiveVoucher = Voucher::create([
            'code' => 'INACTIVE100',
            'title' => 'Inactive Code',
            'amount' => 100.00,
            'max_claims' => 10,
            'claims_count' => 0,
            'is_active' => false,
        ]);
        $resInactive = $this->actingAs($player, 'player')->post(route('profile.voucher.claim'), ['voucher_code' => 'INACTIVE100']);
        $resInactive->assertSessionHas('error', 'এই ভাউচার কোডটি বর্তমানে নিষ্ক্রিয় রয়েছে।');

        // 3. Expired Code
        $expiredVoucher = Voucher::create([
            'code' => 'EXPIRED50',
            'title' => 'Expired Code',
            'amount' => 50.00,
            'max_claims' => 10,
            'claims_count' => 0,
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);
        $resExpired = $this->actingAs($player, 'player')->post(route('profile.voucher.claim'), ['voucher_code' => 'EXPIRED50']);
        $resExpired->assertSessionHas('error', 'এই ভাউচার কোডের মেয়াদ শেষ হয়ে গিয়েছে।');

        // 4. Limit Exceeded Code
        $maxedVoucher = Voucher::create([
            'code' => 'MAXED20',
            'title' => 'Max Claims Code',
            'amount' => 20.00,
            'max_claims' => 1,
            'claims_count' => 1,
            'is_active' => true,
        ]);
        $resMaxed = $this->actingAs($player, 'player')->post(route('profile.voucher.claim'), ['voucher_code' => 'MAXED20']);
        $resMaxed->assertSessionHas('error', 'এই ভাউচারটির ব্যবহারের সর্বোচ্চ সীমা পূর্ণ হয়ে গিয়েছে।');

        // 5. Valid Code -> Claim Success
        $validVoucher = Voucher::create([
            'code' => 'VALID50',
            'title' => 'Valid Bonus Voucher',
            'amount' => 50.00,
            'max_claims' => 5,
            'claims_count' => 0,
            'is_active' => true,
        ]);
        $resValid = $this->actingAs($player, 'player')->post(route('profile.voucher.claim'), ['voucher_code' => 'VALID50']);
        $resValid->assertSessionHas('success');

        $player->refresh();
        $this->assertEquals(150.00, (float)$player->balance);

        // 6. Already Claimed Check
        $resAlready = $this->actingAs($player, 'player')->post(route('profile.voucher.claim'), ['voucher_code' => 'VALID50']);
        $resAlready->assertSessionHas('error', 'আপনি ইতিমধ্যে এই ভাউচার কোডটি ব্যবহার করেছেন!');
    }

    /**
     * Issue 3 Test: 99 Game Loot callback processing
     */
    public function test_issue_3_99_game_loot_callback_processing()
    {
        $player = Player::create([
            'name' => 'Issue 3 Player',
            'username' => 'test_issue3_player',
            'phone' => '01711223303',
            'password' => bcrypt('password123'),
            'balance' => 200.00,
            'status' => 'active',
        ]);

        $serial = 'SN-99LOOT-' . uniqid();
        $payload = [
            'member_account' => (string)$player->id,
            'game_uid' => '99',
            'game_name' => '99 Game',
            'action' => 'loot',
            'bet_amount' => 20.00,
            'loot_amount' => 150.00,
            'serial_number' => $serial,
            'game_round' => 'RND-99-LOOT-01',
        ];

        $response = $this->postJson(route('game.callback', ['token' => SoftApiService::getCallbackToken()]), $payload);
        $response->assertStatus(200);

        $player->refresh();
        // 200 - 20 + 150 = 330.00
        $this->assertEquals(330.00, (float)$player->balance);

        $bet = BetRecord::where('serial_number', $serial)->first();
        $this->assertNotNull($bet);
        $this->assertEquals('win', $bet->status);
        $this->assertEquals(150.00, (float)$bet->win_amount);
    }
}
