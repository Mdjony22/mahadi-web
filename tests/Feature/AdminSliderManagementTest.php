<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Slider;
use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminSliderManagementTest extends TestCase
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
            ['username' => 'admin_slider_tester'],
            [
                'name' => 'Admin Slider Tester',
                'phone' => '01700000088',
                'email' => 'adminslider@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    #[Test]
    public function test_admin_can_view_sliders_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.sliders'));
        $response->assertStatus(200);
        $response->assertSee('Sliders & Banners Manager');
    }

    #[Test]
    public function test_admin_can_store_update_toggle_and_delete_hero_slider()
    {
        $admin = $this->createAdmin();

        // 1. Store
        $resStore = $this->actingAs($admin, 'admin')->post(route('admin.sliders.store'), [
            'title_bn' => '৫০% রিচার্জ বোনাস',
            'title_en' => '50% Top-Up Bonus',
            'sub_bn' => 'প্রতিটি এজেন্টের জন্য',
            'link_url' => '/agent-bonus',
            'sort_order' => 2,
        ]);
        $resStore->assertSessionHas('success');

        $slider = Slider::where('title_en', '50% Top-Up Bonus')->first();
        $this->assertNotNull($slider);

        // 2. Update
        $resUpd = $this->actingAs($admin, 'admin')->post(route('admin.sliders.update', $slider->id), [
            'title_bn' => '১০০% রিচার্জ বোনাস VIP',
            'title_en' => '100% Top-Up Bonus VIP',
            'sub_bn' => 'বিশেষ অফার',
            'link_url' => '/vip-bonus',
            'sort_order' => 3,
        ]);
        $resUpd->assertSessionHas('success');
        $this->assertEquals('100% Top-Up Bonus VIP', $slider->fresh()->title_en);

        // 3. Toggle
        $resTog = $this->actingAs($admin, 'admin')->post(route('admin.sliders.toggle', $slider->id));
        $resTog->assertSessionHas('success');
        $this->assertFalse((bool)$slider->fresh()->is_active);

        // 4. Delete
        $resDel = $this->actingAs($admin, 'admin')->delete(route('admin.sliders.destroy', $slider->id));
        $resDel->assertSessionHas('success');
        $this->assertNull(Slider::find($slider->id));
    }

    #[Test]
    public function test_admin_can_store_update_toggle_and_delete_banner()
    {
        $admin = $this->createAdmin();

        // 1. Store Sidebar Banner
        $resStore = $this->actingAs($admin, 'admin')->post(route('admin.banners.store'), [
            'type' => 'sidebar',
            'title' => 'VIP Mega Raffle',
            'target_url' => '/raffle',
            'sort_order' => 1,
        ]);
        $resStore->assertSessionHas('success');

        $banner = Banner::where('title', 'VIP Mega Raffle')->first();
        $this->assertNotNull($banner);

        // 2. Update Banner
        $resUpd = $this->actingAs($admin, 'admin')->post(route('admin.banners.update', $banner->id), [
            'title' => 'VIP Mega Raffle 2026',
            'target_url' => '/raffle-2026',
            'sort_order' => 5,
        ]);
        $resUpd->assertSessionHas('success');
        $this->assertEquals('VIP Mega Raffle 2026', $banner->fresh()->title);

        // 3. Toggle
        $resTog = $this->actingAs($admin, 'admin')->post(route('admin.banners.toggle', $banner->id));
        $resTog->assertSessionHas('success');
        $this->assertFalse((bool)$banner->fresh()->is_active);

        // 4. Delete
        $resDel = $this->actingAs($admin, 'admin')->delete(route('admin.banners.destroy', $banner->id));
        $resDel->assertSessionHas('success');
        $this->assertNull(Banner::find($banner->id));
    }
}
