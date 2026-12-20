<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Game;
use App\Models\GameCategory;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminGameManagementTest extends TestCase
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
            ['username' => 'admin_game_tester'],
            [
                'name' => 'Admin Game Tester',
                'phone' => '01700000077',
                'email' => 'admingame@lak44.com',
                'password' => Hash::make('password123'),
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
    public function test_admin_can_view_games_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.games.index'));
        $response->assertStatus(200);
        $response->assertSee('Games & Provider API Management');
    }

    #[Test]
    public function test_admin_can_filter_and_sort_hot_games()
    {
        $admin = $this->createAdmin();
        $category = GameCategory::first() ?? GameCategory::create([
            'key' => 'slots',
            'name_en' => 'Slots',
            'name_bn' => 'স্লট',
            'slug' => 'slots',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $game1 = Game::create([
            'game_category_id' => $category->id,
            'name' => 'Hot Slot One',
            'slug' => 'hot-slot-one-01',
            'thumbnail' => '/images/game1.png',
            'game_code' => 'HOT_01',
            'game_uid' => 'HOT_01',
            'is_hot' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $game2 = Game::create([
            'game_category_id' => $category->id,
            'name' => 'Hot Slot Two',
            'slug' => 'hot-slot-two-02',
            'thumbnail' => '/images/game2.png',
            'game_code' => 'HOT_02',
            'game_uid' => 'HOT_02',
            'is_hot' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $gameNormal = Game::create([
            'game_category_id' => $category->id,
            'name' => 'Normal Regular Slot',
            'slug' => 'normal-regular-slot',
            'thumbnail' => '/images/game3.png',
            'game_code' => 'NORM_01',
            'game_uid' => 'NORM_01',
            'is_hot' => false,
            'is_active' => true,
            'sort_order' => 99,
        ]);

        // Filter by category_id=hot
        $response = $this->actingAs($admin, 'admin')->get(route('admin.games.index', ['category_id' => 'hot']));
        $response->assertStatus(200);
        $response->assertSee('Hot Slot One');
        $response->assertSee('Hot Slot Two');
        $response->assertDontSee('Normal Regular Slot');

        // Test updating single sort order
        $resOrder = $this->actingAs($admin, 'admin')->post(route('admin.games.update-sort-order', $game1->id), [
            'sort_order' => 10,
        ], ['Accept' => 'application/json']);
        $resOrder->assertStatus(200);
        $resOrder->assertJson(['success' => true, 'sort_order' => 10]);
        $this->assertEquals(10, $game1->fresh()->sort_order);

        // Test bulk updating sort orders
        $resBulk = $this->actingAs($admin, 'admin')->post(route('admin.games.bulk-sort-order'), [
            'orders' => [
                $game1->id => 5,
                $game2->id => 1,
            ]
        ], ['Accept' => 'application/json']);
        $resBulk->assertStatus(200);
        $resBulk->assertJson(['success' => true]);
        $this->assertEquals(5, $game1->fresh()->sort_order);
        $this->assertEquals(1, $game2->fresh()->sort_order);

        // Test toggle hot status
        $resHot = $this->actingAs($admin, 'admin')->post(route('admin.games.toggle-hot', $gameNormal->id), [], ['Accept' => 'application/json']);
        $resHot->assertStatus(200);
        $resHot->assertJson(['success' => true, 'is_hot' => true]);
        $this->assertTrue((bool)$gameNormal->fresh()->is_hot);
    }

    #[Test]
    public function test_admin_can_store_update_toggle_destroy_and_restore_game()
    {
        $admin = $this->createAdmin();
        $category = GameCategory::first() ?? GameCategory::create([
            'key' => 'slots',
            'name_en' => 'Slots',
            'name_bn' => 'স্লট',
            'slug' => 'slots',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // 1. Store
        $resStore = $this->actingAs($admin, 'admin')->post(route('admin.games.store'), [
            'game_category_id' => $category->id,
            'name' => 'Super Fire Joker',
            'game_code' => 'PGS_FIRE_JOKER_88',
            'provider' => 'Pragmatic Play',
            'rtp' => 97.2,
            'volatility' => 'High',
            'sort_order' => 3,
            'is_active' => 1,
            'is_hot' => 1,
        ]);
        $resStore->assertSessionHas('success');

        $game = Game::where('game_code', 'PGS_FIRE_JOKER_88')->first();
        $this->assertNotNull($game);
        $this->assertEquals('Super Fire Joker', $game->name);
        $this->assertTrue((bool)$game->is_hot);
        $this->assertEquals(3, $game->sort_order);

        // 2. Update
        $resUpd = $this->actingAs($admin, 'admin')->post(route('admin.games.update', $game->id), [
            'game_category_id' => $category->id,
            'name' => 'Super Fire Joker Deluxe',
            'game_code' => 'PGS_FIRE_JOKER_99',
            'provider' => 'PG Soft',
            'rtp' => 98.0,
            'volatility' => 'Medium',
            'sort_order' => 4,
            'is_active' => 1,
        ]);
        $resUpd->assertSessionHas('success');
        $this->assertEquals('Super Fire Joker Deluxe', $game->fresh()->name);
        $this->assertEquals('PGS_FIRE_JOKER_99', $game->fresh()->game_code);
        $this->assertEquals(4, $game->fresh()->sort_order);

        // 3. Toggle Status
        $resTog = $this->actingAs($admin, 'admin')->post(route('admin.games.toggle-status', $game->id));
        $resTog->assertSessionHas('success');
        $this->assertFalse((bool)$game->fresh()->is_active);

        // 4. Destroy (Soft Delete)
        $resDel = $this->actingAs($admin, 'admin')->delete(route('admin.games.destroy', $game->id));
        $resDel->assertSessionHas('success');
        $this->assertTrue($game->fresh()->trashed());

        // 5. Restore
        $resRes = $this->actingAs($admin, 'admin')->post(route('admin.games.restore', $game->id));
        $resRes->assertSessionHas('success');
        $this->assertFalse($game->fresh()->trashed());
    }

    #[Test]
    public function test_admin_can_update_provider_api_configuration()
    {
        $admin = $this->createAdmin();

        $res = $this->actingAs($admin, 'admin')->post(route('admin.games.api-config'), [
            'api_url' => 'https://api.liveprovider.com/v2/launch',
            'api_secret' => 'SECRET_KEY_LIVE_998877',
            'api_enabled' => 1,
            'home_url' => 'https://lak44.com/lobby',
        ]);

        $res->assertSessionHas('success');
        $this->assertEquals('https://api.liveprovider.com/v2/launch', Setting::get('game_provider_api_url'));
        $this->assertEquals('SECRET_KEY_LIVE_998877', Setting::get('game_provider_api_secret'));
        $this->assertEquals('1', Setting::get('game_provider_api_enabled'));
        $this->assertEquals('0', Setting::get('game_provider_mock_mode'));
    }
}
