<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VipCashbackClaim extends Model
{
    use HasFactory;

    protected $table = 'vip_cashback_claims';

    protected $fillable = [
        'player_id',
        'user_id',
        'claim_reference',
        'claim_amount',
        'cashback_rate',
        'total_bet_amount',
        'bets_count',
        'transaction_id',
        'status',
        'ip_address',
        'notes',
    ];

    protected $casts = [
        'claim_amount' => 'decimal:2',
        'cashback_rate' => 'decimal:2',
        'total_bet_amount' => 'decimal:2',
        'bets_count' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function betRecords(): HasMany
    {
        return $this->hasMany(VipCashbackBetRecord::class, 'claim_id');
    }
}
