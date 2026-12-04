<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuruJenjang extends Model
{
    protected $table = 'guru_jenjang';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'guru_id',
        'jenjang',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }
}
