<?php

namespace App\Models;

use App\Services\CabangContextService;
use App\Services\PresensiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Guru extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'guru';

    protected $fillable = [
        'user_id',
        'nama',
        'email',
        'no_telp',
        'no_pegawai',
        'tanggal_lahir',
        'alamat',
        'jenjang',
        'tipe_guru',
        'foto',
        'is_active',
    ];

    protected static function booted(): void
    {
        $invalidate = function (): void {
            CabangContextService::clearCache();
            PresensiService::clearTargetCache();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    protected ?User $resolvedFallbackUser = null;

    protected bool $fallbackUserResolved = false;

    /**
     * @var list<string>|null
     */
    protected ?array $cachedJenjangList = null;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'tanggal_lahir' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isPrivate(): bool
    {
        return ($this->tipe_guru ?? 'reguler') === 'private';
    }

    /**
     * Filter guru yang terdaftar pada cabang tertentu melalui pivot guru_cabang.
     */
    public function scopeForCabang(Builder $query, string $cabangId): Builder
    {
        return $query->whereExists(function ($sub) use ($cabangId): void {
            $sub->selectRaw('1')
                ->from('guru_cabang')
                ->whereColumn('guru_cabang.guru_id', 'guru.id')
                ->where('guru_cabang.cabang_id', $cabangId);
        });
    }

    /**
     * URL Foto Profil Guru.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! empty($this->foto)) {
            return asset('storage/'.$this->foto);
        }

        $user = $this->relationLoaded('user') ? $this->user : null;
        if (! $user && $this->user_id) {
            $user = $this->user;
        }

        if (! $user && ! $this->fallbackUserResolved && ($this->no_pegawai || $this->email)) {
            $this->fallbackUserResolved = true;
            $this->resolvedFallbackUser = User::query()
                ->select(['id', 'foto', 'no_pegawai', 'email'])
                ->where(function ($q) {
                    if ($this->user_id) {
                        $q->orWhere('id', $this->user_id);
                    }
                    if ($this->no_pegawai) {
                        $q->orWhere('no_pegawai', $this->no_pegawai);
                    }
                    if ($this->email) {
                        $q->orWhere('email', $this->email);
                    }
                })
                ->first();
        }

        $user = $user ?? $this->resolvedFallbackUser;

        if ($user && ! empty($user->foto)) {
            return asset('storage/'.$user->foto);
        }

        return null;
    }

    public function cabang(): BelongsToMany
    {
        return $this->belongsToMany(Cabang::class, 'guru_cabang', 'guru_id', 'cabang_id');
    }

    public function guruJenjang(): HasMany
    {
        return $this->hasMany(GuruJenjang::class, 'guru_id');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'guru_id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'guru_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'guru_id');
    }

    /**
     * Daftar kualifikasi jenjang yang bisa diajar guru ini.
     *
     * @return list<string>
     */
    public function getJenjangListAttribute(): array
    {
        if ($this->relationLoaded('guruJenjang')) {
            $rows = $this->guruJenjang->pluck('jenjang')->all();

            return ! empty($rows) ? $rows : [$this->jenjang];
        }

        if ($this->cachedJenjangList !== null) {
            return $this->cachedJenjangList;
        }

        $rows = DB::table('guru_jenjang')->where('guru_id', $this->id)->pluck('jenjang')->all();
        $this->cachedJenjangList = ! empty($rows) ? $rows : [$this->jenjang];

        return $this->cachedJenjangList;
    }

    /**
     * Hitung siswa aktif yang sedang dibimbing oleh guru ini (semua cabang).
     */
    public function getActiveStudentsCountAttribute(): int
    {
        if (array_key_exists('active_students_count', $this->attributes)) {
            return (int) $this->attributes['active_students_count'];
        }

        if ($this->relationLoaded('siswa')) {
            return $this->siswa
                ->whereNull('deleted_at')
                ->where('status', 'aktif')
                ->count();
        }

        return $this->siswa()
            ->whereNull('deleted_at')
            ->where('status', 'aktif')
            ->count();
    }

    /**
     * Sisa slot bimbingan (Maksimal 6 siswa aktif).
     */
    public function getRemainingSlotsAttribute(): int
    {
        return max(0, 6 - $this->active_students_count);
    }

    /**
     * Periksa apakah guru memiliki kualifikasi untuk jenjang tertentu.
     */
    public function canTeachJenjang(string $jenjang): bool
    {
        return in_array($jenjang, $this->jenjang_list, true);
    }
}
