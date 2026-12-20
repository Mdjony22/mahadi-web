<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgentProfile extends Model
{
    protected $fillable = [
        'agent_id',
        'agent_code',
        'credit_limit',
        'used_limit',
        'commission_rate',
        'withdraw_commission_rate',
        'commission_balance',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'used_limit' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'withdraw_commission_rate' => 'decimal:2',
        'commission_balance' => 'decimal:2',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AgentTransaction::class, 'agent_id');
    }
}
