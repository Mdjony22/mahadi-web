<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminSettingsTest extends TestCase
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
            ['username' => 'admin_settings_tester'],
            [
                'name' => 'Admin Settings Tester',
                'phone' => '01700000077',
                'email' => 'adminsettings@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    #[Test]
    public function test_admin_can_view_settings_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.settings'));
        $response->assertStatus(200);
        $response->assertSee('System Settings');
        $response->assertSee('Branding & Logos', false);
    }

    #[Test]
    public function test_admin_can_update_system_settings()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.settings.update'), [
            'site_name' => 'Lak44 Pro',
            'currency_code' => 'BDT',
            'logo_text' => 'LAK44 PRO',
            'site_tagline' => 'Premier iGaming SaaS',
            'live_support_url' => 'https://t.me/lak44_official_support',
            'whatsapp_number' => '+8801711112222',
            'app_download_url' => 'https://lak44.com/download/app.apk',
            'agent_withdraw_commission_rate' => 2.50,
            'agent_topup_commission_rate' => 6.00,
            'maintenance_mode' => '0',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals('Lak44 Pro', Setting::get('site_name'));
        $this->assertEquals('2.5', (string)Setting::get('agent_withdraw_commission_rate'));
        $this->assertEquals('6', (string)Setting::get('agent_topup_commission_rate'));
    }
}
