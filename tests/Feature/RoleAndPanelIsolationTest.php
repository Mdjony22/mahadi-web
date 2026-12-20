<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Player;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\ReferralAccount;

class RoleAndPanelIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Player $player;
    protected Admin $admin;
    protected Agent $agent;
    protected ReferralAccount $referral;

    protected function setUp(): void
    {
        parent::setUp();

        $this->player = Player::create([
            'name' => 'Player User',
            'username' => 'player_test',
            'phone' => '01800000001',
            'password' => Hash::make('password123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->admin = Admin::create([
            'name' => 'Super Admin',
            'username' => 'admin_test',
            'email' => 'admin@test.com',
            'phone' => '01700000099',
            'password' => Hash::make('password123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->agent = Agent::create([
            'name' => 'Master Agent',
            'username' => 'agent_test',
            'phone' => '01700000001',
            'code' => 'AGT_TEST_1',
            'password' => Hash::make('password123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->referral = ReferralAccount::create([
            'name' => 'Referral Partner',
            'username' => 'ref_partner_test',
            'phone' => '01900000001',
            'referral_code' => 'REFTEST1',
            'password' => Hash::make('password123'),
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    /**
     * Test: When a regular User (Player) is logged in, they CANNOT access Admin/Agent/Referral panels,
     * and visiting their URLs redirects to that specific panel's LOGIN page, NOT the Player Dashboard.
     */
    public function test_player_visiting_other_panels_does_not_redirect_to_player_dashboard(): void
    {
        // 1. Log in as Player
        $this->actingAs($this->player, 'player');

        // Player can access their own profile
        $resPlayer = $this->get('/profile');
        $resPlayer->assertStatus(200);

        // Accessing Admin URL must redirect to /admin/login
        $resAdminDash = $this->get('/admin/dashboard');
        $resAdminDash->assertRedirect(route('admin.login'));

        // Accessing Admin Login Page must render login form (200 OK)
        $resAdminLogin = $this->get('/admin/login');
        $resAdminLogin->assertStatus(200);
        $resAdminLogin->assertSee('Admin Portal');

        // Accessing Agent URL must redirect to /agent/login
        $resAgentDash = $this->get('/agent/dashboard');
        $resAgentDash->assertRedirect(route('agent.login'));

        // Accessing Agent Login Page must render login form (200 OK)
        $resAgentLogin = $this->get('/agent/login');
        $resAgentLogin->assertStatus(200);

        // Accessing Referral Dashboard must redirect to /referral/login
        $resRefDash = $this->get('/referral/dashboard');
        $resRefDash->assertRedirect(route('referral.login'));

        // Accessing Referral Login Page must render login form (200 OK)
        $resRefLogin = $this->get('/referral/login');
        $resRefLogin->assertStatus(200);
    }

    /**
     * Test: When an Admin is logged in, their session is isolated to Admin panel.
     */
    public function test_admin_session_is_isolated(): void
    {
        $this->actingAs($this->admin, 'admin');

        // Admin can access admin dashboard
        $resAdmin = $this->get('/admin/dashboard');
        $resAdmin->assertStatus(200);

        // Admin visiting /admin/login redirects to /admin/dashboard
        $resAdminLogin = $this->get('/admin/login');
        $resAdminLogin->assertRedirect(route('admin.dashboard'));

        // Admin visiting /agent/dashboard is redirected to /agent/login
        $resAgent = $this->get('/agent/dashboard');
        $resAgent->assertRedirect(route('agent.login'));

        // Admin visiting /referral/dashboard is redirected to /referral/login
        $resRef = $this->get('/referral/dashboard');
        $resRef->assertRedirect(route('referral.login'));
    }

    /**
     * Test: When an Agent is logged in, their session is isolated to Agent panel.
     */
    public function test_agent_session_is_isolated(): void
    {
        $this->actingAs($this->agent, 'agent');

        // Agent can access agent dashboard
        $resAgent = $this->get('/agent/dashboard');
        $resAgent->assertStatus(200);

        // Agent visiting /agent/login redirects to /agent/dashboard
        $resAgentLogin = $this->get('/agent/login');
        $resAgentLogin->assertRedirect(route('agent.dashboard'));

        // Agent visiting /admin/dashboard is redirected to /admin/login
        $resAdmin = $this->get('/admin/dashboard');
        $resAdmin->assertRedirect(route('admin.login'));

        // Agent visiting /referral/dashboard is redirected to /referral/login
        $resRef = $this->get('/referral/dashboard');
        $resRef->assertRedirect(route('referral.login'));
    }

    /**
     * Test: When a Referral user is logged in, their session is isolated to Referral portal.
     */
    public function test_referral_session_is_isolated(): void
    {
        $this->actingAs($this->referral, 'referral');

        // Referral user can access referral dashboard
        $resRef = $this->get('/referral/dashboard');
        $resRef->assertStatus(200);

        // Referral user visiting /admin/dashboard is redirected to /admin/login
        $resAdmin = $this->get('/admin/dashboard');
        $resAdmin->assertRedirect(route('admin.login'));

        // Referral user visiting /agent/dashboard is redirected to /agent/login
        $resAgent = $this->get('/agent/dashboard');
        $resAgent->assertRedirect(route('agent.login'));
    }
}
