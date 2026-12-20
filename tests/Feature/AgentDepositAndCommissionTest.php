<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\Player;
use App\Models\AgentProfile;
use App\Models\Wallet;
use App\Models\AgentPaymentMethod;
use App\Models\AgentDeposit;
use App\Models\PlayerAgentRequest;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;

class AgentDepositAndCommissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createAdmin()
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin_test_user'],
            [
                'name' => 'Admin Tester',
                'phone' => '01799887700',
                'email' => 'admintest@lak44.com',
                'password' => Hash::make('password123'),
                'is_active' => true,
                'status' => 'active',
            ]
        );
        $role = \App\Models\Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin', 'is_system' => true]);
        $admin->roles()->syncWithoutDetaching([$role->id]);
        return $admin;
    }

    #[Test]
    public function test_agent_can_view_deposit_page_and_active_methods()
    {
        $agent = Agent::firstOrCreate(
            ['username' => 'agent_dep_test'],
            [
                'name' => 'Deposit Test Agent',
                'phone' => '01611223344',
                'email' => 'agentdep@lak44.com',
                'password' => Hash::make('password123'),
                'code' => 'AGTDEP1',
                'balance' => 2000.00,
                'commission_balance' => 150.00,
                'is_active' => true,
                'status' => 'active',
            ]
        );

        $response = $this->actingAs($agent, 'agent')->get(route('agent.deposit'));
        $response->assertStatus(200);
        $response->assertSee('Agent Main Balance Deposit');
        $response->assertSee('Select Payment Method');
        $response->assertSee('Submit Deposit Details');
    }

    #[Test]
    public function test_agent_can_submit_deposit_request()
    {
        Storage::fake('public');

        $agent = Agent::firstOrCreate(
            ['username' => 'agent_dep_sub'],
            [
                'name' => 'Sub Test Agent',
                'phone' => '01611223355',
                'email' => 'agentsub@lak44.com',
                'password' => Hash::make('password123'),
                'code' => 'AGTSUB1',
                'balance' => 0.00,
                'commission_balance' => 0.00,
                'is_active' => true,
                'status' => 'active',
            ]
        );

        $method = AgentPaymentMethod::create([
            'name' => 'Corporate bKash',
            'type' => 'Mobile Banking',
            'account_number' => '01711223344',
            'account_name' => 'Corporate Ops',
            'min_amount' => 500.00,
            'max_amount' => 50000.00,
            'is_active' => true,
        ]);

        $file = UploadedFile::fake()->createWithContent('receipt.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $response = $this->actingAs($agent, 'agent')->post(route('agent.deposit.store'), [
            'agent_payment_method_id' => $method->id,
            'amount' => 5000.00,
            'sender_number' => '01855667788',
            'transaction_id' => 'TRX12345678',
            'screenshot' => $file,
        ]);

        $response->assertSessionHas('success');

        $deposit = AgentDeposit::latest()->first();
        $this->assertNotNull($deposit);
        $this->assertEquals($agent->id, $deposit->agent_id);
        $this->assertEquals(5000.00, $deposit->amount);
        $this->assertEquals('TRX12345678', $deposit->transaction_id);
        $this->assertEquals('pending', $deposit->status);
        $this->assertEquals(0.00, $agent->fresh()->balance); // Balance not credited until approved
    }

    #[Test]
    public function test_admin_can_approve_agent_deposit_and_credit_main_balance()
    {
        $admin = $this->createAdmin();

        $agent = Agent::create([
            'name' => 'Agent Approved Test',
            'username' => 'agent_appr',
            'phone' => '01611223366',
            'password' => Hash::make('password123'),
            'code' => 'AGTAPP',
            'balance' => 1000.00,
            'commission_balance' => 0.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        $deposit = AgentDeposit::create([
            'deposit_number' => 'AGDEP-20260815-TEST',
            'agent_id' => $agent->id,
            'amount' => 10000.00,
            'payment_method_name' => 'Bank Transfer',
            'transaction_id' => 'BANK998877',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.agent-deposits.approve', $deposit->id));
        $response->assertSessionHas('success');

        $deposit->refresh();
        $this->assertEquals('approved', $deposit->status);
        $this->assertNotNull($deposit->processed_at);

        // Main Balance is credited: 1000 + 10000 = 11000 BDT
        $this->assertEquals(11000.00, $agent->fresh()->balance);
    }

    #[Test]
    public function test_admin_can_reject_agent_deposit_with_no_balance_change()
    {
        $admin = $this->createAdmin();

        $agent = Agent::create([
            'name' => 'Agent Reject Test',
            'username' => 'agent_rej_dep',
            'phone' => '01611223377',
            'password' => Hash::make('password123'),
            'code' => 'AGTREJDEP',
            'balance' => 500.00,
            'commission_balance' => 0.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        $deposit = AgentDeposit::create([
            'deposit_number' => 'AGDEP-20260815-REJ',
            'agent_id' => $agent->id,
            'amount' => 3000.00,
            'payment_method_name' => 'Nagad',
            'transaction_id' => 'FAKE999',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.agent-deposits.reject', $deposit->id), [
            'admin_note' => 'Payment not found on corporate statement',
        ]);
        $response->assertSessionHas('success');

        $deposit->refresh();
        $this->assertEquals('rejected', $deposit->status);
        $this->assertEquals('Payment not found on corporate statement', $deposit->admin_note);

        // Main balance remains unchanged
        $this->assertEquals(500.00, $agent->fresh()->balance);
    }

    #[Test]
    public function test_player_topup_deducts_main_balance_and_credits_commission_balance()
    {
        $agent = Agent::firstOrCreate(
            ['username' => 'agent_topup_tester'],
            [
                'name' => 'Agent Topup Tester',
                'phone' => '01611223388',
                'password' => Hash::make('password123'),
                'code' => 'AGTTOPUP1',
                'balance' => 5000.00,
                'commission_balance' => 0.00,
                'commission_rate' => 5.00,
                'is_active' => true,
                'status' => 'active',
            ]
        );
        $agent->update([
            'balance' => 5000.00,
            'commission_balance' => 0.00,
            'commission_rate' => 5.00,
        ]);

        $player = Player::firstOrCreate(
            ['username' => 'player_topup_target'],
            [
                'name' => 'Player Target',
                'phone' => '01811223399',
                'password' => Hash::make('password123'),
                'balance' => 200.00,
                'is_active' => true,
                'status' => 'active',
            ]
        );

        $initialPlayerBalance = (float) $player->balance;

        // Process Player Top-Up of 1000 BDT
        $response = $this->actingAs($agent, 'agent')->post(route('agent.transaction.process'), [
            'type' => 'deposit',
            'amount' => 1000.00,
            'target_user' => $player->username,
        ]);
        $response->assertSessionHas('success');

        // Player receives 1000 BDT
        $this->assertEquals($initialPlayerBalance + 1000.00, (float) $player->fresh()->balance);

        // Agent Main Balance is deducted: 5000 - 1000 = 4000 BDT
        $this->assertEquals(4000.00, (float) $agent->fresh()->balance);

        // 5% Commission (50 BDT) is credited to Commission Balance (NOT Main Balance)
        $this->assertEquals(50.00, (float) $agent->fresh()->commission_balance);
    }

    #[Test]
    public function test_player_withdrawal_approval_credits_amount_to_main_and_commission_to_commission_balance()
    {
        $agent = Agent::create([
            'name' => 'Withdrawal Comm Agent',
            'username' => 'agt_wd_comm',
            'phone' => '01699990001',
            'password' => Hash::make('password123'),
            'code' => 'AGTWDCOMM',
            'balance' => 1000.00,
            'commission_balance' => 20.00,
            'withdraw_commission_rate' => 3.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        $player = Player::create([
            'name' => 'Player Cashout Test',
            'username' => 'ply_cashout_test',
            'phone' => '01899990002',
            'password' => Hash::make('password123'),
            'security_pin' => Hash::make('1234'),
            'balance' => 5000.00,
            'bet_win_balance' => 5000.00,
            'phone_verified_at' => now(),
            'phone_verified_number' => '01899990002',
            'is_active' => true,
            'status' => 'active',
        ]);

        // Submit Player Withdrawal request of 2000 BDT
        $this->actingAs($player, 'player')->post(route('applet.agent-withdraw-request.store'), [
            'agent_id' => $agent->id,
            'amount' => 2000.00,
            'payment_method' => 'bKash',
            'account_number' => '01711002233',
            'security_pin' => '1234',
        ]);

        $req = PlayerAgentRequest::latest()->first();

        // Agent Approves
        $this->actingAs($agent, 'agent')->post(route('agent.requests.approve', $req->id));

        $req->refresh();
        $this->assertEquals('approved', $req->status);
        $this->assertEquals(60.00, $req->commission_amount); // 3% of 2000 = 60 BDT

        // Main Balance receives processed amount: 1000 + 2000 = 3000 BDT
        $this->assertEquals(3000.00, $agent->fresh()->balance);

        // Commission Balance receives commission: 20 + 60 = 80 BDT
        $this->assertEquals(80.00, $agent->fresh()->commission_balance);
    }

    #[Test]
    public function test_daily_commission_conversion_command()
    {
        $agent1 = Agent::create([
            'name' => 'Daily Comm Agent 1',
            'username' => 'comm_agt_1',
            'phone' => '01688880001',
            'password' => Hash::make('password123'),
            'code' => 'AGTCOMM1',
            'balance' => 2000.00,
            'commission_balance' => 350.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        $agent2 = Agent::create([
            'name' => 'Daily Comm Agent 2',
            'username' => 'comm_agt_2',
            'phone' => '01688880002',
            'password' => Hash::make('password123'),
            'code' => 'AGTCOMM2',
            'balance' => 500.00,
            'commission_balance' => 120.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        // Run Artisan conversion command
        Artisan::call('agent:convert-commissions');

        $agent1->refresh();
        $agent2->refresh();

        // Agent 1: 2000 + 350 = 2350 Main Balance, Commission Balance = 0.00
        $this->assertEquals(2350.00, $agent1->balance);
        $this->assertEquals(0.00, $agent1->commission_balance);

        // Agent 2: 500 + 120 = 620 Main Balance, Commission Balance = 0.00
        $this->assertEquals(620.00, $agent2->balance);
        $this->assertEquals(0.00, $agent2->commission_balance);
    }

    #[Test]
    public function test_direct_agent_withdrawal_is_disabled()
    {
        $agent = Agent::create([
            'name' => 'Direct WD Test Agent',
            'username' => 'direct_wd_agt',
            'phone' => '01677770001',
            'password' => Hash::make('password123'),
            'code' => 'AGTDIRWD',
            'balance' => 5000.00,
            'bet_win_balance' => 5000.00,
            'phone_verified_at' => now(),
            'phone_verified_number' => '01899990002',
            'is_active' => true,
            'status' => 'active',
        ]);

        $response = $this->actingAs($agent, 'agent')->post(route('agent.withdraw'), [
            'amount' => 1000.00,
            'payment_method' => 'bKash',
            'account_number' => '01711223344',
        ]);

        $response->assertSessionHas('error');
        // Balance remains untouched
        $this->assertEquals(5000.00, $agent->fresh()->balance);
    }

    #[Test]
    public function test_admin_agent_payment_methods_crud()
    {
        $admin = $this->createAdmin();

        // 1. Create Payment Method
        $createRes = $this->actingAs($admin, 'admin')->post(route('admin.agent-payment-methods.store'), [
            'name' => 'City Bank Corporate',
            'type' => 'Bank Transfer',
            'account_number' => '9988776655',
            'account_name' => 'Lak44 Ops Ltd',
            'min_amount' => 1000.00,
            'max_amount' => 500000.00,
            'deposit_charge' => 0.00,
        ]);
        $createRes->assertSessionHas('success');

        $method = AgentPaymentMethod::where('account_number', '9988776655')->first();
        $this->assertNotNull($method);
        $this->assertEquals('City Bank Corporate', $method->name);
        $this->assertTrue($method->is_active);

        // 2. Toggle Status
        $toggleRes = $this->actingAs($admin, 'admin')->post(route('admin.agent-payment-methods.toggle', $method->id));
        $toggleRes->assertSessionHas('success');
        $this->assertFalse((bool)$method->fresh()->is_active);

        // 3. Update Method
        $updateRes = $this->actingAs($admin, 'admin')->post(route('admin.agent-payment-methods.update', $method->id), [
            'name' => 'City Bank Corporate Updated',
            'type' => 'Bank Transfer',
            'account_number' => '9988776655',
            'account_name' => 'Lak44 Ops Ltd Updated',
            'min_amount' => 2000.00,
            'max_amount' => 600000.00,
        ]);
        $updateRes->assertSessionHas('success');
        $this->assertEquals('City Bank Corporate Updated', $method->fresh()->name);
        $this->assertEquals(2000.00, $method->fresh()->min_amount);

        // 4. Delete Method
        $deleteRes = $this->actingAs($admin, 'admin')->delete(route('admin.agent-payment-methods.destroy', $method->id));
        $deleteRes->assertSessionHas('success');
        $this->assertNull(AgentPaymentMethod::find($method->id));
    }
}
