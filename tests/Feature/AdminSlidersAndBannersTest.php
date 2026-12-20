<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Slider;
use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\UploadedFile;

class AdminSlidersAndBannersTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::firstOrCreate(
            ['username' => 'admin_slider_test'],
            [
                'name' => 'Admin User',
                'phone' => '01722000999',
                'email' => 'adminslidertest@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    /**
     * 1. Admin can view sliders page.
     */
    public function test_admin_can_view_sliders_page()
    {
        Slider::create([
            'title_bn' => 'বড় অফার',
            'title_en' => 'Big Offer',
            'image_url' => 'https://example.com/slide1.jpg',
            'link_url' => '/promotions',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.sliders'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard Image Sliders');
        $response->assertSee('বড় অফার');
    }

    /**
     * 2. Admin can update a slider.
     */
    public function test_admin_can_update_slider()
    {
        $slider = Slider::create([
            'title_bn' => 'পুরাতন স্লাইডার',
            'title_en' => 'Old Slider',
            'image_url' => 'https://example.com/old.jpg',
            'link_url' => '/old-link',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.sliders.update', $slider->id), [
            'title_bn' => 'নতুন আপডেট স্লাইডার',
            'title_en' => 'New Updated Slider',
            'sub_bn' => '১০০% নিশ্চিত বোনাস',
            'sub_en' => '100% Guaranteed Bonus',
            'link_url' => '/new-link',
            'image_url' => 'https://example.com/new.jpg',
            'sort_order' => 5,
            'is_active' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('sliders', [
            'id' => $slider->id,
            'title_bn' => 'নতুন আপডেট স্লাইডার',
            'title_en' => 'New Updated Slider',
            'image_url' => 'https://example.com/new.jpg',
            'sort_order' => 5,
        ]);
    }

    /**
     * 3. Admin can update a sidebar/footer banner.
     */
    public function test_admin_can_update_banner()
    {
        $banner = Banner::create([
            'type' => 'sidebar',
            'title' => 'Old Banner',
            'target_url' => '/old',
            'image_url' => 'https://example.com/b_old.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.banners.update', $banner->id), [
            'title' => 'New Sidebar VIP Banner',
            'type' => 'sidebar',
            'target_url' => '/vip',
            'image_url' => 'https://example.com/b_new.jpg',
            'sort_order' => 3,
            'is_active' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('banners', [
            'id' => $banner->id,
            'title' => 'New Sidebar VIP Banner',
            'target_url' => '/vip',
            'image_url' => 'https://example.com/b_new.jpg',
            'sort_order' => 3,
        ]);
    }

    /**
     * 4. Admin can toggle and delete sliders & banners.
     */
    public function test_admin_can_toggle_and_delete_slider_and_banner()
    {
        $slider = Slider::create([
            'title_bn' => 'স্লাইডার টেস্ট',
            'title_en' => 'Slider Test',
            'image_url' => 'https://example.com/test.jpg',
            'is_active' => true,
        ]);

        $banner = Banner::create([
            'type' => 'footer_slider',
            'title' => 'Footer Test',
            'image_url' => 'https://example.com/foot.jpg',
            'is_active' => true,
        ]);

        // Toggle Slider
        $this->actingAs($this->admin, 'admin')->post(route('admin.sliders.toggle', $slider->id));
        $this->assertFalse((bool)$slider->fresh()->is_active);

        // Toggle Banner
        $this->actingAs($this->admin, 'admin')->post(route('admin.banners.toggle', $banner->id));
        $this->assertFalse((bool)$banner->fresh()->is_active);

        // Delete Slider
        $this->actingAs($this->admin, 'admin')->delete(route('admin.sliders.destroy', $slider->id));
        $this->assertDatabaseMissing('sliders', ['id' => $slider->id]);

        // Delete Banner
        $this->actingAs($this->admin, 'admin')->delete(route('admin.banners.destroy', $banner->id));
        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
    }
}
