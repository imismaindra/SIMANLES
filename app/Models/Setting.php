<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    private const CACHE_KEY = 'simanles:settings:all';

    protected $table = 'settings';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'kunci',
        'nilai',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = Cache::remember(self::CACHE_KEY, 3600, fn (): array => static::query()->pluck('nilai', 'kunci')->all());

        return $all[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        static::updateOrCreate(['kunci' => $key], ['nilai' => $value]);
    }
}
