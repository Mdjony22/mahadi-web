<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawMethod extends Model
{
    protected $fillable = [
        'name',
        'logo',
        'min_amount',
        'max_amount',
        'charge_percentage',
        'charge_fixed',
        'processing_time',
        'instructions_bn',
        'instructions_en',
        'is_active',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'charge_percentage' => 'decimal:2',
        'charge_fixed' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
