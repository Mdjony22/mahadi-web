<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use App\Models\Role;
use App\Models\DepositRequest;
use App\Models\DepositMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminDepositManagementTest extends TestCase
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
            ['username' => 'admin_dep_tester'],
            [
                'name' => 'Admin Deposit Tester',
                'phone' => '01700000033',
                'email' => 'admindep@lak44.com',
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
    public function test_admin_can_view_deposits_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.deposits'));
        $response->assertStatus(200);
        $response->assertSee('Deposit Requests & Gateways Suite');
        $response->assertSee('Active Payment Gateways');
    }

    #[Test]
    public function test_admin_can_approve_and_reject_deposit_requests()
    {
        $admin = $this->createAdmin();

        $player = Player::firstOrCreate(
            ['username' => 'depplayer01'],
            [
                'name' => 'Deposit Player',
                'phone' => '01899990011',
                'email' => 'depplayer01@lak44.com',
                'password' => Hash::make('password123'),
                'status' => 'active',
                'is_active' => true,
                'balance' => 0.00,
            ]
        );

        $method = DepositMethod::first() ?? DepositMethod::create([
            'name' => 'bKash',
            'account_number' => '01700000000',
            'type' => 'Personal',
            'min_amount' => 100.00,
            'max_amount' => 50000.00,
            'is_active' => true,
        ]);

        // Create pending deposit
        $deposit = DepositRequest::create([
            'player_id' => $player->id,
            'deposit_method_id' => $method->id,
            'amount' => 500.00,
            'charge_amount' => 0.00,
            'transaction_id' => 'TRXDEP' . rand(1000, 9999),
            'sender_number' => '01711112222',
            'status' => 'pending',
        ]);

        // 1. Approve Deposit
        $resApp = $this->actingAs($admin, 'admin')->post(route('admin.deposits.approve', $deposit->id));
        $resApp->assertSessionHas('success');
        $this->assertEquals('approved', $deposit->fresh()->status);
        $this->assertEquals(500.00, (float)$player->fresh()->balance);

        // 2. Reject another Deposit
        $deposit2 = DepositRequest::create([
            'player_id' => $player->id,
            'deposit_method_id' => $method->id,
            'amount' => 300.00,
            'charge_amount' => 0.00,
            'transaction_id' => 'TRXDEP' . rand(1000, 9999),
            'sender_number' => '01711112222',
            'status' => 'pending',
        ]);

        $resRej = $this->actingAs($admin, 'admin')->post(route('admin.deposits.reject', $deposit2->id), [
            'admin_note' => 'Invalid transaction code',
        ]);
        $resRej->assertSessionHas('success');
        $this->assertEquals('rejected', $deposit2->fresh()->status);
    }

    #[Test]
    public function test_admin_can_manage_deposit_methods()
    {
        $admin = $this->createAdmin();

        // 1. Store
        $resStore = $this->actingAs($admin, 'admin')->post(route('admin.deposits.method.store'), [
            'name' => 'Nagad Test Personal',
            'account_number' => '01822223333',
            'type' => 'mobile_banking',
            'min_amount' => 100,
            'max_amount' => 20000,
            'deposit_charge' => 1.5,
            'badge' => 'Instant',
        ]);
        $resStore->assertSessionHas('success');

        $method = DepositMethod::where('name', 'Nagad Test Personal')->first();
        $this->assertNotNull($method);

        // 2. Update
        $resUpd = $this->actingAs($admin, 'admin')->post(route('admin.deposits.method.update', $method->id), [
            'name' => 'Nagad Test Personal VIP',
            'account_number' => '01822223344',
            'min_amount' => 200,
            'max_amount' => 30000,
            'deposit_charge' => 1.0,
            'badge' => 'VIP',
        ]);
        $resUpd->assertSessionHas('success');
        $this->assertEquals('Nagad Test Personal VIP', $method->fresh()->name);

        // 3. Toggle
        $resTog = $this->actingAs($admin, 'admin')->post(route('admin.deposits.method.toggle', $method->id));
        $resTog->assertSessionHas('success');
        $this->assertFalse((bool)$method->fresh()->is_active);

        // 4. Delete
        $resDel = $this->actingAs($admin, 'admin')->delete(route('admin.deposits.method.destroy', $method->id));
        $resDel->assertSessionHas('success');
        $this->assertNull(DepositMethod::find($method->id));
    }
}
