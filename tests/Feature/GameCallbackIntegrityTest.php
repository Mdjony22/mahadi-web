<?php

namespace Tests\Feature;

use App\Models\BetRecord;
use App\Models\Player;
use App\Models\ProviderTransaction;
use App\Models\Setting;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Regression tests for the 2026-12-12 audit findings C-2 / C-3 / C-3b (game wallet callback).
 */
class GameCallbackIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('game_provider_api_token', 'testtoken0000000000000000000000a');
        Setting::set('game_provider_api_secret', 'testsecret000000000000000000000b');
        Setting::set('game_provider_api_enabled', '1');
    }

    private function player(string $username, float $balance): Player
    {
        static $n = 5000;
        $n++;
        return Player::create([
            'name' => $username,
            'username' => $username,
            'phone' => '01812' . str_pad((string) $n, 6, '0', STR_PAD_LEFT),
            'password' => Hash::make('secret123'),
            'balance' => $balance,
            'status' => 'active',
        ]);
    }

    private function cb(Player $p, array $data): array
    {
        return SoftApiService::processBetCallback(array_merge(['member_account' => (string) $p->id, 'game_uid' => 'g1'], $data));
    }

    public function test_retried_win_matched_by_round_is_not_credited_twice(): void
    {
        $p = $this->player('cb_win_retry', 1000);
        $this->cb($p, ['action' => 'bet', 'bet_amount' => 100, 'serial_number' => 'B-1', 'game_round' => 'R-1']);
        $this->cb($p, ['action' => 'win', 'win_amount' => 300, 'serial_number' => 'W-1', 'game_round' => 'R-1']);
        $this->assertEquals(1200.00, (float) $p->fresh()->balance);

        // Provider retries the same win (same serial)
        $res = $this->cb($p, ['action' => 'win', 'win_amount' => 300, 'serial_number' => 'W-1', 'game_round' => 'R-1']);
        $this->assertTrue($res['success']);
        $this->assertEquals(1200.00, (float) $res['balance']);
        $this->assertEquals(1200.00, (float) $p->fresh()->balance);
        $this->assertEquals(2, ProviderTransaction::where('player_id', $p->id)->count());
    }

    public function test_refund_for_unknown_bet_is_not_credited_and_flagged(): void
    {
        $p = $this->player('cb_refund_unknown', 500);
        $res = $this->cb($p, ['action' => 'cancel', 'refund_amount' => 200, 'serial_number' => 'C-404', 'game_round' => 'R-404']);
        $this->assertTrue($res['success']);
        $this->assertEquals(500.00, (float) $p->fresh()->balance);
        $this->assertEquals(1, ProviderTransaction::where('player_id', $p->id)->where('status', ProviderTransaction::STATUS_REVIEW)->count());

        // A retry of that refund stays uncredited
        $this->cb($p, ['action' => 'cancel', 'refund_amount' => 200, 'serial_number' => 'C-404', 'game_round' => 'R-404']);
        $this->assertEquals(500.00, (float) $p->fresh()->balance);
    }

    public function test_refund_for_bet_rejected_for_insufficient_balance_is_not_credited(): void
    {
        $p = $this->player('cb_refund_rejected', 50);
        $bet = $this->cb($p, ['action' => 'bet', 'bet_amount' => 100, 'serial_number' => 'B-REJ', 'game_round' => 'R-REJ']);
        $this->assertFalse($bet['success']);
        $this->cb($p, ['action' => 'cancel', 'refund_amount' => 100, 'original_serial_number' => 'B-REJ', 'serial_number' => 'C-REJ', 'game_round' => 'R-REJ']);
        $this->assertEquals(50.00, (float) $p->fresh()->balance);
    }

    public function test_refund_is_capped_at_debited_amount_and_idempotent(): void
    {
        $p = $this->player('cb_refund_cap', 1000);
        $this->cb($p, ['action' => 'bet', 'bet_amount' => 100, 'serial_number' => 'B-CAP', 'game_round' => 'R-CAP']);
        $this->cb($p, ['action' => 'cancel', 'refund_amount' => 999, 'original_serial_number' => 'B-CAP', 'serial_number' => 'C-CAP']);
        $this->assertEquals(1000.00, (float) $p->fresh()->balance);
        $this->cb($p, ['action' => 'cancel', 'refund_amount' => 999, 'original_serial_number' => 'B-CAP', 'serial_number' => 'C-CAP-2']);
        $this->assertEquals(1000.00, (float) $p->fresh()->balance);
    }

    public function test_rollback_of_a_won_bet_reverses_the_win(): void
    {
        $p = $this->player('cb_rollback_win', 1000);
        $this->cb($p, ['bet_amount' => 100, 'win_amount' => 250, 'serial_number' => 'BW-1', 'game_round' => 'R-BW']);
        $this->assertEquals(1150.00, (float) $p->fresh()->balance);

        $this->cb($p, ['action' => 'rollback', 'refund_amount' => 100, 'original_serial_number' => 'BW-1', 'serial_number' => 'RB-1']);
        // Stake (100) returned, win (250) taken back => back to the starting 1000
        $this->assertEquals(1000.00, (float) $p->fresh()->balance);
        $this->assertEquals('refunded', BetRecord::where('serial_number', 'BW-1')->value('status'));
    }

    public function test_win_after_zero_settle_attaches_to_the_same_bet(): void
    {
        $p = $this->player('cb_zero_settle', 1000);
        $this->cb($p, ['action' => 'bet', 'bet_amount' => 100, 'serial_number' => 'B-ZS', 'game_round' => 'R-ZS']);
        $this->cb($p, ['action' => 'settle', 'bet_amount' => 0, 'win_amount' => 0, 'serial_number' => 'S-ZS', 'game_round' => 'R-ZS']);
        $this->assertEquals('loss', BetRecord::where('serial_number', 'B-ZS')->value('status'));

        $this->cb($p, ['action' => 'win', 'win_amount' => 400, 'serial_number' => 'W-ZS', 'game_round' => 'R-ZS']);
        $this->assertEquals(1300.00, (float) $p->fresh()->balance);
        $bet = BetRecord::where('serial_number', 'B-ZS')->first();
        $this->assertEquals('win', $bet->status);
        $this->assertEquals(400.00, (float) $bet->win_amount);
        $this->assertEquals(1, BetRecord::where('player_id', $p->id)->count());
    }

    public function test_combined_bet_and_win_in_a_reused_round_debits_its_own_bet(): void
    {
        $p = $this->player('cb_reused_round', 1000);
        $this->cb($p, ['action' => 'bet', 'bet_amount' => 100, 'serial_number' => 'B-RR', 'game_round' => 'R-RR']);
        $this->cb($p, ['action' => 'settle', 'bet_amount' => 0, 'win_amount' => 0, 'serial_number' => 'S-RR', 'game_round' => 'R-RR']);
        // 900 now. A new combined spin in the same round: bet 10, win 30 => net +20
        $this->cb($p, ['action' => 'settle', 'bet_amount' => 10, 'win_amount' => 30, 'serial_number' => 'C-RR', 'game_round' => 'R-RR']);
        $this->assertEquals(920.00, (float) $p->fresh()->balance);
    }

    public function test_every_applied_event_is_in_the_provider_ledger_with_balances(): void
    {
        $p = $this->player('cb_ledger', 1000);
        $this->cb($p, ['action' => 'bet', 'bet_amount' => 100, 'serial_number' => 'L-1', 'game_round' => 'R-L']);
        $this->cb($p, ['action' => 'win', 'win_amount' => 50, 'serial_number' => 'L-2', 'game_round' => 'R-L']);

        $rows = ProviderTransaction::where('player_id', $p->id)->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertEquals([1000.00, 900.00, -100.00], [(float) $rows[0]->balance_before, (float) $rows[0]->balance_after, (float) $rows[0]->net_change]);
        $this->assertEquals([900.00, 950.00, 50.00], [(float) $rows[1]->balance_before, (float) $rows[1]->balance_after, (float) $rows[1]->net_change]);
    }
}
