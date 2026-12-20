<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\Player;
use App\Models\User;
use App\Models\Clear;
use App\Models\PlayerAgentRequest;
use App\Models\ActivityLog;

class SeparateAuthAndPlayerAgentRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test Module 1: Separate Authentication Systems & Guard Isolation
     */
    public function test_separate_authentication_system()
    {
        $admin = Admin::create([
            'name' => 'Admin Test',
            'username' => 'admintest',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
        ]);

        $agent = Agent::create([
            'name' => 'Agent Test',
            'username' => 'agenttest',
            'phone' => '01700000001',
            'code' => 'AGTTEST',
            'password' => Hash::make('password123'),
        ]);

        $user = User::factory()->create([
            'name' => 'Player Test',
            'username' => 'playertest',
            'phone' => '01800000001',
            'password' => Hash::make('password123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        // 1. Admin Login
        $responseAdmin = $this->post(route('admin.login.submit'), [
            'username' => 'admintest',
            'password' => 'password123',
        ]);
        $responseAdmin->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');

        // 2. Agent Login
        $responseAgent = $this->post(route('agent.login.submit'), [
            'username' => 'agenttest',
            'password' => 'password123',
        ]);
        $responseAgent->assertRedirect(route('agent.dashboard'));
        $this->assertAuthenticatedAs($agent, 'agent');

        // 3. Player Login
        $responsePlayer = $this->post(route('profile.login'), [
            'username' => 'playertest',
            'password' => 'password123',
        ]);
        $responsePlayer->assertRedirect(route('profile.index'));
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test Module 4: Player to Agent Request Complete Flow & Atomic Balance Refunds
     */
    public function test_player_to_agent_request_flow_and_refunds()
    {
        $agent = Agent::create([
            'name' => 'Agent Verification Test',
            'username' => 'agentverify',
            'phone' => '01799999999',
            'code' => 'AGT999',
            'password' => Hash::make('password123'),
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        \App\Models\AgentProfile::firstOrCreate(
            ['user_id' => $agent->id],
            [
                'agent_code' => 'AGT999-' . $agent->id,
                'status' => 'active',
            ]
        );

        $player = Player::create([
            'name' => 'Player Request Test',
            'username' => 'playerreq',
            'phone' => '01899999999',
            'password' => Hash::make('password123'),
            'security_pin' => Hash::make('1234'),
            'balance' => 500.00,
            'bet_win_balance' => 500.00,
        ]);

        // Step 4: Verify Agent API
        $verifyRes = $this->actingAs($player, 'player')->postJson(route('applet.verify-agent'), [
            'agent_identifier' => 'AGT999',
        ]);
        $verifyRes->assertStatus(200)->assertJson(['valid' => true]);

        // Step 5 & 6: Submit Request of 200 BDT
        $storeRes = $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 200.00,
            'security_pin' => '1234',
        ]);
        $storeRes->assertSessionHas('success');

        // Check Player balance is 300 (500 - 200)
        $this->assertEquals(300.00, $player->fresh()->balance);

        $agentRequest = PlayerAgentRequest::latest()->first();
        $this->assertEquals('pending', $agentRequest->status);

        // Check Activity Log recorded
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Request Created',
            'user_type' => 'player',
        ]);

        // Cancellation Test: Player cancels pending request
        $cancelRes = $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.cancel', $agentRequest->id));
        $cancelRes->assertSessionHas('success');

        // Check Player balance refunded back to 500
        $this->assertEquals(500.00, $player->fresh()->balance);
        $this->assertEquals('cancelled', $agentRequest->fresh()->status);

        // Check Activity Log recorded
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Cancelled',
            'user_type' => 'player',
        ]);

        // Now test Agent Receive, Approve, & Reject logic
        // 2nd Request: Submit 150 BDT
        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 150.00,
            'security_pin' => '1234',
        ]);
        $this->assertEquals(350.00, $player->fresh()->balance);

        $req2 = PlayerAgentRequest::where('status', 'pending')->first();

        // Agent receives request
        $receiveRes = $this->actingAs($agent, 'agent')->post(route('agent.requests.receive', $req2->id));
        $receiveRes->assertSessionHas('success');
        $this->assertEquals('received', $req2->fresh()->status);

        // Player tries to cancel received request (Should fail)
        $failCancel = $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.cancel', $req2->id));
        $failCancel->assertSessionHas('error');
        $this->assertEquals('received', $req2->fresh()->status);

        // Agent Rejects request -> atomic refund to player balance
        $rejectRes = $this->actingAs($agent, 'agent')->post(route('agent.requests.reject', $req2->id), [
            'rejection_reason' => 'Invalid details',
        ]);
        $rejectRes->assertSessionHas('success');
        $this->assertEquals('rejected', $req2->fresh()->status);
        $this->assertEquals(500.00, $player->fresh()->balance);

        // 3rd Request: Agent Approve
        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 100.00,
            'security_pin' => '1234',
        ]);
        $req3 = PlayerAgentRequest::where('status', 'pending')->first();

        $approveRes = $this->actingAs($agent, 'agent')->post(route('agent.requests.approve', $req3->id));
        $approveRes->assertSessionHas('success');
        $this->assertEquals('approved', $req3->fresh()->status);
        $this->assertEquals(100.00, $agent->fresh()->balance);
        $this->assertEquals(2.00, $agent->fresh()->commission_balance);
        $this->assertEquals(2.00, $req3->fresh()->commission_amount);
    }
}
