<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralCommission extends Model
{
    use HasFactory;

    protected $table = 'referral_commissions';

    protected $fillable = [
        'referral_account_id',
        'player_id',
        'bet_record_id',
        'bet_id',
        'game_name',
        'bet_amount',
        'commission_rate',
        'commission_amount',
        'status',
        'reversed_at',
        'reversal_reason',
    ];

    protected $casts = [
        'bet_amount' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'reversed_at' => 'datetime',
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

    public function betRecord(): BelongsTo
    {
        return $this->belongsTo(BetRecord::class, 'bet_record_id');
    }

    public function isCredited(): bool
    {
        return $this->status === 'credited';
    }

    public function isReversed(): bool
    {
        return $this->status === 'reversed';
    }
}
