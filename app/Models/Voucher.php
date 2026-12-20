<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'title',
        'amount',
        'assigned_player_id',
        'min_turnover',
        'max_claims',
        'claims_count',
        'is_active',
        'is_redeemed',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'min_turnover' => 'decimal:2',
            'is_active' => 'boolean',
            'is_redeemed' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function claims(): HasMany
    {
        return $this->hasMany(VoucherClaim::class);
    }

    public function assignedPlayer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Player::class, 'assigned_player_id');
    }

    /**
     * Scope query to only include active, unexpired, and available vouchers.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function ($q) {
                $q->whereNull('max_claims')
                  ->orWhere('max_claims', 0)
                  ->orWhereColumn('claims_count', '<', 'max_claims');
            });
    }

    /**
     * Check if the voucher is past its expiration date.
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Check if the voucher has reached its maximum claim limit.
     */
    public function isLimitReached(): bool
    {
        return $this->max_claims > 0 && $this->claims_count >= $this->max_claims;
    }

    /**
     * Auto-deactivate the voucher if it is expired or has reached its claim limit.
     */
    public function checkAndDeactivateIfInvalid(): bool
    {
        if ($this->is_active && ($this->isExpired() || $this->isLimitReached())) {
            $this->is_active = false;
            $this->save();
            return true;
        }
        return false;
    }
}
