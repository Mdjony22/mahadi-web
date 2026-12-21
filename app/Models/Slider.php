<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Slider extends Model
{
    protected $fillable = [
        'brand',
        'title_bn',
        'title_en',
        'sub_bn',
        'sub_en',
        'gradient_class',
        'image_url',
        'link_url',
        'sort_order',
        'is_active',
    ];

    protected $attributes = [
        'brand' => 'Default',
        'sub_bn' => '',
        'sub_en' => '',
        'title_en' => '',
        'gradient_class' => 'banner-1',
        'link_url' => '#',
        'sort_order' => 0,
        'is_active' => true,
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            \Illuminate\Support\Facades\Cache::forget('home_site_catalog_v1');
        });
        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('home_site_catalog_v1');
        });
    }
}
