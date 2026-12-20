<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralAccount extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'referral_accounts';

    protected $fillable = [
        'player_id',
        'username',
        'password',
        'referral_code',
        'phone',
        'email',
        'balance',
        'total_earned',
        'total_transferred',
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
            'total_earned' => 'decimal:2',
            'total_transferred' => 'decimal:2',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Generate unique referral code for a new referral account.
     */
    public static function generateUniqueCode(): string
    {
        do {
            $code = 'REF' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));
        } while (static::where('referral_code', $code)->exists());

        return $code;
    }

    /**
     * Associated Player account (where earnings can be transferred).
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    /**
     * Referred players registered under this referral account.
     */
    public function referredPlayers(): HasMany
    {
        return $this->hasMany(Player::class, 'referral_account_id');
    }

    /**
     * Commissions earned from referred players' turnover.
     */
    public function commissions(): HasMany
    {
        return $this->hasMany(ReferralCommission::class, 'referral_account_id');
    }

    /**
     * Money transfers into the linked player account.
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(ReferralTransfer::class, 'referral_account_id');
    }

    /**
     * Check if account is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Full referral registration link for inviting players.
     */
    public function getReferralLinkAttribute(): string
    {
        return url('/register?ref=' . $this->referral_code);
    }

    /**
     * Metrics calculated reliably from stored commission records.
     */
    public function getTodayEarningsAttribute(): float
    {
        return (float) $this->commissions()
            ->where('status', 'credited')
            ->whereDate('created_at', today())
            ->sum('commission_amount');
    }

    public function getThisWeekEarningsAttribute(): float
    {
        return (float) $this->commissions()
            ->where('status', 'credited')
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->sum('commission_amount');
    }

    public function getThisMonthEarningsAttribute(): float
    {
        return (float) $this->commissions()
            ->where('status', 'credited')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('commission_amount');
    }

    public function getLastMonthEarningsAttribute(): float
    {
        $lastMonth = now()->subMonth();
        return (float) $this->commissions()
            ->where('status', 'credited')
            ->whereBetween('created_at', [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()])
            ->sum('commission_amount');
    }

    public function getValidReferredBetsCountAttribute(): int
    {
        return (int) $this->commissions()
            ->where('status', 'credited')
            ->count();
    }
}
