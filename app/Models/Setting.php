<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected static ?array $runtimeCacheSettings = null;

    public static function getAllSettings(): array
    {
        if (static::$runtimeCacheSettings !== null) {
            return static::$runtimeCacheSettings;
        }

        try {
            static::$runtimeCacheSettings = Cache::rememberForever('app_all_settings_map', function () {
                return static::query()->pluck('value', 'key')->all();
            });
        } catch (\Throwable $e) {
            static::$runtimeCacheSettings = [];
        }

        return static::$runtimeCacheSettings ?? [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::getAllSettings();
        return array_key_exists($key, $all) ? ($all[$key] ?? $default) : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        if (static::$runtimeCacheSettings !== null) {
            static::$runtimeCacheSettings[$key] = $value;
        }
        try {
            Cache::forget('app_all_settings_map');
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    public static function clearRuntimeCache(): void
    {
        static::$runtimeCacheSettings = null;
        try {
            Cache::forget('app_all_settings_map');
        } catch (\Throwable $e) {
            // Ignore
        }
    }
}
