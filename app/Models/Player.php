<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Player extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'players';

    protected $fillable = [
        'name',
        'username',
        'phone',
        'phone_verified_at',
        'phone_verified_number',
        'email',
        'password',
        'security_pin',
        'two_factor_secret',
        'two_factor_enabled',
        'two_factor_confirmed_at',
        'two_factor_recovery_codes',
        'referral_code',
        'player_id',
        'referred_by',
        'balance',
        'bet_win_balance',
        'non_withdrawable_balance',
        'bonus_balance',
        'referral_balance',
        'total_deposited',
        'total_withdrawn',
        'currency',
        'is_active',
        'is_flagged',
        'risk_score',
        'status',
        'kyc_status',
        'allow_play_without_deposit',
        'required_turnover',
        'current_turnover',
        'skip_turnover',
        'referral_account_id',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'security_pin',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    protected $appends = [
        'is_phone_verified',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'security_pin' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_enabled' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'balance' => 'decimal:2',
            'bet_win_balance' => 'decimal:2',
            'non_withdrawable_balance' => 'decimal:2',
            'bonus_balance' => 'decimal:2',
            'referral_balance' => 'decimal:2',
            'total_deposited' => 'decimal:2',
            'total_withdrawn' => 'decimal:2',
            'is_active' => 'boolean',
            'is_flagged' => 'boolean',
            'risk_score' => 'integer',
            'allow_play_without_deposit' => 'boolean',
            'skip_turnover' => 'boolean',
            'required_turnover' => 'decimal:2',
            'current_turnover' => 'decimal:2',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * After a password reset/change: revoke remember-me cookies and end the player's other sessions,
     * so a stolen session no longer survives a password change (audit 2026-12-12).
     * Note: only the database session driver is cleared (file/redis sessions expire normally); the sessions
     * table has no guard column, so a staff session with the same numeric id would also be ended (harmless).
     */
    public function invalidateOtherSessions(?string $keepSessionId = null): void
    {
        $this->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            try {
                $q = \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))->where('user_id', $this->id);
                if ($keepSessionId) {
                    $q->where('id', '!=', $keepSessionId);
                }
                $q->delete();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Could not clear other sessions for player #' . $this->id . ': ' . $e->getMessage());
            }
        }
    }

    public function isPhoneVerified(): bool
    {
        return !empty($this->phone_verified_at) && !empty($this->phone) && $this->phone === $this->phone_verified_number;
    }

    public function getIsPhoneVerifiedAttribute(): bool
    {
        return $this->isPhoneVerified();
    }

    public function hasTwoFactorEnabled(): bool
    {
        return (bool)$this->two_factor_enabled && !empty($this->two_factor_secret) && !empty($this->two_factor_confirmed_at);
    }

    public function getUserTypeAttribute($value): string
    {
        return 'player';
    }

    public function newEloquentBuilder($query)
    {
        return new class($query) extends \Illuminate\Database\Eloquent\Builder {
            public function where($column, $operator = null, $value = null, $boolean = 'and')
            {
                if ($column === 'user_type') {
                    if (func_num_args() === 2) {
                        $value = $operator;
                        $operator = '=';
                    }
                    if ($operator === '=' && $value === 'player') {
                        return $this->whereRaw('1 = 1');
                    }
                    if ($operator === '!=' && $value !== 'player') {
                        return $this->whereRaw('1 = 1');
                    }
                    if (($operator === '=' && $value !== 'player') || ($operator === '!=' && $value === 'player')) {
                        return $this->whereRaw('1 = 0');
                    }
                }
                return parent::where($column, $operator, $value, $boolean);
            }
        };
    }

    protected static function booted(): void
    {
        static::creating(function ($player) {
            if (empty($player->player_id)) {
                $player->player_id = static::generateNextLakId();
            }
        });
    }

    /**
     * Atomically generate next unique Lak identifier using sequential lock
     */
    public static function generateNextLakId(): string
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            $seq = \Illuminate\Support\Facades\DB::table('player_id_sequences')
                ->where('sequence_name', 'player_lak_id')
                ->lockForUpdate()
                ->first();

            $nextVal = ($seq ? (int)$seq->current_val : (int)\Illuminate\Support\Facades\DB::table('players')->count()) + 1;

            \Illuminate\Support\Facades\DB::table('player_id_sequences')->updateOrInsert(
                ['sequence_name' => 'player_lak_id'],
                ['current_val' => $nextVal, 'updated_at' => now()]
            );

            return 'Lak' . str_pad($nextVal, 4, '0', STR_PAD_LEFT);
        });
    }

    public function getPlayerIdAttribute($value): ?string
    {
        return $value ?: ($this->id ? ('Lak' . str_pad($this->id, 4, '0', STR_PAD_LEFT)) : null);
    }

    /**
     * Credit player balance natively
     */
    public function credit(float $amount, string $reason = ''): self
    {
        if ($amount <= 0) return $this;
        $this->balance = round(((float)$this->balance) + $amount, 2);
        if (str_contains(strtolower($reason), 'deposit')) {
            $this->total_deposited = round(((float)$this->total_deposited) + $amount, 2);
        }
        $this->save();
        return $this;
    }

    /**
     * Debit player balance natively with balance guard
     */
    public function debit(float $amount, string $reason = ''): bool
    {
        if ($amount <= 0) return true;
        $current = (float)$this->balance;
        if ($current < $amount) {
            return false;
        }
        $newBalance = max(0.00, round($current - $amount, 2));
        $this->balance = $newBalance;
        if (str_contains(strtolower($reason), 'withdraw')) {
            $this->total_withdrawn = round(((float)$this->total_withdrawn) + $amount, 2);
            $this->bet_win_balance = max(0.00, round(((float)($this->bet_win_balance ?? 0.00)) - $amount, 2));
        } else {
            // General debit or bet: ensure bet_win_balance never exceeds current available balance
            if ($newBalance <= 0) {
                $this->bet_win_balance = 0.00;
            } elseif ((float)($this->bet_win_balance ?? 0.00) > $newBalance) {
                $this->bet_win_balance = $newBalance;
            }
        }
        $this->save();
        return true;
    }

    /**
     * Credit bonus balance natively
     */
    public function creditBonus(float $amount): self
    {
        if ($amount > 0) {
            $this->bonus_balance = round(((float)$this->bonus_balance) + $amount, 2);
            $this->save();
        }
        return $this;
    }

    /**
     * Credit bet winning balance natively.
     */
    public function creditBetWin(float $amount): self
    {
        if ($amount > 0) {
            $this->bet_win_balance = round(((float)($this->bet_win_balance ?? 0.00)) + $amount, 2);
            if ((float)$this->balance > 0 && (float)$this->bet_win_balance > (float)$this->balance) {
                $this->bet_win_balance = (float)$this->balance;
            }
            $this->save();
        }
        return $this;
    }

    /**
     * Deduct bet win balance upon withdrawal.
     */
    public function deductBetWin(float $amount): self
    {
        if ($amount > 0) {
            $this->bet_win_balance = max(0.00, round(((float)($this->bet_win_balance ?? 0.00)) - $amount, 2));
            $this->save();
        }
        return $this;
    }

    /**
     * Restore bet win balance if a withdrawal is cancelled or rejected.
     */
    public function restoreBetWin(float $amount): self
    {
        if ($amount > 0) {
            $this->bet_win_balance = round(((float)($this->bet_win_balance ?? 0.00)) + $amount, 2);
            if ((float)$this->balance > 0 && (float)$this->bet_win_balance > (float)$this->balance) {
                $this->bet_win_balance = (float)$this->balance;
            }
            $this->save();
        }
        return $this;
    }

    /**
     * Get genuinely withdrawable balance.
     * STRICT TURNOVER RULE:
     * Only winnings from placed bets ('bet_win_balance') are withdrawable.
     * Deposits, bonuses, cashback, gifts cannot be withdrawn directly.
     * EXCEPTION: If admin grants Turnover Exemption (skip_turnover == true), the entire balance is withdrawable.
     */
    public function getWithdrawableBalance(): float
    {
        $currentBalance = max(0.00, (float) $this->balance);
        if ($currentBalance <= 0) {
            return 0.00;
        }

        // Admin override / permission to bypass turnover rules
        if ((bool) $this->skip_turnover) {
            return $currentBalance;
        }

        // ONLY bet win balance is withdrawable
        $winBalance = max(0.00, (float) ($this->bet_win_balance ?? 0.00));

        // Player cannot withdraw more than their actual current account balance
        return max(0.00, min($currentBalance, $winBalance));
    }

    public function getWithdrawableBalanceAttribute(): float
    {
        return $this->getWithdrawableBalance();
    }

    /**
     * Get non-withdrawable balance (Deposit, Bonus, Gifts, etc.).
     */
    public function getNonWithdrawableBalance(): float
    {
        $currentBalance = max(0.00, (float) $this->balance);
        $withdrawable = $this->getWithdrawableBalance();
        return max(0.00, round($currentBalance - $withdrawable, 2));
    }

    public function getNonWithdrawableBalanceAttribute(): float
    {
        return $this->getNonWithdrawableBalance();
    }

    /**
     * Add non-withdrawable incoming funds (deposits, admin adjustments, agent transfers, referral transfers, top-ups).
     */
    public function addNonWithdrawableFunds(float $amount): self
    {
        if ($amount > 0) {
            // Reading $this->non_withdrawable_balance goes through getNonWithdrawableBalanceAttribute(), i.e. it is
            // already "balance - withdrawable" and therefore already contains the credit the caller just added to
            // balance. Adding $amount on top counted every deposit twice in required_turnover (audit 2026-12-12).
            // Store the derived value instead, so the column, the accessor and required_turnover agree.
            $derived = $this->getNonWithdrawableBalance();
            $this->attributes['non_withdrawable_balance'] = number_format($derived, 2, '.', '');
            $this->required_turnover = $derived;
        }
        return $this;
    }

    /**
     * Deduct non-withdrawable balance upon confirmed qualifying bet gameplay.
     */
    public function deductNonWithdrawableTurnover(float $amount): self
    {
        if ($amount > 0) {
            $newNonWithdrawable = max(0.00, round(((float)($this->non_withdrawable_balance ?? 0.00)) - $amount, 2));
            if ((float)$this->balance <= 0) {
                $newNonWithdrawable = 0.00;
            } elseif ($newNonWithdrawable > (float)$this->balance) {
                $newNonWithdrawable = (float)$this->balance;
            }
            $this->attributes['non_withdrawable_balance'] = number_format($newNonWithdrawable, 2, '.', '');
            $this->required_turnover = $newNonWithdrawable;
            $this->current_turnover = round(((float)($this->current_turnover ?? 0.00)) + $amount, 2);
        }
        return $this;
    }

    /**
     * Restore non-withdrawable balance if a bet is cancelled or refunded.
     */
    public function restoreNonWithdrawableTurnover(float $amount): self
    {
        if ($amount > 0) {
            $this->non_withdrawable_balance = min((float)$this->balance, round(((float)($this->non_withdrawable_balance ?? 0.00)) + $amount, 2));
            $this->required_turnover = $this->non_withdrawable_balance;
            $this->current_turnover = max(0.00, round(((float)($this->current_turnover ?? 0.00)) - $amount, 2));
        }
        return $this;
    }

    /**
     * Add turnover progress natively
     */
    public function addTurnover(float $amount): self
    {
        return $this->deductNonWithdrawableTurnover($amount);
    }

    /**
     * Check if player has sufficient balance
     */
    public function hasSufficientBalance(float $amount): bool
    {
        return (float)$this->balance >= $amount;
    }

    /**
     * Check if player meets requirements for withdrawal
     */
    public function canWithdraw(float $amount): bool
    {
        if ($amount <= 0) return false;
        return $amount <= $this->getWithdrawableBalance();
    }

    public function wallet()
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('wallets')) {
            return $this->hasOne(Wallet::class, 'user_id');
        }

        return new class($this) {
            protected Player $player;
            public function __construct(Player $player) {
                $this->player = $player;
            }
            public function create(array $attributes = []) {
                if (isset($attributes['balance'])) {
                    $this->player->balance = $attributes['balance'];
                }
                if (isset($attributes['bonus_balance'])) {
                    $this->player->bonus_balance = $attributes['bonus_balance'];
                }
                if (isset($attributes['currency'])) {
                    $this->player->currency = $attributes['currency'];
                }
                if (isset($attributes['non_withdrawable_balance'])) {
                    $this->player->non_withdrawable_balance = $attributes['non_withdrawable_balance'];
                }
                if (isset($attributes['required_turnover'])) {
                    $this->player->required_turnover = $attributes['required_turnover'];
                }
                if (isset($attributes['current_turnover'])) {
                    $this->player->current_turnover = $attributes['current_turnover'];
                }
                $this->player->save();
                return $this->player->wallet;
            }
            public function firstOrCreate(array $attributes = [], array $values = []) {
                return $this->create(array_merge($attributes, $values));
            }
            public function updateOrCreate(array $attributes = [], array $values = []) {
                return $this->create(array_merge($attributes, $values));
            }
            public function first() {
                return $this->player->wallet;
            }
            public function getResults() {
                return $this->player->wallet;
            }
        };
    }

    /**
     * Embedded direct wallet accessor for 100% backward compatibility
     */
    public function getWalletAttribute()
    {
        return new class($this) {
            protected Player $player;
            public function __construct(Player $player) {
                $this->player = $player;
            }
            public function __get($key) {
                return match($key) {
                    'balance'                  => (float)$this->player->balance,
                    'withdrawable_balance'     => (float)$this->player->getWithdrawableBalance(),
                    'non_withdrawable_balance' => (float)($this->player->non_withdrawable_balance ?? 0.00),
                    'bonus_balance'            => (float)$this->player->bonus_balance,
                    'referral_balance'         => (float)$this->player->referral_balance,
                    'total_deposited'          => (float)$this->player->total_deposited,
                    'total_withdrawn'          => (float)$this->player->total_withdrawn,
                    'required_turnover'        => (float)$this->player->required_turnover,
                    'current_turnover'         => (float)$this->player->current_turnover,
                    'currency'                 => $this->player->currency ?? 'BDT',
                    default                    => $this->player->$key ?? null,
                };
            }
            public function __set($key, $value) {
                $this->player->$key = $value;
            }
            public function save() {
                return $this->player->save();
            }
            public function fresh() {
                $this->player->refresh();
                return $this;
            }
            public function refresh() {
                $this->player->refresh();
                return $this;
            }
        };
    }

    public function playerAgentRequests(): HasMany
    {
        return $this->hasMany(PlayerAgentRequest::class, 'player_id');
    }

    public function betRecords(): HasMany
    {
        return $this->hasMany(BetRecord::class, 'player_id');
    }

    public function voucherClaims(): HasMany
    {
        return $this->hasMany(VoucherClaim::class, 'player_id');
    }

    public function userRewards(): HasMany
    {
        return $this->hasMany(UserReward::class, 'player_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Player::class, 'referred_by');
    }

    public function referralAccount(): BelongsTo
    {
        return $this->belongsTo(ReferralAccount::class, 'referral_account_id');
    }

    public function ownReferralAccount(): HasOne
    {
        return $this->hasOne(ReferralAccount::class, 'player_id');
    }

    public function liveBets(): HasMany
    {
        return $this->hasMany(LiveBet::class, 'player_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'player_id');
    }

    public function depositRequests(): HasMany
    {
        return $this->hasMany(DepositRequest::class, 'player_id');
    }

    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class, 'player_id');
    }

    public function securitySignals(): HasMany
    {
        return $this->hasMany(AgentSecuritySignal::class, 'player_id');
    }

    public function vipCashbackClaims(): HasMany
    {
        return $this->hasMany(VipCashbackClaim::class, 'player_id');
    }

    public function vipCashbackBetRecords(): HasMany
    {
        return $this->hasMany(VipCashbackBetRecord::class, 'player_id');
    }

    public function isAdmin(): bool
    {
        return false;
    }

    public function isAgent(): bool
    {
        return false;
    }

    public function isPlayer(): bool
    {
        return true;
    }
}
