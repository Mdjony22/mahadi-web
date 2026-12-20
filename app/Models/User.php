<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Map legacy User model transparently to dedicated players table.
     */
    protected $table = 'players';

    protected $fillable = [
        'name',
        'username',
        'phone',
        'email',
        'password',
        'security_pin',
        'two_factor_secret',
        'two_factor_enabled',
        'two_factor_confirmed_at',
        'two_factor_recovery_codes',
        'avatar',
        'referral_code',
        'player_id',
        'referred_by',
        'user_type',
        'balance',
        'non_withdrawable_balance',
        'bonus_balance',
        'total_deposited',
        'total_withdrawn',
        'currency',
        'is_active',
        'status',
        'kyc_status',
        'allow_play_without_deposit',
        'required_turnover',
        'current_turnover',
        'skip_turnover',
        'banned_at',
        'ban_reason',
        'suspended_until',
        'phone_verified_at',
        'phone_verified_number',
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

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'banned_at' => 'datetime',
            'suspended_until' => 'datetime',
            'password' => 'hashed',
            'security_pin' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'allow_play_without_deposit' => 'boolean',
            'skip_turnover' => 'boolean',
            'balance' => 'decimal:2',
            'non_withdrawable_balance' => 'decimal:2',
            'bonus_balance' => 'decimal:2',
            'required_turnover' => 'decimal:2',
            'current_turnover' => 'decimal:2',
        ];
    }

    public function isPhoneVerified(): bool
    {
        return !empty($this->phone_verified_at) && !empty($this->phone) && $this->phone === $this->phone_verified_number;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return (bool)$this->two_factor_enabled && !empty($this->two_factor_secret) && !empty($this->two_factor_confirmed_at);
    }

    public function getPlayerIdAttribute($value): ?string
    {
        if (!empty($value)) {
            return $value;
        }
        return $this->id ? ('LAK-' . str_pad($this->id, 6, '0', STR_PAD_LEFT)) : null;
    }

    public function getBalanceAttribute($value): float
    {
        return (float) ($this->attributes['balance'] ?? 0.00);
    }

    public function getWithdrawableBalance(): float
    {
        $player = Player::where('username', $this->username)->first();
        if ($player) {
            return $player->getWithdrawableBalance();
        }

        $currentBalance = max(0.00, (float) $this->balance);
        if ($currentBalance <= 0) {
            return 0.00;
        }

        if ((bool) $this->skip_turnover) {
            return $currentBalance;
        }

        $winBalance = max(0.00, (float) ($this->bet_win_balance ?? 0.00));
        return max(0.00, min($currentBalance, $winBalance));
    }

    public function getWithdrawableBalanceAttribute(): float
    {
        return $this->getWithdrawableBalance();
    }

    public function getNonWithdrawableBalance(): float
    {
        $currentBalance = max(0.00, (float) $this->balance);
        return max(0.00, round($currentBalance - $this->getWithdrawableBalance(), 2));
    }

    public function getNonWithdrawableBalanceAttribute(): float
    {
        return $this->getNonWithdrawableBalance();
    }

    public function addNonWithdrawableFunds(float $amount): self
    {
        if ($amount > 0) {
            $this->non_withdrawable_balance = round(((float)($this->non_withdrawable_balance ?? 0.00)) + $amount, 2);
            $this->required_turnover = $this->non_withdrawable_balance;
        }
        return $this;
    }

    public function deductNonWithdrawableTurnover(float $amount): self
    {
        if ($amount > 0) {
            $this->non_withdrawable_balance = max(0.00, round(((float)($this->non_withdrawable_balance ?? 0.00)) - $amount, 2));
            if ((float)$this->balance <= 0) {
                $this->non_withdrawable_balance = 0.00;
            } elseif ($this->non_withdrawable_balance > (float)$this->balance) {
                $this->non_withdrawable_balance = (float)$this->balance;
            }
            $this->required_turnover = $this->non_withdrawable_balance;
            $this->current_turnover = round(((float)($this->current_turnover ?? 0.00)) + $amount, 2);
        }
        return $this;
    }

    public function restoreNonWithdrawableTurnover(float $amount): self
    {
        if ($amount > 0) {
            $this->non_withdrawable_balance = min((float)$this->balance, round(((float)($this->non_withdrawable_balance ?? 0.00)) + $amount, 2));
            $this->required_turnover = $this->non_withdrawable_balance;
            $this->current_turnover = max(0.00, round(((float)($this->current_turnover ?? 0.00)) - $amount, 2));
        }
        return $this;
    }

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
            protected User $user;
            public function __construct(User $user) {
                $this->user = $user;
            }
            public function create(array $attributes = []) {
                if (isset($attributes['balance'])) {
                    $this->user->balance = $attributes['balance'];
                }
                if (isset($attributes['bonus_balance'])) {
                    $this->user->bonus_balance = $attributes['bonus_balance'];
                }
                if (isset($attributes['currency'])) {
                    $this->user->currency = $attributes['currency'];
                }
                if (isset($attributes['non_withdrawable_balance'])) {
                    $this->user->non_withdrawable_balance = $attributes['non_withdrawable_balance'];
                }
                if (isset($attributes['required_turnover'])) {
                    $this->user->required_turnover = $attributes['required_turnover'];
                }
                if (isset($attributes['current_turnover'])) {
                    $this->user->current_turnover = $attributes['current_turnover'];
                }
                $this->user->save();
                return $this->user->wallet;
            }
            public function firstOrCreate(array $attributes = [], array $values = []) {
                return $this->create(array_merge($attributes, $values));
            }
            public function updateOrCreate(array $attributes = [], array $values = []) {
                return $this->create(array_merge($attributes, $values));
            }
            public function first() {
                return $this->user->wallet;
            }
            public function getResults() {
                return $this->user->wallet;
            }
        };
    }

    public function getWalletAttribute()
    {
        return new class($this) {
            protected User $user;
            public function __construct(User $user) {
                $this->user = $user;
            }
            public function __get($key) {
                if ($key === 'id') return $this->user->id;
                if ($key === 'user_id') return $this->user->id;
                if ($key === 'withdrawable_balance') return $this->user->getWithdrawableBalance();
                if ($key === 'non_withdrawable_balance') return (float)($this->user->non_withdrawable_balance ?? 0.00);
                return $this->user->getAttribute($key);
            }
            public function __set($key, $value) {
                $this->user->setAttribute($key, $value);
            }
            public function save() {
                return $this->user->save();
            }
            public function fresh() {
                $this->user->refresh();
                return $this;
            }
            public function refresh() {
                $this->user->refresh();
                return $this;
            }
        };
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

    protected static function booted()
    {
        static::saving(function ($model) {
            $validColumns = [
                'name', 'username', 'phone', 'email', 'password', 'security_pin',
                'referral_code', 'player_id', 'referred_by', 'balance', 'non_withdrawable_balance', 'bonus_balance',
                'referral_balance', 'total_deposited', 'total_withdrawn', 'currency',
                'is_active', 'status', 'allow_play_without_deposit', 'required_turnover',
                'current_turnover', 'skip_turnover', 'is_flagged', 'risk_score',
                'last_login_at', 'last_login_ip', 'remember_token', 'created_at', 'updated_at',
            ];
            foreach (array_keys($model->attributes) as $key) {
                if (!in_array($key, $validColumns) && $key !== 'id') {
                    unset($model->attributes[$key]);
                }
            }
        });
    }

    public function getUserTypeAttribute()
    {
        return 'player';
    }

    public function getKycStatusAttribute()
    {
        return 'verified';
    }

    public function isPlayer(): bool
    {
        return true;
    }

    public function isAdmin(): bool
    {
        return false;
    }

    public function isAgent(): bool
    {
        return false;
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'player_id');
    }

    public function favoriteGames(): BelongsToMany
    {
        return $this->belongsToMany(Game::class, 'player_game_favorites', 'user_id', 'game_id')->withTimestamps();
    }

    public function playerGameFavorites(): HasMany
    {
        return $this->hasMany(PlayerGameFavorite::class, 'user_id');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Player::class, 'referred_by');
    }

    public function depositRequests(): HasMany
    {
        return $this->hasMany(DepositRequest::class, 'player_id');
    }

    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class, 'player_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(UserLoginLog::class, 'user_id');
    }

    public function userBonuses(): HasMany
    {
        return $this->hasMany(UserBonus::class, 'user_id');
    }

    public function betRecords(): HasMany
    {
        return $this->hasMany(BetRecord::class, 'player_id');
    }
}
