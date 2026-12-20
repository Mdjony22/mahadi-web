<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralTransfer extends Model
{
    use HasFactory;

    protected $table = 'referral_transfers';

    protected $fillable = [
        'transfer_reference',
        'referral_account_id',
        'player_id',
        'amount',
        'balance_before',
        'balance_after',
        'player_balance_before',
        'player_balance_after',
        'status',
        'ip_address',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'player_balance_before' => 'decimal:2',
        'player_balance_after' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function referralAccount(): BelongsTo
    {
        return $this->belongsTo(ReferralAccount::class, 'referral_account_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }
}
