<?php

namespace App\Services;

use App\Models\BetRecord;
use App\Models\Player;
use App\Models\ReferralAccount;
use App\Models\ReferralCommission;
use App\Models\ReferralTransfer;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReferralCommissionService
{
    /**
     * Default commission rate percentage (e.g. 2.00%).
     */
    public const DEFAULT_COMMISSION_PERCENTAGE = 2.00;

    /**
     * Default minimum money transfer amount (BDT).
     */
    public const DEFAULT_MIN_TRANSFER = 50.00;

    /**
     * Default maximum money transfer amount (BDT).
     */
    public const DEFAULT_MAX_TRANSFER = 50000.00;

    /**
     * Get active configured commission percentage.
     */
    public function getCommissionPercentage(): float
    {
        $rate = Setting::get('referral_commission_rate', self::DEFAULT_COMMISSION_PERCENTAGE);
        return is_numeric($rate) && (float)$rate >= 0 ? (float)$rate : self::DEFAULT_COMMISSION_PERCENTAGE;
    }

    /**
     * Get active configured minimum transfer limit.
     */
    public function getMinTransferLimit(): float
    {
        $min = Setting::get('referral_min_transfer', self::DEFAULT_MIN_TRANSFER);
        return is_numeric($min) && (float)$min >= 0 ? (float)$min : self::DEFAULT_MIN_TRANSFER;
    }

    /**
     * Get active configured maximum transfer limit.
     */
    public function getMaxTransferLimit(): float
    {
        $max = Setting::get('referral_max_transfer', self::DEFAULT_MAX_TRANSFER);
        return is_numeric($max) && (float)$max > 0 ? (float)$max : self::DEFAULT_MAX_TRANSFER;
    }

    /**
     * Check if referral registration is enabled.
     */
    public function isRegistrationEnabled(): bool
    {
        $enabled = Setting::get('referral_registration_enabled', '1');
        return in_array((string)$enabled, ['1', 'true', 'yes'], true);
    }

    /**
     * Record referral commission on an eligible accepted bet.
     *
     * Commission amount = Eligible bet amount * Admin-configured percentage / 100.
     */
    public function recordBetCommission(BetRecord $betRecord): ?ReferralCommission
    {
        try {
            $betAmount = (float) ($betRecord->amount ?? $betRecord->bet_amount ?? 0);

            // Bets must have positive stake amount to earn commission
            if ($betAmount <= 0) {
                return null;
            }

            // Bet must not be cancelled, rejected, or refunded
            $invalidStatuses = ['cancelled', 'refunded', 'rejected', 'void', 'failed'];
            if (in_array(strtolower((string)$betRecord->status), $invalidStatuses, true)) {
                return null;
            }

            // Resolve player placing the bet (supporting both player_id and user_id)
            $player = $betRecord->player ?? Player::find($betRecord->player_id ?? $betRecord->user_id ?? 0);
            if (!$player || empty($player->referral_account_id)) {
                return null;
            }

            // Check if bet already has a commission recorded (idempotency guard)
            $existingCommission = ReferralCommission::where('bet_id', $betRecord->bet_id)->first();
            if ($existingCommission) {
                return $existingCommission;
            }

            // Retrieve commission percentage
            $commissionRate = $this->getCommissionPercentage();
            if ($commissionRate <= 0) {
                return null;
            }

            // Commission amount = Eligible bet amount * Admin-configured commission percentage / 100
            $commissionAmount = round(($betAmount * $commissionRate) / 100, 2);
            if ($commissionAmount <= 0) {
                return null;
            }

            return DB::transaction(function () use ($player, $betRecord, $betAmount, $commissionRate, $commissionAmount) {
                // Lock referral account row for concurrency safety
                $refAcc = ReferralAccount::where('id', $player->referral_account_id)
                    ->lockForUpdate()
                    ->first();

                if (!$refAcc || !$refAcc->isActive()) {
                    return null;
                }

                // Prevent self-referral attribution (safety invariant)
                if ($refAcc->player_id && (int)$refAcc->player_id === (int)$player->id) {
                    Log::warning("Self-referral commission blocked for referral_account {$refAcc->id} and player {$player->id}");
                    return null;
                }

                // Double-check existence inside transaction lock
                $alreadyExists = ReferralCommission::where('bet_id', $betRecord->bet_id)->lockForUpdate()->first();
                if ($alreadyExists) {
                    return $alreadyExists;
                }

                // Create immutable commission record
                $commission = ReferralCommission::create([
                    'referral_account_id' => $refAcc->id,
                    'player_id'           => $player->id,
                    'bet_record_id'       => $betRecord->id,
                    'bet_id'              => $betRecord->bet_id,
                    'game_name'           => $betRecord->game_name ?: 'Casino Game',
                    'bet_amount'          => $betAmount,
                    'commission_rate'     => $commissionRate,
                    'commission_amount'   => $commissionAmount,
                    'status'              => 'credited',
                ]);

                // Update referral account balances
                $refAcc->balance = round((float)$refAcc->balance + $commissionAmount, 2);
                $refAcc->total_earned = round((float)$refAcc->total_earned + $commissionAmount, 2);
                $refAcc->save();

                return $commission;
            });
        } catch (\Throwable $e) {
            Log::error('Error recording referral bet commission: ' . $e->getMessage(), [
                'bet_id'        => $betRecord->bet_id ?? null,
                'bet_record_id' => $betRecord->id ?? null,
                'exception'     => $e,
            ]);
            return null;
        }
    }

    /**
     * Reverse commission if a previously credited bet is cancelled or refunded.
     */
    public function reverseBetCommission(string $betId, string $reason = 'Bet cancelled'): ?ReferralCommission
    {
        try {
            return DB::transaction(function () use ($betId, $reason) {
                // Lock commission record
                $commission = ReferralCommission::where('bet_id', $betId)
                    ->where('status', 'credited')
                    ->lockForUpdate()
                    ->first();

                if (!$commission) {
                    // Already reversed or never credited
                    return null;
                }

                // Lock referral account
                $refAcc = ReferralAccount::where('id', $commission->referral_account_id)
                    ->lockForUpdate()
                    ->first();

                if ($refAcc) {
                    $commissionAmount = (float) $commission->commission_amount;

                    // Deduct from available balance (never below 0)
                    $refAcc->balance = max(0.00, round((float)$refAcc->balance - $commissionAmount, 2));
                    $refAcc->total_earned = max(0.00, round((float)$refAcc->total_earned - $commissionAmount, 2));
                    $refAcc->save();
                }

                // Mark commission as reversed
                $commission->status = 'reversed';
                $commission->reversed_at = now();
                $commission->reversal_reason = $reason;
                $commission->save();

                Log::info("Referral commission for bet {$betId} reversed. Reason: {$reason}");

                return $commission;
            });
        } catch (\Throwable $e) {
            Log::error("Error reversing referral commission for bet {$betId}: " . $e->getMessage(), [
                'exception' => $e,
            ]);
            return null;
        }
    }

    /**
     * Find a recipient player by User ID (numeric or 'LakXXXX'), Username, or Phone number.
     */
    public function findRecipientPlayer(string $query): ?Player
    {
        $query = trim($query);
        if ($query === '') {
            return null;
        }

        return Player::query()
            ->where(function ($q) use ($query) {
                $q->where('player_id', $query)
                  ->orWhereRaw('LOWER(player_id) = ?', [strtolower($query)])
                  ->orWhereRaw('LOWER(username) = ?', [strtolower($query)])
                  ->orWhere('phone', $query);

                if (is_numeric($query)) {
                    $q->orWhere('id', (int)$query)
                      ->orWhere('player_id', 'Lak' . str_pad($query, 4, '0', STR_PAD_LEFT));
                }
            })
            ->first();
    }

    /**
     * Check if the recipient player belongs to the same user as the referral account (prevent self-transfer).
     */
    public function isSelfTransfer(ReferralAccount $refAcc, Player $recipient): bool
    {
        // 1. Linked player id match
        if (!empty($refAcc->player_id) && (int)$refAcc->player_id === (int)$recipient->id) {
            return true;
        }

        // 2. Same username (case-insensitive)
        if (strtolower(trim((string)$refAcc->username)) === strtolower(trim((string)$recipient->username))) {
            return true;
        }

        // 3. Same phone number
        if (!empty($refAcc->phone) && !empty($recipient->phone) && trim((string)$refAcc->phone) === trim((string)$recipient->phone)) {
            return true;
        }

        // 4. Authenticated Player session match
        if (Auth::guard('player')->check() && Auth::guard('player')->id() === $recipient->id) {
            return true;
        }

        return false;
    }

    /**
     * Format player data for recipient identity confirmation in UI/API.
     */
    public function formatRecipientInfo(Player $player): array
    {
        $phone = (string)$player->phone;
        $maskedPhone = '';
        if (!empty($phone)) {
            $len = strlen($phone);
            if ($len > 6) {
                $maskedPhone = substr($phone, 0, 3) . str_repeat('*', $len - 6) . substr($phone, -3);
            } else {
                $maskedPhone = substr($phone, 0, 2) . '****';
            }
        }

        $refAcc = $player->referralAccount;
        $referrerName = $refAcc ? $refAcc->username : ($player->referred_by ? (\App\Models\Player::find($player->referred_by)?->username ?? 'Direct') : 'Direct');
        $referrerCode = $refAcc ? $refAcc->referral_code : ($player->referred_by ? (\App\Models\Player::find($player->referred_by)?->referral_code ?? null) : null);

        return [
            'id'            => $player->id,
            'player_id'     => $player->player_id ?: ('Lak' . str_pad($player->id, 4, '0', STR_PAD_LEFT)),
            'username'      => $player->username,
            'name'          => $player->name ?: 'N/A',
            'masked_phone'  => $maskedPhone ?: 'N/A',
            'status'        => $player->status ?? ($player->is_active ? 'active' : 'inactive'),
            'is_active'     => (bool)($player->is_active ?? ($player->status === 'active')),
            'referral_code' => $player->referral_code,
            'referrer_name' => $referrerName,
            'referrer_code' => $referrerCode,
        ];
    }

    /**
     * Atomically transfer referral earnings from referral account to a player gaming account.
     */
    public function transferToPlayerAccount(
        ReferralAccount $referralAccount,
        float $amount,
        ?string $ip = null,
        ?Player $recipientPlayer = null
    ): ReferralTransfer {
        $minLimit = $this->getMinTransferLimit();
        $maxLimit = $this->getMaxTransferLimit();

        if ($amount <= 0) {
            throw new \InvalidArgumentException('টাকা স্থানান্তরের পরিমাণ শূন্য বা তার কম হতে পারে না।');
        }

        $amount = round($amount, 2);

        if ($amount < $minLimit) {
            throw new \InvalidArgumentException("নূন্যতম স্থানান্তরের পরিমাণ ৳" . number_format($minLimit, 2));
        }

        if ($amount > $maxLimit) {
            throw new \InvalidArgumentException("সর্বোচ্চ স্থানান্তরের পরিমাণ ৳" . number_format($maxLimit, 2));
        }

        return DB::transaction(function () use ($referralAccount, $amount, $ip, $recipientPlayer) {
            // Row lock on referral account
            $refAcc = ReferralAccount::where('id', $referralAccount->id)
                ->lockForUpdate()
                ->first();

            if (!$refAcc || !$refAcc->isActive()) {
                throw new \InvalidArgumentException('রেফারেল অ্যাকাউন্টটি সক্রিয় নয়।');
            }

            if ((float)$refAcc->balance < $amount) {
                throw new \InvalidArgumentException('পর্যাপ্ত রেফারেল ব্যালেন্স নেই। আপনার বর্তমান ব্যালেন্স ৳' . number_format($refAcc->balance, 2));
            }

            // Determine target recipient player
            $targetPlayerId = null;
            if ($recipientPlayer) {
                $targetPlayerId = $recipientPlayer->id;
            } elseif (!empty($refAcc->player_id)) {
                $targetPlayerId = $refAcc->player_id;
            } else {
                throw new \InvalidArgumentException('এই রেফারেল অ্যাকাউন্টের সাথে কোনো প্লেয়ার গেমিং অ্যাকাউন্ট সংযুক্ত নেই।');
            }

            $player = Player::where('id', $targetPlayerId)
                ->lockForUpdate()
                ->first();

            if (!$player) {
                throw new \InvalidArgumentException('সংযুক্ত বা নির্বাচিত প্লেয়ার গেমিং অ্যাকাউন্টটি ডাটাবেসে পাওয়া যায়নি।');
            }

            if (!$player->is_active || ($player->status && $player->status !== 'active')) {
                throw new \InvalidArgumentException('প্রাপক প্লেয়ার গেমিং অ্যাকাউন্টটি বর্তমানে সক্রিয় নয়।');
            }

            // Generate unique transfer reference
            $transferReference = 'REF-TRF-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

            $refBalanceBefore = (float) $refAcc->balance;
            $refBalanceAfter = round($refBalanceBefore - $amount, 2);

            $playerBalanceBefore = (float) $player->balance;
            $playerBalanceAfter = round($playerBalanceBefore + $amount, 2);

            // Deduct referral account balance
            $refAcc->balance = $refBalanceAfter;
            $refAcc->total_transferred = round((float)$refAcc->total_transferred + $amount, 2);
            $refAcc->save();

            // Credit player gaming balance
            $player->balance = $playerBalanceAfter;
            $player->addNonWithdrawableFunds($amount);
            $player->save();

            // Create financial transaction record for player ledger
            Transaction::create([
                'player_id'     => $player->id,
                'user_id'       => null,
                'type'          => 'referral_transfer',
                'amount'        => $amount,
                'balance_after' => $playerBalanceAfter,
                'description'   => "Referral commission transfer from account '{$refAcc->username}' ({$transferReference})",
                'reference_id'  => $transferReference,
                'status'        => 'completed',
            ]);

            // Create referral transfer audit record
            $transfer = ReferralTransfer::create([
                'transfer_reference'     => $transferReference,
                'referral_account_id'    => $refAcc->id,
                'player_id'              => $player->id,
                'amount'                 => $amount,
                'balance_before'         => $refBalanceBefore,
                'balance_after'          => $refBalanceAfter,
                'player_balance_before'  => $playerBalanceBefore,
                'player_balance_after'   => $playerBalanceAfter,
                'status'                 => 'completed',
                'ip_address'             => $ip,
            ]);

            return $transfer;
        });
    }
}
