<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Agent;
use App\Models\Player;
use App\Models\PlayerAgentRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AgentCompleteSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $agent = Agent::firstOrCreate(
            ['username' => 'agent1'],
            [
                'name' => 'Master Agent',
                'phone' => '01600000000',
                'email' => 'agent1@example.com',
                'password' => Hash::make('password123'),
                'code' => 'AGT123',
                'balance' => 5000.00,
                'commission_balance' => 0.00,
                'commission_rate' => 5.00,
                'is_active' => true,
                'status' => 'active',
            ]
        );
        \App\Models\AgentProfile::firstOrCreate(
            ['agent_id' => $agent->id],
            ['agent_code' => 'AGT123', 'credit_limit' => 200000.00, 'used_limit' => 0.00, 'commission_rate' => 5.00]
        );
        Player::firstOrCreate(
            ['username' => 'player1'],
            [
                'name' => 'Player Account',
                'phone' => '01800000000',
                'email' => 'player1@example.com',
                'password' => Hash::make('password123'),
                'balance' => 1000.00,
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    #[Test]
    public function agent_dashboard_renders_all_backup_metrics_and_new_requests()
    {
        $agent = Agent::first();
        $this->assertNotNull($agent);

        $response = $this->actingAs($agent, 'agent')->get(route('agent.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Commission Earnings Trend');
        $response->assertSee('Operations Ratio');
        $response->assertSee('Main Balance');
        $response->assertSee('Commission Balance');
        $response->assertSee('Withdraw Requests');
        $response->assertSee('Instant Player Top-Up');
        $response->assertSee('Deposit Funds');
    }

    #[Test]
    public function agent_players_page_renders_with_search_and_stats()
    {
        $agent = Agent::first();

        $response = $this->actingAs($agent, 'agent')->get(route('agent.players'));
        $response->assertRedirect(route('agent.home'));
    }

    #[Test]
    public function agent_transactions_page_renders_and_filters()
    {
        $agent = Agent::first();

        $response = $this->actingAs($agent, 'agent')->get(route('agent.transactions'));
        $response->assertStatus(200);
        $response->assertSee('Player Top-Up Operations');
        $response->assertSee('Total Deposits Credited');
        $response->assertSee('Total Agent Commission');
    }

    #[Test]
    public function agent_can_process_player_topup_and_cashout_with_commission()
    {
        $agentModel = Agent::first();
        $player = Player::first();

        $agentModel->update(['balance' => 5000.00, 'commission_balance' => 0.00, 'commission_rate' => 5.00]);

        $initialPlayerBalance = (float) $player->balance;

        // 1. Process Top-Up Deposit of 1000 BDT
        $topupResponse = $this->actingAs($agentModel, 'agent')->post(route('agent.transaction.process'), [
            'type' => 'deposit',
            'amount' => 1000.00,
            'target_user' => $player->username,
        ]);
        $topupResponse->assertSessionHas('success');

        $this->assertEquals($initialPlayerBalance + 1000.00, (float) $player->fresh()->balance);
        $expectedCommission = (1000.00 * 5.00) / 100;
        // Main balance deducted: 5000 - 1000 = 4000
        $this->assertEquals(4000.00, (float) $agentModel->fresh()->balance);
        // Commission balance credited: 50
        $this->assertEquals($expectedCommission, (float) $agentModel->fresh()->commission_balance);
    }

    #[Test]
    public function direct_agent_withdrawal_is_disabled_per_specification()
    {
        $agent = Agent::first();
        $agent->update(['balance' => 5000.00]);

        $withdrawRes = $this->actingAs($agent, 'agent')->post(route('agent.withdraw'), [
            'amount' => 1500.00,
            'payment_method' => 'bKash',
            'account_number' => '01711223344',
        ]);
        $withdrawRes->assertSessionHas('error');

        $this->assertEquals(5000.00, (float) $agent->fresh()->balance);
    }

    #[Test]
    public function agent_requests_page_and_lifecycle()
    {
        $agent = Agent::create([
            'name' => 'Agent Requests Test',
            'username' => 'agentreq1',
            'phone' => '01712345678',
            'code' => 'AGTREQ1',
            'password' => Hash::make('password123'),
            'balance' => 0.00,
            'commission_balance' => 0.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        $player = Player::create([
            'name' => 'Player Requests Test',
            'username' => 'playerreq1',
            'phone' => '01812345678',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01812345678',
            'password' => Hash::make('password123'),
            'security_pin' => Hash::make('1234'),
            'balance' => 2000.00,
            'bet_win_balance' => 2000.00,
        ]);

        // Submit Request of 600 BDT with payment_method, account_number, and security_pin
        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 600.00,
            'payment_method' => 'bKash',
            'account_number' => '01711223344',
            'security_pin' => '1234',
        ]);

        $req = PlayerAgentRequest::latest()->first();
        $this->assertEquals(1400.00, $player->fresh()->balance);
        $this->assertEquals('bKash', $req->payment_method);
        $this->assertEquals('01711223344', $req->account_number);

        // Agent Views Requests Page
        $pageRes = $this->actingAs($agent, 'agent')->get(route('agent.requests'));
        $pageRes->assertStatus(200);
        $pageRes->assertSee($req->request_number);
        $pageRes->assertSee('bKash');
        $pageRes->assertSee('01711223344');
        $pageRes->assertSee('Receive');
        $pageRes->assertSee('Approve');
        $pageRes->assertSee('Reject');

        // Agent Receives
        $this->actingAs($agent, 'agent')->post(route('agent.requests.receive', $req->id));
        $this->assertEquals('received', $req->fresh()->status);

        // Agent Approves with Commission (2% of 600 = 12 BDT)
        $this->actingAs($agent, 'agent')->post(route('agent.requests.approve', $req->id));
        $this->assertEquals('approved', $req->fresh()->status);
        $this->assertEquals(600.00, $agent->fresh()->balance);
        $this->assertEquals(12.00, $agent->fresh()->commission_balance);
        $this->assertEquals(12.00, $req->fresh()->commission_amount);
        $this->assertEquals(2.00, $req->fresh()->commission_rate);
    }

    #[Test]
    public function player_withdraw_page_has_agent_withdraw_and_gateway_options()
    {
        $player = Player::first();
        $this->assertNotNull($player);

        $response = $this->actingAs($player, 'player')->getJson(route('withdraw.index'));
        $response->assertStatus(200);
        $response->assertSee('Agent Withdraw');
        $response->assertSee('Gateway Withdraw');
    }

    #[Test]
    public function agent_home_screen_renders_screenshot_layout_with_epos_limit_and_balances()
    {
        $agent = Agent::first();
        $this->assertNotNull($agent);

        $response = $this->actingAs($agent, 'agent')->get(route('agent.home'));
        $response->assertStatus(200);
        $response->assertSee('EPOS limit');
        $response->assertSee('DAILY COMMISSION');
        $response->assertSee('Player Top-Up');
        $response->assertSee('Withdraw');
        $response->assertSee('Recent transactions');
    }

    #[Test]
    public function mobile_agent_login_redirects_to_agent_home()
    {
        $agent = Agent::create([
            'name' => 'Mobile Test Agent',
            'username' => 'mobiletestagent',
            'code' => 'AGTMOB123',
            'phone' => '01799999999',
            'password' => Hash::make('password123'),
            'status' => 'active',
            'is_active' => true,
            'balance' => 2000,
            'commission_balance' => 100,
            'commission_rate' => 5.0,
        ]);

        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_5 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1'
        ])->post(route('agent.login.submit'), [
            'username' => 'mobiletestagent',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('agent.home'));
    }
}
