<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Game;
use App\Models\GameProvider;
use App\Models\Setting;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SoftApiUnblockAllGamesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        Setting::set('game_provider_api_url', 'https://world-casino-api.com/api/v1');
        Setting::set('game_provider_api_token', 'testtoken0000000000000000000000a');
        Setting::set('game_provider_api_secret', 'testsecret000000000000000000000b');
        Setting::set('game_provider_currency', 'BDT');
        Setting::set('game_provider_api_enabled', '1');
    }

    public function test_sync_providers_keeps_all_providers_even_if_currency_supported_is_false(): void
    {
        Http::fake([
            'world-casino-api.com/api/v1/providers*' => Http::response([
                'code' => 0,
                'data' => [
                    'count' => 2,
                    'providers' => [
                        ['brand_id' => '10', 'name' => 'PG Soft', 'logo' => 'https://cdn.example/pg.png', 'game_count' => 120, 'currency_supported' => true],
                        ['brand_id' => '20', 'name' => 'NetEnt', 'logo' => 'https://cdn.example/netent.png', 'game_count' => 85, 'currency_supported' => false],
                    ],
                ],
            ], 200),
        ]);

        $res = SoftApiService::syncProviders();

        $this->assertTrue($res['success']);
        $this->assertEquals(2, $res['synced']);
        $this->assertTrue(GameProvider::where('brand_id', '10')->value('is_active') == true);
        $this->assertTrue(GameProvider::where('brand_id', '20')->value('is_active') == true);

        // /api/player/init returns ALL active providers regardless of currency_supported flag
        $init = $this->getJson('/api/player/init');
        $init->assertOk();
        $brandIds = collect($init->json('providers'))->pluck('brand_id')->all();
        $this->assertContains('10', $brandIds);
        $this->assertContains('20', $brandIds);
    }

    public function test_fetch_games_loops_all_pages_without_currency_or_image_blocks(): void
    {
        Http::fake(function (HttpRequest $request) {
            // Confirm currency_supported=1 is NOT sent unless explicitly asked
            $this->assertStringNotContainsString('currency_supported=1', $request->url());

            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $offset = (int) ($query['offset'] ?? 0);

            if ($offset === 0) {
                return Http::response([
                    'code' => 0,
                    'data' => [
                        'total' => 4,
                        'count' => 2,
                        'games' => [
                            ['game_id' => 101, 'game_uid' => '101', 'name' => 'Slot One', 'brand_id' => 10, 'provider' => 'PG Soft', 'category' => 'Slot', 'logo' => 'https://cdn.example/101.png'],
                            ['game_id' => 102, 'game_uid' => '102', 'name' => 'No Logo Game', 'brand_id' => 10, 'provider' => 'PG Soft', 'category' => 'Slot', 'logo' => ''],
                        ],
                    ],
                ], 200);
            }

            return Http::response([
                'code' => 0,
                'data' => [
                    'total' => 4,
                    'count' => 2,
                    'games' => [
                        ['game_id' => 103, 'game_uid' => '103', 'name' => 'Placeholder Pic Game', 'brand_id' => 20, 'provider' => 'NetEnt', 'category' => 'Slot', 'logo' => 'https://cdn.example/placeholder.jpg'],
                        ['game_id' => 104, 'game_uid' => '104', 'name' => 'Null Logo Game', 'brand_id' => 20, 'provider' => 'NetEnt', 'category' => 'Casino', 'logo' => 'null'],
                    ],
                ],
            ], 200);
        });

        // 1. Direct fetchGames(null, 0) pulls ALL 4 games across both API pages
        $res = SoftApiService::fetchGames(null, 0);
        $this->assertTrue($res['success']);
        $this->assertCount(4, $res['games']);
        $this->assertEquals('/images/game-placeholder.jpg', $res['games'][1]['logo']);
        $this->assertEquals('https://cdn.example/placeholder.jpg', $res['games'][2]['logo']);
        $this->assertEquals('/images/game-placeholder.jpg', $res['games'][3]['logo']);

        // 2. /api/games/fetch?limit=0 returns ALL 4 games cleanly
        $apiFetch = $this->getJson('/api/games/fetch?limit=0');
        $apiFetch->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 4)
            ->assertJsonPath('total', 4)
            ->assertJsonPath('has_more', false);

        // 3. syncCatalog(0) persists ALL 4 games into DB
        $syncRes = SoftApiService::syncCatalog(0);
        $this->assertTrue($syncRes['success']);
        $this->assertEquals(4, $syncRes['synced_count']);
        $this->assertEquals(4, Game::where('is_active', true)->count());

        // 4. Admin search-api returns all 4 games without truncation
        $admin = Admin::create([
            'name' => 'Admin',
            'username' => 'api_admin_test',
            'email' => 'api_admin_test@bkash77.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'superadmin',
            'user_type' => 'admin',
            'status' => 'active',
            'is_active' => true,
        ]);

        $adminSearch = $this->actingAs($admin, 'admin')->postJson(route('admin.games.search-api'), []);
        $adminSearch->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 4);
    }

    public function test_game_launch_always_sends_valid_public_https_return_and_callback_urls(): void
    {
        $cat = \App\Models\GameCategory::create([
            'key' => 'slots',
            'name_bn' => 'স্লট',
            'name_en' => 'Slots',
            'slug' => 'slots',
            'is_active' => true,
        ]);

        $player = \App\Models\Player::create([
            'name' => 'Launch Player',
            'username' => 'launch_player_01',
            'phone' => '01755551111',
            'password' => Hash::make('Secret123!'),
            'balance' => 500,
            'total_deposited' => 500,
            'status' => 'active',
            'is_active' => true,
        ]);

        $game = Game::create([
            'game_category_id' => $cat->id,
            'name' => 'Aviator',
            'slug' => 'aviator-737',
            'game_code' => '737',
            'game_uid' => '737',
            'thumbnail' => 'https://spribeigaming.com/lobby-thumbs/aviator.webp',
            'is_active' => true,
        ]);

        // Legacy/misconfigured http://, bare domain, and localhost home URLs must normalize to public https://
        foreach (['http://bkash77.com/', 'bkash77.com/lobby', 'http://127.0.0.1:8000', ''] as $homeUrlInput) {
            Setting::set('game_provider_home_url', $homeUrlInput);
            config(['app.url' => 'http://bkash77.com']);

            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake([
                'https://world-casino-api.com/api/v1' => function (HttpRequest $request) {
                    $payload = SoftApiService::decrypt($request['payload'], 'testsecret000000000000000000000b');
                    $this->assertStringStartsWith('https://', $payload['return']);
                    $this->assertStringStartsWith('https://', $payload['callback']);
                    $this->assertNotFalse(filter_var($payload['return'], FILTER_VALIDATE_URL));
                    $this->assertNotFalse(filter_var($payload['callback'], FILTER_VALIDATE_URL));

                    return Http::response([
                        'code' => 0,
                        'msg' => 'Success',
                        'data' => ['url' => 'https://provider.example/session?uid=' . $payload['game_uid']],
                    ], 200);
                },
            ]);

            $res = $this->actingAs($player, 'player')->postJson("/games/{$game->id}/launch");
            $res->assertOk()->assertJsonPath('success', true);
        }
    }
}
