<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BetRecord;
use App\Models\Player;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\VipCashbackClaim;
use App\Models\VipCashbackBetRecord;
use App\Models\Wallet;
use App\Services\VipCashbackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VipCashbackSystemTest extends TestCase
{
    use RefreshDatabase;

    protected VipCashbackService $cashbackService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cashbackService = app(VipCashbackService::class);

        Setting::set('vip_cashback_enabled', '1');
        Setting::set('vip_cashback_percentage', '1.00');
        Setting::set('vip_cashback_min_claim', '1.00');
        Setting::set('vip_cashback_turnover_multiplier', '1.0');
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

    protected function createTestPlayer(string $username = 'player_vip', float $balance = 500.00): Player
    {
        static $counter = 1000;
        $counter++;
        return Player::create([
            'name' => 'VIP Player ' . $counter,
            'username' => $username . '_' . $counter,
            'password' => Hash::make('password123'),
            'phone' => '017' . rand(10000000, 99999999),
            'balance' => $balance,
            'non_withdrawable_balance' => 0.00,
            'bonus_balance' => 0.00,
            'total_deposited' => 1000.00,
            'total_withdrawn' => 0.00,
            'required_turnover' => 0.00,
            'current_turnover' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    protected function createBet(Player $player, float $amount, string $status = 'settled', ?float $winAmount = 0.00): BetRecord
    {
        return BetRecord::create([
            'player_id' => $player->id,
            'user_id' => $player->id,
            'bet_id' => 'BET_' . uniqid(),
            'game_id' => 1,
            'game_name' => 'Live Roulette',
            'amount' => $amount,
            'win_amount' => $winAmount,
            'status' => $status,
        ]);
    }

    /**
     * Requirement 1: Admin enables VIP Cashback and sets a 1% rate.
     */
    public function test_requirement_1_admin_enables_vip_cashback_and_sets_rate(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.vip-cashback.settings'), [
            'vip_cashback_enabled' => '1',
            'vip_cashback_percentage' => '1.00',
            'vip_cashback_min_claim' => '1.00',
            'vip_cashback_turnover_multiplier' => '1.0',
        ]);

        $response->assertRedirect(route('admin.vip-cashback.index'));
        $this->assertTrue($this->cashbackService->isEnabled());
        $this->assertEquals(1.00, $this->cashbackService->getCashbackPercentage());
    }

    /**
     * Requirement 2: A qualifying 1,000 BDT bet produces 10 BDT of cashback.
     */
    public function test_requirement_2_qualifying_1000_bet_produces_10_cashback_at_1_percent(): void
    {
        Setting::set('vip_cashback_percentage', '1.00');
        $player = $this->createTestPlayer('cb_player_1');

        $this->createBet($player, 1000.00, 'settled');

        $summary = $this->cashbackService->getPlayerSummary($player);
        $this->assertEquals(1000.00, $summary['total_eligible_bet']);
        $this->assertEquals(10.00, $summary['available_cashback']);
        $this->assertEquals(10.00, $summary['total_cashback_earned']);
        $this->assertTrue($summary['can_claim']);
    }

    /**
     * Requirement 3: A qualifying 1,000 BDT bet produces 20 BDT when configured rate is 2%.
     */
    public function test_requirement_3_qualifying_1000_bet_produces_20_cashback_at_2_percent(): void
    {
        Setting::set('vip_cashback_percentage', '2.00');
        $player = $this->createTestPlayer('cb_player_2');

        $this->createBet($player, 1000.00, 'settled');

        $summary = $this->cashbackService->getPlayerSummary($player);
        $this->assertEquals(1000.00, $summary['total_eligible_bet']);
        $this->assertEquals(20.00, $summary['available_cashback']);
        $this->assertEquals(20.00, $summary['total_cashback_earned']);
    }

    /**
     * Requirement 4: Ineligible or cancelled bets do not create unjustified claimable cashback.
     */
    public function test_requirement_4_ineligible_and_cancelled_bets_do_not_produce_cashback(): void
    {
        Setting::set('vip_cashback_percentage', '1.00');
        $player = $this->createTestPlayer('ineligible_player');

        // Create ineligible bets: pending, void, cancelled, refunded, 0 amount
        $this->createBet($player, 1000.00, 'pending');
        $this->createBet($player, 1000.00, 'cancelled');
        $this->createBet($player, 1000.00, 'void');
        $this->createBet($player, 1000.00, 'refunded');
        $this->createBet($player, 0.00, 'settled');

        $summary = $this->cashbackService->getPlayerSummary($player);
        $this->assertEquals(0.00, $summary['total_eligible_bet']);
        $this->assertEquals(0.00, $summary['available_cashback']);
        $this->assertFalse($summary['can_claim']);
    }

    /**
     * Requirement 5: Repeated processing of the same bet does not duplicate cashback.
     */
    public function test_requirement_5_repeated_processing_does_not_duplicate_cashback(): void
    {
        Setting::set('vip_cashback_percentage', '1.00');
        $player = $this->createTestPlayer('idempotent_player');

        $bet = $this->createBet($player, 1000.00, 'settled');

        // Claim first time
        $claimResult = $this->cashbackService->claimCashback($player);
        $this->assertTrue($claimResult['success']);
        $this->assertEquals(10.00, $claimResult['claimed_amount']);

        // Check summary after claim: available should be 0, previously claimed should be 10
        $summary = $this->cashbackService->getPlayerSummary($player);
        $this->assertEquals(0.00, $summary['available_cashback']);
        $this->assertEquals(10.00, $summary['previously_claimed_cashback']);
        $this->assertEquals(10.00, $summary['total_cashback_earned']);

        // Verify bet record in vip_cashback_bet_records
        $this->assertEquals(1, VipCashbackBetRecord::where('bet_record_id', $bet->id)->count());

        // Attempt second claim should fail because bet is already claimed
        $this->expectException(\DomainException::class);
        $this->cashbackService->claimCashback($player);
    }

    /**
     * Requirement 6: A player can claim eligible cashback successfully.
     */
    public function test_requirement_6_player_can_claim_eligible_cashback_successfully(): void
    {
        Setting::set('vip_cashback_percentage', '1.00');
        $player = $this->createTestPlayer('active_claimer', 100.00);
        $player->update(['bet_win_balance' => 100.00]);

        $this->createBet($player, 500.00, 'settled'); // 5 BDT cashback

        $response = $this->actingAs($player, 'player')
            ->postJson(route('api.player.vip-cashback.claim'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'claimed_amount' => 5.00,
                'new_balance' => 105.00,
            ]);

        $player->refresh();
        $this->assertEquals(105.00, (float) $player->balance);
        $this->assertEquals(5.00, (float) $player->non_withdrawable_balance);
        $this->assertDatabaseHas('vip_cashback_claims', [
            'player_id' => $player->id,
            'claim_amount' => 5.00,
            'cashback_rate' => 1.00,
            'status' => 'completed',
        ]);
    }

    /**
     * Requirement 7: Repeated or concurrent claim requests cannot credit cashback twice.
     */
    public function test_requirement_7_repeated_or_concurrent_claims_cannot_credit_twice(): void
    {
        Setting::set('vip_cashback_percentage', '1.00');
        $player = $this->createTestPlayer('concurrency_player', 100.00);

        $this->createBet($player, 1000.00, 'settled'); // 10 BDT

        // First API request
        $res1 = $this->actingAs($player, 'player')
            ->postJson(route('api.player.vip-cashback.claim'));
        $res1->assertStatus(200);

        // Immediate second API request (replay)
        $res2 = $this->actingAs($player, 'player')
            ->postJson(route('api.player.vip-cashback.claim'));
        $res2->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $player->refresh();
        // Balance must strictly be 110.00 (not 120.00)
        $this->assertEquals(110.00, (float) $player->balance);
        $this->assertEquals(1, VipCashbackClaim::where('player_id', $player->id)->count());
    }

    /**
     * Requirement 8: Failed claims do not lose the player's entitlement.
     */
    public function test_requirement_8_failed_claim_does_not_lose_entitlement(): void
    {
        Setting::set('vip_cashback_percentage', '1.00');
        Setting::set('vip_cashback_min_claim', '50.00'); // Minimum claim 50 BDT
        $player = $this->createTestPlayer('min_thresh_player');

        $this->createBet($player, 1000.00, 'settled'); // Produces 10 BDT, which is < 50 BDT

        try {
            $this->cashbackService->claimCashback($player);
            $this->fail('Expected DomainException for minimum threshold.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('threshold', $e->getMessage());
        }

        // Verify the bet was NOT consumed and player still has entitlement
        $summary = $this->cashbackService->getPlayerSummary($player);
        $this->assertEquals(10.00, $summary['available_cashback']);
        $this->assertEquals(0, VipCashbackBetRecord::where('player_id', $player->id)->count());
    }

    /**
     * Requirement 9: Invalid percentage configurations are rejected.
     */
    public function test_requirement_9_invalid_percentage_configurations_are_rejected(): void
    {
        $admin = $this->createSuperAdmin();

        // Test negative rate
        $resNegative = $this->actingAs($admin, 'admin')->post(route('admin.vip-cashback.settings'), [
            'vip_cashback_percentage' => '-5.00',
        ]);
        $resNegative->assertSessionHasErrors(['vip_cashback_percentage']);

        // Test rate > 50%
        $resExcessive = $this->actingAs($admin, 'admin')->post(route('admin.vip-cashback.settings'), [
            'vip_cashback_percentage' => '75.00',
        ]);
        $resExcessive->assertSessionHasErrors(['vip_cashback_percentage']);

        // Test non-numeric rate
        $resInvalid = $this->actingAs($admin, 'admin')->post(route('admin.vip-cashback.settings'), [
            'vip_cashback_percentage' => 'abc',
        ]);
        $resInvalid->assertSessionHasErrors(['vip_cashback_percentage']);
    }

    /**
     * Requirement 10: Cashback records and wallet transactions reconcile correctly.
     */
    public function test_requirement_10_cashback_records_and_transactions_reconcile(): void
    {
        Setting::set('vip_cashback_percentage', '2.00');
        $player = $this->createTestPlayer('reconcile_player', 50.00);

        $this->createBet($player, 2500.00, 'settled'); // 2% of 2500 = 50 BDT

        $claim = $this->cashbackService->claimCashback($player);

        $this->assertDatabaseHas('vip_cashback_claims', [
            'player_id' => $player->id,
            'claim_reference' => $claim['claim_reference'],
            'claim_amount' => 50.00,
            'cashback_rate' => 2.00,
            'total_bet_amount' => 2500.00,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('transactions', [
            'player_id' => $player->id,
            'reference_id' => $claim['claim_reference'],
            'type' => 'cashback',
            'amount' => 50.00,
            'balance_after' => 100.00,
            'status' => 'completed',
        ]);
    }

    /**
     * Requirement 11: Existing turnover and withdrawal restrictions continue to work.
     */
    public function test_requirement_11_turnover_and_withdrawal_restrictions_preserved(): void
    {
        Setting::set('vip_cashback_percentage', '1.00');
        Setting::set('vip_cashback_turnover_multiplier', '1.0');
        $player = $this->createTestPlayer('turnover_player', 0.00);

        $this->createBet($player, 1000.00, 'settled'); // 10 BDT cashback

        $this->cashbackService->claimCashback($player);

        $player->refresh();
        $this->assertEquals(10.00, (float) $player->balance);
        $this->assertEquals(10.00, (float) $player->non_withdrawable_balance);

        // Player cannot withdraw because turnover requirement has not been met
        $this->assertFalse($player->canWithdraw(10.00));
        $this->assertEquals(0.00, $player->getWithdrawableBalance());

        // Player wagers 10 BDT to fulfill turnover requirement
        $player->deductNonWithdrawableTurnover(10.00);
        $player->save();

        $player->refresh();
        $this->assertEquals(0.00, (float) $player->required_turnover);
    }

    /**
     * Requirement 12: Player profile and Admin panel endpoints function correctly without regressions.
     */
    public function test_requirement_12_player_profile_and_admin_panel_endpoints_functional(): void
    {
        $player = $this->createTestPlayer('endpoint_player', 300.00);
        $this->createBet($player, 1000.00, 'settled');

        // Player profile API contains vip_cashback summary
        $profileRes = $this->actingAs($player, 'player')->getJson(route('api.player.profile'));
        $profileRes->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'user',
                'wallet',
                'vip_cashback' => [
                    'is_enabled',
                    'cashback_percentage',
                    'total_eligible_bet',
                    'available_cashback',
                    'previously_claimed_cashback',
                    'total_cashback_earned',
                    'can_claim',
                    'claims_history',
                ],
            ]);

        // Dedicated VIP Cashback endpoint
        $cbRes = $this->actingAs($player, 'player')->getJson(route('api.player.vip-cashback'));
        $cbRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'cashback' => [
                    'is_enabled' => true,
                    'available_cashback' => 10.00,
                ],
            ]);

        // Admin Panel VIP Cashback dashboard
        $admin = $this->createSuperAdmin();
        $adminRes = $this->actingAs($admin, 'admin')->get(route('admin.vip-cashback.index'));
        $adminRes->assertStatus(200)
            ->assertSee('VIP Cashback Configuration');
    }
}
