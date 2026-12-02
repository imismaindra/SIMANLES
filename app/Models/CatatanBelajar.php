<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanBelajar extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'catatan_belajar';

    protected $fillable = [
        'siswa_id',
        'guru_id',
        'cabang_id',
        'tanggal',
        'materi',
        'catatan',
        'capaian',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function getCapaianLabelAttribute(): string
    {
        return match ($this->capaian) {
            'sangat_baik' => 'Sangat Baik',
            'baik' => 'Baik',
            'cukup' => 'Cukup',
            'perlu_pendampingan' => 'Perlu Pendampingan',
            'sakit' => 'Sakit',
            'izin' => 'Izin',
            'tidak_masuk' => 'Tidak Masuk',
            default => 'Baik',
        };
    }

    public function getCapaianBadgeClassAttribute(): string
    {
        return match ($this->capaian) {
            'sangat_baik' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'baik' => 'bg-blue-50 text-blue-800 border-blue-200',
            'cukup' => 'bg-amber-50 text-amber-800 border-amber-200',
            'perlu_pendampingan' => 'bg-rose-50 text-rose-800 border-rose-200',
            'sakit' => 'bg-violet-50 text-violet-800 border-violet-200',
            'izin' => 'bg-sky-50 text-sky-800 border-sky-200',
            'tidak_masuk' => 'bg-slate-200 text-slate-800 border-slate-300',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}
