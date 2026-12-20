<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use App\Models\Game;
use App\Models\GameCategory;
use App\Models\DepositMethod;
use App\Models\DepositRequest;
use App\Models\WithdrawMethod;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class DepositBonusTurnoverAndPlayPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('game_provider_api_enabled', '1');
        Setting::set('game_provider_mock_mode', '1');
        Setting::set('game_provider_api_secret', 'SEC_TEST_SECRET_KEY');
    }

    public function test_new_player_without_deposit_cannot_launch_game()
    {
        $category = GameCategory::create([
            'key' => 'slots',
            'name_en' => 'Slots',
            'name_bn' => 'স্লট',
            'slug' => 'slots',
            'is_active' => true,
        ]);

        $game = Game::create([
            'game_category_id' => $category->id,
            'name' => 'Sweet Bonanza',
            'slug' => 'sweet-bonanza',
            'game_code' => 'PRAG_SB100',
            'thumbnail' => 'https://example.com/sb.jpg',
            'provider' => 'Pragmatic Play',
            'is_active' => true,
        ]);

        $player = Player::create([
            'name' => 'Test New Player',
            'username' => 'newplayer1',
            'phone' => '01811223344',
            'password' => Hash::make('password'),
            'balance' => 0.00,
            'allow_play_without_deposit' => false,
            'status' => 'active',
        ]);

        $res = $this->actingAs($player, 'player')->postJson("/games/{$game->id}/launch");
        $res->assertStatus(400);
        $res->assertJson([
            'success' => false,
            'require_deposit' => true,
            'code' => 'DEPOSIT_REQUIRED',
            'message' => 'গেম খেলতে হলে আপনাকে প্রথমে ডিপোজিট সম্পন্ন করতে হবে।',
        ]);
    }

    public function test_player_with_admin_permission_can_launch_game_without_deposit()
    {
        $category = GameCategory::create([
            'key' => 'slots2',
            'name_en' => 'Slots 2',
            'name_bn' => 'স্লট ২',
            'slug' => 'slots2',
            'is_active' => true,
        ]);

        $game = Game::create([
            'game_category_id' => $category->id,
            'name' => 'Gates of Olympus',
            'slug' => 'gates-of-olympus',
            'game_code' => 'PRAG_GO100',
            'thumbnail' => 'https://example.com/go.jpg',
            'provider' => 'Pragmatic Play',
            'is_active' => true,
        ]);

        $player = Player::create([
            'name' => 'Exempted Player',
            'username' => 'exemptedplayer',
            'phone' => '01811223355',
            'password' => Hash::make('password'),
            'balance' => 0.00,
            'allow_play_without_deposit' => true,
            'status' => 'active',
        ]);

        $res = $this->actingAs($player, 'player')->postJson("/games/{$game->id}/launch");
        $res->assertStatus(200);
        $res->assertJson(['success' => true]);
    }

    public function test_admin_can_toggle_allow_play_without_deposit_on_player()
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin_user'],
            [
                'name' => 'Super Admin',
                'phone' => '01700000001',
                'email' => 'admin_user@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );

        $player = Player::create([
            'name' => 'Target Player',
            'username' => 'targetuser',
            'phone' => '01711223399',
            'password' => Hash::make('password'),
            'balance' => 0.00,
            'allow_play_without_deposit' => false,
            'status' => 'active',
        ]);

        $res = $this->actingAs($admin, 'admin')->post("/admin/users/{$player->id}/update", [
            'name' => 'Target Player Updated',
            'phone' => '01711223399',
            'user_type' => 'player',
            'status' => 'active',
            'kyc_status' => 'unverified',
            'allow_play_without_deposit' => '1',
        ]);

        $res->assertRedirect();
        $this->assertTrue((bool) $player->fresh()->allow_play_without_deposit);
    }

    public function test_approved_deposit_applies_bonus_percentage_and_turnover_to_main_balance()
    {
        Setting::set('deposit_bonus_percentage', '10.00'); // 10% bonus
        Setting::set('deposit_turnover_multiplier', '1.00'); // 1x turnover

        $admin = Admin::firstOrCreate(
            ['username' => 'admin_boss'],
            [
                'name' => 'Admin Boss',
                'phone' => '01700000002',
                'email' => 'adminboss@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );

        $player = Player::create([
            'name' => 'Bonus Player',
            'username' => 'bonusplayer',
            'phone' => '01799887766',
            'password' => Hash::make('password'),
            'balance' => 0.00,
            'required_turnover' => 0.00,
            'current_turnover' => 0.00,
            'status' => 'active',
        ]);

        $method = DepositMethod::create([
            'name' => 'bKash Merchant',
            'gateway_code' => 'bkash_m',
            'account_number' => '01700000000',
            'type' => 'manual',
            'min_amount' => 10,
            'max_amount' => 50000,
            'is_active' => true,
        ]);

        $deposit = DepositRequest::create([
            'user_id' => $player->id,
            'player_id' => $player->id,
            'deposit_method_id' => $method->id,
            'amount' => 100.00,
            'charge_amount' => 0.00,
            'payable_amount' => 100.00,
            'sender_number' => '01799887766',
            'transaction_id' => 'TRX100BONUS',
            'status' => 'pending',
        ]);

        // Admin approves deposit
        $res = $this->actingAs($admin, 'admin')->post("/admin/deposits/{$deposit->id}/approve");
        $res->assertRedirect();

        // Check Deposit Record
        $dep = $deposit->fresh();
        $this->assertEquals('approved', $dep->status);
        $this->assertEquals(10.00, $dep->bonus_percentage);
        $this->assertEquals(10.00, $dep->bonus_amount);
        $this->assertEquals(100.00, $dep->turnover_required);
        $this->assertTrue((bool) $dep->bonus_applied);

        // Check Player Balance: 100 + 10 = 110 BDT
        $this->assertEquals(110.00, (float) $player->fresh()->balance);
        $this->assertEquals(100.00, (float) $player->fresh()->total_deposited);
        $this->assertEquals(110.00, (float) $player->fresh()->required_turnover);
    }

    public function test_withdrawal_is_restricted_until_turnover_requirement_is_met()
    {
        Setting::set('mhpay_auto_withdraw_enabled', '0');

        $player = Player::create([
            'name' => 'Wager Player',
            'username' => 'wagerplayer',
            'phone' => '01711002233',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01711002233',
            'password' => Hash::make('password'),
            'security_pin' => Hash::make('1234'),
            'balance' => 500.00,
            'bet_win_balance' => 0.00,
            'required_turnover' => 100.00,
            'current_turnover' => 30.00,
            'status' => 'active',
        ]);

        WithdrawMethod::create([
            'name' => 'bKash',
            'type' => 'manual',
            'min_amount' => 50,
            'max_amount' => 20000,
            'charge_percentage' => 0,
            'charge_fixed' => 0,
            'is_active' => true,
        ]);

        // Attempt withdrawal - Should fail due to remaining turnover
        $res = $this->actingAs($player, 'player')->from('/withdraw')->post('/withdraw/submit', [
            'payment_method' => 'bKash',
            'account_number' => '01711002233',
            'amount' => 100.00,
            'security_pin' => '1234',
        ]);

        $res->assertRedirect('/withdraw');
        $res->assertSessionHas('error');
        $this->assertEquals(500.00, (float) $player->fresh()->balance);

        // Player completes remaining turnover and has withdrawable win balance
        $player->update(['current_turnover' => 100.00, 'bet_win_balance' => 500.00]);

        // Attempt withdrawal again - Should succeed
        $res2 = $this->actingAs($player->fresh(), 'player')->from('/withdraw')->post('/withdraw/submit', [
            'payment_method' => 'bKash',
            'account_number' => '01711002233',
            'amount' => 100.00,
            'security_pin' => '1234',
        ]);

        $res2->assertRedirect();
        $this->assertEquals(400.00, (float) $player->fresh()->balance);
    }

    public function test_admin_can_toggle_turnover_rules_and_bypass_turnover_requirement_for_player()
    {
        Setting::set('mhpay_auto_withdraw_enabled', '0');

        $admin = Admin::firstOrCreate(
            ['username' => 'admin_boss_tr'],
            [
                'name' => 'Admin Boss',
                'phone' => '01700000099',
                'email' => 'adminbosstr@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );

        $player = Player::create([
            'name' => 'Turnover Exempt Player',
            'username' => 'exempt_player',
            'phone' => '01711223388',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01711223388',
            'password' => Hash::make('password'),
            'security_pin' => Hash::make('1234'),
            'balance' => 1000.00,
            'bet_win_balance' => 0.00,
            'required_turnover' => 500.00,
            'current_turnover' => 0.00,
            'status' => 'active',
            'skip_turnover' => false,
        ]);

        WithdrawMethod::create([
            'name' => 'bKash',
            'type' => 'manual',
            'min_amount' => 50,
            'max_amount' => 20000,
            'charge_percentage' => 0,
            'charge_fixed' => 0,
            'is_active' => true,
        ]);

        // 1. Attempt withdrawal when Turnover Rules are ON (skip_turnover = false) -> Should be blocked
        $resBlocked = $this->actingAs($player, 'player')->from('/withdraw')->post('/withdraw/submit', [
            'payment_method' => 'bKash',
            'account_number' => '01711223388',
            'amount' => 200.00,
            'security_pin' => '1234',
        ]);
        $resBlocked->assertSessionHas('error');
        $this->assertEquals(1000.00, (float) $player->fresh()->balance);

        // 2. Admin toggles Turnover Rules OFF (skip_turnover = true)
        $adminRes = $this->actingAs($admin, 'admin')->post("/admin/users/{$player->id}/update", [
            'name' => $player->name,
            'phone' => $player->phone,
            'user_type' => 'player',
            'status' => 'active',
            'kyc_status' => 'unverified',
            'skip_turnover' => '1',
        ]);
        $adminRes->assertRedirect();
        $this->assertTrue((bool) $player->fresh()->skip_turnover);

        // 3. Attempt withdrawal again when Turnover Rules are OFF (skip_turnover = true) -> Should succeed immediately without completing turnover
        $resAllowed = $this->actingAs($player->fresh(), 'player')->from('/withdraw')->post('/withdraw/submit', [
            'payment_method' => 'bKash',
            'account_number' => '01711223388',
            'amount' => 200.00,
            'security_pin' => '1234',
        ]);

        $resAllowed->assertRedirect();
        $this->assertEquals(800.00, (float) $player->fresh()->balance);
    }
}
