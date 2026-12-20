<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Game extends Model
{
    use SoftDeletes;

    protected static function booted()
    {
        $flushCatalogCache = static function (): void {
            \Illuminate\Support\Facades\Cache::forget('lak44_public_catalog_bootstrap_v2');
            \Illuminate\Support\Facades\Cache::forget('home_site_catalog_v2');
            \Illuminate\Support\Facades\Cache::forget('home_site_catalog_v1');
        };

        static::saved($flushCatalogCache);
        static::deleted($flushCatalogCache);
    }

    protected $fillable = [
        'game_category_id',
        'name',
        'slug',
        'thumbnail',
        'banner',
        'gallery',
        'provider',
        'brand_id',
        'game_code',
        'game_uid',
        'rtp',
        'volatility',
        'min_bet',
        'max_bet',
        'tags',
        'is_hot',
        'is_featured',
        'is_trending',
        'is_popular',
        'is_active',
        'seo_title',
        'seo_description',
        'sort_order',
    ];

    protected $casts = [
        'is_hot' => 'boolean',
        'is_featured' => 'boolean',
        'is_trending' => 'boolean',
        'is_popular' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'rtp' => 'float',
        'min_bet' => 'float',
        'max_bet' => 'float',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(GameCategory::class, 'game_category_id');
    }

    public function gameProvider(): BelongsTo
    {
        return $this->belongsTo(GameProvider::class, 'brand_id', 'brand_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(PlayerGameFavorite::class, 'game_id');
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'player_game_favorites', 'game_id', 'user_id')->withTimestamps();
    }
}
