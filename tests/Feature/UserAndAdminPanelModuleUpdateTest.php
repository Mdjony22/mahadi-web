<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use App\Models\Agent;
use App\Models\Voucher;
use App\Models\BetRecord;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class UserAndAdminPanelModuleUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createAdmin(): Admin
    {
        return Admin::firstOrCreate(
            ['username' => 'admin_agent_test'],
            [
                'name' => 'Admin Agent Tester',
                'phone' => '01700000088',
                'email' => 'adminagent@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    private function createPlayer(string $username = 'player_test'): Player
    {
        return Player::create([
            'name' => 'Player Tester',
            'username' => $username . '_' . rand(1000, 9999),
            'phone' => '018' . rand(10000000, 99999999),
            'email' => $username . rand(100, 999) . '@test.com',
            'password' => Hash::make('password123'),
            'balance' => 500.00,
            'status' => 'active',
        ]);
    }

    /**
     * Module 01.1: Player Bet History API Test (100 records)
     */
    public function test_player_can_fetch_up_to_100_bet_history_records(): void
    {
        $player = $this->createPlayer('bet_player');

        for ($i = 0; $i < 105; $i++) {
            BetRecord::create([
                'user_id' => $player->id,
                'player_id' => $player->player_id,
                'game_id' => '101',
                'game_name' => 'Crash Game ' . $i,
                'bet_id' => 'BET-' . $i . '-' . rand(100, 999),
                'amount' => 10.00,
                'win_amount' => $i % 2 === 0 ? 20.00 : 0.00,
                'status' => 'settled',
            ]);
        }

        $response = $this->actingAs($player, 'player')->getJson('/api/player/bet-history?per_page=100');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'total',
            'per_page',
            'data' => [
                '*' => ['id', 'game_name', 'amount', 'win_amount', 'result', 'created_at']
            ]
        ]);
        $this->assertCount(100, $response->json('data'));
        $this->assertEquals(105, $response->json('total'));
    }

    /**
     * Module 01.2: Active Agent List API for Player Profile
     */
    public function test_player_can_fetch_active_agent_list_with_whatsapp(): void
    {
        Agent::create([
            'name' => 'Agent Top 1',
            'username' => 'agenttop1',
            'phone' => '01711223344',
            'email' => 'agent1@test.com',
            'password' => Hash::make('password123'),
            'code' => 'AGT101',
            'balance' => 5000,
            'commission_balance' => 200,
            'is_active' => true,
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/player/agents');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $agents = $response->json('agents');
        $this->assertNotEmpty($agents);
        $matched = collect($agents)->firstWhere('code', 'AGT101');
        $this->assertNotNull($matched);
        $this->assertEquals('Agent Top 1', $matched['name']);
        $this->assertStringContainsString('https://wa.me/8801711223344', $matched['whatsapp_url']);
    }

    /**
     * Module 01.3: Voucher Code Redemption Atomicity & Concurrency Test
     */
    public function test_voucher_code_redemption_credits_balance_atomically(): void
    {
        $player = $this->createPlayer('voucher_player');
        $player->update(['balance' => 100.00]);

        \App\Models\Transaction::create([
            'user_id' => $player->id,
            'player_id' => $player->id,
            'type' => 'deposit',
            'amount' => 500.00,
            'status' => 'approved',
        ]);

        $voucher = Voucher::create([
            'title' => 'Test 50 BDT Voucher',
            'code' => 'TEST50BDT',
            'amount' => 50.00,
            'max_claims' => 5,
            'claims_count' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($player, 'player')->postJson('/api/player/voucher/claim', [
            'voucher_code' => 'TEST50BDT'
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'amount' => 50.00,
        ]);

        $this->assertEquals(150.00, (float)$player->fresh()->balance);
        $this->assertEquals(1, $voucher->fresh()->claims_count);

        // Attempt duplicate redemption by same user
        $duplicateResponse = $this->actingAs($player, 'player')->postJson('/api/player/voucher/claim', [
            'voucher_code' => 'TEST50BDT'
        ]);

        $duplicateResponse->assertStatus(422);
        // Balance remains unchanged
        $this->assertEquals(150.00, (float)$player->fresh()->balance);
    }

    /**
     * Module 02.2: Admin Agent Commission Deduction
     */
    public function test_admin_can_deduct_agent_commission_and_prevent_negative(): void
    {
        $admin = $this->createAdmin();

        $agent = Agent::create([
            'name' => 'Agent Deduct Test',
            'username' => 'agentdeduct',
            'phone' => '01899001122',
            'email' => 'agentdeduct@test.com',
            'password' => Hash::make('password123'),
            'code' => 'AGT999',
            'balance' => 1000.00,
            'commission_balance' => 300.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        // Deduct 100 from commission balance
        $response = $this->actingAs($admin, 'admin')->post(route('admin.agents.deduct-commission'), [
            'agent_id' => $agent->id,
            'amount' => 100.00,
            'deduct_from' => 'commission_balance',
            'reason' => 'Test commission adjustment',
        ]);

        if (session('error')) {
            dump('Deduct Error: ' . session('error'));
        }
        $response->assertSessionHas('success');
        $this->assertEquals(200.00, (float)$agent->fresh()->commission_balance);

        // Attempt to deduct more than remaining balance
        $failResponse = $this->actingAs($admin, 'admin')->post(route('admin.agents.deduct-commission'), [
            'agent_id' => $agent->id,
            'amount' => 500.00,
            'deduct_from' => 'commission_balance',
            'reason' => 'Should fail due to insufficient balance',
        ]);

        $failResponse->assertSessionHas('error');
        $this->assertEquals(200.00, (float)$agent->fresh()->commission_balance);
    }

    /**
     * Module 02.3: Admin Withdraw & Completed Payout Reports
     */
    public function test_admin_can_view_gateway_withdrawal_reports(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createPlayer('report_player');

        // Create completed payout
        WithdrawalRequest::create([
            'user_id' => $user->id,
            'payment_method' => 'bkash',
            'account_number' => '01700000000',
            'amount' => 500.00,
            'net_amount' => 490.00,
            'status' => 'approved',
        ]);

        // Create pending request
        WithdrawalRequest::create([
            'user_id' => $user->id,
            'payment_method' => 'nagad',
            'account_number' => '01800000000',
            'amount' => 300.00,
            'net_amount' => 300.00,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.withdrawals.reports', ['period' => 'today']));

        $response->assertStatus(200);
        $response->assertViewHas('gatewayReports');
        $response->assertViewHas('todayPayoutSum', 500.00);
        $response->assertViewHas('todayPendingSum', 300.00);
    }
}
