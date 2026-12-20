<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameProvider extends Model
{
    protected $table = 'game_providers';

    protected $fillable = [
        'brand_id',
        'name',
        'logo',
        'game_count',
        'currency_supported',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'currency_supported' => 'boolean',
        'is_active' => 'boolean',
        'game_count' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Games belonging to this provider.
     */
    public function games(): HasMany
    {
        return $this->hasMany(Game::class, 'brand_id', 'brand_id');
    }
}
