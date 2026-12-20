<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\PlayerAgentRequest;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createAdmin()
    {
        return Admin::firstOrCreate(
            ['username' => 'admin_monitor_tester'],
            [
                'name' => 'Admin Monitor Tester',
                'phone' => '01700000066',
                'email' => 'adminmonitor@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
            ]
        );
    }

    #[Test]
    public function test_admin_can_view_player_agent_requests_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.player-agent-requests'));
        $response->assertStatus(200);
        $response->assertSee('Player → Agent Requests Audit');
        $response->assertSee('Total Requests');
    }

    #[Test]
    public function test_admin_can_view_activity_logs_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.activity-logs'));
        $response->assertStatus(200);
        $response->assertSee('System Activity Audit Logs');
        $response->assertSee('Total Activity Logs');
    }
}
