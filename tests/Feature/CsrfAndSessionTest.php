<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\Test;

class CsrfAndSessionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function csrf_token_endpoint_returns_valid_token_and_auth_status(): void
    {
        $response = $this->get('/csrf-token');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'csrf_token',
            'is_authenticated',
            'guard',
            'redirect_url',
        ]);
        $response->assertJson([
            'is_authenticated' => false,
        ]);
    }

    #[Test]
    public function authenticated_admin_is_redirected_to_dashboard_from_login_page(): void
    {
        $admin = Admin::create([
            'name' => 'Admin User',
            'username' => 'admin_test_session',
            'email' => 'admin_session@lak44.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        // 1. Visit /admin/login while logged in
        $response = $this->actingAs($admin, 'admin')->get('/admin/login');
        $response->assertRedirect(route('admin.dashboard'));

        // 2. Visit generic /login while logged in
        $genericLogin = $this->actingAs($admin, 'admin')->get('/login');
        $genericLogin->assertRedirect(route('admin.dashboard'));

        // 3. Post to /admin/login while already logged in
        $postAttempt = $this->actingAs($admin, 'admin')->post('/admin/login', [
            'username' => 'admin_test_session',
            'password' => 'AdminPass123!',
        ]);
        $postAttempt->assertRedirect(route('admin.dashboard'));
    }

    #[Test]
    public function authenticated_agent_is_redirected_to_dashboard_from_login_page(): void
    {
        $agent = Agent::create([
            'name' => 'Agent User',
            'username' => 'agent_test_session',
            'phone' => '01700112233',
            'code' => 'AGT9999',
            'password' => Hash::make('AgentPass123!'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $response = $this->actingAs($agent, 'agent')->get('/agent/login');
        $response->assertRedirect(route('agent.dashboard'));

        $genericLogin = $this->actingAs($agent, 'agent')->get('/login');
        $genericLogin->assertRedirect(route('agent.dashboard'));
    }

    #[Test]
    public function authenticated_player_is_redirected_from_login_and_register_pages(): void
    {
        $player = Player::create([
            'name' => 'Player Test Session',
            'username' => 'player_test_session',
            'phone' => '01800112233',
            'password' => Hash::make('password123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        // 1. Visit generic /login
        $response = $this->actingAs($player, 'player')->get('/login');
        $response->assertRedirect(route('profile.index'));

        // 2. Visit /register -> serves SPA 200
        $registerPage = $this->actingAs($player, 'player')->get('/register');
        $registerPage->assertStatus(200);
    }

    #[Test]
    public function session_mismatch_exception_redirects_cleanly_for_web(): void
    {
        $middleware = new class extends \App\Http\Middleware\ValidateCsrfToken {
            public function __construct() {}
            protected function runningUnitTests() { return false; }
            protected function inExceptArray($request) { return false; }
        };

        $request = \Illuminate\Http\Request::create('/admin/login', 'POST', [
            '_token' => 'invalid-token',
            'username' => 'admin_test',
        ]);
        $request->setLaravelSession(session()->driver());
        session()->put('_token', 'valid-server-token');

        $response = $middleware->handle($request, function() {
            return response('Next called');
        });

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals(route('admin.login'), $response->headers->get('Location'));
    }
}
