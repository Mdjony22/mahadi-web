<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgentPaymentMethod extends Model
{
    use HasFactory;

    protected $table = 'agent_payment_methods';

    protected $fillable = [
        'name',
        'type',
        'account_number',
        'account_name',
        'logo',
        'instructions_bn',
        'instructions_en',
        'min_amount',
        'max_amount',
        'deposit_charge',
        'badge',
        'color_theme',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'deposit_charge' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(AgentDeposit::class, 'agent_payment_method_id');
    }
}
