<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentSecuritySignal extends Model
{
    use HasFactory;

    protected $fillable = [
        'agent_id',
        'player_id',
        'user_id',
        'signal_type',
        'risk_score',
        'severity',
        'details',
        'ip_address',
        'device_fingerprint',
        'status',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'risk_score' => 'integer',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
