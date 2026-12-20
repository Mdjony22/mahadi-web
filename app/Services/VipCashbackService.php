<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BetRecord;
use App\Models\Player;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\VipCashbackClaim;
use App\Models\VipCashbackBetRecord;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class VipCashbackService
{
    /**
     * Check if the VIP Cashback system is globally enabled.
     */
    public function isEnabled(): bool
    {
        return Setting::get('vip_cashback_enabled', '1') === '1';
    }

    /**
     * Get the configured cashback percentage (default 1.00%, bounded 0.00% - 50.00%).
     */
    public function getCashbackPercentage(): float
    {
        $val = (float) Setting::get('vip_cashback_percentage', '1.00');
        return max(0.00, min(50.00, round($val, 2)));
    }

    /**
     * Get the minimum allowable claim amount in BDT (default 1.00 BDT).
     */
    public function getMinClaim(): float
    {
        $val = (float) Setting::get('vip_cashback_min_claim', '1.00');
        return max(0.01, round($val, 2));
    }

    /**
     * Get the turnover requirement multiplier for credited cashback (default 1.0x).
     */
    public function getTurnoverMultiplier(): float
    {
        $val = (float) Setting::get('vip_cashback_turnover_multiplier', '1.0');
        return max(0.0, round($val, 2));
    }

    /**
     * Base query for qualifying, settled bets belonging to the player.
     * Excludes pending, open, unsettled, cancelled, voided, refunded, or rejected bets.
     */
    public function getEligibleBetsBaseQuery(Player $player): Builder
    {
        $playerId = $player->id;
        $userId = $player->user_id ?? $player->id;

        return BetRecord::query()
            ->where(function ($q) use ($playerId, $userId) {
                $q->where('player_id', $playerId);
                if ($userId) {
                    $q->orWhere('user_id', $userId);
                }
            })
            ->where('amount', '>', 0)
            ->whereNotIn(DB::raw('LOWER(status)'), [
                'pending', 'open', 'unsettled', 'cancelled', 'canceled',
                'void', 'voided', 'refund', 'refunded', 'rejected', 'failed'
            ])
            ->where(function ($q) {
                $q->whereIn(DB::raw('LOWER(status)'), ['win', 'loss', 'lose', 'won', 'settled', 'completed'])
                  ->orWhereNotNull('win_amount');
            });
    }

    /**
     * Unclaimed eligible bets query (excluding any bet already claimed in vip_cashback_bet_records).
     */
    public function getUnclaimedEligibleBetsQuery(Player $player): Builder
    {
        return $this->getEligibleBetsBaseQuery($player)
            ->whereNotIn('id', function ($sub) {
                $sub->select('bet_record_id')
                    ->from('vip_cashback_bet_records');
            });
    }

    /**
     * Get detailed summary for player profile VIP Cashback section.
     */
    public function getPlayerSummary(Player $player): array
    {
        $enabled = $this->isEnabled();
        $rate = $this->getCashbackPercentage();
        $minClaim = $this->getMinClaim();

        // Total eligible bets historical
        $totalEligibleBet = (float) $this->getEligibleBetsBaseQuery($player)->sum('amount');

        // Unclaimed eligible bets
        $unclaimedQuery = $this->getUnclaimedEligibleBetsQuery($player);
        $unclaimedBetAmount = (float) $unclaimedQuery->sum('amount');
        $unclaimedBetsCount = (int) $unclaimedQuery->count();

        // Calculate available cashback using exact formula
        $availableCashback = round(($unclaimedBetAmount * $rate) / 100, 2);

        // Previously claimed cashback from completed claims
        $previouslyClaimed = (float) VipCashbackClaim::where('player_id', $player->id)
            ->where('status', 'completed')
            ->sum('claim_amount');

        // Total cashback earned = claimed + currently available
        $totalEarned = round($previouslyClaimed + $availableCashback, 2);

        // Recent claims history
        $claimsHistory = VipCashbackClaim::where('player_id', $player->id)
            ->where('status', 'completed')
            ->orderByDesc('id')
            ->take(20)
            ->get()
            ->map(function ($claim) {
                return [
                    'id' => $claim->id,
                    'reference' => $claim->claim_reference,
                    'amount' => (float) $claim->claim_amount,
                    'rate' => (float) $claim->cashback_rate,
                    'bet_amount' => (float) $claim->total_bet_amount,
                    'bets_count' => (int) $claim->bets_count,
                    'created_at' => $claim->created_at ? $claim->created_at->toIso8601String() : null,
                    'date_formatted' => $claim->created_at ? $claim->created_at->format('d M Y, h:i A') : '',
                ];
            });

        $canClaim = $enabled && ($availableCashback >= $minClaim) && ($unclaimedBetsCount > 0);

        return [
            'is_enabled' => $enabled,
            'cashback_percentage' => $rate,
            'min_claim_amount' => $minClaim,
            'total_eligible_bet' => round($totalEligibleBet, 2),
            'unclaimed_eligible_bet' => round($unclaimedBetAmount, 2),
            'unclaimed_bets_count' => $unclaimedBetsCount,
            'available_cashback' => $availableCashback,
            'previously_claimed_cashback' => round($previouslyClaimed, 2),
            'total_cashback_earned' => $totalEarned,
            'can_claim' => $canClaim,
            'claims_history' => $claimsHistory,
        ];
    }

    /**
     * Atomically claim available VIP Cashback for a player.
     * Strictly protected against race conditions, duplicate claims, and concurrent requests.
     */
    public function claimCashback(Player $player, ?string $ip = null): array
    {
        if (!$this->isEnabled()) {
            throw new \DomainException('VIP Cashback is currently disabled by administrator.', 422);
        }

        return DB::transaction(function () use ($player, $ip) {
            // 1. Lock the player record to serialize financial mutations
            /** @var Player $lockedPlayer */
            $lockedPlayer = Player::where('id', $player->id)->lockForUpdate()->firstOrFail();

            $rate = $this->getCashbackPercentage();
            $minClaim = $this->getMinClaim();
            $multiplier = $this->getTurnoverMultiplier();

            if ($rate <= 0) {
                throw new \DomainException('Cashback percentage is set to 0%. No cashback can be accrued.', 422);
            }

            // 2. Query and lock all currently unclaimed eligible bets
            $unclaimedBets = $this->getUnclaimedEligibleBetsQuery($lockedPlayer)
                ->lockForUpdate()
                ->get();

            if ($unclaimedBets->isEmpty()) {
                throw new \DomainException('No eligible unclaimed bets found for cashback.', 422);
            }

            $totalBetAmount = round((float) $unclaimedBets->sum('amount'), 2);
            $cashbackAmount = round(($totalBetAmount * $rate) / 100, 2);

            if ($cashbackAmount < $minClaim) {
                throw new \DomainException("Available cashback ({$cashbackAmount} BDT) does not meet the minimum claim threshold ({$minClaim} BDT).", 422);
            }

            // 3. Generate authoritative unique claim reference
            $claimRef = 'VCB-' . strtoupper(Str::random(8)) . '-' . $lockedPlayer->id . '-' . time();

            // 4. Update player balance atomically
            $oldBalance = (float) $lockedPlayer->balance;
            $newBalance = round($oldBalance + $cashbackAmount, 2);
            $lockedPlayer->balance = $newBalance;

            // Apply turnover requirement via project's native non_withdrawable_balance
            $turnoverToAdd = round($cashbackAmount * $multiplier, 2);
            if ($turnoverToAdd > 0) {
                // addNonWithdrawableFunds() records the credited cashback (derived from balance); the multiplier's
                // extra wagering on top of the credit is added explicitly (audit 2026-12-12 review fix).
                $lockedPlayer->addNonWithdrawableFunds($cashbackAmount);
                $lockedPlayer->required_turnover = round((float) $lockedPlayer->required_turnover + max(0.0, $turnoverToAdd - $cashbackAmount), 2);
            }
            $lockedPlayer->save();

            // 5. Synchronize separate Wallets table if present in database
            if (Schema::hasTable('wallets')) {
                $wallet = Wallet::where('user_id', $lockedPlayer->id)->lockForUpdate()->first();
                if ($wallet) {
                    $wallet->balance = round((float) $wallet->balance + $cashbackAmount, 2);
                    if ($turnoverToAdd > 0) {
                        $wallet->non_withdrawable_balance = round(((float) ($wallet->non_withdrawable_balance ?? 0.00)) + $turnoverToAdd, 2);
                        $wallet->required_turnover = $wallet->non_withdrawable_balance;
                    }
                    $wallet->save();
                }
            }

            // 6. Record authoritative financial transaction ledger entry
            $transaction = Transaction::create([
                'user_id' => $lockedPlayer->user_id ?? $lockedPlayer->id,
                'player_id' => $lockedPlayer->id,
                'type' => 'cashback',
                'amount' => $cashbackAmount,
                'balance_after' => $newBalance,
                'description' => "VIP Cashback Reward ({$rate}% on {$totalBetAmount} BDT eligible bets)",
                'reference_id' => $claimRef,
                'status' => 'completed',
            ]);

            // 7. Record the VIP Cashback Claim entry
            $claim = VipCashbackClaim::create([
                'player_id' => $lockedPlayer->id,
                'user_id' => $lockedPlayer->user_id ?? $lockedPlayer->id,
                'claim_reference' => $claimRef,
                'claim_amount' => $cashbackAmount,
                'cashback_rate' => $rate,
                'total_bet_amount' => $totalBetAmount,
                'bets_count' => $unclaimedBets->count(),
                'transaction_id' => $transaction->id,
                'status' => 'completed',
                'ip_address' => $ip,
                'notes' => "Claimed {$cashbackAmount} BDT at {$rate}% rate",
            ]);

            // 8. Associate all claimed bets into vip_cashback_bet_records
            // DB Unique constraint on bet_record_id provides absolute duplicate-prevention guarantee
            $now = now();
            $betRecordsToInsert = [];
            foreach ($unclaimedBets as $bet) {
                $betAmount = (float) $bet->amount;
                $betCb = round(($betAmount * $rate) / 100, 2);
                $betRecordsToInsert[] = [
                    'claim_id' => $claim->id,
                    'player_id' => $lockedPlayer->id,
                    'bet_record_id' => $bet->id,
                    'bet_id' => $bet->bet_id,
                    'bet_amount' => $betAmount,
                    'cashback_amount' => $betCb,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($betRecordsToInsert, 250) as $chunk) {
                VipCashbackBetRecord::insert($chunk);
            }

            return [
                'success' => true,
                'claim_reference' => $claimRef,
                'claimed_amount' => $cashbackAmount,
                'cashback_rate' => $rate,
                'total_bet_amount' => $totalBetAmount,
                'bets_count' => $unclaimedBets->count(),
                'new_balance' => $newBalance,
                'message' => "Successfully claimed {$cashbackAmount} BDT VIP Cashback!",
            ];
        });
    }

    /**
     * Update VIP Cashback administration configuration.
     */
    public function updateSettings(array $data, ?int $adminId = null, ?string $adminName = null): array
    {
        $enabled = isset($data['vip_cashback_enabled']) ? ($data['vip_cashback_enabled'] ? '1' : '0') : Setting::get('vip_cashback_enabled', '1');
        
        $percentage = isset($data['vip_cashback_percentage']) 
            ? max(0.00, min(50.00, round((float) $data['vip_cashback_percentage'], 2))) 
            : (float) Setting::get('vip_cashback_percentage', '1.00');

        $minClaim = isset($data['vip_cashback_min_claim'])
            ? max(0.01, round((float) $data['vip_cashback_min_claim'], 2))
            : (float) Setting::get('vip_cashback_min_claim', '1.00');

        $turnoverMultiplier = isset($data['vip_cashback_turnover_multiplier'])
            ? max(0.0, round((float) $data['vip_cashback_turnover_multiplier'], 2))
            : (float) Setting::get('vip_cashback_turnover_multiplier', '1.0');

        Setting::set('vip_cashback_enabled', (string) $enabled);
        Setting::set('vip_cashback_percentage', number_format($percentage, 2, '.', ''));
        Setting::set('vip_cashback_min_claim', number_format($minClaim, 2, '.', ''));
        Setting::set('vip_cashback_turnover_multiplier', number_format($turnoverMultiplier, 2, '.', ''));

        // Activity log
        if (class_exists(ActivityLog::class)) {
            ActivityLog::log(
                'VIP Cashback Settings Updated',
                "Admin updated VIP Cashback settings: Enabled={$enabled}, Rate={$percentage}%, MinClaim={$minClaim} BDT, TurnoverMultiplier={$turnoverMultiplier}x",
                'admin',
                $adminId,
                $adminName ?? 'Admin'
            );
        }

        return [
            'vip_cashback_enabled' => $enabled === '1',
            'vip_cashback_percentage' => $percentage,
            'vip_cashback_min_claim' => $minClaim,
            'vip_cashback_turnover_multiplier' => $turnoverMultiplier,
        ];
    }
}
