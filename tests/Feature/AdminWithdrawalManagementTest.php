<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use App\Models\Role;
use App\Models\WithdrawMethod;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminWithdrawalManagementTest extends TestCase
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
            ['username' => 'admin_wd_tester'],
            [
                'name' => 'Admin Withdrawal Tester',
                'phone' => '01700000077',
                'email' => 'adminwd@lak44.com',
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
    public function test_admin_can_view_withdrawals_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.withdrawals'));
        $response->assertStatus(200);
        $response->assertSee('Withdrawal Requests & Payout Gateways');
    }

    #[Test]
    public function test_admin_can_manage_payout_methods()
    {
        $admin = $this->createAdmin();

        // 1. Create Method
        $resStore = $this->actingAs($admin, 'admin')->post(route('admin.withdrawals.method.store'), [
            'name' => 'Nagad Payout',
            'min_amount' => 300.00,
            'max_amount' => 25000.00,
            'charge_percentage' => 1.50,
            'charge_fixed' => 0.00,
        ]);
        $resStore->assertSessionHas('success');

        $method = WithdrawMethod::where('name', 'Nagad Payout')->first();
        $this->assertNotNull($method);
        $this->assertEquals(300.00, $method->min_amount);

        // 2. Update Method
        $resUpd = $this->actingAs($admin, 'admin')->post(route('admin.withdrawals.method.update', $method->id), [
            'name' => 'Nagad Instant Payout',
            'min_amount' => 500.00,
            'max_amount' => 30000.00,
            'charge_percentage' => 1.00,
        ]);
        $resUpd->assertSessionHas('success');
        $this->assertEquals('Nagad Instant Payout', $method->fresh()->name);
        $this->assertEquals(500.00, $method->fresh()->min_amount);

        // 3. Toggle Method
        $resTog = $this->actingAs($admin, 'admin')->post(route('admin.withdrawals.method.toggle', $method->id));
        $resTog->assertSessionHas('success');
        $this::assertFalse((bool)$method->fresh()->is_active);

        // 4. Destroy Method
        $resDel = $this->actingAs($admin, 'admin')->delete(route('admin.withdrawals.method.destroy', $method->id));
        $resDel->assertSessionHas('success');
        $this->assertNull(WithdrawMethod::find($method->id));
    }

    #[Test]
    public function test_admin_can_approve_and_reject_withdrawals()
    {
        $admin = $this->createAdmin();

        $player = Player::create([
            'name' => 'Withdraw Player',
            'username' => 'wd_player',
            'phone' => '01711002233',
            'password' => Hash::make('password123'),
            'balance' => 5000.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        // Create pending withdrawal request
        $req1 = WithdrawalRequest::create([
            'player_id' => $player->id,
            'payment_method' => 'bKash',
            'account_number' => '01711002233',
            'amount' => 1000.00,
            'charge' => 0.00,
            'net_amount' => 1000.00,
            'status' => 'pending',
        ]);

        // 1. Approve Payout
        $resApp = $this->actingAs($admin, 'admin')->post(route('admin.withdrawals.approve', $req1->id), [
            'admin_note' => 'TrxID: 9A88776655',
        ]);
        $resApp->assertSessionHas('success');
        $this->assertEquals('approved', $req1->fresh()->status);

        // Create 2nd pending request for rejection test
        $req2 = WithdrawalRequest::create([
            'player_id' => $player->id,
            'payment_method' => 'Nagad',
            'account_number' => '01899001122',
            'amount' => 1500.00,
            'charge' => 0.00,
            'net_amount' => 1500.00,
            'status' => 'pending',
        ]);

        // 2. Reject & Refund Payout
        $resRej = $this->actingAs($admin, 'admin')->post(route('admin.withdrawals.reject', $req2->id), [
            'admin_note' => 'Invalid account details',
        ]);
        $resRej->assertSessionHas('success');
        $this->assertEquals('rejected', $req2->fresh()->status);
        $this->assertEquals(6500.00, (float)$player->fresh()->balance);
    }
}
