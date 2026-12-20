<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Agent;
use App\Models\AgentProfile;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminAgentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createAdmin(): Admin
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin_agent_test'],
            [
                'name' => 'Admin Agent Tester',
                'phone' => '01700000088',
                'email' => 'adminagent@lak44.com',
                'password' => Hash::make('password123'),
                'status' => 'active',
                'is_active' => true,
            ]
        );

        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $admin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }

        return $admin;
    }

    #[Test]
    public function test_admin_can_view_agent_list()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.agents'));
        $response->assertStatus(200);
        $response->assertSee('Agent Management & Commission Controls');
    }

    #[Test]
    public function test_admin_can_create_new_agent()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.agents.store'), [
            'name' => 'New Master Agent',
            'username' => 'agent_new',
            'phone' => '01611223344',
            'email' => 'agentnew@lak44.com',
            'password' => 'password123',
            'code' => 'AGT101',
            'commission_rate' => 6.00,
            'withdraw_commission_rate' => 2.50,
            'initial_balance' => 5000.00,
        ]);

        $response->assertSessionHas('success');

        $agent = Agent::where('code', 'AGT101')->first();
        $this->assertNotNull($agent);
        $this->assertEquals('New Master Agent', $agent->name);
        $this->assertEquals(5000.00, $agent->balance);
        $this->assertEquals(2.50, $agent->withdraw_commission_rate);
    }

    #[Test]
    public function test_admin_can_update_agent_details_and_custom_rates()
    {
        $admin = $this->createAdmin();

        $agent = Agent::create([
            'name' => 'Original Agent',
            'username' => 'agent_upd',
            'phone' => '01699887766',
            'email' => 'orig@lak44.com',
            'password' => Hash::make('password123'),
            'code' => 'AGTUPD',
            'balance' => 1000.00,
            'commission_rate' => 5.00,
            'withdraw_commission_rate' => null,
            'is_active' => true,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.agents.update', $agent->id), [
            'name' => 'Updated Agent Name',
            'code' => 'AGTUPD2',
            'phone' => '01699887755',
            'email' => 'updated_agent@lak44.com',
            'status' => 'active',
            'commission_rate' => 7.00,
            'withdraw_commission_rate' => 3.50,
        ]);

        $response->assertSessionHas('success');

        $agent->refresh();
        $this->assertEquals('Updated Agent Name', $agent->name);
        $this->assertEquals('AGTUPD2', $agent->code);
        $this->assertEquals(3.50, $agent->withdraw_commission_rate);
        $this->assertEquals(7.00, $agent->commission_rate);
    }

    #[Test]
    public function test_admin_can_adjust_agent_balance()
    {
        $admin = $this->createAdmin();

        $agent = Agent::create([
            'name' => 'Balance Agent',
            'username' => 'agent_bal',
            'phone' => '01655443322',
            'password' => Hash::make('password123'),
            'code' => 'AGTBAL',
            'balance' => 2000.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        // Credit 1000 BDT
        $resCredit = $this->actingAs($admin, 'admin')->post(route('admin.agents.balance', $agent->id), [
            'type' => 'add',
            'amount' => 1000.00,
            'reason' => 'Capital replenishment',
        ]);
        $resCredit->assertSessionHas('success');
        $this->assertEquals(3000.00, $agent->fresh()->balance);

        // Debit 500 BDT
        $resDebit = $this->actingAs($admin, 'admin')->post(route('admin.agents.balance', $agent->id), [
            'type' => 'subtract',
            'amount' => 500.00,
            'reason' => 'Capital withdrawal',
        ]);

        $resDebit->assertSessionHas('success');
        $this->assertEquals(2500.00, $agent->fresh()->balance);
    }

    #[Test]
    public function test_admin_can_toggle_agent_status()
    {
        $admin = $this->createAdmin();

        $agent = Agent::create([
            'name' => 'Toggle Agent',
            'username' => 'agent_toggle',
            'phone' => '01644332211',
            'password' => Hash::make('password123'),
            'code' => 'AGTTOG',
            'balance' => 0.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.agents.toggle', $agent->id));
        $response->assertSessionHas('success');

        $this::assertFalse((bool)$agent->fresh()->is_active);
        $this->assertEquals('inactive', $agent->fresh()->status);
    }

    #[Test]
    public function test_admin_can_view_agent_topups_with_filtered_summary()
    {
        $admin = $this->createAdmin();

        $agent = Agent::create([
            'name' => 'Topup Agent',
            'username' => 'agent_topup_test',
            'phone' => '01655112233',
            'password' => Hash::make('password123'),
            'code' => 'AGTTOPUP',
            'balance' => 5000.00,
            'is_active' => true,
            'status' => 'active',
        ]);

        \App\Models\AgentTransaction::create([
            'agent_id' => $agent->id,
            'user_id' => $agent->id,
            'type' => 'deposit',
            'amount' => 1200.00,
            'commission' => 24.00,
            'target_user_identifier' => 'Player Lak0001',
            'created_at' => now(),
        ]);

        \App\Models\AgentTransaction::create([
            'agent_id' => $agent->id,
            'user_id' => $agent->id,
            'type' => 'withdraw',
            'amount' => 500.00,
            'commission' => 10.00,
            'target_user_identifier' => 'Player Lak0002',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.agent-topups', [
            'type' => 'deposit',
            'date' => 'today',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Filtered Summary');
        $response->assertSee('1,200.00');
        $response->assertSee('Filtered Totals:');
    }
}
