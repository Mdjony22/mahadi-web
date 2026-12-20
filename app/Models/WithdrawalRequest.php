<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WithdrawalRequest extends Model
{
    use \App\Traits\HasBdTimezone;

    protected static function booted()
    {
        static::updating(function ($model) {
            if ($model->isDirty('status')) {
                $originalStatus = strtolower((string)$model->getOriginal('status'));
                $newStatus = strtolower((string)$model->status);

                if ($originalStatus !== 'pending') {
                    throw new \DomainException("Cannot change status for Withdrawal #{$model->id}: Once finalized as '{$originalStatus}', the transaction status is strictly locked and cannot be altered.");
                }

                if ($newStatus === 'pending') {
                    throw new \DomainException("Cannot set status of Withdrawal #{$model->id} back to pending.");
                }
            }
        });
    }
    protected $fillable = [
        'user_id',
        'player_id',
        'payment_method',
        'account_number',
        'amount',
        'charge',
        'net_amount',
        'status',
        'admin_note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'charge' => 'decimal:2',
        'net_amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }
}
