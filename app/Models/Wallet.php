<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wallet extends Model
{
    use HasFactory;

    protected $table = 'wallets';

    protected $fillable = [
        'user_id',
        'balance',
        'bonus_balance',
        'currency',
        'non_withdrawable_balance',
        'required_turnover',
        'current_turnover',
        'total_deposited',
        'total_withdrawn',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'bonus_balance' => 'decimal:2',
        'non_withdrawable_balance' => 'decimal:2',
        'required_turnover' => 'decimal:2',
        'current_turnover' => 'decimal:2',
        'total_deposited' => 'decimal:2',
        'total_withdrawn' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getWithdrawableBalance(): float
    {
        $nonWithdrawable = max(0.00, (float) ($this->non_withdrawable_balance ?? 0.00));
        return max(0.00, round((float)$this->balance - $nonWithdrawable, 2));
    }

    public function getWithdrawableBalanceAttribute(): float
    {
        return $this->getWithdrawableBalance();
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
}
