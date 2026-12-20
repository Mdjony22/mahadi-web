<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bonus extends Model
{
    protected $fillable = [
        'name',
        'type',
        'amount',
        'code',
        'min_deposit',
        'is_active',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'min_deposit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function userBonuses(): HasMany
    {
        return $this->hasMany(UserBonus::class);
    }
}
