<?php

namespace App\Services;

use App\Models\FreeSpinReward;
use App\Models\Player;
use App\Models\PlayerFreeSpin;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Models\Wallet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FreeSpinService
{
    /**
     * Check if Daily Free Spin system is globally enabled.
     */
    public function isEnabled(): bool
    {
        $enabled = Setting::get('free_spin_enabled', '1');
        return filter_var($enabled, FILTER_VALIDATE_BOOLEAN) || $enabled === '1' || $enabled === 1;
    }

    /**
     * Get floating popup visibility duration in seconds.
     */
    public function getPopupDuration(): int
    {
        $duration = (int) Setting::get('free_spin_popup_duration', 90);
        return max(15, min(600, $duration)); // safe bounds between 15s and 10m
    }

    /**
     * Get floating popup reappearance interval in seconds.
     */
    public function getPopupInterval(): int
    {
        $interval = (int) Setting::get('free_spin_popup_interval', 600);
        return max(60, min(86400, $interval)); // safe bounds between 1m and 24h
    }

    /**
     * Get the authoritative calendar date for daily free spin in Bangladesh standard time.
     */
    public function getTodayDate(): string
    {
        return now('Asia/Dhaka')->toDateString();
    }

    /**
     * Check if player has made at least one approved deposit or balance recharge.
     */
    public function hasEverDeposited(Player $player): bool
    {
        if ((float) ($player->total_deposited ?? 0) > 0) {
            return true;
        }

        $hasApprovedDeposit = \App\Models\DepositRequest::where(function ($q) use ($player) {
            $q->where('user_id', $player->id);
            if (\Illuminate\Support\Facades\Schema::hasColumn('deposit_requests', 'player_id')) {
                $q->orWhere('player_id', $player->id);
            }
        })->where('status', 'approved')->exists();

        if ($hasApprovedDeposit) {
            return true;
        }

        $hasDepositTransaction = Transaction::where(function ($q) use ($player) {
            $q->where('user_id', $player->id);
            if (\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'player_id')) {
                $q->orWhere('player_id', $player->id);
            }
        })->whereIn('type', ['deposit', 'gateway_deposit', 'agent_deposit', 'agent_credit', 'topup'])
          ->whereIn('status', ['approved', 'completed', 'success'])
          ->exists();

        return $hasDepositTransaction;
    }

    /**
     * Check player's daily free spin eligibility.
     */
    public function checkEligibility(?Player $player): array
    {
        $enabled = $this->isEnabled();
        $today = $this->getTodayDate();

        if (!$player) {
            return [
                'enabled' => $enabled,
                'eligible' => false,
                'can_spin' => false,
                'has_deposited' => false,
                'requires_deposit' => true,
                'reason' => 'unauthenticated',
                'today_date' => $today,
                'popup_config' => [
                    'duration_seconds' => $this->getPopupDuration(),
                    'interval_seconds' => $this->getPopupInterval(),
                ],
                'rewards' => [],
            ];
        }

        if (!$enabled) {
            return [
                'enabled' => false,
                'eligible' => false,
                'can_spin' => false,
                'has_deposited' => false,
                'requires_deposit' => true,
                'reason' => 'disabled',
                'today_date' => $today,
                'popup_config' => [
                    'duration_seconds' => $this->getPopupDuration(),
                    'interval_seconds' => $this->getPopupInterval(),
                ],
                'rewards' => [],
            ];
        }

        $activeRewards = FreeSpinReward::active()->get();

        // Check deposit requirement: New players who never deposited cannot spin, but can view
        $requiresDeposit = Setting::get('free_spin_requires_deposit', '1') === '1';
        $hasDeposited = $this->hasEverDeposited($player);

        if ($requiresDeposit && !$hasDeposited) {
            return [
                'enabled' => true,
                'eligible' => false,
                'can_spin' => false,
                'has_deposited' => false,
                'requires_deposit' => true,
                'reason' => 'no_deposit',
                'message' => 'ফ্রি স্পিন সুবিধাটি উপভোগ করতে অনুগ্রহ করে প্রথমে ডিপোজিট সম্পন্ন করুন।',
                'today_date' => $today,
                'popup_config' => [
                    'duration_seconds' => $this->getPopupDuration(),
                    'interval_seconds' => $this->getPopupInterval(),
                ],
                'rewards' => $this->formatRewardsForClient($activeRewards),
            ];
        }

        // Check if player has already completed today's spin in Asia/Dhaka
        $todaySpin = PlayerFreeSpin::where('player_id', $player->id)
            ->whereDate('spin_date', $today)
            ->where('status', 'completed')
            ->first();

        if ($todaySpin) {
            $nextAvailableAt = now('Asia/Dhaka')->addDay()->startOfDay()->toIso8601String();

            return [
                'enabled' => true,
                'eligible' => false,
                'can_spin' => false,
                'has_deposited' => true,
                'requires_deposit' => $requiresDeposit,
                'reason' => 'already_spun_today',
                'today_date' => $today,
                'completed_at' => $todaySpin->created_at?->toIso8601String(),
                'next_available_at' => $nextAvailableAt,
                'last_reward' => [
                    'id' => $todaySpin->reward_id,
                    'type' => $todaySpin->reward_type,
                    'amount' => (float) $todaySpin->reward_amount,
                ],
                'popup_config' => [
                    'duration_seconds' => $this->getPopupDuration(),
                    'interval_seconds' => $this->getPopupInterval(),
                ],
                'rewards' => $this->formatRewardsForClient($activeRewards),
            ];
        }

        return [
            'enabled' => true,
            'eligible' => true,
            'can_spin' => true,
            'has_deposited' => true,
            'requires_deposit' => $requiresDeposit,
            'reason' => 'eligible',
            'today_date' => $today,
            'popup_config' => [
                'duration_seconds' => $this->getPopupDuration(),
                'interval_seconds' => $this->getPopupInterval(),
            ],
            'rewards' => $this->formatRewardsForClient($activeRewards),
        ];
    }

    /**
     * Format active rewards for client wheel presentation.
     */
    public function formatRewardsForClient(Collection $rewards): array
    {
        return $rewards->map(function (FreeSpinReward $reward, int $index) {
            return [
                'id' => $reward->id,
                'index' => $index,
                'name' => $reward->name,
                'label' => $reward->label,
                'reward_type' => $reward->reward_type,
                'amount' => (float) $reward->amount,
                'bg_color' => $reward->bg_color ?: '#d97706',
                'text_color' => $reward->text_color ?: '#ffffff',
                'icon' => $reward->icon ?: 'gift',
            ];
        })->values()->toArray();
    }

    /**
     * Execute Authoritative Server-Side Free Spin.
     * Guaranteed single spin per calendar day with DB transactions and row locking.
     */
    public function executeSpin(Player $player, ?string $ip = null, ?string $userAgent = null): array
    {
        if (!$this->isEnabled()) {
            throw new \DomainException('Daily Free Spin feature is currently disabled.', 403);
        }

        $today = $this->getTodayDate();

        return DB::transaction(function () use ($player, $today, $ip, $userAgent) {
            // 1. Lock the player record for update to prevent concurrent race conditions
            $lockedPlayer = Player::where('id', $player->id)->lockForUpdate()->first();
            if (!$lockedPlayer) {
                throw new \DomainException('Player account not found.', 404);
            }

            // 2. Strict double-check under lock: has player spun today?
            $alreadySpun = PlayerFreeSpin::where('player_id', $lockedPlayer->id)
                ->whereDate('spin_date', $today)
                ->where('status', 'completed')
                ->lockForUpdate()
                ->first();

            if ($alreadySpun) {
                throw new \DomainException('You have already completed your free spin for today. Please return tomorrow!', 422);
            }

            // 3. Strict deposit verification: Player must have made at least one deposit
            $requiresDeposit = Setting::get('free_spin_requires_deposit', '1') === '1';
            if ($requiresDeposit && !$this->hasEverDeposited($lockedPlayer)) {
                throw new \DomainException('ফ্রি স্পিন সুবিধাটি উপভোগ করতে অনুগ্রহ করে প্রথমে ডিপোজিট সম্পন্ন করুন।', 403);
            }

            // 4. Load active rewards
            $rewards = FreeSpinReward::active()->get();
            if ($rewards->isEmpty()) {
                throw new \DomainException('No active rewards configured for Daily Free Spin.', 500);
            }

            $totalWeight = $rewards->sum('probability_weight');
            if ($totalWeight <= 0) {
                throw new \DomainException('Invalid reward probability configuration.', 500);
            }

            // 4. Secure server-side random reward selection
            $rand = random_int(1, (int) $totalWeight);
            $cumulative = 0;
            $winningReward = null;
            $winningIndex = 0;

            foreach ($rewards as $idx => $reward) {
                $cumulative += (int) $reward->probability_weight;
                if ($rand <= $cumulative) {
                    $winningReward = $reward;
                    $winningIndex = $idx;
                    break;
                }
            }

            if (!$winningReward) {
                $winningReward = $rewards->first();
                $winningIndex = 0;
            }

            // 5. Generate unique spin reference
            $spinReference = 'SPIN-' . strtoupper(Str::random(10)) . '-' . $lockedPlayer->id;
            $rewardType = $winningReward->reward_type;
            $rewardAmount = (float) $winningReward->amount;
            $voucher = null;
            $transaction = null;

            // 6. Process reward crediting according to type
            if ($rewardType === 'balance' && $rewardAmount > 0) {
                // A. Credit balance and register non-withdrawable funds for turnover rules
                $lockedPlayer->balance = round((float) $lockedPlayer->balance + $rewardAmount, 2);
                $lockedPlayer->addNonWithdrawableFunds($rewardAmount);
                $lockedPlayer->save();

                // B. Synchronize Wallet if table exists
                if (Schema::hasTable('wallets')) {
                    $wallet = Wallet::where('user_id', $lockedPlayer->id)->lockForUpdate()->first();
                    if ($wallet) {
                        $wallet->balance = round((float) $wallet->balance + $rewardAmount, 2);
                        $wallet->non_withdrawable_balance = round(((float) ($wallet->non_withdrawable_balance ?? 0.00)) + $rewardAmount, 2);
                        $wallet->required_turnover = $wallet->non_withdrawable_balance;
                        $wallet->save();
                    }
                }

                // C. Authoritative Transaction Record
                $transaction = Transaction::create([
                    'user_id' => $lockedPlayer->id,
                    'player_id' => $lockedPlayer->id,
                    'type' => 'bonus',
                    'amount' => $rewardAmount,
                    'balance_after' => $lockedPlayer->balance,
                    'description' => "Daily Free Spin Bonus: {$winningReward->label}",
                    'reference_id' => $spinReference,
                    'status' => 'completed',
                ]);
            } elseif ($rewardType === 'coupon' && $rewardAmount > 0) {
                // Generate a unique voucher assigned specifically to this player
                $code = 'SPIN' . strtoupper(Str::random(6));
                while (Voucher::where('code', $code)->exists()) {
                    $code = 'SPIN' . strtoupper(Str::random(6));
                }

                $voucher = Voucher::create([
                    'code' => $code,
                    'title' => "Daily Free Spin: {$winningReward->label}",
                    'amount' => $rewardAmount,
                    'assigned_player_id' => $lockedPlayer->id,
                    'min_turnover' => 0.00,
                    'max_claims' => 1,
                    'claims_count' => 0,
                    'is_active' => true,
                    'is_redeemed' => false,
                    'expires_at' => now('Asia/Dhaka')->addDays(7),
                ]);
            }

            // 7. Persist authoritative PlayerFreeSpin record
            try {
                $freeSpin = PlayerFreeSpin::create([
                    'player_id' => $lockedPlayer->id,
                    'spin_date' => $today,
                    'reward_id' => $winningReward->id,
                    'reward_type' => $rewardType,
                    'reward_amount' => $rewardAmount,
                    'voucher_id' => $voucher ? $voucher->id : null,
                    'transaction_id' => $transaction ? $transaction->id : null,
                    'status' => 'completed',
                    'reference_id' => $spinReference,
                    'ip_address' => $ip,
                    'user_agent' => $userAgent,
                ]);
            } catch (\Illuminate\Database\QueryException $e) {
                if (str_contains($e->getMessage(), 'unique_player_daily_free_spin') || str_contains($e->getMessage(), 'UNIQUE')) {
                    throw new \DomainException('You have already completed your free spin for today. Please return tomorrow!', 422);
                }
                throw $e;
            }

            return [
                'success' => true,
                'spin_id' => $freeSpin->id,
                'reward_id' => $winningReward->id,
                'reward_index' => $winningIndex, // Exactly lands the wheel on winning segment!
                'reward_name' => $winningReward->name,
                'reward_label' => $winningReward->label,
                'reward_type' => $rewardType,
                'reward_amount' => $rewardAmount,
                'voucher_code' => $voucher ? $voucher->code : null,
                'voucher_title' => $voucher ? $voucher->title : null,
                'voucher_expires_at' => $voucher ? $voucher->expires_at?->format('d M Y, h:i A') : null,
                'new_balance' => (float) $lockedPlayer->balance,
                'withdrawable_balance' => $lockedPlayer->getWithdrawableBalance(),
                'formatted_balance' => '৳ ' . number_format($lockedPlayer->balance, 2),
                'reference_id' => $spinReference,
                'next_available_at' => now('Asia/Dhaka')->addDay()->startOfDay()->toIso8601String(),
                'message' => $rewardType === 'empty'
                    ? 'Better luck tomorrow! Thank you for participating.'
                    : ($rewardType === 'balance'
                        ? "🎉 Congratulations! ৳" . number_format($rewardAmount, 2) . " has been added to your balance."
                        : "🎉 Congratulations! You won a voucher code: {$voucher->code}"),
            ];
        });
    }

    /**
     * Get player's assigned coupons/vouchers (both unused and redeemed).
     */
    public function getPlayerCoupons(Player $player): array
    {
        $vouchers = Voucher::where('assigned_player_id', $player->id)
            ->orderBy('id', 'desc')
            ->get();

        $active = [];
        $redeemed = [];

        foreach ($vouchers as $v) {
            $item = [
                'id' => $v->id,
                'code' => $v->code,
                'title' => $v->title,
                'amount' => (float) $v->amount,
                'formatted_amount' => '৳ ' . number_format($v->amount, 2),
                'is_active' => (bool) $v->is_active,
                'is_redeemed' => (bool) $v->is_redeemed,
                'is_expired' => $v->isExpired(),
                'expires_at' => $v->expires_at ? $v->expires_at->format('d M Y, h:i A') : null,
                'created_at' => $v->created_at ? $v->created_at->format('d M Y, h:i A') : null,
            ];

            if ($v->is_redeemed || $v->claims_count >= $v->max_claims) {
                $redeemed[] = $item;
            } else {
                $active[] = $item;
            }
        }

        return [
            'active' => $active,
            'redeemed' => $redeemed,
        ];
    }
}
