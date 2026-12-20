<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'agents';

    protected $fillable = [
        'name',
        'username',
        'phone',
        'email',
        'password',
        'code',
        'balance',
        'commission_balance',
        'commission_rate',
        'withdraw_commission_rate',
        'is_active',
        'is_visible_to_players',
        'is_flagged',
        'risk_score',
        'status',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'balance' => 'decimal:2',
            'commission_balance' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'withdraw_commission_rate' => 'decimal:2',
            'is_active' => 'boolean',
            'is_visible_to_players' => 'boolean',
            'is_flagged' => 'boolean',
            'risk_score' => 'integer',
            'last_login_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function ($agent) {
            if (!$agent->profile()->exists()) {
                AgentProfile::firstOrCreate(
                    ['agent_id' => $agent->id],
                    [
                        'id' => $agent->id,
                        'agent_code' => $agent->code,
                        'credit_limit' => 200000.00,
                        'used_limit' => 0.00,
                        'commission_rate' => $agent->commission_rate ?? 5.00,
                        'withdraw_commission_rate' => $agent->withdraw_commission_rate ?? null,
                        'commission_balance' => 0.00,
                    ]
                );
            }
        });
    }

    public function profile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AgentProfile::class, 'agent_id');
    }

    public function paymentMethods(): HasMany
    {
        return $this->hasMany(AgentPaymentMethod::class, 'agent_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AgentTransaction::class, 'agent_id');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(AgentDeposit::class, 'agent_id');
    }

    public function playerAgentRequests(): HasMany
    {
        return $this->hasMany(PlayerAgentRequest::class, 'agent_id');
    }

    public function securitySignals(): HasMany
    {
        return $this->hasMany(AgentSecuritySignal::class, 'agent_id');
    }

    public function isAdmin(): bool
    {
        return false;
    }

    public function isAgent(): bool
    {
        return true;
    }

    public function isPlayer(): bool
    {
        return false;
    }

    public function getWalletAttribute()
    {
        return (object) [
            'balance' => (float)$this->balance,
            'agent_balance' => (float)$this->balance,
            'agent_commission_balance' => (float)$this->commission_balance,
        ];
    }
}
