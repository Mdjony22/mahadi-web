<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Player;
use App\Models\User;
use App\Models\Game;
use App\Models\GameCategory;
use App\Models\Setting;
use App\Models\BetRecord;
use App\Models\ActivityLog;
use App\Services\GameLaunchService;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class GameLaunchModuleTest extends TestCase
{
    use RefreshDatabase;

    protected Player $user;
    protected GameCategory $category;
    protected Game $game;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->user = Player::create([
            'name' => 'Web Player',
            'username' => 'webplayer1001',
            'phone' => '01800001001',
            'password' => Hash::make('password123'),
            'balance' => 3500.00,
            'bonus_balance' => 200.00,
            'total_deposited' => 3500.00,
            'allow_play_without_deposit' => true,
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->category = GameCategory::firstOrCreate(
            ['key' => 'slots'],
            [
                'name_bn' => 'স্লট গেমস',
                'name_en' => 'Slot Games',
                'slug' => 'slots',
                'is_active' => true,
            ]
        );

        $this->game = Game::firstOrCreate(
            ['game_code' => 'PGS_126'],
            [
                'game_category_id' => $this->category->id,
                'name' => 'Mahjong Ways 2',
                'slug' => 'mahjong-ways-2',
                'thumbnail' => 'https://images.unsplash.com/photo-1518609878373-06d740f60d8b',
                'provider' => 'PG Soft',
                'is_active' => true,
            ]
        );

        // Default secure provider API settings
        Setting::set('game_provider_api_url', 'https://api.gameprovider.com/v1/game/launch');
        Setting::set('game_provider_api_secret', 'testsecret000000000000000000000b');
        Setting::set('game_provider_api_enabled', '1');
        Setting::set('game_provider_mock_mode', '1');
    }

    /**
     * 1. Admin Game Management with Game Code & Provider API Config
     */
    public function test_admin_can_manage_game_code_and_api_configuration()
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'superadmin1001'],
            [
                'name' => 'Super Admin',
                'phone' => '01711223399',
                'email' => 'superadmin1001@lak44.com',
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

        // Update API Config
        $res = $this->actingAs($admin, 'admin')->post(route('admin.games.api-config'), [
            'api_url' => 'https://live-provider.example.com/api/v1/launch',
            'api_secret' => 'testsecret000000000000000000000b',
            'api_token' => 'testtoken0000000000000000000000a',
            'currency' => 'BDT',
            'api_enabled' => '1',
            'mock_mode' => '0',
            'home_url' => 'https://lak44.com/lobby',
        ]);
        $res->assertSessionHasNoErrors();
        $this->assertEquals('https://live-provider.example.com/api/v1/launch', Setting::get('game_provider_api_url'));
        $this->assertEquals('testsecret000000000000000000000b', Setting::get('game_provider_api_secret'));
    }

    /**
     * 2. Direct-to-App In-Frame Launcher Response
     */
    public function test_game_launch_endpoint_returns_json_launch_url()
    {
        Setting::set('game_provider_api_enabled', '1');
        Setting::set('game_provider_mock_mode', '1');

        $response = $this->actingAs($this->user, 'player')->postJson(route('games.launch', $this->game->id));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Launch URL generated successfully.',
        ]);
        $response->assertJsonStructure([
            'success',
            'launchUrl',
            'game' => ['id', 'name', 'code'],
            'reference_id',
        ]);
    }

    /**
     * 3. Guest User Access Constraint
     */
    public function test_unauthenticated_user_cannot_launch_real_game()
    {
        $response = $this->postJson(route('games.launch', $this->game->id));

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
            'require_login' => true,
        ]);
    }

    /**
     * 4. Zero Sensitive Credential Leakage in HTML / JavaScript
     */
    public function test_frontend_does_not_expose_provider_secret_or_raw_keys()
    {
        $response = $this->actingAs($this->user, 'player')->get(route('home'));
        $response->assertStatus(200);

        // Assert secret is NEVER printed in client HTML
        $response->assertDontSee('testsecret000000000000000000000b');
        $response->assertDontSee('https://api.gameprovider.com/v1/game/launch');
    }

    /**
     * 5. Bet History / Launch Record Integration in Profile
     */
    public function test_game_launch_history_appears_in_player_profile_bet_records()
    {
        Setting::set('game_provider_api_enabled', '1');
        Setting::set('game_provider_mock_mode', '1');
        
        // Player launches game
        $launchRes = $this->actingAs($this->user, 'player')->postJson(route('games.launch', $this->game->id));
        $launchRes->assertStatus(200);

        // Verify launch logged in ActivityLog
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Game Launch Success',
            'user_id' => $this->user->id,
        ]);

        // Place a settled win bet record for this launched game
        BetRecord::create([
            'user_id' => $this->user->id,
            'player_id' => $this->user->id,
            'game_uid' => $this->game->game_code,
            'game_name' => "{$this->game->name} ({$this->game->game_code})",
            'bet_id' => 'BET-MOCK-' . uniqid(),
            'amount' => 100.00,
            'win_amount' => 250.00,
            'status' => 'win',
        ]);

        $betHistoryRes = $this->actingAs($this->user, 'player')->getJson(route('api.player.bet-history'));
        $betHistoryRes->assertStatus(200);
        $betHistoryRes->assertSee('Mahjong Ways 2 (PGS_126)');
    }
}

