<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveBet extends Model
{
    use HasFactory;

    protected $table = 'live_bets';

    protected $fillable = [
        'player_id',
        'user_id',
        'game_id',
        'game_name',
        'game_code',
        'provider',
        'table_id',
        'round_id',
        'bet_id',
        'serial_number',
        'bet_details',
        'amount',
        'win_amount',
        'status',
        'placed_at',
        'settled_at',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'win_amount'  => 'decimal:2',
        'bet_details' => 'array',
        'placed_at'   => 'datetime',
        'settled_at'  => 'datetime',
    ];

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game_id');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeSettled($query)
    {
        return $query->whereIn('status', ['won', 'lost', 'settled', 'refunded', 'cancelled']);
    }
}
