<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Admin;
use App\Models\Role;
use App\Models\DepositMethod;
use App\Models\DepositRequest;
use App\Models\ReferralAccount;
use App\Models\ReferralCommission;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlayerReferralSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Setting::set('referral_commission_rate', '2.50');
    }

    private function createAdmin(): Admin
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin_ref_tester'],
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

    public function test_registering_player_with_referral_code_attributes_properly()
    {
        // 1. Create a dedicated ReferralAccount (New System)
        $refAccount = ReferralAccount::create([
            'username' => 'promoter_x',
            'password' => Hash::make('password123'),
            'referral_code' => 'PROMOX100',
            'status' => 'active',
        ]);

        $response = $this->postJson(route('api.player.register'), [
            'name' => 'Referred Player',
            'username' => 'refplayer1',
            'phone' => '01722222222',
            'email' => 'refplayer1@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'referral_code' => 'PROMOX100',
        ]);

        $response->assertSuccessful();

        $newPlayer = Player::where('username', 'refplayer1')->first();
        $this->assertNotNull($newPlayer);
        // Under the new Referral System, the player is attributed to the referral account
        $this->assertEquals($refAccount->id, $newPlayer->referral_account_id);
    }

    public function test_approved_deposit_does_not_credit_legacy_referral_commission()
    {
        // Referrer Player
        $referrer = Player::create([
            'name' => 'Main Referrer',
            'username' => 'mainref',
            'phone' => '01733333333',
            'email' => 'mainref@example.com',
            'password' => Hash::make('password'),
            'user_type' => 'player',
            'referral_code' => 'MAINREF100',
            'balance' => 100.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        // Referred Player
        $player = Player::create([
            'name' => 'Active Player',
            'username' => 'activeplayer',
            'phone' => '01744444444',
            'email' => 'activeplayer@example.com',
            'password' => Hash::make('password'),
            'user_type' => 'player',
            'referred_by' => $referrer->id,
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $method = DepositMethod::create([
            'name' => 'bKash Gateway',
            'type' => 'Personal',
            'account_number' => '01700000000',
            'min_amount' => 10,
            'max_amount' => 50000,
            'is_active' => true,
        ]);

        $deposit = DepositRequest::create([
            'user_id' => $player->id,
            'player_id' => $player->id,
            'deposit_method_id' => $method->id,
            'amount' => 1000.00,
            'payable_amount' => 1000.00,
            'sender_number' => '01744444444',
            'transaction_id' => 'BKASHDEP1000',
            'status' => 'pending',
        ]);

        $admin = $this->createAdmin();

        // Approve Deposit
        $response = $this->actingAs($admin, 'admin')->post(route('admin.deposits.approve', $deposit->id));
        $response->assertSessionHas('success');

        // Verify deposit approved and player credited
        $this->assertEquals('approved', $deposit->fresh()->status);
        $this->assertEquals(1000.00, (float)$player->fresh()->balance);

        // STRICT CHECK: Referrer balance MUST NOT increase (legacy deposit commission is removed)
        $referrer->refresh();
        $this->assertEquals(100.00, (float)$referrer->balance, 'Referrer balance must NOT receive legacy deposit commission');

        // Check NO referral commission transaction was generated
        $trx = Transaction::where('user_id', $referrer->id)->where('type', 'referral')->first();
        $this->assertNull($trx, 'No legacy referral transaction should be created on deposit approval');
    }

    public function test_rejected_deposit_does_not_give_referral_commission()
    {
        $referrer = Player::create([
            'name' => 'No Comm Referrer',
            'username' => 'nocommref',
            'phone' => '01755555555',
            'password' => Hash::make('password'),
            'balance' => 50.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $player = Player::create([
            'name' => 'Failed Player',
            'username' => 'failedplayer',
            'phone' => '01766666666',
            'password' => Hash::make('password'),
            'referred_by' => $referrer->id,
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $method = DepositMethod::create([
            'name' => 'Nagad Gateway',
            'type' => 'Personal',
            'account_number' => '01800000000',
            'min_amount' => 10,
            'max_amount' => 50000,
            'is_active' => true,
        ]);

        $deposit = DepositRequest::create([
            'user_id' => $player->id,
            'player_id' => $player->id,
            'deposit_method_id' => $method->id,
            'amount' => 500.00,
            'payable_amount' => 500.00,
            'sender_number' => '01766666666',
            'transaction_id' => 'REJECTDEP500',
            'status' => 'pending',
        ]);

        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.deposits.reject', $deposit->id), [
            'rejection_reason' => 'Invalid transaction ID',
        ]);
        $response->assertSessionHas('success');

        $this->assertEquals('rejected', $deposit->fresh()->status);
        $this->assertEquals(50.00, (float)$referrer->fresh()->balance);
        $this->assertEquals(0, ReferralCommission::count());
    }
}
