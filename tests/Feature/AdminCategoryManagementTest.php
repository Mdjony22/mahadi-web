<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\GameCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminCategoryManagementTest extends TestCase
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
            ['username' => 'admin_cat_tester'],
            [
                'name' => 'Admin Category Tester',
                'phone' => '01700000066',
                'email' => 'admincat@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    #[Test]
    public function test_admin_can_view_categories_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.categories.index'));
        $response->assertStatus(200);
        $response->assertSee('Game Categories & Navigation');
    }

    #[Test]
    public function test_admin_can_store_update_toggle_and_restore_category()
    {
        $admin = $this->createAdmin();

        // 1. Store
        $resStore = $this->actingAs($admin, 'admin')->post(route('admin.categories.store'), [
            'key' => 'fishing-games',
            'name_en' => 'Fishing Games',
            'name_bn' => 'ফিশিং গেম',
            'sort_order' => 5,
        ]);
        $resStore->assertSessionHas('success');

        $cat = GameCategory::where('key', 'fishing-games')->first();
        $this->assertNotNull($cat);
        $this->assertEquals('Fishing Games', $cat->name_en);

        // 2. Update
        $resUpd = $this->actingAs($admin, 'admin')->post(route('admin.categories.update', $cat->id), [
            'name_en' => 'Fishing Arcade',
            'name_bn' => 'ফিশিং আর্কেড',
            'sort_order' => 6,
        ]);
        $resUpd->assertSessionHas('success');
        $this->assertEquals('Fishing Arcade', $cat->fresh()->name_en);
        $this->assertEquals(6, $cat->fresh()->sort_order);

        // 3. Toggle
        $resTog = $this->actingAs($admin, 'admin')->post(route('admin.categories.toggle-status', $cat->id));
        $resTog->assertSessionHas('success');
        $this::assertFalse((bool)$cat->fresh()->is_active);

        // 4. Destroy (Soft Delete)
        $resDel = $this->actingAs($admin, 'admin')->delete(route('admin.categories.destroy', $cat->id));
        $resDel->assertSessionHas('success');
        $this->assertTrue($cat->fresh()->trashed());

        // 5. Restore
        $resRes = $this->actingAs($admin, 'admin')->post(route('admin.categories.restore', $cat->id));
        $resRes->assertSessionHas('success');
        $this::assertFalse($cat->fresh()->trashed());
    }
}
