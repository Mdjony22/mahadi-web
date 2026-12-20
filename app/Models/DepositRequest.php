<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepositRequest extends Model
{
    use \App\Traits\HasBdTimezone;

    protected static function booted()
    {
        static::saving(function ($model) {
            if (!self::hasSourceColumn() && array_key_exists('source', $model->attributes)) {
                unset($model->attributes['source']);
            }
        });

        static::updating(function ($model) {
            if ($model->isDirty('status')) {
                $originalStatus = strtolower((string)$model->getOriginal('status'));
                $newStatus = strtolower((string)$model->status);

                if ($originalStatus !== 'pending') {
                    throw new \DomainException("Cannot change status for Deposit #{$model->id}: Once finalized as '{$originalStatus}', the transaction status is strictly locked and cannot be altered.");
                }

                if ($newStatus === 'pending') {
                    throw new \DomainException("Cannot set status of Deposit #{$model->id} back to pending.");
                }
            }
        });
    }

    public static function hasSourceColumn(): bool
    {
        static $hasColumn = null;
        if ($hasColumn === null) {
            try {
                $hasColumn = \Illuminate\Support\Facades\Schema::hasColumn('deposit_requests', 'source');
            } catch (\Throwable $e) {
                $hasColumn = false;
            }
        }
        return (bool)$hasColumn;
    }
    const SOURCE_ADMIN = 'admin';
    const SOURCE_AGENT = 'agent';

    protected $fillable = [
        'user_id',
        'player_id',
        'deposit_method_id',
        'source',
        'amount',
        'charge_amount',
        'payable_amount',
        'bonus_percentage',
        'bonus_amount',
        'turnover_required',
        'bonus_applied',
        'sender_number',
        'receiver_number',
        'transaction_id',
        'reference_number',
        'payment_screenshot',
        'expires_at',
        'status',
        'admin_note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'charge_amount' => 'decimal:2',
        'payable_amount' => 'decimal:2',
        'bonus_percentage' => 'decimal:2',
        'bonus_amount' => 'decimal:2',
        'turnover_required' => 'decimal:2',
        'bonus_applied' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function isExpired(): bool
    {
        if ($this->status === 'expired') return true;
        if ($this->status === 'pending' && $this->expires_at && now()->greaterThan($this->expires_at)) {
            return true;
        }
        return false;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function getEffectivePlayerAttribute(): ?Player
    {
        if ($this->relationLoaded('player') && $this->getRelation('player')) {
            return $this->getRelation('player');
        }
        if ($this->player_id) {
            $p = Player::find($this->player_id);
            if ($p) return $p;
        }
        if ($this->user_id) {
            $p = Player::find($this->user_id);
            if ($p) return $p;
        }
        if (!empty($this->sender_number)) {
            $norm = \App\Models\UserPaymentNumber::normalizeNumber($this->sender_number);
            $username = \App\Models\UserPaymentNumber::where('payment_number', $norm)->value('username');
            if ($username) {
                return Player::where('username', $username)->first();
            }
        }
        return null;
    }

    public function getRequesterUsernameAttribute(): string
    {
        if ($this->user && $this->user->username) {
            return $this->user->username;
        }
        if ($this->player && $this->player->username) {
            return $this->player->username;
        }
        return 'Unknown';
    }

    public function depositMethod(): BelongsTo
    {
        return $this->belongsTo(DepositMethod::class);
    }

    public function isAgentTopup(): bool
    {
        if (self::hasSourceColumn() && isset($this->attributes['source']) && $this->attributes['source'] !== null) {
            $src = strtolower(trim((string)$this->attributes['source']));
            if ($src === self::SOURCE_AGENT || $src === 'agent_topup' || $src === 'agent_deposit') {
                return true;
            }
        }
        if (!empty($this->account_type) && in_array(strtolower(trim($this->account_type)), [self::SOURCE_AGENT, 'agent_topup', 'agent_deposit'], true)) {
            return true;
        }
        return false;
    }

    public function isAdminDeposit(): bool
    {
        return !$this->isAgentTopup();
    }

    /**
     * @deprecated Legacy deposit referral commission. New Referral System uses bet turnover commissions via ReferralCommissionService.
     */
    public function isEligibleForReferralCommission(?string $status = null): bool
    {
        return false;
    }

    public function scopeAdminDeposits($query)
    {
        if (!self::hasSourceColumn()) {
            return $query;
        }
        return $query->where(function($q) {
            $q->where('source', self::SOURCE_ADMIN)->orWhereNull('source');
        });
    }

    public function scopeAgentTopups($query)
    {
        if (!self::hasSourceColumn()) {
            return $query->whereRaw('0 = 1');
        }
        return $query->where('source', self::SOURCE_AGENT);
    }
}
