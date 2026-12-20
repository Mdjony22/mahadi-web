<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\Player;
use App\Models\AgentSecuritySignal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminSecurityTest extends TestCase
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
            ['username' => 'admin_sec_tester'],
            [
                'name' => 'Admin Security Tester',
                'phone' => '01700000044',
                'email' => 'adminsec@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    #[Test]
    public function test_admin_can_view_security_center_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.security.index'));
        $response->assertStatus(200);
        $response->assertSee('Agent Security & Risk Center');
        $response->assertSee('Total Risk Signals');
    }

    #[Test]
    public function test_admin_can_update_security_signal_status_and_toggle_risk_flags()
    {
        $admin = $this->createAdmin();

        $agent = Agent::create([
            'code' => 'SECAGENT' . rand(100, 999),
            'name' => 'Test Sec Agent',
            'username' => 'secagent_' . rand(100, 999),
            'phone' => '0171' . rand(1000000, 9999999),
            'password' => Hash::make('password123'),
            'risk_score' => 25,
            'is_flagged' => true,
        ]);

        $player = Player::create([
            'username' => 'secplayer_' . rand(100, 999),
            'name' => 'Test Sec Player',
            'phone' => '0181' . rand(1000000, 9999999),
            'password' => Hash::make('password123'),
            'risk_score' => 30,
            'is_flagged' => true,
        ]);

        $signal = AgentSecuritySignal::create([
            'agent_id' => $agent->id,
            'player_id' => $player->id,
            'signal_type' => 'ip_overlap',
            'severity' => 'high',
            'risk_score' => 25,
            'ip_address' => '192.168.1.100',
            'details' => 'Agent and Player shared same login IP address.',
            'status' => 'flagged',
        ]);

        // 1. Update Signal Status
        $resSig = $this->actingAs($admin, 'admin')->post(route('admin.security.signal-status', $signal->id), [
            'status' => 'resolved',
            'admin_notes' => 'Investigated and verified clean.',
        ]);
        $resSig->assertSessionHas('success');
        $this->assertEquals('resolved', $signal->fresh()->status);

        // 2. Toggle Agent Flag
        $resAg = $this->actingAs($admin, 'admin')->post(route('admin.security.agent-flag', $agent->id));
        $resAg->assertSessionHas('success');
        $this->assertFalse((bool)$agent->fresh()->is_flagged);

        // 3. Toggle Player Flag
        $resPl = $this->actingAs($admin, 'admin')->post(route('admin.security.player-flag', $player->id));
        $resPl->assertSessionHas('success');
        $this->assertFalse((bool)$player->fresh()->is_flagged);
    }
}
