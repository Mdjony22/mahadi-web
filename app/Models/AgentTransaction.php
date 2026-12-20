<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentTransaction extends Model
{
    use \App\Traits\HasBdTimezone;
    protected $fillable = [
        'agent_id',
        'type',
        'amount',
        'fine',
        'commission',
        'bonus_percentage',
        'bonus_amount',
        'turnover_required',
        'target_user_identifier',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fine' => 'decimal:2',
        'commission' => 'decimal:2',
        'bonus_percentage' => 'decimal:2',
        'bonus_amount' => 'decimal:2',
        'turnover_required' => 'decimal:2',
    ];

    public function agentProfile(): BelongsTo
    {
        return $this->belongsTo(AgentProfile::class, 'agent_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }

    public function getAgentDetailsAttribute()
    {
        if ($this->agent) {
            return (object)[
                'name' => $this->agent->name,
                'username' => $this->agent->username,
                'code' => $this->agent->code ?? 'AGENT',
                'phone' => $this->agent->phone ?? 'N/A',
            ];
        }
        if ($this->agentProfile) {
            if ($this->agentProfile->agent) {
                $a = $this->agentProfile->agent;
                return (object)[
                    'name' => $a->name,
                    'username' => $a->username,
                    'code' => $a->code ?? $this->agentProfile->agent_code ?? 'AGENT',
                    'phone' => $a->phone ?? 'N/A',
                ];
            }
            if ($this->agentProfile->user) {
                $u = $this->agentProfile->user;
                return (object)[
                    'name' => $u->name,
                    'username' => $u->username,
                    'code' => $this->agentProfile->agent_code ?? $u->referral_code ?? 'AGENT',
                    'phone' => $u->phone ?? 'N/A',
                ];
            }
        }
        return (object)[
            'name' => 'Agent #' . $this->agent_id,
            'username' => 'agent_' . $this->agent_id,
            'code' => 'AGT' . $this->agent_id,
            'phone' => 'N/A',
        ];
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'target_user_identifier', 'username');
    }

    public function targetPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'target_user_identifier', 'username');
    }

    public function isSystemAdjustment(): bool
    {
        $idStr = strtolower($this->target_user_identifier ?? '');
        return str_contains($idStr, 'admin') || str_contains($idStr, 'adjustment') || str_contains($idStr, 'system');
    }

    public function getSystemAdjustmentReasonAttribute(): string
    {
        if (preg_match('/\((.*?)\)/', $this->target_user_identifier ?? '', $matches)) {
            return trim($matches[1]);
        }
        return 'Admin Action';
    }

    public function isCommissionConversion(): bool
    {
        $idStr = strtolower($this->target_user_identifier ?? '');
        return str_contains($idStr, 'commission') || str_contains($idStr, 'conversion');
    }

    public function getResolvedPlayerAttribute(): ?Player
    {
        if ($this->isSystemAdjustment() || $this->isCommissionConversion()) {
            return null;
        }

        if ($this->targetPlayer) {
            return $this->targetPlayer;
        }

        return Player::where('username', $this->target_user_identifier)
            ->orWhere('phone', $this->target_user_identifier)
            ->orWhere('player_id', $this->target_user_identifier)
            ->first();
    }

    public function getResolvedPlayerIdAttribute(): ?string
    {
        if ($this->isSystemAdjustment() || $this->isCommissionConversion()) {
            return null;
        }

        $player = $this->resolved_player;
        if ($player && !empty($player->player_id)) {
            $pid = trim($player->player_id);
            $pid = preg_replace('/^LAK[-_]?(?=Lak)/i', '', $pid);
            return $pid;
        }

        if ($player) {
            return 'Lak' . str_pad($player->id, 4, '0', STR_PAD_LEFT);
        }

        return null;
    }

    public function getPlayerIdNumberAttribute()
    {
        return $this->resolved_player_id;
    }

    public function getResolvedTypeAttribute(): string
    {
        if ($this->isSystemAdjustment()) {
            return 'admin_adjustment';
        }
        if ($this->isCommissionConversion()) {
            return 'commission';
        }
        return $this->type ?? 'deposit';
    }

    public function getResolvedBadgeLabelAttribute(): string
    {
        if ($this->isSystemAdjustment()) {
            return 'Admin Adjustment';
        }
        if ($this->isCommissionConversion()) {
            return 'Commission';
        }
        if ($this->type === 'deposit') {
            return 'Top-Up';
        }
        if ($this->type === 'withdraw') {
            return 'Cashout';
        }
        return ucfirst($this->type ?? 'Transaction');
    }
}
