<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\User;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\DepositMethod;
use App\Models\WithdrawMethod;
use App\Models\AdminAuditLog;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class TransactionStateControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createAdmin()
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin_state_tester'],
            [
                'name' => 'Admin State Tester',
                'phone' => '01700000088',
                'email' => 'adminstate@lak44.com',
                'password' => Hash::make('password123'),
                'is_active' => true,
                'status' => 'active',
            ]
        );
        $role = \App\Models\Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin', 'is_system' => true]);
        $admin->roles()->syncWithoutDetaching([$role->id]);
        return $admin;
    }

    private function createPlayer()
    {
        return User::firstOrCreate(
            ['username' => 'player_state_tester'],
            [
                'name' => 'Player State Tester',
                'phone' => '01800000099',
                'email' => 'playerstate@lak44.com',
                'password' => Hash::make('password123'),
                'user_type' => 'player',
                'status' => 'active',
            ]
        );
    }

    #[Test]
    public function test_deposit_status_can_transition_from_pending_to_approved_and_creates_audit_log()
    {
        $admin = $this->createAdmin();
        $player = $this->createPlayer();
        $method = DepositMethod::first() ?? DepositMethod::create([
            'name' => 'bKash',
            'account_number' => '01700000000',
            'type' => 'Personal',
            'min_amount' => 100.00,
            'max_amount' => 50000.00,
            'is_active' => true,
        ]);

        $deposit = DepositRequest::create([
            'user_id' => $player->id,
            'deposit_method_id' => $method->id,
            'amount' => 1000.00,
            'charge_amount' => 0.00,
            'transaction_id' => 'TRXSTATE01',
            'sender_number' => '01711223344',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.deposits.status', $deposit->id), [
            'status' => 'approved',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals('approved', $deposit->fresh()->status);

        // Verify Audit Log created
        $auditLog = AdminAuditLog::where('target_type', 'DepositRequest')
            ->where('target_id', $deposit->id)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertEquals($admin->id, $auditLog->admin_id);
        $this->assertEquals('DEPOSIT_STATUS_CHANGE', $auditLog->action);

        $details = json_decode($auditLog->details, true);
        $this->assertEquals('pending', $details['previous_status']);
        $this->assertEquals('approved', $details['new_status']);
    }

    #[Test]
    public function test_modifying_finalized_deposit_status_is_blocked_at_controller_and_model_level()
    {
        $admin = $this->createAdmin();
        $player = $this->createPlayer();
        $method = DepositMethod::first() ?? DepositMethod::create([
            'name' => 'bKash',
            'account_number' => '01700000000',
            'type' => 'Personal',
            'min_amount' => 100.00,
            'max_amount' => 50000.00,
            'is_active' => true,
        ]);

        // 1. Create deposit already approved
        $deposit = DepositRequest::create([
            'user_id' => $player->id,
            'deposit_method_id' => $method->id,
            'amount' => 1000.00,
            'charge_amount' => 0.00,
            'transaction_id' => 'TRXSTATE02',
            'sender_number' => '01711223344',
            'status' => 'pending',
        ]);

        // Transition pending -> approved
        $this->actingAs($admin, 'admin')->post(route('admin.deposits.status', $deposit->id), [
            'status' => 'approved',
        ]);

        $this->assertEquals('approved', $deposit->fresh()->status);

        // 2. Attempt to change approved -> rejected via Controller API
        $resRej = $this->actingAs($admin, 'admin')->post(route('admin.deposits.status', $deposit->id), [
            'status' => 'rejected',
        ]);
        $resRej->assertSessionHas('error');
        $this->assertEquals('approved', $deposit->fresh()->status);

        // 3. Attempt to change approved -> pending via Controller API
        $resPend = $this->actingAs($admin, 'admin')->post(route('admin.deposits.status', $deposit->id), [
            'status' => 'pending',
        ]);
        $resPend->assertSessionHas('error');
        $this->assertEquals('approved', $deposit->fresh()->status);

        // 4. Attempt to change status directly at Model Level via Eloquent update
        $this->expectException(\DomainException::class);
        $depositModel = $deposit->fresh();
        $depositModel->status = 'rejected';
        $depositModel->save();
    }

    #[Test]
    public function test_withdrawal_status_can_transition_from_pending_to_approved_and_blocks_further_changes()
    {
        $admin = $this->createAdmin();
        $player = $this->createPlayer();
        $player->wallet()->updateOrCreate(['user_id' => $player->id], ['balance' => 5000.00]);

        $withdrawal = WithdrawalRequest::create([
            'user_id' => $player->id,
            'payment_method' => 'bKash Cashout',
            'account_number' => '01799887766',
            'amount' => 2000.00,
            'charge' => 0.00,
            'net_amount' => 2000.00,
            'status' => 'pending',
        ]);

        // 1. Transition pending -> approved
        $resApp = $this->actingAs($admin, 'admin')->post(route('admin.withdrawals.status', $withdrawal->id), [
            'status' => 'approved',
        ]);

        $resApp->assertSessionHas('success');
        $this->assertEquals('approved', $withdrawal->fresh()->status);

        // Verify Audit Log created
        $auditLog = AdminAuditLog::where('target_type', 'WithdrawalRequest')
            ->where('target_id', $withdrawal->id)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertEquals($admin->id, $auditLog->admin_id);
        $this->assertEquals('WITHDRAWAL_STATUS_CHANGE', $auditLog->action);

        // 2. Attempt to change approved -> rejected via Controller API
        $resRej = $this->actingAs($admin, 'admin')->post(route('admin.withdrawals.status', $withdrawal->id), [
            'status' => 'rejected',
        ]);
        $resRej->assertSessionHas('error');
        $this->assertEquals('approved', $withdrawal->fresh()->status);

        // 3. Attempt Model level status mutation on non-pending withdrawal
        $this->expectException(\DomainException::class);
        $wdModel = $withdrawal->fresh();
        $wdModel->status = 'pending';
        $wdModel->save();
    }
}
