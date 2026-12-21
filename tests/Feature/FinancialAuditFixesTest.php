<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\DepositMethod;
use App\Models\Player;
use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WithdrawMethod;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FinancialAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_softapi_rejects_negative_win_amount_without_debiting_balance(): void
    {
        $player = Player::create([
            'name' => 'Neg Win Player',
            'username' => 'negwinplayer',
            'phone' => '01711000001',
            'password' => Hash::make('password123'),
            'balance' => 500.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $res = SoftApiService::handleCallback(Request::create('/api/callback?token=' . SoftApiService::getCallbackToken(), 'POST', [
            'action' => 'win',
            'member_account' => 'negwinplayer',
            'game_uid' => 'TESTGAME1',
            'bet_amount' => 0,
            'win_amount' => -200,
            'serial_number' => 'SN-NEG-WIN-1',
        ]));

        $this->assertFalse($res['success']);
        $this->assertSame(400, $res['http_code']);
        $this->assertSame(500.00, (float) $player->fresh()->balance);
    }

    public function test_softapi_combined_bet_action_with_positive_win_updates_balance_accurately(): void
    {
        $player = Player::create([
            'name' => 'Combined Bet Player',
            'username' => 'combbetplayer',
            'phone' => '01711000002',
            'password' => Hash::make('password123'),
            'balance' => 500.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $res = SoftApiService::handleCallback(Request::create('/api/callback?token=' . SoftApiService::getCallbackToken(), 'POST', [
            'action' => 'bet',
            'member_account' => 'combbetplayer',
            'game_uid' => 'TESTGAME2',
            'bet_amount' => 100,
            'win_amount' => 250,
            'serial_number' => 'SN-COMB-BET-1',
        ]));

        $this->assertTrue($res['success']);
        $this->assertSame(650.00, (float) $player->fresh()->balance);

        // Zero-balance player cannot place a combined push bet (bet=100, win=100)
        $player->update(['balance' => 0.00]);
        $zeroRes = SoftApiService::handleCallback(Request::create('/api/callback?token=' . SoftApiService::getCallbackToken(), 'POST', [
            'action' => 'bet',
            'member_account' => 'combbetplayer',
            'game_uid' => 'TESTGAME2',
            'bet_amount' => 100,
            'win_amount' => 100,
            'serial_number' => 'SN-COMB-ZERO-1',
        ]));
        $this->assertFalse($zeroRes['success']);
        $this->assertSame(0.00, (float) $player->fresh()->balance);
    }

    public function test_unlimited_voucher_remains_active_after_first_claim(): void
    {
        $p1 = Player::create([
            'name' => 'Voucher P1',
            'username' => 'voucherp1',
            'phone' => '01711000003',
            'password' => Hash::make('password123'),
            'balance' => 100.00,
            'total_deposited' => 500.00,
            'status' => 'active',
            'is_active' => true,
        ]);
        $p2 = Player::create([
            'name' => 'Voucher P2',
            'username' => 'voucherp2',
            'phone' => '01711000004',
            'password' => Hash::make('password123'),
            'balance' => 100.00,
            'total_deposited' => 500.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $voucher = Voucher::create([
            'code' => 'UNLIM100',
            'title' => 'Unlimited Promo',
            'amount' => 50.00,
            'max_claims' => 0,
            'claims_count' => 0,
            'is_active' => true,
            'is_redeemed' => false,
            'allow_without_deposit' => true,
        ]);

        $this->actingAs($p1, 'player')->postJson(route('profile.voucher.claim'), ['voucher_code' => 'UNLIM100'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $voucher->refresh();
        $this->assertTrue((bool) $voucher->is_active);
        $this->assertFalse((bool) $voucher->is_redeemed);

        $this->actingAs($p2, 'player')->postJson(route('profile.voucher.claim'), ['voucher_code' => 'UNLIM100'])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_manual_withdraw_rejects_when_charge_exceeds_amount(): void
    {
        $player = Player::create([
            'name' => 'WD Charge Player',
            'username' => 'wdchargeplayer',
            'phone' => '01711000005',
            'phone_verified_at' => now(),
            'password' => Hash::make('password123'),
            'balance' => 500.00,
            'bet_win_balance' => 500.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        WithdrawMethod::create([
            'name' => 'bKash',
            'min_amount' => 10,
            'max_amount' => 1000,
            'charge_percentage' => 0,
            'charge_fixed' => 50,
            'is_active' => true,
        ]);

        $this->actingAs($player, 'player')->post(route('withdraw.store'), [
            'payment_method' => 'bKash',
            'account_number' => '01711000005',
            'amount' => 50,
        ])->assertSessionHas('error');

        $this->assertSame(500.00, (float) $player->fresh()->balance);
    }

    public function test_api_deposit_enforces_active_method_and_min_max_limits(): void
    {
        $user = User::create([
            'name' => 'Dep Limit Player',
            'username' => 'deplimitplayer',
            'phone' => '01711000006',
            'password' => Hash::make('password123'),
            'user_type' => 'player',
            'status' => 'active',
            'is_active' => true,
        ]);

        $method = DepositMethod::create([
            'name' => 'Nagad',
            'account_number' => '01700000009',
            'min_amount' => 200,
            'max_amount' => 5000,
            'charge_percentage' => 0,
            'charge_fixed' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'player')->postJson(route('api.player.deposit.submit'), [
            'deposit_method_id' => $method->id,
            'amount' => 50,
            'transaction_id' => 'TRXMINCHECK1',
        ])->assertStatus(422);

        $method->update(['is_active' => false]);
        $this->actingAs($user, 'player')->postJson(route('api.player.deposit.submit'), [
            'deposit_method_id' => $method->id,
            'amount' => 500,
            'transaction_id' => 'TRXINACTIVE1',
        ])->assertStatus(422);
    }

    public function test_agent_zero_commission_rate_is_respected(): void
    {
        Setting::set('agent_topup_commission_rate', '5.0');

        $agent = Agent::create([
            'name' => 'Zero Comm Agent',
            'username' => 'zerocommagent',
            'phone' => '01711000007',
            'code' => 'ZERO01',
            'password' => Hash::make('password123'),
            'balance' => 1000.00,
            'commission_balance' => 0.00,
            'commission_rate' => 0.00,
            'status' => 'active',
        ]);

        $player = Player::create([
            'name' => 'Agent Target Player',
            'username' => 'agenttargetp1',
            'phone' => '01711000008',
            'password' => Hash::make('password123'),
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->actingAs($agent, 'agent')->post(route('agent.transaction'), [
            'target_user' => 'agenttargetp1',
            'type' => 'deposit',
            'amount' => 200,
        ])->assertRedirect();

        $agent->refresh();
        $this->assertSame(800.00, (float) $agent->balance);
        $this->assertSame(0.00, (float) $agent->commission_balance);
        $this->assertSame(200.00, (float) $player->fresh()->balance);
    }
}
