<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VipCashbackBetRecord extends Model
{
    use HasFactory;

    protected $table = 'vip_cashback_bet_records';

    protected $fillable = [
        'claim_id',
        'player_id',
        'bet_record_id',
        'bet_id',
        'bet_amount',
        'cashback_amount',
    ];

    protected $casts = [
        'bet_amount' => 'decimal:2',
        'cashback_amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function claim(): BelongsTo
    {
        return $this->belongsTo(VipCashbackClaim::class, 'claim_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function betRecord(): BelongsTo
    {
        return $this->belongsTo(BetRecord::class, 'bet_record_id');
    }
}
