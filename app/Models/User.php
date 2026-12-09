<?php

namespace App\Models;

use App\Services\CabangContextService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::saved(fn () => CabangContextService::clearCache());
        static::deleted(fn () => CabangContextService::clearCache());
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'cabang_id',
        'no_pegawai',
        'tanggal_lahir',
        'foto',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected ?Guru $resolvedGuruCache = null;

    protected bool $guruResolved = false;

    /**
     * URL Foto Profil pengguna.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! empty($this->foto)) {
            return asset('storage/'.$this->foto);
        }

        if ($this->role !== 'guru') {
            return null;
        }

        $guru = $this->resolveGuru();

        if ($guru && ! empty($guru->foto)) {
            return asset('storage/'.$guru->foto);
        }

        return null;
    }

    /**
     * Cabang tempat user bertugas (khusus role cabang).
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /**
     * Data guru terkait akun user.
     */
    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'user_id');
    }

    /**
     * Resolve profil Guru milik user ini dengan fallback NIP/Email jika user_id belum terhubung.
     */
    public function resolveGuru(): ?Guru
    {
        if ($this->role !== 'guru') {
            return null;
        }

        if ($this->relationLoaded('guru') && $this->guru) {
            return $this->guru;
        }

        if ($this->guruResolved) {
            return $this->resolvedGuruCache;
        }

        $this->guruResolved = true;

        if ($this->guru) {
            $this->resolvedGuruCache = $this->guru;

            return $this->resolvedGuruCache;
        }

        if (! $this->no_pegawai && ! $this->email) {
            return null;
        }

        $this->resolvedGuruCache = Guru::query()
            ->where(function ($q): void {
                if ($this->no_pegawai) {
                    $q->orWhere('no_pegawai', $this->no_pegawai);
                }
                if ($this->email) {
                    $q->orWhere('email', $this->email);
                }
            })
            ->first();

        return $this->resolvedGuruCache;
    }

    /**
     * Riwayat absensi user.
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'user_id');
    }

    /**
     * Daftar anak/siswa yang terhubung dengan akun orang tua ini.
     */
    public function anakSiswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'parent_user_id');
    }
}
