<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Player;
use App\Models\Announcement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;

class AdminAnnouncementManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createAdmin(): Admin
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin_notice_test'],
            [
                'name' => 'Admin Notice Tester',
                'phone' => '01700000099',
                'email' => 'adminnotice@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );

        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $admin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }

        return $admin;
    }

    #[Test]
    public function test_admin_can_view_announcements_ticker_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.announcements.index'));
        $response->assertStatus(200);
        $response->assertSee('Notice & Ticker Manager');
        $response->assertSee('ticker-content');
    }

    #[Test]
    public function test_admin_can_create_new_ticker_notice()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.announcements.store'), [
            'text_bn' => 'নতুন অফার: ১০০% বোনাস ডিপোজিটে পান!',
            'text_en' => 'New Offer: Get 100% bonus on deposit!',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('announcements', [
            'text_bn' => 'নতুন অফার: ১০০% বোনাস ডিপোজিটে পান!',
            'text_en' => 'New Offer: Get 100% bonus on deposit!',
            'is_active' => 1,
        ]);
    }

    #[Test]
    public function test_admin_can_update_existing_ticker_notice()
    {
        $admin = $this->createAdmin();
        $ann = Announcement::create([
            'text_bn' => 'প্রাথমিক নোটিশ',
            'text_en' => 'Initial Notice',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.announcements.update', $ann->id), [
            'text_bn' => 'আপডেটকৃত নোটিশ বার্তা',
            'text_en' => 'Updated Notice Message',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $ann->refresh();
        $this->assertEquals('আপডেটকৃত নোটিশ বার্তা', $ann->text_bn);
        $this->assertEquals('Updated Notice Message', $ann->text_en);
    }

    #[Test]
    public function test_admin_can_toggle_ticker_notice_status()
    {
        $admin = $this->createAdmin();
        $ann = Announcement::create([
            'text_bn' => 'টগল টেস্ট নোটিশ',
            'text_en' => 'Toggle Test Notice',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.announcements.toggle', $ann->id));
        $response->assertRedirect();

        $ann->refresh();
        $this->assertFalse($ann->is_active);

        // Toggle back to active
        $this->actingAs($admin, 'admin')->post(route('admin.announcements.toggle', $ann->id));
        $ann->refresh();
        $this->assertTrue($ann->is_active);
    }

    #[Test]
    public function test_admin_can_delete_ticker_notice()
    {
        $admin = $this->createAdmin();
        $ann = Announcement::create([
            'text_bn' => 'মুছে ফেলার নোটিশ',
            'text_en' => 'Notice to Delete',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->delete(route('admin.announcements.destroy', $ann->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('announcements', [
            'id' => $ann->id,
        ]);
    }

    #[Test]
    public function test_home_page_renders_ticker_content_dynamically()
    {
        Cache::forget('lak44_public_catalog_bootstrap_v2');
        Announcement::query()->delete();
        Announcement::create([
            'text_bn' => 'বিশেষ ঘোষণা: আজকের জ্যাকপট লাইভ!',
            'text_en' => 'Special Announcement: Today Jackpot Live!',
            'is_active' => true,
        ]);

        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee('বিশেষ ঘোষণা: আজকের জ্যাকপট লাইভ!');
    }

    #[Test]
    public function test_guest_or_non_admin_cannot_access_announcements_manager()
    {
        $response = $this->get(route('admin.announcements.index'));
        $response->assertRedirect(route('admin.login'));

        $player = Player::create([
            'username' => 'player_test_ann',
            'name' => 'Player Tester',
            'phone' => '01711223344',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($player, 'player')->get(route('admin.announcements.index'));
        $response->assertRedirect(route('admin.login'));
    }
}

