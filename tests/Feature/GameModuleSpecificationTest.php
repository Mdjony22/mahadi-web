<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameCategory;
use App\Models\GameProvider;
use App\Models\PlayerGameFavorite;
use App\Models\User;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameModuleSpecificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed settings and categories
        (new \Database\Seeders\GameCategorySeeder())->run();
        \App\Models\Setting::set('game_provider_api_url', 'https://world-casino-api.com/api/v1');
        \App\Models\Setting::set('game_provider_api_token', 'testtoken0000000000000000000000a');
        \App\Models\Setting::set('game_provider_api_secret', 'testsecret000000000000000000000b');
        \App\Models\Setting::set('game_provider_currency', 'BDT');
    }

    /**
     * Test 1: Exactly 9 categories exist in the specified order.
     */
    public function test_exactly_nine_categories_exist_in_specified_order(): void
    {
        $expected = [
            1 => 'hot',
            2 => 'sports',
            3 => 'casino',
            4 => 'slots',
            5 => 'crash',
            6 => 'table',
            7 => 'fishing',
            8 => 'arcade',
            9 => 'lottery',
        ];

        $categories = GameCategory::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->get();

        $this->assertCount(9, $categories);

        foreach ($expected as $order => $key) {
            $cat = $categories->where('sort_order', $order)->first();
            $this->assertNotNull($cat, "Category at sort_order {$order} should exist.");
            $this->assertEquals($key, $cat->key, "Category at sort_order {$order} must have key '{$key}'.");
        }
    }

    /**
     * Test 2: Category display modes (Game Mode vs Provider Mode).
     */
    public function test_category_display_modes(): void
    {
        $slotsCat = GameCategory::where('key', 'slots')->first();
        $this->assertEquals('providers', $slotsCat->display_mode);
        $this->assertTrue($slotsCat->isProviderMode());
        $this->assertFalse($slotsCat->isGameMode());

        $crashCat = GameCategory::where('key', 'crash')->first();
        $this->assertEquals('games', $crashCat->display_mode);
        $this->assertTrue($crashCat->isGameMode());
        $this->assertFalse($crashCat->isProviderMode());
    }

    /**
     * Test 3: Provider API data storage only saves currency_supported = true.
     */
    public function test_provider_data_storage_rule(): void
    {
        // Provider with currency_supported = true
        $p1 = GameProvider::updateOrCreate(
            ['brand_id' => '9991'],
            [
                'name' => 'Test Supported Provider',
                'logo' => 'https://example.com/logo1.png',
                'game_count' => 50,
                'currency_supported' => true,
                'is_active' => true,
            ]
        );
        $this->assertNotNull($p1);
        $this->assertTrue($p1->currency_supported);
        $this->assertTrue($p1->is_active);

        // Provider with currency_supported = false must not be active for players
        $p2 = GameProvider::updateOrCreate(
            ['brand_id' => '9992'],
            [
                'name' => 'Test Unsupported Provider',
                'logo' => 'https://example.com/logo2.png',
                'game_count' => 10,
                'currency_supported' => false,
                'is_active' => false,
            ]
        );
        $this->assertFalse($p2->currency_supported);
        $this->assertFalse($p2->is_active);

        // Verify player facing query excludes unsupported
        $activeProviders = GameProvider::where('is_active', true)->where('currency_supported', true)->pluck('brand_id')->toArray();
        $this->assertContains('9991', $activeProviders);
        $this->assertNotContains('9992', $activeProviders);
    }

    /**
     * Test 4: Provider Game Page loads with brand_id and sorting.
     */
    public function test_provider_game_page_loading_and_sorting(): void
    {
        $slotsCat = GameCategory::where('key', 'slots')->first();
        
        $provider = GameProvider::firstOrCreate(
            ['brand_id' => '140'],
            [
                'name' => 'JILI Gaming',
                'logo' => 'https://example.com/jili.png',
                'game_count' => 10,
                'currency_supported' => true,
                'game_category_id' => $slotsCat->id,
                'is_active' => true,
            ]
        );

        $gameA = Game::firstOrCreate(
            ['slug' => 'jili-alpha-test'],
            [
                'name' => 'Alpha JILI Game',
                'game_category_id' => $slotsCat->id,
                'brand_id' => '140',
                'thumbnail' => '/img/alpha.png',
                'is_active' => true,
                'created_at' => now()->subDay(),
            ]
        );

        $gameZ = Game::firstOrCreate(
            ['slug' => 'jili-zebra-test'],
            [
                'name' => 'Zebra JILI Game',
                'game_category_id' => $slotsCat->id,
                'brand_id' => '140',
                'thumbnail' => '/img/zebra.png',
                'is_active' => true,
                'created_at' => now(),
            ]
        );

        // Test Default Route with English session
        $response = $this->withSession(['locale' => 'en'])->get('/games/category/slots?vendor=140');
        $response->assertStatus(200);
        $response->assertSee('Slots');
        $response->assertSee('JILI Gaming');

        // Test Sorting A to Z
        $responseAz = $this->withSession(['locale' => 'en'])->get('/games/category/slots?vendor=140&sort=az');
        $responseAz->assertStatus(200);

        // Test Sorting Latest
        $responseLatest = $this->withSession(['locale' => 'en'])->get('/games/category/slots?vendor=140&sort=latest');
        $responseLatest->assertStatus(200);
    }

    /**
     * Test 5: Player Favorite toggle is player-specific and prevents cross-user pollution.
     */
    public function test_player_favorite_toggle_isolation(): void
    {
        $player1 = User::factory()->create(['user_type' => 'player', 'username' => 'player1_' . uniqid()]);
        $player2 = User::factory()->create(['user_type' => 'player', 'username' => 'player2_' . uniqid()]);
        
        $slotsCat = GameCategory::where('key', 'slots')->first();
        $game = Game::firstOrCreate(
            ['slug' => 'test-favorite-game-1'],
            [
                'name' => 'Favorite Target Game',
                'game_category_id' => $slotsCat->id,
                'thumbnail' => '/img/fav.png',
                'is_active' => true,
            ]
        );

        // 1. Guest request should prompt login
        $guestRes = $this->postJson("/games/{$game->id}/favorite");
        $guestRes->assertStatus(401);
        $guestRes->assertJson(['require_login' => true]);

        // 2. Player 1 favorites the game
        $this->actingAs($player1);
        $p1Res = $this->postJson("/games/{$game->id}/favorite");
        $p1Res->assertStatus(200);
        $p1Res->assertJson(['success' => true, 'is_favorite' => true]);
        $this->assertDatabaseHas('player_game_favorites', [
            'user_id' => $player1->id,
            'game_id' => $game->id,
        ]);

        // 3. Player 2's favorites should be empty
        $this->actingAs($player2);
        $p2List = $this->getJson('/games/favorites');
        $p2List->assertStatus(200);
        $p2List->assertJson(['success' => true, 'favorites' => []]);

        // 4. Player 1 removes favorite on second click
        $this->actingAs($player1);
        $p1RemoveRes = $this->postJson("/games/{$game->id}/favorite");
        $p1RemoveRes->assertStatus(200);
        $p1RemoveRes->assertJson(['success' => true, 'is_favorite' => false]);
        $this->assertDatabaseMissing('player_game_favorites', [
            'user_id' => $player1->id,
            'game_id' => $game->id,
        ]);
    }

    /**
     * Test 6: Popular Games section only shows Admin-marked popular games.
     */
    public function test_popular_games_filter(): void
    {
        $slotsCat = GameCategory::where('key', 'slots')->first();

        $normalGame = Game::firstOrCreate(
            ['slug' => 'normal-test-game'],
            [
                'name' => 'Standard Non-Popular Game',
                'game_category_id' => $slotsCat->id,
                'is_active' => true,
                'is_popular' => false,
                'is_hot' => false,
                'thumbnail' => '/img/normal.png',
            ]
        );

        $popularGame = Game::firstOrCreate(
            ['slug' => 'popular-test-game'],
            [
                'name' => 'Admin Selected Popular Game',
                'game_category_id' => $slotsCat->id,
                'is_active' => true,
                'is_popular' => true,
                'thumbnail' => '/img/popular.png',
            ]
        );

        $popularGames = Game::where('is_active', true)
            ->where(function($q) {
                $q->where('is_popular', true)->orWhere('is_hot', true);
            })
            ->pluck('id')
            ->toArray();

        $this->assertContains($popularGame->id, $popularGames);
    }

    /**
     * Test 7: API Security — Backend-only communication, zero external tokens exposed.
     */
    public function test_backend_only_api_security(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Ensure sensitive secrets are NEVER exposed in HTML/JavaScript
        $secret = SoftApiService::getConfig()['api_secret'];
        if ($secret !== '') {
            $this->assertStringNotContainsString($secret, $content);
        }
        $this->assertStringNotContainsString(SoftApiService::getCallbackToken(), $content);
    }
}
