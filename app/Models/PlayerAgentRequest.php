<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerAgentRequest extends Model
{
    use HasFactory, \App\Traits\HasBdTimezone;

    protected $table = 'player_agent_requests';

    protected $fillable = [
        'request_number',
        'player_id',
        'agent_id',
        'amount',
        'payment_method',
        'account_number',
        'commission_amount',
        'commission_rate',
        'status',
        'rejection_reason',
        'received_at',
        'processed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }
}
