<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\Player;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AdminAccountIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;
    protected Player $player;
    protected Agent $agentAccount;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // 1. Create Admin Account
        $this->admin = Admin::firstOrCreate(
            ['username' => 'admin_test_isolation'],
            [
                'name' => 'Super Admin',
                'email' => 'admin_isolation@lak44.com',
                'phone' => '01700998877',
                'password' => Hash::make('password123'),
                'is_active' => true,
                'status' => 'active',
            ]
        );

        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->admin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }

        // 2. Create Regular Player
        $this->player = Player::create([
            'name' => 'Regular Player User',
            'username' => 'player_only_99',
            'phone' => '01811223344',
            'email' => 'player99@lak44.com',
            'password' => Hash::make('password123'),
            'balance' => 1000.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        // 3. Create Agent Account
        $this->agentAccount = Agent::create([
            'name' => 'Agent Partner Account',
            'username' => 'agent_only_99',
            'phone' => '01755667788',
            'email' => 'agent99@lak44.com',
            'password' => Hash::make('password123'),
            'code' => 'AGT9999',
            'balance' => 5000.00,
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    /**
     * 1. /admin/users strictly shows Players and NEVER Agents.
     */
    public function test_admin_users_route_only_shows_players_and_never_agents()
    {
        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.users'));

        $response->assertStatus(200);
        $response->assertSee('player_only_99');
        $response->assertDontSee('agent_only_99');
    }

    /**
     * 2. /admin/agents strictly shows Agents and NEVER Players.
     */
    public function test_admin_agents_route_only_shows_agents_and_never_players()
    {
        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.agents'));

        $response->assertStatus(200);
        $response->assertSee('agent_only_99');
        $response->assertDontSee('player_only_99');
    }

    /**
     * 3. Affiliate routes are eliminated from routing table.
     */
    public function test_affiliate_routes_are_eliminated()
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('affiliate.login'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.affiliates.index'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('affiliate.dashboard'));
    }
}
