<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use App\Models\GameProvider;
use App\Models\GameCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AdminProviderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;
    protected Player $player;
    protected GameCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::firstOrCreate(
            ['username' => 'admin_prov_test'],
            [
                'name' => 'Admin User',
                'phone' => '01711000999',
                'email' => 'adminprov@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );

        $this->player = Player::create([
            'name' => 'Player User',
            'username' => 'player_prov_test',
            'phone' => '01811000999',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $this->category = GameCategory::create([
            'name_bn' => 'স্লট গেমস',
            'name_en' => 'Slot Games',
            'slug' => 'slots',
            'key' => 'slots',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    /**
     * 1. Admin can view provider management page with stats.
     */
    public function test_admin_can_view_provider_management_page()
    {
        GameProvider::create([
            'brand_id' => '140',
            'name' => 'Mac88 Gaming',
            'logo' => 'https://example.com/logo.png',
            'game_category_id' => $this->category->id,
            'game_count' => 15,
            'currency_supported' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.providers.index'));

        $response->assertStatus(200);
        $response->assertSee('Mac88 Gaming');
        $response->assertSee('#140');
        $response->assertSee('Total Providers');
    }

    /**
     * 2. Admin can create a new provider.
     */
    public function test_admin_can_create_new_provider()
    {
        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.providers.store'), [
            'brand_id' => '200',
            'name' => 'Pragmatic Play Studio',
            'game_category_id' => $this->category->id,
            'logo' => 'https://example.com/pragmatic.png',
            'game_count' => 50,
            'currency_supported' => '1',
            'is_active' => '1',
            'sort_order' => 5,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('game_providers', [
            'brand_id' => '200',
            'name' => 'Pragmatic Play Studio',
            'is_active' => true,
            'currency_supported' => true,
        ]);
    }

    /**
     * 3. Admin can update an existing provider.
     */
    public function test_admin_can_update_provider()
    {
        $provider = GameProvider::create([
            'brand_id' => '300',
            'name' => 'Evolution Old',
            'game_category_id' => $this->category->id,
            'logo' => 'https://example.com/evo.png',
            'game_count' => 10,
            'currency_supported' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.providers.update', $provider->id), [
            'brand_id' => '300',
            'name' => 'Evolution Live HD',
            'game_category_id' => $this->category->id,
            'logo' => 'https://example.com/evo_new.png',
            'game_count' => 25,
            'currency_supported' => '1',
            'is_active' => '1',
            'sort_order' => 2,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('game_providers', [
            'id' => $provider->id,
            'name' => 'Evolution Live HD',
            'currency_supported' => true,
            'game_count' => 25,
        ]);
    }

    /**
     * 4. Admin can toggle provider active status.
     */
    public function test_admin_can_toggle_provider_status()
    {
        $provider = GameProvider::create([
            'brand_id' => '400',
            'name' => 'Spribe Gaming',
            'game_category_id' => $this->category->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'admin')->post(route('admin.providers.toggle-status', $provider->id));
        $this->assertFalse((bool)$provider->fresh()->is_active);

        $this->actingAs($this->admin, 'admin')->post(route('admin.providers.toggle-status', $provider->id));
        $this->assertTrue((bool)$provider->fresh()->is_active);
    }

    /**
     * 5. Admin can toggle provider currency support.
     */
    public function test_admin_can_toggle_currency_support()
    {
        $provider = GameProvider::create([
            'brand_id' => '500',
            'name' => 'NetEnt Studio',
            'game_category_id' => $this->category->id,
            'currency_supported' => false,
        ]);

        $this->actingAs($this->admin, 'admin')->post(route('admin.providers.toggle-currency', $provider->id));
        $this->assertTrue((bool)$provider->fresh()->currency_supported);
    }

    /**
     * 6. Admin can delete a provider.
     */
    public function test_admin_can_delete_provider()
    {
        $provider = GameProvider::create([
            'brand_id' => '600',
            'name' => 'Temp Studio',
            'game_category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->delete(route('admin.providers.destroy', $provider->id));
        $response->assertRedirect();

        $this->assertDatabaseMissing('game_providers', [
            'id' => $provider->id,
        ]);
    }

    /**
     * 7. Non-admin cannot access provider management.
     */
    public function test_non_admin_cannot_access_provider_management()
    {
        // Guest
        $guestRes = $this->get(route('admin.providers.index'));
        $guestRes->assertRedirect(route('admin.login'));

        // Regular Player
        $playerRes = $this->actingAs($this->player)->get(route('admin.providers.index'));
        $playerRes->assertRedirect(route('admin.login'));
    }

    /**
     * 8. Admin games and providers sync routes are defined and accessible.
     */
    public function test_admin_games_and_providers_sync_routes_accessible()
    {
        $resGames = $this->actingAs($this->admin, 'admin')->get(route('admin.games.sync-api'));
        $resGames->assertRedirect();

        $resProviders = $this->actingAs($this->admin, 'admin')->get(route('admin.providers.sync-api'));
        $resProviders->assertRedirect();
    }
}
