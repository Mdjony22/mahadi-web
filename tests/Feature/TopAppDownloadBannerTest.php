<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopAppDownloadBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_top_banner_visible_by_default()
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertDontSee('style="display: none !important;"', false);
    }

    public function test_closing_banner_hides_it_for_current_session_and_persists_on_refresh()
    {
        // 1. Send close banner request
        $response = $this->post(route('banner.close'));
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // 2. Check session state
        $this->assertEquals(true, session('top_app_banner_closed'));

        // 3. Reload page in same session - banner remains closed in session
        $reloadResponse = $this->get(route('home'));
        $reloadResponse->assertStatus(200);
        $this->assertTrue((bool) session('top_app_banner_closed'));
    }

    public function test_banner_reappears_after_user_logout_and_login()
    {
        $user = User::factory()->create([
            'username' => 'bannertestuser',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        // Login user
        $this->post(route('profile.login'), [
            'username' => 'bannertestuser',
            'password' => 'password123',
        ]);

        // Close banner during active login session
        $this->post(route('banner.close'));
        $this->assertEquals(true, session('top_app_banner_closed'));

        $this->assertTrue((bool) session('top_app_banner_closed'));

        // Logout user - invalidates session
        $this->get(route('profile.logout'));
        $this->assertNull(session('top_app_banner_closed'));

        // Visit home after logout - banner shows again
        $this->get(route('home'))->assertDontSee('style="display: none !important;"', false);

        // Login again - banner shows again for new session
        $this->post(route('profile.login'), [
            'username' => 'bannertestuser',
            'password' => 'password123',
        ]);

        $this->get(route('home'))->assertDontSee('style="display: none !important;"', false);
    }
}
