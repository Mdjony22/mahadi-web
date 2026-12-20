<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use App\Models\GameCategory;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class IconIntegrityAndRenderingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test all three base layouts load Font Awesome 6.5.2 CDN.
     */
    public function test_layouts_include_font_awesome_cdn()
    {
        $appLayout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $adminLayout = file_get_contents(resource_path('views/layouts/admin.blade.php'));

        $this->assertStringContainsString('cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css', $appLayout);
        $this->assertStringContainsString('cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css', $adminLayout);
    }

    /**
     * Test game categories have Font Awesome icons.
     */
    public function test_game_categories_have_font_awesome_icons()
    {
        GameCategory::create([
            'key' => 'slots',
            'name_bn' => 'স্লট গেমস',
            'name_en' => 'Slot Games',
            'icon' => '<i class="fa-solid fa-gem text-amber-400"></i>',
            'is_active' => true,
            'sort_order' => 1
        ]);

        $categories = GameCategory::all();
        foreach ($categories as $cat) {
            $this->assertStringContainsString('fa-', $cat->icon, "Category {$cat->key} icon should contain fa- class");
        }
    }

    /**
     * Test home page renders Font Awesome icons.
     */
    public function test_home_page_renders_clean_icons()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('font-awesome', false);

        $homeView = file_get_contents(resource_path('views/home.blade.php'));
        $this->assertStringContainsString('fa-solid fa-magnifying-glass', $homeView);
        $this->assertStringContainsString('fa-solid fa-star', $homeView);
        $this->assertStringContainsString('fa-solid fa-crown', $homeView);
        $this->assertStringContainsString('fa-solid fa-cubes', $homeView);
        $this->assertStringContainsString('providers-marquee-wrapper', $homeView);
        $this->assertStringContainsString('providers-marquee-track', $homeView);
    }

    /**
     * Test authenticated player profile page renders Font Awesome icons.
     */
    public function test_profile_page_renders_font_awesome_icons()
    {
        $player = Player::create([
            'name' => 'Icon Test User',
            'username' => 'icontestuser',
            'phone' => '01799999999',
            'password' => Hash::make('password123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $response = $this->actingAs($player, 'player')->getJson('/profile');
        $response->assertStatus(200);
        $response->assertSee('fa-solid fa-gear', false);
        $response->assertSee('fa-solid fa-user-pen', false);
        $response->assertSee('fa-solid fa-key', false);
        $response->assertSee('fa-solid fa-shield-halved', false);
        $response->assertSee('fa-solid fa-handshake', false);
        $response->assertSee('fa-solid fa-ticket', false);
        $response->assertSee('fa-solid fa-trophy', false);
        $response->assertSee('fa-brands fa-whatsapp', false);
        $response->assertSee('fa-solid fa-dice', false);
        $response->assertSee('fa-solid fa-arrows-rotate', false);
    }

    /**
     * Test admin settings & sliders pages render unified Font Awesome icons.
     */
    public function test_admin_settings_and_sliders_render_unified_icons()
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin_icon_test'],
            [
                'name' => 'Admin User',
                'phone' => '01788888888',
                'email' => 'adminicon@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );

        $settingsResponse = $this->actingAs($admin, 'admin')->get('/admin/settings');
        $settingsResponse->assertStatus(200);
        $settingsResponse->assertSee('fa-solid fa-palette', false);
        $settingsResponse->assertSee('fa-solid fa-building', false);
        $settingsResponse->assertSee('fa-solid fa-headset', false);
        $settingsResponse->assertSee('fa-solid fa-handshake', false);
        $settingsResponse->assertSee('fa-solid fa-coins', false);
        $settingsResponse->assertSee('fa-solid fa-gift', false);
        $settingsResponse->assertSee('fa-solid fa-floppy-disk', false);

        $slidersResponse = $this->actingAs($admin, 'admin')->get('/admin/sliders');
        $slidersResponse->assertStatus(200);
        $slidersResponse->assertSee('fa-solid fa-images', false);
        $slidersResponse->assertSee('fa-solid fa-note-sticky', false);
        $slidersResponse->assertSee('fa-solid fa-sliders', false);
        $slidersResponse->assertSee('fa-solid fa-mobile-screen', false);
    }
}
