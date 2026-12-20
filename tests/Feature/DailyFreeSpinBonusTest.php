<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\FreeSpinReward;
use App\Models\Player;
use App\Models\PlayerFreeSpin;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use App\Services\FreeSpinService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DailyFreeSpinBonusTest extends TestCase
{
    use RefreshDatabase;

    protected FreeSpinService $freeSpinService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freeSpinService = app(FreeSpinService::class);

        Setting::set('free_spin_enabled', '1');
        Setting::set('free_spin_popup_duration', '90');
        Setting::set('free_spin_popup_interval', '600');

        // Ensure default test rewards exist
        if (FreeSpinReward::count() === 0) {
            FreeSpinReward::create([
                'name' => 'Balance ৳10',
                'label' => '৳ 10 Cash',
                'reward_type' => 'balance',
                'amount' => 10.00,
                'probability_weight' => 50,
                'is_active' => true,
                'bg_color' => '#d97706',
                'text_color' => '#ffffff',
                'sort_order' => 1,
            ]);

            FreeSpinReward::create([
                'name' => 'Coupon ৳25',
                'label' => '৳ 25 Coupon',
                'reward_type' => 'coupon',
                'amount' => 25.00,
                'probability_weight' => 50,
                'is_active' => true,
                'bg_color' => '#7c3aed',
                'text_color' => '#ffffff',
                'sort_order' => 2,
            ]);
        }
    }

    protected function createTestPlayer(string $username = 'spin_player', float $balance = 0.00, float $totalDeposited = 500.00): Player
    {
        static $counter = 2000;
        $counter++;
        return Player::create([
            'name' => 'Player ' . $counter,
            'username' => $username . '_' . $counter,
            'phone' => '018' . str_pad((string)$counter, 8, '0', STR_PAD_LEFT),
            'password' => Hash::make('password123'),
            'balance' => $balance,
            'total_deposited' => $totalDeposited,
            'non_withdrawable_balance' => 0.00,
            'bonus_balance' => 0.00,
            'user_type' => 'player',
            'is_active' => true,
        ]);
    }

    protected function createSuperAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Super Administrator',
            'username' => 'superadmin_' . uniqid(),
            'email' => 'admin_' . uniqid() . '@example.com',
            'password' => Hash::make('admin123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);
    }

    /**
     * Scenario 1: Unauthenticated visitor status check
     */
    public function test_unauthenticated_visitor_is_not_eligible(): void
    {
        $response = $this->getJson(route('api.player.free-spin.status'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'authenticated' => false,
                'data' => [
                    'eligible' => false,
                    'reason' => 'unauthenticated',
                ],
            ]);
    }

    /**
     * Scenario 2: Eligible player receives active rewards and popup config
     */
    public function test_eligible_player_receives_eligibility_and_rewards_payload(): void
    {
        $player = $this->createTestPlayer('eligible_user');

        $response = $this->actingAs($player, 'player')
            ->getJson(route('api.player.free-spin.status'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'authenticated' => true,
                'data' => [
                    'enabled' => true,
                    'eligible' => true,
                    'reason' => 'eligible',
                    'popup_config' => [
                        'duration_seconds' => 90,
                        'interval_seconds' => 600,
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('data.rewards'));
    }

    /**
     * Scenario 3: Feature disabled globally blocks eligibility and spinning
     */
    public function test_feature_disabled_blocks_eligibility_and_spin_requests(): void
    {
        Setting::set('free_spin_enabled', '0');
        $player = $this->createTestPlayer('blocked_user');

        $statusRes = $this->actingAs($player, 'player')
            ->getJson(route('api.player.free-spin.status'));

        $statusRes->assertStatus(200)
            ->assertJson([
                'data' => [
                    'enabled' => false,
                    'eligible' => false,
                    'reason' => 'disabled',
                ],
            ]);

        $spinRes = $this->actingAs($player, 'player')
            ->postJson(route('api.player.free-spin.spin'));

        $spinRes->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Scenario 4: Player can execute free spin successfully once per calendar day
     */
    public function test_player_can_execute_free_spin_successfully(): void
    {
        $player = $this->createTestPlayer('spinner_one');

        $response = $this->actingAs($player, 'player')
            ->postJson(route('api.player.free-spin.spin'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'success',
            ]);

        $this->assertNotNull($response->json('reward_id'));
        $this->assertNotNull($response->json('reward_type'));

        // Verify PlayerFreeSpin database record
        $today = now('Asia/Dhaka')->toDateString();
        $this->assertDatabaseHas('player_free_spins', [
            'player_id' => $player->id,
            'spin_date' => $today,
            'status' => 'completed',
        ]);
    }

    /**
     * Scenario 5: Repeated spin attempt on the same day is strictly rejected
     */
    public function test_repeated_spin_on_same_day_is_rejected(): void
    {
        $player = $this->createTestPlayer('repeat_spinner');

        // First spin succeeds
        $firstSpin = $this->actingAs($player, 'player')
            ->postJson(route('api.player.free-spin.spin'));
        $firstSpin->assertStatus(200);

        // Immediate second spin request
        $secondSpin = $this->actingAs($player, 'player')
            ->postJson(route('api.player.free-spin.spin'));

        $secondSpin->assertStatus(422)
            ->assertJson([
                'success' => false,
                'status' => 'error',
            ]);

        // Status endpoint now reports already spun today
        $statusRes = $this->actingAs($player, 'player')
            ->getJson(route('api.player.free-spin.status'));

        $statusRes->assertStatus(200)
            ->assertJson([
                'data' => [
                    'eligible' => false,
                    'reason' => 'already_spun_today',
                ],
            ]);
    }

    /**
     * Scenario 6: Database unique constraint guarantees single spin per player per day
     */
    public function test_database_unique_constraint_enforces_single_spin_per_day(): void
    {
        $player = $this->createTestPlayer('constraint_user');
        $today = now('Asia/Dhaka')->toDateString();

        PlayerFreeSpin::create([
            'player_id' => $player->id,
            'spin_date' => $today,
            'reward_type' => 'balance',
            'reward_amount' => 10.00,
            'status' => 'completed',
            'reference_id' => 'SPIN-FIRST-' . $player->id,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        PlayerFreeSpin::create([
            'player_id' => $player->id,
            'spin_date' => $today,
            'reward_type' => 'balance',
            'reward_amount' => 10.00,
            'status' => 'completed',
            'reference_id' => 'SPIN-SECOND-' . $player->id,
        ]);
    }

    /**
     * Scenario 7: Next local calendar day in Asia/Dhaka restores eligibility
     */
    public function test_next_calendar_day_restores_free_spin_eligibility(): void
    {
        $player = $this->createTestPlayer('multi_day_user');
        $yesterday = now('Asia/Dhaka')->subDay()->toDateString();

        // Spin recorded yesterday
        PlayerFreeSpin::create([
            'player_id' => $player->id,
            'spin_date' => $yesterday,
            'reward_type' => 'balance',
            'reward_amount' => 10.00,
            'status' => 'completed',
            'reference_id' => 'SPIN-YEST-' . $player->id,
        ]);

        // Today player is eligible again!
        $statusRes = $this->actingAs($player, 'player')
            ->getJson(route('api.player.free-spin.status'));

        $statusRes->assertStatus(200)
            ->assertJson([
                'data' => [
                    'eligible' => true,
                    'reason' => 'eligible',
                ],
            ]);

        // Today's spin succeeds
        $spinRes = $this->actingAs($player, 'player')
            ->postJson(route('api.player.free-spin.spin'));

        $spinRes->assertStatus(200)->assertJson(['success' => true]);
    }

    /**
     * Scenario 8: Balance Bonus credits player balance and updates non_withdrawable_balance (turnover rule)
     */
    public function test_balance_bonus_credits_player_wallet_and_preserves_turnover_policy(): void
    {
        // Deactivate all rewards except Balance ৳10
        FreeSpinReward::query()->update(['is_active' => false]);
        $balanceReward = FreeSpinReward::create([
            'name' => 'Guaranteed Balance ৳50',
            'label' => '৳ 50 Cash',
            'reward_type' => 'balance',
            'amount' => 50.00,
            'probability_weight' => 100,
            'is_active' => true,
        ]);

        $player = $this->createTestPlayer('balance_winner', 100.00);
        $player->update(['bet_win_balance' => 100.00]);

        $res = $this->actingAs($player, 'player')
            ->postJson(route('api.player.free-spin.spin'));

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'reward_type' => 'balance',
                'reward_amount' => 50.00,
                'new_balance' => 150.00,
            ]);

        $player->refresh();
        $this->assertEquals(150.00, (float)$player->balance);
        $this->assertEquals(50.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(100.00, $player->getWithdrawableBalance());

        // Authoritative transaction was created
        $this->assertDatabaseHas('transactions', [
            'player_id' => $player->id,
            'type' => 'bonus',
            'amount' => 50.00,
            'balance_after' => 150.00,
        ]);
    }

    /**
     * Scenario 9: Coupon Bonus creates unique voucher assigned to player
     */
    public function test_coupon_bonus_creates_assigned_voucher(): void
    {
        FreeSpinReward::query()->update(['is_active' => false]);
        $couponReward = FreeSpinReward::create([
            'name' => 'Guaranteed Coupon ৳75',
            'label' => '৳ 75 Coupon',
            'reward_type' => 'coupon',
            'amount' => 75.00,
            'probability_weight' => 100,
            'is_active' => true,
        ]);

        $player = $this->createTestPlayer('coupon_winner');

        $res = $this->actingAs($player, 'player')
            ->postJson(route('api.player.free-spin.spin'));

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'reward_type' => 'coupon',
                'reward_amount' => 75.00,
            ]);

        $voucherCode = $res->json('voucher_code');
        $this->assertNotNull($voucherCode);

        // Verify voucher exists and is assigned to this player
        $voucher = Voucher::where('code', $voucherCode)->first();
        $this->assertNotNull($voucher);
        $this->assertEquals($player->id, $voucher->assigned_player_id);
        $this->assertEquals(75.00, (float)$voucher->amount);
        $this->assertFalse((bool)$voucher->is_redeemed);
    }

    /**
     * Scenario 10: Assigned coupon cannot be claimed by another unrelated player
     */
    public function test_assigned_coupon_cannot_be_claimed_by_another_player(): void
    {
        $owner = $this->createTestPlayer('coupon_owner');
        $attacker = $this->createTestPlayer('unrelated_user');

        $voucher = Voucher::create([
            'code' => 'SPINOWNER100',
            'title' => 'Assigned Voucher',
            'amount' => 100.00,
            'assigned_player_id' => $owner->id,
            'min_turnover' => 0.00,
            'max_claims' => 1,
            'claims_count' => 0,
            'is_active' => true,
            'is_redeemed' => false,
            'expires_at' => now()->addDays(5),
        ]);

        // Attempt claim by attacker
        $claimRes = $this->actingAs($attacker, 'player')
            ->postJson(route('api.player.voucher.claim'), [
                'voucher_code' => 'SPINOWNER100',
            ]);

        $claimRes->assertStatus(422);

        $voucher->refresh();
        $this->assertFalse((bool)$voucher->is_redeemed);
        $this->assertEquals(0, $voucher->claims_count);
    }

    /**
     * Scenario 11 & 12: Owner player claims voucher, marks as redeemed and cannot be reused
     */
    public function test_assigned_coupon_can_be_redeemed_by_owner_and_cannot_be_reused(): void
    {
        $owner = $this->createTestPlayer('legit_owner', 10.00);

        $voucher = Voucher::create([
            'code' => 'SPINLEGIT50',
            'title' => 'Assigned Voucher',
            'amount' => 50.00,
            'assigned_player_id' => $owner->id,
            'min_turnover' => 0.00,
            'max_claims' => 1,
            'claims_count' => 0,
            'is_active' => true,
            'is_redeemed' => false,
            'expires_at' => now()->addDays(5),
        ]);

        // Owner claims voucher
        $claimRes = $this->actingAs($owner, 'player')
            ->postJson(route('api.player.voucher.claim'), [
                'voucher_code' => 'SPINLEGIT50',
            ]);

        $claimRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'amount' => 50.00,
                'new_balance' => 60.00,
            ]);

        $voucher->refresh();
        $this->assertTrue((bool)$voucher->is_redeemed);
        $this->assertEquals(1, $voucher->claims_count);

        // Attempting to claim again fails
        $reclaimRes = $this->actingAs($owner, 'player')
            ->postJson(route('api.player.voucher.claim'), [
                'voucher_code' => 'SPINLEGIT50',
            ]);

        $reclaimRes->assertStatus(422);
    }

    /**
     * Scenario 13: Player coupons endpoint separates active and redeemed vouchers
     */
    public function test_player_coupons_endpoint_returns_active_and_redeemed_lists(): void
    {
        $player = $this->createTestPlayer('coupon_list_player');

        $activeVoucher = Voucher::create([
            'code' => 'SPINACT1',
            'title' => 'Active Voucher',
            'amount' => 20.00,
            'assigned_player_id' => $player->id,
            'min_turnover' => 0.00,
            'max_claims' => 1,
            'claims_count' => 0,
            'is_active' => true,
            'is_redeemed' => false,
        ]);

        $redeemedVoucher = Voucher::create([
            'code' => 'SPINRED1',
            'title' => 'Redeemed Voucher',
            'amount' => 30.00,
            'assigned_player_id' => $player->id,
            'min_turnover' => 0.00,
            'max_claims' => 1,
            'claims_count' => 1,
            'is_active' => false,
            'is_redeemed' => true,
        ]);

        $res = $this->actingAs($player, 'player')
            ->getJson(route('api.player.free-spin.coupons'));

        $res->assertStatus(200);
        $activeList = $res->json('data.active');
        $redeemedList = $res->json('data.redeemed');

        $this->assertCount(1, $activeList);
        $this->assertEquals('SPINACT1', $activeList[0]['code']);

        $this->assertCount(1, $redeemedList);
        $this->assertEquals('SPINRED1', $redeemedList[0]['code']);
    }

    /**
     * Scenario 14: Admin can view free-spin dashboard and logs
     */
    public function test_admin_can_access_free_spin_dashboard_and_logs(): void
    {
        $admin = $this->createSuperAdmin();

        $indexRes = $this->actingAs($admin, 'admin')
            ->get(route('admin.free-spin.index'));
        $indexRes->assertStatus(200);

        $logsRes = $this->actingAs($admin, 'admin')
            ->get(route('admin.free-spin.logs'));
        $logsRes->assertStatus(200);
    }

    /**
     * Scenario 15: Admin can update settings
     */
    public function test_admin_can_update_free_spin_settings(): void
    {
        $admin = $this->createSuperAdmin();

        $res = $this->actingAs($admin, 'admin')
            ->post(route('admin.free-spin.settings'), [
                'free_spin_enabled' => '1',
                'free_spin_popup_duration' => 120,
                'free_spin_popup_interval' => 900,
            ]);

        $res->assertRedirect(route('admin.free-spin.index'));

        $this->assertEquals('1', Setting::get('free_spin_enabled'));
        $this->assertEquals(120, (int)Setting::get('free_spin_popup_duration'));
        $this->assertEquals(900, (int)Setting::get('free_spin_popup_interval'));
    }

    /**
     * Scenario 16: Admin can add, edit, toggle, and delete rewards
     */
    public function test_admin_reward_crud_operations(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Store
        $storeRes = $this->actingAs($admin, 'admin')
            ->post(route('admin.free-spin.rewards.store'), [
                'name' => 'Bonus ৳200',
                'label' => '৳ 200 Mega',
                'reward_type' => 'balance',
                'amount' => 200.00,
                'probability_weight' => 5,
                'bg_color' => '#10b981',
                'text_color' => '#ffffff',
                'is_active' => '1',
            ]);
        $storeRes->assertRedirect(route('admin.free-spin.index'));

        $reward = FreeSpinReward::where('name', 'Bonus ৳200')->first();
        $this->assertNotNull($reward);
        $this->assertEquals(200.00, (float)$reward->amount);

        // 2. Update
        $updateRes = $this->actingAs($admin, 'admin')
            ->post(route('admin.free-spin.rewards.update', $reward->id), [
                'name' => 'Bonus ৳250',
                'label' => '৳ 250 Mega',
                'reward_type' => 'balance',
                'amount' => 250.00,
                'probability_weight' => 8,
                'bg_color' => '#10b981',
                'text_color' => '#ffffff',
                'is_active' => '1',
            ]);
        $updateRes->assertRedirect(route('admin.free-spin.index'));
        $reward->refresh();
        $this->assertEquals(250.00, (float)$reward->amount);

        // 3. Toggle
        $toggleRes = $this->actingAs($admin, 'admin')
            ->post(route('admin.free-spin.rewards.toggle', $reward->id));
        $toggleRes->assertRedirect(route('admin.free-spin.index'));
        $reward->refresh();
        $this->assertFalse((bool)$reward->is_active);

        // 4. Destroy
        $destroyRes = $this->actingAs($admin, 'admin')
            ->delete(route('admin.free-spin.rewards.destroy', $reward->id));
        $destroyRes->assertRedirect(route('admin.free-spin.index'));
        $this->assertNull(FreeSpinReward::find($reward->id));
    }

    /**
     * Scenario 17: Invalid reward parameters are rejected by validator
     */
    public function test_invalid_reward_settings_are_rejected(): void
    {
        $admin = $this->createSuperAdmin();

        $res = $this->actingAs($admin, 'admin')
            ->post(route('admin.free-spin.rewards.store'), [
                'name' => 'Negative Amount Reward',
                'label' => 'Negative',
                'reward_type' => 'balance',
                'amount' => -50.00, // Invalid negative
                'probability_weight' => 0, // Invalid zero weight
            ]);

        $res->assertSessionHasErrors(['amount', 'probability_weight']);
    }

    /**
     * Scenario 18: Unauthorized guests or standard players cannot access admin endpoints
     */
    public function test_unauthorized_users_cannot_access_free_spin_admin_endpoints(): void
    {
        $player = $this->createTestPlayer('regular_user');

        $res = $this->actingAs($player, 'player')
            ->get(route('admin.free-spin.index'));

        // Should be redirected or 403 by admin.access middleware
        $this->assertTrue(in_array($res->status(), [302, 403]));
    }

    /**
     * Scenario 19: New player without deposit cannot spin, but can view wheel and rewards
     */
    public function test_new_player_without_deposit_cannot_spin_but_can_view_wheel_rewards(): void
    {
        $newPlayer = $this->createTestPlayer('zero_deposit_user', 0.00, 0.00);

        $response = $this->actingAs($newPlayer, 'player')
            ->getJson(route('api.player.free-spin.status'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'authenticated' => true,
                'data' => [
                    'enabled' => true,
                    'eligible' => false,
                    'can_spin' => false,
                    'has_deposited' => false,
                    'reason' => 'no_deposit',
                ],
            ]);

        // Verify rewards array is still present so the player can view the wheel and prizes
        $this->assertNotEmpty($response->json('data.rewards'));
    }

    /**
     * Scenario 20: New player without deposit spin request is rejected with 403 and deposit required message
     */
    public function test_new_player_without_deposit_spin_is_rejected(): void
    {
        $newPlayer = $this->createTestPlayer('zero_deposit_spinner', 0.00, 0.00);

        $response = $this->actingAs($newPlayer, 'player')
            ->postJson(route('api.player.free-spin.spin'));

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'status' => 'error',
            ]);

        $this->assertStringContainsString('ডিপোজিট', $response->json('message'));
    }
}

