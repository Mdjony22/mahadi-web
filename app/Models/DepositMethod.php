<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepositMethod extends Model
{
    protected $fillable = [
        'name',
        'logo',
        'account_number',
        'account_name',
        'type',
        'min_amount',
        'max_amount',
        'deposit_charge',
        'processing_time',
        'qr_code',
        'badge',
        'color_theme',
        'instructions_bn',
        'instructions_en',
        'notes',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'deposit_charge' => 'decimal:2',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];
}
