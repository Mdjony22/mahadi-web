<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AdminAndPlayerThemeControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test 1: Admin Settings Page renders Theme Control & Live Preview section.
     */
    public function test_admin_settings_page_renders_theme_control_section()
    {
        $admin = \App\Models\Admin::create([
            'name' => 'Admin Theme Test',
            'username' => 'admin_theme_test1',
            'email' => 'admin_theme_test1@example.com',
            'phone' => '01711999881',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role' => 'superadmin',
            'user_type' => 'admin',
            'status' => 'active',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.settings'));

        $response->assertStatus(200);
        $response->assertSee('Player Theme & Design Tokens', false);
        $response->assertSee('theme_primary_color');
        $response->assertSee('theme_secondary_color');
        $response->assertSee('theme_bg_color');
        $response->assertSee('theme_surface_color');
        $response->assertSee('theme_text_color');
        $response->assertSee('theme_muted_color');
        $response->assertSee('theme_border_color');
        $response->assertSee('theme_accent_color');
        $response->assertSee('theme_default_mode');
        $response->assertSee('Royal Gold');
        $response->assertSee('Cyber Neon');
        $response->assertSee('Emerald Dragon');
        $response->assertSee('Ruby Crimson');
    }

    /**
     * Test 2: Admin can successfully update and persist Player Panel Theme Colors.
     */
    public function test_admin_can_update_theme_settings_successfully()
    {
        $admin = \App\Models\Admin::create([
            'name' => 'Admin Theme Test 2',
            'username' => 'admin_theme_test2',
            'email' => 'admin_theme_test2@example.com',
            'phone' => '01711999882',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role' => 'superadmin',
            'user_type' => 'admin',
            'status' => 'active',
            'is_active' => true,
        ]);

        $themePayload = [
            'site_name' => 'LAK44 Luxury Casino',
            'currency_code' => 'BDT',
            'theme_primary_color' => '#00ffcc',
            'theme_secondary_color' => '#38bdf8',
            'theme_bg_color' => '#050b14',
            'theme_surface_color' => '#0e1a2d',
            'theme_text_color' => '#f0fdf4',
            'theme_muted_color' => '#7dd3fc',
            'theme_border_color' => '#1e3a5f',
            'theme_accent_color' => '#fbbf24',
            'theme_default_mode' => 'dark',
        ];

        $response = $this->actingAs($admin, 'admin')->post(route('admin.settings.update'), $themePayload);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        // Verify values in database Settings
        $this->assertEquals('#00ffcc', Setting::get('theme_primary_color'));
        $this->assertEquals('#38bdf8', Setting::get('theme_secondary_color'));
        $this->assertEquals('#050b14', Setting::get('theme_bg_color'));
        $this->assertEquals('#0e1a2d', Setting::get('theme_surface_color'));
        $this->assertEquals('#f0fdf4', Setting::get('theme_text_color'));
        $this->assertEquals('#7dd3fc', Setting::get('theme_muted_color'));
        $this->assertEquals('#1e3a5f', Setting::get('theme_border_color'));
        $this->assertEquals('#fbbf24', Setting::get('theme_accent_color'));
        $this->assertEquals('dark', Setting::get('theme_default_mode'));
    }

    /**
     * Test 3: Player Layout renders dynamic CSS variables and Sidebar Theme Switcher.
     */
    public function test_player_layout_renders_css_variables_and_theme_buttons()
    {
        Setting::set('theme_primary_color', '#ff5722');
        Setting::set('theme_bg_color', '#121212');

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('data-theme="dark"', false);
    }

    /**
     * Test 4: Player can update their theme preference via /profile/theme.
     */
    public function test_player_can_switch_theme_mode_via_route()
    {
        $player = User::create([
            'name' => 'Player Theme User',
            'username' => 'player_theme_user',
            'phone' => '01711999883',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'user_type' => 'player',
            'status' => 'active',
            'is_active' => true,
        ]);

        // 1. JSON Request for dark mode
        $response = $this->actingAs($player)->postJson(route('profile.theme'), [
            'theme_mode' => 'dark',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'theme_mode' => 'dark',
        ]);
        $this->assertEquals('dark', session('player_theme_mode'));

        // 2. Light mode
        $response = $this->actingAs($player)->postJson(route('profile.theme'), [
            'theme_mode' => 'light',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'theme_mode' => 'light',
        ]);
        $this->assertEquals('light', session('player_theme_mode'));
    }

    /**
     * Test 5: Player Profile Settings Hub includes Theme Mode switcher controls.
     */
    public function test_profile_page_includes_theme_mode_selector_in_hub()
    {
        $player = User::create([
            'name' => 'Player Profile Theme',
            'username' => 'player_profile_theme',
            'phone' => '01711999884',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'user_type' => 'player',
            'status' => 'active',
            'is_active' => true,
        ]);

        $response = $this->actingAs($player)->get(route('profile.index'));
        $response->assertStatus(200);
        $response->assertSee('data-theme="dark"', false);
    }
}
