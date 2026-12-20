<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class GameCategory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'key',
        'name_bn',
        'name_en',
        'icon',
        'image',
        'seo_slug',
        'description',
        'sort_order',
        'display_mode',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Icon markup is rendered unescaped (Blade {!! !!} and React dangerouslySetInnerHTML),
     * so it is always sanitized on read: only icon tags and SVG shapes survive.
     */
    public function getIconAttribute($value): ?string
    {
        return $value === null ? null : \App\Support\IconSanitizer::clean($value);
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class)->orderBy('sort_order', 'asc');
    }

    public function providers(): HasManyThrough
    {
        return $this->hasManyThrough(GameProvider::class, Game::class, 'game_category_id', 'brand_id', 'id', 'brand_id');
    }

    public function isProviderMode(): bool
    {
        return $this->display_mode === 'providers';
    }

    public function isGameMode(): bool
    {
        return $this->display_mode !== 'providers';
    }
}
