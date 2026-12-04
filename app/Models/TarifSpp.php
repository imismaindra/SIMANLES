<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class TarifSpp extends Model
{
    use HasFactory, HasUuids;

    private const CACHE_KEY = 'simanles:tarif_spp:all';

    protected $table = 'tarif_spp';

    protected $fillable = [
        'jenjang',
        'kelas_min',
        'kelas_max',
        'nominal',
        'berlaku_sejak',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    protected function casts(): array
    {
        return [
            'kelas_min' => 'integer',
            'kelas_max' => 'integer',
            'nominal' => 'decimal:2',
            'berlaku_sejak' => 'date',
        ];
    }

    /**
     * Ambil seluruh tarif SPP ter-cache sebagai array sederhana.
     *
     * @return list<array{jenjang: string, kelas_min: int, kelas_max: int, nominal: float}>
     */
    public static function getAllCached(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, function () {
            return static::query()
                ->get(['jenjang', 'kelas_min', 'kelas_max', 'nominal'])
                ->map(fn (self $t): array => [
                    'jenjang' => (string) $t->jenjang,
                    'kelas_min' => (int) $t->kelas_min,
                    'kelas_max' => (int) $t->kelas_max,
                    'nominal' => (float) $t->nominal,
                ])
                ->all();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Hitung tarif SPP berdasarkan jenjang dan kelas.
     * Menggunakan tarif di DB jika ada, atau fallback default standar.
     */
    public static function getRate(string $jenjang, int $kelas): float
    {
        foreach (static::getAllCached() as $tarif) {
            if ($tarif['jenjang'] === $jenjang && $tarif['kelas_min'] <= $kelas && $tarif['kelas_max'] >= $kelas) {
                return (float) $tarif['nominal'];
            }
        }

        return match ($jenjang) {
            'TK' => 150000.0,
            'SD' => $kelas <= 3 ? 150000.0 : 175000.0,
            'SMP' => 200000.0,
            default => 225000.0,
        };
    }
}
