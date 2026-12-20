<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Agent;
use App\Models\Player;
use App\Models\PlayerAgentRequest;
use App\Models\Setting;
use App\Models\AgentProfile;
use App\Models\WithdrawMethod;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AgentWithdrawalModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    #[Test]
    public function test_player_agent_withdrawal_with_payment_method_and_account_number()
    {
        $agent = Agent::firstOrCreate(
            ['username' => 'agent1'],
            [
                'name' => 'Master Agent',
                'phone' => '01600000000',
                'email' => 'agent@lak44.com',
                'password' => Hash::make('test123'),
                'code' => 'AGT123',
                'balance' => 0.00,
                'commission_rate' => 5.00,
                'is_active' => true,
                'status' => 'active',
            ]
        );
        $this->assertNotNull($agent);

        $player = Player::create([
            'name' => 'John Player',
            'username' => 'john_player',
            'phone' => '01700112233',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01700112233',
            'password' => Hash::make('password123'),
            'security_pin' => Hash::make('1234'),
            'balance' => 5000.00,
            'bet_win_balance' => 5000.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        // Submit Withdrawal Request specifying Nagad, account number and Security PIN
        $response = $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 1500.00,
            'payment_method' => 'Nagad',
            'account_number' => '01899887766',
            'security_pin' => '1234',
        ]);

        $response->assertSessionHas('success');

        $req = PlayerAgentRequest::latest()->first();
        $this->assertNotNull($req);
        $this->assertEquals('Nagad', $req->payment_method);
        $this->assertEquals('01899887766', $req->account_number);
        $this->assertEquals(1500.00, $req->amount);
        $this->assertEquals('pending', $req->status);
        $this->assertEquals(3500.00, $player->fresh()->balance);
    }

    #[Test]
    public function test_agent_specific_commission_priority_over_global_setting()
    {
        // Set global setting to 2%
        Setting::set('agent_withdraw_commission_rate', '2.00');

        // Create Agent with custom 3.5% withdrawal commission
        $agent = Agent::create([
            'name' => 'Custom Rate Agent',
            'username' => 'custom_agent',
            'phone' => '01799881122',
            'code' => 'AGT_CUSTOM',
            'password' => Hash::make('secret123'),
            'balance' => 1000.00,
            'commission_rate' => 5.00,
            'withdraw_commission_rate' => 3.50,
            'is_active' => true,
            'status' => 'active',
        ]);

        $player = Player::create([
            'name' => 'Test Player',
            'username' => 'test_p1',
            'phone' => '01800112233',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01800112233',
            'password' => Hash::make('password123'),
            'security_pin' => Hash::make('1234'),
            'balance' => 2000.00,
            'bet_win_balance' => 2000.00,
        ]);

        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 1000.00,
            'payment_method' => 'bKash',
            'account_number' => '01712345678',
            'security_pin' => '1234',
        ]);

        $req = PlayerAgentRequest::latest()->first();

        // Agent Approves
        $this->actingAs($agent, 'agent')->post(route('agent.requests.approve', $req->id));

        $req->refresh();
        $this->assertEquals('approved', $req->status);
        $this->assertEquals(3.50, $req->commission_rate);
        $this->assertEquals(35.00, $req->commission_amount); // 3.5% of 1000 = 35 BDT

        // Initial 1000 + 1000 processed = 2000 BDT Main Balance
        $this->assertEquals(2000.00, $agent->fresh()->balance);
        // 3.5% of 1000 = 35 BDT Commission Balance
        $this->assertEquals(35.00, $agent->fresh()->commission_balance);
    }

    #[Test]
    public function test_global_commission_fallback_when_agent_specific_not_set()
    {
        // Set global setting to 3%
        Setting::set('agent_withdraw_commission_rate', '3.00');

        $agent = Agent::create([
            'name' => 'Standard Agent',
            'username' => 'std_agent',
            'phone' => '01799881133',
            'code' => 'AGT_STD',
            'password' => Hash::make('secret123'),
            'balance' => 0.00,
            'commission_rate' => 5.00,
            'withdraw_commission_rate' => null, // Not configured
            'is_active' => true,
            'status' => 'active',
        ]);

        $player = Player::create([
            'name' => 'Test Player 2',
            'username' => 'test_p2',
            'phone' => '01800112244',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01800112244',
            'password' => Hash::make('password123'),
            'security_pin' => Hash::make('1234'),
            'balance' => 3000.00,
            'bet_win_balance' => 3000.00,
        ]);

        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 2000.00,
            'payment_method' => 'Rocket',
            'account_number' => '01900000000',
            'security_pin' => '1234',
        ]);

        $req = PlayerAgentRequest::latest()->first();
        $this->actingAs($agent, 'agent')->post(route('agent.requests.approve', $req->id));

        $req->refresh();
        $this->assertEquals('approved', $req->status);
        $this->assertEquals(3.00, $req->commission_rate);
        $this->assertEquals(60.00, $req->commission_amount); // 3% of 2000 = 60 BDT
        // Main Balance: 2000 BDT
        $this->assertEquals(2000.00, $agent->fresh()->balance);
        // Commission Balance: 60 BDT
        $this->assertEquals(60.00, $agent->fresh()->commission_balance);
    }

    #[Test]
    public function test_agent_reject_restores_player_balance_with_no_commission()
    {
        $agent = Agent::firstOrCreate(
            ['username' => 'agent_rej'],
            [
                'name' => 'Reject Test Agent',
                'phone' => '01600000001',
                'email' => 'agentrej@lak44.com',
                'password' => Hash::make('test123'),
                'code' => 'AGTREJ',
                'balance' => 500.00,
                'commission_rate' => 5.00,
                'is_active' => true,
                'status' => 'active',
            ]
        );
        $initialAgentBalance = (float) $agent->balance;

        $player = Player::create([
            'name' => 'Player Reject Test',
            'username' => 'player_reject',
            'phone' => '01800112255',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01800112255',
            'password' => Hash::make('password123'),
            'security_pin' => Hash::make('1234'),
            'balance' => 1000.00,
            'bet_win_balance' => 1000.00,
        ]);

        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 500.00,
            'payment_method' => 'bKash',
            'account_number' => '01700000000',
            'security_pin' => '1234',
        ]);

        $req = PlayerAgentRequest::latest()->first();
        $this->assertEquals(500.00, $player->fresh()->balance);

        // Agent Rejects
        $this->actingAs($agent, 'agent')->post(route('agent.requests.reject', $req->id), [
            'rejection_reason' => 'Invalid account number provided.',
        ]);

        $req->refresh();
        $this->assertEquals('rejected', $req->status);
        $this->assertEquals('Invalid account number provided.', $req->rejection_reason);
        $this->assertEquals(0.00, $req->commission_amount);
        $this->assertEquals(1000.00, $player->fresh()->balance); // Balance restored
        $this->assertEquals($initialAgentBalance, (float) $agent->fresh()->balance); // No commission
    }

    #[Test]
    public function test_player_can_cancel_pending_but_not_received_request()
    {
        $agent = Agent::firstOrCreate(
            ['username' => 'agent_cancel'],
            [
                'name' => 'Cancel Test Agent',
                'phone' => '01600000002',
                'email' => 'agentcancel@lak44.com',
                'password' => Hash::make('test123'),
                'code' => 'AGTCAN',
                'balance' => 0.00,
                'commission_rate' => 5.00,
                'is_active' => true,
                'status' => 'active',
            ]
        );

        $player = Player::create([
            'name' => 'Player Cancel Test',
            'username' => 'player_cancel',
            'phone' => '01800112266',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01800112266',
            'password' => Hash::make('password123'),
            'security_pin' => Hash::make('1234'),
            'balance' => 800.00,
            'bet_win_balance' => 800.00,
        ]);

        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 300.00,
            'payment_method' => 'Nagad',
            'account_number' => '01600000000',
            'security_pin' => '1234',
        ]);

        $req = PlayerAgentRequest::latest()->first();
        $this->assertEquals(500.00, $player->fresh()->balance);

        // Cancel while Pending
        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.cancel', $req->id));
        $this->assertEquals('cancelled', $req->fresh()->status);
        $this->assertEquals(800.00, $player->fresh()->balance); // Refunded

        // Submit new request
        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 400.00,
            'payment_method' => 'Nagad',
            'account_number' => '01600000000',
            'security_pin' => '1234',
        ]);
        $req2 = PlayerAgentRequest::where('status', 'pending')->first();

        // Agent receives request
        $this->actingAs($agent, 'agent')->post(route('agent.requests.receive', $req2->id));
        $this->assertEquals('received', $req2->fresh()->status);

        // Player cannot cancel once received
        $cancelRes = $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.cancel', $req2->id));
        $cancelRes->assertSessionHas('error');
        $this->assertEquals('received', $req2->fresh()->status);
    }
}
