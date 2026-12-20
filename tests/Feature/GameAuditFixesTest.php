<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Game;
use App\Models\GameCategory;
use App\Models\Player;
use App\Models\Setting;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GameAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private GameCategory $slotsCat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->slotsCat = GameCategory::create([
            'key' => 'slots',
            'name_bn' => 'স্লট',
            'name_en' => 'Slots',
            'slug' => 'slots',
            'is_active' => true,
        ]);

        Setting::set('game_provider_api_url', 'https://world-casino-api.com/api/v1');
        Setting::set('game_provider_api_token', 'testtoken0000000000000000000000a');
        Setting::set('game_provider_api_secret', 'testsecret000000000000000000000b');
        Setting::set('game_provider_currency', 'BDT');
        Setting::set('game_provider_api_enabled', '1');
        Setting::set('game_provider_mock_mode', '0');
    }

    public function test_api_game_with_from_api_does_not_collide_with_local_game_primary_key(): void
    {
        // Local game sits at primary key ID 1 with UID 'LOCAL_ONE'
        $localGame = Game::create([
            'game_category_id' => $this->slotsCat->id,
            'name' => 'Local First Game',
            'slug' => 'local-first-game',
            'game_code' => 'LOCAL_ONE',
            'game_uid' => 'LOCAL_ONE',
            'thumbnail' => 'https://example.com/local.png',
            'is_active' => true,
        ]);

        $player = Player::create([
            'name' => 'Deposited Player',
            'username' => 'depplayer1',
            'phone' => '01977770001',
            'password' => Hash::make('secret123'),
            'balance' => 750.00,
            'total_deposited' => 750.00,
            'allow_play_without_deposit' => false,
            'status' => 'active',
            'is_active' => true,
        ]);

        Http::fake([
            'https://world-casino-api.com/api/v1' => function ($request) {
                $payload = SoftApiService::decrypt($request['payload'], 'testsecret000000000000000000000b');
                $this->assertSame((string) $this->getExpectedUid(), $payload['game_uid']);
                $this->assertEquals(750.00, (float) $payload['balance']);

                return Http::response([
                    'code' => 0,
                    'msg' => 'Success',
                    'data' => ['url' => 'https://provider.example/play?uid=' . $payload['game_uid']],
                ], 200);
            },
        ]);

        // Player clicks an API-catalog game whose numeric game_uid equals local DB id (1),
        // passing from_api=1 + game_name + game_uid
        $res = $this->actingAs($player, 'player')->postJson("/games/{$localGame->id}/launch", [
            'from_api' => true,
            'game_uid' => (string) $localGame->id,
            'game_name' => 'Provider API Slot #1',
            'brand_id' => '55',
            'thumbnail' => 'https://example.com/api1.png',
        ]);

        $res->assertStatus(200);
        $res->assertJson([
            'success' => true,
            'launchUrl' => 'https://provider.example/play?uid=' . $localGame->id,
            'player_balance' => 750.00,
        ]);
        $this->assertSame('Provider API Slot #1', $res->json('game.name'));
        $this->assertNotSame($localGame->id, $res->json('game.id'));
    }

    private function getExpectedUid(): int
    {
        return 1;
    }

    public function test_deposited_player_without_deposit_request_row_can_launch_with_player_balance(): void
    {
        $game = Game::create([
            'game_category_id' => $this->slotsCat->id,
            'name' => 'Aviator',
            'slug' => 'aviator',
            'game_code' => '737',
            'game_uid' => '737',
            'thumbnail' => '',
            'is_active' => true,
        ]);

        $player = Player::create([
            'name' => 'Auto Deposited Player',
            'username' => 'autodepplayer',
            'phone' => '01977770002',
            'password' => Hash::make('secret123'),
            'balance' => 1200.50,
            'total_deposited' => 1200.50,
            'allow_play_without_deposit' => false,
            'status' => 'active',
            'is_active' => true,
        ]);

        Http::fake([
            'https://world-casino-api.com/api/v1' => function ($request) {
                $payload = SoftApiService::decrypt($request['payload'], 'testsecret000000000000000000000b');
                $this->assertEquals(1200.50, (float) $payload['balance']);
                return Http::response([
                    'code' => 0,
                    'msg' => 'Success',
                    'data' => ['url' => 'https://provider.example/aviator'],
                ], 200);
            },
        ]);

        $res = $this->actingAs($player, 'player')->postJson("/games/{$game->id}/launch");
        $res->assertStatus(200);
        $res->assertJson([
            'success' => true,
            'launchUrl' => 'https://provider.example/aviator',
            'player_balance' => 1200.50,
        ]);
        // Null thumbnail must not return site root via asset(null)
        $this->assertNull($res->json('game.thumbnail'));
    }

    public function test_demo_launch_surfaces_provider_json_error_on_non_200_and_supports_mock_mode(): void
    {
        $game = Game::create([
            'game_category_id' => $this->slotsCat->id,
            'name' => 'Demo Test Game',
            'slug' => 'demo-test-game',
            'game_code' => '454',
            'game_uid' => '454',
            'thumbnail' => 'https://example.com/demo454.png',
            'is_active' => true,
        ]);

        Http::fake([
            'world-casino-api.com/api/v1/demo*' => Http::response([
                'code' => 1008,
                'msg' => 'Demo not supported for this game provider',
                'data' => null,
            ], 404),
        ]);

        $res = $this->postJson("/games/{$game->id}/demo");
        $res->assertStatus(400);
        $res->assertJson([
            'success' => false,
            'code' => 'DEMO_NOT_SUPPORTED',
        ]);
        $this->assertStringContainsString('Demo not supported', $res->json('message'));

        // Mock mode returns mock demo URL cleanly
        Setting::set('game_provider_mock_mode', '1');
        $mockRes = $this->postJson("/games/{$game->id}/demo");
        $mockRes->assertStatus(200);
        $mockRes->assertJson(['success' => true, 'is_demo' => true]);
    }

    public function test_fetch_api_games_supports_category_vendor_aliases_and_local_fallback(): void
    {
        Cache::flush();

        Game::create([
            'game_category_id' => $this->slotsCat->id,
            'name' => 'Alpha Slot',
            'slug' => 'alpha-slot',
            'game_code' => '101',
            'game_uid' => '101',
            'brand_id' => '9',
            'thumbnail' => 'https://example.com/alpha.png',
            'is_active' => true,
        ]);

        Http::fake([
            'world-casino-api.com/api/v1/games*' => Http::response(['code' => 429, 'msg' => 'Too Many Requests'], 429),
        ]);

        // Passes legacy category/vendor params when SoftAPI returns 429 -> falls back to local active DB games
        $res = $this->getJson('/api/games/fetch?category=slots&vendor=9&sort=az');
        $res->assertStatus(200);
        $res->assertJson([
            'success' => true,
            'fallback' => true,
            'count' => 1,
        ]);
        $this->assertSame('Alpha Slot', $res->json('games.0.name'));
    }

    public function test_favorite_toggle_works_with_numeric_game_uid(): void
    {
        $game = Game::create([
            'game_category_id' => $this->slotsCat->id,
            'name' => 'Numeric UID Slot',
            'slug' => 'numeric-uid-slot',
            'game_code' => '888999',
            'game_uid' => '888999',
            'thumbnail' => 'https://example.com/888999.png',
            'is_active' => true,
        ]);

        $player = Player::create([
            'name' => 'Fav Player',
            'username' => 'favplayer',
            'phone' => '01977770003',
            'password' => Hash::make('secret123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $res = $this->actingAs($player, 'player')->postJson('/games/888999/favorite');
        $res->assertStatus(200);
        $res->assertJson([
            'success' => true,
            'is_favorite' => true,
            'game_id' => $game->id,
        ]);
    }

    public function test_admin_games_page_does_not_leak_raw_api_secret_and_preserves_blank_update(): void
    {
        $admin = Admin::create([
            'username' => 'superadmin_audit',
            'name' => 'Audit Admin',
            'email' => 'audit_admin@lak44.com',
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        Http::fake([
            'world-casino-api.com/api/v1/ggr-balance*' => Http::response([
                'code' => 0,
                'msg' => 'Success',
                'data' => ['wallet' => 100.00],
            ], 200),
        ]);

        $page = $this->actingAs($admin, 'admin')->get(route('admin.games.index'));
        $page->assertStatus(200);
        $page->assertDontSee('testsecret000000000000000000000b');
        $page->assertDontSee('testtoken0000000000000000000000a');

        // Submitting update without re-entering secret preserves existing stored secret & token
        $update = $this->actingAs($admin, 'admin')->post(route('admin.games.api-config'), [
            'api_url' => 'https://world-casino-api.com/api/v1',
            'api_token' => '',
            'api_secret' => '',
            'currency' => 'BDT',
            'api_enabled' => '1',
        ]);
        $update->assertSessionHas('success');
        $this->assertSame('testsecret000000000000000000000b', Setting::get('game_provider_api_secret'));
        $this->assertSame('testtoken0000000000000000000000a', Setting::get('game_provider_api_token'));
    }
}
