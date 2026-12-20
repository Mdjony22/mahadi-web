<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FreeSpinReward extends Model
{
    use HasFactory;

    protected $table = 'free_spin_rewards';

    protected $fillable = [
        'name',
        'label',
        'reward_type',
        'amount',
        'probability_weight',
        'is_active',
        'bg_color',
        'text_color',
        'icon',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'probability_weight' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function spins(): HasMany
    {
        return $this->hasMany(PlayerFreeSpin::class, 'reward_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }
}
