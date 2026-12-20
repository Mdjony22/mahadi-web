<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Agent;
use App\Models\DepositMethod;
use App\Models\DepositRequest;
use App\Models\Player;
use App\Models\ReferralAccount;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WithdrawMethod;
use App\Models\WithdrawalRequest;
use App\Services\ReferralCommissionService;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TurnoverAndWithdrawableBalanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('deposit_turnover_multiplier', '1.00');
        Setting::set('deposit_timer_minutes', '5');
        Setting::set('referral_commission_rate', '2.00');
        Setting::set('referral_min_transfer', '10.00');
        Setting::set('referral_max_transfer', '50000.00');
        Setting::set('telegram_notifications_enabled', '0');
    }

    protected function createTestPlayer(string $username = 'player_one', float $balance = 0.00): Player
    {
        static $counter = 1000;
        $counter++;
        return Player::create([
            'name' => 'Player ' . $counter,
            'username' => $username,
            'phone' => '01712' . str_pad((string)$counter, 6, '0', STR_PAD_LEFT),
            'password' => Hash::make('secret123'),
            'balance' => $balance,
            'non_withdrawable_balance' => 0.00,
            'required_turnover' => 0.00,
            'current_turnover' => 0.00,
            'status' => 'active',
            'phone_verified_at' => now(),
            'phone_verified_number' => '01712' . str_pad((string)$counter, 6, '0', STR_PAD_LEFT),
        ]);
    }

    /**
     * Scenario 1: A deposit is credited, but player has not placed a qualifying bet.
     * Withdrawable balance must be 0 BDT.
     */
    public function test_deposit_is_credited_as_non_withdrawable_funds(): void
    {
        $player = $this->createTestPlayer('dep_player', 0.00);

        $method = DepositMethod::create([
            'name' => 'bKash Manual',
            'account_number' => '01700112233',
            'min_amount' => 100,
            'max_amount' => 25000,
            'is_active' => true,
        ]);

        $deposit = DepositRequest::create([
            'player_id' => $player->id,
            'user_id' => $player->id,
            'deposit_method_id' => $method->id,
            'amount' => 500.00,
            'transaction_id' => 'TRXDEP500',
            'status' => 'pending',
            'source' => 'admin',
        ]);

        $admin = Admin::where('username', 'admin')->first() ?? Admin::create([
            'name' => 'Super Admin',
            'username' => 'admin',
            'email' => 'admin@example.com',
            'role' => 'superadmin',
            'password' => Hash::make('password'),
        ]);
        $admin->role = 'superadmin';
        $admin->save();

        $this->actingAs($admin, 'admin');

        $response = $this->post(route('admin.deposits.approve', $deposit->id));
        dump($response->getSession()->all());
        $response->assertSessionHas('success');

        $player->refresh();
        $this->assertEquals(500.00, (float)$player->balance);
        $this->assertEquals(500.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(0.00, $player->getWithdrawableBalance());
        $this->assertFalse($player->canWithdraw(10.00));
    }

    /**
     * Scenario 2: Admin-added balance is credited.
     * Must be classified as non-withdrawable funds until qualifying gameplay.
     */
    public function test_admin_added_balance_is_non_withdrawable(): void
    {
        $player = $this->createTestPlayer('admin_adj_player', 0.00);

        $admin = Admin::where('username', 'admin')->first() ?? Admin::create([
            'name' => 'Super Admin',
            'username' => 'admin',
            'email' => 'admin@example.com',
            'role' => 'superadmin',
            'password' => Hash::make('password'),
        ]);
        $admin->role = 'superadmin';
        $admin->save();

        $this->actingAs($admin, 'admin');

        $response = $this->post(route('admin.users.balance', $player->id), [
            'type' => 'add',
            'wallet_type' => 'main',
            'amount' => 300.00,
            'reason' => 'Promo reward',
        ]);
        dump($response->getSession()->all());
        $response->assertSessionHas('success');

        $player->refresh();
        $this->assertEquals(300.00, (float)$player->balance);
        $this->assertEquals(300.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(0.00, $player->getWithdrawableBalance());
    }

    /**
     * Scenario 3: Agent-added balance (Agent top-up) is credited.
     * Must be classified as non-withdrawable funds.
     */
    public function test_agent_topup_balance_is_non_withdrawable(): void
    {
        $player = $this->createTestPlayer('agent_topup_player', 0.00);

        $agent = Agent::first() ?? Agent::create([
            'name' => 'Agent One',
            'username' => 'agent_one',
            'code' => 'AG-1001',
            'phone' => '01899998877',
            'password' => Hash::make('password'),
            'balance' => 5000.00,
            'status' => 'active',
        ]);
        $agent->update(['balance' => 5000.00, 'status' => 'active']);

        $this->actingAs($agent, 'agent');

        $response = $this->post(route('agent.transaction.process'), [
            'type' => 'deposit',
            'target_user' => 'agent_topup_player',
            'amount' => 400.00,
            'deposit_type' => 'agent_direct',
        ]);
        dump($response->getSession()->all());
        $response->assertSessionHas('success');

        $player->refresh();
        $this->assertEquals(400.00, (float)$player->balance);
        $this->assertEquals(400.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(0.00, $player->getWithdrawableBalance());
    }

    /**
     * Scenario 4: Referral balance transferred into player account.
     * Must be classified as non-withdrawable funds until wagered.
     */
    public function test_referral_balance_transfer_is_non_withdrawable(): void
    {
        $player = $this->createTestPlayer('ref_trf_player', 0.00);

        $refAcc = ReferralAccount::create([
            'player_id' => $player->id,
            'username' => 'ref_user_1',
            'phone' => '01511223344',
            'password' => Hash::make('secret'),
            'referral_code' => 'REFTEST1',
            'balance' => 250.00,
            'status' => 'active',
        ]);

        $service = app(ReferralCommissionService::class);
        $service->transferToPlayerAccount($refAcc, 200.00);

        $player->refresh();
        $this->assertEquals(200.00, (float)$player->balance);
        $this->assertEquals(200.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(0.00, $player->getWithdrawableBalance());
    }

    /**
     * Scenario 5: Top-up voucher redeemed.
     * Must be non-withdrawable funds until wagered.
     */
    public function test_voucher_claim_is_non_withdrawable(): void
    {
        $player = $this->createTestPlayer('voucher_player', 0.00);
        $user = User::where('username', 'voucher_player')->first();

        // Voucher restriction requires at least one previous deposit transaction
        Transaction::create([
            'user_id' => $player->id,
            'player_id' => $player->id,
            'type' => 'deposit',
            'amount' => 100.00,
            'balance_after' => 100.00,
            'status' => 'completed',
        ]);

        $voucher = Voucher::create([
            'code' => 'WELCOME100',
            'title' => 'Welcome Gift',
            'amount' => 100.00,
            'max_claims' => 10,
            'claims_count' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'web');

        $response = $this->post(route('profile.voucher.claim'), [
            'voucher_code' => 'WELCOME100',
        ]);
        dump($response->getSession()->all());
        $response->assertSessionHas('success');

        $player->refresh();
        $this->assertEquals(100.00, (float)$player->balance);
        $this->assertEquals(100.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(0.00, $player->getWithdrawableBalance());
    }

    /**
     * Scenario 6: The player places an accepted bet and receives a winning payout.
     * Exact Winning Example from Requirement 2.C:
     * - Incoming: 500 BDT
     * - Accepted bet: 400 BDT
     * - Game payout: 800 BDT
     * - Balance after bet and payout: 900 BDT
     * Expected Result: Withdrawable balance = 800 BDT (Remaining non-withdrawable = 100 BDT).
     */
    public function test_winning_example_qualifying_gameplay_calculates_correct_withdrawable_balance(): void
    {
        $player = $this->createTestPlayer('winner_player', 500.00);
        $player->addNonWithdrawableFunds(500.00)->save();

        $this->assertEquals(0.00, $player->getWithdrawableBalance());

        // Simulated game callback: bet 400 BDT, win 800 BDT
        // netChange = 800 - 400 = +400 BDT. Final balance = 500 + 400 = 900 BDT.
        $payload = [
            'username' => 'winner_player',
            'game_uid' => 'slot_pragmatic_01',
            'game_name' => 'Sweet Bonanza',
            'bet' => 400.00,
            'win' => 800.00,
            'ticket_id' => 'TICKET-WIN-900',
            'round_id' => 'ROUND-1',
            'action' => 'settle',
        ];

        // Seed session cache for anti-cheat session check
        Cache::put("softapi_active_user_{$player->id}", true, 3600);

        $result = SoftApiService::processBetCallback($payload);
        $this->assertTrue($result['success'] ?? false, 'Callback failed: ' . ($result['message'] ?? ''));

        $player->refresh();
        $this->assertEquals(900.00, (float)$player->balance);
        $this->assertEquals(100.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(800.00, $player->getWithdrawableBalance());
        $this->assertTrue($player->canWithdraw(800.00));
        $this->assertFalse($player->canWithdraw(800.01));
    }

    /**
     * Scenario 7: The player places an accepted bet and loses.
     * Exact Losing Example from Requirement 2.D:
     * - Deposit: 500 BDT
     * - Lost: 300 BDT through confirmed gameplay
     * Expected Result:
     * - Remaining wallet balance: 200 BDT
     * - Withdrawable balance: 0 BDT (Remaining non-withdrawable = 200 BDT)
     */
    public function test_losing_example_calculates_correct_withdrawable_balance(): void
    {
        $player = $this->createTestPlayer('loser_player', 500.00);
        $player->addNonWithdrawableFunds(500.00)->save();

        Cache::put("softapi_active_user_{$player->id}", true, 3600);

        $payload = [
            'username' => 'loser_player',
            'game_uid' => 'slot_pragmatic_01',
            'game_name' => 'Gates of Olympus',
            'bet' => 300.00,
            'win' => 0.00,
            'ticket_id' => 'TICKET-LOSS-300',
            'round_id' => 'ROUND-2',
            'action' => 'settle',
        ];

        $result = SoftApiService::processBetCallback($payload);
        $this->assertTrue($result['success'] ?? false, 'Callback failed: ' . ($result['message'] ?? ''));

        $player->refresh();
        $this->assertEquals(200.00, (float)$player->balance);
        $this->assertEquals(200.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(0.00, $player->getWithdrawableBalance());
        $this->assertFalse($player->canWithdraw(1.00));
    }

    /**
     * Scenario 8: Complete loss resets non-withdrawable balance to 0.
     * Player deposits 500 BDT and loses all 500 BDT.
     * When balance reaches 0, non_withdrawable_balance must collapse to 0.00.
     */
    public function test_complete_loss_resets_non_withdrawable_balance(): void
    {
        $player = $this->createTestPlayer('busted_player', 500.00);
        $player->addNonWithdrawableFunds(500.00)->save();

        Cache::put("softapi_active_user_{$player->id}", true, 3600);

        $payload = [
            'username' => 'busted_player',
            'game_uid' => 'slot_pragmatic_01',
            'game_name' => 'Starlight Princess',
            'bet' => 500.00,
            'win' => 0.00,
            'ticket_id' => 'TICKET-BUST-500',
            'round_id' => 'ROUND-3',
            'action' => 'settle',
        ];

        $result = SoftApiService::processBetCallback($payload);
        $this->assertTrue($result['success'] ?? false, 'Callback failed: ' . ($result['message'] ?? ''));

        $player->refresh();
        $this->assertEquals(0.00, (float)$player->balance);
        $this->assertEquals(0.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(0.00, $player->getWithdrawableBalance());
    }

    /**
     * Scenario 9: Bet refund / cancellation reverses turnover and restores non-withdrawable funds.
     */
    public function test_cancelled_or_refunded_bet_reverses_turnover(): void
    {
        $player = $this->createTestPlayer('refund_player', 500.00);
        $player->addNonWithdrawableFunds(500.00)->save();

        Cache::put("softapi_active_user_{$player->id}", true, 3600);

        // 1. Place bet 200 BDT
        SoftApiService::processBetCallback([
            'username' => 'refund_player',
            'game_uid' => 'slot_pragmatic_01',
            'game_name' => 'Roulette Live',
            'bet' => 200.00,
            'win' => 0.00,
            'ticket_id' => 'TICKET-REFUND-200',
            'round_id' => 'ROUND-REF-1',
            'action' => 'settle',
        ]);

        $player->refresh();
        $this->assertEquals(300.00, (float)$player->balance);
        $this->assertEquals(300.00, (float)$player->non_withdrawable_balance);

        // 2. Refund bet
        SoftApiService::refundBet([
            'username' => 'refund_player',
            'game_uid' => 'slot_pragmatic_01',
            'game_name' => 'Roulette Live',
            'refund_amount' => 200.00,
            'original_serial_number' => 'TICKET-REFUND-200',
            'ticket_id' => 'TICKET-REFUND-200-CANCEL',
            'round_id' => 'ROUND-REF-1',
        ]);

        $player->refresh();
        $this->assertEquals(500.00, (float)$player->balance);
        $this->assertEquals(500.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(0.00, $player->getWithdrawableBalance());
    }

    /**
     * Scenario 10: Duplicate bet callback does not double-count turnover.
     */
    public function test_duplicate_bet_callback_does_not_double_count_turnover(): void
    {
        $player = $this->createTestPlayer('dup_player', 500.00);
        $player->addNonWithdrawableFunds(500.00)->save();

        Cache::put("softapi_active_user_{$player->id}", true, 3600);

        $payload = [
            'username' => 'dup_player',
            'game_uid' => 'slot_pragmatic_01',
            'game_name' => 'Sugar Rush',
            'bet' => 100.00,
            'win' => 200.00,
            'ticket_id' => 'TICKET-DUP-100',
            'round_id' => 'ROUND-DUP-1',
            'action' => 'settle',
        ];

        // First call
        SoftApiService::processBetCallback($payload);

        $player->refresh();
        $this->assertEquals(600.00, (float)$player->balance);
        $this->assertEquals(400.00, (float)$player->non_withdrawable_balance);

        // Duplicate call with same ticket_id
        SoftApiService::processBetCallback($payload);

        $player->refresh();
        // Balance and non_withdrawable must remain unchanged (idempotency)
        $this->assertEquals(600.00, (float)$player->balance);
        $this->assertEquals(400.00, (float)$player->non_withdrawable_balance);
    }

    /**
     * Scenario 11: Withdrawal attempted with insufficient eligible funds is rejected.
     */
    public function test_withdrawal_rejected_when_amount_exceeds_withdrawable_balance(): void
    {
        $player = $this->createTestPlayer('wd_insufficient', 500.00);
        $player->addNonWithdrawableFunds(500.00)->save(); // All non-withdrawable

        WithdrawMethod::create([
            'name' => 'bKash',
            'min_amount' => 100,
            'max_amount' => 25000,
            'charge_percentage' => 0,
            'charge_fixed' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($player, 'player');

        $response = $this->post(route('withdraw.store'), [
            'payment_method' => 'bKash',
            'account_number' => '01712345678',
            'amount' => 100.00,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('withdrawal_requests', [
            'player_id' => $player->id,
            'amount' => 100.00,
        ]);
    }

    /**
     * Scenario 12: Withdrawal succeeds when within withdrawable balance.
     */
    public function test_withdrawal_succeeds_when_within_withdrawable_balance(): void
    {
        $player = $this->createTestPlayer('wd_success', 900.00);
        $player->bet_win_balance = 800.00;
        $player->non_withdrawable_balance = 100.00; // 800 BDT withdrawable
        $player->save();

        WithdrawMethod::create([
            'name' => 'bKash',
            'min_amount' => 100,
            'max_amount' => 25000,
            'charge_percentage' => 0,
            'charge_fixed' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($player, 'player');

        $response = $this->post(route('withdraw.store'), [
            'payment_method' => 'bKash',
            'account_number' => '01712345678',
            'amount' => 500.00,
        ]);

        dump($response->getSession()->all());
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('withdrawal_requests', [
            'player_id' => $player->id,
            'amount' => 500.00,
            'status' => 'pending',
        ]);

        $player->refresh();
        $this->assertEquals(400.00, (float)$player->balance);
        $this->assertEquals(100.00, (float)$player->non_withdrawable_balance);
        $this->assertEquals(300.00, $player->getWithdrawableBalance());
    }

    /**
     * Scenario 13: Deposit submitted using Transaction ID without a Sender Number.
     * Sender Number must not block submission when omitted.
     */
    public function test_deposit_submission_succeeds_with_transaction_id_alone(): void
    {
        $player = $this->createTestPlayer('trx_only_player', 0.00);

        $method = DepositMethod::create([
            'name' => 'Nagad',
            'account_number' => '01700112233',
            'min_amount' => 100,
            'max_amount' => 25000,
            'is_active' => true,
        ]);

        $this->actingAs($player, 'player');

        $response = $this->post(route('deposit.store'), [
            'deposit_method_id' => $method->id,
            'amount' => 500.00,
            'transaction_id' => 'TRXONLY998877',
            // sender_number is omitted
        ]);

        dump($response->getSession()->all());
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('deposit_requests', [
            'transaction_id' => 'TRXONLY998877',
            'amount' => 500.00,
            'status' => 'pending',
        ]);
    }

    /**
     * Scenario 14: Valid deposit number and withdrawal number outside hardcoded prefix list are accepted.
     * E.g. Rocket 12-digit number (017123456789).
     */
    public function test_valid_number_not_rejected_by_restrictive_list(): void
    {
        $player = $this->createTestPlayer('valid_num_player', 500.00);
        $player->bet_win_balance = 500.00;
        $player->non_withdrawable_balance = 0.00; // all withdrawable
        $player->save();

        WithdrawMethod::create([
            'name' => 'Rocket',
            'min_amount' => 100,
            'max_amount' => 25000,
            'charge_percentage' => 0,
            'charge_fixed' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($player, 'player');

        // 12-digit Rocket account number
        $response = $this->post(route('withdraw.store'), [
            'payment_method' => 'Rocket',
            'account_number' => '017123456789',
            'amount' => 200.00,
        ]);

        dump($response->getSession()->all());
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('withdrawal_requests', [
            'player_id' => $player->id,
            'account_number' => '017123456789',
            'amount' => 200.00,
        ]);
    }

    /**
     * Scenario 15: Skip turnover flag allows full balance withdrawal.
     */
    public function test_skip_turnover_allows_full_balance_withdrawal(): void
    {
        $player = $this->createTestPlayer('vip_player', 500.00);
        $player->non_withdrawable_balance = 500.00;
        $player->skip_turnover = true;
        $player->save();

        $this->assertEquals(500.00, $player->getWithdrawableBalance());
        $this->assertTrue($player->canWithdraw(500.00));
    }
}
