<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BetRecord extends Model
{
    use HasFactory, \App\Traits\HasBdTimezone;

    protected $fillable = [
        'user_id',
        'player_id',
        'game_id',
        'game_uid',
        'game_name',
        'bet_id',
        'serial_number',
        'game_round',
        'amount',
        'win_amount',
        'turnover_amount',
        'status',
        'ip_address',
        'device_fingerprint',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'win_amount' => 'decimal:2',
            'turnover_amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}
