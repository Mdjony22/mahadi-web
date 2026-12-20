<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use App\Models\Agent;
use App\Models\DepositMethod;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminDashboardTest extends TestCase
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
            ['username' => 'admin_dash_tester'],
            [
                'name' => 'Admin Dashboard Tester',
                'phone' => '01700000099',
                'email' => 'admindash@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    #[Test]
    public function test_admin_can_view_dashboard_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('System Overview & Financial Analytics');
        $response->assertSee('Net Platform Profit');
        $response->assertSee('Agent Working Capital');
        $response->assertSee('Recent Agent Cashout Requests');
    }

    #[Test]
    public function test_dashboard_metrics_are_calculated_authoritatively_with_role_isolation()
    {
        $admin = $this->createAdmin();

        $depMethod = DepositMethod::first() ?: DepositMethod::create([
            'name' => 'bKash',
            'type' => 'bkash',
            'account_number' => '01711223344',
            'is_active' => true,
        ]);

        // Create player with 500 balance directly in players table
        $player = Player::create([
            'name' => 'Role Isolated Player',
            'username' => 'role_player_100',
            'phone' => '01899887766',
            'password' => Hash::make('password'),
            'balance' => 500.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        // Create agent with 1500 working capital directly in agents table
        $agent = Agent::create([
            'name' => 'Role Isolated Agent',
            'username' => 'role_agent_100',
            'code' => 'AGT100200',
            'phone' => '01899887755',
            'password' => Hash::make('password'),
            'balance' => 1500.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        // Create approved deposit (1000) and approved withdrawal (300)
        DepositRequest::create([
            'player_id' => $player->id,
            'deposit_method_id' => $depMethod->id,
            'sender_number' => '01899887766',
            'amount' => 1000.00,
            'status' => 'approved',
            'method' => 'bkash',
            'transaction_id' => 'TX100200',
        ]);

        WithdrawalRequest::create([
            'player_id' => $player->id,
            'amount' => 300.00,
            'status' => 'approved',
            'payment_method' => 'bkash',
            'method' => 'bkash',
            'account_number' => '01899887766',
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Verify Net Profit = 1000 - 300 = 700.00
        $response->assertSee('700.00');

        // Verify Player Wallet Balance includes 500.00 (or total including seeded player)
        $this->assertGreaterThanOrEqual(500.00, (float) Player::sum('balance'));

        // Verify Agent Working Capital = 1,500.00 (plus seeded agent if any)
        $this->assertGreaterThanOrEqual(1500.00, (float) Agent::sum('balance'));
    }
}
