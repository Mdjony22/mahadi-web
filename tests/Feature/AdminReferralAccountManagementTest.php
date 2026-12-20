<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Player;
use App\Models\ReferralAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminReferralAccountManagementTest extends TestCase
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
            ['username' => 'admin_ref_test'],
            [
                'name' => 'Admin Ref Tester',
                'phone' => '01700000099',
                'email' => 'adminref@lak44.com',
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
    public function test_admin_can_view_referral_accounts_with_user_count()
    {
        $admin = $this->createAdmin();

        $account = ReferralAccount::create([
            'username' => 'test_ref_agent',
            'password' => Hash::make('secret123'),
            'referral_code' => 'REFTEST01',
            'phone' => '01711223344',
            'balance' => 500.00,
            'status' => 'active',
        ]);

        // Create 2 players under this referral account
        Player::create([
            'name' => 'Player One',
            'username' => 'player_one_unique',
            'player_id' => 'Lak9091',
            'phone' => '01911119991',
            'password' => Hash::make('pass'),
            'balance' => 100.00,
            'status' => 'active',
            'referral_account_id' => $account->id,
        ]);

        Player::create([
            'name' => 'Player Two',
            'username' => 'player_two_unique',
            'player_id' => 'Lak9092',
            'phone' => '01922229992',
            'password' => Hash::make('pass'),
            'balance' => 200.00,
            'status' => 'active',
            'referral_account_id' => $account->id,
        ]);

        // Create another player NOT under this referral account
        Player::create([
            'name' => 'Unrelated Player',
            'username' => 'unrelated_player_unique',
            'player_id' => 'Lak9093',
            'phone' => '01933339993',
            'password' => Hash::make('pass'),
            'balance' => 300.00,
            'status' => 'active',
            'referral_account_id' => null,
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.referrals', ['tab' => 'accounts']));
        $response->assertStatus(200);
        $response->assertSee('test_ref_agent');
        $response->assertSee('REFTEST01');
        $response->assertSee('2 জন');
    }

    #[Test]
    public function test_admin_can_fetch_isolated_users_belonging_strictly_to_referral_account()
    {
        $admin = $this->createAdmin();

        $accountA = ReferralAccount::create([
            'username' => 'agent_a',
            'password' => Hash::make('secret'),
            'referral_code' => 'REFA001',
            'status' => 'active',
        ]);

        $accountB = ReferralAccount::create([
            'username' => 'agent_b',
            'password' => Hash::make('secret'),
            'referral_code' => 'REFB002',
            'status' => 'active',
        ]);

        // Player under account A
        Player::create([
            'name' => 'User of A',
            'username' => 'user_of_a',
            'player_id' => 'Lak8001',
            'phone' => '01710000001',
            'password' => Hash::make('pass'),
            'balance' => 150.00,
            'status' => 'active',
            'referral_account_id' => $accountA->id,
        ]);

        // Player under account B
        Player::create([
            'name' => 'User of B',
            'username' => 'user_of_b',
            'player_id' => 'Lak8002',
            'phone' => '01710000002',
            'password' => Hash::make('pass'),
            'balance' => 250.00,
            'status' => 'active',
            'referral_account_id' => $accountB->id,
        ]);

        // Fetch users for account A
        $resA = $this->actingAs($admin, 'admin')->getJson(route('admin.referrals.accounts.users', $accountA->id));
        $resA->assertStatus(200)
            ->assertJson([
                'success' => true,
                'account' => [
                    'username' => 'agent_a',
                    'referral_code' => 'REFA001',
                    'total_users' => 1,
                ]
            ]);

        $usersA = collect($resA->json('users'));
        $this->assertTrue($usersA->contains('username', 'user_of_a'));
        $this->assertFalse($usersA->contains('username', 'user_of_b'));

        // Fetch users for account B
        $resB = $this->actingAs($admin, 'admin')->getJson(route('admin.referrals.accounts.users', $accountB->id));
        $resB->assertStatus(200)
            ->assertJson([
                'success' => true,
                'account' => [
                    'username' => 'agent_b',
                    'referral_code' => 'REFB002',
                    'total_users' => 1,
                ]
            ]);

        $usersB = collect($resB->json('users'));
        $this->assertTrue($usersB->contains('username', 'user_of_b'));
        $this->assertFalse($usersB->contains('username', 'user_of_a'));
    }

    #[Test]
    public function test_admin_can_update_referral_account_details_and_balance()
    {
        $admin = $this->createAdmin();

        $account = ReferralAccount::create([
            'username' => 'old_ref_user',
            'password' => Hash::make('oldpass123'),
            'referral_code' => 'REFOLD01',
            'phone' => '01700000000',
            'email' => 'old@example.com',
            'balance' => 100.00,
            'status' => 'active',
        ]);

        $player = Player::create([
            'name' => 'Gaming Partner',
            'username' => 'gaming_partner',
            'player_id' => 'Lak7001',
            'phone' => '01799999999',
            'password' => Hash::make('pass'),
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.referrals.accounts.update', $account->id), [
            'username' => 'new_ref_user',
            'referral_code' => 'REFNEW01',
            'phone' => '01888888888',
            'email' => 'new@example.com',
            'player_id' => $player->id,
            'balance' => 350.75,
            'status' => 'suspended',
            'password' => 'newsecurepass123',
        ]);

        $response->assertRedirect(route('admin.referrals', ['tab' => 'accounts']));
        $response->assertSessionHas('success');

        $account->refresh();
        $this->assertEquals('new_ref_user', $account->username);
        $this->assertEquals('01888888888', $account->phone);
        $this->assertEquals('new@example.com', $account->email);
        $this->assertEquals($player->id, $account->player_id);
        $this->assertEquals(350.75, (float)$account->balance);
        $this->assertEquals('suspended', $account->status);
        $this->assertTrue(Hash::check('newsecurepass123', $account->password));
    }
}
