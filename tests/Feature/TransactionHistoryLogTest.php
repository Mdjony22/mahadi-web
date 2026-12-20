<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Player;
use App\Models\Transaction;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\DepositMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class TransactionHistoryLogTest extends TestCase
{
    use RefreshDatabase;

    protected Player $user;
    protected DepositMethod $depositMethod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = Player::create([
            'name' => 'History Log User',
            'username' => 'log_user_77',
            'phone' => '01711223399',
            'email' => 'log_user77@lak44.com',
            'password' => Hash::make('password123'),
            'balance' => 1000.00,
            'status' => 'active',
        ]);

        $this->depositMethod = DepositMethod::create([
            'name' => 'bKash Gateway',
            'account_number' => '01700000000',
            'type' => 'Personal',
            'min_amount' => 100.00,
            'max_amount' => 25000.00,
            'is_active' => true,
        ]);
    }

    /**
     * 1. Transaction History Log displays all transaction types with explicit statuses (Success, Pending, Cancelled, Refunded).
     */
    public function test_transaction_history_log_shows_complete_transactions_and_explicit_statuses()
    {
        // 1. Completed Deposit Transaction
        Transaction::create([
            'user_id' => $this->user->id,
            'player_id' => $this->user->id,
            'type' => 'deposit',
            'amount' => 500.00,
            'balance_after' => 1500.00,
            'description' => 'bKash Deposit Approved',
            'reference_id' => 'TRX12345678',
            'status' => 'completed',
        ]);

        // 2. Pending Deposit Request
        DepositRequest::create([
            'user_id' => $this->user->id,
            'player_id' => $this->user->id,
            'deposit_method_id' => $this->depositMethod->id,
            'amount' => 300.00,
            'method' => 'Nagad',
            'transaction_id' => 'PENDING_TRX_99',
            'sender_number' => '01899990000',
            'status' => 'pending',
        ]);

        // 3. Rejected/Cancelled Deposit Request
        DepositRequest::create([
            'user_id' => $this->user->id,
            'player_id' => $this->user->id,
            'deposit_method_id' => $this->depositMethod->id,
            'amount' => 200.00,
            'method' => 'Rocket',
            'transaction_id' => 'REJECTED_TRX_88',
            'sender_number' => '01999990000',
            'status' => 'rejected',
        ]);

        // 4. Pending Withdrawal Request
        WithdrawalRequest::create([
            'user_id' => $this->user->id,
            'player_id' => $this->user->id,
            'amount' => 400.00,
            'payment_method' => 'bKash',
            'account_number' => '01700001122',
            'status' => 'pending',
        ]);

        // 5. Refunded Transaction
        Transaction::create([
            'user_id' => $this->user->id,
            'player_id' => $this->user->id,
            'type' => 'refund',
            'amount' => 400.00,
            'balance_after' => 1500.00,
            'description' => 'Withdrawal Refund: bKash',
            'reference_id' => 'REFUND-WD-99',
            'status' => 'refunded',
        ]);

        // 6. Bonus Claim Transaction
        Transaction::create([
            'user_id' => $this->user->id,
            'player_id' => $this->user->id,
            'type' => 'bonus',
            'amount' => 50.00,
            'balance_after' => 1550.00,
            'description' => 'Daily Check-in Reward Claimed',
            'reference_id' => 'REWARD-20261005',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->user, 'player')->getJson(route('profile.index'));

        $response->assertStatus(200);
        $response->assertSee('Transaction History Log');
        
        // Assert all transaction descriptions are present
        $response->assertSee('bKash Deposit Approved');
        $response->assertSee('bKash Gateway');
        $response->assertSee('Withdrawal Refund: bKash');
        $response->assertSee('Daily Check-in Reward Claimed');

        // Assert explicit Status Badges are rendered in the response
        $response->assertSee('Success');
        $response->assertSee('Pending');
        $response->assertSee('Rejected');
        $response->assertSee('Refunded');
    }
}
