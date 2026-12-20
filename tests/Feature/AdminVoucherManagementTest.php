<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AdminVoucherManagementTest extends TestCase
{
    use RefreshDatabase;

    protected \App\Models\Admin $admin;
    protected User $player;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = \App\Models\Admin::create([
            'name' => 'Admin Test',
            'username' => 'admin_vouch_test',
            'email' => 'admin_vouch@example.com',
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $this->player = User::create([
            'name' => 'Player Test',
            'username' => 'player_vouch_test',
            'phone' => '01711000222',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'user_type' => 'player',
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_vouchers_index_page()
    {
        Voucher::create([
            'code' => 'TESTLAK50',
            'title' => 'Test ৳50 Voucher',
            'amount' => 50.00,
            'min_turnover' => 0.00,
            'max_claims' => 50,
            'claims_count' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.vouchers.index'));
        $response->assertStatus(200);
        $response->assertSee('TESTLAK50');
        $response->assertSee('Test ৳50 Voucher');
        $response->assertSee('Promo Voucher Management');
    }

    public function test_admin_can_store_new_voucher()
    {
        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.vouchers.store'), [
            'code' => 'welcome100',
            'title' => 'Welcome ৳100 Bonus',
            'amount' => 100.00,
            'min_turnover' => 50.00,
            'max_claims' => 200,
            'is_active' => '1',
            'expires_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
        ]);

        $response->assertRedirect(route('admin.vouchers.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('vouchers', [
            'code' => 'WELCOME100', // Assert uppercased
            'title' => 'Welcome ৳100 Bonus',
            'amount' => 100.00,
            'max_claims' => 200,
            'is_active' => 1,
        ]);
    }

    public function test_admin_can_update_voucher()
    {
        $voucher = Voucher::create([
            'code' => 'OLDCODE50',
            'title' => 'Old Title',
            'amount' => 50.00,
            'min_turnover' => 0.00,
            'max_claims' => 50,
            'claims_count' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.vouchers.update', $voucher->id), [
            'code' => 'newcode75',
            'title' => 'Updated ৳75 Voucher',
            'amount' => 75.00,
            'min_turnover' => 10.00,
            'max_claims' => 150,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.vouchers.index'));
        $this->assertDatabaseHas('vouchers', [
            'id' => $voucher->id,
            'code' => 'NEWCODE75',
            'title' => 'Updated ৳75 Voucher',
            'amount' => 75.00,
            'max_claims' => 150,
        ]);
    }

    public function test_admin_can_toggle_voucher_status()
    {
        $voucher = Voucher::create([
            'code' => 'TOGGLEVOUCHER',
            'title' => 'Toggle Test',
            'amount' => 25.00,
            'max_claims' => 10,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.vouchers.toggle', $voucher->id));
        $response->assertRedirect();

        $this->assertFalse((bool)$voucher->fresh()->is_active);

        // Toggle back
        $this->actingAs($this->admin, 'admin')->post(route('admin.vouchers.toggle', $voucher->id));
        $this->assertTrue((bool)$voucher->fresh()->is_active);
    }

    public function test_admin_can_delete_voucher()
    {
        $voucher = Voucher::create([
            'code' => 'DELVOUCHER',
            'title' => 'Delete Test',
            'amount' => 30.00,
            'max_claims' => 10,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.vouchers.destroy', $voucher->id));
        $response->assertRedirect(route('admin.vouchers.index'));

        $this->assertDatabaseMissing('vouchers', [
            'id' => $voucher->id,
        ]);
    }

    public function test_admin_can_view_voucher_claims_audit()
    {
        $voucher = Voucher::create([
            'code' => 'CLAIMTEST25',
            'title' => 'Claim Test',
            'amount' => 25.00,
            'max_claims' => 100,
            'claims_count' => 1,
            'is_active' => true,
        ]);

        VoucherClaim::create([
            'voucher_id' => $voucher->id,
            'user_id' => $this->player->id,
            'player_id' => $this->player->id,
            'amount' => 25.00,
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.vouchers.claims'));
        $response->assertStatus(200);
        $response->assertSee('CLAIMTEST25');
        $response->assertSee($this->player->name);
        $response->assertSee('25.00');
    }

    public function test_unauthenticated_or_non_admin_cannot_access_vouchers()
    {
        $response = $this->actingAs($this->player)->get(route('admin.vouchers.index'));
        $this->assertTrue(in_array($response->status(), [302, 403]));
    }
}
