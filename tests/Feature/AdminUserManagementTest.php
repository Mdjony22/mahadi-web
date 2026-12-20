<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createAdmin()
    {
        return Admin::firstOrCreate(
            ['username' => 'admin_test_mgr'],
            [
                'name' => 'Admin Manager',
                'phone' => '01700000099',
                'email' => 'adminmgr@lak44.com',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    #[Test]
    public function test_admin_can_update_user_details_and_sync_models()
    {
        $admin = $this->createAdmin();

        $player = Player::create([
            'name' => 'Original Name',
            'username' => 'testuser1',
            'phone' => '01711223344',
            'email' => 'old@lak44.com',
            'password' => Hash::make('password123'),
            'balance' => 500.00,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.users.update', $player->id), [
            'name' => 'Updated Name',
            'phone' => '01799887766',
            'email' => 'updated@lak44.com',
            'user_type' => 'player',
            'status' => 'active',
            'kyc_status' => 'verified',
            'password' => 'newpassword123',
            'security_pin' => '4321',
        ]);

        $response->assertSessionHas('success');

        $player->refresh();
        $this->assertEquals('Updated Name', $player->name);
        $this->assertEquals('01799887766', $player->phone);
        $this->assertEquals('updated@lak44.com', $player->email);
        $this->assertEquals('verified', $player->kyc_status);
        $this->assertTrue(Hash::check('4321', $player->security_pin));
    }

    #[Test]
    public function test_admin_can_adjust_user_wallet_balance()
    {
        $admin = $this->createAdmin();

        $player = Player::create([
            'name' => 'Balance Test User',
            'username' => 'baluser',
            'phone' => '01811223344',
            'password' => Hash::make('password123'),
            'balance' => 1000.00,
            'status' => 'active',
        ]);

        // Add 500 BDT
        $resAdd = $this->actingAs($admin, 'admin')->post(route('admin.users.balance', $player->id), [
            'type' => 'add',
            'wallet_type' => 'main',
            'amount' => 500.00,
            'reason' => 'Deposit bonus adjustment',
        ]);

        $resAdd->assertSessionHas('success');
        $this->assertEquals(1500.00, (float) $player->fresh()->balance);

        // Subtract 200 BDT
        $resSub = $this->actingAs($admin, 'admin')->post(route('admin.users.balance', $player->id), [
            'type' => 'subtract',
            'wallet_type' => 'main',
            'amount' => 200.00,
            'reason' => 'Correction deduction',
        ]);

        $resSub->assertSessionHas('success');
        $this->assertEquals(1300.00, (float) $player->fresh()->balance);
    }
}
