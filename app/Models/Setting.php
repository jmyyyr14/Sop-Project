<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (Setting $setting) => Cache::forget("setting.{$setting->key}"));
        static::deleted(fn (Setting $setting) => Cache::forget("setting.{$setting->key}"));
    }

    /**
     * Get a setting by key with optional default value.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $cached = Cache::remember("setting.{$key}", 300, function () use ($key) {
            $setting = static::where('key', $key)->first();

            return [
                'exists' => (bool) $setting,
                'value' => $setting?->value,
            ];
        });

        if (! ($cached['exists'] ?? false)) {
            return $default;
        }

        return $cached['value'] ?? $default;
    }

    /**
     * Store or update a setting by key.
     */
    public static function set(string $key, mixed $value): static
    {
        $record = static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        Cache::forget("setting.{$key}");

        return $record;
    }
}
