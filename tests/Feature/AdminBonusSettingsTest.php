<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Player;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AdminBonusSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = Admin::firstOrCreate(
            ['username' => 'admin_bonus_test'],
            [
                'name' => 'Admin User',
                'phone' => '01733000999',
                'email' => 'adminbonus@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );

        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->admin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }
    }

    /**
     * 1. Admin can view settings page with Register & Daily Bonus options.
     */
    public function test_admin_can_view_bonus_settings_in_admin_panel()
    {
        Setting::set('register_bonus_amount', '75.00');
        Setting::set('daily_bonus_amount', '30.00');

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.settings'));

        $response->assertStatus(200);
        $response->assertSee('Welcome Registration Bonus');
        $response->assertSee('Daily Login & Attendance Bonus', false);
        $response->assertSee('75.00');
        $response->assertSee('30.00');
    }

    /**
     * 2. Admin can update Registration and Daily Bonus settings.
     */
    public function test_admin_can_update_bonus_settings()
    {
        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.settings.update'), [
            'site_name' => 'Lak44 Official',
            'currency_code' => 'BDT',
            'register_bonus_enabled' => '1',
            'register_bonus_amount' => '100.00',
            'register_bonus_turnover_multiplier' => '1.50',
            'daily_bonus_enabled' => '1',
            'daily_bonus_amount' => '35.00',
            'daily_bonus_points' => '75',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertEquals('1', Setting::get('register_bonus_enabled'));
        $this->assertEquals('100.00', Setting::get('register_bonus_amount'));
        $this->assertEquals('1.50', Setting::get('register_bonus_turnover_multiplier'));
        $this->assertEquals('1', Setting::get('daily_bonus_enabled'));
        $this->assertEquals('35.00', Setting::get('daily_bonus_amount'));
        $this->assertEquals('75', Setting::get('daily_bonus_points'));
    }

    /**
     * 3. Registration bonus is automatically awarded to new player when enabled.
     */
    public function test_new_player_registration_receives_configured_bonus()
    {
        Setting::set('register_bonus_enabled', '1');
        Setting::set('register_bonus_amount', '80.00');

        $regResponse = $this->post(route('profile.register'), [
            'name' => 'John Doe Player',
            'username' => 'johndoe88',
            'phone' => '01799887766',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $regResponse->assertSessionHasNoErrors();

        $player = Player::where('username', 'johndoe88')->first();
        $this->assertNotNull($player);
        $this->assertEquals(80.00, (float) $player->wallet->bonus_balance);

        $this->assertDatabaseHas('transactions', [
            'type' => 'bonus',
            'amount' => 80.00,
        ]);
    }

    /**
     * 4. Daily bonus claim uses configured amount and points.
     */
    public function test_player_claim_daily_bonus_uses_configured_settings()
    {
        Setting::set('daily_bonus_enabled', '1');
        Setting::set('daily_bonus_amount', '45.00');
        Setting::set('daily_bonus_points', '60');

        $player = Player::create([
            'name' => 'Active Player',
            'username' => 'activeplayer99',
            'phone' => '01899887766',
            'password' => Hash::make('password123'),
            'balance' => 500.00,
            'bonus_balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $claimRes = $this->actingAs($player, 'player')->post(route('profile.reward.claim'));
        $claimRes->assertSessionHasNoErrors();

        $this->assertEquals(45.00, (float) $player->wallet->fresh()->bonus_balance);

        $this->assertDatabaseHas('user_rewards', [
            'player_id' => $player->id,
            'reward_type' => 'daily_checkin',
            'amount' => 45.00,
            'points' => 60,
        ]);
    }
}

