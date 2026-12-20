<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Player;
use App\Models\Setting;
use App\Models\Bonus;
use App\Models\UserBonus;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class UserRegistrationBonusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test 1: New user registration credits bonus to balance and bonus_balance,
     * syncs with Player model, sets allow_play_without_deposit, and logs transaction.
     */
    public function test_new_user_registration_adds_bonus_properly()
    {
        Setting::set('register_bonus_enabled', '1');
        Setting::set('register_bonus_amount', '50.00');
        Setting::set('register_bonus_turnover_multiplier', '2.00');

        $response = $this->post(route('profile.register'), [
            'name' => 'Bonus Test Player',
            'username' => 'bonusplayer101',
            'phone' => '01711223344',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('profile.index'));

        $user = User::where('username', 'bonusplayer101')->first();
        $this->assertNotNull($user);

        // Check wallet balances
        $this->assertEquals(50.00, (float) $user->wallet->balance);
        $this->assertEquals(50.00, (float) $user->wallet->bonus_balance);
        $this->assertEquals(100.00, (float) $user->wallet->required_turnover); // 50 * 2.00

        // Check User flags (deposit required before play)
        $this->assertFalse((bool) $user->allow_play_without_deposit);
        $this->assertEquals(100.00, (float) $user->required_turnover);

        // Check Player model sync
        $player = Player::where('username', 'bonusplayer101')->first();
        $this->assertNotNull($player);
        $this->assertEquals(50.00, (float) $player->balance);
        $this->assertEquals(50.00, (float) $player->bonus_balance);
        $this->assertFalse((bool) $player->allow_play_without_deposit);
        $this->assertEquals(100.00, (float) $player->required_turnover);

        // Check Transaction record
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'type' => 'bonus',
            'amount' => 50.00,
            'balance_after' => 50.00,
            'status' => 'completed',
        ]);

        // Check UserBonus record
        $this->assertDatabaseHas('user_bonuses', [
            'user_id' => $user->id,
            'amount' => 50.00,
            'status' => 'claimed',
        ]);
    }

    /**
     * Test 2: If registration bonus is disabled in settings, bonus is not added.
     */
    public function test_registration_bonus_disabled_does_not_add_bonus()
    {
        Setting::set('register_bonus_enabled', '0');
        Setting::set('register_bonus_amount', '50.00');

        $response = $this->post(route('profile.register'), [
            'name' => 'No Bonus Player',
            'username' => 'nobonusplayer202',
            'phone' => '01722334455',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertSessionHasNoErrors();

        $user = User::where('username', 'nobonusplayer202')->first();
        $this->assertNotNull($user);
        $this->assertEquals(0.00, (float) $user->wallet->balance);
        $this->assertEquals(0.00, (float) $user->wallet->bonus_balance);

        $this->assertDatabaseMissing('transactions', [
            'user_id' => $user->id,
            'type' => 'bonus',
        ]);
    }

    /**
     * Test 3: Admin creating user via AdminUserController also adds bonus if enabled.
     */
    public function test_admin_created_player_receives_registration_bonus()
    {
        Setting::set('register_bonus_enabled', '1');
        Setting::set('register_bonus_amount', '75.00');
        Setting::set('register_bonus_turnover_multiplier', '1.50');

        $admin = User::create([
            'name' => 'Admin Boss',
            'username' => 'admin_boss',
            'phone' => '01700998877',
            'password' => Hash::make('password123'),
            'user_type' => 'admin',
            'status' => 'active',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.users.store'), [
            'name' => 'Staff Created Player',
            'username' => 'staffplayer303',
            'phone' => '01733445566',
            'password' => 'secret123',
            'user_type' => 'player',
        ]);

        $response->assertSessionHasNoErrors();

        $user = User::where('username', 'staffplayer303')->first();
        $this->assertNotNull($user);
        $this->assertEquals(75.00, (float) $user->wallet->balance);
        $this->assertEquals(75.00, (float) $user->wallet->bonus_balance);
        $this->assertFalse((bool) $user->allow_play_without_deposit);
    }

    /**
     * Test 4: Registered player can view their bonus in balance API and profile page.
     */
    public function test_player_can_see_balance_in_api_and_profile()
    {
        Setting::set('register_bonus_enabled', '1');
        Setting::set('register_bonus_amount', '50.00');

        $this->post(route('profile.register'), [
            'name' => 'Profile Viewer',
            'username' => 'profileviewer505',
            'phone' => '01755667788',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $player = User::where('username', 'profileviewer505')->first();
        $this->assertNotNull($player);

        // Test API balance returns the credited balance and bonus_balance
        $apiRes = $this->actingAs($player)->get(route('api.player.balance'));
        $apiRes->assertStatus(200);
        $apiRes->assertJson([
            'authenticated' => true,
            'balance' => 50.00,
            'bonus_balance' => 50.00,
            'formatted' => '৳ 50.00',
        ]);

        // Test Profile page renders the balance
        $profRes = $this->actingAs($player)->get(route('profile.index'));
        $profRes->assertStatus(200);
        $profRes->assertSee('50.00');
    }
}
