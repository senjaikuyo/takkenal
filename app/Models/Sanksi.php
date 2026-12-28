<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sanksi extends Model
{
    protected $table = 'sanksi';

    protected $guarded = [];

    protected $casts = ['sampai' => 'datetime', 'dicabut_pada' => 'datetime'];

    public function perangkat(): BelongsTo
    {
        return $this->belongsTo(Perangkat::class);
    }

    public function banding(): HasOne
    {
        return $this->hasOne(Banding::class);
    }

    public function judul(): string
    {
        return match ($this->jenis) {
            'peringatan' => 'Peringatan',
            'tahan' => 'Ditahan sementara',
            'keluarkan' => 'Dikeluarkan',
            default => 'Ditangguhkan '.max(1, (int) round($this->created_at->diffInDays($this->sampai))).' hari',
        };
    }
}
