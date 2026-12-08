<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Static in-memory cache to eliminate duplicate database queries per request.
     */
    protected static array $runtimeCache = [];

    /**
     * Get a setting value by key (with static runtime cache & Cache store).
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, static::$runtimeCache)) {
            return static::$runtimeCache[$key];
        }

        try {
            $val = Cache::remember("setting_{$key}", 3600, function () use ($key, $default) {
                $setting = static::where('key', $key)->first();
                return $setting ? $setting->value : $default;
            });
            static::$runtimeCache[$key] = $val;
            return $val;
        } catch (\Exception $e) {
            return $default;
        }
    }

    /**
     * Set a setting value by key (clears cache).
     */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
        static::$runtimeCache[$key] = $value;
        Cache::forget("setting_{$key}");
    }

    /**
     * Remove a setting by key.
     */
    public static function remove(string $key): void
    {
        static::where('key', $key)->delete();
        unset(static::$runtimeCache[$key]);
        Cache::forget("setting_{$key}");
    }
}
