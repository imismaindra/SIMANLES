<?php

namespace App\Models;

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

    /**
     * URL Foto Profil pengguna.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! empty($this->foto)) {
            return asset('storage/'.$this->foto);
        }

        $guru = $this->guru;
        if (! $guru && ($this->no_pegawai || $this->email)) {
            $guru = Guru::where('user_id', $this->id)
                ->orWhere('no_pegawai', $this->no_pegawai)
                ->orWhere('email', $this->email)
                ->first();
        }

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
        if ($this->guru) {
            return $this->guru;
        }

        if ($this->role !== 'guru' && ! $this->no_pegawai && ! $this->email) {
            return null;
        }

        return Guru::where('user_id', $this->id)
            ->when($this->no_pegawai, fn ($q) => $q->orWhere('no_pegawai', $this->no_pegawai))
            ->when($this->email, fn ($q) => $q->orWhere('email', $this->email))
            ->first();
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
