<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One applied game-provider wallet event (bet / win / settle / refund) with balance before and after.
 * (player_id, txn_key) is unique, which makes provider retries idempotent at database level.
 */
class ProviderTransaction extends Model
{
    public const STATUS_APPLIED = 'applied';
    public const STATUS_REVIEW = 'review';

    protected $fillable = [
        'provider', 'player_id', 'txn_key', 'action', 'serial_number', 'original_serial_number',
        'game_round', 'game_uid', 'bet_amount', 'win_amount', 'net_change', 'balance_before',
        'balance_after', 'status', 'note', 'bet_record_id',
    ];

    protected $casts = [
        'bet_amount' => 'decimal:2',
        'win_amount' => 'decimal:2',
        'net_change' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    /** Group provider actions so a bet and its settlement may share a serial without colliding. */
    public static function actionGroup(string $action, bool $isRefund, bool $isBet, bool $isWin, bool $isLoss): string
    {
        return match (true) {
            $isRefund => 'refund',
            $isBet => 'bet',
            $isWin => 'win',
            $isLoss => 'loss',
            default => 'settle',
        };
    }
}
