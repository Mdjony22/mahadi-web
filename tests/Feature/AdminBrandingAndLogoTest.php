<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\UploadedFile;

class AdminBrandingAndLogoTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::firstOrCreate(
            ['username' => 'admin_branding_test'],
            [
                'name' => 'Admin User',
                'phone' => '01744000999',
                'email' => 'adminbranding@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    /**
     * 1. Test updating logos via direct URL.
     */
    public function test_admin_can_update_logos_via_url()
    {
        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.settings.update'), [
            'site_name' => 'Lak44 Brand',
            'site_logo' => 'https://example.com/logo-player.png',
            'admin_logo' => 'https://example.com/logo-admin.png',
            'favicon' => 'https://example.com/fav.ico',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertEquals('https://example.com/logo-player.png', Setting::get('site_logo'));
        $this->assertEquals('https://example.com/logo-admin.png', Setting::get('admin_logo'));
        $this->assertEquals('https://example.com/fav.ico', Setting::get('favicon'));
    }

    /**
     * 2. Test updating logos via file upload.
     */
    public function test_admin_can_upload_logo_and_favicon_files()
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $logoFile = UploadedFile::fake()->createWithContent('test_logo.png', $png);
        $adminLogoFile = UploadedFile::fake()->createWithContent('test_admin_logo.png', $png);
        $favFile = UploadedFile::fake()->createWithContent('test_fav.png', $png);

        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.settings.update'), [
            'site_name' => 'Lak44 Uploads',
            'site_logo_file' => $logoFile,
            'admin_logo_file' => $adminLogoFile,
            'favicon_file' => $favFile,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertStringStartsWith('/uploads/logos/site_logo_', Setting::get('site_logo'));
        $this->assertStringStartsWith('/uploads/logos/admin_logo_', Setting::get('admin_logo'));
        $this->assertStringStartsWith('/uploads/logos/favicon_', Setting::get('favicon'));
    }

    /**
     * 3. Front-end player page and Admin page render the updated logos and favicons.
     */
    public function test_frontend_and_admin_render_active_logos_and_favicon()
    {
        Setting::set('site_logo', 'https://example.com/live-site-logo.png');
        Setting::set('admin_logo', 'https://example.com/live-admin-logo.png');
        Setting::set('favicon', 'https://example.com/live-favicon.ico');

        // Front-end Player Homepage
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertSee('live-site-logo.png');
        $homeRes->assertSee('live-favicon.ico');

        // Admin Dashboard
        $adminRes = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'));
        $adminRes->assertStatus(200);
        $adminRes->assertSee('https://example.com/live-admin-logo.png');
        $adminRes->assertSee('https://example.com/live-favicon.ico');
    }
}
